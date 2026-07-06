<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sleekode_enqueue_assets() {

	wp_enqueue_style(
		'leaflet-css',
		LEAFPRESS_URL . 'assets/css/leaflet.css',
		array(),
		'1.9.4'
	);

	wp_enqueue_style(
		'leaflet-markercluster-css',
		LEAFPRESS_URL . 'assets/css/MarkerCluster.css',
		array(),
		'1.5.3'
	);

	wp_enqueue_style(
		'leaflet-markercluster-default-css',
		LEAFPRESS_URL . 'assets/css/MarkerCluster.Default.css',
		array(),
		'1.5.3'
	);

	wp_enqueue_style(
		'sleekode-css',
		LEAFPRESS_URL . 'assets/css/leafpress.css',
		array(),
		filemtime( LEAFPRESS_PATH . 'assets/css/leafpress.css' )
	);

	wp_enqueue_script(
		'leaflet-js',
		LEAFPRESS_URL . 'assets/js/leaflet.js',
		array(),
		'1.9.4',
		true
	);

	wp_enqueue_script(
		'leaflet-markercluster',
		LEAFPRESS_URL . 'assets/js/leaflet.markercluster.js',
		array( 'leaflet-js' ),
		'1.5.3',
		true
	);

	wp_enqueue_script(
		'sleekode-js',
		LEAFPRESS_URL . 'assets/js/leafpress.js',
		array( 'leaflet-js', 'leaflet-markercluster' ),
		LEAFPRESS_VERSION,
		true
	);

	wp_localize_script(
		'sleekode-js',
		'sleekodeData',
		[
			'restUrl' => esc_url_raw(
				rest_url( 'sleekode/v1/markers' )
			),
			'enableCluster' => (bool)get_option(
				'sleekode_enable_cluster',
				true
			),
		]
	);

	$map_height = get_option( 'sleekode_map_height', 0 );

	if (
		(int) $map_height < 320 &&
		(int) $map_height !== 0
	) {
		$map_height = 320;
	}

	if ( (int) $map_height === 0 ) {

		$height_css = '100vh';

	} else {

		$height_css = absint( $map_height ) . 'px';

	}

	wp_add_inline_style(
		'sleekode-css',
		"
		#sleekode-map{
			height: {$height_css};
		}
		"
	);

}
add_action( 'wp_enqueue_scripts', 'sleekode_enqueue_assets' );