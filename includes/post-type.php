<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sleekode_register_post_type() {

	register_post_type( 'sleekode_marker',
		array(
			'labels' => array(
				'name' => __( 'Sleekode Map Markers', 'sleekode-interactive-maps' ),
				'singular_name' => __( 'Marker', 'sleekode-interactive-maps' ),
			),
			'public' => true,
			'menu_icon' => 'dashicons-location',
			'supports' => array(
				'title',
				'thumbnail'
			),
			'show_in_rest' => true,
		)
	);

	register_taxonomy(
		'sleekode_category',
		'sleekode_marker',
		array(
			'labels' => array(
				'name' => __( 'Categories', 'sleekode-interactive-maps' ),
				'singular_name' => __( 'Category', 'sleekode-interactive-maps' ),
			),
			'public' => true,
			'hierarchical' => true,
			'show_in_rest' => true,
		)
	);

}

add_action( 'init', 'sleekode_register_post_type' );


/**
 * 管理一覧にカテゴリ列追加
 */
function sleekode_marker_columns( $columns ) {

	$new_columns = [];

	foreach ( $columns as $key => $value ) {

		$new_columns[$key] = $value;

		if ( $key === 'title' ) {

			$new_columns['sleekode_category'] = __( 'Category', 'sleekode-interactive-maps' );

		}

	}

	return $new_columns;

}

add_filter(
	'manage_sleekode_marker_posts_columns',
	'sleekode_marker_columns'
);

/**
 * カテゴリ列表示
 */
function sleekode_marker_column_content( $column, $post_id ) {

	if ( $column !== 'sleekode_category' ) {
		return;
	}

	$terms = get_the_terms(
		$post_id,
		'sleekode_category'
	);

	if (!$terms || is_wp_error( $terms )) {

		echo '—';
		return;

	}

	foreach ( $terms as $term ) {

		$color = get_term_meta(
			$term->term_id,
			'sleekode_color',
			true
		);

		?>

		<span
			style="
				display: inline-flex;
				align-items: center;
				gap: 6px;
				margin-right: 10px;
			"
		>
			<span
				style="
					width: 12px;
					height: 12px;
					border-radius: 50%;
					background: <?php echo esc_attr( $color ?: '#333' ); ?>;
					display: inline-block;
				"
			></span>

			<?php echo esc_html( $term->name ); ?>

		</span>

		<?php
	}

}

add_action(
	'manage_sleekode_marker_posts_custom_column',
	'sleekode_marker_column_content',
	10,
	2
);


/**
 * 管理一覧カテゴリフィルター
 */
function sleekode_category_filter() {

	global $typenow;

	if ( $typenow !== 'sleekode_marker' ) {
		return;
	}

	$taxonomy = 'sleekode_category';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin list table filter.
	$selected = isset( $_GET[ $taxonomy ] )
		? sanitize_text_field(
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin list table filter.
			wp_unslash( $_GET[ $taxonomy ] )
		)
		: '';

	$terms = get_terms(
		array(
			'taxonomy' => $taxonomy,
			'hide_empty' => false,
		)
	);

	if ( ! $terms || is_wp_error( $terms ) ) {
		return;
	}

	echo '<select name="' . esc_attr( $taxonomy ) . '">';

	echo '<option value="">' .
		esc_html__( 'All Categories', 'sleekode-interactive-maps' ) .
	'</option>';

	foreach ( $terms as $term ) {

		printf(
			'<option value="%s" %s>%s</option>',
			esc_attr( $term->slug ),
			selected( $selected, $term->slug, false ),
			esc_html( $term->name )
		);

	}

	echo '</select>';

}

add_action(
	'restrict_manage_posts',
	'sleekode_category_filter'
);