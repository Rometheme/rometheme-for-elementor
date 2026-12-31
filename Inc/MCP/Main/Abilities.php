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
        $config['server_description'] = 'Build and edit Elementor pages, Global Kits, and RTMKit Header & Footer Builder templates on this WordPress site using RTMKit widgets, Elementor Flexbox Containers, and Elementor core supporting widgets. '
            . 'MANDATORY END-TO-END FIGMA WORKFLOW: '
            . '(1) TARGET PAGE CHOICE (ASK USER AFTER READING FIGMA & BEFORE BUILDING PAGE): After reading a Figma design and BEFORE building any page design, ALWAYS call rtmkit-list-pages and ask the user to choose: '
            . '(A) Auto-create a new Elementor-ready page via rtmkit-create-page (suggest a title from the Figma design), OR '
            . '(B) Build on an existing page chosen by the user from rtmkit-list-pages (if is_built_with_elementor=false on the chosen page, call rtmkit-prepare-page-for-elementor first). '
            . 'Skip asking ONLY if the user already gave an exact post_id or explicitly asked to auto-create a new page. '
            . '(2) GLOBAL KIT FIRST: Before building any Header, Footer, or Page sections, ALWAYS call rtmkit-create-global-kit (with system_colors_json, custom_colors_json, system_typography_json, custom_typography_json, theme_styles_json for body/h1-h6/links/buttons/container_width/container_padding, set_active=true) to create and activate the site-wide Elementor Global Kit from Figma styles. Group control activators (body_background_background, button_background_background, button_border_border, *_typography_typography) and base body/heading styles are auto-normalized, and global.css is regenerated immediately. IMPORTANT VISUAL FIDELITY RULE: ALWAYS ALSO set explicit Figma hex colors and explicit typography values directly on every widget and container (especially RTMKit widgets that use background-clip text like rkit_advanced_heading: set wrap_headingtext_background_background="classic" + wrap_headingtext_background_color="<hex>" AND headline_background_background="classic" + headline_background_color="<hex>") — never rely on __globals__ alone. '
            . '(3) DETECT HEADER & FOOTER BEFORE CREATING: ALWAYS call rtmkit-detect-header-footer with the top-level Figma sections/frames. '
            . 'If has_header=true, call rtmkit-list-nav-menus (when using rtm-navmenu) and create the Header separately via rtmkit-create-header-footer-template (type="header", active=true). If has_header=false, SKIP header creation. '
            . 'If has_footer=true, create the Footer separately via rtmkit-create-header-footer-template (type="footer", active=true). If has_footer=false, SKIP footer creation. '
            . 'NEVER embed detected site-wide header/footer inside page body content; instead build only page_sections on the chosen/created page post_id and set template=recommended_page_template ("elementor_header_footer" when header/footer exist, or "elementor_canvas" when neither exists) via rtmkit-update-page-settings. '
            . '(4) PRECISE WIDGET SELECTION PRIORITY RULE: '
            . '(A) Layout wrappers MUST use Elementor Flexbox Containers (elType="container"). '
            . '(B) For EVERY header, footer, and page section/component, ALWAYS check RTMKit widgets FIRST using rtmkit-recommend-widgets (with the Figma component description + context) or rtmkit-list-widgets (source="rtmkit"). Watch exact slug punctuation (underscores vs hyphens): '
            . 'header/footer -> site-logo, rtm-navmenu, header-info, rkit-search, rtm-offcanvas, rkit-language-switcher, rtm-social_icon, rkit-back-to-top; '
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
            . 'charts -> rkit-bar-chart / rkit-line-chart / rkit-pie-chart; '
            . 'marquee text -> rkit-running_text; '
            . 'video play button -> rtm_video_button; '
            . 'dual CTA buttons -> rkit_dual_button; '
            . 'quotes -> rtm_blockquote; '
            . 'blog/journal -> rkit-post-grid-post / rkit-pos-block / rkit-postlist; '
            . 'pricing -> rkit-pricelisttable; '
            . 'countdown -> rkit-countdown; '
            . 'galleries -> rkit_image_gallery / rkit-imagecomparison; '
            . 'social icons/share -> rtm-social_icon / rtm-social_share; '
            . 'WooCommerce -> rkit-woo_product_grid. '
            . '(C) Elementor core widgets (heading, text-editor, image, button, icon, html, spacer, divider, icon-list, icon-box, image-box, video) are FALLBACKS ONLY — use them strictly for small supporting atoms (eyebrows, breadcrumbs, body paragraphs, tag pills, standalone icons/buttons, inline forms) or when NO RTMKit widget matches. '
            . '(5) STRICT IMAGE SLICING & EXACT 1:1 PLACEMENT RULE: NEVER use placeholder images, stock photo URLs, or temporary Figma URLs directly. Slice/export EVERY real photo, illustration, brand logo, and background image from Figma, upload each one permanently to WordPress Media Library via rtmkit-upload-figma-image with its exact figma_node_id and placement_json (role: inline_widget|container_background|absolute_overlay|widget_media, full_width: true for edge-to-edge banners, exact width, height, fit, focal position, border_radius, and x/y coordinates if overlay). For full-width/edge-to-edge Figma images, ALWAYS place them inside a container with content_width="full" and padding=0 (never inside a narrow boxed container) and set width=100% + height + object-fit="cover". Do NOT upload standard UI icons as images/SVGs. '
            . '(6) STRICT ICON LIBRARY RULE (RTMICONS + ELEMENTOR FONTAWESOME ONLY): For EVERY icon control (buttons, icon widgets, icon lists, icon boxes, social icons, accordions, arrows, stars, checkmarks, contact/UI icons), ALWAYS call rtmkit-list-icons FIRST to look up exact valid icons. ONLY two sources are allowed: RTMKit "rtmicons" ({"value":"rtmicon rtmicon-arrow-up-right","library":"rtmicons"}) and Elementor FontAwesome 5 ("fa-solid" -> "fas fa-*", "fa-regular" -> "far fa-*", "fa-brands" -> "fab fa-*"). NEVER invent icon names, NEVER use third-party icon libraries (lucide, feather, heroicons, material, tabler, eicons), and NEVER pass custom SVGs (library="svg") into icon controls — the validator will reject them. '
            . '(7) SCHEMA BEFORE WRITE: Always call rtmkit-get-widget-schema for each chosen widget (and "container") before writing settings. '
            . '(8) BUILD & IMAGE AUDIT: Build section-by-section with rtmkit-apply-section-tree (or rtmkit-add-container + rtmkit-add-widget) on the chosen/created page post_id or Header/Footer template post_id, set hide_title="yes" + template=recommended_page_template via rtmkit-update-page-settings, and ALWAYS run rtmkit-audit-page-images at the end to verify 0 image issues. '
            . 'Value formats: slider={"size":16,"unit":"px"}, dimensions={"top":"16","right":"24","bottom":"16","left":"24","unit":"px","isLinked":false}, gaps={"column":"24","row":"24","unit":"px","size":24,"isLinked":true}, icons={"value":"rtmicon rtmicon-arrow-up-right","library":"rtmicons"} or {"value":"fas fa-anchor","library":"fa-solid"} (verified via rtmkit-list-icons), group controls use "<prefix>_<subkey>", responsive controls accept "<key>_tablet"/"<key>_mobile". '
            . 'Every page/template tree write creates an undo snapshot (rtmkit-restore-snapshot).';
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
            'description' => 'List active RTMKit widgets and allowed Elementor core supporting widgets with exact slug, title, source ("rtmkit"|"elementor"), category, summary, use_cases, template_roles, replaces_core, keywords, section summaries, and control counts. RULE: Always check source="rtmkit" FIRST (or call rtmkit-recommend-widgets) for every header, footer, and page section; only fall back to source="elementor" widgets when no RTMKit widget fits (except Flexbox Containers which always use Elementor). Search matches slugs, titles, keywords, AND UI synonyms (e.g. "faq", "navbar", "marquee", "kpi", "partner logos", "review").',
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
                    'role' => [
                        'type' => 'string',
                        'enum' => ['all', 'page', 'header', 'footer', 'single_post'],
                        'default' => 'all',
                        'description' => 'Optional template role filter: "header", "footer", "page", "single_post", or "all" (default).',
                    ],
                    'search' => [
                        'type' => 'string',
                        'description' => 'Optional case-insensitive substring filter matched against widget slug, title, keywords, summary, and UI use-cases/synonyms (e.g. "faq", "navbar", "marquee", "kpi", "logo", "pricing").',
                    ],
                ],
            ],
            'execute_callback' => fn($in = []) => self::for_mcp(self::list_widgets((array) $in), 'widgets'),
            'permission_callback' => fn() => current_user_can('edit_posts'),
            'meta' => $meta,
        ]);

        wp_register_ability('rtmkit/recommend-widgets', [
            'label' => 'Recommend exact RTMKit widgets for a UI/Figma section',
            'description' => 'Given a natural-language Figma section or UI component description (e.g. "top navbar with logo and menu", "expanding image cards", "faq accordion", "customer reviews slider", "kpi numbers", "footer social links"), returns ranked matching RTMKit widgets with their EXACT slug (preventing underscore/hyphen mistakes), summary, use_cases, replaces_core guidance, and key_content_controls. Call this before selecting widgets for any section.',
            'category' => 'rtmkit',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['query'],
                'properties' => [
                    'query' => [
                        'type' => 'string',
                        'description' => 'Natural-language description of the Figma section or UI element (e.g. "hero dual cta buttons", "partner logos grid", "scrolling marquee text", "header navigation menu"). Pass empty string with a specific context (e.g. "header" or "footer") to list all recommended widgets for that template role.',
                    ],
                    'context' => [
                        'type' => 'string',
                        'enum' => ['all', 'page', 'header', 'footer', 'single_post'],
                        'default' => 'all',
                        'description' => 'Optional template context to narrow recommendations: "all" (default), "page", "header", "footer", or "single_post".',
                    ],
                    'limit' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 20,
                        'default' => 6,
                        'description' => 'Maximum number of ranked RTMKit widget matches to return (1-20, default 6).',
                    ],
                ],
            ],
            'execute_callback' => static function ($in = []) {
                $query = (string) ($in['query'] ?? '');
                $context = isset($in['context']) ? (string) $in['context'] : 'all';
                $limit = isset($in['limit']) ? max(1, min(20, (int) $in['limit'])) : 6;
                $active = self::list_widgets(['source' => 'rtmkit']);
                return self::for_mcp(WidgetCatalog::recommend($query, $context, $limit, $active), 'recommendations');
            },
            'permission_callback' => fn() => current_user_can('edit_posts'),
            'meta' => $meta,
        ]);

        wp_register_ability('rtmkit/get-widget-schema', [
            'label' => 'Skema setting widget',
            'description' => 'Get the complete declarative Elementor control schema for one RTMKit widget, Elementor core supporting widget, or "container" by its EXACT slug: summary, use_cases, sections, controls (type, label, tab, section, responsive, default, options, return_value, size_units, range, condition, repeater fields), group_control_prefixes, and group_control_subkeys_reference. Always call this before rtmkit-add-widget, rtmkit-update-widget-settings, or rtmkit-apply-section-tree and ONLY use keys defined here. Use optional "tab" ("content"|"style"|"advanced") or "section" to keep responses compact on large widgets.',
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
            'description' => 'Get the Elementor element tree (containers, sections, columns, and widgets with their element IDs) of a WordPress page, post, or RTMKit Header/Footer Builder template (rometheme_template) by post_id. Use the returned element IDs as parent_id or element_id in rtmkit-add-widget, rtmkit-update-widget-settings, rtmkit-move-widget, or rtmkit-remove-widget. Set include_settings=true to inspect current widget settings before updating. The target post must already be built with Elementor.',
            'category' => 'rtmkit',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id'],
                'properties' => [
                    'post_id' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'description' => 'WordPress page, post, or RTMKit Header/Footer template post ID.',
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
        $role = isset($in['role']) && $in['role'] !== '' ? strtolower((string) $in['role']) : 'all';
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
            $catalog_meta = $is_rtmkit ? WidgetCatalog::for_widget($name) : null;

            $widget_cat = $is_rtmkit
                ? ($decl['rtm_category'] ?? ($m['category'] ?? null))
                : 'elementor-core';

            if ($cat !== null && strtolower((string) $widget_cat) !== $cat) {
                continue;
            }

            $template_roles = $catalog_meta['template_roles'] ?? ($is_core ? ['page', 'header', 'footer'] : ['page']);
            if ($role !== 'all' && !in_array($role, (array) $template_roles, true)) {
                continue;
            }

            $title = $widget->get_title();
            $keywords = $is_rtmkit
                ? (array) ($decl['keywords'] ?? [])
                : (method_exists($widget, 'get_keywords') ? (array) $widget->get_keywords() : []);
            $extra_terms = $is_rtmkit ? WidgetCatalog::search_terms($name) : [];

            if ($search !== null) {
                $haystack = strtolower(implode(' ', array_merge(
                    [$name, $title, (string) ($catalog_meta['summary'] ?? '')],
                    $keywords,
                    $extra_terms
                )));
                if (strpos($haystack, $search) === false) {
                    continue;
                }
            }

            $out[] = array_filter([
                'slug' => $name,
                'title' => $title,
                'source' => $is_rtmkit ? 'rtmkit' : 'elementor',
                'category' => $widget_cat,
                'summary' => $catalog_meta['summary'] ?? null,
                'use_cases' => $catalog_meta['use_cases'] ?? null,
                'template_roles' => $is_rtmkit ? ($catalog_meta['template_roles'] ?? null) : null,
                'replaces_core' => $catalog_meta['replaces_core'] ?? null,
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
            $suggestions = WidgetCatalog::suggest_slugs($slug, self::available_widget_slugs(true));
            $hint = $suggestions
                ? ' Did you mean: ' . implode(', ', $suggestions) . '?'
                : ' Call rtmkit-list-widgets or rtmkit-recommend-widgets to get exact widget slugs.';
            return new \WP_Error('rtmkit_unknown_widget', "Widget or element not found: '$slug'.$hint", [
                'suggestions' => $suggestions,
            ]);
        }

        $catalog_meta = WidgetCatalog::for_widget($slug);
        if ($catalog_meta) {
            $schema['summary'] = $catalog_meta['summary'] ?? null;
            $schema['use_cases'] = $catalog_meta['use_cases'] ?? null;
            $schema['template_roles'] = $catalog_meta['template_roles'] ?? null;
            if (!empty($catalog_meta['replaces_core'])) {
                $schema['replaces_core'] = $catalog_meta['replaces_core'];
            }
            if (!empty($catalog_meta['usage_notes'])) {
                $schema['usage_notes'] = $catalog_meta['usage_notes'];
            }
            $schema = array_filter($schema, static fn($v) => $v !== null);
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
