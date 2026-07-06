<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add field
 */
function sleekode_category_add_field() {
	?>

	<div class="form-field">
		<label for="sleekode_color">Color</label>

		<input
			type="color"
			name="sleekode_color"
			id="sleekode_color"
			value="#333333"
		>

		<?php
		wp_nonce_field(
			'sleekode_category_color',
			'sleekode_category_color_nonce'
		);
		?>
	</div>

	<?php
}

add_action(
	'sleekode_category_add_form_fields',
	'sleekode_category_add_field'
);

/**
 * Edit field
 */
function sleekode_category_edit_field($term) {

	$color = get_term_meta($term->term_id, 'sleekode_color', true);

	if (!$color) {
		$color = '#333333';
	}

	?>

	<tr class="form-field">

		<th scope="row">
			<label for="sleekode_color">Color</label>
		</th>

		<td>
			<input
				type="color"
				name="sleekode_color"
				id="sleekode_color"
				value="<?php echo esc_attr($color); ?>"
			>

			<?php
			wp_nonce_field(
				'sleekode_category_color',
				'sleekode_category_color_nonce'
			);
			?>

			<p class="description">
				Marker color used on the map.
			</p>
		</td>

	</tr>

	<?php
}

add_action(
	'sleekode_category_edit_form_fields',
	'sleekode_category_edit_field'
);

/**
 * Save
 */
function sleekode_save_category_color( $term_id ) {

	if (
		! isset(
			$_POST['sleekode_category_color_nonce']
		)
	) {
		return;
	}

	if (
		! wp_verify_nonce(
			sanitize_text_field(
				wp_unslash(
					$_POST['sleekode_category_color_nonce']
				)
			),
			'sleekode_category_color'
		)
	) {
		return;
	}

	if ( isset( $_POST['sleekode_color'] ) ) {

		update_term_meta(
			$term_id,
			'sleekode_color',
			sanitize_hex_color(
				wp_unslash(
					$_POST['sleekode_color']
				)
			)
		);

	}
}

add_action(
	'created_sleekode_category',
	'sleekode_save_category_color'
);

add_action(
	'edited_sleekode_category',
	'sleekode_save_category_color'
);

/**
 * Add columns
 */
function sleekode_category_columns($columns) {

	$new_columns = [];

	foreach ($columns as $key => $value) {

		$new_columns[$key] = $value;

		if ($key === 'name') {
			$new_columns['sleekode_color'] = 'Color';
		}
	}

	return $new_columns;
}

add_filter(
	'manage_edit-sleekode_category_columns',
	'sleekode_category_columns'
);

/**
 * Column content
 */
function sleekode_category_column_content($content, $column_name, $term_id) {

	if ($column_name === 'sleekode_color') {

		$color = get_term_meta(
			$term_id,
			'sleekode_color',
			true
		);

		if (!$color) {
			$color = '#333333';
		}

		$content = '
			<div style="
				display:flex;
				align-items:center;
				gap:10px;
			">
				<div style="
					width:20px;
					height:20px;
					border-radius:50%;
					background:' . esc_attr($color) . ';
					border:1px solid #ccc;
				"></div>

				<code>' . esc_html($color) . '</code>
			</div>
		';
	}

	return $content;
}

add_filter(
	'manage_sleekode_category_custom_column',
	'sleekode_category_column_content',
	10,
	3
);