<?php
// Verify imported assets and refresh Turbo Search entries after the import.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'demo.ozupay.com' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
    exit( 'Run with WP-CLI on demo.ozupay.com.' );
}
if ( ! class_exists( 'WCS\\Search\\Indexer' ) ) {
    WP_CLI::error( 'Activate Turbo Search before indexing.' );
}
$ids=get_posts(['post_type'=>'product','post_status'=>'publish','posts_per_page'=>-1,'fields'=>'ids','meta_key'=>'_turbo_search_demo_seed','meta_value'=>'catalogue-v1']);
$missing=[];$image_ids=[];
foreach($ids as $id){
 $p=wc_get_product($id);
 if(!$p->get_image_id() || !$p->get_description() || !$p->get_short_description() || !$p->get_category_ids() || $p->get_price()==='' || strpos($p->get_name(),'product checkout')!==false){$missing[]=$id;}
 foreach(array_merge([$p->get_image_id()],$p->get_gallery_image_ids()) as $image){if(!$image || !is_file(get_attached_file($image))){$missing[]=$id;} $image_ids[$image]=true;}
 WCS\Search\Indexer::index_single_product($id);
}
WCS\Search\Indexer::execute_cache_bust();
WP_CLI::line(wp_json_encode(['seeded'=>count($ids),'total_published'=>(int)wp_count_posts('product')->publish,'unique_images'=>count($image_ids),'incomplete'=>array_values(array_unique($missing))]));
if(count($ids)!==2000 || $missing){WP_CLI::error('Catalogue verification failed.');}
WP_CLI::success('All 2,000 products verified and indexed.');
