<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_post_sleekode_export',
	'sleekode_export_data'
);

function sleekode_export_data() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die();
	}

	check_admin_referer( 'sleekode_export' );

	$data = array(
		'version'    => LEAFPRESS_VERSION,
		'categories' => array(),
		'markers'    => array(),
	);

	$terms = get_terms(
		array(
			'taxonomy'   => 'sleekode_category',
			'hide_empty' => false,
		)
	);

	if ( ! is_wp_error( $terms ) ) {

		foreach ( $terms as $term ) {

			$data['categories'][] = array(
				'name'  => $term->name,
				'slug'  => $term->slug,
				'color' => get_term_meta(
					$term->term_id,
					'sleekode_color',
					true
				),
			);
		}
	}

	$query = new WP_Query(
		array(
			'post_type'      => 'sleekode_marker',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
		)
	);

	while ( $query->have_posts() ) {

		$query->the_post();

		$terms = get_the_terms(
			get_the_ID(),
			'sleekode_category'
		);

		$categories = array();

		if ( $terms && ! is_wp_error( $terms ) ) {

			foreach ( $terms as $term ) {
				$categories[] = $term->slug;
			}
		}

		$data['markers'][] = array(
			'title'       => get_the_title(),
			'lat'         => get_post_meta(
				get_the_ID(),
				'sleekode_latitude',
				true
			),
			'lng'         => get_post_meta(
				get_the_ID(),
				'sleekode_longitude',
				true
			),
			'description' => get_post_meta(
				get_the_ID(),
				'sleekode_description',
				true
			),
			'link'        => get_post_meta(
				get_the_ID(),
				'sleekode_link',
				true
			),
			'categories'  => $categories,
		);
	}

	wp_reset_postdata();

	$filename =
		'sleekode-export-' .
		gmdate( 'Y-m-d' ) .
		'.json';

	header( 'Content-Type: application/json' );
	header(
		'Content-Disposition: attachment; filename="' .
		$filename .
		'"'
	);

	echo wp_json_encode(
		$data,
		JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
	);

	exit;
}

add_action(
	'admin_post_sleekode_import',
	'sleekode_import_data'
);

function sleekode_import_data() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die();
	}

	$imported_categories = 0;
	$skipped_categories = 0;

	$imported_markers = 0;
	$skipped_markers = 0;

	check_admin_referer( 'sleekode_import' );

	if (
		empty( $_FILES['sleekode_import_file']['tmp_name'] )
	) {
		wp_die( 'No file uploaded.' );
	}

	$json = file_get_contents(
		sanitize_text_field(
			wp_unslash(
				$_FILES['sleekode_import_file']['tmp_name']
			)
		)
	);

	$data = json_decode(
		$json,
		true
	);

	if (
		! is_array( $data )
	) {
		wp_die( 'Invalid JSON file.' );
	}

	/*
	 * Categories
	 */
	if (
		! empty( $data['categories'] )
	) {

		foreach (
			$data['categories']
			as $category
		) {

			$exists = term_exists(
				$category['slug'],
				'sleekode_category'
			);

			if ( ! $exists ) {

				$result = wp_insert_term(
					$category['name'],
					'sleekode_category',
					array(
						'slug' => $category['slug'],
					)
				);

				if ( ! is_wp_error( $result ) ) {

					update_term_meta(
						$result['term_id'],
						'sleekode_color',
						$category['color']
					);

					$imported_categories++;

				}

			} else {

				$term_id = is_array( $exists )
					? $exists['term_id']
					: $exists;

				update_term_meta(
					$term_id,
					'sleekode_color',
					$category['color']
				);

				$skipped_categories++;

			}

		}

	}

	/*
	 * Markers
	 */
	if (
		! empty( $data['markers'] )
	) {

		foreach (
			$data['markers']
			as $marker
		) {

			$title = sanitize_text_field(
				$marker['title']
			);

			$existing = get_posts(
				array(
					'post_type'      => 'sleekode_marker',
					'posts_per_page' => -1,
					'post_status'    => 'any',
				)
			);

			$found = false;

			foreach ( $existing as $post ) {

				$lat = get_post_meta(
					$post->ID,
					'sleekode_latitude',
					true
				);

				$lng = get_post_meta(
					$post->ID,
					'sleekode_longitude',
					true
				);

				if (
					$post->post_title === $title &&
					$lat === $marker['lat'] &&
					$lng === $marker['lng']
				) {
					$found = true;
					break;
				}
			}

			if ( $found ) {
				$skipped_markers++;
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'   => 'sleekode_marker',
					'post_status' => 'publish',
					'post_title'  => $marker['title'],
				)
			);

			$imported_markers++;

			if (
				is_wp_error( $post_id ) ||
				! $post_id
			) {
				continue;
			}

			update_post_meta(
				$post_id,
				'sleekode_latitude',
				$marker['lat']
			);

			update_post_meta(
				$post_id,
				'sleekode_longitude',
				$marker['lng']
			);

			update_post_meta(
				$post_id,
				'sleekode_description',
				$marker['description']
			);

			update_post_meta(
				$post_id,
				'sleekode_link',
				$marker['link']
			);

			if (
				! empty(
					$marker['categories']
				)
			) {

				wp_set_object_terms(
					$post_id,
					$marker['categories'],
					'sleekode_category'
				);

			}
		}
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page' => 'sleekode-settings',
				'imported_categories' => $imported_categories,
				'skipped_categories'  => $skipped_categories,
				'imported_markers'    => $imported_markers,
				'skipped_markers'     => $skipped_markers,
			),
			admin_url( 'options-general.php' )
		)
	);

	exit;
}

add_action(
	'admin_post_sleekode_delete_all',
	'sleekode_delete_all_data'
);

function sleekode_delete_all_data() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die();
	}

	check_admin_referer( 'sleekode_delete_all' );

	$markers = get_posts(
		array(
			'post_type'      => 'sleekode_marker',
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'fields'         => 'ids',
		)
	);

	foreach ( $markers as $marker_id ) {

		wp_delete_post(
			$marker_id,
			true
		);

	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'sleekode_category',
			'hide_empty' => false,
		)
	);

	if ( ! is_wp_error( $terms ) ) {

		foreach ( $terms as $term ) {

			wp_delete_term(
				$term->term_id,
				'sleekode_category'
			);

		}

	}

	wp_safe_redirect(
		add_query_arg(
			'sleekode_deleted',
			'1',
			admin_url(
				'options-general.php?page=sleekode-settings'
			)
		)
	);

	exit;
}

add_action(
	'admin_post_sleekode_csv_template',
	'sleekode_csv_template'
);

function sleekode_csv_template() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die();
	}

	check_admin_referer(
		'sleekode_csv_template'
	);

	header(
		'Content-Type: text/csv; charset=UTF-8'
	);

	header(
		'Content-Disposition: attachment; filename="sleekode-template.csv"'
	);

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	$output = fopen(
		'php://output',
		'w'
	);

	// Excel対策
	fprintf(
		$output,
		chr(0xEF) .
		chr(0xBB) .
		chr(0xBF)
	);

	fputcsv(
		$output,
		array(
			'title',
			'lat',
			'lng',
			'description',
			'link',
			'category'
		)
	);

	fputcsv(
		$output,
		array(
			'Tokyo Station',
			'35.681236',
			'139.767125',
			'Tokyo gateway',
			'https://example.com',
			'station'
		)
	);

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	fclose( $output );

	exit;
}

add_action(
	'admin_post_sleekode_import_csv',
	'sleekode_import_csv'
);

function sleekode_import_csv() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die();
	}

	$imported_markers = 0;
	$skipped_markers = 0;
	$imported_categories = 0;

	check_admin_referer(
		'sleekode_import_csv'
	);

	if (
		empty(
			$_FILES['sleekode_csv_file']['tmp_name']
		)
	) {
		wp_die( 'No file uploaded.' );
	}

	$tmp_name = sanitize_text_field(
		wp_unslash(
			$_FILES['sleekode_csv_file']['tmp_name']
		)
	);

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	$handle = fopen(
		$tmp_name,
		'r'
	);

	if ( ! $handle ) {
		wp_die( 'Unable to read file.' );
	}

	$header = fgetcsv( $handle );

	while (
		( $row = fgetcsv( $handle ) ) !== false
	) {

		$title = sanitize_text_field(
			$row[0] ?? ''
		);

		$lat = $row[1] ?? '';

		$lng = $row[2] ?? '';

		$description = $row[3] ?? '';

		$link = $row[4] ?? '';

		$category_slug = sanitize_title(
			$row[5] ?? ''
		);

		if (
			empty( $title ) ||
			empty( $lat ) ||
			empty( $lng )
		) {
			continue;
		}

		if ( $category_slug ) {

			$term = term_exists(
				$category_slug,
				'sleekode_category'
			);

			if ( ! $term ) {

				$term = wp_insert_term(
					$category_slug,
					'sleekode_category',
					array(
						'slug' => $category_slug,
					)
				);

				if ( ! is_wp_error( $term ) ) {
					$imported_categories++;
				}

			}

		}

		$existing = get_posts(
			array(
				'post_type' => 'sleekode_marker',
				'post_status' => 'any',
				'posts_per_page' => -1,
			)
		);

		$found = false;

		foreach ( $existing as $post ) {

			$existing_lat = get_post_meta(
				$post->ID,
				'sleekode_latitude',
				true
			);

			$existing_lng = get_post_meta(
				$post->ID,
				'sleekode_longitude',
				true
			);

			if (
				$post->post_title === $title &&
				$existing_lat === $lat &&
				$existing_lng === $lng
			) {

				$found = true;

				break;

			}
		}

		if ( $found ) {
			$skipped_markers++;
			continue;
		}

		$post_id = wp_insert_post(
			array(
				'post_type' => 'sleekode_marker',
				'post_status' => 'publish',
				'post_title' => $title,
			)
		);

		$imported_markers++;

		if ( ! $post_id ) {
			continue;
		}

		update_post_meta(
			$post_id,
			'sleekode_latitude',
			$lat
		);

		update_post_meta(
			$post_id,
			'sleekode_longitude',
			$lng
		);

		update_post_meta(
			$post_id,
			'sleekode_description',
			$description
		);

		update_post_meta(
			$post_id,
			'sleekode_link',
			$link
		);

		if ( $category_slug ) {

			wp_set_object_terms(
				$post_id,
				array( $category_slug ),
				'sleekode_category'
			);

		}
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	fclose( $handle );

	wp_safe_redirect(
		add_query_arg(
			array(
				'csv_import' => 'success',
				'imported_markers' => $imported_markers,
				'skipped_markers' => $skipped_markers,
				'imported_categories' => $imported_categories,
			),
			admin_url(
				'options-general.php?page=sleekode-settings'
			)
		)
	);

	exit;
}