<?php
/**
 * Elementor Product Meta Widget
 * 
 * Displays WooCommerce product meta, attributes, or custom fields
 */

if (!defined('ABSPATH')) {
    exit;
}

class Elementor_Product_Meta_Widget extends \Elementor\Widget_Base {

    /**
     * Get widget name
     */
    public function get_name() {
        return 'wc_product_meta';
    }

    /**
     * Get widget title
     */
    public function get_title() {
        return __('Product Meta/Attribute', 'wc-meta-shortcodes');
    }

    /**
     * Get widget icon
     */
    public function get_icon() {
        return 'eicon-product-info';
    }

    /**
     * Get widget categories
     */
    public function get_categories() {
        return ['woocommerce-elements'];
    }

    /**
     * Get widget keywords
     */
    public function get_keywords() {
        return ['woocommerce', 'product', 'meta', 'attribute', 'custom field'];
    }

    /**
     * Register widget controls
     */
    protected function register_controls() {
        
        // Content Section
        $this->start_controls_section(
            'content_section',
            [
                'label' => __('Content', 'wc-meta-shortcodes'),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'field_type',
            [
                'label' => __('Field Type', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'meta',
                'options' => [
                    'meta' => __('Product Meta', 'wc-meta-shortcodes'),
                    'attribute' => __('Product Attribute', 'wc-meta-shortcodes'),
                    'custom_field' => __('Custom Field', 'wc-meta-shortcodes'),
                    'lineage' => __('Lineage (Multiple Fields)', 'wc-meta-shortcodes'), // Added lineage option
                ],
            ]
        );

        $this->add_control(
            'field_name',
            [
                'label' => __('Meta Field', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'options' => $this->get_available_meta_keys(),
                'label_block' => true,
                'condition' => [
                    'field_type' => 'meta',
                ],
            ]
        );

        $this->add_control(
            'field_name_attribute',
            [
                'label' => __('Attribute', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'options' => $this->get_available_attributes(),
                'label_block' => true,
                'condition' => [
                    'field_type' => 'attribute',
                ],
            ]
        );

        $this->add_control(
            'field_name_custom',
            [
                'label' => __('Custom Field', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'options' => $this->get_available_custom_fields(),
                'label_block' => true,
                'condition' => [
                    'field_type' => 'custom_field',
                ],
            ]
        );

        $repeater = new \Elementor\Repeater();

        $repeater->add_control(
            'lineage_field_type',
            [
                'label' => __('Field Type', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'attribute',
                'options' => [
                    'attribute' => __('Product Attribute', 'wc-meta-shortcodes'),
                    'meta' => __('Product Meta', 'wc-meta-shortcodes'),
                ],
            ]
        );

        $repeater->add_control(
            'lineage_field_name_attribute',
            [
                'label' => __('Attribute', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'options' => $this->get_available_attributes(),
                'label_block' => true,
                'condition' => [
                    'lineage_field_type' => 'attribute',
                ],
            ]
        );

        $repeater->add_control(
            'lineage_field_name_meta',
            [
                'label' => __('Meta Field', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'options' => $this->get_available_meta_keys(),
                'label_block' => true,
                'condition' => [
                    'lineage_field_type' => 'meta',
                ],
            ]
        );

        $this->add_control(
            'lineage_fields',
            [
                'label' => __('Lineage Fields', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::REPEATER,
                'fields' => $repeater->get_controls(),
                'default' => [
                    [
                        'lineage_field_type' => 'attribute',
                        'lineage_field_name_attribute' => '',
                    ],
                ],
                'title_field' => '{{{ lineage_field_type }}}: {{{ lineage_field_name_attribute || lineage_field_name_meta }}}',
                'condition' => [
                    'field_type' => 'lineage',
                ],
            ]
        );

        $this->add_control(
            'lineage_separator',
            [
                'label' => __('Separator', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => ' x ',
                'placeholder' => ' x ',
                'condition' => [
                    'field_type' => 'lineage',
                ],
            ]
        );

        $this->add_control(
            'default_value',
            [
                'label' => __('Default Value', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '',
                'placeholder' => __('Value to show if field is empty', 'wc-meta-shortcodes'),
            ]
        );

        $this->add_control(
            'before_text',
            [
                'label' => __('Before Text', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '',
                'placeholder' => __('Text before value', 'wc-meta-shortcodes'),
            ]
        );

        $this->add_control(
            'after_text',
            [
                'label' => __('After Text', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '',
                'placeholder' => __('Text after value', 'wc-meta-shortcodes'),
            ]
        );

        $this->end_controls_section();

        // Style Section
        $this->start_controls_section(
            'style_section',
            [
                'label' => __('Style', 'wc-meta-shortcodes'),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'text_color',
            [
                'label' => __('Text Color', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .wc-product-meta-value' => 'color: {{VALUE}}',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'typography',
                'selector' => '{{WRAPPER}} .wc-product-meta-value',
            ]
        );

        $this->add_responsive_control(
            'text_align',
            [
                'label' => __('Alignment', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [
                        'title' => __('Left', 'wc-meta-shortcodes'),
                        'icon' => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => __('Center', 'wc-meta-shortcodes'),
                        'icon' => 'eicon-text-align-center',
                    ],
                    'right' => [
                        'title' => __('Right', 'wc-meta-shortcodes'),
                        'icon' => 'eicon-text-align-right',
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .wc-product-meta-value' => 'text-align: {{VALUE}}',
                ],
            ]
        );

        $this->add_responsive_control(
            'margin',
            [
                'label' => __('Margin', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors' => [
                    '{{WRAPPER}} .wc-product-meta-value' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'padding',
            [
                'label' => __('Padding', 'wc-meta-shortcodes'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors' => [
                    '{{WRAPPER}} .wc-product-meta-value' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    /**
     * Get current product ID
     */
    private function get_product_id() {
        // Try to get from global product
        global $product;
        if ($product && is_a($product, 'WC_Product')) {
            return $product->get_id();
        }
        
        // Try to get from post
        global $post;
        if ($post && $post->post_type === 'product') {
            return $post->ID;
        }
        
        // Try to get from query
        $product_id = get_the_ID();
        if ($product_id && get_post_type($product_id) === 'product') {
            return $product_id;
        }
        
        return 0;
    }

    /**
     * Get available product meta keys
     */
    private function get_available_meta_keys() {
        global $wpdb;
        
        $meta_keys = $wpdb->get_col("
            SELECT DISTINCT meta_key 
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE p.post_type = 'product'
            AND meta_key NOT LIKE '\_%'
            ORDER BY meta_key
        ");
        
        $options = ['' => __('Select a meta field...', 'wc-meta-shortcodes')];
        foreach ($meta_keys as $key) {
            $options[$key] = $key;
        }
        
        return $options;
    }

    /**
     * Get available product attributes
     */
    private function get_available_attributes() {
        $attributes = wc_get_attribute_taxonomies();
        
        $options = ['' => __('Select an attribute...', 'wc-meta-shortcodes')];
        foreach ($attributes as $attribute) {
            $options[$attribute->attribute_name] = $attribute->attribute_label;
        }
        
        return $options;
    }

    /**
     * Get available custom fields
     */
    private function get_available_custom_fields() {
        return [
            '' => __('Select a custom field...', 'wc-meta-shortcodes'),
            'sku' => __('SKU', 'wc-meta-shortcodes'),
            'price' => __('Price', 'wc-meta-shortcodes'),
            'regular_price' => __('Regular Price', 'wc-meta-shortcodes'),
            'sale_price' => __('Sale Price', 'wc-meta-shortcodes'),
            'stock_quantity' => __('Stock Quantity', 'wc-meta-shortcodes'),
            'weight' => __('Weight', 'wc-meta-shortcodes'),
            'length' => __('Length', 'wc-meta-shortcodes'),
            'width' => __('Width', 'wc-meta-shortcodes'),
            'height' => __('Height', 'wc-meta-shortcodes'),
        ];
    }

    /**
     * Render widget output
     */
    protected function render() {
        $settings = $this->get_settings_for_display();
        
        $field_type = $settings['field_type'];
        $default_value = $settings['default_value'];
        $before_text = $settings['before_text'];
        $after_text = $settings['after_text'];

        $product_id = $this->get_product_id();
        
        if ($field_type === 'lineage') {
            if (empty($settings['lineage_fields'])) {
                if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                    echo '<div class="wc-product-meta-value">' . __('Please add lineage fields', 'wc-meta-shortcodes') . '</div>';
                }
                return;
            }

            if (!$product_id) {
                if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                    echo '<div class="wc-product-meta-value">' . esc_html($before_text) . __('Field1 x Field2', 'wc-meta-shortcodes') . esc_html($after_text) . '</div>';
                } else {
                    echo '<div class="wc-product-meta-value">' . esc_html($default_value) . '</div>';
                }
                return;
            }

            $product = wc_get_product($product_id);
            if (!$product) {
                echo '<div class="wc-product-meta-value">' . esc_html($default_value) . '</div>';
                return;
            }

            $separator = isset($settings['lineage_separator']) ? $settings['lineage_separator'] : ' x ';
            $attribute_values = array();

            foreach ($settings['lineage_fields'] as $field) {
                $lineage_field_type = $field['lineage_field_type'];
                $field_value = '';

                if ($lineage_field_type === 'attribute') {
                    $field_name = isset($field['lineage_field_name_attribute']) ? $field['lineage_field_name_attribute'] : '';
                    if (!empty($field_name)) {
                        $attribute_name = 'pa_' . sanitize_title($field_name);
                        $field_value = $product->get_attribute($attribute_name);
                        
                        if (empty($field_value)) {
                            $field_value = $product->get_attribute($field_name);
                        }
                    }
                } elseif ($lineage_field_type === 'meta') {
                    $field_name = isset($field['lineage_field_name_meta']) ? $field['lineage_field_name_meta'] : '';
                    if (!empty($field_name)) {
                        $field_value = get_post_meta($product_id, $field_name, true);
                    }
                }

                if (!empty($field_value)) {
                    // Check if field has multiple values
                    if (strpos($field_value, ',') !== false) {
                        $multi_values = array_map('trim', explode(',', $field_value));
                        $field_value = '(' . implode($separator, $multi_values) . ')';
                    }
                    $attribute_values[] = $field_value;
                }
            }

            if (empty($attribute_values)) {
                $value = $default_value;
            } else {
                $value = implode($separator, $attribute_values);
            }

            $output = esc_html($before_text) . esc_html($value) . esc_html($after_text);
            echo '<div class="wc-product-meta-value">' . $output . '</div>';
            return;
        }

        $field_name = '';
        switch ($field_type) {
            case 'meta':
                $field_name = isset($settings['field_name']) ? $settings['field_name'] : '';
                break;
            case 'attribute':
                $field_name = isset($settings['field_name_attribute']) ? $settings['field_name_attribute'] : '';
                break;
            case 'custom_field':
                $field_name = isset($settings['field_name_custom']) ? $settings['field_name_custom'] : '';
                break;
        }
        
        if (empty($field_name)) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="wc-product-meta-value">' . __('Please select a field', 'wc-meta-shortcodes') . '</div>';
            }
            return;
        }

        if (!$product_id) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="wc-product-meta-value">' . esc_html($before_text) . __('Sample Value', 'wc-meta-shortcodes') . esc_html($after_text) . '</div>';
            } else {
                echo '<div class="wc-product-meta-value">' . esc_html($default_value) . '</div>';
            }
            return;
        }

        $value = '';

        switch ($field_type) {
            case 'meta':
                $value = get_post_meta($product_id, $field_name, true);
                break;

            case 'attribute':
                $product = wc_get_product($product_id);
                if ($product) {
                    $attribute_name = 'pa_' . sanitize_title($field_name);
                    $value = $product->get_attribute($attribute_name);
                    
                    if (empty($value)) {
                        $value = $product->get_attribute($field_name);
                    }
                }
                break;

            case 'custom_field':
                $product = wc_get_product($product_id);
                if ($product) {
                    switch ($field_name) {
                        case 'sku':
                        case '_sku':
                            $value = $product->get_sku();
                            break;
                        case 'price':
                        case '_price':
                            $value = $product->get_price();
                            break;
                        case 'regular_price':
                        case '_regular_price':
                            $value = $product->get_regular_price();
                            break;
                        case 'sale_price':
                        case '_sale_price':
                            $value = $product->get_sale_price();
                            break;
                        case 'stock_quantity':
                        case '_stock':
                            $value = $product->get_stock_quantity();
                            break;
                        case 'weight':
                        case '_weight':
                            $value = $product->get_weight();
                            break;
                        case 'length':
                        case '_length':
                            $value = $product->get_length();
                            break;
                        case 'width':
                        case '_width':
                            $value = $product->get_width();
                            break;
                        case 'height':
                        case '_height':
                            $value = $product->get_height();
                            break;
                        default:
                            $value = get_post_meta($product_id, $field_name, true);
                            break;
                    }
                }
                break;
        }

        if (empty($value) && $value !== '0') {
            $value = $default_value;
        }

        $output = esc_html($before_text) . esc_html($value) . esc_html($after_text);
        
        echo '<div class="wc-product-meta-value">' . $output . '</div>';
    }

    /**
     * Render widget output in the editor
     */
    protected function content_template() {
        ?>
        <#
        var fieldType = settings.field_type;
        var beforeText = settings.before_text;
        var afterText = settings.after_text;
        var defaultValue = settings.default_value;
        
        if (fieldType === 'lineage') {
            if (!settings.lineage_fields || settings.lineage_fields.length === 0) {
                #>
                <div class="wc-product-meta-value"><?php _e('Please add lineage fields', 'wc-meta-shortcodes'); ?></div>
                <#
            } else {
                var separator = settings.lineage_separator || ' x ';
                var displayValue = beforeText + '<?php _e('Field1', 'wc-meta-shortcodes'); ?>' + separator + '<?php _e('Field2', 'wc-meta-shortcodes'); ?>' + afterText;
                #>
                <div class="wc-product-meta-value">{{{ displayValue }}}</div>
                <#
            }
        } else {
            var fieldName = '';
            
            if (fieldType === 'meta') {
                fieldName = settings.field_name;
            } else if (fieldType === 'attribute') {
                fieldName = settings.field_name_attribute;
            } else if (fieldType === 'custom_field') {
                fieldName = settings.field_name_custom;
            }
            
            if (!fieldName) {
                #>
                <div class="wc-product-meta-value"><?php _e('Please select a field', 'wc-meta-shortcodes'); ?></div>
                <#
            } else {
                var displayValue = beforeText + '<?php _e('Sample Value', 'wc-meta-shortcodes'); ?>' + afterText;
                #>
                <div class="wc-product-meta-value">{{{ displayValue }}}</div>
                <#
            }
        }
        #>
        <?php
    }
}
