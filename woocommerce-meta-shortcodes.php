<?php
/**
 * Plugin Name: WooCommerce Meta & Attributes Blocks
 * Plugin URI: https://brandongunderson.com
 * Description: Display WooCommerce product meta and attributes using shortcodes and Elementor widgets
 * Version: 1.2.0
 * Author: Brandon Gunderson
 * Author URI: https://brandongunderson.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wc-meta-shortcodes
 * Requires at least: 5.0
 * Requires PHP: 7.2
 * WC requires at least: 3.0
 * WC tested up to: 8.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WC_Meta_Shortcodes {
    
    /**
     * Initialize the plugin
     */
    public function __construct() {
        // Check if WooCommerce is active
        if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }

        add_action('before_woocommerce_init', array($this, 'declare_hpos_compatibility'));

        // Register shortcodes
        add_shortcode('product_meta', array($this, 'product_meta_shortcode'));
        add_shortcode('product_attribute', array($this, 'product_attribute_shortcode'));
        add_shortcode('product_custom_field', array($this, 'product_custom_field_shortcode'));
        add_shortcode('product_lineage', array($this, 'product_lineage_shortcode'));
        
        add_action('elementor/widgets/register', array($this, 'register_elementor_widgets'));
        
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        add_action('wp_ajax_wc_meta_save_display', array($this, 'ajax_save_display'));
        add_action('wp_ajax_wc_meta_delete_display', array($this, 'ajax_delete_display'));
        add_action('wp_ajax_wc_meta_get_fields', array($this, 'ajax_get_fields'));
        
        add_action('init', array($this, 'register_display_hooks'));
    }

    /**
     * Declare compatibility with WooCommerce High-Performance Order Storage (HPOS)
     */
    public function declare_hpos_compatibility() {
        if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'custom_order_tables',
                plugin_basename(__FILE__),
                true
            );
        }
    }

    /**
     * Display admin notice if WooCommerce is not active
     */
    public function woocommerce_missing_notice() {
        echo '<div class="error"><p><strong>WooCommerce Meta & Attributes Blocks</strong> requires WooCommerce to be installed and active.</p></div>';
    }

    /**
     * Get current product ID
     */
    private function get_product_id($atts) {
        // Check if product_id is provided in shortcode
        if (isset($atts['product_id']) && !empty($atts['product_id'])) {
            return intval($atts['product_id']);
        }
        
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
        
        return 0;
    }

    /**
     * Shortcode for product meta fields
     * Usage: [product_meta key="meta_key" default="Default Value"]
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function product_meta_shortcode($atts) {
        $atts = shortcode_atts(array(
            'key' => '',
            'default' => '',
            'product_id' => '',
            'before' => '',
            'after' => '',
            'class' => ''
        ), $atts, 'product_meta');

        if (empty($atts['key'])) {
            return '';
        }

        $product_id = $this->get_product_id($atts);
        if (!$product_id) {
            return $atts['default'];
        }

        $meta_value = get_post_meta($product_id, $atts['key'], true);
        
        if (empty($meta_value)) {
            return $atts['default'];
        }

        $output = $atts['before'] . esc_html($meta_value) . $atts['after'];
        
        if (!empty($atts['class'])) {
            $output = '<span class="' . esc_attr($atts['class']) . '">' . $output . '</span>';
        }

        return $output;
    }

    /**
     * Shortcode for product attributes
     * Usage: [product_attribute name="color" default="Not specified"]
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function product_attribute_shortcode($atts) {
        $atts = shortcode_atts(array(
            'name' => '',
            'default' => '',
            'product_id' => '',
            'before' => '',
            'after' => '',
            'class' => '',
            'separator' => ', '
        ), $atts, 'product_attribute');

        if (empty($atts['name'])) {
            return '';
        }

        $product_id = $this->get_product_id($atts);
        if (!$product_id) {
            return $atts['default'];
        }

        $product = wc_get_product($product_id);
        if (!$product) {
            return $atts['default'];
        }

        // Try to get attribute with pa_ prefix (taxonomy)
        $attribute_name = 'pa_' . sanitize_title($atts['name']);
        $attribute_value = $product->get_attribute($attribute_name);

        // If not found, try without prefix (custom attribute)
        if (empty($attribute_value)) {
            $attribute_value = $product->get_attribute($atts['name']);
        }

        if (empty($attribute_value)) {
            return $atts['default'];
        }

        $output = $atts['before'] . esc_html($attribute_value) . $atts['after'];
        
        if (!empty($atts['class'])) {
            $output = '<span class="' . esc_attr($atts['class']) . '">' . $output . '</span>';
        }

        return $output;
    }

    /**
     * Shortcode for custom fields (alternative syntax)
     * Usage: [product_custom_field field="_sku" default="N/A"]
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function product_custom_field_shortcode($atts) {
        $atts = shortcode_atts(array(
            'field' => '',
            'default' => '',
            'product_id' => '',
            'before' => '',
            'after' => '',
            'class' => ''
        ), $atts, 'product_custom_field');

        if (empty($atts['field'])) {
            return '';
        }

        $product_id = $this->get_product_id($atts);
        if (!$product_id) {
            return $atts['default'];
        }

        $product = wc_get_product($product_id);
        if (!$product) {
            return $atts['default'];
        }

        // Handle common WooCommerce product methods
        $field = $atts['field'];
        $value = '';

        switch ($field) {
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
                // Try to get as meta field
                $value = get_post_meta($product_id, $field, true);
                break;
        }

        if (empty($value) && $value !== '0') {
            return $atts['default'];
        }

        $output = $atts['before'] . esc_html($value) . $atts['after'];
        
        if (!empty($atts['class'])) {
            $output = '<span class="' . esc_attr($atts['class']) . '">' . $output . '</span>';
        }

        return $output;
    }

    /**
     * Shortcode for lineage display (multiple attributes in format: attr1 x attr2)
     * Usage: [product_lineage attributes="color,size,material" default="Not specified"]
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function product_lineage_shortcode($atts) {
        $atts = shortcode_atts(array(
            'attributes' => '',
            'default' => '',
            'product_id' => '',
            'before' => '',
            'after' => '',
            'class' => '',
            'separator' => ' x '
        ), $atts, 'product_lineage');

        if (empty($atts['attributes'])) {
            return '';
        }

        $product_id = $this->get_product_id($atts);
        if (!$product_id) {
            return $atts['default'];
        }

        $product = wc_get_product($product_id);
        if (!$product) {
            return $atts['default'];
        }

        // Split attributes by comma
        $attribute_names = array_map('trim', explode(',', $atts['attributes']));
        $attribute_values = array();

        foreach ($attribute_names as $attr_name) {
            // Try with pa_ prefix first
            $attribute_name = 'pa_' . sanitize_title($attr_name);
            $value = $product->get_attribute($attribute_name);

            // If not found, try without prefix
            if (empty($value)) {
                $value = $product->get_attribute($attr_name);
            }

            if (!empty($value)) {
                // Check if attribute has multiple values (comma-separated)
                if (strpos($value, ',') !== false) {
                    // Multiple values - wrap in parentheses and join with separator
                    $multi_values = array_map('trim', explode(',', $value));
                    $value = '(' . implode($atts['separator'], $multi_values) . ')';
                }
                $attribute_values[] = $value;
            }
        }

        if (empty($attribute_values)) {
            return $atts['default'];
        }

        // Join all attribute values with separator
        $output = implode($atts['separator'], $attribute_values);
        $output = $atts['before'] . esc_html($output) . $atts['after'];
        
        if (!empty($atts['class'])) {
            $output = '<span class="' . esc_attr($atts['class']) . '">' . $output . '</span>';
        }

        return $output;
    }

    /**
     * Register Elementor widgets
     */
    public function register_elementor_widgets($widgets_manager) {
        $widget_file = plugin_dir_path(__FILE__) . 'elementor-widgets/product-meta-widget.php';
        if (file_exists($widget_file)) {
            require_once($widget_file);
            $widgets_manager->register(new \Elementor_Product_Meta_Widget());
        }
    }
    
    /**
     * Admin page content
     */
    public function admin_page_content() {
        ?>
        <div class="wrap wc-meta-shortcodes-admin">
            <h1>WooCommerce Product Meta & Attributes Display Blocks</h1>
            
            <div class="wc-meta-tabs">
                <nav class="nav-tab-wrapper">
                    <a href="#create-display" class="nav-tab nav-tab-active">Create Display</a>
                    <a href="#manage-displays" class="nav-tab">Manage Displays</a>
                    <a href="#documentation" class="nav-tab">Documentation</a>
                    <a href="#available-meta" class="nav-tab">Available Meta Fields</a>
                    <a href="#available-attributes" class="nav-tab">Available Attributes</a>
                    <a href="#elementor" class="nav-tab">Elementor Widget</a>
                </nav>
                
                <!-- Create Display Tab -->
                <div id="create-display" class="tab-content active">
                    <div class="card">
                        <h2>Create New Display</h2>
                        <p>Create a custom display for product meta or attributes that will automatically appear on your product pages.</p>
                        
                        <form id="create-display-form" class="display-form">
                            <table class="form-table">
                                <tr>
                                    <th><label for="display-name">Display Name</label></th>
                                    <td>
                                        <input type="text" id="display-name" name="display_name" class="regular-text" required>
                                        <p class="description">Give this display a descriptive name for reference.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label for="field-type">Field Type</label></th>
                                    <td>
                                        <select id="field-type" name="field_type" required>
                                            <option value="">Select field type...</option>
                                            <option value="meta">Product Meta</option>
                                            <option value="attribute">Product Attribute</option>
                                            <option value="custom_field">Custom Field (SKU, Price, etc.)</option>
                                            <option value="lineage">Lineage (Multiple Attributes)</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr id="field-name-row">
                                    <th><label for="field-name">Field Name</label></th>
                                    <td>
                                        <select id="field-name" name="field_name" class="regular-text" required disabled>
                                            <option value="">Select field type first...</option>
                                        </select>
                                        <p class="description">Select the meta field or attribute to display.</p>
                                    </td>
                                </tr>
                                <!-- Updated lineage attributes row to include field type selection per attribute -->
                                <tr id="lineage-attributes-row" style="display:none;">
                                    <th><label for="lineage-attributes">Attributes</label></th>
                                    <td>
                                        <div id="lineage-attributes-container">
                                            <div class="lineage-attribute-row" style="margin-bottom: 15px; padding: 15px; border: 1px solid #ddd; border-radius: 4px;">
                                                <div style="margin-bottom: 10px;">
                                                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Field Type:</label>
                                                    <select class="lineage-field-type" style="width: 100%;">
                                                        <option value="">Select field type...</option>
                                                        <option value="meta">Product Meta</option>
                                                        <option value="attribute">Product Attribute</option>
                                                    </select>
                                                </div>
                                                <div style="margin-bottom: 10px;">
                                                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Field Name:</label>
                                                    <select class="lineage-field-name" style="width: 100%;" disabled>
                                                        <option value="">Select field type first...</option>
                                                    </select>
                                                </div>
                                                <button type="button" class="button remove-lineage-attribute" style="display: none;">Remove</button>
                                            </div>
                                        </div>
                                        <button type="button" id="add-lineage-attribute" class="button">+ Add Another Field</button>
                                        <p class="description">Select multiple fields to display in lineage format (e.g., field1 x field2). If a field has multiple values, they will be wrapped in parentheses.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label for="display-location">Display Location</label></th>
                                    <td>
                                        <select id="display-location" name="display_location" required>
                                            <option value="">Select location...</option>
                                            <option value="woocommerce_before_single_product">Before Product</option>
                                            <option value="woocommerce_before_single_product_summary">Before Product Summary</option>
                                            <option value="woocommerce_single_product_summary_5">Above Product Title</option>
                                            <option value="woocommerce_single_product_summary_6">Below Product Title</option>
                                            <option value="woocommerce_single_product_summary_9">Above Product Price</option>
                                            <option value="woocommerce_single_product_summary_11">Below Product Price</option>
                                            <option value="woocommerce_single_product_summary">In Product Summary (Priority 15)</option>
                                            <option value="woocommerce_after_single_product_summary">After Product Summary</option>
                                            <option value="woocommerce_before_add_to_cart_form">Before Add to Cart</option>
                                            <option value="woocommerce_after_add_to_cart_form">After Add to Cart</option>
                                            <option value="woocommerce_product_meta_start">Product Meta Start</option>
                                            <option value="woocommerce_product_meta_end">Product Meta End</option>
                                            <option value="woocommerce_after_single_product">After Product</option>
                                        </select>
                                        <p class="description">Choose where this field should appear on the product page.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label for="before-text">Before Text</label></th>
                                    <td>
                                        <input type="text" id="before-text" name="before_text" class="regular-text">
                                        <p class="description">Text to display before the value (e.g., "Color: ").</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label for="after-text">After Text</label></th>
                                    <td>
                                        <input type="text" id="after-text" name="after_text" class="regular-text">
                                        <p class="description">Text to display after the value (e.g., " months").</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label for="default-value">Default Value</label></th>
                                    <td>
                                        <input type="text" id="default-value" name="default_value" class="regular-text">
                                        <p class="description">Value to show if the field is empty.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label for="css-class">CSS Class</label></th>
                                    <td>
                                        <input type="text" id="css-class" name="css_class" class="regular-text">
                                        <p class="description">Custom CSS class for styling.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label for="priority">Priority</label></th>
                                    <td>
                                        <input type="number" id="priority" name="priority" value="10" min="1" max="100">
                                        <p class="description">Lower numbers display first (default: 10).</p>
                                    </td>
                                </tr>
                            </table>
                            
                            <p class="submit">
                                <button type="submit" class="button button-primary">Create Display</button>
                            </p>
                        </form>
                        
                        <div id="form-message" class="notice" style="display:none;"></div>
                    </div>
                </div>
                
                <!-- Manage Displays Tab -->
                <div id="manage-displays" class="tab-content">
                    <div class="card">
                        <h2>Manage Displays</h2>
                        <p>View and manage all your custom product displays.</p>
                        
                        <div id="displays-list">
                            <?php $this->display_saved_displays(); ?>
                        </div>
                    </div>
                </div>
                
                <!-- Documentation Tab -->
                <div id="documentation" class="tab-content">
                    <div class="card">
                        <h2>Shortcode Usage</h2>
                        
                        <div class="shortcode-section">
                            <h3>1. Product Meta Shortcode</h3>
                            <p>Display custom meta fields from your products.</p>
                            <div class="code-example">
                                <code>[product_meta key="your_meta_key" default="Not available"]</code>
                                <button class="copy-btn" data-clipboard="[product_meta key=&quot;your_meta_key&quot; default=&quot;Not available&quot;]">Copy</button>
                            </div>
                            <p><strong>Parameters:</strong></p>
                            <ul>
                                <li><code>key</code> - The meta field key (required)</li>
                                <li><code>default</code> - Default value if meta doesn't exist</li>
                                <li><code>before</code> - Text to display before the value</li>
                                <li><code>after</code> - Text to display after the value</li>
                                <li><code>class</code> - CSS class for styling</li>
                                <li><code>product_id</code> - Specific product ID (auto-detected if not provided)</li>
                            </ul>
                        </div>
                        
                        <div class="shortcode-section">
                            <h3>2. Product Attribute Shortcode</h3>
                            <p>Display product attributes like color, size, material, etc.</p>
                            <div class="code-example">
                                <code>[product_attribute name="color" default="Not specified"]</code>
                                <button class="copy-btn" data-clipboard="[product_attribute name=&quot;color&quot; default=&quot;Not specified&quot;]">Copy</button>
                            </div>
                            <p><strong>Parameters:</strong></p>
                            <ul>
                                <li><code>name</code> - The attribute name (required)</li>
                                <li><code>default</code> - Default value if attribute doesn't exist</li>
                                <li><code>before</code> - Text to display before the value</li>
                                <li><code>after</code> - Text to display after the value</li>
                                <li><code>class</code> - CSS class for styling</li>
                                <li><code>separator</code> - Separator for multiple values (default: ", ")</li>
                                <li><code>product_id</code> - Specific product ID (auto-detected if not provided)</li>
                            </ul>
                        </div>
                        
                        <div class="shortcode-section">
                            <h3>3. Product Custom Field Shortcode</h3>
                            <p>Display common WooCommerce fields like SKU, price, weight, etc.</p>
                            <div class="code-example">
                                <code>[product_custom_field field="sku" default="N/A"]</code>
                                <button class="copy-btn" data-clipboard="[product_custom_field field=&quot;sku&quot; default=&quot;N/A&quot;]">Copy</button>
                            </div>
                            <p><strong>Supported Fields:</strong></p>
                            <ul>
                                <li><code>sku</code> - Product SKU</li>
                                <li><code>price</code> - Current price</li>
                                <li><code>regular_price</code> - Regular price</li>
                                <li><code>sale_price</code> - Sale price</li>
                                <li><code>stock_quantity</code> - Stock quantity</li>
                                <li><code>weight</code> - Product weight</li>
                                <li><code>length</code>, <code>width</code>, <code>height</code> - Dimensions</li>
                            </ul>
                        </div>
                        
                        <!-- Added lineage shortcode documentation -->
                        <div class="shortcode-section">
                            <h3>4. Product Lineage Shortcode</h3>
                            <p>Display multiple product attributes in a formatted lineage style (e.g., "Blue x Large x Cotton").</p>
                            <div class="code-example">
                                <code>[product_lineage attributes="color,size,material" default="Not specified"]</code>
                                <button class="copy-btn" data-clipboard="[product_lineage attributes=&quot;color,size,material&quot; default=&quot;Not specified&quot;]">Copy</button>
                            </div>
                            <p><strong>Parameters:</strong></p>
                            <ul>
                                <li><code>attributes</code> - Comma-separated list of attribute names (required)</li>
                                <li><code>default</code> - Default value if no attributes exist</li>
                                <li><code>before</code> - Text to display before the value</li>
                                <li><code>after</code> - Text to display after the value</li>
                                <li><code>class</code> - CSS class for styling</li>
                                <li><code>separator</code> - Separator between attributes (default: " x ")</li>
                                <li><code>product_id</code> - Specific product ID (auto-detected if not provided)</li>
                            </ul>
                            <p><strong>Special Behavior:</strong></p>
                            <ul>
                                <li>If an attribute has multiple values, they will be wrapped in parentheses: (value1 x value2)</li>
                                <li>Example: If color has "Red, Blue" and size is "Large", output will be "(Red x Blue) x Large"</li>
                            </ul>
                        </div>
                        
                        <div class="shortcode-section">
                            <h3>Usage Examples</h3>
                            <div class="example-box">
                                <h4>Example 1: Display warranty information</h4>
                                <div class="code-example">
                                    <code>[product_meta key="warranty_period" before="Warranty: " after=" months" default="No warranty"]</code>
                                    <button class="copy-btn" data-clipboard="[product_meta key=&quot;warranty_period&quot; before=&quot;Warranty: &quot; after=&quot; months&quot; default=&quot;No warranty&quot;]">Copy</button>
                                </div>
                            </div>
                            
                            <div class="example-box">
                                <h4>Example 2: Display product color with styling</h4>
                                <div class="code-example">
                                    <code>[product_attribute name="color" before="Color: " class="product-color"]</code>
                                    <button class="copy-btn" data-clipboard="[product_attribute name=&quot;color&quot; before=&quot;Color: &quot; class=&quot;product-color&quot;]">Copy</button>
                                </div>
                            </div>
                            
                            <div class="example-box">
                                <h4>Example 3: Display SKU</h4>
                                <div class="code-example">
                                    <code>[product_custom_field field="sku" before="SKU: " default="Not available"]</code>
                                    <button class="copy-btn" data-clipboard="[product_custom_field field=&quot;sku&quot; before=&quot;SKU: &quot; default=&quot;Not available&quot;]">Copy</button>
                                </div>
                            </div>
                            
                            <!-- Added lineage example -->
                            <div class="example-box">
                                <h4>Example 4: Display product lineage</h4>
                                <div class="code-example">
                                    <code>[product_lineage attributes="parent,child" before="Lineage: " class="product-lineage"]</code>
                                    <button class="copy-btn" data-clipboard="[product_lineage attributes=&quot;parent,child&quot; before=&quot;Lineage: &quot; class=&quot;product-lineage&quot;]">Copy</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Available Meta Tab -->
                <div id="available-meta" class="tab-content">
                    <div class="card">
                        <h2>Available Product Meta Fields</h2>
                        <p>These are the custom meta fields found in your products. Click to copy the shortcode.</p>
                        <?php $this->display_available_meta(); ?>
                    </div>
                </div>
                
                <!-- Available Attributes Tab -->
                <div id="available-attributes" class="tab-content">
                    <div class="card">
                        <h2>Available Product Attributes</h2>
                        <p>These are the product attributes configured in your store. Click to copy the shortcode.</p>
                        <?php $this->display_available_attributes(); ?>
                    </div>
                </div>
                
                <!-- Elementor Tab -->
                <div id="elementor" class="tab-content">
                    <div class="card">
                        <h2>Elementor Widget</h2>
                        <p>If you're using Elementor, you can use the widget instead of shortcodes.</p>
                        
                        <div class="elementor-instructions">
                            <h3>How to Use the Elementor Widget:</h3>
                            <ol>
                                <li>Edit your product page with Elementor</li>
                                <li>Search for "Product Meta" in the widgets panel</li>
                                <li>Drag the widget to your desired location</li>
                                <li>Configure the widget settings:
                                    <ul>
                                        <li>Select field type (Meta, Attribute, or Custom Field)</li>
                                        <li>Enter the field name</li>
                                        <li>Customize display options (before/after text, default value)</li>
                                        <li>Style the output with typography, colors, and spacing</li>
                                    </ul>
                                </li>
                                <li>The widget automatically detects the current product</li>
                            </ol>
                            
                            <div class="elementor-note">
                                <strong>Note:</strong> The Elementor widget provides a visual interface with live preview and full styling controls, making it easier to design your product pages without writing shortcodes.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Display available meta fields
     */
    private function display_available_meta() {
        global $wpdb;
        
        // Get all unique meta keys from products
        $meta_keys = $wpdb->get_col("
            SELECT DISTINCT meta_key 
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE p.post_type = 'product'
            AND meta_key NOT LIKE '\_%'
            AND meta_key NOT LIKE 'attribute_%'
            ORDER BY meta_key
        ");
        
        if (empty($meta_keys)) {
            echo '<p>No custom meta fields found. Meta fields will appear here once you add custom fields to your products.</p>';
            return;
        }
        
        echo '<div class="meta-list">';
        foreach ($meta_keys as $meta_key) {
            $shortcode = '[product_meta key="' . esc_attr($meta_key) . '"]';
            echo '<div class="meta-item">';
            echo '<span class="meta-key">' . esc_html($meta_key) . '</span>';
            echo '<div class="meta-actions">';
            echo '<code class="meta-shortcode">' . esc_html($shortcode) . '</code>';
            echo '<button class="button copy-btn" data-clipboard="' . esc_attr($shortcode) . '">Copy Shortcode</button>';
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';
    }
    
    /**
     * Display available attributes
     */
    private function display_available_attributes() {
        $attributes = wc_get_attribute_taxonomies();
        
        if (empty($attributes)) {
            echo '<p>No product attributes found. Create attributes in WooCommerce → Products → Attributes.</p>';
            return;
        }
        
        echo '<div class="meta-list">';
        foreach ($attributes as $attribute) {
            $shortcode = '[product_attribute name="' . esc_attr($attribute->attribute_name) . '"]';
            echo '<div class="meta-item">';
            echo '<span class="meta-key">' . esc_html($attribute->attribute_label) . '</span>';
            echo '<span class="meta-slug">(' . esc_html($attribute->attribute_name) . ')</span>';
            echo '<div class="meta-actions">';
            echo '<code class="meta-shortcode">' . esc_html($shortcode) . '</code>';
            echo '<button class="button copy-btn" data-clipboard="' . esc_attr($shortcode) . '">Copy Shortcode</button>';
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';
    }
    
    /**
     * Display saved displays
     */
    private function display_saved_displays() {
        $displays = get_option('wc_meta_displays', array());
        
        if (empty($displays)) {
            echo '<p>No displays created yet. Go to the "Create Display" tab to create your first one.</p>';
            return;
        }
        
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr>';
        echo '<th>Name</th>';
        echo '<th>Type</th>';
        echo '<th>Field</th>';
        echo '<th>Location</th>';
        echo '<th>Priority</th>';
        echo '<th>Actions</th>';
        echo '</tr></thead>';
        echo '<tbody>';
        
        foreach ($displays as $id => $display) {
            echo '<tr>';
            echo '<td><strong>' . esc_html($display['display_name']) . '</strong></td>';
            echo '<td>' . esc_html(ucfirst($display['field_type'])) . '</td>';
            if ($display['field_type'] === 'lineage' && isset($display['lineage_attributes'])) {
                echo '<td><code>' . esc_html($display['lineage_attributes']) . '</code></td>';
            } else {
                echo '<td><code>' . esc_html($display['field_name']) . '</code></td>';
            }
            echo '<td>' . esc_html($this->get_location_label($display['display_location'])) . '</td>';
            echo '<td>' . esc_html($display['priority']) . '</td>';
            echo '<td>';
            echo '<button class="button button-small edit-display" data-id="' . esc_attr($id) . '" ';
            echo 'data-display="' . esc_attr(json_encode($display)) . '">Edit</button> ';
            echo '<button class="button button-small delete-display" data-id="' . esc_attr($id) . '">Delete</button>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
    }
    
    /**
     * Get human-readable location label
     */
    private function get_location_label($location) {
        $labels = array(
            'woocommerce_before_single_product' => 'Before Product',
            'woocommerce_before_single_product_summary' => 'Before Product Summary',
            'woocommerce_single_product_summary_5' => 'Above Product Title',
            'woocommerce_single_product_summary_6' => 'Below Product Title',
            'woocommerce_single_product_summary_9' => 'Above Product Price',
            'woocommerce_single_product_summary_11' => 'Below Product Price',
            'woocommerce_single_product_summary' => 'In Product Summary',
            'woocommerce_after_single_product_summary' => 'After Product Summary',
            'woocommerce_before_add_to_cart_form' => 'Before Add to Cart',
            'woocommerce_after_add_to_cart_form' => 'After Add to Cart',
            'woocommerce_product_meta_start' => 'Product Meta Start',
            'woocommerce_product_meta_end' => 'Product Meta End',
            'woocommerce_after_single_product' => 'After Product'
        );
        
        return isset($labels[$location]) ? $labels[$location] : $location;
    }
    
    /**
     * AJAX handler to save display
     */
    public function ajax_save_display() {
        check_ajax_referer('wc_meta_shortcodes_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $display_id = isset($_POST['display_id']) ? intval($_POST['display_id']) : -1;
        
        $display_data = array(
            'display_name' => sanitize_text_field($_POST['display_name']),
            'field_type' => sanitize_text_field($_POST['field_type']),
            'display_location' => sanitize_text_field($_POST['display_location']),
            'before_text' => sanitize_text_field($_POST['before_text']),
            'after_text' => sanitize_text_field($_POST['after_text']),
            'default_value' => sanitize_text_field($_POST['default_value']),
            'css_class' => sanitize_text_field($_POST['css_class']),
            'priority' => intval($_POST['priority'])
        );
        
        if ($display_data['field_type'] === 'lineage') {
            $display_data['lineage_attributes'] = sanitize_text_field($_POST['lineage_attributes']);
            $display_data['field_name'] = ''; // Not used for lineage
        } else {
            $display_data['field_name'] = sanitize_text_field($_POST['field_name']);
        }
        
        $displays = get_option('wc_meta_displays', array());
        
        if ($display_id >= 0 && isset($displays[$display_id])) {
            $displays[$display_id] = $display_data;
            $message = 'Display updated successfully!';
        } else {
            $displays[] = $display_data;
            $message = 'Display created successfully!';
        }
        
        update_option('wc_meta_displays', $displays);
        
        wp_send_json_success($message);
    }
    
    /**
     * AJAX handler to delete display
     */
    public function ajax_delete_display() {
        check_ajax_referer('wc_meta_shortcodes_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $display_id = intval($_POST['display_id']);
        $displays = get_option('wc_meta_displays', array());
        
        if (isset($displays[$display_id])) {
            unset($displays[$display_id]);
            $displays = array_values($displays); // Re-index array
            update_option('wc_meta_displays', $displays);
            wp_send_json_success('Display deleted successfully!');
        } else {
            wp_send_json_error('Display not found');
        }
    }
    
    /**
     * AJAX handler to get available fields based on type
     */
    public function ajax_get_fields() {
        check_ajax_referer('wc_meta_shortcodes_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $field_type = sanitize_text_field($_POST['field_type']);
        $fields = array();
        
        switch ($field_type) {
            case 'meta':
                global $wpdb;
                $meta_keys = $wpdb->get_col("
                    SELECT DISTINCT meta_key 
                    FROM {$wpdb->postmeta} pm
                    INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
                    WHERE p.post_type = 'product'
                    AND meta_key NOT LIKE '\_%'
                    AND meta_key NOT LIKE 'attribute_%'
                    ORDER BY meta_key
                ");
                
                foreach ($meta_keys as $key) {
                    $fields[] = array(
                        'value' => $key,
                        'label' => $key
                    );
                }
                break;
                
            case 'attribute':
                $attributes = wc_get_attribute_taxonomies();
                foreach ($attributes as $attribute) {
                    $fields[] = array(
                        'value' => $attribute->attribute_name,
                        'label' => $attribute->attribute_label . ' (' . $attribute->attribute_name . ')'
                    );
                }
                break;
                
            case 'custom_field':
                $custom_fields = array(
                    'sku' => 'SKU',
                    'price' => 'Price',
                    'regular_price' => 'Regular Price',
                    'sale_price' => 'Sale Price',
                    'stock_quantity' => 'Stock Quantity',
                    'weight' => 'Weight',
                    'length' => 'Length',
                    'width' => 'Width',
                    'height' => 'Height'
                );
                
                foreach ($custom_fields as $key => $label) {
                    $fields[] = array(
                        'value' => $key,
                        'label' => $label
                    );
                }
                break;
        }
        
        wp_send_json_success($fields);
    }
    
    /**
     * Register hooks for saved displays
     */
    public function register_display_hooks() {
        $displays = get_option('wc_meta_displays', array());
        
        foreach ($displays as $id => $display) {
            $location = $display['display_location'];
            $priority = $display['priority'];
            
            // Check if location has priority suffix (e.g., woocommerce_single_product_summary_5)
            if (preg_match('/^(.+)_(\d+)$/', $location, $matches)) {
                $hook = $matches[1];
                $priority = intval($matches[2]);
            } else {
                $hook = $location;
            }
            
            // Ensure priority is an integer
            $priority = intval($priority);
            
            add_action($hook, function() use ($id, $display) {
                $this->render_display($display);
            }, $priority);
        }
    }
    
    /**
     * Render a saved display
     */
    private function render_display($display) {
        global $product;
        
        if (!$product || !is_a($product, 'WC_Product')) {
            return;
        }
        
        $value = '';
        
        if ($display['field_type'] === 'lineage') {
            if (empty($display['lineage_attributes'])) {
                error_log('[v0] Lineage display has no attributes configured');
                return;
            }
            
            error_log('[v0] Rendering lineage with attributes: ' . $display['lineage_attributes']);
            
            $field_specs = array_map('trim', explode(',', $display['lineage_attributes']));
            $attribute_values = array();
            
            foreach ($field_specs as $field_spec) {
                // Split by colon to get field type and field name
                $parts = explode(':', $field_spec);
                if (count($parts) !== 2) {
                    error_log('[v0] Invalid field spec format: ' . $field_spec);
                    continue;
                }
                
                $field_type = $parts[0];
                $field_name = $parts[1];
                $field_value = '';
                
                error_log('[v0] Processing field - Type: ' . $field_type . ', Name: ' . $field_name);
                
                if ($field_type === 'attribute') {
                    $attribute_name = 'pa_' . sanitize_title($field_name);
                    $field_value = $product->get_attribute($attribute_name);
                    
                    if (empty($field_value)) {
                        $field_value = $product->get_attribute($field_name);
                    }
                    
                    error_log('[v0] Attribute value: ' . $field_value);
                } elseif ($field_type === 'meta') {
                    $field_value = get_post_meta($product->get_id(), $field_name, true);
                    error_log('[v0] Meta value: ' . $field_value);
                }
                
                if (!empty($field_value)) {
                    // Check if field has multiple values
                    if (strpos($field_value, ',') !== false) {
                        $multi_values = array_map('trim', explode(',', $field_value));
                        $field_value = '(' . implode(' x ', $multi_values) . ')';
                    }
                    $attribute_values[] = $field_value;
                }
            }
            
            error_log('[v0] Final attribute values: ' . print_r($attribute_values, true));
            
            if (!empty($attribute_values)) {
                $value = implode(' x ', $attribute_values);
            }
        } else {
            // Original logic for other field types
            switch ($display['field_type']) {
                case 'meta':
                    $value = get_post_meta($product->get_id(), $display['field_name'], true);
                    break;
                    
                case 'attribute':
                    $attribute_name = 'pa_' . sanitize_title($display['field_name']);
                    $value = $product->get_attribute($attribute_name);
                    if (empty($value)) {
                        $value = $product->get_attribute($display['field_name']);
                    }
                    break;
                    
                case 'custom_field':
                    $field = $display['field_name'];
                    switch ($field) {
                        case 'sku':
                            $value = $product->get_sku();
                            break;
                        case 'price':
                            $value = $product->get_price();
                            break;
                        case 'regular_price':
                            $value = $product->get_regular_price();
                            break;
                        case 'sale_price':
                            $value = $product->get_sale_price();
                            break;
                        case 'stock_quantity':
                            $value = $product->get_stock_quantity();
                            break;
                        case 'weight':
                            $value = $product->get_weight();
                            break;
                        case 'length':
                            $value = $product->get_length();
                            break;
                        case 'width':
                            $value = $product->get_width();
                            break;
                        case 'height':
                            $value = $product->get_height();
                            break;
                        default:
                            $value = get_post_meta($product->get_id(), $field, true);
                            break;
                    }
                    break;
            }
        }
        
        if (empty($value) && $value !== '0') {
            $value = $display['default_value'];
        }
        
        if (empty($value)) {
            error_log('[v0] No value to display, returning empty');
            return;
        }
        
        error_log('[v0] Final output value: ' . $value);
        
        $output = $display['before_text'] . esc_html($value) . $display['after_text'];
        
        if (!empty($display['css_class'])) {
            $output = '<div class="' . esc_attr($display['css_class']) . '">' . $output . '</div>';
        } else {
            $output = '<div class="wc-meta-display">' . $output . '</div>';
        }
        
        echo $output;
    }
    
    /**
     * Add admin menu page
     */
    public function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=product',
            'Product Meta Blocks', // Updated page title from "Product Meta Shortcodes" to "Product Meta Blocks"
            'Meta Blocks', // Updated menu title from "Meta Shortcodes" to "Meta Blocks"
            'manage_woocommerce',
            'wc-meta-shortcodes',
            array($this, 'admin_page_content')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'product_page_wc-meta-shortcodes') {
            return;
        }
        
        wp_enqueue_style('wc-meta-shortcodes-admin', plugin_dir_url(__FILE__) . 'admin/admin-style.css', array(), '1.2.0');
        wp_enqueue_script('wc-meta-shortcodes-admin', plugin_dir_url(__FILE__) . 'admin/admin-script.js', array('jquery'), '1.2.0', true);
        
        wp_localize_script('wc-meta-shortcodes-admin', 'wcMetaShortcodes', array(
            'nonce' => wp_create_nonce('wc_meta_shortcodes_nonce'),
            'ajaxurl' => admin_url('admin-ajax.php')
        ));
    }
}

// Initialize the plugin
new WC_Meta_Shortcodes();
?>
