<?php
namespace RTMKit\MCP\Main;

if (!defined('ABSPATH')) {
    exit;
}

final class Abilities
{
    /**
     * Elementor Free core supporting widgets allowed alongside RTMKit widgets
     * for building full Figma-faithful Flexbox Container layouts.
     */
    public const CORE_WIDGETS = [
        'heading',
        'text-editor',
        'image',
        'button',
        'icon',
        'html',
        'spacer',
        'divider',
        'icon-list',
        'icon-box',
        'image-box',
        'video',
    ];

    /**
     * Returns allowed Elementor core supporting widget slugs.
     *
     * @return string[]
     */
    public static function allowed_core_widgets(): array
    {
        $list = function_exists('apply_filters')
            ? (array) apply_filters('rtmkit_mcp/allowed_core_widgets', self::CORE_WIDGETS)
            : self::CORE_WIDGETS;
        return array_values(array_unique(array_map('strval', $list)));
    }

    public static function register_category(): void
    {
        wp_register_ability_category('rtmkit', [
            'label' => 'RTMKit',
            'description' => 'Widget dan halaman RTMKit',
        ]);
    }

    /**
     * Expose RTMKit abilities directly as MCP tools (rtmkit-add-widget, etc.).
     * Without this, clients only see generic discover/execute-ability tools,
     * which many models (e.g. Gemini) do not use at all.
     *
     * @param array $config Default MCP server configuration.
     * @return array
     */
    public static function expose_as_tools($config)
    {
        if (!function_exists('wp_get_abilities')) {
            return $config;
        }

        $names = [];
        foreach (wp_get_abilities() as $ability) {
            if (0 === strpos($ability->get_name(), 'rtmkit/')) {
                $names[] = $ability->get_name();
            }
        }

        $config['server_name'] = 'RTMKit for Elementor';
        $config['server_description'] = 'Build and edit Elementor pages on this WordPress site using RTMKit widgets, Elementor Flexbox Containers, and Elementor core supporting widgets. '
            . 'MANDATORY WIDGET SELECTION PRIORITY RULE: '
            . '(A) Layout wrappers MUST use Elementor Flexbox Containers (elType="container"). '
            . '(B) For EVERY section and UI component, ALWAYS check RTMKit widgets FIRST (rtmkit-list-widgets with source="rtmkit") and use a matching RTMKit widget whenever one fits: '
            . 'dual-color/styled headings -> rkit_advanced_heading / rkit-animated-heading; '
            . 'expanding/asymmetric image cards -> rkit_image_accordion; '
            . 'image+text+CTA cards -> rkit_image_box / rkit-card-slider; '
            . 'hero/CTA banners -> rkit-cta / rkit-home-slider; '
            . 'FAQ/Q&A -> rkit-accordion; '
            . 'tabs -> rkit-tabs; '
            . 'team cards -> rtm-team; '
            . 'partner/client logos -> rkit-clientgrid; '
            . 'testimonials -> rkit-testimonial-carousel; '
            . 'KPI stats/numbers -> rkit-counter / rkit-progress-bar; '
            . 'marquee text -> rkit-running_text; '
            . 'video play button -> rtm_video_button; '
            . 'dual CTA buttons -> rkit_dual_button; '
            . 'quotes -> rtm_blockquote; '
            . 'blog/journal -> rkit-post-grid-post / rkit-pos-block / rkit-postlist; '
            . 'pricing -> rkit-pricelisttable; '
            . 'galleries -> rkit_image_gallery / rkit-imagecomparison; '
            . 'social icons -> rtm-social_icon / rtm-social_share. '
            . '(C) Elementor core widgets (heading, text-editor, image, button, icon, html, spacer, divider) are FALLBACKS ONLY — use them strictly for small supporting atoms (eyebrows, breadcrumbs, body paragraphs, tag pills, standalone icons/buttons, inline forms) or when NO RTMKit widget matches the section. Priority: RTMKit widgets > Elementor core widgets (except Flexbox Container). '
            . 'Recommended workflow: '
            . '(1) Call rtmkit-list-widgets (source="rtmkit" first) and match each section to native RTMKit widgets. '
            . '(2) Call rtmkit-get-widget-schema for each chosen widget (and "container"). '
            . '(3) Call rtmkit-get-page-structure on the target post_id. '
            . '(4) Build section-by-section with rtmkit-apply-section-tree (or rtmkit-add-container + rtmkit-add-widget) and set hide_title/template via rtmkit-update-page-settings. '
            . 'Value formats: slider={"size":16,"unit":"px"}, dimensions={"top":"16","right":"24","bottom":"16","left":"24","unit":"px","isLinked":false}, gaps={"column":"24","row":"24","unit":"px","size":24,"isLinked":true}, icons={"value":"rtmicon rtmicon-arrow-up-right","library":"rtmicons"}, group controls use "<prefix>_<subkey>", responsive controls accept "<key>_tablet"/"<key>_mobile". '
            . 'Every write creates an undo snapshot (rtmkit-restore-snapshot).';
        $config['tools'] = array_values(array_unique(array_merge((array) ($config['tools'] ?? []), $names)));

        return $config;
    }

    /**
     * Wrap list payloads in an object for MCP requests.
     *
     * MCP structuredContent must be an object, but the MCP adapter (including older
     * bundled copies in WooCommerce that may load first) forwards ability results
     * as-is, causing clients like Claude to mark the tool call as failed. Lists are
     * wrapped as {key: [...]} only for MCP requests so REST Abilities (used by
     * build/angie.js) still receive an array.
     *
     * @param array  $list List payload.
     * @param string $key  Wrapper object key for MCP responses.
     * @return array
     */
    public static function for_mcp(array $list, string $key)
    {
        return OAuth::is_mcp_request() ? [$key => $list] : $list;
    }

    /**
     * Returns the explicit list of valid widget slugs (RTMKit widgets + allowed Elementor core supporting widgets).
     *
     * @param bool $include_container Whether to include "container" in the returned list.
     * @return string[]
     */
    public static function available_widget_slugs(bool $include_container = false): array
    {
        $slugs = array_merge(SchemaRegistry::get_widget_slugs(), self::allowed_core_widgets());

        if (class_exists('\Elementor\Plugin') && !empty(\Elementor\Plugin::$instance->widgets_manager)) {
            foreach (\Elementor\Plugin::$instance->widgets_manager->get_widget_types() as $name => $widget) {
                if (str_starts_with(get_class($widget), 'RTMKit\\')) {
                    $slugs[] = (string) $name;
                }
            }
        }

        if ($include_container) {
            $slugs[] = 'container';
        }

        $slugs = array_values(array_unique($slugs));
        sort($slugs);
        return $slugs;
    }

    public static function register_read(): void
    {
        $meta = [
            'annotations' => ['readonly' => true, 'destructive' => false, 'idempotent' => true],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ];

        $categories = array_values(array_unique(array_merge(SchemaRegistry::get_categories(), ['elementor-core'])));
        sort($categories);
        $widget_slugs = self::available_widget_slugs(true);

        $category_prop = [
            'type' => 'string',
            'description' => 'Optional category to filter widgets by (use "elementor-core" for Elementor supporting widgets).',
        ];
        if ($categories) {
            $category_prop['enum'] = $categories;
        }

        $widget_prop = [
            'type' => 'string',
            'description' => 'Exact widgetType slug (RTMKit widget like "rkit_advanced_heading", Elementor core widget like "heading", "text-editor", "image", "button", "icon", "html", or "container" for Flexbox Container).',
        ];
        if ($widget_slugs) {
            $widget_prop['enum'] = $widget_slugs;
        }

        wp_register_ability('rtmkit/list-widgets', [
            'label' => 'Daftar widget RTMKit & Elementor',
            'description' => 'List active RTMKit widgets and allowed Elementor core supporting widgets with slug, title, source ("rtmkit"|"elementor"), category, keywords, section summaries, and control counts. RULE: Always check source="rtmkit" FIRST for every section and pick a matching RTMKit widget (e.g. rkit_image_accordion, rtm-team, rkit-clientgrid, rkit-testimonial-carousel, rkit-counter, rkit-running_text, rkit-accordion, rkit_advanced_heading); only fall back to source="elementor" widgets when no RTMKit widget fits (except Flexbox Containers which always use Elementor).',
            'category' => 'rtmkit',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'source' => [
                        'type' => 'string',
                        'enum' => ['all', 'rtmkit', 'elementor'],
                        'default' => 'all',
                        'description' => 'Filter by widget source: "all" (default), "rtmkit", or "elementor" (Elementor core supporting widgets).',
                    ],
                    'category' => $category_prop,
                    'search' => [
                        'type' => 'string',
                        'description' => 'Optional case-insensitive substring filter matched against widget slug, title, or keywords (e.g. "heading", "slider", "button", "image").',
                    ],
                ],
            ],
            'execute_callback' => fn($in = []) => self::for_mcp(self::list_widgets((array) $in), 'widgets'),
            'permission_callback' => fn() => current_user_can('edit_posts'),
            'meta' => $meta,
        ]);

        wp_register_ability('rtmkit/get-widget-schema', [
            'label' => 'Skema setting widget',
            'description' => 'Get the complete declarative Elementor control schema for one RTMKit widget by its slug: sections, controls (type, label, tab, section, responsive, default, options, return_value, size_units, range, condition, repeater fields), group_control_prefixes, and group_control_subkeys_reference. Always call this before rtmkit-add-widget or rtmkit-update-widget-settings and only use keys defined here. Use optional "tab" ("content"|"style"|"advanced") or "section" to keep responses compact on large widgets.',
            'category' => 'rtmkit',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['widget'],
                'properties' => [
                    'widget' => $widget_prop,
                    'tab' => [
                        'type' => 'string',
                        'enum' => ['all', 'content', 'style', 'advanced'],
                        'default' => 'all',
                        'description' => 'Filter returned controls and group controls by Elementor tab. Defaults to "all".',
                    ],
                    'section' => [
                        'type' => 'string',
                        'description' => 'Optional section ID (from rtmkit-list-widgets or sections list) to return controls for a single section only.',
                    ],
                    'include_group_reference' => [
                        'type' => 'boolean',
                        'default' => true,
                        'description' => 'Include group_control_subkeys_reference explaining how to form "<prefix>_<subkey>" settings for typography, background, border, box-shadow, etc. Defaults to true.',
                    ],
                ],
            ],
            'execute_callback' => static function ($in) {
                $slug = sanitize_key((string) ($in['widget'] ?? ''));
                $schema = self::controls($slug, (array) $in);
                return is_wp_error($schema) ? $schema : $schema;
            },
            'permission_callback' => fn() => current_user_can('edit_posts'),
            'meta' => $meta,
        ]);

        wp_register_ability('rtmkit/get-page-structure', [
            'label' => 'Struktur halaman Elementor',
            'description' => 'Get the Elementor element tree (containers, sections, columns, and widgets with their element IDs) of a WordPress page or post by post_id. Use the returned element IDs as parent_id or element_id in rtmkit-add-widget, rtmkit-update-widget-settings, rtmkit-move-widget, or rtmkit-remove-widget. Set include_settings=true to inspect current widget settings before updating. The page must already be built with Elementor.',
            'category' => 'rtmkit',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id'],
                'properties' => [
                    'post_id' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'description' => 'WordPress page or post ID.',
                    ],
                    'include_settings' => [
                        'type' => 'boolean',
                        'default' => false,
                        'description' => 'If true, include each element\'s saved settings object. Defaults to false for a compact tree.',
                    ],
                    'max_depth' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 20,
                        'description' => 'Optional maximum tree depth to traverse.',
                    ],
                ],
            ],
            'execute_callback' => static function ($in) {
                $tree = self::page_structure($in);
                return is_wp_error($tree) ? $tree : self::for_mcp($tree, 'elements');
            },
            'permission_callback' => fn($in) => current_user_can('edit_post', (int) ($in['post_id'] ?? 0)),
            'meta' => $meta,
        ]);
    }

    /**
     * Catalog of RTMKit widgets and allowed Elementor Core supporting widgets.
     *
     * @param array $in Optional filter parameters (source, category, search).
     * @return array
     */
    public static function list_widgets($in = [])
    {
        $source = strtolower((string) ($in['source'] ?? 'all'));
        $cat = isset($in['category']) && $in['category'] !== '' ? strtolower((string) $in['category']) : null;
        $search = isset($in['search']) && trim((string) $in['search']) !== '' ? strtolower(trim((string) $in['search'])) : null;
        $meta = self::catalog_by_class();
        $declared_index = SchemaRegistry::get_index();
        $core_allowed = self::allowed_core_widgets();
        $out = [];

        foreach (\Elementor\Plugin::$instance->widgets_manager->get_widget_types() as $name => $widget) {
            $class = get_class($widget);
            $is_rtmkit = str_starts_with($class, 'RTMKit\\');
            $is_core = !$is_rtmkit && in_array($name, $core_allowed, true);

            if (!$is_rtmkit && !$is_core) {
                continue;
            }
            if ($source === 'rtmkit' && !$is_rtmkit) {
                continue;
            }
            if ($source === 'elementor' && !$is_core) {
                continue;
            }

            $short = substr(strrchr($class, '\\') ?: $class, 1);
            $m = $is_rtmkit ? ($meta[$short] ?? []) : [];
            $decl = $is_rtmkit ? ($declared_index[$name] ?? []) : [];

            $widget_cat = $is_rtmkit
                ? ($decl['rtm_category'] ?? ($m['category'] ?? null))
                : 'elementor-core';

            if ($cat !== null && strtolower((string) $widget_cat) !== $cat) {
                continue;
            }

            $title = $widget->get_title();
            $keywords = $is_rtmkit
                ? (array) ($decl['keywords'] ?? [])
                : (method_exists($widget, 'get_keywords') ? (array) $widget->get_keywords() : []);

            if ($search !== null) {
                $haystack = strtolower($name . ' ' . $title . ' ' . implode(' ', $keywords));
                if (strpos($haystack, $search) === false) {
                    continue;
                }
            }

            $out[] = array_filter([
                'slug' => $name,
                'title' => $title,
                'source' => $is_rtmkit ? 'rtmkit' : 'elementor',
                'category' => $widget_cat,
                'elementor_categories' => $decl['elementor_categories'] ?? null,
                'type' => $m['type'] ?? null,
                'keywords' => $keywords ?: null,
                'sections' => $decl['sections'] ?? null,
                'stats' => $decl['stats'] ?? null,
            ], static fn($v) => $v !== null);
        }

        return $out;
    }

    /**
     * Load widget catalog metadata keyed by class_name.
     *
     * @return array
     */
    private static function catalog_by_class(): array
    {
        $default_path = defined('RTMKIT_PATH')
            ? (file_exists(RTMKIT_PATH . 'metadata/widgets.json') ? RTMKIT_PATH . 'metadata/widgets.json' : RTMKIT_PATH . 'widgets.json')
            : dirname(__DIR__, 3) . '/metadata/widgets.json';
        $path = apply_filters('rtmkit_mcp/catalog_path', $default_path);
        $all = json_decode((string) @file_get_contents($path), true) ?: [];
        $by = [];
        foreach ($all as $w) {
            if (!empty($w['class_name'])) {
                $by[$w['class_name']] = $w;
            }
        }
        return $by;
    }

    /**
     * Build the full schema for a widget or container by merging the declarative schema
     * (Inc/MCP/schemas/widgets/<slug>.json) with live Elementor controls.
     * Supports RTMKit widgets, Elementor Core supporting widgets, and "container".
     *
     * @param string $slug Widget slug or "container".
     * @param array  $opts Optional filtering options.
     * @return array|\WP_Error
     */
    public static function controls(string $slug, array $opts = [])
    {
        $live_widget = null;
        if (class_exists('\Elementor\Plugin')) {
            if ($slug === 'container' && !empty(\Elementor\Plugin::$instance->elements_manager)) {
                $live_widget = \Elementor\Plugin::$instance->elements_manager->get_element_types('container');
            } elseif (!empty(\Elementor\Plugin::$instance->widgets_manager)) {
                $live_widget = \Elementor\Plugin::$instance->widgets_manager->get_widget_types($slug);
            }
        }

        $schema = SchemaRegistry::build_widget_schema($slug, $live_widget ?: null, $opts);
        if (!$schema) {
            return new \WP_Error('rtmkit_unknown_widget', "Widget atau elemen tidak ditemukan: $slug");
        }

        return $schema;
    }

    public static function page_structure($in)
    {
        $doc = \Elementor\Plugin::$instance->documents->get((int) $in['post_id']);
        if (!$doc || !$doc->is_built_with_elementor()) {
            return new \WP_Error('rtmkit_not_elementor', 'Halaman bukan Elementor.');
        }

        $include_settings = !empty($in['include_settings']);
        $max_depth = isset($in['max_depth']) ? max(1, (int) $in['max_depth']) : null;

        $walk = function (array $nodes, int $depth = 1) use (&$walk, $include_settings, $max_depth) {
            return array_map(function ($n) use (&$walk, $depth, $include_settings, $max_depth) {
                $children = null;
                if (!empty($n['elements']) && ($max_depth === null || $depth < $max_depth)) {
                    $children = $walk($n['elements'], $depth + 1) ?: null;
                }

                $item = [
                    'id' => $n['id'],
                    'elType' => $n['elType'],
                    'widget' => $n['widgetType'] ?? null,
                    'isInner' => array_key_exists('isInner', $n) ? (bool) $n['isInner'] : null,
                    'settings' => ($include_settings && !empty($n['settings'])) ? $n['settings'] : null,
                    'children' => $children,
                ];

                return array_filter($item, static fn($v) => $v !== null);
            }, $nodes);
        };

        return $walk($doc->get_elements_data());
    }
}
