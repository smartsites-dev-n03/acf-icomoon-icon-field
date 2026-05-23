<?php
/**
 * Custom ACF field class for Icomoon Icon Field.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class acf_field_icomoon_icon extends acf_field {

	public function initialize() {
		$this->name     = 'icomoon_icon';
		$this->label    = __( 'Icomoon Icon Select', 'acf-icomoon-icon-field' );
		$this->category = 'choice';
		$this->defaults = array(
			'default_value' => '',
			'allow_null'    => 1,
		);
	}

	public function render_field_settings( $field ) {
		acf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Default Value', 'acf-icomoon-icon-field' ),
				'instructions' => __( 'Enter the default icon class (e.g. icon-home).', 'acf-icomoon-icon-field' ),
				'type'         => 'text',
				'name'         => 'default_value',
			)
		);

		acf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Allow Null?', 'acf-icomoon-icon-field' ),
				'instructions' => '',
				'type'         => 'true_false',
				'name'         => 'allow_null',
				'ui'           => 1,
			)
		);
	}

	public function render_field( $field ) {
		$settings   = get_option( 'acf_icon_field_data' );
		$icons      = ! empty( $settings['icons'] ) ? $settings['icons'] : array();
		$prefix     = ! empty( $settings['prefix'] ) ? $settings['prefix'] : 'icon-';
		$value      = ! empty( $field['value'] ) ? $field['value'] : '';
		$allow_null = (int) $field['allow_null'];

		// Derive display name from stored value
		$display_name  = '';
		$display_class = '';
		if ( $value ) {
			$display_class = $value;
			$display_name  = ( strpos( $value, $prefix ) === 0 )
				? substr( $value, strlen( $prefix ) )
				: $value;
		}

		$has_value   = ! empty( $value );
		$show_clear  = $allow_null && $has_value;
		$trigger_cls = $has_value ? 'acf-icomoon-trigger has-value' : 'acf-icomoon-trigger';
		?>
		<div class="acf-icomoon-picker-wrap"
			data-prefix="<?php echo esc_attr( $prefix ); ?>"
			data-allow-null="<?php echo esc_attr( $allow_null ); ?>">

			<input type="hidden"
				id="<?php echo esc_attr( $field['id'] ); ?>"
				name="<?php echo esc_attr( $field['name'] ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				class="acf-icomoon-value-input" />

			<div class="<?php echo esc_attr( $trigger_cls ); ?>">
				<div class="acf-icomoon-trigger-preview">
					<?php if ( $display_class ) : ?>
						<i class="<?php echo esc_attr( $display_class ); ?>"></i>
					<?php else : ?>
						<span class="acf-icomoon-empty-icon">&#9633;</span>
					<?php endif; ?>
				</div>

				<span class="acf-icomoon-trigger-text">
					<?php echo $display_name ? esc_html( $display_name ) : esc_html__( 'Select an Icon', 'acf-icomoon-icon-field' ); ?>
				</span>

				<span class="acf-icomoon-trigger-arrow">
					<svg width="10" height="6" viewBox="0 0 10 6" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</span>

				<button type="button"
					class="acf-icomoon-clear-btn"
					title="<?php esc_attr_e( 'Clear selection', 'acf-icomoon-icon-field' ); ?>"
					<?php echo $show_clear ? '' : 'style="display:none;"'; ?>>
					&times;
				</button>
			</div>

			<div class="acf-icomoon-panel" style="display:none;">
				<div class="acf-icomoon-panel-header">
					<input type="text"
						class="acf-icomoon-search-input"
						placeholder="<?php esc_attr_e( 'Search icons…', 'acf-icomoon-icon-field' ); ?>"
						autocomplete="off" />
					<span class="acf-icomoon-total-count">
						<?php printf( esc_html__( '%d icons', 'acf-icomoon-icon-field' ), count( $icons ) ); ?>
					</span>
				</div>

				<div class="acf-icomoon-grid">
					<?php if ( ! empty( $icons ) ) : ?>
						<?php foreach ( $icons as $icon ) :
							$full_class  = $prefix . $icon;
							$is_selected = ( $value === $full_class );
							?>
							<div class="acf-icomoon-grid-item<?php echo $is_selected ? ' is-selected' : ''; ?>"
								data-icon="<?php echo esc_attr( $full_class ); ?>"
								data-name="<?php echo esc_attr( $icon ); ?>"
								title="<?php echo esc_attr( $full_class ); ?>">
								<i class="<?php echo esc_attr( $full_class ); ?>"></i>
								<span><?php echo esc_html( $icon ); ?></span>
							</div>
						<?php endforeach; ?>
						<span class="acf-icomoon-no-results" style="display:none;">
							<?php esc_html_e( 'No icons match your search.', 'acf-icomoon-icon-field' ); ?>
						</span>
					<?php else : ?>
						<div class="acf-icomoon-empty-state">
							<?php
							printf(
								wp_kses(
									__( 'No icons configured. <a href="%s">Open Icomoon Settings</a> to import your JSON.', 'acf-icomoon-icon-field' ),
									array( 'a' => array( 'href' => array() ) )
								),
								esc_url( admin_url( 'edit.php?post_type=acf-field-group&page=acf-icomoon-settings' ) )
							);
							?>
						</div>
					<?php endif; ?>
				</div>

				<div class="acf-icomoon-panel-footer">
					<span class="acf-icomoon-visible-count"></span>
				</div>
			</div>
		</div>
		<?php
	}

	public function validate_value( $valid, $value, $field, $input ) {
		if ( empty( $value ) ) {
			return $valid;
		}

		$settings = get_option( 'acf_icon_field_data' );
		$icons    = ! empty( $settings['icons'] ) ? $settings['icons'] : array();
		$prefix   = ! empty( $settings['prefix'] ) ? $settings['prefix'] : 'icon-';

		$known = array_map( function( $icon ) use ( $prefix ) {
			return $prefix . $icon;
		}, $icons );

		if ( ! in_array( $value, $known, true ) ) {
			return __( 'Invalid icon selection.', 'acf-icomoon-icon-field' );
		}

		return $valid;
	}

	public function format_value( $value, $post_id, $field ) {
		if ( empty( $value ) ) {
			return '';
		}

		return sanitize_html_class( $value );
	}

	public function input_admin_enqueue_scripts() {
		$settings = get_option( 'acf_icon_field_data' );

		// Icomoon font stylesheet
		if ( ! empty( $settings['css_url'] ) ) {
			wp_enqueue_style(
				'acf-icomoon-font',
				$settings['css_url'],
				array(),
				null
			);
		}

		wp_enqueue_style(
			'acf-icomoon-input-css',
			ACF_ICOMOON_ICON_FIELD_URL . 'assets/css/input.css',
			array(),
			'1.1.0'
		);

		wp_enqueue_script(
			'acf-icomoon-input-js',
			ACF_ICOMOON_ICON_FIELD_URL . 'assets/js/input.js',
			array( 'jquery', 'acf-input' ),
			'1.1.0',
			true
		);
	}
}
