<?php


namespace RTMKit\Extensions;
use Elementor\Plugin;
use RomethemePro;

if ( ! defined( 'ABSPATH' ) ) exit;

class RkitToolTips
{


  public function init()
  {
    // Add tooltip controls to widgets and containers.
    add_action('elementor/element/common/_section_style/after_section_end', array($this, 'add_widget_options'), 10);
    add_action('elementor/element/container/section_layout/after_section_end', array($this, 'add_container_options'), 10, 2);


    // Add tooltip on render.
    // add_action('elementor/frontend/container/before_render', [$this, 'render_container_tooltip']);
    // add_action('elementor/frontend/widget/before_render', [$this, 'render_widget_tooltip']);


    add_action('elementor/frontend/after_register_styles', [$this, 'register_tooltip_styles']);
    add_action('elementor/frontend/after_enqueue_styles', [$this, 'enqueue_tooltip_styles_for_document']);
    add_action('elementor/frontend/before_render', [$this, 'enqueue_tooltip_styles']);
  }

  public function register_tooltip_styles()
  {
    wp_register_style(
      'rkit-tooltips-style',
      RTM_KIT_URL . 'Inc/Extensions/assets/css/tooltip.css',
      [],
      RTM_KIT_VERSION
    );
  }

  public function enqueue_tooltip_styles($element)
  {
    if ('enabled' !== $element->get_settings_for_display('rtm_tooltip_text_switch')) {
      return;
    }

    wp_enqueue_style('rkit-tooltips-style');
  }

  public function enqueue_tooltip_styles_for_document()
  {
    $post_id = Plugin::$instance->preview->is_preview_mode()
      ? Plugin::$instance->preview->get_post_id()
      : get_the_ID();

    if (!$post_id) {
      return;
    }

    $document = Plugin::$instance->documents->get_doc_for_frontend($post_id);
    if ($document && $this->has_enabled_tooltip($document->get_elements_data())) {
      wp_enqueue_style('rkit-tooltips-style');
    }
  }

  private function has_enabled_tooltip($elements)
  {
    foreach ($elements as $element) {
      if ('enabled' === ($element['settings']['rtm_tooltip_text_switch'] ?? '')) {
        return true;
      }

      if (!empty($element['elements']) && $this->has_enabled_tooltip($element['elements'])) {
        return true;
      }
    }

    return false;
  }

  public function add_container_options($container)
  {
    $container->start_controls_section('rtmkit_tool_tips_container', [
      'label' => \RTMKit\Modules\Extensions\ExtensionStorage::get_logo() . esc_html__('Tooltip', 'rometheme-for-elementor'),
      'tab' => \Elementor\Controls_Manager::TAB_ADVANCED
    ]);

    $container->add_control(
      'rtm_tooltip_text_switch',
      [
        'label' => esc_html__('Enable Tooltip ?', 'rometheme-for-elementor'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'label_on' => esc_html__('Yes', 'rometheme-for-elementor'),
        'label_off' => esc_html__('No', 'rometheme-for-elementor'),
        'return_value' => 'enabled',
        'default' => '',
        'prefix_class' => 'rtm-tooltip-'
      ]
    );


    $container->start_controls_tabs(
      'style_tabs',
      [
        'condition' => ['rtm_tooltip_text_switch' => 'enabled'],
      ]
    );

    $container->start_controls_tab(
      'style_content_tab',
      [
        'label' => esc_html__('Content', 'rometheme-for-elementor'),
      ]
    );

    $container->add_control('rtm_tooltip_text', [
      'label' => esc_html__('Tooltip Text', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::TEXT,
      // 'placeholder' => esc_html__('Input tooltips text', 'rometheme-for-elementor'),
      'condition' => ['rtm_tooltip_text_switch' => 'enabled'],
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'content: "{{VALUE}}"'
      ]
    ]);

    $container->add_responsive_control('rkit_x_offset', [
      'label' => __('X Offset', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::SLIDER,
      'size_units' => ['px', '%'],
      'range' => [
        '%' => ['min' => -1000, 'max' => 1000],
        'px' => ['min' => -1000, 'max' => 1000],
      ],
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled' => '--rtm-tt-x: {{SIZE}}{{UNIT}};',
      ],
      'condition' => ['rtm_tooltip_text_switch' => 'enabled'],
    ]);

    $container->add_responsive_control('rkit_y_offset', [
      'label' => __('Y Offset', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::SLIDER,
      'size_units' => ['px', '%'],
      'range' => [
        '%' => ['min' => -1000, 'max' => 1000],
        'px' => ['min' => -1000, 'max' => 1000],
      ],
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled' => '--rtm-tt-y: {{SIZE}}{{UNIT}};',
      ],
      'condition' => ['rtm_tooltip_text_switch' => 'enabled'],
    ]);

    $container->add_responsive_control('rkit_tooltip_wrapper', [
      'label' => __('Wrapper Width', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::SLIDER,
      'size_units' => ['px'],
      'range' => [
        'px' => ['max' => 360],
      ],
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'width: {{SIZE}}{{UNIT}};',
      ],
      'condition' => ['rtm_tooltip_text_switch' => 'enabled'],
    ]);

    $container->end_controls_tab();

    $container->start_controls_tab(
      'style_style_tab',
      [
        'label' => esc_html__('Style', 'rometheme-for-elementor'),
        'condition' => ['rtm_tooltip_text_switch' => 'enabled'],
      ]
    );

    $container->add_control('rtm_tooltip_position', $this->get_position_control_args());

    $container->add_control(
      'tooltip_text_alignment',
      [
        'label' => esc_html__('Alignment', 'rometheme-for-elementor'),
        'type' => \Elementor\Controls_Manager::CHOOSE,
        'options' => [
          'start' => [
            'title' => esc_html__('Left', 'rometheme-for-elementor'),
            'icon' => 'eicon-order-start',
          ],
          'center' => [
            'title' => esc_html__('Center', 'rometheme-for-elementor'),
            'icon' => 'eicon-h-align-center',
          ],
          'end' => [
            'title' => esc_html__('Right', 'rometheme-for-elementor'),
            'icon' => 'eicon-order-end',
          ],
        ],
        'default' => 'center',
        'toggle' => true,
        // In addition to text alignment, this class shifts the tooltip box (and its arrow)
        // to the left / center / right of the element (top / middle / bottom for Left & Right).
        'prefix_class' => 'rtm-tooltip-align-',
        'selectors' => [
          '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'text-align: {{VALUE}};',
        ],
      ]
    );

    $container->add_responsive_control(
      'tooltip_padding',
      [
        'label' => esc_html__('Padding', 'rometheme-for-elementor'),
        'type' => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em', 'rem'],
        'selectors' => [
          '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
      ]
    );

    $container->add_responsive_control(
      'tooltip_radius',
      [
        'label' => esc_html__('Border Radius', 'rometheme-for-elementor'),
        'type' => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em', 'rem'],
        'selectors' => [
          '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
      ]
    );

    $container->add_group_control(
      \Elementor\Group_Control_Border::get_type(),
      [
        'name' => 'border_tooltips',
        'selector' => '{{WRAPPER}}.rtm-tooltip-enabled::after',
      ]
    );

    $container->add_group_control(
      \Elementor\Group_Control_Box_Shadow::get_type(),
      [
        'name' => 'tooltip_box_shadow',
        'label' => __('Box Shadow', 'rometheme-for-elementor'),
        'selector' => '{{WRAPPER}}.rtm-tooltip-enabled::after',
      ]
    );

    $container->add_responsive_control('tooltip_color', [
      'label' => esc_html__('Text Color', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::COLOR,
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'color : {{VALUE}}'
      ],
    ]);

    $container->add_group_control(
      \Elementor\Group_Control_Typography::get_type(),
      [
        'name' => 'tooltip_typography',
        'selector' => '{{WRAPPER}}.rtm-tooltip-enabled::after ',
      ]
    );

    $container->add_control(
      'background_tooltip',
      [
        'label' => esc_html__('Background', 'rometheme-for-elementor'),
        'type' => \Elementor\Controls_Manager::HEADING,
        'separator' => 'before',
      ]
    );

    $container->add_group_control(
      \Elementor\Group_Control_Background::get_type(),
      [
        'name' => 'background_container_all',
        'types' => ['classic', 'gradient'],
        'selector' => '{{WRAPPER}}.rtm-tooltip-enabled::after',
      ]
    );

    // Arrow (triangle) below the tooltip, drawn with ::before.
    // Container: off by default because Elementor also uses ::before for container background overlays.
    $container->add_control('rtm_tooltip_arrow', [
      'label' => esc_html__('Show Arrow', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::SWITCHER,
      'label_on' => esc_html__('Yes', 'rometheme-for-elementor'),
      'label_off' => esc_html__('No', 'rometheme-for-elementor'),
      'return_value' => 'yes',
      'default' => '',
      'prefix_class' => 'rtm-tooltip-arrow-',
      'description' => esc_html__('Do not combine with a container Background Overlay: both use the same layer.', 'rometheme-for-elementor'),
    ]);

    $container->add_control('rtm_tooltip_arrow_color', [
      'label' => esc_html__('Arrow Color', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::COLOR,
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled' => '--rtm-tooltip-arrow-color: {{VALUE}};',
      ],
      'condition' => ['rtm_tooltip_arrow' => 'yes'],
    ]);

    $container->add_responsive_control('rtm_tooltip_arrow_size', [
      'label' => esc_html__('Arrow Size', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::SLIDER,
      'size_units' => ['px'],
      'range' => [
        'px' => ['min' => 4, 'max' => 30],
      ],
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled' => '--rtm-tooltip-arrow-size: {{SIZE}}{{UNIT}};',
      ],
      'condition' => ['rtm_tooltip_arrow' => 'yes'],
    ]);

    $container->end_controls_tab();
    $container->end_controls_tabs();
    $container->end_controls_section();
  }

  /**
   * Build Position control arguments for the side of the element where the tooltip appears.
   *
   * @return array Control configuration arguments.
   */
  private function get_position_control_args()
  {
    return [
      'label' => esc_html__('Position', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::SELECT,
      'options' => [
        'top' => esc_html__('Top', 'rometheme-for-elementor'),
        'bottom' => esc_html__('Bottom', 'rometheme-for-elementor'),
        'left' => esc_html__('Left', 'rometheme-for-elementor'),
        'right' => esc_html__('Right', 'rometheme-for-elementor'),
      ],
      'default' => 'top',
      'prefix_class' => 'rtm-tooltip-pos-',
    ];
  }

  public function add_widget_options($widget)
  {
    $widget->start_controls_section('rtmkit_tool_tips_widget', [
      'label' => \RTMKit\Modules\Extensions\ExtensionStorage::get_logo() . esc_html__('Tooltip', 'rometheme-for-elementor'),
      'tab' => \Elementor\Controls_Manager::TAB_ADVANCED
    ]);

    $widget->add_control(
      'rtm_tooltip_text_switch',
      [
        'label' => esc_html__('Enable Tooltip ?', 'rometheme-for-elementor'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'label_on' => esc_html__('Yes', 'rometheme-for-elementor'),
        'label_off' => esc_html__('No', 'rometheme-for-elementor'),
        'return_value' => 'enabled',
        'default' => '',
        'prefix_class' => 'rtm-tooltip-'
      ]
    );

    $widget->start_controls_tabs(
      'style_tabs',
      ['condition' => ['rtm_tooltip_text_switch' => 'enabled'],]
    );

    $widget->start_controls_tab(
      'style_content_tab',
      [
        'label' => esc_html__('Content', 'rometheme-for-elementor'),

      ]
    );

    $widget->add_control('rtm_tooltip_text', [
      'label' => esc_html__('Tooltip Text', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::TEXT,
      // 'placeholder' => esc_html__('Input Tooltips Text', 'rometheme-for-elementor'),
      'condition' => ['rtm_tooltip_text_switch' => 'enabled'],
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'content: "{{VALUE}}"'
      ]
    ]);

    $widget->add_responsive_control('rkit_x_offset', [
      'label' => __('X Offset', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::SLIDER,
      'size_units' => ['px', '%'],
      'range' => [
        '%' => ['min' => -1000, 'max' => 1000],
        'px' => ['min' => -1000, 'max' => 1000],
      ],
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled' => '--rtm-tt-x: {{SIZE}}{{UNIT}};',
      ],
      'condition' => ['rtm_tooltip_text_switch' => 'enabled'],
    ]);

    $widget->add_responsive_control('rkit_y_offset', [
      'label' => __('Y Offset', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::SLIDER,
      'size_units' => ['px', '%'],
      'range' => [
        '%' => ['min' => -1000, 'max' => 1000],
        'px' => ['min' => -1000, 'max' => 1000],
      ],
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled' => '--rtm-tt-y: {{SIZE}}{{UNIT}};',
      ],
      'condition' => ['rtm_tooltip_text_switch' => 'enabled'],
    ]);

    $widget->add_responsive_control('rkit_tooltip_wrapper', [
      'label' => __('Wrapper Width', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::SLIDER,
      'size_units' => ['px'],
      'range' => [
        'px' => ['max' => 360],
      ],
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'width: {{SIZE}}{{UNIT}};',
      ],
      'condition' => ['rtm_tooltip_text_switch' => 'enabled'],
    ]);

    $widget->end_controls_tab();

    $widget->start_controls_tab(
      'style_style_tab',
      [
        'label' => esc_html__('Style', 'rometheme-for-elementor'),
      ]
    );

    $widget->add_control('rtm_tooltip_position', $this->get_position_control_args());

    $widget->add_control(
      'tooltip_text_alignment',
      [
        'label' => esc_html__('Alignment', 'rometheme-for-elementor'),
        'type' => \Elementor\Controls_Manager::CHOOSE,
        'options' => [
          'start' => [
            'title' => esc_html__('Left', 'rometheme-for-elementor'),
            'icon' => 'eicon-order-start',
          ],
          'center' => [
            'title' => esc_html__('Center', 'rometheme-for-elementor'),
            'icon' => 'eicon-h-align-center',
          ],
          'end' => [
            'title' => esc_html__('Right', 'rometheme-for-elementor'),
            'icon' => 'eicon-order-end',
          ],
        ],
        'default' => 'center',
        'toggle' => true,
        // In addition to text alignment, this class shifts the tooltip box (and its arrow)
        // to the left / center / right of the element (top / middle / bottom for Left & Right).
        'prefix_class' => 'rtm-tooltip-align-',
        'selectors' => [
          '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'text-align: {{VALUE}};',
        ],
      ]
    );

    $widget->add_responsive_control(
      'tooltip_padding',
      [
        'label' => esc_html__('Padding', 'rometheme-for-elementor'),
        'type' => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em', 'rem'],
        'selectors' => [
          '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
      ]
    );

    $widget->add_responsive_control(
      'tooltip_radius',
      [
        'label' => esc_html__('Border Radius', 'rometheme-for-elementor'),
        'type' => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => ['px', '%', 'em', 'rem'],
        'selectors' => [
          '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
        ],
      ]
    );

    $widget->add_group_control(
      \Elementor\Group_Control_Border::get_type(),
      [
        'name' => 'border_tooltips',
        'selector' => '{{WRAPPER}}.rtm-tooltip-enabled::after',
      ]
    );

    $widget->add_group_control(
      \Elementor\Group_Control_Box_Shadow::get_type(),
      [
        'name' => 'tooltip_box_shadow',
        'label' => __('Box Shadow', 'rometheme-for-elementor'),
        'selector' => '{{WRAPPER}}.rtm-tooltip-enabled::after',
      ]
    );

    $widget->add_responsive_control('tooltip_color', [
      'label' => esc_html__('Text Color', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::COLOR,
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled::after' => 'color : {{VALUE}}'
      ],
    ]);

    $widget->add_group_control(
      \Elementor\Group_Control_Typography::get_type(),
      [
        'name' => 'tooltip_typography',
        'selector' => '{{WRAPPER}}.rtm-tooltip-enabled::after ',
      ]
    );

    $widget->add_control(
      'background_tooltip',
      [
        'label' => esc_html__('Background', 'rometheme-for-elementor'),
        'type' => \Elementor\Controls_Manager::HEADING,
        'separator' => 'before',
      ]
    );

    $widget->add_group_control(
      \Elementor\Group_Control_Background::get_type(),
      [
        'name' => 'background_widget_all',
        'types' => ['classic', 'gradient'],
        'selector' => '{{WRAPPER}}.rtm-tooltip-enabled::after',
      ]
    );

    // Arrow (triangle) below the tooltip, drawn with ::before.
    $widget->add_control('rtm_tooltip_arrow', [
      'label' => esc_html__('Show Arrow', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::SWITCHER,
      'label_on' => esc_html__('Yes', 'rometheme-for-elementor'),
      'label_off' => esc_html__('No', 'rometheme-for-elementor'),
      'return_value' => 'yes',
      'default' => 'yes',
      'prefix_class' => 'rtm-tooltip-arrow-',
    ]);

    $widget->add_control('rtm_tooltip_arrow_color', [
      'label' => esc_html__('Arrow Color', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::COLOR,
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled' => '--rtm-tooltip-arrow-color: {{VALUE}};',
      ],
      'condition' => ['rtm_tooltip_arrow' => 'yes'],
    ]);

    $widget->add_responsive_control('rtm_tooltip_arrow_size', [
      'label' => esc_html__('Arrow Size', 'rometheme-for-elementor'),
      'type' => \Elementor\Controls_Manager::SLIDER,
      'size_units' => ['px'],
      'range' => [
        'px' => ['min' => 4, 'max' => 30],
      ],
      'selectors' => [
        '{{WRAPPER}}.rtm-tooltip-enabled' => '--rtm-tooltip-arrow-size: {{SIZE}}{{UNIT}};',
      ],
      'condition' => ['rtm_tooltip_arrow' => 'yes'],
    ]);

    $widget->end_controls_tab();
    $widget->end_controls_tabs();
    $widget->end_controls_section();
  }
}
