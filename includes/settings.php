<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menu
 */
function sleekode_settings_menu() {

	add_options_page(
		__( 'Sleekode Interactive Maps Settings', 'sleekode-interactive-maps' ),
		__( 'Sleekode Interactive Maps', 'sleekode-interactive-maps' ),
		'manage_options',
		'sleekode-settings',
		'sleekode_settings_page'
	);

}

add_action( 'admin_menu', 'sleekode_settings_menu' );

/**
 * Register setting
 */

/**
 * Sanitize checkbox value.
 *
 * @param mixed $value Checkbox value.
 * @return bool
 */
function sleekode_sanitize_checkbox( $value ) {
	return ! empty( $value );
}

function sleekode_register_settings() {

	register_setting(
		'sleekode_settings_group',
		'sleekode_map_height',
		array(
			'type' => 'integer',
			'sanitize_callback' => 'absint',
			'default' => 0,
		)
	);
	register_setting(
		'sleekode_settings_group',
		'sleekode_enable_cluster',
		array(
			'type' => 'boolean',
			'sanitize_callback' => 'sleekode_sanitize_checkbox',
			'default' => true,
		)
	);

}

add_action( 'admin_init', 'sleekode_register_settings' );

/**
 * Settings page
 */
function sleekode_settings_page() {

	$value = get_option( 'sleekode_map_height', 0 );

	?>

	<div class="wrap">

		<?php
		if (
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
			isset( $_GET['sleekode_deleted'] ) &&
			'1' === sanitize_text_field(
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
				wp_unslash( $_GET['sleekode_deleted'] )
			)
		) {
			?>
			<div class="notice notice-success is-dismissible">
				<p>
					<?php esc_html_e(
						'All Sleekode Map data has been deleted.',
						'sleekode-interactive-maps'
					); ?>
				</p>
			</div>
			<?php
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
		if ( isset( $_GET['imported_markers'] ) ) {
			?>
			<div class="notice notice-success is-dismissible">
				<p>
					<?php
					printf(
						/* translators: 1: imported categories, 2: skipped categories, 3: imported markers, 4: skipped markers */
						esc_html__(
							'Import completed. Categories: %1$d imported, %2$d skipped. Markers: %3$d imported, %4$d skipped.',
							'sleekode-interactive-maps'
						),
						absint(
							// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
							$_GET['imported_categories'] ?? 0
						),
						absint(
							// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
							$_GET['skipped_categories'] ?? 0
						),
						absint(
							// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
							$_GET['imported_markers'] ?? 0
						),
						absint(
							// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
							$_GET['skipped_markers'] ?? 0
						)
					);
					?>
				</p>
			</div>
			<?php
		}

		if (
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
			isset( $_GET['csv_import'] ) &&
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
			'success' === $_GET['csv_import']
		) {
			?>
		<div class="notice notice-success is-dismissible">
			<p>

				<?php
				printf(
					/* translators: 1: imported markers, 2: skipped markers, 3: created categories */
					esc_html__(
						'CSV import completed. %1$d markers imported, %2$d markers skipped, %3$d categories created.',
						'sleekode-interactive-maps'
					),
					absint(
						// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
						$_GET['imported_markers'] ?? 0
					),
					absint(
						// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
						$_GET['skipped_markers'] ?? 0
					),
					absint(
						// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice parameter.
						$_GET['imported_categories'] ?? 0
					)
				);
				?>

			</p>
		</div>
		<?php
		}
		?>

		<h1>
			<?php esc_html_e( 'Sleekode Interactive Maps Settings', 'sleekode-interactive-maps' ); ?>
		</h1>

		<form method="post" action="options.php">

			<?php
				settings_fields( 'sleekode_settings_group' );
			?>

			<table class="form-table">
				<tr>
					<th scope="row">
						<?php esc_html_e( 'Map Height', 'sleekode-interactive-maps' ); ?>
					</th>
					<td>

						<input
							type="number"
							name="sleekode_map_height"
							value="<?php echo esc_attr( $value ); ?>"
							min="0"
							step="1"
						>

						<p class="description">
							<?php esc_html_e( '0 = 100vh (fullscreen)', 'sleekode-interactive-maps' ); ?><br>
							<?php esc_html_e( 'Example: 600 = 600px', 'sleekode-interactive-maps' ); ?>
						</p>

					</td>
				</tr>
				<tr>
					<th scope="row">
						<?php esc_html_e( 'Enable Marker Clustering', 'sleekode-interactive-maps' ); ?>
					</th>
					<td>
						<label>
							<input
								type="checkbox"
								name="sleekode_enable_cluster"
								value="1"
								<?php
									checked(
										get_option(
											'sleekode_enable_cluster',
											true
										),
										true
									);
								?>
							>
							<?php esc_html_e( 'Enable cluster grouping', 'sleekode-interactive-maps' ); ?>
						</label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Data Management', 'sleekode-interactive-maps' ); ?></h2>

		<p>
			<?php esc_html_e(
				'Export or import all Sleekode Map categories and markers.',
				'sleekode-interactive-maps'
			); ?>
		</p>

		<p>
			<a
				href="<?php echo esc_url(
					wp_nonce_url(
						admin_url( 'admin-post.php?action=sleekode_export' ),
						'sleekode_export'
					)
				); ?>"
				class="button button-primary"
			>
				<?php esc_html_e( 'Export JSON', 'sleekode-interactive-maps' ); ?>
			</a>
		</p>

		<form
			method="post"
			enctype="multipart/form-data"
			action="<?php echo esc_url(
				admin_url( 'admin-post.php' )
			); ?>"
		>
			<?php wp_nonce_field( 'sleekode_import' ); ?>

			<input
				type="hidden"
				name="action"
				value="sleekode_import"
			>

			<input
				type="file"
				name="sleekode_import_file"
				accept=".json"
				required
			>

			<?php submit_button(
				__( 'Import JSON', 'sleekode-interactive-maps' ),
				'secondary',
				'submit',
				false
			); ?>
		</form>

		<h3><?php esc_html_e( 'Import CSV', 'sleekode-interactive-maps' ); ?></h3>

		<form
			method="post"
			enctype="multipart/form-data"
			action="<?php echo esc_url(
				admin_url( 'admin-post.php' )
			); ?>"
		>

			<?php wp_nonce_field( 'sleekode_import_csv' ); ?>

			<input
				type="hidden"
				name="action"
				value="sleekode_import_csv"
			>

			<input
				type="file"
				name="sleekode_csv_file"
				accept=".csv"
				required
			>

			<?php submit_button(
				__( 'Import CSV', 'sleekode-interactive-maps' ),
				'secondary',
				'submit',
				false
			); ?>

		</form>

		<h3><?php esc_html_e( 'CSV Template Download', 'sleekode-interactive-maps' ); ?></h3>

		<p>
			<a
				href="<?php echo esc_url(
					wp_nonce_url(
						admin_url(
							'admin-post.php?action=sleekode_csv_template'
						),
						'sleekode_csv_template'
					)
				); ?>"
				class="button"
			>
				<?php esc_html_e(
					'Download CSV Template',
					'sleekode-interactive-maps'
				); ?>
			</a>
		</p>

		<h2><?php esc_html_e( 'Danger Zone', 'sleekode-interactive-maps' ); ?></h2>

		<p>
			<?php esc_html_e(
				'Delete all markers and categories created by Sleekode.',
				'sleekode-interactive-maps'
			); ?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">

			<?php wp_nonce_field( 'sleekode_delete_all' ); ?>

			<input
				type="hidden"
				name="action"
				value="sleekode_delete_all"
			>

			<input
				type="submit"
				class="button button-secondary"
				style="color:#b32d2e; border-color:#b32d2e;"
				value="<?php esc_attr_e(
					'Delete All Data',
					'sleekode-interactive-maps'
				); ?>"
				onclick="return confirm('<?php echo esc_js(
					__(
						'This action cannot be undone. Delete all markers and categories?',
						'sleekode-interactive-maps'
					)
				); ?>');"
			/>

		</form>

	</div>
	<?php
}