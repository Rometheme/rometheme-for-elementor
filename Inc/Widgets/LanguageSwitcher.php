<?php

namespace RTMKit\Widgets;

if (! defined('ABSPATH')) exit;

class LanguageSwitcher extends \Elementor\Widget_Base
{
    const STYLE_HANDLE = 'rtmkit-widget-languageswitcher';

    public function __construct($data = [], $args = null)
    {
        parent::__construct($data, $args);

        if (!wp_style_is(self::STYLE_HANDLE, 'registered')) {
            wp_register_style(
                self::STYLE_HANDLE,
                RTM_KIT_URL . 'Inc/Widgets/assets/css/languageswitcher.css',
                [],
                RTM_KIT_VERSION
            );
        }
    }

    public function get_name()
    {
        return 'rkit-language-switcher';
    }

    public function get_title()
    {
        return 'Language Switcher';
    }

    public function get_icon()
    {
        return 'rkit-widget-icon rtmicon rtmicon-globe';
    }

    public function get_categories()
    {
        return ['romethemekit_header_footer'];
    }

    public function get_keywords()
    {
        return ['language', 'switcher', 'wpml', 'polylang', 'translation', 'flag', 'multilingual', 'rometheme'];
    }

    public function get_style_depends()
    {
        return [self::STYLE_HANDLE];
    }

    public static function is_multilingual_active()
    {
        return \RTMKit\Modules\Helper\Wpml::is_active();
    }

    protected function register_controls()
    {
        $this->register_content_controls();
        $this->register_item_style_controls();
        $this->register_flag_style_controls();
        $this->register_dropdown_style_controls();
    }

    private function register_content_controls()
    {
        $this->start_controls_section('section_content', [
            'label' => esc_html__('Language Switcher', 'rometheme-for-elementor'),
            'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);

        if (!self::is_multilingual_active()) {
            $this->add_control('wpml_notice', [
                'type'            => \Elementor\Controls_Manager::RAW_HTML,
                'raw'             => esc_html__('No multilingual plugin is active. Activate WPML or Polylang to show the language switcher on your site.', 'rometheme-for-elementor'),
                'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
            ]);
        }

        $this->add_control('layout', [
            'label'   => esc_html__('Layout', 'rometheme-for-elementor'),
            'type'    => \Elementor\Controls_Manager::SELECT,
            'default' => 'dropdown',
            'options' => [
                'dropdown' => esc_html__('Dropdown', 'rometheme-for-elementor'),
                'inline'   => esc_html__('Inline', 'rometheme-for-elementor'),
            ],
        ]);

        $this->add_control('show_flag', [
            'label'        => esc_html__('Show Flag', 'rometheme-for-elementor'),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'label_on'     => esc_html__('Show', 'rometheme-for-elementor'),
            'label_off'    => esc_html__('Hide', 'rometheme-for-elementor'),
            'return_value' => 'yes',
            'default'      => 'yes',
        ]);

        $this->add_control('label_type', [
            'label'   => esc_html__('Label', 'rometheme-for-elementor'),
            'type'    => \Elementor\Controls_Manager::SELECT,
            'default' => 'native',
            'options' => [
                'native'     => esc_html__('Native Name', 'rometheme-for-elementor'),
                'translated' => esc_html__('Translated Name', 'rometheme-for-elementor'),
                'code'       => esc_html__('Language Code', 'rometheme-for-elementor'),
                'none'       => esc_html__('None', 'rometheme-for-elementor'),
            ],
        ]);

        $this->add_control('hide_current', [
            'label'        => esc_html__('Hide Current Language', 'rometheme-for-elementor'),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'label_on'     => esc_html__('Yes', 'rometheme-for-elementor'),
            'label_off'    => esc_html__('No', 'rometheme-for-elementor'),
            'return_value' => 'yes',
            'default'      => '',
            'condition'    => ['layout' => 'inline'],
        ]);

        $this->add_control('skip_missing', [
            'label'        => esc_html__('Hide Untranslated Languages', 'rometheme-for-elementor'),
            'description'  => esc_html__('Hide languages that have no translation of the current page.', 'rometheme-for-elementor'),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'label_on'     => esc_html__('Yes', 'rometheme-for-elementor'),
            'label_off'    => esc_html__('No', 'rometheme-for-elementor'),
            'return_value' => 'yes',
            'default'      => '',
        ]);

        $this->add_control('dropdown_icon', [
            'label'     => esc_html__('Dropdown Icon', 'rometheme-for-elementor'),
            'type'      => \Elementor\Controls_Manager::ICONS,
            'default'   => [
                'value'   => 'rtmicon rtmicon-chevron-down',
                'library' => 'rtmicons-regular',
            ],
            'skin'      => 'inline',
            'condition' => ['layout' => 'dropdown'],
        ]);

        $this->add_responsive_control('align', [
            'label'     => esc_html__('Alignment', 'rometheme-for-elementor'),
            'type'      => \Elementor\Controls_Manager::CHOOSE,
            'options'   => [
                'flex-start' => [
                    'title' => esc_html__('Left', 'rometheme-for-elementor'),
                    'icon'  => 'eicon-h-align-left',
                ],
                'center'     => [
                    'title' => esc_html__('Center', 'rometheme-for-elementor'),
                    'icon'  => 'eicon-h-align-center',
                ],
                'flex-end'   => [
                    'title' => esc_html__('Right', 'rometheme-for-elementor'),
                    'icon'  => 'eicon-h-align-right',
                ],
            ],
            'selectors' => [
                '{{WRAPPER}} .rkit-lang-switcher, {{WRAPPER}} .rkit-lang-switcher--inline .rkit-lang-switcher__list' => 'justify-content: {{VALUE}};',
            ],
        ]);

        $this->end_controls_section();
    }

    private function register_item_style_controls()
    {
        $this->start_controls_section('section_style_item', [
            'label' => esc_html__('Item', 'rometheme-for-elementor'),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name'     => 'item_typography',
            'selector' => '{{WRAPPER}} .rkit-lang-switcher__item, {{WRAPPER}} .rkit-lang-switcher .rkit-lang-switcher__toggle',
        ]);

        $this->add_responsive_control('item_gap', [
            'label'      => esc_html__('Space Between', 'rometheme-for-elementor'),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em', 'rem'],
            'range'      => ['px' => ['min' => 0, 'max' => 80]],
            'selectors'  => [
                '{{WRAPPER}} .rkit-lang-switcher--inline .rkit-lang-switcher__list' => 'gap: {{SIZE}}{{UNIT}};',
            ],
            'condition'  => ['layout' => 'inline'],
        ]);

        $this->add_responsive_control('item_padding', [
            'label'      => esc_html__('Padding', 'rometheme-for-elementor'),
            'type'       => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', 'rem'],
            'selectors'  => [
                '{{WRAPPER}} .rkit-lang-switcher--inline .rkit-lang-switcher__item, {{WRAPPER}} .rkit-lang-switcher .rkit-lang-switcher__toggle' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('item_radius', [
            'label'      => esc_html__('Border Radius', 'rometheme-for-elementor'),
            'type'       => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%'],
            'selectors'  => [
                '{{WRAPPER}} .rkit-lang-switcher--inline .rkit-lang-switcher__item, {{WRAPPER}} .rkit-lang-switcher .rkit-lang-switcher__toggle' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->start_controls_tabs('item_tabs');

        foreach ($this->item_states() as $state => $state_data) {
            $this->start_controls_tab('item_tab_' . $state, ['label' => $state_data['label']]);

            $this->add_control('item_color_' . $state, [
                'label'     => esc_html__('Text Color', 'rometheme-for-elementor'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [$state_data['selector'] => 'color: {{VALUE}};'],
            ]);

            $this->add_control('item_background_' . $state, [
                'label'     => esc_html__('Background Color', 'rometheme-for-elementor'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [$state_data['selector'] => 'background-color: {{VALUE}};'],
            ]);

            $this->end_controls_tab();
        }

        $this->end_controls_tabs();

        $this->end_controls_section();
    }

    private function item_states()
    {
        return [
            'normal' => [
                'label'    => esc_html__('Normal', 'rometheme-for-elementor'),
                'selector' => '{{WRAPPER}} .rkit-lang-switcher__item, {{WRAPPER}} .rkit-lang-switcher .rkit-lang-switcher__toggle',
            ],
            'hover'  => [
                'label'    => esc_html__('Hover', 'rometheme-for-elementor'),
                'selector' => '{{WRAPPER}} .rkit-lang-switcher__item:hover, {{WRAPPER}} .rkit-lang-switcher__item:focus-visible, {{WRAPPER}} .rkit-lang-switcher .rkit-lang-switcher__toggle:hover',
            ],
            'active' => [
                'label'    => esc_html__('Active', 'rometheme-for-elementor'),
                'selector' => '{{WRAPPER}} .rkit-lang-switcher__item.is-active',
            ],
        ];
    }

    private function register_flag_style_controls()
    {
        $this->start_controls_section('section_style_flag', [
            'label'     => esc_html__('Flag', 'rometheme-for-elementor'),
            'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
            'condition' => ['show_flag' => 'yes'],
        ]);

        $this->add_responsive_control('flag_width', [
            'label'      => esc_html__('Width', 'rometheme-for-elementor'),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em', 'rem'],
            'range'      => ['px' => ['min' => 8, 'max' => 64]],
            'selectors'  => [
                '{{WRAPPER}} .rkit-lang-switcher__flag' => 'width: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('flag_spacing', [
            'label'      => esc_html__('Spacing', 'rometheme-for-elementor'),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em', 'rem'],
            'range'      => ['px' => ['min' => 0, 'max' => 40]],
            'selectors'  => [
                '{{WRAPPER}} .rkit-lang-switcher__item, {{WRAPPER}} .rkit-lang-switcher__current' => 'gap: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('flag_radius', [
            'label'      => esc_html__('Border Radius', 'rometheme-for-elementor'),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', '%'],
            'range'      => ['px' => ['min' => 0, 'max' => 32]],
            'selectors'  => [
                '{{WRAPPER}} .rkit-lang-switcher__flag' => 'border-radius: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->end_controls_section();
    }

    private function register_dropdown_style_controls()
    {
        $this->start_controls_section('section_style_dropdown', [
            'label'     => esc_html__('Dropdown', 'rometheme-for-elementor'),
            'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
            'condition' => ['layout' => 'dropdown'],
        ]);

        $this->add_control('dropdown_position', [
            'label'     => esc_html__('Position', 'rometheme-for-elementor'),
            'type'      => \Elementor\Controls_Manager::CHOOSE,
            'default'   => 'left',
            'options'   => [
                'left'  => [
                    'title' => esc_html__('Left', 'rometheme-for-elementor'),
                    'icon'  => 'eicon-h-align-left',
                ],
                'right' => [
                    'title' => esc_html__('Right', 'rometheme-for-elementor'),
                    'icon'  => 'eicon-h-align-right',
                ],
            ],
            'selectors_dictionary' => [
                'left'  => 'left: 0; right: auto;',
                'right' => 'right: 0; left: auto;',
            ],
            'selectors' => [
                '{{WRAPPER}} .rkit-lang-switcher--dropdown .rkit-lang-switcher__list' => '{{VALUE}}',
            ],
        ]);

        $this->add_control('dropdown_icon_size', [
            'label'      => esc_html__('Icon Size', 'rometheme-for-elementor'),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range'      => ['px' => ['min' => 6, 'max' => 40]],
            'selectors'  => [
                '{{WRAPPER}} .rkit-lang-switcher__icon' => 'font-size: {{SIZE}}{{UNIT}};',
                '{{WRAPPER}} .rkit-lang-switcher__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('dropdown_min_width', [
            'label'      => esc_html__('Min Width', 'rometheme-for-elementor'),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em', 'rem'],
            'range'      => ['px' => ['min' => 80, 'max' => 400]],
            'selectors'  => [
                '{{WRAPPER}} .rkit-lang-switcher--dropdown .rkit-lang-switcher__list' => 'min-width: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_control('dropdown_background', [
            'label'     => esc_html__('Background Color', 'rometheme-for-elementor'),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .rkit-lang-switcher--dropdown .rkit-lang-switcher__list' => 'background-color: {{VALUE}};',
            ],
        ]);

        $this->add_responsive_control('dropdown_padding', [
            'label'      => esc_html__('Padding', 'rometheme-for-elementor'),
            'type'       => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', 'rem'],
            'selectors'  => [
                '{{WRAPPER}} .rkit-lang-switcher--dropdown .rkit-lang-switcher__list' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('dropdown_item_padding', [
            'label'      => esc_html__('Item Padding', 'rometheme-for-elementor'),
            'type'       => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', 'rem'],
            'selectors'  => [
                '{{WRAPPER}} .rkit-lang-switcher--dropdown .rkit-lang-switcher__item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name'     => 'dropdown_border',
            'selector' => '{{WRAPPER}} .rkit-lang-switcher--dropdown .rkit-lang-switcher__list',
        ]);

        $this->add_responsive_control('dropdown_radius', [
            'label'      => esc_html__('Border Radius', 'rometheme-for-elementor'),
            'type'       => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%'],
            'selectors'  => [
                '{{WRAPPER}} .rkit-lang-switcher--dropdown .rkit-lang-switcher__list' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name'     => 'dropdown_shadow',
            'selector' => '{{WRAPPER}} .rkit-lang-switcher--dropdown .rkit-lang-switcher__list',
        ]);

        $this->end_controls_section();
    }

    private function get_languages(array $settings)
    {
        return \RTMKit\Modules\Helper\Wpml::switcher_languages($settings['skip_missing'] === 'yes');
    }

    private function language_label(array $language, $label_type)
    {
        switch ($label_type) {
            case 'translated':
                return isset($language['translated_name']) ? $language['translated_name'] : '';
            case 'code':
                return isset($language['code']) ? strtoupper($language['code']) : '';
            case 'none':
                return '';
            default:
                return isset($language['native_name']) ? $language['native_name'] : '';
        }
    }

    private function render_language_content(array $language, array $settings)
    {
        $label = $this->language_label($language, $settings['label_type']);
        $name  = isset($language['native_name']) ? $language['native_name'] : '';

        if ($settings['show_flag'] === 'yes' && !empty($language['country_flag_url'])) {
            printf(
                '<img class="rkit-lang-switcher__flag" src="%1$s" alt="%2$s" width="18" height="12" loading="lazy" decoding="async">',
                esc_url($language['country_flag_url']),
                esc_attr($label === '' ? $name : '')
            );
        }

        if ($label !== '') {
            printf('<span class="rkit-lang-switcher__label">%s</span>', esc_html($label));
        }
    }

    private function render_language_link(array $language, array $settings)
    {
        $is_active = !empty($language['active']);
        $code      = isset($language['code']) ? $language['code'] : '';
        $locale    = isset($language['default_locale']) ? str_replace('_', '-', $language['default_locale']) : $code;
        ?>
        <li class="rkit-lang-switcher__list-item">
            <a class="rkit-lang-switcher__item<?php echo $is_active ? ' is-active' : ''; ?>"
                href="<?php echo esc_url($language['url']); ?>"
                hreflang="<?php echo esc_attr($locale); ?>"
                lang="<?php echo esc_attr($locale); ?>"
                <?php echo $is_active ? 'aria-current="true"' : ''; ?>>
                <?php $this->render_language_content($language, $settings); ?>
            </a>
        </li>
        <?php
    }

    protected function render()
    {
        $settings  = $this->get_settings_for_display();
        $is_editor = \Elementor\Plugin::$instance->editor->is_edit_mode();

        if (!self::is_multilingual_active()) {
            if ($is_editor) {
                printf(
                    '<div class="rkit-lang-switcher__notice">%s</div>',
                    esc_html__('Language Switcher needs WPML or Polylang to be active.', 'rometheme-for-elementor')
                );
            }
            return;
        }

        $languages = $this->get_languages($settings);

        if (empty($languages)) {
            return;
        }

        $current = $languages[0];
        foreach ($languages as $language) {
            if (!empty($language['active'])) {
                $current = $language;
                break;
            }
        }

        $is_dropdown = $settings['layout'] === 'dropdown';
        $hide_active = $is_dropdown || $settings['hide_current'] === 'yes';

        $items = array_filter($languages, function ($language) use ($hide_active) {
            return !($hide_active && !empty($language['active']));
        });

        $classes = 'rkit-lang-switcher rkit-lang-switcher--' . ($is_dropdown ? 'dropdown' : 'inline');
        ?>
        <nav class="<?php echo esc_attr($classes); ?>" aria-label="<?php echo esc_attr__('Language', 'rometheme-for-elementor'); ?>">
            <?php if ($is_dropdown) : ?>
                <div class="rkit-lang-switcher__dropdown">
                    <button type="button" class="rkit-lang-switcher__toggle" aria-haspopup="true">
                        <span class="rkit-lang-switcher__current">
                            <?php $this->render_language_content($current, $settings); ?>
                        </span>
                        <?php if (!empty($settings['dropdown_icon']['value'])) : ?>
                            <span class="rkit-lang-switcher__icon">
                                <?php \Elementor\Icons_Manager::render_icon($settings['dropdown_icon'], ['aria-hidden' => 'true']); ?>
                            </span>
                        <?php endif; ?>
                    </button>
                    <?php if (!empty($items)) : ?>
                        <ul class="rkit-lang-switcher__list">
                            <?php foreach ($items as $language) {
                                $this->render_language_link($language, $settings);
                            } ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php else : ?>
                <ul class="rkit-lang-switcher__list">
                    <?php foreach ($items as $language) {
                        $this->render_language_link($language, $settings);
                    } ?>
                </ul>
            <?php endif; ?>
        </nav>
        <?php
    }
}
