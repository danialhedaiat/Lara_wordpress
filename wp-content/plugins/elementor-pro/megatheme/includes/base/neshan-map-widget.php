<?php
namespace Neshan_Map\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Neshan Map Widget
 *
 * Custom Elementor widget that displays a Neshan Map.
 */
class Neshan_Map_Widget extends Widget_Base
{

    /**
     * Get widget name.
     */
    public function get_name()
    {
        return 'neshan_map';
    }

    /**
     * Get widget title.
     */
    public function get_title()
    {
        return esc_html__('Neshan Map', 'elementor-pro');
    }

    /**
     * Get widget icon.
     */
    public function get_icon()
    {
        return 'neshan-map-icon';
    }

    /**
     * Get widget categories.
     */
    public function get_categories()
    {
        return ['general'];
    }

    /**
     * Get style dependencies.
     */
    public function get_style_depends()
    {
        // Neshan leaflet styles, and our custom map styles
        return ['neshan-leaflet-css', 'neshan-map-css'];
    }

    /**
     * Get script dependencies.
     */
    public function get_script_depends()
    {
        // Neshan leaflet scripts, and our custom map scripts
        return ['neshan-leaflet-js', 'neshan-map-js'];
    }

    /**
     * Register widget controls.
     */
    protected function register_controls()
    {
        $this->start_controls_section(
            'content_section',
            [
                'label' => esc_html__('Map Settings', 'elementor-pro'),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        // Latitude Control
        $this->add_control(
            'latitude',
            [
                'label' => esc_html__('Latitude', 'elementor-pro'),
                'type' => Controls_Manager::TEXT,
                'default' => '35.699739', // Tehran center as default
                'placeholder' => esc_html__('Enter Latitude', 'elementor-pro'),
            ]
        );

        // Longitude Control
        $this->add_control(
            'longitude',
            [
                'label' => esc_html__('Longitude', 'elementor-pro'),
                'type' => Controls_Manager::TEXT,
                'default' => '51.338097', // Tehran center as default
                'placeholder' => esc_html__('Enter Longitude', 'elementor-pro'),
            ]
        );

        // Zoom Control
        $this->add_control(
            'zoom_control',
            [
                'label' => esc_html__('Enable Zoom Control', 'elementor-pro'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elementor-pro'),
                'label_off' => esc_html__('No', 'elementor-pro'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        // POI Control
        $this->add_control(
            'poi',
            [
                'label' => esc_html__('Show Points of Interest (POI)', 'elementor-pro'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elementor-pro'),
                'label_off' => esc_html__('No', 'elementor-pro'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        // Traffic Control
        $this->add_control(
            'traffic',
            [
                'label' => esc_html__('Show Traffic Layer', 'elementor-pro'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elementor-pro'),
                'label_off' => esc_html__('No', 'elementor-pro'),
                'return_value' => 'yes',
                'default' => 'no', // Disabled by default
            ]
        );

        // Map Configuration 
        $this->add_control(
            'map_zoom',
            [
                'label' => esc_html__('Initial Zoom Level', 'elementor-pro'),
                'type' => Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 1,
                        'max' => 20,
                    ],
                ],
                'default' => [
                    'size' => 14,
                ],
            ]
        );

        $this->add_control(
            'map_min_zoom',
            [
                'label' => esc_html__('Min Zoom Level', 'elementor-pro'),
                'type' => Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 1,
                        'max' => 20,
                    ],
                ],
                'default' => [
                    'size' => 1,
                ],
            ]
        );

        $this->add_control(
            'map_max_zoom',
            [
                'label' => esc_html__('Max Zoom Level', 'elementor-pro'),
                'type' => Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 1,
                        'max' => 20,
                    ],
                ],
                'default' => [
                    'size' => 20,
                ],
            ]
        );

        $this->add_control(
            'scroll_wheel_zoom',
            [
                'label' => esc_html__('Scroll Wheel Zoom', 'elementor-pro'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elementor-pro'),
                'label_off' => esc_html__('No', 'elementor-pro'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'double_click_zoom',
            [
                'label' => esc_html__('Double Click Zoom', 'elementor-pro'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elementor-pro'),
                'label_off' => esc_html__('No', 'elementor-pro'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'touch_zoom',
            [
                'label' => esc_html__('Touch / Pinch Zoom', 'elementor-pro'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elementor-pro'),
                'label_off' => esc_html__('No', 'elementor-pro'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'keyboard_nav',
            [
                'label' => esc_html__('Keyboard Navigation', 'elementor-pro'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elementor-pro'),
                'label_off' => esc_html__('No', 'elementor-pro'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'dragging',
            [
                'label' => esc_html__('Map Dragging / Panning', 'elementor-pro'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elementor-pro'),
                'label_off' => esc_html__('No', 'elementor-pro'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        // Marker Settings
        $this->add_control(
            'show_marker',
            [
                'label' => esc_html__('Show Map Marker', 'elementor-pro'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elementor-pro'),
                'label_off' => esc_html__('No', 'elementor-pro'),
                'return_value' => 'yes',
                'default' => 'yes',
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'draggable_marker',
            [
                'label' => esc_html__('Draggable Marker', 'elementor-pro'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elementor-pro'),
                'label_off' => esc_html__('No', 'elementor-pro'),
                'return_value' => 'yes',
                'default' => 'no',
                'condition' => [
                    'show_marker' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'marker_popup',
            [
                'label' => esc_html__('Marker Popup Info', 'elementor-pro'),
                'type' => Controls_Manager::TEXTAREA,
                'placeholder' => esc_html__('Enter text to display when marker is clicked', 'elementor-pro'),
                'condition' => [
                    'show_marker' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'map_theme',
            [
                'label' => esc_html__('Map Theme', 'elementor-pro'),
                'type' => Controls_Manager::SELECT,
                'default' => 'standard-night',
                'options' => [
                    'standard-night' => esc_html__('Standard Night', 'elementor-pro'),
                    'dreamy' => esc_html__('Dreamy', 'elementor-pro'),
                    'dreamy-gold' => esc_html__('Dreamy Gold', 'elementor-pro'),
                ],
            ]
        );

        $this->end_controls_section();



        // ------------------ MARKER STYLING ------------------ //
        $this->start_controls_section(
            'marker_style_section',
            [
                'label' => esc_html__('Marker Customization', 'elementor-pro'),
                'tab' => Controls_Manager::TAB_STYLE,
                'condition' => [
                    'show_marker' => 'yes',
                ],
            ]
        );

        // Marker Popup Mode (Hover, Click, Fixed) using CHOOSE control
        $this->add_control(
            'marker_popup_mode',
            [
                'label' => esc_html__('Popup Display Mode', 'elementor-pro'),
                'type' => Controls_Manager::CHOOSE,
                'options' => [
                    'hover' => [
                        'title' => esc_html__('Hover', 'elementor-pro'),
                        'icon' => 'eicon-h-align-center',
                    ],
                    'click' => [
                        'title' => esc_html__('Click', 'elementor-pro'),
                        'icon' => 'eicon-button',
                    ],
                    'fixed' => [
                        'title' => esc_html__('Fixed', 'elementor-pro'),
                        'icon' => 'eicon-lock-user',
                    ],
                ],
                'default' => 'click',
                'toggle' => false,
                'condition' => [
                    'marker_popup!' => '',
                ],
            ]
        );

        // Marker Base Color
        $this->add_control(
            'marker_color',
            [
                'label' => esc_html__('Marker Icon Color', 'elementor-pro'),
                'type' => Controls_Manager::COLOR,
                'default' => '#00e5ff',
                'selectors' => [
                    '{{WRAPPER}} .map-marker .marker-pin' => 'color: {{VALUE}}; filter: drop-shadow(0 0 8px {{VALUE}}80);',
                ],
            ]
        );

        // Marker Scale/Size
        $this->add_control(
            'marker_size',
            [
                'label' => esc_html__('Marker Scale', 'elementor-pro'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range' => [
                    'px' => [
                        'min' => 0.5,
                        'max' => 3,
                        'step' => 0.1,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 1,
                ],
                'selectors' => [
                    '{{WRAPPER}} .map-marker' => 'transform: scale({{SIZE}});',
                ],
            ]
        );

        $this->add_control(
            'popup_style_heading',
            [
                'label' => esc_html__('Popup Styling', 'elementor-pro'),
                'type' => Controls_Manager::HEADING,
                'separator' => 'before',
                'condition' => [
                    'marker_popup!' => '',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name' => 'popup_typography',
                'label' => esc_html__('Popup Typography', 'elementor-pro'),
                'selector' => '{{WRAPPER}} .leaflet-popup-content',
                'condition' => [
                    'marker_popup!' => '',
                ],
            ]
        );

        $this->add_control(
            'popup_text_align',
            [
                'label' => esc_html__('Text Alignment', 'elementor-pro'),
                'type' => Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [
                        'title' => esc_html__('Left', 'elementor-pro'),
                        'icon' => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => esc_html__('Center', 'elementor-pro'),
                        'icon' => 'eicon-text-align-center',
                    ],
                    'right' => [
                        'title' => esc_html__('Right', 'elementor-pro'),
                        'icon' => 'eicon-text-align-right',
                    ],
                    'justify' => [
                        'title' => esc_html__('Justified', 'elementor-pro'),
                        'icon' => 'eicon-text-align-justify',
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .leaflet-popup-content' => 'text-align: {{VALUE}};',
                ],
                'condition' => [
                    'marker_popup!' => '',
                ],
            ]
        );

        $this->add_control(
            'popup_text_color',
            [
                'label' => esc_html__('Popup Text Color', 'elementor-pro'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .leaflet-popup-content' => 'color: {{VALUE}};',
                ],
                'condition' => [
                    'marker_popup!' => '',
                ],
            ]
        );

        $this->add_control(
            'popup_bg_color',
            [
                'label' => esc_html__('Popup Background Color', 'elementor-pro'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .leaflet-popup-content-wrapper' => 'background-color: {{VALUE}};',
                    '{{WRAPPER}} .leaflet-popup-tip' => 'background-color: {{VALUE}};',
                ],
                'condition' => [
                    'marker_popup!' => '',
                ],
            ]
        );

        $this->add_control(
            'popup_padding',
            [
                'label' => esc_html__('Popup Padding', 'elementor-pro'),
                'type' => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors' => [
                    '{{WRAPPER}} .leaflet-popup-content' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
                'condition' => [
                    'marker_popup!' => '',
                ],
            ]
        );

        $this->add_control(
            'popup_border_radius',
            [
                'label' => esc_html__('Popup Border Radius', 'elementor-pro'),
                'type' => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors' => [
                    '{{WRAPPER}} .leaflet-popup-content-wrapper' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
                'condition' => [
                    'marker_popup!' => '',
                ],
            ]
        );

        $this->end_controls_section();

        // ------------------ SERVICE RADIUS ------------------ //
        $this->start_controls_section(
            'radius_style_section',
            [
                'label' => esc_html__('Service Radius Overlay', 'elementor-pro'),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'show_radius',
            [
                'label' => esc_html__('Enable Radius Overlay', 'elementor-pro'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elementor-pro'),
                'label_off' => esc_html__('No', 'elementor-pro'),
                'return_value' => 'yes',
                'default' => 'no',
            ]
        );

        $this->add_control(
            'radius_size',
            [
                'label' => esc_html__('Radius Size (in meters)', 'elementor-pro'),
                'type' => Controls_Manager::NUMBER,
                'default' => 1000,
                'min' => 10,
                'max' => 100000,
                'step' => 10,
                'condition' => [
                    'show_radius' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'radius_color',
            [
                'label' => esc_html__('Border & Fill Color', 'elementor-pro'),
                'type' => Controls_Manager::COLOR,
                'default' => '#00e5ff',
                'condition' => [
                    'show_radius' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'radius_opacity',
            [
                'label' => esc_html__('Fill Opacity', 'elementor-pro'),
                'type' => Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 0.1,
                        'max' => 1,
                        'step' => 0.1,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 0.2,
                ],
                'condition' => [
                    'show_radius' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();
    }

    /**
     * Render widget output on the frontend.
     */
    protected function render()
    {
        $settings = $this->get_settings_for_display();

        // Ensure we have a unique ID for the map container
        $map_id = 'neshan-map-' . $this->get_id();

        // Retrieve Global API Key from Settings
        $global_api_key = get_option('elementor_neshan_map_api_key', '');

        // Encode settings to pass them to JavaScript
        $map_config = [
            'lat' => $settings['latitude'] ?? '35.699739',
            'lng' => $settings['longitude'] ?? '51.338097',
            'theme' => $settings['map_theme'] ?? 'standard-night',
            'key' => !empty($global_api_key) ? $global_api_key : 'web.xxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
            'zoomControl' => ($settings['zoom_control'] ?? 'yes') === 'yes',
            'poi' => ($settings['poi'] ?? 'yes') === 'yes',
            'traffic' => ($settings['traffic'] ?? 'yes') === 'yes',
            'zoom' => isset($settings['map_zoom']['size']) ? $settings['map_zoom']['size'] : 14,
            'minZoom' => isset($settings['map_min_zoom']['size']) ? $settings['map_min_zoom']['size'] : 1,
            'maxZoom' => isset($settings['map_max_zoom']['size']) ? $settings['map_max_zoom']['size'] : 20,
            'scrollWheelZoom' => ($settings['scroll_wheel_zoom'] ?? 'yes') === 'yes',
            'doubleClickZoom' => ($settings['double_click_zoom'] ?? 'yes') === 'yes',
            'touchZoom' => ($settings['touch_zoom'] ?? 'yes') === 'yes',
            'keyboardNav' => ($settings['keyboard_nav'] ?? 'yes') === 'yes',
            'dragging' => ($settings['dragging'] ?? 'yes') === 'yes',
            'showMarker' => ($settings['show_marker'] ?? 'yes') === 'yes',
            'draggableMarker' => ($settings['draggable_marker'] ?? 'no') === 'yes',
            'markerPopup' => nl2br($settings['marker_popup'] ?? ''),
            'markerPopupMode' => $settings['marker_popup_mode'] ?? 'click',
            'showRadius' => ($settings['show_radius'] ?? 'no') === 'yes',
            'radiusSize' => $settings['radius_size'] ?? 1000,
            'radiusColor' => $settings['radius_color'] ?? '#00e5ff',
            'radiusOpacity' => (isset($settings['radius_opacity']) && is_array($settings['radius_opacity']) && isset($settings['radius_opacity']['size'])) ? $settings['radius_opacity']['size'] : 0.2,
        ];

        if (empty($global_api_key)) {
            echo '<div class="elementor-alert elementor-alert-warning">' . esc_html__('Please enter your Neshan API Key in Elementor > Settings > Integrations.', 'elementor-pro') . '</div>';
        }

        // Important: Provide the DOM structure.
        ?>
        <div class="neshan-map-wrapper" data-map-config="<?php echo esc_attr(wp_json_encode($map_config)); ?>">
            <div id="<?php echo esc_attr($map_id); ?>" class="neshan-map-inner"></div>
        </div>
        <?php
    }
}
