<?php

namespace RTMKit\Modules\Helper;

if (!defined('ABSPATH')) exit;

class Wpml
{
    const PROVIDER_WPML = 'wpml';
    const PROVIDER_POLYLANG = 'polylang';

    public static function provider()
    {
        if (defined('ICL_SITEPRESS_VERSION')) {
            return self::PROVIDER_WPML;
        }

        if (function_exists('pll_languages_list') && function_exists('pll_get_post_language')) {
            return self::PROVIDER_POLYLANG;
        }

        return '';
    }

    public static function is_active()
    {
        return self::provider() !== '';
    }

    public static function is_polylang()
    {
        return self::provider() === self::PROVIDER_POLYLANG;
    }

    public static function object_id($id, $type)
    {
        $id = absint($id);

        if ($id === 0 || $type === '') {
            return $id;
        }

        if (self::is_polylang()) {
            $lang = pll_current_language();

            if (!$lang) {
                return $id;
            }

            $mapped = taxonomy_exists($type) ? pll_get_term($id, $lang) : pll_get_post($id, $lang);

            return $mapped ? absint($mapped) : $id;
        }

        $mapped = apply_filters('wpml_object_id', $id, $type, true);

        return $mapped ? absint($mapped) : $id;
    }

    public static function object_ids($ids, $type)
    {
        if (empty($ids)) {
            return [];
        }

        $mapped = [];

        foreach ((array) $ids as $id) {
            $translated = self::object_id($id, $type);
            if ($translated > 0) {
                $mapped[] = $translated;
            }
        }

        return array_values(array_unique($mapped));
    }

    public static function term_ids_from_slugs($slugs, $taxonomy)
    {
        if (empty($slugs) || $taxonomy === '') {
            return [];
        }

        $ids = [];

        foreach ((array) $slugs as $slug) {
            $term = get_term_by('slug', $slug, $taxonomy);

            if (!$term || is_wp_error($term)) {
                continue;
            }

            $ids[] = self::object_id($term->term_id, $taxonomy);
        }

        return array_values(array_unique(array_filter($ids)));
    }

    public static function languages()
    {
        if (self::is_polylang()) {
            $list = [];

            foreach ((array) pll_languages_list(['fields' => '']) as $language) {
                if (!is_object($language) || empty($language->slug)) {
                    continue;
                }

                $list[] = [
                    'code' => (string) $language->slug,
                    'name' => (string) $language->name,
                    'flag' => (string) ($language->flag_url ?? ''),
                ];
            }

            return $list;
        }

        if (!self::is_active()) {
            return [];
        }

        $languages = apply_filters('wpml_active_languages', null, ['skip_missing' => 0, 'orderby' => 'custom']);
        $list      = [];

        foreach (is_array($languages) ? $languages : [] as $language) {
            if (empty($language['code'])) {
                continue;
            }

            $list[] = [
                'code' => (string) $language['code'],
                'name' => (string) ($language['translated_name'] ?? $language['native_name'] ?? $language['code']),
                'flag' => (string) ($language['country_flag_url'] ?? ''),
            ];
        }

        return $list;
    }

    public static function current_language()
    {
        if (self::is_polylang()) {
            $code = pll_current_language();

            return is_string($code) ? $code : '';
        }

        if (!self::is_active()) {
            return '';
        }

        $code = apply_filters('wpml_current_language', null);

        return is_string($code) && $code !== 'all' ? $code : '';
    }

    public static function default_language()
    {
        if (self::is_polylang()) {
            $code = function_exists('pll_default_language') ? pll_default_language() : '';

            return is_string($code) ? $code : '';
        }

        if (!self::is_active()) {
            return '';
        }

        $code = apply_filters('wpml_default_language', null);

        return is_string($code) ? $code : '';
    }

    public static function post_language($post_id, $post_type)
    {
        if (self::is_polylang()) {
            $code = pll_get_post_language(absint($post_id));

            return is_string($code) ? $code : '';
        }

        if (!self::is_active()) {
            return '';
        }

        $code = apply_filters('wpml_element_language_code', null, [
            'element_id'   => absint($post_id),
            'element_type' => $post_type,
        ]);

        return is_string($code) ? $code : '';
    }

    public static function set_post_language($post_id, $post_type, $code)
    {
        if ($code === '' || !in_array($code, wp_list_pluck(self::languages(), 'code'), true)) {
            return;
        }

        if (self::is_polylang()) {
            pll_set_post_language(absint($post_id), $code);
            return;
        }

        do_action('wpml_set_element_language_details', [
            'element_id'    => absint($post_id),
            'element_type'  => 'post_' . $post_type,
            'trid'          => false,
            'language_code' => $code,
        ]);
    }

    public static function translations($post_id, $post_type)
    {
        if (self::is_polylang()) {
            $ids = pll_get_post_translations(absint($post_id));

            return ['trid' => 0, 'ids' => array_map('intval', is_array($ids) ? $ids : [])];
        }

        if (!self::is_active()) {
            return [];
        }

        $element_type = 'post_' . $post_type;
        $trid         = apply_filters('wpml_element_trid', null, absint($post_id), $element_type);

        if (!$trid) {
            return [];
        }

        $translations = apply_filters('wpml_get_element_translations', null, $trid, $element_type);
        $map          = [];

        foreach (is_array($translations) ? $translations : [] as $code => $translation) {
            if (is_object($translation) && !empty($translation->element_id)) {
                $map[(string) $code] = (int) $translation->element_id;
            }
        }

        return ['trid' => (int) $trid, 'ids' => $map];
    }

    public static function add_translation_url($post_id, $post_type, $code)
    {
        if (self::is_polylang()) {
            return add_query_arg(
                [
                    'post_type' => $post_type,
                    'from_post' => absint($post_id),
                    'new_lang'  => $code,
                    '_wpnonce'  => wp_create_nonce('new-post-translation'),
                ],
                admin_url('post-new.php')
            );
        }

        $translations = self::translations($post_id, $post_type);

        return add_query_arg(
            [
                'post_type'   => $post_type,
                'trid'        => $translations['trid'] ?? 0,
                'lang'        => $code,
                'source_lang' => self::post_language($post_id, $post_type),
            ],
            admin_url('post-new.php')
        );
    }

    public static function switcher_languages($skip_missing)
    {
        if (self::is_polylang()) {
            $languages = function_exists('pll_the_languages')
                ? pll_the_languages(['raw' => 1, 'hide_if_no_translation' => $skip_missing ? 1 : 0])
                : [];
            $list      = [];

            foreach (is_array($languages) ? $languages : [] as $language) {
                $list[] = [
                    'code'             => (string) ($language['slug'] ?? ''),
                    'native_name'      => (string) ($language['name'] ?? ''),
                    'translated_name'  => (string) ($language['name'] ?? ''),
                    'url'              => (string) ($language['url'] ?? ''),
                    'country_flag_url' => (string) ($language['flag'] ?? ''),
                    'default_locale'   => (string) ($language['locale'] ?? ''),
                    'active'           => !empty($language['current_lang']),
                ];
            }

            return $list;
        }

        if (!self::is_active()) {
            return [];
        }

        $languages = apply_filters('wpml_active_languages', null, [
            'skip_missing' => $skip_missing ? 1 : 0,
            'orderby'      => 'custom',
        ]);

        return is_array($languages) ? array_values($languages) : [];
    }

    public static function sync_meta($post_id, $post_type, array $keys)
    {
        $translations = self::translations($post_id, $post_type);

        if (empty($translations['ids'])) {
            return;
        }

        foreach ($translations['ids'] as $translation_id) {
            if ($translation_id === (int) $post_id) {
                continue;
            }

            foreach ($keys as $key) {
                $value = get_post_meta($post_id, $key, true);

                if ($value === '' || $value === null) {
                    delete_post_meta($translation_id, $key);
                } else {
                    update_post_meta($translation_id, $key, $value);
                }
            }
        }
    }
}
