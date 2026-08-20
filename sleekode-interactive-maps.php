<?php
/*
Plugin Name: Sleekode Interactive Maps
Description: Create interactive OpenStreetMap maps in WordPress with category filters, marker clustering, current location detection and shortcode support. No Google Maps API required.
Version: 1.0.1
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.1
Author: Sleekode
Author URI: https://github.com/Sleekode
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: sleekode-interactive-maps
Domain Path: /languages
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'LEAFPRESS_VERSION' ) ) {
	define(
		'LEAFPRESS_VERSION',
		'1.0.0'
	);
}

if ( ! defined( 'LEAFPRESS_URL' ) ) {
	define(
		'LEAFPRESS_URL',
		plugin_dir_url( __FILE__ )
	);
}

if ( ! defined( 'LEAFPRESS_PATH' ) ) {
	define(
		'LEAFPRESS_PATH',
		plugin_dir_path( __FILE__ )
	);
}

require_once LEAFPRESS_PATH . 'includes/assets.php';
require_once LEAFPRESS_PATH . 'includes/settings.php';
require_once LEAFPRESS_PATH . 'includes/shortcode.php';
require_once LEAFPRESS_PATH . 'includes/post-type.php';
require_once LEAFPRESS_PATH . 'includes/rest-api.php';
require_once LEAFPRESS_PATH . 'includes/admin-assets.php';
require_once LEAFPRESS_PATH . 'includes/import-export.php';
require_once LEAFPRESS_PATH . 'admin/meta-box.php';
require_once LEAFPRESS_PATH . 'admin/taxonomy-fields.php';