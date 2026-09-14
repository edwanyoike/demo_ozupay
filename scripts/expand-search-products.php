<?php
/** Expand the existing 200-product demo catalogue to exactly 2,000 products. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! class_exists( 'WC_Product_Simple' ) ) {
	exit( 'Run through WP-CLI with WooCommerce active.' );
}
if ( 'demo.ozupay.com' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	WP_CLI::error( 'This seeder is restricted to demo.ozupay.com.' );
}

$editions = [ 'Essential', 'Classic', 'Modern', 'Compact', 'Plus', 'Premium', 'Deluxe', 'Limited', 'Signature' ];
$created  = 0;
$skipped  = 0;

for ( $base_number = 1; $base_number <= 200; ++$base_number ) {
	$base_sku = sprintf( 'TS-DEMO-%03d', $base_number );
	$base_id  = wc_get_product_id_by_sku( $base_sku );
	$base     = $base_id ? wc_get_product( $base_id ) : false;
	if ( ! $base || 'catalogue-v1' !== get_post_meta( $base_id, '_turbo_search_demo_seed', true ) ) {
		WP_CLI::error( "Missing base product $base_sku." );
	}

	foreach ( $editions as $edition_index => $edition ) {
		$number = 201 + ( ( $base_number - 1 ) * count( $editions ) ) + $edition_index;
		$sku    = sprintf( 'TS-DEMO-%04d', $number );
		$id     = wc_get_product_id_by_sku( $sku );
		if ( $id ) {
			if ( 'catalogue-v1' !== get_post_meta( $id, '_turbo_search_demo_seed', true ) ) {
				WP_CLI::error( "SKU collision: $sku is not a seeded product." );
			}
			++$skipped;
		}

		$name        = $edition . ' ' . $base->get_name();
		$description = wp_strip_all_tags( $base->get_short_description() );
		$multiplier  = 1 + ( ( $edition_index + 1 ) * 0.025 );
		$price       = round( (float) $base->get_regular_price() * $multiplier, 2 );

		$product = $id ? wc_get_product( $id ) : new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_slug( sanitize_title( $name . '-' . $sku ) );
		$product->set_sku( $sku );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_regular_price( (string) $price );
		if ( 0 === $edition_index % 3 ) {
			$product->set_sale_price( (string) round( $price * 0.9, 2 ) );
		}
		$product->set_manage_stock( true );
		$product->set_stock_quantity( max( 1, ( (int) $base->get_stock_quantity() + $edition_index * 7 ) % 100 ) );
		$product->set_stock_status( 'instock' );
		$product->set_category_ids( $base->get_category_ids() );
		$product->set_attributes( $base->get_attributes() );
		$product->set_image_id( $base->get_image_id() );
		$product->set_gallery_image_ids( $base->get_gallery_image_ids() );
		$product->set_short_description( "$edition edition. $description" );
		$product->set_description(
			'<p>' . esc_html( "$edition edition. $description" ) . '</p>' .
			'<p>Search by product name, edition, category, brand, or SKU ' . esc_html( $sku ) . '.</p>' .
			'<p>Demonstration product only. Prices and stock are sample data; no goods will be shipped.</p>'
		);
		$product->update_meta_data( '_turbo_search_demo_seed', 'catalogue-v1' );
		$product->update_meta_data( '_turbo_search_demo_base_sku', $base_sku );
		if ( ! $product->save() ) {
			WP_CLI::error( "Failed to save $sku." );
		}

		// The demo theme deliberately presents unmarked products as one of its
		// two checkout products. Save the marker first, then persist the real
		// catalogue copy once the theme can recognize this as a search product.
		$product->set_name( $name );
		$product->set_slug( sanitize_title( $name . '-' . $sku ) );
		$product->set_short_description( "$edition edition. $description" );
		$product->set_description(
			'<p>' . esc_html( "$edition edition. $description" ) . '</p>' .
			'<p>Search by product name, edition, category, brand, or SKU ' . esc_html( $sku ) . '.</p>' .
			'<p>Demonstration product only. Prices and stock are sample data; no goods will be shipped.</p>'
		);
		$product->save();
		if ( ! $id ) {
			++$created;
		}
	}

	WP_CLI::line( sprintf( '%d/200 base products expanded', $base_number ) );
}

WP_CLI::success( "Created $created products; skipped $skipped existing variants." );
