<?php
/**
 * Duplicate RTM forms into another language.
 *
 * @package RTMKit
 */

namespace RTMKit\Dashboard\Forms;

defined('ABSPATH') || exit;

final class RTM_Form_Duplicate_Translation
{

    private const POST_TYPE = 'romethemeform_form';
    private const ACTION = 'rtmkit_duplicate_form_translation';

    /**
     * Register admin-post handler.
     */
    public static function register()
    {
        add_action(
            'admin_post_' . self::ACTION,
            array(__CLASS__, 'handle')
        );
    }

    /**
     * Generate duplicate URL.
     *
     * @param int    $post_id Source form ID.
     * @param string $language Target language.
     * @return string
     */
    public static function url($post_id, $language)
    {
        $post_id = absint($post_id);
        $language = sanitize_key($language);

        return add_query_arg(
            array(
                'action' => self::ACTION,
                'post_id' => $post_id,
                'language' => $language,
            ),
            wp_nonce_url(
                admin_url('admin-post.php'),
                self::nonce_action($post_id, $language)
            )
        );
    }

    /**
     * Nonce action.
     */
    private static function nonce_action($post_id, $language)
    {
        return self::ACTION . '_' . absint($post_id) . '_' . sanitize_key($language);
    }

    /**
     * Handle duplicate request.
     */
    public static function handle()
    {

        $post_id = isset($_GET['post_id'])
            ? absint($_GET['post_id'])
            : 0;

        $language = isset($_GET['language'])
            ? sanitize_key(wp_unslash($_GET['language']))
            : '';

        check_admin_referer(
            self::nonce_action($post_id, $language)
        );

        $source = get_post($post_id);

        if (
            !$source ||
            self::POST_TYPE !== $source->post_type ||
            'trash' === $source->post_status
        ) {
            self::fail(
                __('The source form could not be found.', 'rometheme-for-elementor')
            );
        }

        if (!current_user_can('edit_post', $post_id)) {
            self::fail(
                __('You cannot edit the source form.', 'rometheme-for-elementor')
            );
        }

        $post_type = get_post_type_object(self::POST_TYPE);

        if (
            !$post_type ||
            empty($post_type->cap->create_posts) ||
            !current_user_can($post_type->cap->create_posts)
        ) {
            self::fail(
                __('You do not have permission to create forms.', 'rometheme-for-elementor')
            );
        }

        $provider = RTM_Form_Languages::provider();

        if (!$provider) {
            self::fail(
                __('No multilingual provider is available.', 'rometheme-for-elementor')
            );
        }

        if (!self::is_active_language($provider, $language)) {
            self::fail(
                __('The selected language is not available.', 'rometheme-for-elementor')
            );
        }

        /*
         * Duplicate through the selected multilingual provider.
         *
         * Existing translation returns its existing ID.
         * New translation returns its newly created ID.
         */
        $result = ('polylang' === $provider)
            ? self::duplicate_polylang($source, $language)
            : self::duplicate_wpml($source, $language);

        if (is_wp_error($result)) {
            self::fail($result->get_error_message());
        }

        $new_id = absint($result);

        if (!$new_id || !get_post($new_id)) {
            self::fail(
                __('The form could not be duplicated.', 'rometheme-for-elementor')
            );
        }

        /*
         * Redirect to Elementor editor.
         */
        $elementor_url = add_query_arg(
            array(
                'post' => $new_id,
                'action' => 'elementor',
            ),
            admin_url('post.php')
        );

        wp_safe_redirect($elementor_url);
        exit;
    }

    /**
     * Validate active language.
     */
    private static function is_active_language($provider, $language)
    {

        if ('polylang' === $provider) {
            $active = pll_languages_list(
                array(
                    'fields' => 'slug',
                )
            );

            return in_array($language, (array) $active, true);
        }

        $active = apply_filters(
            'wpml_active_languages',
            null,
            array(
                'skip_missing' => 0,
            )
        );

        foreach ((array) $active as $item) {
            if (
                isset($item['language_code']) &&
                $item['language_code'] === $language
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Duplicate with Polylang.
     */
    private static function duplicate_polylang(
        \WP_Post $source,
        $target_language
    ) {
        $source_id = $source->ID;

        /*
         * Assign default language when source has no language.
         */
        $source_language = pll_get_post_language(
            $source_id,
            'slug'
        );

        if (!$source_language) {
            $source_language = pll_default_language('slug');

            if (!$source_language) {
                return new \WP_Error(
                    'rtmkit_missing_default_language',
                    __('The default language could not be determined.', 'rometheme-for-elementor')
                );
            }

            pll_set_post_language(
                $source_id,
                $source_language
            );
        }

        /*
         * Get existing translations.
         */
        $translations = (array) pll_get_post_translations(
            $source_id
        );

        /*
         * If translation already exists, open it instead
         * of creating another duplicate.
         */
        if (!empty($translations[$target_language])) {
            return (int) $translations[$target_language];
        }

        /*
         * Source is already in target language.
         */
        if ($source_language === $target_language) {
            return $source_id;
        }

        /*
         * Create duplicated form.
         */
        $new_id = self::insert_duplicate(
            $source,
            $target_language
        );

        if (is_wp_error($new_id)) {
            return $new_id;
        }

        /*
         * Assign target language.
         */
        pll_set_post_language(
            $new_id,
            $target_language
        );

        /*
         * Connect source and target translations.
         */
        $translations[$source_language] = $source_id;
        $translations[$target_language] = $new_id;

        pll_save_post_translations(
            $translations
        );

        /*
         * Verify relationship.
         */
        $saved = (array) pll_get_post_translations(
            $source_id
        );

        if (
            empty($saved[$target_language]) ||
            (int) $saved[$target_language] !== $new_id
        ) {
            wp_delete_post($new_id, true);

            return new \WP_Error(
                'rtmkit_polylang_link_failed',
                __('The Polylang translation relationship could not be saved.', 'rometheme-for-elementor')
            );
        }

        return $new_id;
    }

    /**
     * Duplicate with WPML.
     */
    private static function duplicate_wpml(
        \WP_Post $source,
        $target_language
    ) {
        $source_id = $source->ID;

        $element_type = 'post_' . self::POST_TYPE;

        /*
         * Get source language details.
         */
        $details = apply_filters(
            'wpml_element_language_details',
            null,
            array(
                'element_id' => $source_id,
                'element_type' => $element_type,
            )
        );

        /*
         * Assign default language when source has no language.
         */
        if (
            !is_object($details) ||
            empty($details->language_code)
        ) {
            $source_language = apply_filters(
                'wpml_default_language',
                null
            );

            if (!$source_language) {
                return new \WP_Error(
                    'rtmkit_wpml_default_language_missing',
                    __('The WPML default language could not be determined.', 'rometheme-for-elementor')
                );
            }

            do_action(
                'wpml_set_element_language_details',
                array(
                    'element_id' => $source_id,
                    'element_type' => $element_type,
                    'trid' => false,
                    'language_code' => $source_language,
                    'source_language_code' => null,
                )
            );

            $details = apply_filters(
                'wpml_element_language_details',
                null,
                array(
                    'element_id' => $source_id,
                    'element_type' => $element_type,
                )
            );
        }

        if (
            !is_object($details) ||
            empty($details->trid) ||
            empty($details->language_code)
        ) {
            return new \WP_Error(
                'rtmkit_wpml_translation_group_missing',
                __('The WPML translation group could not be determined.', 'rometheme-for-elementor')
            );
        }

        $source_language = $details->language_code;
        $trid = (int) $details->trid;

        /*
         * Get existing translations.
         */
        $translations = (array) apply_filters(
            'wpml_get_element_translations',
            array(),
            $trid,
            $element_type
        );

        /*
         * Prevent duplicate translation.
         */
        if (
            isset($translations[$target_language]) &&
            !empty($translations[$target_language]->element_id)
        ) {
            return (int) $translations[$target_language]->element_id;
        }

        if ($source_language === $target_language) {
            return $source_id;
        }

        /*
         * Create duplicated form.
         */
        $new_id = self::insert_duplicate(
            $source,
            $target_language
        );

        if (is_wp_error($new_id)) {
            return $new_id;
        }

        /*
         * Connect to existing WPML translation group.
         */
        do_action(
            'wpml_set_element_language_details',
            array(
                'element_id' => $new_id,
                'element_type' => $element_type,
                'trid' => $trid,
                'language_code' => $target_language,
                'source_language_code' => $source_language,
            )
        );

        /*
         * Verify relationship.
         */
        $saved_details = apply_filters(
            'wpml_element_language_details',
            null,
            array(
                'element_id' => $new_id,
                'element_type' => $element_type,
            )
        );

        if (
            !is_object($saved_details) ||
            empty($saved_details->trid) ||
            (int) $saved_details->trid !== $trid ||
            $saved_details->language_code !== $target_language
        ) {
            wp_delete_post($new_id, true);

            return new \WP_Error(
                'rtmkit_wpml_link_failed',
                __('The WPML translation relationship could not be saved.', 'rometheme-for-elementor')
            );
        }

        return $new_id;
    }

    /**
     * Insert duplicated form and copy metadata.
     *
     * @param \WP_Post $source Source form.
     * @param string   $language Target language.
     * @return int|\WP_Error
     */
    private static function insert_duplicate(
        \WP_Post $source,
        $language
    ) {
        $title = sprintf(
            '%s (%s)',
            $source->post_title,
            strtoupper($language)
        );

        $new_id = wp_insert_post(
            wp_slash(
                array(
                    'post_type' => $source->post_type,
                    'post_status' => 'draft',
                    'post_title' => $title,
                    'post_content' => $source->post_content,
                    'post_excerpt' => $source->post_excerpt,
                    'post_author' => get_current_user_id(),
                    'post_parent' => $source->post_parent,
                    'menu_order' => $source->menu_order,
                    'comment_status' => $source->comment_status,
                    'ping_status' => $source->ping_status,
                )
            ),
            true
        );

        if (is_wp_error($new_id)) {
            return $new_id;
        }

        /*
         * Copy Elementor and RTMForm metadata.
         */
        self::copy_post_meta(
            $source->ID,
            $new_id
        );

        /*
         * Generate shortcode for the new form ID.
         */
        self::update_shortcode(
            $source->ID,
            $new_id
        );

        /*
         * Clear Elementor CSS cache.
         */
        self::clear_elementor_cache();

        return $new_id;
    }

    /**
     * Copy source post metadata.
     */

    /**
     * Copy source post metadata to duplicated form.
     *
     * Elementor page settings must always be an array.
     *
     * @param int $source_id Source form ID.
     * @param int $target_id Duplicated form ID.
     */
    private static function copy_post_meta(
        $source_id,
        $target_id
    ) {
        $metadata = get_post_meta($source_id);

        $excluded = array(
            '_edit_lock',
            '_edit_last',
            '_wp_old_slug',
            '_wp_trash_meta_status',
            '_wp_trash_meta_time',

            // Regenerated by Elementor.
            '_elementor_css',
            '_elementor_element_cache',

            // Must be copied separately with type validation.
            '_elementor_page_settings',

            // Regenerated using the new form ID.
            'rtform_shortcode',
        );

        foreach ($metadata as $key => $values) {

            if (in_array($key, $excluded, true)) {
                continue;
            }

            // Avoid copying translation plugin internal metadata.
            if (
                0 === strpos($key, '_icl_') ||
                0 === strpos($key, '_wpml_')
            ) {
                continue;
            }

            // Remove metadata created by post insertion hooks.
            delete_post_meta(
                $target_id,
                $key
            );

            foreach ($values as $value) {
                add_post_meta(
                    $target_id,
                    $key,
                    $value
                );
            }
        }

        /*
         * Elementor page settings.
         *
         * Elementor expects an array, not a string.
         */
        self::copy_elementor_page_settings(
            $source_id,
            $target_id
        );

        clean_post_cache($target_id);
    }

    /**
     * Copy and normalize Elementor page settings.
     *
     * @param int $source_id Source form ID.
     * @param int $target_id Duplicated form ID.
     */
    private static function copy_elementor_page_settings(
        $source_id,
        $target_id
    ) {
        $settings = get_post_meta(
            $source_id,
            '_elementor_page_settings',
            true
        );

        /*
         * Handle serialized values.
         */
        $settings = maybe_unserialize($settings);

        /*
         * Handle JSON string values.
         */
        if (is_string($settings) && '' !== $settings) {

            $decoded = json_decode(
                $settings,
                true
            );

            if (
                JSON_ERROR_NONE === json_last_error() &&
                is_array($decoded)
            ) {
                $settings = $decoded;
            }
        }

        /*
         * Elementor requires an array.
         * Never copy malformed string settings.
         */
        if (!is_array($settings)) {
            $settings = array();
        }

        update_post_meta(
            $target_id,
            '_elementor_page_settings',
            $settings
        );
    }


    /**
     * Generate shortcode for duplicated form.
     *
     * The shortcode must reference the new form ID.
     */
    private static function update_shortcode(
        $source_id,
        $target_id
    ) {
        $source_shortcode = (string) get_post_meta(
            $source_id,
            'rtform_shortcode',
            true
        );

        if (
            $source_shortcode &&
            preg_match(
                '/form_id\s*=\s*["\']?\d+["\']?/i',
                $source_shortcode
            )
        ) {
            $shortcode = preg_replace_callback(
                '/(form_id\s*=\s*["\']?)\d+(["\']?)/i',
                function ($matches) use ($target_id) {
                    return $matches[1] . $target_id . $matches[2];
                },
                $source_shortcode,
                1
            );
        } else {
            $shortcode = '[rform form_id=' . $target_id . ']';
        }

        update_post_meta(
            $target_id,
            'rtform_shortcode',
            $shortcode
        );
    }

    /**
     * Clear Elementor CSS cache.
     */
    private static function clear_elementor_cache()
    {
        if (
            class_exists('\Elementor\Plugin') &&
            isset(\Elementor\Plugin::$instance->files_manager) &&
            method_exists(
                \Elementor\Plugin::$instance->files_manager,
                'clear_cache'
            )
        ) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }
    }

    /**
     * Display an error.
     */
    private static function fail($message)
    {
        wp_die(
            esc_html($message),
            esc_html__('Unable to duplicate form', 'rometheme-for-elementor'),
            array(
                'back_link' => true,
            )
        );
    }
}
