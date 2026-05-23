<?php
/**
 * Settings page manager for ACF Icomoon Icon Field addon.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// -----------------------------------------------------------------
// Admin menu
// -----------------------------------------------------------------

add_action( 'admin_menu', 'acf_icomoon_settings_menu', 20 );
function acf_icomoon_settings_menu() {
	add_submenu_page(
		'edit.php?post_type=acf-field-group',
		__( 'Icomoon Icon Settings', 'acf-icomoon-icon-field' ),
		__( 'Icomoon Settings', 'acf-icomoon-icon-field' ),
		'manage_options',
		'acf-icomoon-settings',
		'acf_icomoon_render_settings_page'
	);
}

// -----------------------------------------------------------------
// Enqueue assets — settings page only
// -----------------------------------------------------------------

add_action( 'admin_enqueue_scripts', 'acf_icomoon_settings_page_enqueue' );
function acf_icomoon_settings_page_enqueue( string $hook ) {
	if ( false === strpos( $hook, 'acf-icomoon-settings' ) ) {
		return;
	}

	// Icomoon icon font (so the gallery preview renders correctly)
	$settings = get_option( 'acf_icon_field_data' );
	if ( ! empty( $settings['css_url'] ) ) {
		wp_enqueue_style( 'acf-icomoon-settings-font', $settings['css_url'], array(), null );
	}

	wp_enqueue_style(
		'acf-icomoon-settings-css',
		ACF_ICOMOON_ICON_FIELD_URL . 'assets/css/settings.css',
		array(),
		'1.1.0'
	);

	wp_enqueue_script(
		'acf-icomoon-settings-js',
		ACF_ICOMOON_ICON_FIELD_URL . 'assets/js/settings.js',
		array(),
		'1.1.0',
		true
	);
}

// -----------------------------------------------------------------
// Save handler
// -----------------------------------------------------------------

add_action( 'admin_init', 'acf_icomoon_save_settings' );
function acf_icomoon_save_settings() {
	if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		return;
	}

	if ( ! isset( $_POST['acf_icomoon_settings_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( $_POST['acf_icomoon_settings_nonce'] ), 'acf_icomoon_save' )
	) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to perform this action.', 'acf-icomoon-icon-field' ) );
	}

	$json_path = sanitize_text_field( wp_unslash( $_POST['json_path'] ?? '' ) );
	$css_path  = sanitize_text_field( wp_unslash( $_POST['css_path'] ?? '' ) );

	$css_url = acf_icomoon_resolve_path_to_url( $css_path );
	$errors  = array();
	$icons   = array();
	$prefix  = 'icon-';

	// ---- Locate and read the JSON file ----
	$resolved_json_path = acf_icomoon_resolve_url_to_path( $json_path );
	$json_content       = '';

	if ( file_exists( $resolved_json_path ) ) {

		if ( ! acf_icomoon_is_safe_path( $resolved_json_path ) ) {
			$errors[] = __( 'The JSON file path must be located within the WordPress installation directory.', 'acf-icomoon-icon-field' );
		} else {
			$max_bytes = 2 * 1024 * 1024;
			if ( filesize( $resolved_json_path ) > $max_bytes ) {
				$errors[] = __( 'The JSON file exceeds the 2 MB size limit.', 'acf-icomoon-icon-field' );
			} else {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$json_content = file_get_contents( $resolved_json_path );
				if ( false === $json_content ) {
					$errors[]     = __( 'Could not read the JSON file.', 'acf-icomoon-icon-field' );
					$json_content = '';
				}
			}
		}
	} elseif ( preg_match( '/^https?:\/\//', $json_path ) ) {

		if ( ! acf_icomoon_is_safe_url( $json_path ) ) {
			$errors[] = __( 'The JSON URL is not permitted (private network addresses are blocked).', 'acf-icomoon-icon-field' );
		} else {
			$response = wp_remote_get(
				$json_path,
				array(
					'timeout'             => 10,
					'limit_response_size' => 2 * 1024 * 1024,
				)
			);

			if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				$errors[] = __( 'Could not fetch the JSON file from the provided URL.', 'acf-icomoon-icon-field' );
			} else {
				$json_content = wp_remote_retrieve_body( $response );
			}
		}
	} else {
		$errors[] = sprintf(
			/* translators: %s: resolved filesystem path */
			__( 'JSON file not found at path: %s', 'acf-icomoon-icon-field' ),
			$resolved_json_path
		);
	}

	// ---- Parse JSON ----
	if ( '' !== $json_content ) {
		$data = json_decode( $json_content, true );

		if ( JSON_ERROR_NONE !== json_last_error() ) {
			$errors[] = __( 'Failed to parse the JSON file. Please ensure it is valid JSON.', 'acf-icomoon-icon-field' );
		} else {
			if ( isset( $data['preferences']['fontPref']['prefix'] ) ) {
				$prefix = sanitize_text_field( $data['preferences']['fontPref']['prefix'] );
			}

			if ( ! empty( $data['icons'] ) && is_array( $data['icons'] ) ) {
				foreach ( $data['icons'] as $icon ) {
					if ( isset( $icon['properties']['name'] ) ) {
						$icons[] = sanitize_text_field( $icon['properties']['name'] );
					}
				}
			}

			if ( empty( $icons ) ) {
				$errors[] = __( 'No icons found in the Icomoon JSON file.', 'acf-icomoon-icon-field' );
			}
		}
	}

	// ---- Persist or surface errors ----
	if ( ! empty( $errors ) ) {
		set_transient( 'acf_icomoon_settings_errors', $errors, 30 );
		set_transient(
			'acf_icomoon_settings_temp',
			array(
				'json_path' => $json_path,
				'css_path'  => $css_path,
			),
			30
		);
	} else {
		update_option(
			'acf_icon_field_data',
			array(
				'json_path' => $json_path,
				'css_path'  => $css_path,
				'css_url'   => $css_url,
				'prefix'    => $prefix,
				'icons'     => $icons,
			)
		);
		delete_transient( 'acf_icomoon_settings_temp' );
		set_transient( 'acf_icomoon_settings_success', true, 30 );
	}

	wp_safe_redirect( admin_url( 'edit.php?post_type=acf-field-group&page=acf-icomoon-settings' ) );
	exit;
}

// -----------------------------------------------------------------
// Render settings page
// -----------------------------------------------------------------

function acf_icomoon_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$success_notice = get_transient( 'acf_icomoon_settings_success' );
	$error_notices  = get_transient( 'acf_icomoon_settings_errors' );
	$temp_values    = get_transient( 'acf_icomoon_settings_temp' );

	delete_transient( 'acf_icomoon_settings_success' );
	delete_transient( 'acf_icomoon_settings_errors' );
	delete_transient( 'acf_icomoon_settings_temp' );

	$stored = get_option( 'acf_icon_field_data', array() );

	$json_path = isset( $temp_values['json_path'] ) ? $temp_values['json_path']
		: ( $stored['json_path'] ?? '' );

	$css_path = isset( $temp_values['css_path'] ) ? $temp_values['css_path']
		: ( $stored['css_path'] ?? '' );

	$prefix     = $stored['prefix'] ?? 'icon-';
	$icons      = $stored['icons']  ?? array();
	$icon_count = count( $icons );
	?>
	<div class="acf-icomoon-settings-wrap">

		<!-- ===== Hero Header ===== -->
		<div class="acf-icomoon-hero">
			<div class="acf-icomoon-hero-left">
				<div class="acf-icomoon-hero-logo">
					<span class="dashicons dashicons-art"></span>
				</div>
				<div class="acf-icomoon-hero-text">
					<h1><?php esc_html_e( 'Icomoon Icon Field', 'acf-icomoon-icon-field' ); ?></h1>
					<p><?php esc_html_e( 'ACF addon — visual icon picker powered by your Icomoon font package', 'acf-icomoon-icon-field' ); ?></p>
				</div>
			</div>
			<div class="acf-icomoon-hero-right">
				<span class="acf-icomoon-badge acf-icomoon-badge-version">v1.1.0</span>
				<?php if ( $icon_count > 0 ) : ?>
					<span class="acf-icomoon-badge acf-icomoon-badge-success">
						<span class="dashicons dashicons-yes-alt"></span>
						<?php
						printf(
							esc_html(
								/* translators: %d: number of icons */
								_n( '%d icon active', '%d icons active', $icon_count, 'acf-icomoon-icon-field' )
							),
							$icon_count
						);
						?>
					</span>
				<?php else : ?>
					<span class="acf-icomoon-badge acf-icomoon-badge-warning">
						<span class="dashicons dashicons-warning"></span>
						<?php esc_html_e( 'Not configured', 'acf-icomoon-icon-field' ); ?>
					</span>
				<?php endif; ?>
			</div>
		</div><!-- /hero -->

		<!-- ===== Content ===== -->
		<div class="acf-icomoon-content">

			<?php if ( $success_notice ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Settings saved — Icomoon icons imported successfully!', 'acf-icomoon-icon-field' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $error_notices ) ) : ?>
				<div class="notice notice-error is-dismissible">
					<?php foreach ( $error_notices as $error ) : ?>
						<p><?php echo esc_html( $error ); ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<!-- ===== Two-column layout ===== -->
			<div class="acf-icomoon-layout">

				<!-- Primary column: configuration form -->
				<div class="acf-icomoon-primary">
					<div class="acf-icomoon-card">
						<div class="acf-icomoon-card-header">
							<h2>
								<span class="dashicons dashicons-admin-settings"></span>
								<?php esc_html_e( 'Font Configuration', 'acf-icomoon-icon-field' ); ?>
							</h2>
						</div>
						<div class="acf-icomoon-card-body">
							<form method="post" action="">
								<?php wp_nonce_field( 'acf_icomoon_save', 'acf_icomoon_settings_nonce' ); ?>

								<div class="acf-icomoon-field-group">
									<div class="acf-icomoon-field">
										<label for="json_path">
											<?php esc_html_e( 'Icomoon JSON File Path or URL', 'acf-icomoon-icon-field' ); ?>
											<span class="required">*</span>
										</label>
										<input type="text"
											id="json_path"
											name="json_path"
											value="<?php echo esc_attr( $json_path ); ?>"
											placeholder="/wp-content/themes/your-theme/vendors/icomoon/selection.json"
											required />
										<p class="acf-icomoon-field-desc">
											<?php esc_html_e( 'Server path or HTTPS URL pointing to', 'acf-icomoon-icon-field' ); ?>
											<code>selection.json</code>.
										</p>
									</div>

									<div class="acf-icomoon-field">
										<label for="css_path">
											<?php esc_html_e( 'Icomoon CSS File Path or URL', 'acf-icomoon-icon-field' ); ?>
											<span class="required">*</span>
										</label>
										<input type="text"
											id="css_path"
											name="css_path"
											value="<?php echo esc_attr( $css_path ); ?>"
											placeholder="/wp-content/themes/your-theme/vendors/icomoon/style.css"
											required />
										<p class="acf-icomoon-field-desc">
											<?php esc_html_e( 'Server path or HTTPS URL pointing to', 'acf-icomoon-icon-field' ); ?>
											<code>style.css</code>.
											<?php esc_html_e( 'The plugin enqueues this file on admin screens only — add it to your theme for frontend output.', 'acf-icomoon-icon-field' ); ?>
										</p>
									</div>
								</div><!-- /field-group -->

								<div class="acf-icomoon-form-footer">
									<button type="submit" class="acf-icomoon-btn-primary">
										<span class="dashicons dashicons-update"></span>
										<?php esc_html_e( 'Import & Save', 'acf-icomoon-icon-field' ); ?>
									</button>
								</div>
							</form>
						</div><!-- /card-body -->
					</div><!-- /card -->
				</div><!-- /primary -->

				<!-- Sidebar -->
				<div class="acf-icomoon-sidebar">

					<?php if ( $icon_count > 0 ) : ?>
						<!-- Stats card -->
						<div class="acf-icomoon-card">
							<div class="acf-icomoon-card-header">
								<h2>
									<span class="dashicons dashicons-chart-pie"></span>
									<?php esc_html_e( 'Status', 'acf-icomoon-icon-field' ); ?>
								</h2>
							</div>
							<div class="acf-icomoon-stats-grid">
								<div class="acf-icomoon-stat">
									<span class="acf-icomoon-stat-num"><?php echo esc_html( $icon_count ); ?></span>
									<span class="acf-icomoon-stat-label"><?php esc_html_e( 'Icons', 'acf-icomoon-icon-field' ); ?></span>
								</div>
								<div class="acf-icomoon-stat">
									<span class="acf-icomoon-stat-num"><?php echo esc_html( $prefix ); ?></span>
									<span class="acf-icomoon-stat-label"><?php esc_html_e( 'Prefix', 'acf-icomoon-icon-field' ); ?></span>
								</div>
							</div>
						</div>
					<?php endif; ?>

					<!-- How it works card -->
					<div class="acf-icomoon-card">
						<div class="acf-icomoon-card-header">
							<h2>
								<span class="dashicons dashicons-editor-help"></span>
								<?php esc_html_e( 'How It Works', 'acf-icomoon-icon-field' ); ?>
							</h2>
						</div>
						<div class="acf-icomoon-card-body">
							<ol class="acf-icomoon-steps">
								<li>
									<?php
									printf(
										wp_kses(
											__( 'Export your icon set from <a href="https://icomoon.io/app" target="_blank" rel="noopener">icomoon.io</a>', 'acf-icomoon-icon-field' ),
											array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) )
										)
									);
									?>
								</li>
								<li>
									<?php
									printf(
										wp_kses(
											__( 'Upload the exported folder to your theme, e.g. <code>vendors/icomoon/</code>', 'acf-icomoon-icon-field' ),
											array( 'code' => array() )
										)
									);
									?>
								</li>
								<li><?php esc_html_e( 'Enter the paths to selection.json and style.css above', 'acf-icomoon-icon-field' ); ?></li>
								<li>
									<?php
									printf(
										wp_kses(
											__( 'Click <strong>Import &amp; Save</strong>', 'acf-icomoon-icon-field' ),
											array( 'strong' => array() )
										)
									);
									?>
								</li>
								<li>
									<?php
									printf(
										wp_kses(
											__( 'Add an <strong>Icomoon Icon Select</strong> field in any ACF field group', 'acf-icomoon-icon-field' ),
											array( 'strong' => array() )
										)
									);
									?>
								</li>
							</ol>
						</div>
					</div><!-- /card -->

				</div><!-- /sidebar -->
			</div><!-- /layout -->

			<?php if ( ! empty( $icons ) ) : ?>
				<!-- ===== Icon Gallery ===== -->
				<div class="acf-icomoon-card acf-icomoon-gallery-card">
					<div class="acf-icomoon-card-header">
						<h2>
							<span class="dashicons dashicons-grid-view"></span>
							<?php
							printf(
								esc_html(
									_n( 'Icon Gallery (%d icon)', 'Icon Gallery (%d icons)', $icon_count, 'acf-icomoon-icon-field' )
								),
								$icon_count
							);
							?>
						</h2>
						<div class="acf-icomoon-gallery-toolbar">
							<div class="acf-icomoon-search-box">
								<span class="dashicons dashicons-search"></span>
								<input type="text"
									id="acf-ico-search"
									placeholder="<?php esc_attr_e( 'Search icons…', 'acf-icomoon-icon-field' ); ?>"
									autocomplete="off" />
								<button type="button"
									id="acf-ico-search-clear"
									class="acf-icomoon-search-clear"
									title="<?php esc_attr_e( 'Clear search', 'acf-icomoon-icon-field' ); ?>">&times;</button>
							</div>
							<span class="acf-icomoon-result-count" id="acf-ico-count">
								<?php echo esc_html( $icon_count ); ?> <?php esc_html_e( 'icons', 'acf-icomoon-icon-field' ); ?>
							</span>
						</div>
					</div><!-- /card-header -->

					<div class="acf-icomoon-card-body acf-icomoon-gallery-body">
						<div class="acf-icomoon-gallery-grid" id="acf-ico-grid">
							<?php foreach ( $icons as $icon ) :
								$full_class = $prefix . $icon;
								?>
								<div class="acf-icomoon-gallery-item"
									data-name="<?php echo esc_attr( $icon ); ?>"
									data-copy="<?php echo esc_attr( $full_class ); ?>"
									title="<?php echo esc_attr( $full_class ); ?>"
									role="button"
									tabindex="0">
									<div class="acf-icomoon-gallery-icon">
										<i class="<?php echo esc_attr( $full_class ); ?>"></i>
									</div>
									<span class="acf-icomoon-gallery-name"><?php echo esc_html( $icon ); ?></span>
									<code class="acf-icomoon-gallery-class"><?php echo esc_html( $full_class ); ?></code>
								</div>
							<?php endforeach; ?>
						</div><!-- /gallery-grid -->

						<div class="acf-icomoon-no-results" id="acf-ico-no-results" style="display:none">
							<span class="dashicons dashicons-search"></span>
							<p><?php esc_html_e( 'No icons match your search.', 'acf-icomoon-icon-field' ); ?></p>
						</div>
					</div><!-- /card-body -->
				</div><!-- /gallery-card -->
			<?php endif; ?>

		</div><!-- /content -->
	</div><!-- /settings-wrap -->

	<!-- Toast notification -->
	<div class="acf-icomoon-toast" id="acf-ico-toast" role="status" aria-live="polite">
		<span class="dashicons dashicons-yes"></span>
	</div>
	<?php
}
