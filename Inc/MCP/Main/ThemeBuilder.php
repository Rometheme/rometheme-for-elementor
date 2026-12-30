<?php
namespace RTMKit\MCP\Main;

if (!defined('ABSPATH')) {
    exit;
}

use RTMKit\Dashboard\ThemeBuilder\Conditions;
use WP_Error;

/**
 * MCP abilities for RTMKit Header & Footer Builder (rometheme_template post type).
 *
 * Allows AI clients to list existing Header/Footer templates, create Header and Footer
 * templates separately, populate them with RTMKit header/footer widgets, and set both
 * as active site-wide (or with specific display conditions).
 */
final class ThemeBuilder
{
    public const POST_TYPE = 'rometheme_template';
    public const ALLOWED_TYPES = ['header', 'footer'];

    public static function register_read(): void
    {
        $meta = [
            'annotations' => ['readonly' => true, 'destructive' => false, 'idempotent' => true],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ];

        wp_register_ability('rtmkit/list-header-footer-templates', [
            'label' => 'List RTMKit Header & Footer templates',
            'category' => 'rtmkit',
            'description' => 'List existing RTMKit Header & Footer Builder templates (post_type="rometheme_template") with their post_id, title, type ("header"|"footer"), active state, display conditions, and Elementor edit URL. Call this before creating new header/footer templates to inspect what is already active on the site.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'type' => [
                        'type' => 'string',
                        'enum' => ['all', 'header', 'footer'],
                        'default' => 'all',
                        'description' => 'Filter templates by type: "all" (default), "header", or "footer".',
                    ],
                    'active_only' => [
                        'type' => 'boolean',
                        'default' => false,
                        'description' => 'If true, return only currently active templates. Defaults to false.',
                    ],
                ],
            ],
            'execute_callback' => static fn($in = []) => Abilities::for_mcp(self::list_templates((array) $in), 'templates'),
            'permission_callback' => static fn() => current_user_can('edit_pages') || current_user_can('edit_posts'),
            'meta' => $meta,
        ]);

        wp_register_ability('rtmkit/list-nav-menus', [
            'label' => 'List WordPress Navigation Menus',
            'category' => 'rtmkit',
            'description' => 'List all registered WordPress Navigation Menus (term_id, name, slug, count, and optional menu items). ALWAYS call this before configuring the RTMKit "rtm-navmenu" widget in a Header or Footer template, because rtm-navmenu\'s "menu-select" control requires an exact menu "slug".',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'include_items' => [
                        'type' => 'boolean',
                        'default' => true,
                        'description' => 'If true (default), include top-level and child menu items (title, url, parent) for each menu.',
                    ],
                ],
            ],
            'execute_callback' => static fn($in = []) => Abilities::for_mcp(self::list_nav_menus((array) $in), 'menus'),
            'permission_callback' => static fn() => current_user_can('edit_posts'),
            'meta' => $meta,
        ]);

        wp_register_ability('rtmkit/detect-header-footer', [
            'label' => 'Detect Header & Footer in Figma design',
            'category' => 'rtmkit',
            'description' => 'Analyze top-level sections/frames from a Figma design to determine whether the design contains a site Header and/or Footer. '
                . 'DECISION RULE: Call this right after reading a Figma design (and creating the Global Kit). '
                . 'If has_header=true, execute rtmkit-create-header-footer-template with type="header" and active=true; if has_header=false, SKIP header creation. '
                . 'If has_footer=true, execute rtmkit-create-header-footer-template with type="footer" and active=true; if has_footer=false, SKIP footer creation. '
                . 'Also returns the remaining page_sections to build on the page and the recommended_page_template ("elementor_header_footer" vs "elementor_canvas").',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['sections_json'],
                'properties' => [
                    'sections_json' => [
                        'type' => 'string',
                        'description' => 'JSON array of top-level Figma sections/frames in top-to-bottom order. Each item can be either a string (frame name, e.g. "Navbar") or an object like {"name":"Header","node_id":"1:2","position":"top","height":84,"elements":["logo","nav menu","CTA button"],"texts":["Home","About","Contact"]}.',
                    ],
                    'include_existing_templates' => [
                        'type' => 'boolean',
                        'default' => true,
                        'description' => 'If true (default), also include currently active RTMKit Header/Footer templates on this site for context.',
                    ],
                ],
            ],
            'execute_callback' => [self::class, 'detect_header_footer'],
            'permission_callback' => static fn() => current_user_can('edit_pages') || current_user_can('edit_posts'),
            'meta' => $meta,
        ]);
    }

    public static function register_write(): void
    {
        $meta = static fn(array $a) => ['annotations' => $a, 'show_in_rest' => false, 'mcp' => ['public' => true]];
        $dry = [
            'type' => 'boolean',
            'default' => false,
            'description' => 'If true, validates input (including section_json if provided) without creating or modifying any template. Defaults to false.',
        ];
        $conditions_prop = [
            'type' => 'string',
            'description' => 'Optional JSON object string for RTMKit display conditions, e.g. {"include":[{"page":"entire"}],"exclude":[]}. Omit to apply to the Entire Site (recommended default for main Header and Footer).',
        ];

        wp_register_ability('rtmkit/create-header-footer-template', [
            'label' => 'Create RTMKit Header or Footer template',
            'category' => 'rtmkit',
            'description' => 'Create a single Header or Footer template in the RTMKit Header Footer Builder (post_type="rometheme_template"), initialize it for Elementor, optionally populate its layout in one call via section_json, and set it as ACTIVE (default active=true). '
                . 'IMPORTANT: Always create Header (type="header") and Footer (type="footer") as TWO SEPARATE templates by calling this tool once for "header" and once for "footer". '
                . 'For Header templates, prefer RTMKit header widgets: site-logo, rtm-navmenu, header-info, rkit-search, rtm-offcanvas, rkit-language-switcher, rtm-social_icon, rkit_dual_button. '
                . 'For Footer templates, prefer RTMKit widgets: site-logo, rtm-navmenu, header-info, rtm-social_icon, rkit-back-to-top, rkit-postlist, plus Flexbox Containers and core supporting widgets (heading, text-editor, divider). '
                . 'The returned post_id is Elementor-ready and can also be edited afterwards with rtmkit-apply-section-tree, rtmkit-add-container, and rtmkit-add-widget. '
                . 'Remember to set target page template to "elementor_header_footer" via rtmkit-update-page-settings so the active RTMKit Header and Footer render on the page.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['type', 'title'],
                'properties' => [
                    'type' => [
                        'type' => 'string',
                        'enum' => self::ALLOWED_TYPES,
                        'description' => 'Template type to create: "header" or "footer". Create Header and Footer in separate calls.',
                    ],
                    'title' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Template title shown in RTMKit Theme Builder (e.g. "Main Site Header" or "Main Site Footer").',
                    ],
                    'active' => [
                        'type' => 'boolean',
                        'default' => true,
                        'description' => 'Set this template as active immediately in RTMKit Header Footer Builder. Defaults to true.',
                    ],
                    'deactivate_others' => [
                        'type' => 'boolean',
                        'default' => true,
                        'description' => 'When active=true, deactivate other currently active templates of the same type ("header" or "footer") to prevent duplicate headers or shadowed footers. Defaults to true.',
                    ],
                    'conditions_json' => $conditions_prop,
                    'section_json' => [
                        'type' => 'string',
                        'description' => 'Optional JSON string of an Elementor container node or array of container nodes (same format as rtmkit-apply-section-tree) to build the Header or Footer layout immediately upon creation.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'create_template'],
            'permission_callback' => static fn() => current_user_can('publish_pages') || current_user_can('edit_pages'),
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => false]),
        ]);

        wp_register_ability('rtmkit/set-header-footer-active', [
            'label' => 'Activate or deactivate RTMKit Header/Footer template',
            'category' => 'rtmkit',
            'description' => 'Set an existing RTMKit Header or Footer Builder template (rometheme_template post_id) as active or inactive, optionally deactivating other active templates of the same type and updating display conditions.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id', 'active'],
                'properties' => [
                    'post_id' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'description' => 'Post ID of the existing RTMKit Header or Footer template (from rtmkit-list-header-footer-templates or rtmkit-create-header-footer-template).',
                    ],
                    'active' => [
                        'type' => 'boolean',
                        'description' => 'True to activate the template, false to deactivate it.',
                    ],
                    'deactivate_others' => [
                        'type' => 'boolean',
                        'default' => true,
                        'description' => 'When active=true, deactivate other active templates of the same type ("header" or "footer"). Defaults to true.',
                    ],
                    'conditions_json' => $conditions_prop,
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'set_active'],
            'permission_callback' => static fn($in) => current_user_can('edit_post', (int) ($in['post_id'] ?? 0)),
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => true]),
        ]);
    }

    /**
     * List existing Header and Footer templates.
     *
     * @param array $in Optional filter parameters.
     * @return array<int, array<string, mixed>>
     */
    public static function list_templates(array $in = []): array
    {
        $type = sanitize_key((string) ($in['type'] ?? 'all'));
        $active_only = !empty($in['active_only']);

        $types = in_array($type, self::ALLOWED_TYPES, true) ? [$type] : self::ALLOWED_TYPES;

        $meta_query = [
            'relation' => 'AND',
            [
                'key' => 'rometheme_template_type',
                'value' => $types,
                'compare' => 'IN',
            ],
        ];

        if ($active_only) {
            $meta_query[] = [
                'key' => 'rometheme_template_active',
                'value' => 'true',
                'compare' => '=',
            ];
        }

        $posts = get_posts([
            'post_type' => self::POST_TYPE,
            'post_status' => ['publish', 'draft', 'pending', 'private'],
            'posts_per_page' => -1,
            'orderby' => 'date',
            'order' => 'DESC',
            'meta_query' => $meta_query,
        ]);

        $out = [];
        foreach ($posts as $post) {
            $tpl_type = (string) get_post_meta($post->ID, 'rometheme_template_type', true);
            $conditions = get_post_meta($post->ID, 'rometheme_template_condition', true);
            $edit_link = (string) get_edit_post_link($post->ID, 'raw');

            $out[] = [
                'post_id' => (int) $post->ID,
                'title' => html_entity_decode(get_the_title($post), ENT_QUOTES),
                'type' => $tpl_type,
                'active' => 'true' === get_post_meta($post->ID, 'rometheme_template_active', true),
                'status' => $post->post_status,
                'display' => class_exists(Conditions::class) ? Conditions::display($conditions) : ['Entire Site'],
                'conditions' => is_array($conditions) ? $conditions : (object) [],
                'elementor_url' => $edit_link ? str_replace('action=edit', 'action=elementor', $edit_link) : '',
                'is_built_with_elementor' => 'builder' === get_post_meta($post->ID, '_elementor_edit_mode', true),
            ];
        }

        return $out;
    }

    /**
     * List WordPress Navigation Menus so AI clients pass exact menu slugs to rtm-navmenu ("menu-select").
     *
     * @param array $in Optional parameters (include_items).
     * @return array<int, array<string, mixed>>
     */
    public static function list_nav_menus(array $in = []): array
    {
        if (!function_exists('wp_get_nav_menus')) {
            return [];
        }

        $include_items = array_key_exists('include_items', $in) ? (bool) $in['include_items'] : true;
        $menus = wp_get_nav_menus();
        if (is_wp_error($menus) || !is_array($menus)) {
            return [];
        }

        $out = [];
        foreach ($menus as $menu) {
            $entry = [
                'term_id' => (int) $menu->term_id,
                'name' => html_entity_decode((string) $menu->name, ENT_QUOTES),
                'slug' => (string) $menu->slug,
                'count' => (int) $menu->count,
            ];

            if ($include_items && function_exists('wp_get_nav_menu_items')) {
                $raw_items = wp_get_nav_menu_items($menu->term_id);
                $items = [];
                if (is_array($raw_items)) {
                    foreach ($raw_items as $item) {
                        $items[] = [
                            'id' => (int) $item->ID,
                            'title' => html_entity_decode((string) $item->title, ENT_QUOTES),
                            'url' => (string) $item->url,
                            'parent' => (int) $item->menu_item_parent,
                        ];
                    }
                }
                $entry['items'] = $items;
            }

            $out[] = $entry;
        }

        return $out;
    }

    /**
     * Analyze top-level Figma sections/frames to detect whether a Header and/or Footer exists.
     * Returns deterministic actions: create_header_template/skip and create_footer_template/skip.
     *
     * @param array $in Tool arguments (sections_json, include_existing_templates).
     * @return array|WP_Error
     */
    public static function detect_header_footer($in)
    {
        $raw = json_decode((string) ($in['sections_json'] ?? ''), true);
        if (!is_array($raw) || !array_is_list($raw)) {
            return new WP_Error(
                'rtmkit_bad_sections_json',
                'sections_json must be a JSON array of Figma section names or objects in top-to-bottom order.'
            );
        }

        $count = count($raw);
        $detected_header = null;
        $header_confidence = 'none';
        $header_index = null;

        $detected_footer = null;
        $footer_confidence = 'none';
        $footer_index = null;

        $normalized = [];
        foreach ($raw as $idx => $item) {
            if (is_string($item)) {
                $sec = ['name' => $item, 'index' => $idx];
            } elseif (is_array($item)) {
                $sec = $item;
                $sec['name'] = (string) ($item['name'] ?? $item['title'] ?? "Section $idx");
                $sec['index'] = $idx;
            } else {
                continue;
            }
            $normalized[] = $sec;
        }

        $total = count($normalized);
        foreach ($normalized as $i => $sec) {
            $name_l = strtolower(trim((string) $sec['name']));
            $role_l = strtolower(trim((string) ($sec['role'] ?? '')));
            $pos_l = strtolower(trim((string) ($sec['position'] ?? '')));
            $height = isset($sec['height']) && is_numeric($sec['height']) ? (float) $sec['height'] : null;

            $elements_str = strtolower(implode(' ', array_map('strval', (array) ($sec['elements'] ?? []))));
            $texts_str = strtolower(implode(' ', array_map('strval', (array) ($sec['texts'] ?? []))));
            $content_blob = trim($elements_str . ' ' . $texts_str);

            // --- Header detection (only consider top-positioned or explicitly named header frames) ---
            if ($detected_header === null && ($i <= 1 || $pos_l === 'top' || $role_l === 'header')) {
                $is_hero_name = (bool) preg_match('/\b(hero|banner|intro|jumbotron|above[\s_-]?the[\s_-]?fold)\b/i', $name_l);
                $header_name_hit = (bool) preg_match('/\b(header|navbar|nav[\s_-]?bar|navigation|topbar|top[\s_-]?bar|site[\s_-]?header|menu[\s_-]?bar|app[\s_-]?bar|main[\s_-]?nav)\b/i', $name_l);
                $header_content_hits = 0;
                foreach (['logo', 'nav', 'menu', 'navigation', 'topbar', 'search', 'hamburger', 'offcanvas'] as $kw) {
                    if ($content_blob !== '' && str_contains($content_blob, $kw)) {
                        $header_content_hits++;
                    }
                }
                $compact_height = ($height === null || $height <= 260);

                if ($role_l === 'header' || ($header_name_hit && !$is_hero_name)) {
                    $header_confidence = 'high';
                    $header_index = $i;
                    $detected_header = [
                        'index' => $i,
                        'name' => $sec['name'],
                        'node_id' => $sec['node_id'] ?? null,
                        'reason' => $role_l === 'header' ? 'Explicit role="header"' : "Frame name matches header pattern ('{$sec['name']}')",
                    ];
                } elseif (($i === 0 || $pos_l === 'top') && !$is_hero_name && $compact_height && $header_content_hits >= 2) {
                    $header_confidence = 'medium';
                    $header_index = $i;
                    $detected_header = [
                        'index' => $i,
                        'name' => $sec['name'],
                        'node_id' => $sec['node_id'] ?? null,
                        'reason' => 'Top-positioned compact frame with navigation/logo elements',
                    ];
                }
            }

            // --- Footer detection (only consider bottom-positioned or explicitly named footer frames) ---
            if ($i >= max(0, $total - 2) || $pos_l === 'bottom' || $role_l === 'footer') {
                $footer_name_hit = (bool) preg_match('/\b(footer|site[\s_-]?footer|bottom[\s_-]?bar|sub[\s_-]?footer|copyright[\s_-]?bar)\b/i', $name_l);
                $footer_content_hits = 0;
                foreach (['copyright', '©', 'all rights reserved', 'privacy policy', 'terms of service', 'social', 'sitemap', 'quick links', 'newsletter'] as $kw) {
                    if ($content_blob !== '' && str_contains($content_blob, $kw)) {
                        $footer_content_hits++;
                    }
                }

                if ($role_l === 'footer' || $footer_name_hit) {
                    $footer_confidence = 'high';
                    $footer_index = $i;
                    $detected_footer = [
                        'index' => $i,
                        'name' => $sec['name'],
                        'node_id' => $sec['node_id'] ?? null,
                        'reason' => $role_l === 'footer' ? 'Explicit role="footer"' : "Frame name matches footer pattern ('{$sec['name']}')",
                    ];
                } elseif (($i === $total - 1 || $pos_l === 'bottom') && $footer_content_hits >= 2) {
                    $footer_confidence = 'medium';
                    $footer_index = $i;
                    $detected_footer = [
                        'index' => $i,
                        'name' => $sec['name'],
                        'node_id' => $sec['node_id'] ?? null,
                        'reason' => 'Bottom-positioned frame with copyright/footer link/social signals',
                    ];
                }
            }
        }

        $has_header = $detected_header !== null;
        $has_footer = $detected_footer !== null;

        $page_sections = [];
        foreach ($normalized as $i => $sec) {
            if ($i === $header_index || $i === $footer_index) {
                continue;
            }
            $page_sections[] = array_filter([
                'index' => $i,
                'name' => $sec['name'],
                'node_id' => $sec['node_id'] ?? null,
            ], static fn($v) => $v !== null);
        }

        $next_actions = [];
        if ($has_header) {
            $next_actions[] = [
                'action' => 'create_header_template',
                'tool' => 'rtmkit-create-header-footer-template',
                'params_hint' => ['type' => 'header', 'active' => true, 'deactivate_others' => true],
                'note' => 'Header detected in Figma design. Call rtmkit-list-nav-menus first if using rtm-navmenu, then create & activate the Header template separately.',
            ];
        }
        if ($has_footer) {
            $next_actions[] = [
                'action' => 'create_footer_template',
                'tool' => 'rtmkit-create-header-footer-template',
                'params_hint' => ['type' => 'footer', 'active' => true, 'deactivate_others' => true],
                'note' => 'Footer detected in Figma design. Create & activate the Footer template separately from the Header and Page.',
            ];
        }
        if (!$has_header && !$has_footer) {
            $next_actions[] = [
                'action' => 'skip_header_footer',
                'note' => 'No Header or Footer detected in this Figma design. Skip rtmkit-create-header-footer-template and proceed directly to building the page sections.',
            ];
        }

        $result = [
            'analyzed_sections_count' => $count,
            'has_header' => $has_header,
            'header_confidence' => $header_confidence,
            'header_action' => $has_header ? 'create_header_template' : 'skip',
            'detected_header' => $detected_header ? array_filter($detected_header, static fn($v) => $v !== null) : null,
            'has_footer' => $has_footer,
            'footer_confidence' => $footer_confidence,
            'footer_action' => $has_footer ? 'create_footer_template' : 'skip',
            'detected_footer' => $detected_footer ? array_filter($detected_footer, static fn($v) => $v !== null) : null,
            'page_sections' => $page_sections,
            'recommended_page_template' => ($has_header || $has_footer) ? 'elementor_header_footer' : 'elementor_canvas',
            'next_actions' => $next_actions,
        ];

        $include_existing = array_key_exists('include_existing_templates', $in) ? (bool) $in['include_existing_templates'] : true;
        if ($include_existing && function_exists('get_posts')) {
            $result['existing_active_templates'] = self::list_templates(['type' => 'all', 'active_only' => true]);
        }

        return array_filter($result, static fn($v) => $v !== null);
    }

    /**
     * Create a Header or Footer template in RTMKit Header Footer Builder.
     *
     * @param array $in Tool arguments.
     * @return array|WP_Error
     */
    public static function create_template($in)
    {
        $type = sanitize_key((string) ($in['type'] ?? ''));
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            return new WP_Error(
                'rtmkit_invalid_template_type',
                'Invalid template type. Must be "header" or "footer". Create Header and Footer in separate calls.'
            );
        }

        $title = sanitize_text_field((string) ($in['title'] ?? ''));
        if ($title === '') {
            return new WP_Error('rtmkit_missing_title', 'Template title is required.');
        }

        $active = array_key_exists('active', $in) ? (bool) $in['active'] : true;
        $deactivate_others = array_key_exists('deactivate_others', $in) ? (bool) $in['deactivate_others'] : true;
        $dry_run = !empty($in['dry_run']);

        $conditions = self::parse_conditions($in['conditions_json'] ?? null);
        if (is_wp_error($conditions)) {
            return $conditions;
        }

        // Validate section_json up front before creating any WordPress post.
        $has_section = isset($in['section_json']) && trim((string) $in['section_json']) !== '';
        $validated_tree = null;
        if ($has_section) {
            $validated_tree = Writer::parse_and_validate_section_tree((string) $in['section_json'], false);
            if (is_wp_error($validated_tree)) {
                return $validated_tree;
            }
        }

        if ($dry_run) {
            return [
                'dry_run' => true,
                'preview' => [
                    'type' => $type,
                    'title' => $title,
                    'active' => $active,
                    'deactivate_others' => $active && $deactivate_others,
                    'display' => class_exists(Conditions::class) ? Conditions::display($conditions) : ['Entire Site'],
                    'section_stats' => $validated_tree['stats'] ?? null,
                    'warnings' => $validated_tree['warnings'] ?? [],
                ],
            ];
        }

        $post_id = wp_insert_post([
            'post_author' => get_current_user_id(),
            'post_title' => $title,
            'post_type' => self::POST_TYPE,
            'post_status' => 'publish',
        ], true);

        if (is_wp_error($post_id)) {
            return new WP_Error('rtmkit_create_template_failed', $post_id->get_error_message());
        }

        $post_id = (int) $post_id;
        $elementor_version = defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '3.0.0';

        // Initialize RTMKit Theme Builder meta + Elementor document meta.
        update_post_meta($post_id, 'rometheme_template_type', $type);
        update_post_meta($post_id, 'rometheme_template_active', $active ? 'true' : 'false');
        update_post_meta($post_id, '_elementor_template_type', $type);
        update_post_meta($post_id, '_elementor_edit_mode', 'builder');
        update_post_meta($post_id, '_elementor_version', $elementor_version);
        update_post_meta($post_id, '_elementor_data', '[]');

        if ($conditions && (!empty($conditions['include']) || !empty($conditions['exclude']))) {
            update_post_meta($post_id, 'rometheme_template_condition', $conditions);
        } else {
            delete_post_meta($post_id, 'rometheme_template_condition');
        }

        $deactivated_ids = [];
        if ($active && $deactivate_others) {
            $deactivated_ids = self::deactivate_other_templates($type, $post_id);
        }

        self::sync_wpml($post_id, ['rometheme_template_type', 'rometheme_template_active', 'rometheme_template_condition']);

        $section_result = null;
        if ($has_section) {
            $section_result = Writer::apply_section_tree([
                'post_id' => $post_id,
                'section_json' => (string) $in['section_json'],
                'replace_all' => true,
            ]);
            if (is_wp_error($section_result)) {
                return $section_result;
            }
        }

        self::clear_elementor_cache();

        $edit_link = (string) get_edit_post_link($post_id, 'raw');

        return array_filter([
            'ok' => true,
            'post_id' => $post_id,
            'type' => $type,
            'title' => $title,
            'active' => $active,
            'deactivated_ids' => $deactivated_ids,
            'display' => class_exists(Conditions::class) ? Conditions::display($conditions) : ['Entire Site'],
            'elementor_url' => $edit_link ? str_replace('action=edit', 'action=elementor', $edit_link) : '',
            'section_result' => $section_result,
            'next_step_hint' => $has_section
                ? 'Template created, populated, and active. Ensure target pages use template="elementor_header_footer" via rtmkit-update-page-settings.'
                : 'Template created and active. Use this post_id with rtmkit-apply-section-tree (or rtmkit-add-container / rtmkit-add-widget) to build its layout.',
        ], static fn($v) => $v !== null);
    }

    /**
     * Activate or deactivate an existing Header or Footer template.
     *
     * @param array $in Tool arguments.
     * @return array|WP_Error
     */
    public static function set_active($in)
    {
        $post_id = (int) ($in['post_id'] ?? 0);
        $post = get_post($post_id);
        if (!$post || $post->post_type !== self::POST_TYPE) {
            return new WP_Error('rtmkit_template_not_found', "RTMKit Theme Builder template not found for post_id: $post_id");
        }

        $type = (string) get_post_meta($post_id, 'rometheme_template_type', true);
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            return new WP_Error('rtmkit_not_header_footer', "Template $post_id has type '$type', expected 'header' or 'footer'.");
        }

        $active = (bool) ($in['active'] ?? false);
        $deactivate_others = array_key_exists('deactivate_others', $in) ? (bool) $in['deactivate_others'] : true;
        $dry_run = !empty($in['dry_run']);

        $has_conditions = array_key_exists('conditions_json', $in) && trim((string) $in['conditions_json']) !== '';
        $conditions = null;
        if ($has_conditions) {
            $conditions = self::parse_conditions($in['conditions_json']);
            if (is_wp_error($conditions)) {
                return $conditions;
            }
        }

        if ($dry_run) {
            return [
                'dry_run' => true,
                'preview' => [
                    'post_id' => $post_id,
                    'type' => $type,
                    'active' => $active,
                    'deactivate_others' => $active && $deactivate_others,
                    'conditions_updated' => $has_conditions,
                ],
            ];
        }

        update_post_meta($post_id, 'rometheme_template_active', $active ? 'true' : 'false');

        $synced = ['rometheme_template_active'];
        if ($has_conditions) {
            if (!empty($conditions['include']) || !empty($conditions['exclude'])) {
                update_post_meta($post_id, 'rometheme_template_condition', $conditions);
            } else {
                delete_post_meta($post_id, 'rometheme_template_condition');
            }
            $synced[] = 'rometheme_template_condition';
        }

        $deactivated_ids = [];
        if ($active && $deactivate_others) {
            $deactivated_ids = self::deactivate_other_templates($type, $post_id);
        }

        self::sync_wpml($post_id, $synced);
        self::clear_elementor_cache();

        $saved_conditions = get_post_meta($post_id, 'rometheme_template_condition', true);

        return [
            'ok' => true,
            'post_id' => $post_id,
            'type' => $type,
            'title' => html_entity_decode(get_the_title($post), ENT_QUOTES),
            'active' => $active,
            'deactivated_ids' => $deactivated_ids,
            'display' => class_exists(Conditions::class) ? Conditions::display($saved_conditions) : ['Entire Site'],
        ];
    }

    /**
     * Deactivate other active templates of the same type so only the new template renders.
     *
     * @param string $type       Template type ("header" or "footer").
     * @param int    $exclude_id Template post ID to keep active.
     * @return int[] Deactivated post IDs.
     */
    private static function deactivate_other_templates(string $type, int $exclude_id): array
    {
        $others = get_posts([
            'post_type' => self::POST_TYPE,
            'post_status' => ['publish', 'draft', 'pending', 'private'],
            'posts_per_page' => -1,
            'fields' => 'ids',
            'exclude' => [$exclude_id],
            'meta_query' => [
                'relation' => 'AND',
                [
                    'key' => 'rometheme_template_type',
                    'value' => $type,
                ],
                [
                    'key' => 'rometheme_template_active',
                    'value' => 'true',
                ],
            ],
        ]);

        $deactivated = [];
        foreach ((array) $others as $other_id) {
            $oid = (int) $other_id;
            if ($oid <= 0 || $oid === $exclude_id) {
                continue;
            }
            update_post_meta($oid, 'rometheme_template_active', 'false');
            self::sync_wpml($oid, ['rometheme_template_active']);
            $deactivated[] = $oid;
        }

        return $deactivated;
    }

    /**
     * Parse and sanitize optional conditions_json string.
     *
     * @param mixed $raw Raw conditions_json string or array.
     * @return array|null|WP_Error
     */
    private static function parse_conditions($raw)
    {
        if ($raw === null || (is_string($raw) && trim($raw) === '')) {
            return null;
        }

        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return new WP_Error('rtmkit_bad_conditions', 'conditions_json must be a valid JSON object (e.g. {"include":[{"page":"entire"}],"exclude":[]}).');
        }

        return class_exists(Conditions::class) ? Conditions::sanitize($decoded) : $decoded;
    }

    private static function sync_wpml(int $post_id, array $keys): void
    {
        if (class_exists('\RTMKit\Modules\Helper\Wpml')) {
            \RTMKit\Modules\Helper\Wpml::sync_meta($post_id, self::POST_TYPE, $keys);
        }
    }

    private static function clear_elementor_cache(): void
    {
        if (class_exists('\Elementor\Plugin') && !empty(\Elementor\Plugin::$instance->files_manager)) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }
    }
}
