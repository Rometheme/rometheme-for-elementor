<?php
namespace RTMKit\MCP\Main;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;

/**
 * MCP abilities for listing existing WordPress pages, auto-creating a new
 * Elementor-ready page, or enabling Elementor on a user-selected existing page.
 *
 * Supports the Figma workflow where the AI asks the user whether to auto-create
 * a new page or pick an existing page before building the page layout.
 */
final class Pages
{
    public const ALLOWED_TEMPLATES = [
        'elementor_header_footer',
        'elementor_canvas',
        'default',
    ];

    public static function register_read(): void
    {
        $meta = [
            'annotations' => ['readonly' => true, 'destructive' => false, 'idempotent' => true],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ];

        wp_register_ability('rtmkit/list-pages', [
            'label' => 'List WordPress pages for target selection',
            'category' => 'rtmkit',
            'description' => 'List existing WordPress pages (post_id, title, slug, status, url, elementor_url, is_built_with_elementor, page_template, modified). '
                . 'MANDATORY WORKFLOW: After reading a Figma design and BEFORE building any page layout, ALWAYS call this tool so you can offer the user two clear options: '
                . '(1) Auto-create a new Elementor-ready page using rtmkit-create-page, OR '
                . '(2) Select one of the existing pages from this list (if is_built_with_elementor=false on the chosen page, call rtmkit-prepare-page-for-elementor before editing it). '
                . 'Skip asking only if the user already specified an exact post_id or explicitly asked to auto-create a new page.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'search' => [
                        'type' => 'string',
                        'description' => 'Optional search keyword matched against page title or slug.',
                    ],
                    'status' => [
                        'type' => 'string',
                        'enum' => ['all', 'publish', 'draft', 'pending', 'private'],
                        'default' => 'all',
                        'description' => 'Filter pages by WordPress post status. Defaults to "all" (publish, draft, pending, private).',
                    ],
                    'limit' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 100,
                        'default' => 30,
                        'description' => 'Maximum number of pages to return (1-100, default 30).',
                    ],
                ],
            ],
            'execute_callback' => static fn($in = []) => self::list_pages((array) $in),
            'permission_callback' => static fn() => current_user_can('edit_pages'),
            'meta' => $meta,
        ]);
    }

    public static function register_write(): void
    {
        $meta = static fn(array $a) => ['annotations' => $a, 'show_in_rest' => false, 'mcp' => ['public' => true]];
        $dry = [
            'type' => 'boolean',
            'default' => false,
            'description' => 'If true, validates and previews the action without creating or modifying any page. Defaults to false.',
        ];
        $template_prop = [
            'type' => 'string',
            'enum' => self::ALLOWED_TEMPLATES,
            'default' => 'elementor_header_footer',
            'description' => 'Elementor page template: "elementor_header_footer" (default — renders active RTMKit Header & Footer), "elementor_canvas" (blank full-canvas without header/footer), or "default" (theme default).',
        ];

        wp_register_ability('rtmkit/create-page', [
            'label' => 'Auto-create Elementor-ready WordPress page',
            'category' => 'rtmkit',
            'description' => 'Automatically create a new WordPress page initialized for Elementor (_elementor_edit_mode="builder", _elementor_data="[]", page template, and hide_title setting) and return its post_id so you can immediately build sections on it with rtmkit-apply-section-tree, rtmkit-add-container, and rtmkit-add-widget. '
                . 'Use this when the user chooses to auto-create a new page (or explicitly asks for a new page) after reading a Figma design.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['title'],
                'properties' => [
                    'title' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Title of the new WordPress page (e.g. "Home", "Landing Page", "About Us").',
                    ],
                    'slug' => [
                        'type' => 'string',
                        'description' => 'Optional URL slug (post_name). WordPress auto-generates one from title if omitted.',
                    ],
                    'status' => [
                        'type' => 'string',
                        'enum' => ['draft', 'publish'],
                        'default' => 'draft',
                        'description' => 'Initial WordPress page status: "draft" (default, safe preview before publishing) or "publish".',
                    ],
                    'template' => $template_prop,
                    'hide_title' => [
                        'type' => 'boolean',
                        'default' => true,
                        'description' => 'Hide the default WordPress theme page title in Elementor page settings. Defaults to true.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'create_page'],
            'permission_callback' => static fn() => current_user_can('publish_pages') || current_user_can('edit_pages'),
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => false]),
        ]);

        wp_register_ability('rtmkit/prepare-page-for-elementor', [
            'label' => 'Enable Elementor on an existing page',
            'category' => 'rtmkit',
            'description' => 'Prepare an existing WordPress page chosen by the user (from rtmkit-list-pages) so it is Elementor-editable before building sections on it. Safe to call on pages already built with Elementor (it will preserve existing _elementor_data and only apply optional template/hide_title updates).',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id'],
                'properties' => [
                    'post_id' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'description' => 'WordPress page ID chosen by the user (from rtmkit-list-pages).',
                    ],
                    'template' => $template_prop,
                    'hide_title' => [
                        'type' => 'boolean',
                        'default' => true,
                        'description' => 'Hide the default theme page title in Elementor page settings. Defaults to true.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'prepare_page'],
            'permission_callback' => static fn($in) => current_user_can('edit_post', (int) ($in['post_id'] ?? 0)),
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => true]),
        ]);
    }

    /**
     * List existing WordPress pages for user selection.
     *
     * @param array $in Optional filter parameters (search, status, limit).
     * @return array<string, mixed>
     */
    public static function list_pages(array $in = []): array
    {
        $status = sanitize_key((string) ($in['status'] ?? 'all'));
        $limit = isset($in['limit']) ? max(1, min(100, (int) $in['limit'])) : 30;
        $search = isset($in['search']) ? trim((string) $in['search']) : '';

        $allowed_statuses = ['publish', 'draft', 'pending', 'private'];
        $post_status = in_array($status, $allowed_statuses, true) ? $status : $allowed_statuses;

        $args = [
            'post_type' => 'page',
            'post_status' => $post_status,
            'posts_per_page' => $limit,
            'orderby' => 'modified',
            'order' => 'DESC',
        ];
        if ($search !== '') {
            $args['s'] = sanitize_text_field($search);
        }

        $posts = get_posts($args);
        $pages = [];
        foreach ((array) $posts as $post) {
            $edit_link = (string) get_edit_post_link($post->ID, 'raw');
            $tpl = (string) get_post_meta($post->ID, '_wp_page_template', true);

            $pages[] = [
                'post_id' => (int) $post->ID,
                'title' => html_entity_decode(get_the_title($post), ENT_QUOTES),
                'slug' => (string) $post->post_name,
                'status' => (string) $post->post_status,
                'url' => (string) get_permalink($post->ID),
                'elementor_url' => $edit_link ? str_replace('action=edit', 'action=elementor', $edit_link) : '',
                'is_built_with_elementor' => 'builder' === get_post_meta($post->ID, '_elementor_edit_mode', true),
                'page_template' => $tpl !== '' ? $tpl : 'default',
                'modified' => (string) $post->post_modified,
            ];
        }

        return [
            'pages' => $pages,
            'total_returned' => count($pages),
            'user_choice_prompt_hint' => 'Present the user with two options before building the page: (1) Auto-create a new Elementor page via rtmkit-create-page, or (2) Pick an existing page from "pages" above (call rtmkit-prepare-page-for-elementor if is_built_with_elementor is false).',
        ];
    }

    /**
     * Auto-create a new Elementor-ready WordPress page.
     *
     * @param array $in Tool arguments.
     * @return array|WP_Error
     */
    public static function create_page($in)
    {
        $title = sanitize_text_field((string) ($in['title'] ?? ''));
        if ($title === '') {
            return new WP_Error('rtmkit_missing_page_title', 'Page title is required.');
        }

        $status = sanitize_key((string) ($in['status'] ?? 'draft'));
        if (!in_array($status, ['draft', 'publish'], true)) {
            $status = 'draft';
        }
        if ($status === 'publish' && function_exists('current_user_can') && !current_user_can('publish_pages')) {
            $status = 'draft';
        }

        $template = sanitize_text_field((string) ($in['template'] ?? 'elementor_header_footer'));
        if (!in_array($template, self::ALLOWED_TEMPLATES, true)) {
            return new WP_Error(
                'rtmkit_invalid_page_template',
                'Invalid template. Allowed values: ' . implode(', ', self::ALLOWED_TEMPLATES)
            );
        }

        $hide_title = array_key_exists('hide_title', $in) ? (bool) $in['hide_title'] : true;
        $slug = isset($in['slug']) && trim((string) $in['slug']) !== ''
            ? sanitize_title((string) $in['slug'])
            : '';

        if (!empty($in['dry_run'])) {
            return [
                'dry_run' => true,
                'preview' => [
                    'title' => $title,
                    'slug' => $slug !== '' ? $slug : sanitize_title($title),
                    'status' => $status,
                    'template' => $template,
                    'hide_title' => $hide_title,
                ],
            ];
        }

        $post_args = [
            'post_author' => get_current_user_id(),
            'post_title' => $title,
            'post_type' => 'page',
            'post_status' => $status,
        ];
        if ($slug !== '') {
            $post_args['post_name'] = $slug;
        }

        $post_id = wp_insert_post($post_args, true);
        if (is_wp_error($post_id)) {
            return new WP_Error('rtmkit_create_page_failed', $post_id->get_error_message());
        }

        $post_id = (int) $post_id;
        $elementor_version = defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '3.0.0';

        $page_settings = [
            'hide_title' => $hide_title ? 'yes' : '',
            'template' => $template,
        ];

        update_post_meta($post_id, '_elementor_edit_mode', 'builder');
        update_post_meta($post_id, '_elementor_template_type', 'wp-page');
        update_post_meta($post_id, '_elementor_version', $elementor_version);
        update_post_meta($post_id, '_elementor_data', '[]');
        update_post_meta($post_id, '_elementor_page_settings', $page_settings);
        update_post_meta($post_id, '_wp_page_template', $template);

        $post = get_post($post_id);
        $edit_link = (string) get_edit_post_link($post_id, 'raw');

        return [
            'ok' => true,
            'post_id' => $post_id,
            'title' => $title,
            'slug' => $post ? (string) $post->post_name : $slug,
            'status' => $status,
            'template' => $template,
            'hide_title' => $hide_title,
            'is_built_with_elementor' => true,
            'url' => (string) get_permalink($post_id),
            'elementor_url' => $edit_link ? str_replace('action=edit', 'action=elementor', $edit_link) : '',
            'next_step_hint' => 'Page is created and Elementor-ready. Build sections on this post_id using rtmkit-apply-section-tree (or rtmkit-add-container + rtmkit-add-widget).',
        ];
    }

    /**
     * Prepare an existing user-selected page for Elementor without erasing existing Elementor data.
     *
     * @param array $in Tool arguments.
     * @return array|WP_Error
     */
    public static function prepare_page($in)
    {
        $post_id = (int) ($in['post_id'] ?? 0);
        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'page') {
            return new WP_Error('rtmkit_page_not_found', "WordPress page not found for post_id: $post_id");
        }

        $template = isset($in['template']) ? sanitize_text_field((string) $in['template']) : 'elementor_header_footer';
        if (!in_array($template, self::ALLOWED_TEMPLATES, true)) {
            return new WP_Error(
                'rtmkit_invalid_page_template',
                'Invalid template. Allowed values: ' . implode(', ', self::ALLOWED_TEMPLATES)
            );
        }

        $hide_title = array_key_exists('hide_title', $in) ? (bool) $in['hide_title'] : true;
        $already_elementor = 'builder' === get_post_meta($post_id, '_elementor_edit_mode', true);

        if (!empty($in['dry_run'])) {
            return [
                'dry_run' => true,
                'preview' => [
                    'post_id' => $post_id,
                    'title' => html_entity_decode(get_the_title($post), ENT_QUOTES),
                    'was_already_elementor' => $already_elementor,
                    'template' => $template,
                    'hide_title' => $hide_title,
                ],
            ];
        }

        $elementor_version = defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '3.0.0';
        update_post_meta($post_id, '_elementor_edit_mode', 'builder');
        if (!get_post_meta($post_id, '_elementor_template_type', true)) {
            update_post_meta($post_id, '_elementor_template_type', 'wp-page');
        }
        if (!get_post_meta($post_id, '_elementor_version', true)) {
            update_post_meta($post_id, '_elementor_version', $elementor_version);
        }
        $existing_data = get_post_meta($post_id, '_elementor_data', true);
        if (!is_string($existing_data) || trim($existing_data) === '') {
            update_post_meta($post_id, '_elementor_data', '[]');
        }

        $existing_settings = (array) get_post_meta($post_id, '_elementor_page_settings', true);
        $merged_settings = array_replace($existing_settings, [
            'hide_title' => $hide_title ? 'yes' : '',
            'template' => $template,
        ]);
        update_post_meta($post_id, '_elementor_page_settings', $merged_settings);
        update_post_meta($post_id, '_wp_page_template', $template);

        $edit_link = (string) get_edit_post_link($post_id, 'raw');

        return [
            'ok' => true,
            'post_id' => $post_id,
            'title' => html_entity_decode(get_the_title($post), ENT_QUOTES),
            'was_already_elementor' => $already_elementor,
            'is_built_with_elementor' => true,
            'template' => $template,
            'hide_title' => $hide_title,
            'url' => (string) get_permalink($post_id),
            'elementor_url' => $edit_link ? str_replace('action=edit', 'action=elementor', $edit_link) : '',
            'next_step_hint' => 'Page is ready for Elementor. Inspect existing content with rtmkit-get-page-structure or build sections with rtmkit-apply-section-tree.',
        ];
    }
}
