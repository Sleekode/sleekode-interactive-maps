<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sleekode_add_meta_boxes() {

	add_meta_box(
		'sleekode_marker_meta',
		'Marker Settings',
		'sleekode_marker_meta_callback',
		'sleekode_marker',
		'normal',
		'default'
	);

}

add_action('add_meta_boxes', 'sleekode_add_meta_boxes');

function sleekode_marker_meta_callback($post) {

	wp_nonce_field(
		'sleekode_marker_nonce_action',
		'sleekode_marker_nonce'
	);

	$lat = get_post_meta($post->ID, 'sleekode_latitude', true);
	$lng = get_post_meta($post->ID, 'sleekode_longitude', true);
	$description = get_post_meta($post->ID, 'sleekode_description', true);
	$link = get_post_meta($post->ID, 'sleekode_link', true);

	?>

	<p>
		<label>Latitude</label><br>
		<input type="text" name="sleekode_latitude" value="<?php echo esc_attr($lat); ?>" style="width:100%;">
	</p>

	<p>
		<label>Longitude</label><br>
		<input type="text" name="sleekode_longitude" value="<?php echo esc_attr($lng); ?>" style="width:100%;">
	</p>

	<p>
		<label>Description</label><br>
		<textarea name="sleekode_description" style="width:100%;height:120px;"><?php echo esc_textarea($description); ?></textarea>
	</p>

	<p>
		<label>External Link</label><br>
		<input type="url" name="sleekode_link" value="<?php echo esc_attr($link); ?>" style="width:100%;" placeholder="https://example.com">
	</p>

	<div id="sleekode-admin-map"></div>

	<?php
}

function sleekode_save_marker_meta($post_id) {

	if (
		! isset($_POST['sleekode_marker_nonce']) ||
		! wp_verify_nonce(
			sanitize_text_field(wp_unslash($_POST['sleekode_marker_nonce'])),
			'sleekode_marker_nonce_action'
		)
	) {
		return;
	}

	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}

	if (
		! current_user_can(
			'edit_post',
			$post_id
		)
	) {
		return;
	}

	if (isset($_POST['sleekode_latitude'])) {
		update_post_meta(
			$post_id,
			'sleekode_latitude',
			sanitize_text_field(wp_unslash($_POST['sleekode_latitude']))
		);
	}

	if (isset($_POST['sleekode_longitude'])) {
		update_post_meta(
			$post_id,
			'sleekode_longitude',
			sanitize_text_field(wp_unslash($_POST['sleekode_longitude']))
		);
	}

	if (isset($_POST['sleekode_description'])) {
		update_post_meta(
			$post_id,
			'sleekode_description',
			sanitize_textarea_field(wp_unslash($_POST['sleekode_description']))
		);
	}

	if (isset($_POST['sleekode_link'])) {
		update_post_meta(
			$post_id,
			'sleekode_link',
			esc_url_raw(wp_unslash($_POST['sleekode_link']))
		);
	}
}
add_action(
	'save_post_sleekode_marker',
	'sleekode_save_marker_meta'
);