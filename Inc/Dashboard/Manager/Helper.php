<?php

namespace RTMKit\Dashboard\Manager;

if (!defined('ABSPATH')) {
    exit;
}

class Helper
{

    /**
     * Ensure `wp-admin/includes/plugin.php` is loaded.
     *
     * @return void
     */
    public static function ensure_plugin_functions()
    {
        if (!function_exists('is_plugin_active') || !function_exists('get_plugin_data')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
    }

    /**
     * Check if a specific plugin is active.
     *
     * @param string $plugin_file Plugin path relative to plugins directory.
     * @return bool
     */
    public static function is_plugin_active($plugin_file)
    {
        self::ensure_plugin_functions();
        return is_plugin_active($plugin_file);
    }

    /**
     * Invoke a private static method on a target class using Closure::bind.
     *
     * @param string $class   Target class name.
     * @param string $method  Private static method name.
     * @param mixed  ...$args Arguments passed to the method.
     * @return mixed
     */
    public static function call_private_static($class, $method, ...$args)
    {
        $clean_class = ltrim($class, '\\');
        $call = \Closure::bind(
            static function () use ($clean_class, $method, $args) {
                return $clean_class::$method(...$args);
            },
            null,
            $clean_class
        );

        return $call();
    }

    /**
     * Invoke a private/protected instance method on an object using Closure::bind.
     *
     * @param object $instance Object instance.
     * @param string $method   Method name.
     * @param mixed  ...$args  Arguments passed to the method.
     * @return mixed
     */
    public static function call_private_method($instance, $method, ...$args)
    {
        $call = \Closure::bind(
            function () use ($method, $args) {
                return $this->$method(...$args);
            },
            $instance,
            get_class($instance)
        );

        return $call();
    }

    /**
     * Convert human-readable byte size (e.g. "256M") to Megabytes.
     *
     * @param string|int $value Size value.
     * @return float|int
     */
    public static function size_in_mb($value)
    {
        return (int) wp_convert_hr_to_bytes((string) $value) / MB_IN_BYTES;
    }

    /**
     * Format a standardized system information row.
     *
     * @param string    $label Row label.
     * @param mixed     $value Row value.
     * @param bool|null $ok    Health check status.
     * @return array
     */
    public static function format_row($label, $value, $ok = null)
    {
        return array(
            'label' => $label,
            'value' => (string) $value,
            'ok' => $ok,
        );
    }

    /**
     * Verify Google reCAPTCHA secret key via HTTP API.
     *
     * @param string $secret Secret key.
     * @return bool|null True if valid, false if rejected, null on network error.
     */
    public static function verify_recaptcha_secret($secret)
    {
        $response = wp_remote_post(
            'https://www.google.com/recaptcha/api/siteverify',
            array(
                'timeout' => 10,
                'body' => array(
                    'secret' => $secret,
                    'response' => 'rtmkit-key-check',
                ),
            )
        );

        if (is_wp_error($response)) {
            return null;
        }

        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        $codes = is_array($body['error-codes'] ?? null) ? $body['error-codes'] : array();

        return !in_array('invalid-input-secret', $codes, true);
    }
}
