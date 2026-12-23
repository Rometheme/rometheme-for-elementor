<?php
namespace RTMKit\MCP\Main;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Real-time MCP activity tracker & live page sync endpoint.
 *
 * Tracks incoming MCP connections, AI agent identity (from OAuth grant + MCP initialize clientInfo),
 * in-flight tool operations, and per-page widget mutation revisions so open pages and Elementor Editor
 * can display live "AI Agent is working" indicators, loading skeletons, and update widgets in real time.
 */
final class LiveSync
{
    public const REST_NAMESPACE = 'rtmkit/v1';
    public const OPT_LIVE = 'rtmkit_mcp_live_state';
    public const META_REV = '_rtmkit_mcp_live_rev';
    public const META_EVENTS = '_rtmkit_mcp_live_events';

    private const CONNECTED_TTL = 90;
    private const WORKING_TTL = 10;
    private const MAX_EVENTS = 15;

    public static function init(): void
    {
        add_action('rest_api_init', [self::class, 'register_routes']);
        add_filter('rest_pre_dispatch', [self::class, 'on_mcp_request_start'], 10, 3);
        add_filter('rest_post_dispatch', [self::class, 'on_mcp_request_end'], 10, 3);
    }

    public static function register_routes(): void
    {
        register_rest_route(self::REST_NAMESPACE, '/mcp/live-status', [
            'methods' => 'GET',
            'callback' => [self::class, 'rest_live_status'],
            'permission_callback' => static function (\WP_REST_Request $request) {
                $post_id = (int) $request->get_param('post_id');
                return $post_id > 0
                    ? current_user_can('edit_post', $post_id)
                    : current_user_can('edit_posts');
            },
            'args' => [
                'post_id' => [
                    'type' => 'integer',
                    'required' => true,
                    'minimum' => 1,
                ],
                'since' => [
                    'type' => 'integer',
                    'required' => false,
                    'default' => -1,
                ],
                'include_html' => [
                    'type' => 'boolean',
                    'required' => false,
                    'default' => false,
                ],
                'include_elements' => [
                    'type' => 'boolean',
                    'required' => false,
                    'default' => false,
                ],
            ],
        ]);
    }

    /**
     * Intercepts incoming /mcp/ REST requests before execution to mark the AI agent as connected/working.
     */
    public static function on_mcp_request_start($result, $server, $request)
    {
        if (!$request instanceof \WP_REST_Request || strpos((string) $request->get_route(), '/mcp/') !== 0) {
            return $result;
        }

        $now = time();
        $state = self::get_state();
        $body = $request->get_json_params();
        if (!is_array($body)) {
            $body = [];
        }

        $method = (string) ($body['method'] ?? '');
        $params = is_array($body['params'] ?? null) ? $body['params'] : [];

        $agent = is_array($state['agent'] ?? null) ? $state['agent'] : [];
        $grant = OAuth::current_client();
        $user = wp_get_current_user();

        if ($grant) {
            $agent['grant_name'] = $grant['client_name'];
            $agent['grant_type'] = $grant['type'];
        }
        if ($user && $user->ID) {
            $agent['user'] = $user->display_name ?: $user->user_login;
            $agent['user_id'] = (int) $user->ID;
        }

        if ($method === 'initialize' && is_array($params['clientInfo'] ?? null)) {
            $ci = $params['clientInfo'];
            if (!empty($ci['name'])) {
                $agent['client_name'] = sanitize_text_field((string) $ci['name']);
            }
            if (!empty($ci['version'])) {
                $agent['version'] = sanitize_text_field((string) $ci['version']);
            }
            $state['connected_at'] = $now;
        }

        // Resolve display name: prefer MCP clientInfo.name, fallback to OAuth grant_name, then "AI Agent".
        $agent['name'] = !empty($agent['client_name'])
            ? $agent['client_name']
            : (!empty($agent['grant_name']) ? $agent['grant_name'] : 'AI Agent');

        $state['agent'] = $agent;
        $state['last_seen'] = $now;
        if (empty($state['connected_at'])) {
            $state['connected_at'] = $now;
        }

        if ($method === 'tools/call') {
            $tool = (string) ($params['name'] ?? '');
            $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];
            $widget_slug = sanitize_key((string) ($args['widget'] ?? ''));
            $post_id = (int) ($args['post_id'] ?? 0);

            $state['in_flight'] = true;
            $state['last_work_at'] = $now;
            $state['current_tool'] = $tool;
            $state['current_op'] = self::describe_operation($tool, $widget_slug);
            $state['current_widget'] = $widget_slug !== '' ? self::widget_info($widget_slug) : null;
            if ($post_id > 0) {
                $state['post_id'] = $post_id;
            }
        } elseif ($method === 'initialize') {
            $state['in_flight'] = false;
            $state['current_op'] = 'Connected via MCP';
            $state['current_widget'] = null;
        } elseif ($method === 'tools/list') {
            $state['in_flight'] = false;
            $state['last_work_at'] = $now;
            $state['current_op'] = 'Discovering RTMKit tools...';
        }

        self::save_state($state);
        return $result;
    }

    /**
     * Marks in-flight MCP request as finished after dispatch.
     */
    public static function on_mcp_request_end($response, $server, $request)
    {
        if (!$request instanceof \WP_REST_Request || strpos((string) $request->get_route(), '/mcp/') !== 0) {
            return $response;
        }

        $state = self::get_state();
        $state['in_flight'] = false;
        $state['last_seen'] = time();
        self::save_state($state);

        return $response;
    }

    /**
     * Called by Writer on every saved mutation (add-widget, update-widget-settings, move-widget, remove-widget, restore-snapshot).
     */
    public static function record_mutation(int $post_id, string $op, array $ctx = []): int
    {
        $now = time();
        $rev = (int) get_post_meta($post_id, self::META_REV, true) + 1;
        update_post_meta($post_id, self::META_REV, $rev);

        $state = self::get_state();
        $agent_name = (string) ($state['agent']['name'] ?? 'AI Agent');
        $widget_slug = (string) ($ctx['widget'] ?? '');
        $widget_info = $widget_slug !== '' ? self::widget_info($widget_slug) : null;

        $events = get_post_meta($post_id, self::META_EVENTS, true);
        $events = is_array($events) ? $events : [];
        $events[] = [
            'rev' => $rev,
            'op' => $op,
            'label' => self::describe_mutation($op, $widget_info['title'] ?? $widget_slug),
            'widget' => $widget_slug ?: null,
            'widget_title' => $widget_info['title'] ?? null,
            'element_id' => $ctx['element_id'] ?? ($ctx['element'] ?? null),
            'agent' => $agent_name,
            'time' => $now,
        ];
        if (count($events) > self::MAX_EVENTS) {
            $events = array_slice($events, -self::MAX_EVENTS);
        }
        update_post_meta($post_id, self::META_EVENTS, $events);

        $state['post_id'] = $post_id;
        $state['last_seen'] = $now;
        $state['last_work_at'] = $now;
        $state['current_op'] = self::describe_mutation($op, $widget_info['title'] ?? $widget_slug);
        $state['current_widget'] = $widget_info;
        self::save_state($state);

        // Clear Elementor post CSS so real-time frontend rendering picks up new widget styles immediately.
        if (class_exists('\Elementor\Core\Files\CSS\Post')) {
            try {
                $css_file = \Elementor\Core\Files\CSS\Post::create($post_id);
                $css_file->delete();
                $css_file->enqueue();
            } catch (\Throwable $e) {
                // Non-fatal: CSS will regenerate on next render.
            }
        }

        return $rev;
    }

    /**
     * REST handler: GET rtmkit/v1/mcp/live-status
     */
    public static function rest_live_status(\WP_REST_Request $request): \WP_REST_Response
    {
        $post_id = (int) $request->get_param('post_id');
        $since = (int) $request->get_param('since');
        $include_html = (bool) $request->get_param('include_html');
        $include_elements = (bool) $request->get_param('include_elements');

        $now = time();
        $state = self::get_state();
        $last_seen = (int) ($state['last_seen'] ?? 0);
        $last_work = (int) ($state['last_work_at'] ?? 0);
        $in_flight = !empty($state['in_flight']) && ($now - $last_seen <= 30);

        $connected = $last_seen > 0 && ($now - $last_seen <= self::CONNECTED_TTL);
        $working = $in_flight || ($last_work > 0 && ($now - $last_work <= self::WORKING_TTL));
        $status = $working ? 'working' : ($connected ? 'connected' : 'idle');

        $rev = (int) get_post_meta($post_id, self::META_REV, true);
        $events = get_post_meta($post_id, self::META_EVENTS, true);
        $events = is_array($events) ? array_reverse(array_slice($events, -10)) : [];

        $changed = $since >= 0 ? ($rev > $since) : false;
        $active_post_id = (int) ($state['post_id'] ?? 0);
        $is_target_post = $active_post_id === 0 || $active_post_id === $post_id;
        $can_view_global = current_user_can('manage_options') || ($active_post_id > 0 && current_user_can('edit_post', $active_post_id));

        if (!$is_target_post && !$can_view_global) {
            $connected = false;
            $working = false;
            $in_flight = false;
            $status = 'idle';
        }

        $payload = [
            'status' => $status,
            'connected' => $connected,
            'working' => $working,
            'in_flight' => $in_flight,
            'agent' => ($is_target_post || $can_view_global) ? [
                'name' => (string) ($state['agent']['name'] ?? 'AI Agent'),
                'version' => (string) ($state['agent']['version'] ?? ''),
                'grant_name' => (string) ($state['agent']['grant_name'] ?? ''),
                'grant_type' => (string) ($state['agent']['grant_type'] ?? ''),
                'user' => (string) ($state['agent']['user'] ?? ''),
                'connected_at' => (int) ($state['connected_at'] ?? 0),
                'last_seen' => $last_seen,
            ] : [
                'name' => '',
                'version' => '',
                'grant_name' => '',
                'grant_type' => '',
                'user' => '',
                'connected_at' => 0,
                'last_seen' => 0,
            ],
            'current_op' => ($working || $connected) && ($is_target_post || $can_view_global) ? (string) ($state['current_op'] ?? '') : '',
            'current_widget' => $working && ($is_target_post || $can_view_global) ? ($state['current_widget'] ?? null) : null,
            'active_post_id' => $can_view_global ? $active_post_id : ($is_target_post ? $post_id : 0),
            'is_target_post' => $is_target_post,
            'revision' => $rev,
            'changed' => $changed,
            'recent_events' => $events,
            'server_time' => $now,
        ];

        if ($include_html && $changed && class_exists('\Elementor\Plugin')) {
            try {
                if (class_exists('\Elementor\Core\Files\CSS\Post')) {
                    $css_file = \Elementor\Core\Files\CSS\Post::create($post_id);
                    $css_file->update();
                    if (method_exists($css_file, 'get_url')) {
                        $payload['css_url'] = add_query_arg('ver', $rev . '-' . $now, $css_file->get_url());
                    }
                }
                $html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display($post_id, true);
                if (is_string($html) && $html !== '') {
                    $payload['html'] = $html;
                }
            } catch (\Throwable $e) {
                $payload['render_error'] = $e->getMessage();
            }
        }

        if ($include_elements && $changed && class_exists('\Elementor\Plugin')) {
            try {
                $doc = \Elementor\Plugin::$instance->documents->get($post_id, false);
                if ($doc && $doc->is_built_with_elementor()) {
                    $payload['elements'] = $doc->get_elements_data();
                }
            } catch (\Throwable $e) {
                $payload['elements_error'] = $e->getMessage();
            }
        }

        return new \WP_REST_Response($payload, 200);
    }

    public static function get_revision(int $post_id): int
    {
        return (int) get_post_meta($post_id, self::META_REV, true);
    }

    private static function get_state(): array
    {
        $state = get_option(self::OPT_LIVE, []);
        return is_array($state) ? $state : [];
    }

    private static function save_state(array $state): void
    {
        update_option(self::OPT_LIVE, $state, false);
    }

    private static function widget_info(string $slug): array
    {
        $index = SchemaRegistry::get_index();
        $title = $index[$slug]['title'] ?? $slug;
        return [
            'slug' => $slug,
            'title' => (string) $title,
        ];
    }

    private static function describe_operation(string $tool, string $widget_slug): string
    {
        $info = $widget_slug !== '' ? self::widget_info($widget_slug) : null;
        $w = $info ? $info['title'] : 'widget';

        switch ($tool) {
            case 'rtmkit-list-widgets':
                return 'Browsing RTMKit widget catalog...';
            case 'rtmkit-get-widget-schema':
                return "Inspecting {$w} schema...";
            case 'rtmkit-get-page-structure':
                return 'Reading Elementor page structure...';
            case 'rtmkit-validate-settings':
                return "Validating {$w} settings...";
            case 'rtmkit-add-widget':
                return "Adding {$w} widget...";
            case 'rtmkit-add-container':
                return 'Adding Elementor Flexbox Container...';
            case 'rtmkit-update-container-settings':
                return 'Updating container layout & style...';
            case 'rtmkit-remove-container':
                return 'Removing container...';
            case 'rtmkit-update-page-settings':
                return 'Updating Elementor page settings...';
            case 'rtmkit-apply-section-tree':
                return 'Building nested section layout...';
            case 'rtmkit-update-widget-settings':
                return 'Updating widget settings...';
            case 'rtmkit-move-widget':
                return 'Reordering widget layout...';
            case 'rtmkit-remove-widget':
                return 'Removing widget...';
            case 'rtmkit-restore-snapshot':
                return 'Restoring page snapshot...';
            case 'rtmkit-list-snapshots':
                return 'Checking undo snapshots...';
            default:
                return $tool !== '' ? "Running {$tool}..." : 'Working via MCP...';
        }
    }

    private static function describe_mutation(string $op, string $widget_label = ''): string
    {
        $w = $widget_label !== '' ? $widget_label : 'widget';
        switch ($op) {
            case 'add-widget':
                return "Added {$w}";
            case 'add-container':
                return 'Added Flexbox Container';
            case 'update-container-settings':
                return 'Updated container settings';
            case 'remove-container':
                return 'Removed container';
            case 'update-page-settings':
                return 'Updated page settings';
            case 'apply-section-tree':
                return $widget_label !== '' ? "Built {$widget_label}" : 'Built section layout';
            case 'update-widget-settings':
                return 'Updated widget settings';
            case 'move-widget':
                return 'Moved widget';
            case 'remove-widget':
                return 'Removed widget';
            case 'restore-snapshot':
                return 'Restored snapshot';
            default:
                return ucfirst(str_replace('-', ' ', $op));
        }
    }
}
