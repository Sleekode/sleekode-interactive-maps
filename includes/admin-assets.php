<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sleekode_admin_assets() {

	$screen = get_current_screen();

	if (
		! $screen ||
		$screen->post_type !== 'sleekode_marker'
	) {
		return;
	}

	wp_enqueue_style(
		'leaflet-css',
		LEAFPRESS_URL . 'assets/css/leaflet.css',
		array(),
		'1.9.4'
	);

	wp_enqueue_script(
		'leaflet-js',
		LEAFPRESS_URL . 'assets/js/leaflet.js',
		array(),
		'1.9.4',
		true
	);

	wp_enqueue_script(
		'sleekode-admin-map',
		LEAFPRESS_URL . 'assets/js/admin-map.js',
		array( 'leaflet-js' ),
		LEAFPRESS_VERSION,
		true
	);

	wp_enqueue_style(
		'sleekode-css',
		LEAFPRESS_URL . 'assets/css/leafpress.css',
		array(),
		LEAFPRESS_VERSION
	);
}

add_action( 'admin_enqueue_scripts', 'sleekode_admin_assets' );