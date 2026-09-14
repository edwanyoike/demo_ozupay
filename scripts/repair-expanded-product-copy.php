<?php
/** Repair titles/descriptions if the demo theme filtered the first CRUD save. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'demo.ozupay.com' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	exit( 'Run with WP-CLI on demo.ozupay.com.' );
}

$editions = [ 'Essential', 'Classic', 'Modern', 'Compact', 'Plus', 'Premium', 'Deluxe', 'Limited', 'Signature' ];
$repaired = 0;

// This is a one-purpose WP-CLI request. Avoid scheduling 1,800 redundant
// per-product background jobs; the verification pass rebuilds each index row.
remove_all_actions( 'save_post_product' );
remove_all_actions( 'woocommerce_update_product' );
for ( $base_number = 1; $base_number <= 200; ++$base_number ) {
	$base_sku = sprintf( 'TS-DEMO-%03d', $base_number );
	$base_id  = wc_get_product_id_by_sku( $base_sku );
	$base     = $base_id ? wc_get_product( $base_id ) : false;
	if ( ! $base ) {
		WP_CLI::error( "Missing base product $base_sku." );
	}

	foreach ( $editions as $edition_index => $edition ) {
		$number  = 201 + ( ( $base_number - 1 ) * count( $editions ) ) + $edition_index;
		$sku     = sprintf( 'TS-DEMO-%04d', $number );
		$id      = wc_get_product_id_by_sku( $sku );
		$name    = $edition . ' ' . $base->get_name();
		$summary = "$edition edition. " . wp_strip_all_tags( $base->get_short_description() );
		if ( ! $id || 'catalogue-v1' !== get_post_meta( $id, '_turbo_search_demo_seed', true ) ) {
			WP_CLI::error( "Missing expanded product $sku." );
		}
		if ( $name === get_post_field( 'post_title', $id ) && str_contains( get_post_field( 'post_content', $id ), $sku ) ) {
			continue;
		}

		$result = wp_update_post( [
			'ID'           => $id,
			'post_title'   => $name,
			'post_name'    => sanitize_title( $name . '-' . $sku ),
			'post_excerpt' => $summary,
			'post_content' => '<p>' . esc_html( $summary ) . '</p>' .
				'<p>Search by product name, edition, category, brand, or SKU ' . esc_html( $sku ) . '.</p>' .
				'<p>Demonstration product only. Prices and stock are sample data; no goods will be shipped.</p>',
		], true );
		if ( is_wp_error( $result ) ) {
			WP_CLI::error( "$sku: " . $result->get_error_message() );
		}
		++$repaired;
	}
}

WP_CLI::success( "Repaired titles and descriptions for $repaired expanded products." );
