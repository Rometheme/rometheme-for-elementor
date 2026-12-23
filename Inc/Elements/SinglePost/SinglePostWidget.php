<?php

namespace RTMKit\Elements\SinglePost;

defined('ABSPATH') || exit;

use Elementor\Widget_Base;

/**
 * Base class for free Single Post widgets. Widgets originate from rtm-blog and
 * share the same widget names so templates created with the free version stay
 * intact when rtm-blog is active (rtm-blog re-registers the same names after
 * RTMKit and overrides them).
 */
abstract class SinglePostWidget extends Widget_Base
{
    const CATEGORY = \RTMKit\Modules\Widgets\WidgetModule::SINGLE_POST_CATEGORY;

    /**
     * @return array{id: string, name: string, widget_name: string, icon?: string, tags?: string[], docsURL?: string, scripts?: array{css?: string}}
     */
    abstract public static function metadata(): array;

    public function get_name(): string
    {
        return static::metadata()['widget_name'];
    }

    public function get_title(): string
    {
        return static::metadata()['name'];
    }

    public function get_icon(): string
    {
        return !empty(static::metadata()['icon']) ? 'rkit-widget-icon ' . static::metadata()['icon'] : 'eicon-apps';
    }

    public function get_categories(): array
    {
        return [self::CATEGORY];
    }

    public function get_keywords(): array
    {
        return static::metadata()['tags'] ?? [];
    }

    public function get_custom_help_url()
    {
        return static::metadata()['docsURL'] ?? '';
    }

    public function get_style_depends(): array
    {
        $css = static::metadata()['scripts']['css'] ?? '';

        if ('' === $css) {
            return [];
        }

        $handle = 'rtmkit-sp-' . static::metadata()['id'] . '-css';

        // Registered on demand: Elementor requests this dependency when the
        // widget is rendered on both the frontend and in the editor preview.
        if (!wp_style_is($handle, 'registered')) {
            wp_register_style($handle, RTM_KIT_URL . 'assets/css/single-post/' . $css, [], RTM_KIT_VERSION);
        }

        return [$handle];
    }

    public function widgetSlug(): string
    {
        return $this->get_name();
    }
}
