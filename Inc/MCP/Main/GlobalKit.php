<?php
namespace RTMKit\MCP\Main;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;

/**
 * MCP abilities for managing Elementor Global Kits (color palette, typography,
 * and global site/theme styles) extracted from Figma designs before building
 * Header, Footer, or Page layouts.
 */
final class GlobalKit
{
    public const POST_TYPE = 'elementor_library';
    public const ACTIVE_KIT_OPTION = 'elementor_active_kit';

    private const SYSTEM_SLOTS = [
        'primary' => 'Primary',
        'secondary' => 'Secondary',
        'text' => 'Text',
        'accent' => 'Accent',
    ];

    public static function register_read(): void
    {
        $meta = [
            'annotations' => ['readonly' => true, 'destructive' => false, 'idempotent' => true],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ];

        wp_register_ability('rtmkit/get-global-kit', [
            'label' => 'Get active Elementor Global Kit',
            'category' => 'rtmkit',
            'description' => 'Read the currently active Elementor Global Kit (or a specific kit_id), returning its system_colors, custom_colors, system_typography, custom_typography, theme_styles, and ready-to-use CSS variable names (var(--e-global-color-*)). Set include_all_kits=true to also list all kits on the site.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'kit_id' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'description' => 'Optional Elementor Kit post ID. Omit to inspect the currently active Global Kit.',
                    ],
                    'include_all_kits' => [
                        'type' => 'boolean',
                        'default' => false,
                        'description' => 'If true, also return a list of all Elementor Global Kits on this site. Defaults to false.',
                    ],
                ],
            ],
            'execute_callback' => [self::class, 'get_kit'],
            'permission_callback' => static fn() => current_user_can('edit_posts'),
            'meta' => $meta,
        ]);
    }

    public static function register_write(): void
    {
        $meta = static fn(array $a) => ['annotations' => $a, 'show_in_rest' => false, 'mcp' => ['public' => true]];
        $dry = [
            'type' => 'boolean',
            'default' => false,
            'description' => 'If true, validates and previews the Global Kit settings without saving or activating anything. Defaults to false.',
        ];
        $system_colors_prop = [
            'type' => 'string',
            'description' => 'JSON string for Elementor system_colors (primary, secondary, text, accent). Accepts either a map {"primary":"#141414","secondary":"#4A5568","text":"#2D3748","accent":"#E65A28"} or an Elementor array [{"_id":"primary","title":"Primary","color":"#141414"}, ...].',
        ];
        $custom_colors_prop = [
            'type' => 'string',
            'description' => 'Optional JSON string for extra Figma palette tokens (background, surface, border, muted, dark, light, etc.). Accepts either a map {"surface":"#F6F4EF","border":"#E2DDD5"} or an array [{"_id":"surface","title":"Surface","color":"#F6F4EF"}].',
        ];
        $system_typo_prop = [
            'type' => 'string',
            'description' => 'Optional JSON string for Elementor system_typography (primary, secondary, text, accent). Accepts a map {"primary":{"font_family":"Plus Jakarta Sans","font_weight":"700","font_size":48,"line_height":1.15,"letter_spacing":-0.5}, ...} or an Elementor array. Both shorthand keys (font_family, font_size, font_weight, line_height, letter_spacing, text_transform) and full typography_* keys are accepted.',
        ];
        $custom_typo_prop = [
            'type' => 'string',
            'description' => 'Optional JSON string for additional Figma text styles (e.g. display, eyebrow, caption, button). Accepts a map or array using the same fields as system_typography_json.',
        ];
        $theme_styles_prop = [
            'type' => 'string',
            'description' => 'Optional JSON object string for Elementor global theme/site styles: body_background_background ("classic"), body_background_color, body_color, body_typography_*, h1_color..h6_color, h1_typography_*..h6_typography_*, link_normal_color, link_hover_color, button_typography_*, button_text_color, button_background_color, button_hover_text_color, button_hover_background_color, button_border_radius, button_padding, container_width (number or {size,unit}), space_between_widgets, default_generic_fonts.',
        ];

        wp_register_ability('rtmkit/create-global-kit', [
            'label' => 'Create & activate Elementor Global Kit',
            'category' => 'rtmkit',
            'description' => 'Create a new Elementor Global Kit (elementor_library post with _elementor_template_type="kit") populated with the Figma design\'s color palette, typography, and global site/theme styles, and set it as the ACTIVE site kit (elementor_active_kit) by default. '
                . 'MANDATORY FIGMA WORKFLOW: After reading a Figma design and BEFORE building any Header, Footer, or Page content, ALWAYS call this tool first to establish the design system globally. '
                . 'Returns kit_id and ready-to-use CSS variables (var(--e-global-color-*)) and clears Elementor\'s CSS cache immediately.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['title'],
                'properties' => [
                    'title' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Global Kit title (e.g. "Kit Styles: Brand Landing Page").',
                    ],
                    'system_colors_json' => $system_colors_prop,
                    'custom_colors_json' => $custom_colors_prop,
                    'system_typography_json' => $system_typo_prop,
                    'custom_typography_json' => $custom_typo_prop,
                    'theme_styles_json' => $theme_styles_prop,
                    'set_active' => [
                        'type' => 'boolean',
                        'default' => true,
                        'description' => 'Set this newly created Global Kit as the active Elementor kit (updates elementor_active_kit and regenerates CSS). Defaults to true.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'create_kit'],
            'permission_callback' => static fn() => current_user_can('manage_options') || current_user_can('edit_theme_options'),
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => false]),
        ]);

        wp_register_ability('rtmkit/update-global-kit', [
            'label' => 'Update Elementor Global Kit',
            'category' => 'rtmkit',
            'description' => 'Update an existing Elementor Global Kit (defaults to the currently active kit if kit_id is omitted) with updated colors, typography, or global theme styles, and optionally ensure it is set as active. Clears Elementor CSS cache after saving.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'kit_id' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'description' => 'Optional Global Kit post ID to update. Omit to update the currently active kit.',
                    ],
                    'title' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Optional new title for the Global Kit.',
                    ],
                    'system_colors_json' => $system_colors_prop,
                    'custom_colors_json' => $custom_colors_prop,
                    'system_typography_json' => $system_typo_prop,
                    'custom_typography_json' => $custom_typo_prop,
                    'theme_styles_json' => $theme_styles_prop,
                    'set_active' => [
                        'type' => 'boolean',
                        'default' => true,
                        'description' => 'Ensure this kit is set as the active Elementor kit. Defaults to true.',
                    ],
                    'dry_run' => $dry,
                ],
            ],
            'execute_callback' => [self::class, 'update_kit'],
            'permission_callback' => static fn() => current_user_can('manage_options') || current_user_can('edit_theme_options'),
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => true]),
        ]);
    }

    /**
     * Read the active (or specified) Elementor Global Kit.
     *
     * @param array $in Tool arguments.
     * @return array|WP_Error
     */
    public static function get_kit($in = [])
    {
        $active_id = (int) get_option(self::ACTIVE_KIT_OPTION, 0);
        $kit_id = !empty($in['kit_id']) ? (int) $in['kit_id'] : $active_id;

        if ($kit_id <= 0) {
            return new WP_Error('rtmkit_no_active_kit', 'No active Elementor Global Kit found. Create one with rtmkit-create-global-kit.');
        }

        $post = get_post($kit_id);
        if (!$post || $post->post_type !== self::POST_TYPE) {
            return new WP_Error('rtmkit_kit_not_found', "Elementor Global Kit not found for kit_id: $kit_id");
        }

        $settings = (array) get_post_meta($kit_id, '_elementor_page_settings', true);
        $system_colors = (array) ($settings['system_colors'] ?? []);
        $custom_colors = (array) ($settings['custom_colors'] ?? []);
        $system_typography = (array) ($settings['system_typography'] ?? []);
        $custom_typography = (array) ($settings['custom_typography'] ?? []);

        $theme_styles = $settings;
        unset(
            $theme_styles['system_colors'],
            $theme_styles['custom_colors'],
            $theme_styles['system_typography'],
            $theme_styles['custom_typography']
        );

        $out = [
            'kit_id' => $kit_id,
            'title' => html_entity_decode(get_the_title($post), ENT_QUOTES),
            'is_active' => $kit_id === $active_id,
            'system_colors' => self::annotate_colors($system_colors),
            'custom_colors' => self::annotate_colors($custom_colors),
            'system_typography' => self::annotate_typography($system_typography),
            'custom_typography' => self::annotate_typography($custom_typography),
            'theme_styles' => $theme_styles,
            'css_variables' => self::build_css_variable_map($system_colors, $custom_colors),
            'global_refs' => self::build_global_refs($system_colors, $custom_colors, $system_typography, $custom_typography),
        ];

        if (!empty($in['include_all_kits'])) {
            $kits = get_posts([
                'post_type' => self::POST_TYPE,
                'post_status' => ['publish', 'draft', 'private'],
                'posts_per_page' => 50,
                'orderby' => 'date',
                'order' => 'DESC',
                'meta_key' => '_elementor_template_type',
                'meta_value' => 'kit',
            ]);
            $out['all_kits'] = array_map(static fn($k) => [
                'kit_id' => (int) $k->ID,
                'title' => html_entity_decode(get_the_title($k), ENT_QUOTES),
                'is_active' => (int) $k->ID === $active_id,
                'status' => $k->post_status,
            ], $kits);
        }

        return $out;
    }

    /**
     * Create a new Elementor Global Kit and optionally activate it.
     *
     * @param array $in Tool arguments.
     * @return array|WP_Error
     */
    public static function create_kit($in)
    {
        $title = sanitize_text_field((string) ($in['title'] ?? ''));
        if ($title === '') {
            return new WP_Error('rtmkit_missing_kit_title', 'Global Kit title is required.');
        }

        $set_active = array_key_exists('set_active', $in) ? (bool) $in['set_active'] : true;
        $dry_run = !empty($in['dry_run']);

        // Seed default Elementor kit settings so missing slots remain valid.
        $base = self::default_kit_settings();
        $merged = self::apply_kit_inputs($base, (array) $in);
        if (is_wp_error($merged)) {
            return $merged;
        }

        $css_vars = self::build_css_variable_map(
            (array) ($merged['system_colors'] ?? []),
            (array) ($merged['custom_colors'] ?? [])
        );
        $global_refs = self::build_global_refs(
            (array) ($merged['system_colors'] ?? []),
            (array) ($merged['custom_colors'] ?? []),
            (array) ($merged['system_typography'] ?? []),
            (array) ($merged['custom_typography'] ?? [])
        );

        if ($dry_run) {
            return [
                'dry_run' => true,
                'preview' => [
                    'title' => $title,
                    'set_active' => $set_active,
                    'settings' => $merged,
                    'css_variables' => $css_vars,
                    'global_refs' => $global_refs,
                ],
            ];
        }

        $previous_active = (int) get_option(self::ACTIVE_KIT_OPTION, 0);

        $kit_id = wp_insert_post([
            'post_author' => get_current_user_id(),
            'post_title' => $title,
            'post_type' => self::POST_TYPE,
            'post_status' => 'publish',
        ], true);

        if (is_wp_error($kit_id)) {
            return new WP_Error('rtmkit_create_kit_failed', $kit_id->get_error_message());
        }

        $kit_id = (int) $kit_id;
        $elementor_version = defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '3.0.0';

        update_post_meta($kit_id, '_elementor_edit_mode', 'builder');
        update_post_meta($kit_id, '_elementor_template_type', 'kit');
        update_post_meta($kit_id, '_elementor_version', $elementor_version);
        update_post_meta($kit_id, '_elementor_data', '[]');
        update_post_meta($kit_id, '_elementor_page_settings', $merged);

        if ($set_active) {
            update_option(self::ACTIVE_KIT_OPTION, $kit_id);
        }

        self::refresh_kit_css($kit_id);

        return [
            'ok' => true,
            'kit_id' => $kit_id,
            'previous_active_kit_id' => $previous_active,
            'title' => $title,
            'active' => $set_active,
            'system_colors' => self::annotate_colors((array) ($merged['system_colors'] ?? [])),
            'custom_colors' => self::annotate_colors((array) ($merged['custom_colors'] ?? [])),
            'css_variables' => $css_vars,
            'global_refs' => $global_refs,
            'next_step_hint' => 'Global Kit is active. IMPORTANT: Always ALSO pass explicit Figma hex colors and explicit typography settings directly on every RTMKit/Elementor widget and container (especially background-clip widgets like rkit_advanced_heading) so colors never fall back to widget defaults.',
        ];
    }

    /**
     * Update an existing Elementor Global Kit.
     *
     * @param array $in Tool arguments.
     * @return array|WP_Error
     */
    public static function update_kit($in)
    {
        $active_id = (int) get_option(self::ACTIVE_KIT_OPTION, 0);
        $kit_id = !empty($in['kit_id']) ? (int) $in['kit_id'] : $active_id;

        if ($kit_id <= 0) {
            return new WP_Error('rtmkit_no_active_kit', 'No active Global Kit found to update. Create one with rtmkit-create-global-kit.');
        }

        $post = get_post($kit_id);
        if (!$post || $post->post_type !== self::POST_TYPE) {
            return new WP_Error('rtmkit_kit_not_found', "Elementor Global Kit not found for kit_id: $kit_id");
        }

        $existing = (array) get_post_meta($kit_id, '_elementor_page_settings', true);
        if (!$existing) {
            $existing = self::default_kit_settings();
        }

        $merged = self::apply_kit_inputs($existing, (array) $in);
        if (is_wp_error($merged)) {
            return $merged;
        }

        $set_active = array_key_exists('set_active', $in) ? (bool) $in['set_active'] : true;
        $new_title = isset($in['title']) && trim((string) $in['title']) !== '' ? sanitize_text_field((string) $in['title']) : null;
        $dry_run = !empty($in['dry_run']);

        $css_vars = self::build_css_variable_map(
            (array) ($merged['system_colors'] ?? []),
            (array) ($merged['custom_colors'] ?? [])
        );
        $global_refs = self::build_global_refs(
            (array) ($merged['system_colors'] ?? []),
            (array) ($merged['custom_colors'] ?? []),
            (array) ($merged['system_typography'] ?? []),
            (array) ($merged['custom_typography'] ?? [])
        );

        if ($dry_run) {
            return [
                'dry_run' => true,
                'preview' => [
                    'kit_id' => $kit_id,
                    'title' => $new_title ?? html_entity_decode(get_the_title($post), ENT_QUOTES),
                    'set_active' => $set_active,
                    'settings' => $merged,
                    'css_variables' => $css_vars,
                    'global_refs' => $global_refs,
                ],
            ];
        }

        if ($new_title !== null) {
            wp_update_post([
                'ID' => $kit_id,
                'post_title' => $new_title,
            ]);
        }

        update_post_meta($kit_id, '_elementor_edit_mode', 'builder');
        update_post_meta($kit_id, '_elementor_template_type', 'kit');
        update_post_meta($kit_id, '_elementor_page_settings', $merged);

        if ($set_active) {
            update_option(self::ACTIVE_KIT_OPTION, $kit_id);
        }

        self::refresh_kit_css($kit_id);

        return [
            'ok' => true,
            'kit_id' => $kit_id,
            'title' => $new_title ?? html_entity_decode(get_the_title($post), ENT_QUOTES),
            'active' => $set_active || ($kit_id === $active_id),
            'system_colors' => self::annotate_colors((array) ($merged['system_colors'] ?? [])),
            'custom_colors' => self::annotate_colors((array) ($merged['custom_colors'] ?? [])),
            'css_variables' => $css_vars,
            'global_refs' => $global_refs,
        ];
    }

    /* -------------------------------------------------------- normalization helpers */

    private static function default_kit_settings(): array
    {
        return [
            'system_colors' => [
                ['_id' => 'primary', 'title' => 'Primary', 'color' => '#141414'],
                ['_id' => 'secondary', 'title' => 'Secondary', 'color' => '#54595F'],
                ['_id' => 'text', 'title' => 'Text', 'color' => '#333333'],
                ['_id' => 'accent', 'title' => 'Accent', 'color' => '#61CE70'],
            ],
            'custom_colors' => [],
            'system_typography' => [
                ['_id' => 'primary', 'title' => 'Primary', 'typography_typography' => 'custom', 'typography_font_family' => 'Roboto', 'typography_font_weight' => '600'],
                ['_id' => 'secondary', 'title' => 'Secondary', 'typography_typography' => 'custom', 'typography_font_family' => 'Roboto Slab', 'typography_font_weight' => '400'],
                ['_id' => 'text', 'title' => 'Text', 'typography_typography' => 'custom', 'typography_font_family' => 'Roboto', 'typography_font_weight' => '400'],
                ['_id' => 'accent', 'title' => 'Accent', 'typography_typography' => 'custom', 'typography_font_family' => 'Roboto', 'typography_font_weight' => '500'],
            ],
            'custom_typography' => [],
            'default_generic_fonts' => 'Sans-serif',
            'page_title_selector' => 'h1.entry-title',
            'active_breakpoints' => ['viewport_mobile', 'viewport_tablet'],
            'container_width' => ['unit' => 'px', 'size' => 1280, 'sizes' => []],
            'space_between_widgets' => ['column' => '0', 'row' => '0', 'isLinked' => true, 'unit' => 'px', 'size' => 0],
        ];
    }

    /**
     * Parse and merge all JSON inputs into the kit settings array.
     *
     * @param array $base Existing or default kit settings.
     * @param array $in   Raw tool inputs.
     * @return array|WP_Error
     */
    private static function apply_kit_inputs(array $base, array $in)
    {
        $settings = $base;

        if (isset($in['system_colors_json']) && trim((string) $in['system_colors_json']) !== '') {
            $parsed = self::decode_json_param((string) $in['system_colors_json'], 'system_colors_json');
            if (is_wp_error($parsed)) {
                return $parsed;
            }
            $colors = self::normalize_system_colors($parsed, (array) ($settings['system_colors'] ?? []));
            if (is_wp_error($colors)) {
                return $colors;
            }
            $settings['system_colors'] = $colors;
        }

        if (isset($in['custom_colors_json']) && trim((string) $in['custom_colors_json']) !== '') {
            $parsed = self::decode_json_param((string) $in['custom_colors_json'], 'custom_colors_json');
            if (is_wp_error($parsed)) {
                return $parsed;
            }
            $colors = self::normalize_custom_colors($parsed);
            if (is_wp_error($colors)) {
                return $colors;
            }
            $settings['custom_colors'] = $colors;
        }

        if (isset($in['system_typography_json']) && trim((string) $in['system_typography_json']) !== '') {
            $parsed = self::decode_json_param((string) $in['system_typography_json'], 'system_typography_json');
            if (is_wp_error($parsed)) {
                return $parsed;
            }
            $typo = self::normalize_system_typography($parsed, (array) ($settings['system_typography'] ?? []));
            if (is_wp_error($typo)) {
                return $typo;
            }
            $settings['system_typography'] = $typo;
        }

        if (isset($in['custom_typography_json']) && trim((string) $in['custom_typography_json']) !== '') {
            $parsed = self::decode_json_param((string) $in['custom_typography_json'], 'custom_typography_json');
            if (is_wp_error($parsed)) {
                return $parsed;
            }
            $typo = self::normalize_custom_typography($parsed);
            if (is_wp_error($typo)) {
                return $typo;
            }
            $settings['custom_typography'] = $typo;
        }

        if (isset($in['theme_styles_json']) && trim((string) $in['theme_styles_json']) !== '') {
            $parsed = self::decode_json_param((string) $in['theme_styles_json'], 'theme_styles_json');
            if (is_wp_error($parsed)) {
                return $parsed;
            }
            $styles = self::normalize_theme_styles($parsed);
            if (is_wp_error($styles)) {
                return $styles;
            }
            $settings = array_replace($settings, $styles);
        }

        return $settings;
    }

    private static function decode_json_param(string $raw, string $param_name)
    {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return new WP_Error('rtmkit_bad_json', "$param_name must be a valid JSON object or array.");
        }
        return $decoded;
    }

    private static function is_valid_color(string $color): bool
    {
        return (bool) preg_match('/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\(\s*[0-9.%\s,\/-]+\)|var\(--[a-z0-9_-]+\))$/i', trim($color));
    }

    private static function sanitize_token_id(string $id): string
    {
        $clean = strtolower((string) preg_replace('/[^a-zA-Z0-9_]/', '_', trim($id)));
        $clean = trim((string) preg_replace('/_+/', '_', $clean), '_');
        return $clean !== '' ? substr($clean, 0, 32) : ('token_' . substr(md5($id . wp_rand()), 0, 7));
    }

    private static function normalize_system_colors(array $raw, array $existing)
    {
        $by_id = [];
        foreach ($existing as $item) {
            if (!empty($item['_id'])) {
                $by_id[$item['_id']] = $item;
            }
        }

        if (array_is_list($raw)) {
            foreach ($raw as $i => $item) {
                if (!is_array($item)) {
                    return new WP_Error('rtmkit_bad_color', "system_colors item #$i must be an object {_id, title, color}.");
                }
                $id = sanitize_key((string) ($item['_id'] ?? $item['id'] ?? ''));
                if (!isset(self::SYSTEM_SLOTS[$id])) {
                    return new WP_Error('rtmkit_bad_color', "system_colors item #$i has invalid _id '$id'. Allowed: primary, secondary, text, accent.");
                }
                $color = trim((string) ($item['color'] ?? ''));
                if (!self::is_valid_color($color)) {
                    return new WP_Error('rtmkit_bad_color', "system_colors '$id' has invalid color '$color'.");
                }
                $by_id[$id] = [
                    '_id' => $id,
                    'title' => sanitize_text_field((string) ($item['title'] ?? self::SYSTEM_SLOTS[$id])),
                    'color' => $color,
                ];
            }
        } else {
            foreach ($raw as $slot => $val) {
                $id = sanitize_key((string) $slot);
                if (!isset(self::SYSTEM_SLOTS[$id])) {
                    return new WP_Error('rtmkit_bad_color', "Unknown system_colors key '$slot'. Allowed: primary, secondary, text, accent (put extra colors in custom_colors_json).");
                }
                $color = is_array($val) ? trim((string) ($val['color'] ?? '')) : trim((string) $val);
                $title = is_array($val) && !empty($val['title']) ? sanitize_text_field((string) $val['title']) : self::SYSTEM_SLOTS[$id];
                if (!self::is_valid_color($color)) {
                    return new WP_Error('rtmkit_bad_color', "system_colors '$id' has invalid color '$color'.");
                }
                $by_id[$id] = [
                    '_id' => $id,
                    'title' => $title,
                    'color' => $color,
                ];
            }
        }

        $ordered = [];
        foreach (self::SYSTEM_SLOTS as $slot => $label) {
            $ordered[] = $by_id[$slot] ?? ['_id' => $slot, 'title' => $label, 'color' => '#333333'];
        }
        return $ordered;
    }

    private static function normalize_custom_colors(array $raw)
    {
        $out = [];
        if (array_is_list($raw)) {
            foreach ($raw as $i => $item) {
                if (!is_array($item)) {
                    return new WP_Error('rtmkit_bad_color', "custom_colors item #$i must be an object {_id, title, color}.");
                }
                $title = sanitize_text_field((string) ($item['title'] ?? $item['name'] ?? "Color " . ($i + 1)));
                $id = self::sanitize_token_id((string) ($item['_id'] ?? $item['id'] ?? $title));
                $color = trim((string) ($item['color'] ?? ''));
                if (!self::is_valid_color($color)) {
                    return new WP_Error('rtmkit_bad_color', "custom_colors '$title' has invalid color '$color'.");
                }
                $out[] = ['_id' => $id, 'title' => $title, 'color' => $color];
            }
        } else {
            foreach ($raw as $key => $val) {
                $id = self::sanitize_token_id((string) $key);
                $color = is_array($val) ? trim((string) ($val['color'] ?? '')) : trim((string) $val);
                $title = is_array($val) && !empty($val['title'])
                    ? sanitize_text_field((string) $val['title'])
                    : ucwords(str_replace(['_', '-'], ' ', (string) $key));
                if (!self::is_valid_color($color)) {
                    return new WP_Error('rtmkit_bad_color', "custom_colors '$key' has invalid color '$color'.");
                }
                $out[] = ['_id' => $id, 'title' => $title, 'color' => $color];
            }
        }

        return $out;
    }

    private static function normalize_system_typography(array $raw, array $existing)
    {
        $by_id = [];
        foreach ($existing as $item) {
            if (!empty($item['_id'])) {
                $by_id[$item['_id']] = $item;
            }
        }

        if (array_is_list($raw)) {
            foreach ($raw as $i => $item) {
                if (!is_array($item)) {
                    return new WP_Error('rtmkit_bad_typography', "system_typography item #$i must be an object.");
                }
                $id = sanitize_key((string) ($item['_id'] ?? $item['id'] ?? ''));
                if (!isset(self::SYSTEM_SLOTS[$id])) {
                    return new WP_Error('rtmkit_bad_typography', "system_typography item #$i has invalid _id '$id'. Allowed: primary, secondary, text, accent.");
                }
                $by_id[$id] = self::normalize_typography_entry($id, (string) ($item['title'] ?? self::SYSTEM_SLOTS[$id]), $item);
            }
        } else {
            foreach ($raw as $slot => $item) {
                $id = sanitize_key((string) $slot);
                if (!isset(self::SYSTEM_SLOTS[$id])) {
                    return new WP_Error('rtmkit_bad_typography', "Unknown system_typography key '$slot'. Allowed: primary, secondary, text, accent (put extra styles in custom_typography_json).");
                }
                if (!is_array($item)) {
                    return new WP_Error('rtmkit_bad_typography', "system_typography '$id' must be an object.");
                }
                $by_id[$id] = self::normalize_typography_entry($id, (string) ($item['title'] ?? self::SYSTEM_SLOTS[$id]), $item);
            }
        }

        $ordered = [];
        foreach (self::SYSTEM_SLOTS as $slot => $label) {
            $ordered[] = $by_id[$slot] ?? [
                '_id' => $slot,
                'title' => $label,
                'typography_typography' => 'custom',
                'typography_font_family' => 'Roboto',
                'typography_font_weight' => '400',
            ];
        }

        return $ordered;
    }

    private static function normalize_custom_typography(array $raw)
    {
        $out = [];
        if (array_is_list($raw)) {
            foreach ($raw as $i => $item) {
                if (!is_array($item)) {
                    return new WP_Error('rtmkit_bad_typography', "custom_typography item #$i must be an object.");
                }
                $title = sanitize_text_field((string) ($item['title'] ?? $item['name'] ?? 'Style ' . ($i + 1)));
                $id = self::sanitize_token_id((string) ($item['_id'] ?? $item['id'] ?? $title));
                $out[] = self::normalize_typography_entry($id, $title, $item);
            }
        } else {
            foreach ($raw as $key => $item) {
                if (!is_array($item)) {
                    return new WP_Error('rtmkit_bad_typography', "custom_typography '$key' must be an object.");
                }
                $id = self::sanitize_token_id((string) $key);
                $title = !empty($item['title'])
                    ? sanitize_text_field((string) $item['title'])
                    : ucwords(str_replace(['_', '-'], ' ', (string) $key));
                $out[] = self::normalize_typography_entry($id, $title, $item);
            }
        }
        return $out;
    }

    /**
     * Normalize a single typography item, supporting both shorthand keys (font_family, font_size, ...)
     * and full Elementor keys (typography_font_family, typography_font_size, ...).
     */
    private static function normalize_typography_entry(string $id, string $title, array $item): array
    {
        $entry = [
            '_id' => $id,
            'title' => sanitize_text_field($title),
            'typography_typography' => 'custom',
        ];

        $text_fields = [
            'font_family',
            'font_weight',
            'text_transform',
            'font_style',
            'text_decoration',
        ];
        foreach ($text_fields as $field) {
            $val = $item["typography_$field"] ?? ($item[$field] ?? null);
            if ($val !== null && $val !== '') {
                $entry["typography_$field"] = sanitize_text_field((string) $val);
            }
        }

        $slider_fields = [
            'font_size' => 'px',
            'line_height' => 'em',
            'letter_spacing' => 'px',
            'word_spacing' => 'px',
        ];
        foreach ($slider_fields as $field => $default_unit) {
            foreach (['', '_tablet', '_mobile'] as $suffix) {
                $raw_val = $item["typography_{$field}{$suffix}"] ?? ($item["{$field}{$suffix}"] ?? null);
                if ($raw_val === null || $raw_val === '') {
                    continue;
                }
                $entry["typography_{$field}{$suffix}"] = self::normalize_slider($raw_val, $default_unit);
            }
        }

        return $entry;
    }

    /**
     * Normalize global theme/site styles (body, h1-h6, links, buttons, container_width, etc.).
     */
    private static function normalize_theme_styles(array $raw)
    {
        $clean = [];
        foreach ($raw as $key => $val) {
            $k = sanitize_key((string) $key);
            if ($k === '' || in_array($k, ['system_colors', 'custom_colors', 'system_typography', 'custom_typography'], true)) {
                continue;
            }

            if ($k === 'container_width' || str_ends_with($k, '_font_size') || str_ends_with($k, '_font_size_tablet') || str_ends_with($k, '_font_size_mobile')
                || str_ends_with($k, '_letter_spacing') || str_ends_with($k, '_word_spacing')) {
                $clean[$k] = self::normalize_slider($val, 'px');
                continue;
            }

            if (str_ends_with($k, '_line_height') || str_ends_with($k, '_line_height_tablet') || str_ends_with($k, '_line_height_mobile')) {
                $clean[$k] = self::normalize_slider($val, 'em');
                continue;
            }

            if ($k === 'space_between_widgets' && is_numeric($val)) {
                $s = (string) ($val + 0);
                $clean[$k] = ['column' => $s, 'row' => $s, 'isLinked' => true, 'unit' => 'px', 'size' => $val + 0];
                continue;
            }

            if (str_ends_with($k, '_color') && is_string($val)) {
                if (!self::is_valid_color($val)) {
                    return new WP_Error('rtmkit_bad_theme_style', "theme_styles '$k' has invalid color '$val'.");
                }
                $clean[$k] = trim($val);
                continue;
            }

            if (is_scalar($val)) {
                $clean[$k] = sanitize_text_field((string) $val);
            } elseif (is_array($val)) {
                $clean[$k] = $val;
            }
        }

        // Auto-enable body_background_background="classic" when body_background_color is supplied.
        if (!empty($clean['body_background_color']) && empty($clean['body_background_background'])) {
            $clean['body_background_background'] = 'classic';
        }

        // Auto-enable <prefix>_typography_typography="custom" whenever a font family/size/weight is supplied.
        foreach (['body', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'link_normal', 'button'] as $prefix) {
            foreach (['font_family', 'font_size', 'font_weight', 'line_height'] as $sub) {
                if (isset($clean["{$prefix}_typography_{$sub}"]) && empty($clean["{$prefix}_typography_typography"])) {
                    $clean["{$prefix}_typography_typography"] = 'custom';
                    break;
                }
            }
        }

        return $clean;
    }

    private static function normalize_slider($val, string $default_unit): array
    {
        if (is_numeric($val)) {
            return ['unit' => $default_unit, 'size' => $val + 0, 'sizes' => []];
        }
        if (is_array($val) && isset($val['size']) && is_numeric($val['size'])) {
            return [
                'unit' => sanitize_text_field((string) ($val['unit'] ?? $default_unit)),
                'size' => $val['size'] + 0,
                'sizes' => is_array($val['sizes'] ?? null) ? $val['sizes'] : [],
            ];
        }
        return ['unit' => $default_unit, 'size' => '', 'sizes' => []];
    }

    private static function annotate_colors(array $colors): array
    {
        return array_map(static function ($item) {
            if (!is_array($item)) {
                return $item;
            }
            $id = (string) ($item['_id'] ?? '');
            if ($id !== '') {
                $item['css_var'] = "var(--e-global-color-{$id})";
                $item['global_ref'] = "globals/colors?id={$id}";
            }
            return $item;
        }, $colors);
    }

    private static function annotate_typography(array $typography): array
    {
        return array_map(static function ($item) {
            if (!is_array($item)) {
                return $item;
            }
            $id = (string) ($item['_id'] ?? '');
            if ($id !== '') {
                $item['global_ref'] = "globals/typography?id={$id}";
            }
            return $item;
        }, $typography);
    }

    private static function build_css_variable_map(array $system_colors, array $custom_colors): array
    {
        $map = [];
        foreach (array_merge($system_colors, $custom_colors) as $item) {
            if (!is_array($item) || empty($item['_id'])) {
                continue;
            }
            $id = (string) $item['_id'];
            $map[$id] = [
                'title' => (string) ($item['title'] ?? $id),
                'color' => (string) ($item['color'] ?? ''),
                'css_var' => "var(--e-global-color-{$id})",
                'global_ref' => "globals/colors?id={$id}",
            ];
        }
        return $map;
    }

    private static function build_global_refs(array $system_colors, array $custom_colors, array $system_typo, array $custom_typo): array
    {
        $colors = [];
        foreach (array_merge($system_colors, $custom_colors) as $item) {
            if (is_array($item) && !empty($item['_id'])) {
                $id = (string) $item['_id'];
                $colors[$id] = "globals/colors?id={$id}";
            }
        }
        $typography = [];
        foreach (array_merge($system_typo, $custom_typo) as $item) {
            if (is_array($item) && !empty($item['_id'])) {
                $id = (string) $item['_id'];
                $typography[$id] = "globals/typography?id={$id}";
            }
        }
        return [
            'colors' => $colors,
            'typography' => $typography,
        ];
    }

    private static function refresh_kit_css(int $kit_id): void
    {
        if (!class_exists('\Elementor\Plugin')) {
            return;
        }
        if (!empty(\Elementor\Plugin::$instance->documents)) {
            $doc = \Elementor\Plugin::$instance->documents->get($kit_id, false);
            if ($doc && method_exists($doc, 'save')) {
                $settings = (array) get_post_meta($kit_id, '_elementor_page_settings', true);
                $doc->save(['settings' => $settings]);
            }
        }
        if (!empty(\Elementor\Plugin::$instance->files_manager)) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }
        if (class_exists('\Elementor\Core\Files\CSS\Post')) {
            $css = new \Elementor\Core\Files\CSS\Post($kit_id);
            $css->update();
        }
    }
}
