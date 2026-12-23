<?php

namespace RTMKit\Elements;

 if ( ! defined( 'ABSPATH' ) ) exit;

class ImageGallery extends \Elementor\Widget_Base
{
    private function get_widget_data()
    {
        return \RTMkit\Modules\Widgets\WidgetStorage::instance()->get_widget_data_by_key('image_gallery');
    }

    public function get_name()
    {
        return 'rkit_image_gallery';
    }
    public function get_title()
    {
        return $this->get_widget_data()['name'];
    }

    public function get_icon()
    {
        $icon = 'rkit-widget-icon ' . $this->get_widget_data()['icon'];
        return $icon;
    }
    public function get_keywords()
    {
        return ['rometheme', 'image', 'box', 'image-box', 'mansonry', ' image gallery'];
    }

    function get_custom_help_url()
    {
        return 'https://support.rometheme.net/docs/romethemekit/widgets/';
    }

    public function get_categories()
    {
        return ['romethemekit_widgets'];
    }

    public function get_style_depends()
    {
        return ['rtmkit-element-image_gallery' , 'rtmkit-lib-glightbox.min'];
    }

    public function get_script_depends()
    {
        return ['rtmkit-element-image_gallery' , 
        // 'rtmkit-lib-masonry.pkgd.min' , 
        'rtmkit-lib-imagesloaded.pkgd.min' , 'rtmkit-lib-glightbox.min'];
    }
    protected function register_controls()
    {
        $this->start_controls_section('content_section', [
            'label' => esc_html('Layout'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT
        ]);

        $this->add_control('layout_option', [
            'label' => esc_html('Layout'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'masonry' => esc_html('Masonry'),
                'grid' => esc_html('Grid'),
            ],
            'default' => 'masonry'
        ]);

        $this->add_responsive_control('img-aspect-ratio-ig', [
            'label' => esc_html__('Image Aspect Ratio', 'rometheme-for-elementor'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                '1/1' => esc_html__('1 : 1', 'rometheme-for-elementor'),
                '3/2' => esc_html__('3 : 2', 'rometheme-for-elementor'),
                '2/3' => esc_html__('2 : 3', 'rometheme-for-elementor'),
                '5/4' => esc_html__('5 : 4', 'rometheme-for-elementor'),
                '4/5' => esc_html__('4 : 5', 'rometheme-for-elementor'),
                '16/9' => esc_html__('16 : 9', 'rometheme-for-elementor'),
                '9/16' => esc_html__('9 : 16', 'rometheme-for-elementor'),

            ],
            'default' => '1/1',
            'selectors' => [
                '{{WRAPPER}} .gallery_image, {{WRAPPER}} .gallery_image img' => 'aspect-ratio:{{VALUE}}'
            ],
            'condition' => [
                'layout_option' => 'grid',
            ]
        ]);

        $this->add_responsive_control(
            'column',
            [
                'label' => esc_html__('Column', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 1,
                'max' => 100,
                'step' => 1,
                'desktop_default' => 3,
                'tablet_default' => 3,
                'mobile_default' => 1,
                'selectors' => [
                    '{{WRAPPER}} .masonry' => 'column-count: {{value}};',
                ],
                'condition' => [
                    'layout_option' => 'masonry',
                ]
            ]
        );

        $this->add_responsive_control(
            'column_grid',
            [
                'label' => __('Column', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 1,
                'max' => 100,
                'default' => 3,
                'tablet_default' => 3,
                'mobile_default' => 1,
                'selectors' => [
                    '{{WRAPPER}} .grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
                ],
                'condition' => [
                    'layout_option' => 'grid',
                ]
            ]
        );

        $this->add_control(
            'lazy_load_ig',
            [
                'label' => esc_html__('Lazy Load', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'rometheme-for-elementor'),
                'label_off' => esc_html__('No', 'rometheme-for-elementor'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );


        $this->add_control(
            'gallery',
            [
                'label' => esc_html__('Add Images', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::GALLERY,
                'show_label' => false,
                'default' => [],
            ]
        );

        // $this->add_group_control(
        //     \Elementor\Group_Control_Image_Size::get_type(),
        //     [
        //         'name' => 'thumbnail_ig',  
        //         'exclude' => ['custom'],
        //         'include' => [],
        //         'default' => 'large',
        //     ]
        // );


        $this->add_control(
            'hover_animation_ig',
            [
                'label' => esc_html__('Hover Image', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::HOVER_ANIMATION,
                'default' => 'grow',
            ]
        );

        $this->add_control(
            'lightbox',
            [
                'label' => esc_html__('Lightbox', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    // 'default' => esc_html('Default'),
                    'yes' => esc_html('Yes'),
                    'no' => esc_html('No'),
                ],
                'default' => 'yes',
            ]
        );
        $this->end_controls_section();

        // style =====================================================================================================

        $this->start_controls_section('Container_style_section', [
            'label' => esc_html__('Container', 'rometheme-for-elementor'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);


        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'gallery_image_border',
                'label' => esc_html__('Border  ', 'rometheme-for-elementor'),
                'selector' => '{{WRAPPER}} .brick',

            ]
        );

        $this->add_responsive_control(
            'gallery_image_radius',
            [
                'label' => esc_html__('Border Radius', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%', 'em', 'rem'],
                'selectors' => [
                    // '{{WRAPPER}} .brick , {{WRAPPER}} .brick .gallery_image' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    '{{WRAPPER}} .brick' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Background::get_type(),

            [
                'name' => 'ig_backgroud',
                'label' => esc_html__('Container Background', 'rometheme-for-elementor'),
                'types' => ['classic', 'gradient'],
                'selector' => '{{WRAPPER}} .rkit-gallery-masonry-container'
            ]
        );

        $this->add_responsive_control(
            'spacebetween',
            [
                'label' => esc_html__('Spacing', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 100,
                        'step' => 1,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 20
                ],
                'selectors' => [
                    '{{WRAPPER}} .rkit-gallery-masonry' => 'column-gap: {{SIZE}}{{UNIT}};', /* horizontal gap between columns */
                    '{{WRAPPER}} .brick' => 'margin-bottom: {{SIZE}}{{UNIT}};', /* vertical gap between items */
                ]

            ]
        );

        $this->end_controls_section();

        /*
         * Elementor's lightbox renders directly inside <body>, outside {{WRAPPER}}.
         * Its dialog ID is elementor-lightbox-slideshow-<slideshow>, and the slideshow
         * is unique per widget (see render()), so these styles apply only to this gallery.
         */
        $lightbox = '#elementor-lightbox-slideshow-rkit-gallery-{{ID}}';

        $this->start_controls_section('lightbox_style_section', [
            'label' => esc_html__('Lightbox', 'rometheme-for-elementor'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            'condition' => [
                'lightbox' => 'yes',
            ],
        ]);

        $this->add_control(
            'lightbox_background',
            [
                'label' => esc_html__('Background Color', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    $lightbox => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'lightbox_ui_color',
            [
                'label' => esc_html__('UI Color', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    $lightbox => '--lightbox-ui-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'lightbox_ui_color_hover',
            [
                'label' => esc_html__('UI Hover Color', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    $lightbox => '--lightbox-ui-color-hover: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'lightbox_text_color',
            [
                'label' => esc_html__('Counter Color', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    $lightbox => '--lightbox-text-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'lightbox_navigation_icons_size',
            [
                'label' => esc_html__('Navigation Icons Size', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range' => [
                    'px' => [
                        'min' => 10,
                        'max' => 80,
                    ],
                ],
                'selectors' => [
                    $lightbox => '--lightbox-navigation-icons-size: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'lightbox_toolbar_icons_size',
            [
                'label' => esc_html__('Toolbar Icons Size', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range' => [
                    'px' => [
                        'min' => 10,
                        'max' => 60,
                    ],
                ],
                'selectors' => [
                    $lightbox => '--lightbox-header-icons-size: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'lightbox_image_radius',
            [
                'label' => esc_html__('Image Border Radius', 'rometheme-for-elementor'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors' => [
                    $lightbox . ' .elementor-lightbox-image' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }
    protected function render()
    {
        $settings = $this->get_settings_for_display();

        if ($settings['lazy_load_ig'] == 'yes') {
            $lazy = 'skeleton';
        } else {
            $lazy = '';
        }

?>

        <div class="rkit-gallery-masonry-container">
            <div class="rkit-gallery-masonry <?php echo esc_attr($settings['layout_option']) ?>">
                <?php foreach ((array) ($settings['gallery'] ?? []) as $image) :
                    $hover_animation_ig_class = !empty($settings['hover_animation_ig']) ? ' elementor-animation-' . $settings['hover_animation_ig'] : '';
                    $image_id     = !empty($image['id']) ? absint($image['id']) : 0;
                    $resolved_url = $image_id ? wp_get_attachment_image_url($image_id, 'full') : '';
                    $raw_url      = !empty($resolved_url) ? $resolved_url : (!empty($image['url']) ? (string) $image['url'] : '');
                    $safe_url     = esc_url($raw_url, ['http', 'https']);
                    if (empty($safe_url)) {
                        continue;
                    }
                    $image_alt = !empty($image['alt'])
                        ? $image['alt']
                        : ($image_id ? get_post_meta($image_id, '_wp_attachment_image_alt', true) : '');
                    if (empty($image_alt)) {
                        $image_alt = esc_html__('Gallery Image', 'rometheme-for-elementor');
                    }
                ?>
                    <div class="brick">
                        <div class="<?php echo esc_attr($lazy); ?>"></div>
                        <?php if ($settings['lightbox'] === 'default' || $settings['lightbox'] === 'yes') : ?>
                            <?php // Unique slideshow per widget: previously all galleries on the page shared one slideshow ("gallery"). ?>
                            <a data-elementor-open-lightbox="yes" data-elementor-lightbox-slideshow="rkit-gallery-<?php echo esc_attr($this->get_id()); ?>" href="<?php echo esc_url($safe_url, ['http', 'https']); ?>">
                            <?php endif; ?>
                            <img src="<?php echo esc_url($safe_url, ['http', 'https']); ?>"
                                class="gallery_image <?php echo esc_attr($hover_animation_ig_class); ?>"
                                alt="<?php echo esc_attr($image_alt); ?>"
                                loading="lazy" />
                            <?php if ($settings['lightbox'] === 'default' || $settings['lightbox'] === 'yes') : ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

            </div>
        </div>

<?php }
}
