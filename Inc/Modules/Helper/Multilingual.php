<?php

namespace RTMKit\Modules\Helper;

if (!defined('ABSPATH'))
    exit;

/**
 * Multilingual abstraction layer (WPML + Polylang).
 *
 * All other code calls this class directly without knowing which plugin is active.
 * When no multilingual plugin is active, all methods return the input value unchanged.
 */
class Multilingual
{
    const POST_TYPE = 'rometheme_template';

    /** Template meta keys that must be copied to translations (keep in sync with wpml-config.xml). */
    const META_KEYS = [
        'rometheme_template_type',
        'rometheme_template_active',
        'rometheme_template_condition',
    ];

    private static $registered = false;

    /* ------------------------------------------------------------------
     * Detection & registration
     * ------------------------------------------------------------------ */

    /**
     * Detect the active multilingual provider.
     *
     * @return string|null 'wpml', 'polylang', or null if none is active.
     */
    public static function provider()
    {
        if (has_filter('wpml_object_id')) {
            return 'wpml';
        }
        if (function_exists('pll_get_post')) {
            return 'polylang';
        }
        return null;
    }

    /**
     * Check whether a supported multilingual plugin is active.
     *
     * @return bool
     */
    public static function is_active(): bool
    {
        return self::provider() !== null;
    }

    /**
     * Register template post type and meta sync hooks for Polylang (WPML uses wpml-config.xml).
     * Call once early during module bootstrap, including in admin.
     *
     * @return void
     */
    public static function register()
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        add_filter('pll_get_post_types', function ($types, $is_settings = false) {
            $types[self::POST_TYPE] = self::POST_TYPE;
            return $types;
        }, 10, 2);

        add_filter('pll_copy_post_metas', function ($metas) {
            return array_values(array_unique(array_merge((array) $metas, self::META_KEYS)));
        });
    }

    /* ------------------------------------------------------------------
     * Language
     * ------------------------------------------------------------------ */

    /**
     * Get the site's default language code.
     *
     * @return string|null
     */
    public static function default_lang()
    {
        switch (self::provider()) {
            case 'wpml':
                return apply_filters('wpml_default_language', null) ?: null;
            case 'polylang':
                return function_exists('pll_default_language') ? (pll_default_language() ?: null) : null;
        }
        return null;
    }

    /**
     * Get the current request language code.
     *
     * @return string|null
     */
    public static function current_lang()
    {
        switch (self::provider()) {
            case 'wpml':
                return apply_filters('wpml_current_language', null) ?: null;
            case 'polylang':
                return function_exists('pll_current_language') ? (pll_current_language() ?: null) : null;
        }
        return null;
    }

    /* ------------------------------------------------------------------
     * Post
     * ------------------------------------------------------------------ */

    /**
     * Get the post ID in the active language, falling back to the original ID if untranslated.
     *
     * @param int         $id        Post ID.
     * @param string|null $post_type Optional post type.
     * @return int
     */
    public static function translate_post_id($id, $post_type = null)
    {
        $id = (int) $id;
        if (!$id) {
            return $id;
        }
        $post_type = $post_type ?: get_post_type($id);

        switch (self::provider()) {
            case 'wpml':
                return (int) apply_filters('wpml_object_id', $id, $post_type, true);
            case 'polylang':
                $lang = self::current_lang();
                if (!$lang) {
                    return $id;
                }
                $translated = pll_get_post($id, $lang);
                return $translated ? (int) $translated : $id;
        }
        return $id;
    }

    /**
     * Get the post ID in the default language. Used for condition normalization.
     *
     * @param int         $id        Post ID.
     * @param string|null $post_type Optional post type.
     * @return int
     */
    public static function original_post_id($id, $post_type = null)
    {
        $id = (int) $id;
        if (!$id) {
            return $id;
        }
        $post_type = $post_type ?: get_post_type($id);
        $default = self::default_lang();

        switch (self::provider()) {
            case 'wpml':
                return (int) apply_filters('wpml_object_id', $id, $post_type, true, $default);
            case 'polylang':
                if (!$default) {
                    return $id;
                }
                $original = pll_get_post($id, $default);
                return $original ? (int) $original : $id;
        }
        return $id;
    }

    /**
     * Return true if the post is a translation of another post (not the original version).
     *
     * @param int|\WP_Post $post Post ID or object.
     * @return bool
     */
    public static function is_translation($post): bool
    {
        $post = get_post($post);
        if (!$post) {
            return false;
        }
        return self::original_post_id($post->ID, $post->post_type) !== (int) $post->ID;
    }

    /* ------------------------------------------------------------------
     * Term (for category / taxonomy-based conditions)
     * ------------------------------------------------------------------ */

    /**
     * Get the term ID in the default language.
     *
     * @param int    $term_id  Term ID.
     * @param string $taxonomy Taxonomy slug.
     * @return int
     */
    public static function original_term_id($term_id, $taxonomy)
    {
        $term_id = (int) $term_id;
        $default = self::default_lang();

        switch (self::provider()) {
            case 'wpml':
                return (int) apply_filters('wpml_object_id', $term_id, $taxonomy, true, $default);
            case 'polylang':
                if (!$default || !function_exists('pll_get_term')) {
                    return $term_id;
                }
                $original = pll_get_term($term_id, $default);
                return $original ? (int) $original : $term_id;
        }
        return $term_id;
    }
}