# WooCommerce Meta & Attributes Shortcodes

A WordPress plugin that allows you to display WooCommerce product meta fields and attributes using simple shortcodes and Elementor widgets.

## Installation

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Make sure WooCommerce is installed and active

## Features

- Display product meta fields, attributes, and custom fields using shortcodes
- **Elementor widget** for visual editing without writing shortcodes
- Automatically detects current product (no need to specify product ID)
- Compatible with WooCommerce High-Performance Order Storage (HPOS)
- Fully customizable with before/after text, default values, and CSS classes

## Usage

### Option 1: Elementor Widget (Recommended)

If you're using Elementor, you can use the visual widget:

1. Edit your product page with Elementor
2. Search for "Product Meta/Attribute" widget
3. Drag it to your desired location
4. Configure the widget:
   - **Field Type**: Choose Meta, Attribute, or Custom Field
   - **Field Name**: Enter the field name (e.g., "color", "sku", "manufacturer")
   - **Default Value**: Text to show if field is empty
   - **Before/After Text**: Optional text around the value
   - **Styling**: Customize colors, typography, alignment, spacing

The widget automatically detects the current product, so it works perfectly on product pages without any additional configuration.

### Option 2: Shortcodes

### Display Product Meta Fields

Display any custom meta field from a product:

\`\`\`
[product_meta key="your_meta_key" default="Not available"]
\`\`\`

**Parameters:**
- `key` (required) - The meta key to retrieve
- `default` (optional) - Default value if meta doesn't exist
- `product_id` (optional) - Specific product ID (defaults to current product)
- `before` (optional) - Text/HTML to display before the value
- `after` (optional) - Text/HTML to display after the value
- `class` (optional) - CSS class to wrap the output

**Examples:**
\`\`\`
[product_meta key="manufacturer" default="Unknown"]
[product_meta key="warranty_period" before="Warranty: " after=" years"]
[product_meta key="special_note" class="product-note"]
\`\`\`

### Display Product Attributes

Display WooCommerce product attributes:

\`\`\`
[product_attribute name="color" default="Not specified"]
\`\`\`

**Parameters:**
- `name` (required) - The attribute name (without pa_ prefix)
- `default` (optional) - Default value if attribute doesn't exist
- `product_id` (optional) - Specific product ID (defaults to current product)
- `before` (optional) - Text/HTML to display before the value
- `after` (optional) - Text/HTML to display after the value
- `class` (optional) - CSS class to wrap the output
- `separator` (optional) - Separator for multiple values (default: ", ")

**Examples:**
\`\`\`
[product_attribute name="color"]
[product_attribute name="size" before="Size: "]
[product_attribute name="material" class="product-material"]
\`\`\`

### Display Product Custom Fields

Display common WooCommerce fields or custom meta:

\`\`\`
[product_custom_field field="sku" default="N/A"]
\`\`\`

**Supported Fields:**
- `sku` - Product SKU
- `price` - Current price
- `regular_price` - Regular price
- `sale_price` - Sale price
- `stock_quantity` - Stock quantity
- `weight` - Product weight
- `length` - Product length
- `width` - Product width
- `height` - Product height

**Examples:**
\`\`\`
[product_custom_field field="sku" before="SKU: "]
[product_custom_field field="weight" after=" kg"]
[product_custom_field field="stock_quantity" before="In stock: " after=" units"]
\`\`\`

## Where to Use

You can use these shortcodes in:
- Product descriptions
- Product short descriptions
- WordPress pages and posts
- Text widgets
- **Elementor page builder** (use the dedicated widget for better experience)
- Other page builders that support shortcodes
- Custom templates (using `do_shortcode()`)

## Examples in Product Description

\`\`\`html
<div class="product-specs">
    <p><strong>SKU:</strong> [product_custom_field field="sku"]</p>
    <p><strong>Color:</strong> [product_attribute name="color"]</p>
    <p><strong>Material:</strong> [product_attribute name="material"]</p>
    <p><strong>Manufacturer:</strong> [product_meta key="manufacturer"]</p>
    <p><strong>Weight:</strong> [product_custom_field field="weight" after=" kg"]</p>
</div>
\`\`\`

## Using in PHP Templates

\`\`\`php
echo do_shortcode('[product_meta key="manufacturer"]');
echo do_shortcode('[product_attribute name="color"]');
\`\`\`

## Requirements

- WordPress 5.0 or higher
- WooCommerce 3.0 or higher
- PHP 7.2 or higher
- Elementor (optional, for widget functionality)

## Changelog

### Version 1.1.0
- Added Elementor widget for visual editing
- Added HPOS compatibility
- Improved product detection

### Version 1.0.0
- Initial release
- Shortcode support for meta, attributes, and custom fields

## Support

For issues or questions, please contact support or visit the plugin documentation.
