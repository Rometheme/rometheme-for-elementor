<?php

namespace RTMKit\Themebuilder;

if (! defined('ABSPATH')) exit;

class HeaderFooter
{
    private static $instance = null;
    private $header_template;
    private $footer_template;

    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {
        $this->header_template = \RTMKit\Modules\Themebuilder\ThemebuilderStorage::instance()->get_themebuilder_template('header');
        $this->footer_template = \RTMKit\Modules\Themebuilder\ThemebuilderStorage::instance()->get_themebuilder_template('footer');
        add_action('template_redirect', [$this, 'header_footer_template']);
    }

    public function header_footer_template($templates)
    {
        if (\RTMKit\Modules\Themebuilder\ThemebuilderModule::is_excluded_context()) {
            return $templates;
        }

        if ($this->header_template) {
            add_action('get_header', array($this, 'override_header_template'), 99);
            add_action('romethemekit_header', array($this, 'render_header'));
        }
        if ($this->footer_template) {
            add_action('get_footer', array($this, 'override_footer_template'), 99);
            add_action('romethemekit_footer', array($this, 'render_footer'));
        }
        if ($this->header_template || $this->footer_template) {
            add_action('wp_enqueue_scripts', array($this, 'enqueue_template_styles'), 20);
        }

        return $templates;
    }

    /**
     * Enqueue Elementor post CSS and widget stylesheets for active header/footer
     * templates inside <head> so widgets like NavMenu do not flash unstyled on load.
     */
    public function enqueue_template_styles()
    {
        if (is_admin() || !did_action('elementor/loaded')) {
            return;
        }

        $storage = \RTMKit\Modules\Themebuilder\ThemebuilderStorage::instance();
        $template_ids = [];

        if ($this->header_template) {
            $template_ids = array_merge($template_ids, $storage->resolve_templates('header'));
        }
        if ($this->footer_template) {
            $footers = $storage->resolve_templates('footer');
            if (!empty($footers)) {
                $template_ids[] = $footers[0];
            }
        }

        $template_ids = array_values(array_unique(array_filter(array_map('intval', $template_ids))));
        if (empty($template_ids)) {
            return;
        }

        if (isset(\Elementor\Plugin::$instance->frontend)) {
            \Elementor\Plugin::$instance->frontend->enqueue_styles();
        }

        $widget_module = \RTMKit\Modules\Widgets\WidgetModule::instance();
        foreach ($template_ids as $template_id) {
            $resolved_id = (int) \RTMKit\Modules\Helper\Wpml::object_id($template_id, 'rometheme_template');
            if ($resolved_id <= 0) {
                continue;
            }
            if (class_exists('\Elementor\Core\Files\CSS\Post')) {
                $css_file = new \Elementor\Core\Files\CSS\Post($resolved_id);
                $css_file->enqueue();
            }
            $widget_module->enqueue_document_widget_styles($resolved_id);
        }
    }

    public function override_header_template()
    {
        load_template(RTM_KIT_DIR . 'Inc/Themebuilder/templates/header_template.php');
        $templates   = array();
        $templates[] = 'header.php';
        remove_all_actions('wp_head');
        ob_start();
        locate_template($templates, true);
        ob_get_clean();
    }

    public function override_footer_template()
    {
        load_template(RTM_KIT_DIR . 'Inc/Themebuilder/templates/footer_template.php');
        $templates   = array();
        $templates[] = 'footer.php';
        remove_all_actions('wp_footer');
        ob_start();
        locate_template($templates, true);
        ob_get_clean();
    }

    public function render_header()
    {
        if (!$this->header_template) {
            return;
        }

        $storage = \RTMKit\Modules\Themebuilder\ThemebuilderStorage::instance();

        foreach ($storage->resolve_templates('header') as $header_id) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo sprintf('<header itemtype="https://schema.org/WPHeader" itemscope="itemscope">%s</header>', $storage->get_themebuilder_content($header_id));
        }
    }

    public function render_footer()
    {
        if (!$this->footer_template) {
            return;
        }

        $storage = \RTMKit\Modules\Themebuilder\ThemebuilderStorage::instance();
        $footers = $storage->resolve_templates('footer');

        if ($footers) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo sprintf('<footer itemtype="https://schema.org/WPFooter" itemscope="itemscope">%s</footer>', $storage->get_themebuilder_content($footers[0]));
        }
    }
}
