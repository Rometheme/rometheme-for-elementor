<?php

namespace RTMKit\Dashboard\Manager;

use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Schema-driven settings registry.
 *
 * Plugins / themes register setting sections through the
 * `rtmkit_settings_schema` filter. Each section is an array (or a callable
 * returning one, so translations load lazily):
 *
 *     add_filter('rtmkit_settings_schema', function ($sections) {
 *         $sections['page_title'] = require __DIR__ . '/settings/page-title.php';
 *         return $sections;
 *     });
 *
 * Section keys:
 *   label        string   Section title.
 *   description  string   Section description.
 *   fields       array    field_id => field definition (see below).
 *   option       string   Option name the values are stored in.
 *                         Default: `rtmkit_settings_{section_id}`.
 *   priority     int      Sort order in the dashboard. Default 10.
 *   available    bool|callable  False hides/disables the section (e.g. a
 *                         dependency plugin is inactive). Default true.
 *   unavailable_message string  Shown by the UI when `available` is false.
 *
 * Field keys:
 *   type         string   One of self::TYPES.
 *   label, help  string
 *   default      mixed
 *   options      array    value => label (select, radio, multiselect).
 *   min, max, step, unit  (number, slider).
 *   placeholder  string   (text-like fields).
 *   condition    array    field_id => expected value | list of values.
 *                         Only evaluated by the UI; saving ignores it.
 *   option       string   Store this field in its own option instead of the
 *                         section array (useful to map legacy options).
 *   sanitize_callback callable  Custom sanitizer: fn($value, $field) => mixed.
 */
class SchemaSettingService
{
    const FILTER = 'rtmkit_settings_schema';

    const OPTION_PREFIX = 'rtmkit_settings_';

    const TYPES = array(
        'switch',
        'text',
        'textarea',
        'password',
        'url',
        'email',
        'number',
        'slider',
        'select',
        'radio',
        'multiselect',
        'color',
        'gradient',
        'image',
    );

    /**
     * Resolved sections cache (per request).
     *
     * @var array|null
     */
    private static $sections = null;

    /**
     * All registered, normalized sections sorted by priority.
     *
     * @return array section_id => section
     */
    public static function sections()
    {
        if (null !== self::$sections) {
            return self::$sections;
        }

        $raw = apply_filters(self::FILTER, array());
        $sections = array();

        foreach ((array) $raw as $id => $schema) {
            $id = sanitize_key($id);
            if (is_callable($schema)) {
                $schema = call_user_func($schema);
            }
            if ('' === $id || !is_array($schema) || empty($schema['fields']) || !is_array($schema['fields'])) {
                continue;
            }

            $section = self::normalize_section($id, $schema);
            if ($section['fields']) {
                $sections[$id] = $section;
            }
        }

        uasort($sections, static function ($a, $b) {
            return $a['priority'] <=> $b['priority'];
        });

        // Don't freeze the registry before other plugins had a chance to hook in.
        if (did_action('init')) {
            self::$sections = $sections;
        }

        return $sections;
    }

    /**
     * Single section, or null if not registered.
     *
     * @param string $id Section id.
     * @return array|null
     */
    public static function section($id)
    {
        $sections = self::sections();
        return $sections[sanitize_key($id)] ?? null;
    }

    /**
     * Saved values of a section merged over the field defaults.
     *
     * @param string $id Section id.
     * @return array field_id => value
     */
    public static function get_values($id)
    {
        $section = self::section($id);
        if (!$section) {
            return array();
        }

        $stored = get_option($section['option'], array());
        $stored = is_array($stored) ? $stored : array();
        $values = array();

        foreach ($section['fields'] as $key => $field) {
            if (!empty($field['option'])) {
                $values[$key] = get_option($field['option'], $field['default']);
            } else {
                $values[$key] = array_key_exists($key, $stored) ? $stored[$key] : $field['default'];
            }
        }

        return apply_filters('rtmkit_settings_values', $values, $section['id'], $section);
    }

    /**
     * Single field value.
     *
     * @param string $id       Section id.
     * @param string $field    Field id.
     * @param mixed  $fallback Returned when the section/field doesn't exist.
     * @return mixed
     */
    public static function get_value($id, $field, $fallback = null)
    {
        $values = self::get_values($id);
        return array_key_exists($field, $values) ? $values[$field] : $fallback;
    }

    /**
     * Schema + current values of every section, for the dashboard.
     *
     * @return array
     */
    public function get_all()
    {
        $out = array();

        foreach (self::sections() as $id => $section) {
            $fields = array();
            foreach ($section['fields'] as $key => $field) {
                // Server-only keys never reach the browser.
                unset($field['sanitize_callback'], $field['option']);
                $fields[$key] = $field;
            }

            $out[] = array(
                'id' => $id,
                'label' => $section['label'],
                'description' => $section['description'],
                'available' => $section['available'],
                'unavailableMessage' => $section['unavailable_message'],
                'fields' => $fields,
                'values' => self::get_values($id),
            );
        }

        return $out;
    }

    /**
     * Save (partial) values of a section. Fields missing from $values keep
     * their current value; unknown keys are ignored.
     *
     * @param string $id     Section id.
     * @param array  $values field_id => raw value.
     * @return array|WP_Error Full values after saving.
     */
    public function save($id, array $values)
    {
        $section = self::section($id);
        if (!$section) {
            return self::not_found($id);
        }
        if (!$section['available']) {
            return new WP_Error(
                'rtmkit_settings_unavailable',
                $section['unavailable_message'] ?: __('This settings section is not available.', 'rometheme-for-elementor'),
                array('status' => 400)
            );
        }

        $old = self::get_values($id);
        $stored = get_option($section['option'], array());
        $stored = is_array($stored) ? $stored : array();
        $touched_section = false;

        foreach ($section['fields'] as $key => $field) {
            if (!array_key_exists($key, $values)) {
                continue;
            }

            $value = self::sanitize_field($field, $values[$key]);

            if (!empty($field['option'])) {
                update_option($field['option'], $value);
            } else {
                $stored[$key] = $value;
                $touched_section = true;
            }
        }

        if ($touched_section) {
            update_option($section['option'], $stored);
        }

        $new = self::get_values($id);
        do_action('rtmkit_settings_saved', $id, $new, $old, $section);

        return $new;
    }

    /**
     * Reset a section to its defaults.
     *
     * @param string $id Section id.
     * @return array|WP_Error Default values.
     */
    public function reset($id)
    {
        $section = self::section($id);
        if (!$section) {
            return self::not_found($id);
        }

        $old = self::get_values($id);
        delete_option($section['option']);
        foreach ($section['fields'] as $field) {
            if (!empty($field['option'])) {
                delete_option($field['option']);
            }
        }

        $new = self::get_values($id);
        do_action('rtmkit_settings_saved', $id, $new, $old, $section);

        return $new;
    }

    /**
     * Drop the resolved registry (tests, or after late registrations).
     *
     * @return void
     */
    public static function flush()
    {
        self::$sections = null;
    }

    /* ==========================================================================
     * Normalization & sanitization
     * ========================================================================== */

    private static function normalize_section($id, array $schema)
    {
        $available = $schema['available'] ?? true;
        if (is_callable($available)) {
            $available = call_user_func($available);
        }

        $fields = array();
        foreach ($schema['fields'] as $key => $field) {
            $key = sanitize_key($key);
            if ('' === $key || !is_array($field)) {
                continue;
            }
            if (!in_array($field['type'] ?? '', self::TYPES, true)) {
                _doing_it_wrong(
                    __METHOD__,
                    sprintf('Settings field "%s.%s" has an unsupported type.', esc_html($id), esc_html($key)),
                    '3.0.0'
                );
                continue;
            }
            $fields[$key] = self::normalize_field($field);
        }

        return array(
            'id' => $id,
            'label' => (string) ($schema['label'] ?? $id),
            'description' => (string) ($schema['description'] ?? ''),
            'option' => !empty($schema['option']) ? (string) $schema['option'] : self::OPTION_PREFIX . $id,
            'priority' => (int) ($schema['priority'] ?? 10),
            'available' => (bool) $available,
            'unavailable_message' => (string) ($schema['unavailable_message'] ?? ''),
            'fields' => $fields,
        );
    }

    private static function normalize_field(array $field)
    {
        $field['label'] = (string) ($field['label'] ?? '');
        $field['help'] = (string) ($field['help'] ?? '');

        if (!array_key_exists('default', $field)) {
            switch ($field['type']) {
                case 'switch':
                    $field['default'] = false;
                    break;
                case 'number':
                case 'slider':
                case 'image':
                    $field['default'] = 0;
                    break;
                case 'multiselect':
                    $field['default'] = array();
                    break;
                case 'select':
                case 'radio':
                    $field['default'] = (string) array_key_first((array) ($field['options'] ?? array()));
                    break;
                default:
                    $field['default'] = '';
            }
        }

        if (isset($field['condition']) && !is_array($field['condition'])) {
            unset($field['condition']);
        }

        return $field;
    }

    /**
     * Sanitize a raw value for a field. Invalid input falls back to the
     * field default.
     *
     * @param array $field Normalized field.
     * @param mixed $value Raw value.
     * @return mixed
     */
    public static function sanitize_field(array $field, $value)
    {
        if (!empty($field['sanitize_callback']) && is_callable($field['sanitize_callback'])) {
            return call_user_func($field['sanitize_callback'], $value, $field);
        }

        $default = $field['default'];

        switch ($field['type']) {
            case 'switch':
                return rest_sanitize_boolean($value);

            case 'number':
            case 'slider':
                if (!is_numeric($value)) {
                    return $default;
                }
                $step = $field['step'] ?? 1;
                $num = (floor((float) $step) == $step) ? (int) round((float) $value) : (float) $value;
                if (isset($field['min']) && $num < $field['min']) {
                    $num = $field['min'];
                }
                if (isset($field['max']) && $num > $field['max']) {
                    $num = $field['max'];
                }
                return $num;

            case 'select':
            case 'radio':
                $options = array_map('strval', array_keys((array) ($field['options'] ?? array())));
                return in_array((string) $value, $options, true) ? (string) $value : $default;

            case 'multiselect':
                $options = array_map('strval', array_keys((array) ($field['options'] ?? array())));
                $picked = array_map('strval', (array) $value);
                return array_values(array_intersect($picked, $options));

            case 'color':
                return self::sanitize_color($value, $default);

            case 'gradient':
                $value = trim((string) $value);
                if ('' === $value) {
                    return '';
                }
                return preg_match('/^(repeating-)?(linear|radial|conic)-gradient\([#%.,\-\w\s()]+\)$/i', $value)
                    ? $value
                    : $default;

            case 'image':
                return absint($value);

            case 'textarea':
                return sanitize_textarea_field((string) $value);

            case 'url':
                return esc_url_raw((string) $value);

            case 'email':
                return sanitize_email((string) $value);

            case 'text':
            case 'password':
            default:
                return sanitize_text_field((string) $value);
        }
    }

    private static function sanitize_color($value, $default)
    {
        $value = trim((string) $value);

        if ('' === $value || 'transparent' === strtolower($value)) {
            return $value;
        }
        if (preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value)) {
            return $value;
        }
        if (preg_match('/^(rgb|hsl)a?\(\s*[\d.%\s,\/]+\)$/i', $value)) {
            return $value;
        }
        // CSS custom property, e.g. var(--e-global-color-primary).
        if (preg_match('/^var\(--[\w-]+\)$/', $value)) {
            return $value;
        }

        return $default;
    }

    private static function not_found($id)
    {
        return new WP_Error(
            'rtmkit_settings_not_found',
            sprintf(
                /* translators: %s: settings section id. */
                __('Settings section "%s" is not registered.', 'rometheme-for-elementor'),
                $id
            ),
            array('status' => 404)
        );
    }
}
