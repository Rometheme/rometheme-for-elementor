<?php
namespace RTMKit\MCP\Main;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;

final class Writer
{

    private const MAX_SNAPSHOTS = 10;

    /* ---------------------------------------------------------------- registration */

    public static function register(): void
    {
        $can = static fn($in) => current_user_can('edit_post', (int) ($in['post_id'] ?? 0));
        // $meta = static fn(array $a) => ['annotations' => $a, 'show_in_rest' => true, 'mcp' => ['public' => true]];
        $meta = static fn(array $a) => ['annotations' => $a, 'show_in_rest' => false, 'mcp' => ['public' => true]];
        $dry = [
            'type' => 'boolean',
            'default' => false,
            'description' => 'If true, validates and previews the change without saving anything or creating a snapshot. Defaults to false.',
        ];
        // Declared as a JSON string rather than an open object because some clients
        // (e.g. Gemini) reject object schemas without defined properties. A raw
        // "settings" object is still accepted by settings_input().
        $settings = [
            'type' => 'string',
            'description' => 'Widget settings encoded as a JSON object string. Keys must come from rtmkit-get-widget-schema (including group control keys "<prefix>_<subkey>", responsive keys "<key>_tablet" / "<key>_mobile", and optional "__globals__" object binding color/typography controls to the active Global Kit, e.g. {"__globals__":{"text_color":"globals/colors?id=primary","typography_typography":"globals/typography?id=primary"}}). Examples: {"text":"Hello {{World}}","html_tag":"h2","alignment":"center","icon":{"value":"rtmicon rtmicon-arrow-right","library":"rtmicons"},"padding":{"top":16,"right":24,"bottom":16,"left":24,"unit":"px","isLinked":false}}.',
        ];
        $pid = [
            'type' => 'integer',
            'minimum' => 1,
            'description' => 'WordPress page, post, or RTMKit Header/Footer Builder template (rometheme_template) post ID already enabled for Elementor.',
        ];
        $widget_slugs = Abilities::available_widget_slugs(false);
        $widget_prop = [
            'type' => 'string',
            'description' => 'EXACT widgetType slug from rtmkit-list-widgets or rtmkit-recommend-widgets (watch underscores vs hyphens: e.g. "rkit_advanced_heading", "rkit_image_box", "rkit_image_accordion", "rkit_dual_button", "rkit-accordion", "rkit-running_text", "rtm-navmenu", "rtm-social_icon", "site-logo", "header-info"; or fallback Elementor core widget like "heading", "text-editor", "image", "button", "icon", "html").',
        ];
        if ($widget_slugs) {
            $widget_prop['enum'] = $widget_slugs;
        }
        $container_settings = [
            'type' => 'string',
            'description' => 'Elementor Flexbox Container settings encoded as a JSON object string (e.g. {"content_width":"boxed","boxed_width":{"unit":"px","size":1200},"flex_direction":"row","flex_justify_content":"space-between","flex_align_items":"center","flex_gap":{"column":"24","row":"24","unit":"px","size":24,"isLinked":true},"padding":{"top":"96","right":"24","bottom":"96","left":"24","unit":"px","isLinked":false},"background_background":"classic","background_color":"#F3F0E8","__globals__":{"background_color":"globals/colors?id=surface"},"_title":"Hero Section"}). Responsive suffixes "_tablet" and "_mobile" and "__globals__" bindings are supported.',
        ];

        wp_register_ability('rtmkit/add-widget', [
            'label' => 'Tambah widget RTMKit / Elementor',
            'category' => 'rtmkit',
            'description' => 'Add a widget to an Elementor page or RTMKit Header/Footer template (post_id) and save it. PRIORITY RULE: Always check RTMKit widgets FIRST via rtmkit-recommend-widgets or rtmkit-list-widgets (source="rtmkit") and use the EXACT RTMKit slug (e.g. site-logo, rtm-navmenu, header-info, rkit_advanced_heading, rkit_image_accordion, rkit_image_box, rkit_dual_button, rkit-accordion, rtm-team, rkit-clientgrid, rkit-testimonial-carousel, rkit-counter, rkit-running_text, rtm_video_button); only use Elementor core widgets as fallback when no RTMKit widget fits. "settings_json" uses keys from rtmkit-get-widget-schema and is strictly validated. Without parent_id the widget is wrapped in a new top-level container; with parent_id it is inserted inside that container. Creates an undo snapshot before saving.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id', 'widget'],
                'properties' => [
                    'post_id' => $pid,
                    'widget' => $widget_prop,
                    'settings_json' => $settings,
                    'parent_id' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Optional Elementor container ID (from rtmkit-get-page-structure) to insert the widget into. Omit to create a new top-level container.',
                    ],
                    'position' => [
                        'type' => 'integer',
                        'minimum' => 0,
                        'description' => 'Optional zero-based insertion index within the target container (or top-level page). Omit to append at the end.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'add_widget'],
            'permission_callback' => $can,
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => false]),
        ]);

        wp_register_ability('rtmkit/update-widget-settings', [
            'label' => 'Ubah setting widget RTMKit',
            'category' => 'rtmkit',
            'description' => 'Partially update settings of an existing RTMKit or allowed Elementor core widget on an Elementor page or Header/Footer template (texts, colors, typography, links, icons, repeaters, spacing, etc.). Only the keys provided in settings_json are changed; all other settings remain intact. Get element_id from rtmkit-get-page-structure and valid keys from rtmkit-get-widget-schema. Creates an undo snapshot before saving.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id', 'element_id', 'settings_json'],
                'properties' => [
                    'post_id' => $pid,
                    'element_id' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Target RTMKit widget element ID from rtmkit-get-page-structure.',
                    ],
                    'settings_json' => $settings,
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'update_settings'],
            'permission_callback' => $can,
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => true]),
        ]);

        wp_register_ability('rtmkit/move-widget', [
            'label' => 'Pindahkan widget RTMKit',
            'category' => 'rtmkit',
            'description' => 'Move an existing RTMKit or allowed Elementor core widget on an Elementor page or Header/Footer template into another container (parent_id) and/or to a specific zero-based position inside it. parent_id must be a container element ID from rtmkit-get-page-structure. Creates an undo snapshot before saving.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id', 'element_id', 'parent_id'],
                'properties' => [
                    'post_id' => $pid,
                    'element_id' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'RTMKit widget element ID to move (from rtmkit-get-page-structure).',
                    ],
                    'parent_id' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Destination container element ID (from rtmkit-get-page-structure).',
                    ],
                    'position' => [
                        'type' => 'integer',
                        'minimum' => 0,
                        'description' => 'Optional zero-based index inside the destination container. Omit to append at the end.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'move_widget'],
            'permission_callback' => $can,
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => false]),
        ]);

        wp_register_ability('rtmkit/remove-widget', [
            'label' => 'Hapus widget RTMKit',
            'category' => 'rtmkit',
            'description' => 'Remove a single RTMKit or allowed Elementor core widget (never a container) from an Elementor page or Header/Footer template. A snapshot is automatically created before deletion so the action can be undone with rtmkit-restore-snapshot.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id', 'element_id'],
                'properties' => [
                    'post_id' => $pid,
                    'element_id' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'RTMKit widget element ID to remove (from rtmkit-get-page-structure).',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'remove_widget'],
            'permission_callback' => $can,
            'meta' => $meta(['readonly' => false, 'destructive' => true, 'idempotent' => false]),
        ]);

        wp_register_ability('rtmkit/list-snapshots', [
            'label' => 'Daftar snapshot',
            'category' => 'rtmkit',
            'description' => 'List up to 10 undo snapshots stored for an Elementor page (id, op, time, user). Every write operation made through RTMKit MCP tools automatically creates a snapshot.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id'],
                'properties' => [
                    'post_id' => $pid,
                ],
            ],
            'execute_callback' => static fn($in) => Abilities::for_mcp(self::index((int) $in['post_id']), 'snapshots'),
            'permission_callback' => $can,
            'meta' => $meta(['readonly' => true, 'destructive' => false, 'idempotent' => true]),
        ]);

        wp_register_ability('rtmkit/restore-snapshot', [
            'label' => 'Pulihkan snapshot',
            'category' => 'rtmkit',
            'description' => 'Undo changes by restoring an Elementor page to a saved snapshot (defaults to the latest snapshot if snapshot_id is omitted). The current page state is snapshotted as "pre-restore" first, so a restore itself can also be undone.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id'],
                'properties' => [
                    'post_id' => $pid,
                    'snapshot_id' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Optional snapshot ID from rtmkit-list-snapshots. Omit to restore the most recent snapshot.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'restore'],
            'permission_callback' => $can,
            'meta' => $meta(['readonly' => false, 'destructive' => true, 'idempotent' => false]),
        ]);

        wp_register_ability('rtmkit/validate-settings', [
            'label' => 'Validasi setting widget',
            'category' => 'rtmkit',
            'description' => 'Validate and sanitize widget (RTMKit or Elementor core) or "container" settings_json against Elementor controls without saving anything to WordPress. Returns the cleaned settings object ready for Elementor, or detailed validation errors.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['widget', 'settings_json'],
                'properties' => [
                    'widget' => [
                        'type' => 'string',
                        'enum' => Abilities::available_widget_slugs(true),
                        'description' => 'Exact widgetType slug or "container".',
                    ],
                    'settings_json' => $settings,
                ],
            ],
            'execute_callback' => [Writer::class, 'validate_for'],
            'permission_callback' => fn() => current_user_can('edit_posts'),
            'meta' => $meta(['readonly' => true, 'destructive' => false, 'idempotent' => true]),
        ]);

        wp_register_ability('rtmkit/add-container', [
            'label' => 'Tambah Elementor Container',
            'category' => 'rtmkit',
            'description' => 'Add an Elementor Flexbox Container (elType="container") to a page (top-level with isInner=false when parent_id is omitted, or nested with isInner=true inside parent_id). Use this to build multi-column, boxed/full-width, responsive Flexbox layouts matching Figma frames. Returns the new container element_id so child containers and widgets can be placed inside it.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id'],
                'properties' => [
                    'post_id' => $pid,
                    'settings_json' => $container_settings,
                    'parent_id' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Optional parent container ID to nest this container inside. Omit for a top-level section container.',
                    ],
                    'position' => [
                        'type' => 'integer',
                        'minimum' => 0,
                        'description' => 'Optional zero-based insertion index. Omit to append at the end.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'add_container'],
            'permission_callback' => $can,
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => false]),
        ]);

        wp_register_ability('rtmkit/update-container-settings', [
            'label' => 'Ubah setting Elementor Container',
            'category' => 'rtmkit',
            'description' => 'Partially update settings of an existing Elementor Flexbox Container (layout, flex_direction, flex_gap, width, background, background_overlay, border, padding, _title, responsive variants). Creates an undo snapshot before saving.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id', 'element_id', 'settings_json'],
                'properties' => [
                    'post_id' => $pid,
                    'element_id' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Target container element ID from rtmkit-get-page-structure.',
                    ],
                    'settings_json' => $container_settings,
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'update_container_settings'],
            'permission_callback' => $can,
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => true]),
        ]);

        wp_register_ability('rtmkit/remove-container', [
            'label' => 'Hapus Elementor Container',
            'category' => 'rtmkit',
            'description' => 'Remove an Elementor container (and its child elements) from a page. A snapshot is automatically created first so it can be undone with rtmkit-restore-snapshot.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id', 'element_id'],
                'properties' => [
                    'post_id' => $pid,
                    'element_id' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Target container element ID to remove.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'remove_container'],
            'permission_callback' => $can,
            'meta' => $meta(['readonly' => false, 'destructive' => true, 'idempotent' => false]),
        ]);

        wp_register_ability('rtmkit/update-page-settings', [
            'label' => 'Ubah pengaturan halaman Elementor',
            'category' => 'rtmkit',
            'description' => 'Update Elementor page_settings for a page (e.g. {"hide_title":"yes","template":"elementor_header_footer"} or "elementor_canvas"). Automatically syncs _wp_page_template post meta when "template" is provided.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id', 'settings_json'],
                'properties' => [
                    'post_id' => $pid,
                    'settings_json' => [
                        'type' => 'string',
                        'description' => 'JSON object string of Elementor page_settings, e.g. {"hide_title":"yes","template":"elementor_header_footer"}.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'update_page_settings'],
            'permission_callback' => $can,
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => true]),
        ]);

        wp_register_ability('rtmkit/apply-section-tree', [
            'label' => 'Terapkan struktur section Elementor',
            'category' => 'rtmkit',
            'description' => 'Insert a complete nested Elementor Flexbox Container + widgets section tree onto an Elementor page or RTMKit Header/Footer template (post_id) in one atomic validated call. MANDATORY PRIORITY RULE: Use Elementor Flexbox Containers (elType="container") for layout structure, and ALWAYS check RTMKit widgets FIRST via rtmkit-recommend-widgets or rtmkit-list-widgets (source="rtmkit") using exact slugs (header/footer: site-logo, rtm-navmenu, header-info, rkit-search, rtm-offcanvas, rtm-social_icon, rkit-back-to-top; page: rkit_advanced_heading, rkit_image_accordion, rkit_image_box, rkit_dual_button, rkit-running_text, rkit-counter, rtm-team, rkit-clientgrid, rkit-testimonial-carousel, rkit-accordion, rtm_video_button, rkit-pricelisttable, rkit-tabs). Only fall back to Elementor core widgets when no RTMKit widget matches. Set replace_all=true to replace the entire page/template content.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id', 'section_json'],
                'properties' => [
                    'post_id' => $pid,
                    'section_json' => [
                        'type' => 'string',
                        'description' => 'JSON string representing either a single Elementor container node ({elType:"container", settings:{...}, elements:[...]}) or an array of top-level section container nodes.',
                    ],
                    'parent_id' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Optional parent container ID to insert the section into (ignored if replace_all=true).',
                    ],
                    'position' => [
                        'type' => 'integer',
                        'minimum' => 0,
                        'description' => 'Optional zero-based insertion index. Omit to append at the end.',
                    ],
                    'replace_all' => [
                        'type' => 'boolean',
                        'default' => false,
                        'description' => 'If true, replaces the entire page elements tree with section_json (a snapshot is created first). Defaults to false.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'apply_section_tree'],
            'permission_callback' => $can,
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => false]),
        ]);
    }

    /* ----------------------------------------------------------------- operations */

    public static function add_widget($in)
    {
        $slug = sanitize_key($in['widget']);
        if (!self::is_allowed_widget($slug)) {
            return self::unknown_widget_error($slug);
        }
        $controls = self::widget_controls($slug);
        if (is_wp_error($controls)) {
            return $controls;
        }
        $incoming = self::settings_input($in);
        if (is_wp_error($incoming)) {
            return $incoming;
        }
        $clean = self::validate($controls, $incoming);
        if (is_wp_error($clean)) {
            return $clean;
        }

        $hint = WidgetCatalog::core_counterpart_hint($slug);
        $el = [
            'id' => \Elementor\Utils::generate_random_string(),
            'elType' => 'widget',
            'widgetType' => $slug,
            'settings' => $clean,
            'elements' => [],
        ];
        $parent = (string) ($in['parent_id'] ?? '');
        $pos = isset($in['position']) ? (int) $in['position'] : null;

        return self::mutate((int) $in['post_id'], static function (array &$tree) use ($el, $parent, $pos, $hint) {
            if ($parent === '') {
                $at = $pos === null ? count($tree) : max(0, min($pos, count($tree)));
                array_splice($tree, $at, 0, [
                    [
                        'id' => \Elementor\Utils::generate_random_string(),
                        'elType' => 'container',
                        'settings' => [],
                        'elements' => [$el],
                        'isInner' => false,
                    ]
                ]);
            } elseif (!self::attach($tree, $parent, $el, $pos)) {
                return new WP_Error('rtmkit_bad_parent', 'parent_id not found or is not a container.');
            }
            $out = ['element_id' => $el['id'], 'widget' => $el['widgetType'], 'settings' => $el['settings']];
            if ($hint !== null) {
                $out['warnings'] = [$hint];
            }
            return $out;
        }, 'add-widget', ['widget' => $slug], !empty($in['dry_run']));
    }

    public static function update_settings($in)
    {
        $id = sanitize_text_field($in['element_id']);
        $incoming = self::settings_input($in);
        if (is_wp_error($incoming)) {
            return $incoming;
        }

        return self::mutate((int) $in['post_id'], static function (array &$tree) use ($id, $incoming) {
            $node = self::own_widget($tree, $id);
            if (is_wp_error($node)) {
                return $node;
            }
            $controls = self::widget_controls($node['widgetType']);
            if (is_wp_error($controls)) {
                return $controls;
            }
            $clean = self::validate($controls, $incoming);
            if (is_wp_error($clean)) {
                return $clean;
            }

            self::patch($tree, $id, static function (array &$n) use ($clean) {
                $n['settings'] = array_replace((array) ($n['settings'] ?? []), $clean);
            });
            return ['element_id' => $id, 'changed' => $clean];
        }, 'update-widget-settings', ['element' => $id], !empty($in['dry_run']));
    }

    public static function move_widget($in)
    {
        $id = sanitize_text_field($in['element_id']);
        $parent = sanitize_text_field($in['parent_id']);
        $pos = isset($in['position']) ? (int) $in['position'] : null;

        return self::mutate((int) $in['post_id'], static function (array &$tree) use ($id, $parent, $pos) {
            $node = self::own_widget($tree, $id);
            if (is_wp_error($node)) {
                return $node;
            }
            $el = self::detach($tree, $id);
            if (!$el || !self::attach($tree, $parent, $el, $pos)) {
                return new WP_Error('rtmkit_bad_parent', 'Tujuan tidak ditemukan atau bukan container.');
            }
            return ['element_id' => $id, 'parent_id' => $parent, 'position' => $pos];
        }, 'move-widget', ['element' => $id], !empty($in['dry_run']));
    }

    public static function remove_widget($in)
    {
        $id = sanitize_text_field($in['element_id']);

        return self::mutate((int) $in['post_id'], static function (array &$tree) use ($id) {
            $node = self::own_widget($tree, $id);
            if (is_wp_error($node)) {
                return $node;
            }
            self::detach($tree, $id);
            return ['removed' => $id, 'widget' => $node['widgetType']];
        }, 'remove-widget', ['element' => $id], !empty($in['dry_run']));
    }

    public static function add_container($in)
    {
        $controls = self::container_controls();
        if (is_wp_error($controls)) {
            return $controls;
        }
        $incoming = self::settings_input($in);
        if (is_wp_error($incoming)) {
            return $incoming;
        }
        $clean = self::validate($controls, $incoming);
        if (is_wp_error($clean)) {
            return $clean;
        }

        $parent = (string) ($in['parent_id'] ?? '');
        $pos = isset($in['position']) ? (int) $in['position'] : null;
        $el = [
            'id' => \Elementor\Utils::generate_random_string(),
            'elType' => 'container',
            'settings' => $clean,
            'elements' => [],
            'isInner' => $parent !== '',
        ];

        return self::mutate((int) $in['post_id'], static function (array &$tree) use ($el, $parent, $pos) {
            if ($parent === '') {
                $at = $pos === null ? count($tree) : max(0, min($pos, count($tree)));
                array_splice($tree, $at, 0, [$el]);
            } elseif (!self::attach($tree, $parent, $el, $pos)) {
                return new WP_Error('rtmkit_bad_parent', 'parent_id tidak ditemukan atau bukan container.');
            }
            return ['element_id' => $el['id'], 'elType' => 'container', 'isInner' => $el['isInner'], 'settings' => $el['settings']];
        }, 'add-container', ['widget' => 'container', 'element_id' => $el['id']], !empty($in['dry_run']));
    }

    public static function update_container_settings($in)
    {
        $id = sanitize_text_field($in['element_id']);
        $incoming = self::settings_input($in);
        if (is_wp_error($incoming)) {
            return $incoming;
        }
        $controls = self::container_controls();
        if (is_wp_error($controls)) {
            return $controls;
        }
        $clean = self::validate($controls, $incoming);
        if (is_wp_error($clean)) {
            return $clean;
        }

        return self::mutate((int) $in['post_id'], static function (array &$tree) use ($id, $clean) {
            $node = self::peek($tree, $id);
            if (!$node || ($node['elType'] ?? '') !== 'container') {
                return new WP_Error('rtmkit_not_container', 'element_id tidak ditemukan atau bukan container.');
            }
            self::patch($tree, $id, static function (array &$n) use ($clean) {
                $n['settings'] = array_replace((array) ($n['settings'] ?? []), $clean);
            });
            return ['element_id' => $id, 'elType' => 'container', 'changed' => $clean];
        }, 'update-container-settings', ['widget' => 'container', 'element' => $id], !empty($in['dry_run']));
    }

    public static function remove_container($in)
    {
        $id = sanitize_text_field($in['element_id']);

        return self::mutate((int) $in['post_id'], static function (array &$tree) use ($id) {
            $node = self::peek($tree, $id);
            if (!$node || ($node['elType'] ?? '') !== 'container') {
                return new WP_Error('rtmkit_not_container', 'element_id tidak ditemukan atau bukan container.');
            }
            self::detach($tree, $id);
            return ['removed' => $id, 'elType' => 'container'];
        }, 'remove-container', ['widget' => 'container', 'element' => $id], !empty($in['dry_run']));
    }

    public static function update_page_settings($in)
    {
        $post_id = (int) $in['post_id'];
        $doc = self::document($post_id);
        if (is_wp_error($doc)) {
            return $doc;
        }
        $incoming = self::settings_input($in);
        if (is_wp_error($incoming)) {
            return $incoming;
        }

        $clean = [];
        foreach ($incoming as $k => $v) {
            $key = sanitize_key((string) $k);
            if ($key === '') {
                continue;
            }
            if (is_scalar($v)) {
                $clean[$key] = sanitize_text_field((string) $v);
            } elseif (is_array($v)) {
                $clean[$key] = $v;
            }
        }

        if (!empty($in['dry_run'])) {
            return ['dry_run' => true, 'preview' => ['page_settings' => $clean]];
        }

        $existing = (array) $doc->get_meta('_elementor_page_settings');
        $merged = array_replace($existing, $clean);
        $doc->update_meta('_elementor_page_settings', $merged);

        if (isset($clean['template']) && is_string($clean['template']) && $clean['template'] !== '') {
            update_post_meta($post_id, '_wp_page_template', sanitize_text_field($clean['template']));
        }

        self::clear_autosaves($post_id);
        self::audit($post_id, 'update-page-settings', ['keys' => array_keys($clean)]);
        $rev = LiveSync::record_mutation($post_id, 'update-page-settings', ['widget' => 'page_settings']);

        return ['ok' => true, 'revision' => $rev, 'page_settings' => $merged];
    }

    /**
     * Parse and validate a section_json payload without touching any WordPress post.
     * Reused by ThemeBuilder::create_template() for dry_run and pre-flight validation.
     *
     * @param string $section_json  JSON string representing a container node or list of container nodes.
     * @param bool   $is_inner_root Whether the root nodes are nested inside another container.
     * @return array{nodes: array, stats: array, warnings: string[]}|WP_Error
     */
    public static function parse_and_validate_section_tree(string $section_json, bool $is_inner_root = false)
    {
        $raw = json_decode($section_json, true);
        if (!is_array($raw)) {
            return new WP_Error('rtmkit_bad_json', 'section_json is not a valid JSON object or array.');
        }

        // Accept either a single container object or a list of top-level section container objects.
        $nodes_in = isset($raw['elType']) ? [$raw] : (array_is_list($raw) ? $raw : []);
        if (!$nodes_in) {
            return new WP_Error('rtmkit_bad_section', 'section_json must be an Elementor node {elType, settings, elements} or an array of nodes.');
        }

        $clean_nodes = [];
        $stats = ['containers' => 0, 'widgets' => 0];
        $warnings = [];
        foreach ($nodes_in as $i => $node) {
            if (!is_array($node)) {
                return new WP_Error('rtmkit_bad_section', "Node #$i is invalid.");
            }
            $built = self::sanitize_tree_node($node, $is_inner_root, 0, $stats, $warnings);
            if (is_wp_error($built)) {
                return $built;
            }
            $clean_nodes[] = $built;
        }

        return [
            'nodes' => $clean_nodes,
            'stats' => $stats,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    public static function apply_section_tree($in)
    {
        $parent = (string) ($in['parent_id'] ?? '');
        $pos = isset($in['position']) ? (int) $in['position'] : null;
        $replace_all = !empty($in['replace_all']);

        $parsed = self::parse_and_validate_section_tree((string) ($in['section_json'] ?? ''), !$replace_all && $parent !== '');
        if (is_wp_error($parsed)) {
            return $parsed;
        }

        $clean_nodes = $parsed['nodes'];
        $stats = $parsed['stats'];
        $warnings = $parsed['warnings'];

        $first_id = $clean_nodes[0]['id'] ?? '';
        $first_title = (string) ($clean_nodes[0]['settings']['_title'] ?? 'Section');

        return self::mutate((int) $in['post_id'], static function (array &$tree) use ($clean_nodes, $parent, $pos, $replace_all, $stats, $warnings, $first_id) {
            if ($replace_all) {
                $tree = $clean_nodes;
            } elseif ($parent === '') {
                $at = $pos === null ? count($tree) : max(0, min($pos, count($tree)));
                array_splice($tree, $at, 0, $clean_nodes);
            } else {
                foreach ($clean_nodes as $offset => $n) {
                    $target_pos = $pos === null ? null : $pos + $offset;
                    if (!self::attach($tree, $parent, $n, $target_pos)) {
                        return new WP_Error('rtmkit_bad_parent', 'parent_id not found or is not a container.');
                    }
                }
            }
            $out = [
                'element_id' => $first_id,
                'inserted_ids' => array_column($clean_nodes, 'id'),
                'stats' => $stats,
            ];
            if ($warnings) {
                $out['warnings'] = $warnings;
            }
            return $out;
        }, 'apply-section-tree', ['widget' => $first_title, 'element_id' => $first_id], !empty($in['dry_run']));
    }

    private static function sanitize_tree_node(array $node, bool $is_inner, int $depth, array &$stats, array &$warnings = [])
    {
        if ($depth > 12) {
            return new WP_Error('rtmkit_max_depth', 'Nested container depth exceeds maximum limit (12).');
        }

        $elType = (string) ($node['elType'] ?? '');
        $raw_id = isset($node['id']) && is_string($node['id']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $node['id']) : '';
        $id = $raw_id !== '' ? substr($raw_id, 0, 20) : \Elementor\Utils::generate_random_string();
        $raw_settings = is_array($node['settings'] ?? null) ? $node['settings'] : [];

        if ($elType === 'container') {
            $controls = self::container_controls();
            if (is_wp_error($controls)) {
                return $controls;
            }
            $clean_settings = self::validate($controls, $raw_settings);
            if (is_wp_error($clean_settings)) {
                return new WP_Error('rtmkit_invalid_container', "Container ($id): " . $clean_settings->get_error_message());
            }

            $children = [];
            foreach ((array) ($node['elements'] ?? []) as $child) {
                if (!is_array($child)) {
                    continue;
                }
                $c = self::sanitize_tree_node($child, true, $depth + 1, $stats, $warnings);
                if (is_wp_error($c)) {
                    return $c;
                }
                $children[] = $c;
            }

            $stats['containers']++;
            return [
                'id' => $id,
                'elType' => 'container',
                'settings' => $clean_settings,
                'elements' => $children,
                'isInner' => $is_inner,
            ];
        }

        if ($elType === 'widget') {
            $slug = sanitize_key((string) ($node['widgetType'] ?? ''));
            if (!self::is_allowed_widget($slug)) {
                return self::unknown_widget_error($slug, "Widget not allowed or not found in section tree ($id)");
            }
            $controls = self::widget_controls($slug);
            if (is_wp_error($controls)) {
                return $controls;
            }
            $clean_settings = self::validate($controls, $raw_settings);
            if (is_wp_error($clean_settings)) {
                return new WP_Error('rtmkit_invalid_widget', "Widget $slug ($id): " . $clean_settings->get_error_message());
            }

            $hint = WidgetCatalog::core_counterpart_hint($slug);
            if ($hint !== null) {
                $warnings[] = $hint;
            }

            $stats['widgets']++;
            return [
                'id' => $id,
                'elType' => 'widget',
                'widgetType' => $slug,
                'settings' => $clean_settings,
                'elements' => [],
                'isInner' => false,
            ];
        }

        return new WP_Error('rtmkit_bad_eltype', "Unsupported elType: '$elType' (only 'container' or 'widget' is allowed).");
    }

    public static function restore($in)
    {
        $post_id = (int) $in['post_id'];
        $index = self::index($post_id);
        if (!$index) {
            return new WP_Error('rtmkit_no_snapshot', 'Belum ada snapshot untuk halaman ini.');
        }

        $ids = wp_list_pluck($index, 'id');
        $sid = isset($in['snapshot_id']) ? (string) $in['snapshot_id'] : end($ids);
        if (!in_array($sid, $ids, true)) {
            return new WP_Error('rtmkit_no_snapshot', "Snapshot tidak ditemukan: $sid");
        }

        $tree = json_decode((string) get_post_meta($post_id, "_rtmkit_mcp_snap_$sid", true), true);
        if (!is_array($tree)) {
            return new WP_Error('rtmkit_bad_snapshot', 'Data snapshot rusak.');
        }
        if (!empty($in['dry_run'])) {
            return ['dry_run' => true, 'would_restore' => $sid];
        }

        $doc = self::document($post_id);
        if (is_wp_error($doc)) {
            return $doc;
        }
        $pre = self::snapshot($post_id, $doc->get_elements_data(), 'pre-restore'); // restores can also be undone
        if (!$doc->save(['elements' => $tree])) {
            return new WP_Error('rtmkit_save_failed', 'Gagal menyimpan.');
        }
        self::clear_autosaves($post_id);
        self::audit($post_id, 'restore-snapshot', ['snapshot' => $sid]);
        LiveSync::record_mutation($post_id, 'restore-snapshot', ['snapshot' => $sid]);
        return ['ok' => true, 'restored' => $sid, 'previous_state_snapshot' => $pre];
    }

    /* -------------------------------------------------------- common mutation flow */

    private static function mutate(int $post_id, callable $fn, string $op, array $ctx, bool $dry)
    {
        $doc = self::document($post_id);
        if (is_wp_error($doc)) {
            return $doc;
        }

        $before = $doc->get_elements_data();
        $tree = $before;
        $res = $fn($tree);
        if (is_wp_error($res)) {
            return $res;
        }
        if ($dry) {
            return ['dry_run' => true, 'preview' => $res];
        }

        $snap = self::snapshot($post_id, $before, $op);
        if (!$doc->save(['elements' => $tree])) {
            return new WP_Error('rtmkit_save_failed', 'Gagal menyimpan. Snapshot: ' . $snap);
        }
        self::clear_autosaves($post_id);
        self::audit($post_id, $op, $ctx);
        $rev = LiveSync::record_mutation($post_id, $op, $ctx + [
            'element_id' => $res['element_id'] ?? ($res['removed'] ?? ($ctx['element'] ?? null)),
            'widget' => $res['widget'] ?? ($ctx['widget'] ?? ''),
        ]);
        return ['ok' => true, 'snapshot' => $snap, 'revision' => $rev] + $res;
    }

    private static function document(int $post_id)
    {
        $doc = \Elementor\Plugin::$instance->documents->get($post_id);
        if (!$doc || !$doc->is_built_with_elementor()) {
            return new WP_Error('rtmkit_not_elementor', 'Halaman bukan Elementor.');
        }
        return $doc;
    }

    /**
     * Delete stale autosaves so the Elementor Editor always loads the latest _elementor_data from MCP.
     *
     * @param int $post_id WordPress post ID.
     * @return void
     */
    private static function clear_autosaves(int $post_id): void
    {
        if (!function_exists('wp_get_post_autosave') || !function_exists('wp_delete_post_revision')) {
            return;
        }
        $autosave = wp_get_post_autosave($post_id);
        if ($autosave && !empty($autosave->ID)) {
            wp_delete_post_revision((int) $autosave->ID);
        }
    }

    /**
     * Find an RTMKit or allowed Elementor Core supporting widget in the element tree.
     *
     * @param array  $tree Elementor element tree.
     * @param string $id   Target element ID.
     * @return array|WP_Error
     */
    private static function own_widget(array $tree, string $id)
    {
        $node = self::peek($tree, $id);
        if (!$node || ($node['elType'] ?? '') !== 'widget') {
            return new WP_Error('rtmkit_not_widget', 'element_id tidak ditemukan atau bukan widget.');
        }
        if (!self::is_allowed_widget((string) ($node['widgetType'] ?? ''))) {
            return new WP_Error('rtmkit_foreign_widget', 'Widget ini tidak diizinkan untuk diubah lewat tool ini.');
        }
        return $node;
    }

    private static function is_allowed_widget(string $slug): bool
    {
        return in_array($slug, wp_list_pluck(Abilities::list_widgets(['source' => 'all']), 'slug'), true);
    }

    private static function container_controls()
    {
        $c = \Elementor\Plugin::$instance->elements_manager->get_element_types('container');
        return $c ? $c->get_controls() : new WP_Error('rtmkit_no_container', 'Elementor Flexbox Container tidak aktif pada situs ini.');
    }

    private static function widget_controls(string $slug)
    {
        if ($slug === 'container') {
            return self::container_controls();
        }
        $w = \Elementor\Plugin::$instance->widgets_manager->get_widget_types($slug);
        return $w ? $w->get_controls() : new WP_Error('rtmkit_unknown_widget', "Widget tidak ditemukan: $slug");
    }

    /* -------------------------------------------------------------- tree operations */

    private static function peek(array $nodes, string $id): ?array
    {
        foreach ($nodes as $n) {
            if (($n['id'] ?? '') === $id) {
                return $n;
            }
            if (!empty($n['elements']) && ($f = self::peek($n['elements'], $id))) {
                return $f;
            }
        }
        return null;
    }

    private static function patch(array &$nodes, string $id, callable $fn): bool
    {
        foreach ($nodes as &$n) {
            if (($n['id'] ?? '') === $id) {
                $fn($n);
                return true;
            }
            if (!empty($n['elements']) && self::patch($n['elements'], $id, $fn)) {
                return true;
            }
        }
        return false;
    }

    private static function attach(array &$nodes, string $parent_id, array $el, ?int $pos): bool
    {
        $ok = false;
        $found = self::patch($nodes, $parent_id, static function (array &$p) use ($el, $pos, &$ok) {
            if (($p['elType'] ?? '') !== 'container') {
                return;
            }
            $kids = $p['elements'] ?? [];
            $at = $pos === null ? count($kids) : max(0, min($pos, count($kids)));
            array_splice($kids, $at, 0, [$el]);
            $p['elements'] = $kids;
            $ok = true;
        });
        return $found && $ok;
    }

    private static function detach(array &$nodes, string $id): ?array
    {
        foreach ($nodes as $i => &$n) {
            if (($n['id'] ?? '') === $id) {
                $out = $n;
                unset($n);
                array_splice($nodes, $i, 1);
                return $out;
            }
            if (!empty($n['elements']) && ($out = self::detach($n['elements'], $id))) {
                return $out;
            }
        }
        return null;
    }

    /* ------------------------------------------------------------------ validation */

    private static function validate(array $controls, array $settings)
    {
        $clean = [];
        $errors = [];
        foreach ($settings as $key => $value) {
            if ($key === '_title') {
                $clean['_title'] = is_string($value) ? sanitize_text_field($value) : '';
                continue;
            }
            if ($key === '__globals__') {
                $globals = self::validate_globals($controls, $value);
                if (is_wp_error($globals)) {
                    $errors[] = '__globals__: ' . $globals->get_error_message();
                    continue;
                }
                $clean['__globals__'] = $globals;
                continue;
            }
            $control = $controls[$key] ?? null;
            if ($control === null && preg_match('/^(.+)_(tablet|mobile)$/', (string) $key, $m)) {
                $base = $controls[$m[1]] ?? null;
                if ($base !== null) {
                    $control = $base;
                }
            }
            if ($control === null) {
                $suggestions = WidgetCatalog::suggest_control_keys((string) $key, array_keys($controls));
                $hint = $suggestions ? ' (did you mean: ' . implode(', ', $suggestions) . '?)' : '';
                $errors[] = "Unknown setting '$key'$hint";
                continue;
            }
            $r = self::coerce($control, $value);
            if (is_wp_error($r)) {
                $errors[] = "$key: " . $r->get_error_message();
                continue;
            }
            $clean[$key] = $r;
        }
        return $errors
            ? new WP_Error('rtmkit_invalid_settings', implode('; ', $errors), ['errors' => $errors])
            : $clean;
    }

    /**
     * Validate Elementor native __globals__ bindings (e.g. {"title_color":"globals/colors?id=primary"}).
     *
     * @param array $controls Elementor controls map.
     * @param mixed $value    Raw __globals__ value.
     * @return array|WP_Error
     */
    private static function validate_globals(array $controls, $value)
    {
        if (!is_array($value)) {
            return new WP_Error('rtmkit_bad_globals', 'must be an object mapping control keys to "globals/colors?id=<id>" or "globals/typography?id=<id>".');
        }

        $clean = [];
        $errs = [];
        foreach ($value as $gkey => $gval) {
            $k = (string) $gkey;
            $control = $controls[$k] ?? null;
            if ($control === null && preg_match('/^(.+)_(tablet|mobile)$/', $k, $m)) {
                $control = $controls[$m[1]] ?? null;
            }
            if ($control === null) {
                $suggestions = WidgetCatalog::suggest_control_keys($k, array_keys($controls));
                $hint = $suggestions ? ' (did you mean: ' . implode(', ', $suggestions) . '?)' : '';
                $errs[] = "unknown control '$k'$hint";
                continue;
            }
            if (!is_string($gval)) {
                $errs[] = "'$k' value must be a string";
                continue;
            }
            $trimmed = trim($gval);
            if ($trimmed === '') {
                $clean[$k] = '';
                continue;
            }
            if (!preg_match('/^globals\/(colors|typography)\?id=[a-zA-Z0-9_-]+$/', $trimmed)) {
                $errs[] = "'$k' must match 'globals/colors?id=<token_id>' or 'globals/typography?id=<token_id>' (got '$trimmed')";
                continue;
            }
            $clean[$k] = $trimmed;
        }

        return $errs ? new WP_Error('rtmkit_bad_globals', implode('; ', $errs)) : $clean;
    }

    private static function coerce(array $c, $v)
    {
        $custom = apply_filters('rtmkit_mcp/coerce_control', null, $c, $v); // extension point for custom control types
        if ($custom !== null) {
            return $custom;
        }

        $type = $c['type'] ?? '';
        $bad = static fn(string $m) => new WP_Error('rtmkit_bad_value', $m);

        switch ($type) {
            case 'text':
                return is_string($v) ? sanitize_text_field($v) : $bad('harus string');
            case 'textarea':
                return is_string($v) ? sanitize_textarea_field($v) : $bad('harus string');
            case 'wysiwyg':
                return is_string($v) ? wp_kses_post($v) : $bad('harus string');

            case 'number':
                if (!is_numeric($v)) {
                    return $bad('harus angka');
                }
                if (isset($c['min']) && $v < $c['min']) {
                    return $bad("minimal {$c['min']}");
                }
                if (isset($c['max']) && $v > $c['max']) {
                    return $bad("maksimal {$c['max']}");
                }
                return $v + 0;

            case 'code':
                if (!is_string($v)) {
                    return $bad('harus string HTML/code');
                }
                if (current_user_can('unfiltered_html')) {
                    return $v;
                }
                $allowed_html = wp_kses_allowed_html('post');
                $allowed_html['form'] = ['action' => true, 'method' => true, 'style' => true, 'class' => true, 'id' => true];
                $allowed_html['input'] = ['type' => true, 'name' => true, 'value' => true, 'placeholder' => true, 'required' => true, 'aria-label' => true, 'style' => true, 'class' => true, 'id' => true];
                $allowed_html['button'] = ['type' => true, 'style' => true, 'class' => true, 'id' => true];
                return wp_kses($v, $allowed_html);

            case 'gaps':
                if (is_numeric($v)) {
                    $s = (string) ($v + 0);
                    return ['column' => $s, 'row' => $s, 'isLinked' => true, 'unit' => 'px', 'size' => $v + 0];
                }
                if (!is_array($v)) {
                    return $bad('harus {column, row, unit, size, isLinked}');
                }
                $units = $c['size_units'] ?? ['px', '%', 'em', 'rem', 'vw', 'custom'];
                $unit = (string) ($v['unit'] ?? ($units[0] ?? 'px'));
                if (!in_array($unit, $units, true)) {
                    return $bad('unit harus salah satu dari: ' . implode(', ', $units));
                }
                $col = $v['column'] ?? ($v['size'] ?? '');
                $row = $v['row'] ?? ($v['size'] ?? '');
                if ($col !== '' && !is_numeric($col)) {
                    return $bad('column harus angka');
                }
                if ($row !== '' && !is_numeric($row)) {
                    return $bad('row harus angka');
                }
                $size = isset($v['size']) && is_numeric($v['size']) ? ($v['size'] + 0) : ($col !== '' ? ($col + 0) : 0);
                return [
                    'column' => (string) $col,
                    'row' => (string) $row,
                    'isLinked' => array_key_exists('isLinked', $v) ? (bool) $v['isLinked'] : true,
                    'unit' => $unit,
                    'size' => $size,
                ];

            case 'slider':
                $units = $c['size_units'] ?? ['px', '%', 'em', 'rem', 'vw', 'vh'];
                if (is_numeric($v)) {
                    $v = ['unit' => $units[0] ?? 'px', 'size' => $v];
                }
                if (!is_array($v) || !isset($v['size']) || !is_numeric($v['size'])) {
                    return $bad('harus {size, unit}');
                }
                $unit = $v['unit'] ?? ($units[0] ?? 'px');
                if (!in_array($unit, $units, true)) {
                    return $bad('unit harus salah satu dari: ' . implode(', ', $units));
                }
                return ['unit' => $unit, 'size' => $v['size'] + 0, 'sizes' => []];

            case 'select':
            case 'select2':
            case 'choose':
            case 'visual_choice':
                $allowed = array_map('strval', array_keys($c['options'] ?? []));
                if (!empty($c['multiple'])) {
                    $list = (array) $v;
                    return array_diff(array_map('strval', $list), $allowed)
                        ? $bad('nilai harus dari: ' . implode(', ', $allowed)) : array_values($list);
                }
                if (is_scalar($v)) {
                    $sv = (string) $v;
                    if (!in_array($sv, $allowed, true)) {
                        $aliases = [
                            'left' => ['start', 'row', 'inline-start'],
                            'right' => ['end', 'row-reverse', 'inline-end'],
                            'top' => ['block-start'],
                            'bottom' => ['block-end'],
                            'start' => ['left', 'row', 'inline-start'],
                            'end' => ['right', 'row-reverse', 'inline-end'],
                        ];
                        foreach ($aliases[$sv] ?? [] as $alt) {
                            if (in_array($alt, $allowed, true)) {
                                $sv = $alt;
                                break;
                            }
                        }
                    }
                    if (in_array($sv, $allowed, true)) {
                        return $sv;
                    }
                }
                return $bad('nilai harus salah satu dari: ' . implode(', ', $allowed));

            case 'switcher':
            case 'popover_toggle':
                $on = $c['return_value'] ?? 'yes';
                if (in_array($v, [true, 1, '1', 'yes', 'on', $on], true)) {
                    return $on;
                }
                if (in_array($v, [false, 0, '0', '', 'no', 'off', null], true)) {
                    return '';
                }
                return $bad('harus boolean');

            case 'font':
            case 'hover_animation':
            case 'date_time':
                return is_string($v) ? sanitize_text_field($v) : $bad('harus string');

            case 'icons':
                if (is_string($v)) {
                    $val = sanitize_text_field($v);
                    $lib = '';
                    if (str_contains($val, 'rtmicon')) {
                        $lib = 'rtmicons';
                    } elseif (str_starts_with($val, 'fas ')) {
                        $lib = 'fa-solid';
                    } elseif (str_starts_with($val, 'far ')) {
                        $lib = 'fa-regular';
                    } elseif (str_starts_with($val, 'fab ')) {
                        $lib = 'fa-brands';
                    }
                    return ['value' => $val, 'library' => $lib];
                }
                if (!is_array($v) || !isset($v['value'])) {
                    return $bad('harus {value, library} atau string nama icon');
                }
                if (is_array($v['value'])) {
                    // Custom SVG upload: {value: {url, id}, library: "svg"}
                    return [
                        'value' => [
                            'url' => esc_url_raw((string) ($v['value']['url'] ?? '')),
                            'id' => (int) ($v['value']['id'] ?? 0),
                        ],
                        'library' => sanitize_key((string) ($v['library'] ?? 'svg')),
                    ];
                }
                if (!is_string($v['value'])) {
                    return $bad('icon value harus string atau {url, id}');
                }
                return [
                    'value' => sanitize_text_field($v['value']),
                    'library' => sanitize_text_field((string) ($v['library'] ?? '')),
                ];

            case 'gallery':
                if (!is_array($v) || !array_is_list($v)) {
                    return $bad('harus array {id, url}');
                }
                if (count($v) > 50) {
                    return $bad('maksimal 50 item');
                }
                $gallery = [];
                foreach ($v as $i => $item) {
                    $arr = is_array($item) ? $item : ['url' => $item];
                    if (!isset($arr['url']) || !is_string($arr['url'])) {
                        return $bad("item #$i harus string URL atau {id, url}");
                    }
                    $gid = (int) ($arr['id'] ?? 0);
                    $gurl = esc_url_raw($arr['url']);
                    $forbidden = Media::check_forbidden_url($gurl, $gid);
                    if ($forbidden !== null) {
                        return $bad("item #$i: $forbidden");
                    }
                    $gallery[] = [
                        'id' => $gid,
                        'url' => $gurl,
                    ];
                }
                return $gallery;

            case 'box_shadow':
            case 'text_shadow':
                if (!is_array($v)) {
                    return $bad('harus objek {horizontal, vertical, blur, color}');
                }
                $fields = $type === 'box_shadow'
                    ? ['horizontal', 'vertical', 'blur', 'spread']
                    : ['horizontal', 'vertical', 'blur'];
                $shadow = [];
                foreach ($fields as $f) {
                    $val = $v[$f] ?? 0;
                    if (!is_numeric($val)) {
                        return $bad("$f harus angka");
                    }
                    $shadow[$f] = $val + 0;
                }
                $color = (string) ($v['color'] ?? 'rgba(0,0,0,0.5)');
                if (!preg_match('/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([^)]*\)|var\(--[\w-]+\))$/i', $color)) {
                    return $bad('color tidak valid (hex, rgb[a], hsl[a], atau var(--x))');
                }
                $shadow['color'] = $color;
                return $shadow;

            case 'image_dimensions':
                if (!is_array($v)) {
                    return $bad('harus {width, height}');
                }
                $dims = [];
                foreach (['width', 'height'] as $axis) {
                    $val = $v[$axis] ?? '';
                    if ($val !== '' && !is_numeric($val)) {
                        return $bad("$axis harus angka");
                    }
                    $dims[$axis] = (string) $val;
                }
                return $dims;

            case 'heading':
            case 'raw_html':
            case 'divider':
                return $bad("control display-only ('$type') tidak dapat diatur");

            case 'color':
                $color_pattern = '/^(?:'
                    . '#(?:[0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})'
                    . '|rgba?\(\s*(?:\d{1,3}%?\s*,\s*\d{1,3}%?\s*,\s*\d{1,3}%?(?:\s*,\s*(?:0|1|0?\.\d+|\d{1,3}%))?|\d{1,3}%?\s+\d{1,3}%?\s+\d{1,3}%?(?:\s*\/\s*(?:0|1|0?\.\d+|\d{1,3}%))?)\s*\)'
                    . '|hsla?\(\s*(?:\d{1,3}(?:\.\d+)?(?:deg|rad|grad|turn)?\s*,\s*\d{1,3}(?:\.\d+)?%\s*,\s*\d{1,3}(?:\.\d+)?%(?:\s*,\s*(?:0|1|0?\.\d+|\d{1,3}%))?|\d{1,3}(?:\.\d+)?(?:deg|rad|grad|turn)?\s+\d{1,3}(?:\.\d+)?%\s+\d{1,3}(?:\.\d+)?%(?:\s*\/\s*(?:0|1|0?\.\d+|\d{1,3}%))?)\s*\)'
                    . '|var\(--[a-z0-9_-]+\)'
                    . ')$/i';
                return (is_string($v) && preg_match($color_pattern, trim($v)))
                    ? trim($v) : $bad('invalid color (hex, rgb[a], hsl[a], or var(--x))');

            case 'url':
                $arr = is_array($v) ? $v : ['url' => $v];
                if (!isset($arr['url']) || !is_string($arr['url'])) {
                    return $bad('harus string URL atau {url}');
                }
                $url = esc_url_raw($arr['url']);
                if ($arr['url'] !== '' && $url === '') {
                    return $bad('URL tidak valid');
                }
                return [
                    'url' => $url,
                    'is_external' => !empty($arr['is_external']) ? 'on' : '',
                    'nofollow' => !empty($arr['nofollow']) ? 'on' : '',
                    'custom_attributes' => '',
                ];

            case 'media':
                $arr = is_array($v) ? $v : ['url' => $v];
                if (!isset($arr['url']) || !is_string($arr['url'])) {
                    return $bad('harus string URL atau {url, id}');
                }
                $mid = (int) ($arr['id'] ?? 0);
                $murl = esc_url_raw($arr['url']);
                $forbidden = Media::check_forbidden_url($murl, $mid);
                if ($forbidden !== null) {
                    return $bad($forbidden);
                }
                $media = [
                    'url' => $murl,
                    'id' => $mid,
                ];
                if (isset($arr['alt']) && is_string($arr['alt'])) {
                    $media['alt'] = sanitize_text_field($arr['alt']);
                }
                if (isset($arr['size']) && is_string($arr['size'])) {
                    $media['size'] = sanitize_key($arr['size']);
                }
                if (isset($arr['source']) && is_string($arr['source'])) {
                    $media['source'] = sanitize_key($arr['source']);
                }
                return $media;

            case 'dimensions':
                if (!is_array($v)) {
                    return $bad('harus {top,right,bottom,left,unit}');
                }
                $units = $c['size_units'] ?? ['px'];
                $unit = $v['unit'] ?? ($units[0] ?? 'px');
                if (!in_array($unit, $units, true)) {
                    return $bad('unit harus salah satu dari: ' . implode(', ', $units));
                }
                $out = ['unit' => $unit, 'isLinked' => !empty($v['isLinked'])];
                foreach (['top', 'right', 'bottom', 'left'] as $side) {
                    $s = $v[$side] ?? '';
                    if ($s !== '' && !is_numeric($s)) {
                        return $bad("$side harus angka");
                    }
                    $out[$side] = (string) $s;
                }
                return $out;

            case 'repeater':
                if (!is_array($v) || !array_is_list($v)) {
                    return $bad('harus array item');
                }
                if (count($v) > 50) {
                    return $bad('maksimal 50 item');
                }
                $fields = [];
                foreach ((array) ($c['fields'] ?? []) as $k => $f) {
                    $fields[$f['name'] ?? $k] = $f;
                }
                $items = [];
                foreach ($v as $i => $item) {
                    if (!is_array($item)) {
                        return $bad("item #$i harus objek");
                    }
                    $id = isset($item['_id']) && is_string($item['_id']) ? sanitize_key($item['_id']) : \Elementor\Utils::generate_random_string();
                    unset($item['_id']);
                    $clean = self::validate($fields, $item);
                    if (is_wp_error($clean)) {
                        return $bad("item #$i: " . $clean->get_error_message());
                    }
                    $items[] = ['_id' => $id] + $clean;
                }
                return $items;
        }

        return $bad("tipe control '$type' belum didukung"); // default: reject rather than pass through
    }

    /* ------------------------------------------------------- snapshots and audit */

    private static function index(int $post_id): array
    {
        $idx = get_post_meta($post_id, '_rtmkit_mcp_snapshots', true);
        return is_array($idx) ? $idx : [];
    }

    private static function snapshot(int $post_id, array $tree, string $op): string
    {
        $id = gmdate('Ymd-His') . '-' . wp_generate_password(4, false);
        $index = self::index($post_id);

        update_post_meta($post_id, "_rtmkit_mcp_snap_$id", wp_slash(wp_json_encode($tree)));
        $index[] = ['id' => $id, 'op' => $op, 'time' => time(), 'user' => get_current_user_id()];
        while (count($index) > self::MAX_SNAPSHOTS) {
            $old = array_shift($index);
            delete_post_meta($post_id, '_rtmkit_mcp_snap_' . $old['id']);
        }
        update_post_meta($post_id, '_rtmkit_mcp_snapshots', $index);
        return $id;
    }

    private static function audit(int $post_id, string $op, array $ctx): void
    {
        $log = get_option('rtmkit_mcp_audit', []);
        $log = is_array($log) ? $log : [];
        $log[] = ['t' => time(), 'user' => get_current_user_id(), 'post' => $post_id, 'op' => $op, 'ctx' => $ctx];
        update_option('rtmkit_mcp_audit', array_slice($log, -200), false);
    }

    /**
     * Extract widget settings from tool input: supports settings_json (JSON string)
     * or settings (object, for clients using the legacy schema).
     *
     * @param array $in Tool input parameters.
     * @return array|WP_Error
     */
    private static function settings_input($in)
    {
        if (isset($in['settings_json']) && '' !== trim((string) $in['settings_json'])) {
            $raw = json_decode((string) $in['settings_json'], true);
            return is_array($raw) ? $raw : new WP_Error('rtmkit_bad_json', 'settings_json is not a valid JSON object.');
        }

        return (array) ($in['settings'] ?? []);
    }

    public static function validate_for($in)
    {
        $slug = sanitize_key($in['widget'] ?? '');
        if ($slug !== 'container' && !self::is_allowed_widget($slug)) {
            return self::unknown_widget_error($slug);
        }
        $controls = self::widget_controls($slug);
        if (is_wp_error($controls)) {
            return $controls;
        }
        $raw = self::settings_input($in);
        if (is_wp_error($raw)) {
            return $raw;
        }
        $clean = self::validate($controls, $raw);
        if (is_wp_error($clean)) {
            return $clean;
        }
        $out = ['valid' => true, 'widget' => $slug, 'settings' => $clean];
        $hint = WidgetCatalog::core_counterpart_hint($slug);
        if ($hint !== null) {
            $out['warnings'] = [$hint];
        }
        return $out;
    }

    /**
     * Build a self-correcting WP_Error when an unknown or misspelled widget slug is passed.
     *
     * @param string $slug   Invalid widget slug.
     * @param string $prefix Optional error message prefix.
     * @return WP_Error
     */
    private static function unknown_widget_error(string $slug, string $prefix = 'Widget is unavailable or not allowed'): WP_Error
    {
        $suggestions = WidgetCatalog::suggest_slugs($slug, Abilities::available_widget_slugs(false));
        $hint = $suggestions
            ? ' Did you mean: ' . implode(', ', $suggestions) . '?'
            : ' Call rtmkit-recommend-widgets or rtmkit-list-widgets to get exact widget slugs.';
        return new WP_Error('rtmkit_unavailable', "$prefix: '$slug'.$hint", [
            'suggestions' => $suggestions,
        ]);
    }
}