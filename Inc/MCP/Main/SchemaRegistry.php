<?php
namespace RTMKit\MCP\Main;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Loads declarative RTMKit widget schemas bundled in Inc/MCP/schemas/
 * (extracted from figma-to-rtmkit-elementor references/widgets).
 */
final class SchemaRegistry
{
    private static ?array $index = null;
    private static ?array $group_controls = null;
    private static ?array $icons = null;
    private static array $widget_cache = [];

    public static function dir(): string
    {
        $default = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'schemas' . DIRECTORY_SEPARATOR;
        if (function_exists('apply_filters')) {
            return rtrim((string) apply_filters('rtmkit_mcp/schemas_dir', $default), '/\\') . DIRECTORY_SEPARATOR;
        }
        return $default;
    }

    /**
     * Returns declared widgets keyed by widgetType slug.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function get_index(): array
    {
        if (self::$index !== null) {
            return self::$index;
        }

        $data = self::read_json(self::dir() . 'widgets-index.json');
        $by_slug = [];
        foreach ((array) ($data['widgets'] ?? []) as $item) {
            if (!empty($item['widgetType']) && is_string($item['widgetType'])) {
                $by_slug[$item['widgetType']] = $item;
            }
        }

        self::$index = $by_slug;
        return self::$index;
    }

    /**
     * Explicit list of all declared RTMKit widget slugs (used in tool input_schema enums).
     *
     * @return string[]
     */
    public static function get_widget_slugs(): array
    {
        $slugs = array_keys(self::get_index());
        sort($slugs);
        return $slugs;
    }

    /**
     * Explicit list of all declared RTMKit widget categories.
     *
     * @return string[]
     */
    public static function get_categories(): array
    {
        $cats = [];
        foreach (self::get_index() as $item) {
            if (!empty($item['rtm_category']) && is_string($item['rtm_category'])) {
                $cats[$item['rtm_category']] = true;
            }
        }
        $list = array_keys($cats);
        sort($list);
        return $list;
    }

    /**
     * Loads a single widget's declared JSON schema from schemas/widgets/<slug>.json.
     */
    public static function get_widget_schema(string $slug): ?array
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
            return null;
        }

        if (array_key_exists($slug, self::$widget_cache)) {
            return self::$widget_cache[$slug];
        }

        $path = self::dir() . 'widgets' . DIRECTORY_SEPARATOR . $slug . '.json';
        $data = self::read_json($path);
        self::$widget_cache[$slug] = is_array($data) && !empty($data['widgetType']) ? $data : null;

        return self::$widget_cache[$slug];
    }

    /**
     * Reference map of Elementor Group Control sub-keys (typography, background, border, etc.).
     */
    public static function get_group_control_subkeys(): array
    {
        if (self::$group_controls !== null) {
            return self::$group_controls;
        }

        $data = self::read_json(self::dir() . 'group-controls.json');
        self::$group_controls = is_array($data) ? $data : [];
        return self::$group_controls;
    }

    /**
     * List of valid RTMKit icon classes from rtmicons.json.
     *
     * @return string[]
     */
    public static function get_icons(): array
    {
        if (self::$icons !== null) {
            return self::$icons;
        }

        $data = self::read_json(self::dir() . 'rtmicons.json');
        self::$icons = is_array($data) ? array_values((array) ($data['icons'] ?? $data)) : [];
        return self::$icons;
    }

    /**
     * Flat map of declared controls (control_id => control_def) for a widget.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function declared_controls_map(string $slug): array
    {
        $schema = self::get_widget_schema($slug);
        if (!$schema) {
            return [];
        }

        $map = [];
        foreach ((array) ($schema['sections'] ?? []) as $sec) {
            $sec_id = (string) ($sec['id'] ?? '');
            $tab = (string) ($sec['tab'] ?? 'content');
            foreach ((array) ($sec['controls'] ?? []) as $ctrl) {
                $id = (string) ($ctrl['id'] ?? '');
                if ($id === '') {
                    continue;
                }
                $ctrl['section'] = $sec_id;
                $ctrl['tab'] = $tab;
                $map[$id] = $ctrl;
            }
        }

        return $map;
    }

    /**
     * Builds the explicit, structured schema response for rtmkit/get-widget-schema.
     * Merges declarative JSON schema with live Elementor widget controls when available.
     *
     * @param string      $slug        Widget slug.
     * @param object|null $live_widget Live Elementor widget instance (optional).
     * @param array       $opts        Options: tab (all|content|style|advanced), section (string), include_group_reference (bool).
     */
    public static function build_widget_schema(string $slug, ?object $live_widget = null, array $opts = []): ?array
    {
        $declared = self::get_widget_schema($slug);
        if (!$declared && !$live_widget) {
            return null;
        }

        $tab_filter = strtolower((string) ($opts['tab'] ?? 'all'));
        $section_filter = (string) ($opts['section'] ?? '');
        $include_group_ref = array_key_exists('include_group_reference', $opts)
            ? (bool) $opts['include_group_reference']
            : true;

        $sections_summary = [];
        $controls = [];
        $group_prefixes = [];

        if ($declared) {
            foreach ((array) ($declared['sections'] ?? []) as $sec) {
                $sec_id = (string) ($sec['id'] ?? '');
                $sec_tab = strtolower((string) ($sec['tab'] ?? 'content'));
                $sec_controls = (array) ($sec['controls'] ?? []);
                $sec_groups = (array) ($sec['group_controls'] ?? []);

                $sections_summary[] = [
                    'id' => $sec_id,
                    'label' => (string) ($sec['label'] ?? $sec_id),
                    'tab' => $sec_tab,
                    'controls_count' => count($sec_controls),
                    'group_controls_count' => count($sec_groups),
                ];

                if ($tab_filter !== 'all' && $sec_tab !== $tab_filter) {
                    continue;
                }
                if ($section_filter !== '' && $sec_id !== $section_filter) {
                    continue;
                }

                foreach ($sec_controls as $c) {
                    $id = (string) ($c['id'] ?? '');
                    if ($id === '' || in_array($c['type'] ?? '', ['heading', 'raw_html', 'divider'], true)) {
                        continue;
                    }
                    $controls[$id] = self::format_declared_control($c, $sec_id, $sec_tab);
                }

                foreach ($sec_groups as $g) {
                    $name = (string) ($g['name'] ?? '');
                    $gtype = (string) ($g['type'] ?? '');
                    if ($name !== '' && $gtype !== '') {
                        $group_prefixes[$name] = [
                            'type' => $gtype,
                            'section' => $sec_id,
                            'tab' => $sec_tab,
                        ];
                    }
                }
            }

            // Include top-level group_control_prefixes when no section/tab filter is active.
            if ($tab_filter === 'all' && $section_filter === '' && !empty($declared['group_control_prefixes'])) {
                foreach ((array) $declared['group_control_prefixes'] as $prefix => $gtype) {
                    if (!isset($group_prefixes[$prefix])) {
                        $group_prefixes[$prefix] = ['type' => (string) $gtype];
                    }
                }
            }
        }

        // Merge any live Elementor controls not covered by declarative schema (e.g. dynamic/hooked controls).
        if ($live_widget && method_exists($live_widget, 'get_controls') && $section_filter === '') {
            $skip_types = ['section', 'tab', 'tabs', 'heading', 'raw_html', 'divider', 'deprecated_notice', 'alert'];
            foreach ((array) $live_widget->get_controls() as $id => $c) {
                $type = (string) ($c['type'] ?? '');
                if (in_array($type, $skip_types, true) || str_starts_with((string) $id, '_')) {
                    continue;
                }
                // Skip responsive duplicates (_tablet / _mobile) and group-control sub-keys when declared schema exists.
                if ($declared) {
                    if (str_ends_with((string) $id, '_tablet') || str_ends_with((string) $id, '_mobile')) {
                        continue;
                    }
                    if (!empty($c['groupType'])) {
                        continue;
                    }
                }
                if (isset($controls[$id])) {
                    continue;
                }
                $c_tab = strtolower((string) ($c['tab'] ?? 'content'));
                if ($tab_filter !== 'all' && $c_tab !== $tab_filter) {
                    continue;
                }
                $controls[$id] = self::format_live_control($c);
            }
        }

        $out = [
            'widgetType' => $declared['widgetType'] ?? $slug,
            'title' => $declared['title'] ?? ($live_widget && method_exists($live_widget, 'get_title') ? $live_widget->get_title() : $slug),
            'category' => $declared['rtm_category'] ?? null,
            'elementor_categories' => $declared['elementor_categories'] ?? [],
            'keywords' => $declared['keywords'] ?? [],
            'docs_url' => $declared['docs_url'] ?? null,
            'stats' => $declared['stats'] ?? [
                'sections' => count($sections_summary),
                'controls' => count($controls),
                'group_controls' => count($group_prefixes),
            ],
            'sections' => $sections_summary,
            'controls' => $controls,
            'group_control_prefixes' => $group_prefixes,
        ];

        if ($include_group_ref && !empty($group_prefixes)) {
            $all_refs = self::get_group_control_subkeys();
            $used_refs = [];
            foreach ($group_prefixes as $info) {
                $gtype = is_array($info) ? ($info['type'] ?? '') : (string) $info;
                if ($gtype !== '' && isset($all_refs[$gtype])) {
                    $used_refs[$gtype] = $all_refs[$gtype];
                }
            }
            if ($used_refs) {
                $out['group_control_subkeys_reference'] = $used_refs;
            }
        }

        return array_filter($out, static fn($v) => $v !== null);
    }

    private static function format_declared_control(array $c, string $section, string $tab): array
    {
        $item = [
            'type' => (string) ($c['type'] ?? 'text'),
            'label' => $c['label'] ?? null,
            'tab' => $tab,
            'section' => $section,
            'responsive' => !empty($c['responsive']) ? true : null,
            'default' => array_key_exists('default', $c) ? $c['default'] : null,
            'return_value' => $c['return_value'] ?? null,
            'size_units' => $c['size_units'] ?? null,
            'range' => $c['range'] ?? null,
            'min' => $c['min'] ?? null,
            'max' => $c['max'] ?? null,
            'multiple' => !empty($c['multiple']) ? true : null,
            'condition' => $c['condition'] ?? null,
        ];

        if (isset($c['options']) && is_array($c['options'])) {
            $item['options'] = array_is_list($c['options']) ? $c['options'] : array_keys($c['options']);
        }

        if (($c['type'] ?? '') === 'repeater' && !empty($c['fields']) && is_array($c['fields'])) {
            $fields = [];
            foreach ($c['fields'] as $f) {
                $fid = (string) ($f['id'] ?? $f['name'] ?? '');
                if ($fid === '') {
                    continue;
                }
                $fields[$fid] = self::format_declared_control($f, $section, $tab);
                unset($fields[$fid]['section'], $fields[$fid]['tab']);
            }
            $item['fields'] = $fields;
        }

        return array_filter($item, static fn($v) => $v !== null);
    }

    private static function format_live_control(array $c): array
    {
        $item = [
            'type' => (string) ($c['type'] ?? 'text'),
            'label' => $c['label'] ?? null,
            'tab' => $c['tab'] ?? null,
            'section' => $c['section'] ?? null,
            'default' => array_key_exists('default', $c) ? $c['default'] : null,
            'return_value' => $c['return_value'] ?? null,
            'size_units' => $c['size_units'] ?? null,
            'min' => $c['min'] ?? null,
            'max' => $c['max'] ?? null,
            'multiple' => !empty($c['multiple']) ? true : null,
            'options' => isset($c['options']) && is_array($c['options']) ? array_keys($c['options']) : null,
        ];

        return array_filter($item, static fn($v) => $v !== null);
    }

    private static function read_json(string $path): ?array
    {
        if (!is_readable($path)) {
            return null;
        }
        $raw = file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
