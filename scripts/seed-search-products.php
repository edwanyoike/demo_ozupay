<?php
/**
 * wp eval-file scripts/seed-search-products.php
 * Sample catalogue and images: https://dummyjson.com/products
 * Stable SKUs allow a partially completed import to resume safely.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! class_exists( 'WC_Product_Simple' ) ) {
    exit( 'Run through WP-CLI with WooCommerce active.' );
}
if ( 'demo.ozupay.com' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
    WP_CLI::error( 'This seeder is restricted to demo.ozupay.com.' );
}
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$rows = json_decode( file_get_contents( __DIR__ . '/search-products.json' ), true, 512, JSON_THROW_ON_ERROR );
if ( count( $rows ) !== 200 ) {
    WP_CLI::error( 'Expected exactly 200 sample products.' );
}
$created = 0;
$images_added = 0;
foreach ( $rows as $index => $row ) {
    $sku = sprintf( 'TS-DEMO-%03d', $index + 1 );
    $id = wc_get_product_id_by_sku( $sku );
    if ( $id && get_post_meta( $id, '_turbo_search_demo_seed', true ) !== 'catalogue-v1' ) {
        WP_CLI::error( "SKU collision: $sku is not a seeded product." );
    }
    $product = $id ? wc_get_product( $id ) : new WC_Product_Simple();
    if ( ! $id ) {
        $category = ucwords( str_replace( '-', ' ', $row['category'] ) );
        $term = term_exists( $category, 'product_cat' );
        if ( ! $term ) {
            $term = wp_insert_term( $category, 'product_cat' );
        }
        if ( is_wp_error( $term ) ) {
            WP_CLI::error( $term->get_error_message() );
        }
        $product->set_name( $row['title'] );
        $product->set_sku( $sku );
        $product->set_status( 'publish' );
        $product->set_catalog_visibility( 'visible' );
        // Illustrative demo pricing in the store currency, not an exchange quote.
        $price = round( $row['price'] * ( get_woocommerce_currency() === 'KES' ? 130 : 1 ), 2 );
        $product->set_regular_price( (string) $price );
        if ( ! empty( $row['discountPercentage'] ) ) {
            $product->set_sale_price( (string) round( $price * ( 1 - $row['discountPercentage'] / 100 ), 2 ) );
        }
        $product->set_manage_stock( true );
        $product->set_stock_quantity( (int) $row['stock'] );
        $product->set_stock_status( $row['stock'] > 0 ? 'instock' : 'outofstock' );
        $product->set_category_ids( [ (int) ( is_array( $term ) ? $term['term_id'] : $term ) ] );
        $product->set_short_description( $row['description'] );
        $product->set_description( '<p>' . esc_html( $row['description'] ) . '</p><p>Explore our ' . esc_html( $category ) . ' collection. Search by product name, brand, category, or SKU ' . esc_html( $sku ) . '.</p><p>Demonstration product only. Prices and stock are sample data; no goods will be shipped.</p>' );
        $attributes = [];
        foreach ( [ 'Brand' => $row['brand'] ?? '', 'Category' => $category ] as $name => $value ) {
            if ( $value === '' ) {
                continue;
            }
            $attribute = new WC_Product_Attribute();
            $attribute->set_name( $name );
            $attribute->set_options( [ $value ] );
            $attribute->set_visible( true );
            $attributes[] = $attribute;
        }
        $product->set_attributes( $attributes );
        $product->update_meta_data( '_turbo_search_demo_seed', 'catalogue-v1' );
        $product->update_meta_data( '_turbo_search_demo_source', 'https://dummyjson.com/products/' . $row['id'] );
        $id = $product->save();
        ++$created;
    }
    // Refresh copy on resumed imports and after the seed marker is persisted.
    // The demo theme otherwise overrides names even during the first save.
    $category = ucwords( str_replace( '-', ' ', $row['category'] ) );
    $product->set_name( $row['title'] );
    $product->set_slug( sanitize_title( $row['title'] . '-' . $sku ) );
    $product->set_short_description( $row['description'] );
    $product->set_description( '<p>' . esc_html( $row['description'] ) . '</p><p>Explore our ' . esc_html( $category ) . ' collection. Search by product name, brand, category, or SKU ' . esc_html( $sku ) . '.</p><p>Demonstration product only. Prices and stock are sample data; no goods will be shipped.</p>' );
    $image_ids = [];
    foreach ( $row['images'] as $url ) {
        $existing = get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_source_url', 'meta_value' => $url, 'fields' => 'ids', 'posts_per_page' => 1 ] );
        $attachment = $existing ? (int) $existing[0] : media_sideload_image( $url, $id, $row['title'], 'id' );
        if ( is_wp_error( $attachment ) ) {
            WP_CLI::error( "Image import failed for $sku: " . $attachment->get_error_message() );
        }
        if ( ! $existing ) {
            update_post_meta( $attachment, '_wp_attachment_image_alt', $row['title'] );
            ++$images_added;
        }
        $image_ids[] = $attachment;
    }
    $product->set_image_id( $image_ids[0] );
    $product->set_gallery_image_ids( array_slice( $image_ids, 1 ) );
    $product->save();
    WP_CLI::line( sprintf( '%d/200 %s: %s (%d images)', $index + 1, $sku, $row['title'], count( $image_ids ) ) );
}
WP_CLI::success( "Created $created products; imported $images_added images. Catalogue complete." );
