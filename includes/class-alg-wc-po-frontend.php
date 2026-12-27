<?php
/**
 * Price Offers for WooCommerce - Frontend Class
 *
 * @version 3.6.0
 * @since   1.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_Frontend' ) ) :

class Alg_WC_PO_Frontend {

	/**
	 * Constructor.
	 *
	 * @version 3.6.0
	 * @since   1.0.0
	 *
	 * @todo    (feature) AJAX form
	 */
	function __construct() {

		// Buttons
		$this->add_offer_price_buttons();

		// Form
		add_action( 'wp_footer', array( $this, 'add_offer_price_form' ) );

		// Scripts
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

		// Language shortcodes
		add_shortcode( 'alg_wc_price_offerings_translate', array( $this, 'language_shortcode' ) );
		add_shortcode( 'alg_wc_price_offers_translate',    array( $this, 'language_shortcode' ) );

		// Button shortcode
		add_shortcode( 'alg_wc_price_offers_button', array( $this, 'button_shortcode' ) );

		// Form shortcode: the form in the page, without a popup
		add_shortcode( 'alg_wc_price_offers_form', array( $this, 'form_shortcode' ) );

		// Frontend loaded
		do_action( 'alg_wc_price_offerings_frontend_loaded', $this );

	}

	/**
	 * add_offer_price_buttons.
	 *
	 * @version 3.5.0
	 * @since   3.5.0
	 *
	 * @todo    (feature) multiple positions (e.g., on a single product page)?
	 */
	function add_offer_price_buttons() {
		// Button: Options
		$position_options = get_option( 'alg_wc_price_offerings_button', array() );
		$position_options = array_merge( array(
			'position_single_hook'       => 'woocommerce_single_product_summary',
			'position_single_priority'   => 31,
			'position_archives_hook'     => 'disable',
			'position_archives_priority' => 9,
			'position_custom_hook'       => '',
			'position_custom_priority'   => '',
		), $position_options );

		// Button: Single product page
		if ( 'disable' != $position_options['position_single_hook'] ) {
			add_action(
				$position_options['position_single_hook'],
				array( $this, 'add_offer_price_button' ),
				$position_options['position_single_priority']
			);
		}

		// Button: Archives
		if ( 'disable' != $position_options['position_archives_hook'] ) {
			add_action(
				$position_options['position_archives_hook'],
				array( $this, 'add_offer_price_button' ),
				$position_options['position_archives_priority']
			);
		}

		// Button: Custom position(s)
		if ( ! empty( $position_options['position_custom_hook'] ) ) {
			$position_options['position_custom_hook']     = array_filter(
				array_map(
					'trim',
					explode( '|', $position_options['position_custom_hook'] )
				)
			);
			$position_options['position_custom_priority'] = array_map(
				'trim',
				explode( '|', $position_options['position_custom_priority'] )
			);
			foreach ( $position_options['position_custom_hook'] as $i => $custom_hook ) {
				$priority = (
					isset( $position_options['position_custom_priority'][ $i ] ) ?
					intval( $position_options['position_custom_priority'][ $i ] ) :
					10
				);
				add_action(
					$custom_hook,
					array( $this, 'add_offer_price_button' ),
					$priority
				);
			}
		}
	}

	/**
	 * button_shortcode.
	 *
	 * @version 3.5.0
	 * @since   2.2.4
	 */
	function button_shortcode( $atts, $content = '' ) {
		ob_start();
		$this->add_offer_price_button();
		$button = ob_get_clean();

		$allowed_html = wp_kses_allowed_html( 'post' );
		$allowed_html['button']['alg_wc_price_offerings_data'] = true;

		return wp_kses( $button, $allowed_html );
	}

	/**
	 * form_shortcode.
	 *
	 * E.g.: `[alg_wc_price_offers_form]` or `[alg_wc_price_offers_form product_id="123"]`
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function form_shortcode( $atts, $content = '' ) {
		static $number = 0;

		$atts       = shortcode_atts( array( 'product_id' => 0 ), $atts, 'alg_wc_price_offers_form' );
		$product_id = ( (int) $atts['product_id'] ? (int) $atts['product_id'] : get_the_ID() );

		if (
			! wc_get_product( $product_id ) ||
			! $this->is_offer_allowed( $product_id ) ||
			! apply_filters( 'alg_wc_po_show_offer_price_button', true, $product_id )
		) {
			return '';
		}

		$number++;
		ob_start();
		$this->output_form( array(
			'suffix' => '-' . $number,
			'data'   => $this->get_data_array( $product_id ),
		) );
		return ob_get_clean();
	}

	/**
	 * language_shortcode.
	 *
	 * @version 3.4.3
	 * @since   1.0.0
	 */
	function language_shortcode( $atts, $content = '' ) {

		// E.g.: `[alg_wc_price_offers_translate lang="EN,DE" lang_text="Text for EN & DE" not_lang_text="Text for other languages"]`
		if (
			isset( $atts['lang_text'], $atts['not_lang_text'] ) &&
			! empty( $atts['lang'] )
		) {
			return (
				(
					! defined( 'ICL_LANGUAGE_CODE' ) ||
					! in_array(
						strtolower( ICL_LANGUAGE_CODE ),
						array_map( 'trim', explode( ',', strtolower( $atts['lang'] ) ) )
					)
				) ?
				wp_kses_post( $atts['not_lang_text'] ) :
				wp_kses_post( $atts['lang_text'] )
			);
		}

		// E.g.: `[alg_wc_price_offers_translate lang="EN,DE"]Text for EN & DE[/alg_wc_price_offers_translate][alg_wc_price_offers_translate not_lang="EN,DE"]Text for other languages[/alg_wc_price_offers_translate]`
		return (
			(
				(
					! empty( $atts['lang'] ) &&
					(
						! defined( 'ICL_LANGUAGE_CODE' ) ||
						! in_array(
							strtolower( ICL_LANGUAGE_CODE ),
							array_map( 'trim', explode( ',', strtolower( $atts['lang'] ) ) )
						)
					)
				) ||
				(
					! empty( $atts['not_lang'] ) &&
					(
						defined( 'ICL_LANGUAGE_CODE' ) &&
						in_array(
							strtolower( ICL_LANGUAGE_CODE ),
							array_map( 'trim', explode( ',', strtolower( $atts['not_lang'] ) ) )
						)
					)
				)
			) ?
			'' :
			wp_kses_post( $content )
		);

	}

	/**
	 * get_styling.
	 *
	 * @version 3.5.0
	 * @since   1.0.0
	 */
	function get_styling() {

		$styling_options = get_option( 'alg_wc_price_offerings_styling', array() );
		$styling_options = array_merge( array(
			'form_content_width'     => '80%',
			'form_header_back_color' => '#3d9cd2',
			'form_header_text_color' => '#ffffff',
			'form_footer_back_color' => '#3d9cd2',
			'form_footer_text_color' => '#ffffff',
		), $styling_options );

		ob_start();
		?>
		.alg-wc-price-offerings-modal-content {
			width: <?php echo esc_attr( $styling_options['form_content_width'] ); ?>;
		}
		.alg-wc-price-offerings-modal-header {
			background-color: <?php echo esc_attr( $styling_options['form_header_back_color'] ); ?>;
			color: <?php echo esc_attr( $styling_options['form_header_text_color'] ); ?>;
		}
		.alg-wc-price-offerings-modal-header h1,
		.alg-wc-price-offerings-modal-header h2,
		.alg-wc-price-offerings-modal-header h3,
		.alg-wc-price-offerings-modal-header h4,
		.alg-wc-price-offerings-modal-header h5,
		.alg-wc-price-offerings-modal-header h6 {
			color: <?php echo esc_attr( $styling_options['form_header_text_color'] ); ?>;
		}
		.alg-wc-price-offerings-modal-footer {
			background-color: <?php echo esc_attr( $styling_options['form_footer_back_color'] ); ?>;
			color: <?php echo esc_attr( $styling_options['form_footer_text_color'] ); ?>;
		}
		.alg-wc-price-offerings-modal-footer h1,
		.alg-wc-price-offerings-modal-footer h2,
		.alg-wc-price-offerings-modal-footer h3,
		.alg-wc-price-offerings-modal-footer h4,
		.alg-wc-price-offerings-modal-footer h5,
		.alg-wc-price-offerings-modal-footer h6 {
			color: <?php echo esc_attr( $styling_options['form_footer_text_color'] ); ?>;
		}
		<?php
		return ob_get_clean();
	}

	/**
	 * enqueue_scripts.
	 *
	 * @version 3.6.1
	 * @since   1.0.0
	 *
	 * @see     https://www.w3schools.com/howto/howto_css_modals.asp
	 *
	 * @todo    (dev) enqueue only if really needed
	 */
	function enqueue_scripts() {

		$min_suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min' );

		wp_enqueue_style(
			'alg-wc-price-offerings',
			alg_wc_po()->plugin_url() . '/assets/css/alg-wc-po' . $min_suffix . '.css',
			array(),
			alg_wc_po()->version
		);

		wp_add_inline_style(
			'alg-wc-price-offerings',
			$this->get_styling()
		);

		wp_enqueue_script(
			'alg-wc-price-offerings',
			alg_wc_po()->plugin_url() . '/assets/js/alg-wc-po' . $min_suffix . '.js',
			array( 'jquery' ),
			alg_wc_po()->version,
			true
		);

		wp_localize_script(
			'alg-wc-price-offerings',
			'alg_wc_po_object',
			array(
				'choose_options' => alg_wc_po()->core->actions->get_missing_options_message(),
			)
		);

		// reCAPTCHA
		if ( alg_wc_po()->core->is_recaptcha_enabled() ) {

			wp_enqueue_script(
				'alg-wc-price-offerings-google-recaptcha-v2',
				'https://www.google.com/recaptcha/api.js',
				array(),
				alg_wc_po()->version,
				false
			);

			wp_enqueue_script(
				'alg-wc-price-offerings-recaptcha',
				alg_wc_po()->plugin_url() . '/assets/js/alg-wc-po-recaptcha' . $min_suffix . '.js',
				array( 'jquery' ),
				alg_wc_po()->version,
				true
			);

			$form_options = get_option( 'alg_wc_price_offerings_form', array() );
			$form_options = array_merge( array(
				'recaptcha_error_msg' => __( 'reCAPTCHA check failed.', 'price-offerings-for-woocommerce' ),
			), $form_options );
			wp_localize_script(
				'alg-wc-price-offerings-recaptcha',
				'alg_wc_po_recaptcha_object',
				array(
					'ajax_url'  => admin_url( 'admin-ajax.php' ),
					'error_msg' => esc_html( $form_options['recaptcha_error_msg'] ),
				)
			);

		}

	}

	/**
	 * get_form_options.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 *
	 * @todo    (dev) `recaptcha`: remove `wrapper`?
	 * @todo    (dev) code refactoring: fields (quantity, customer_email, customer_name, etc.): add `Alg_WC_PO_Fields` class?
	 * @todo    (feature) `do_shortcode()`
	 * @todo    (feature) style options for input fields (class, style)
	 * @todo    (feature) form template
	 * @todo    (feature) optional, additional and custom form fields
	 * @todo    (dev) fix when empty header
	 * @todo    (dev) logged user - check `nickname` and `billing_email`
	 * @todo    (dev) better required asterix default
	 */
	function get_form_options() {

		// Form options
		$form_options = get_option( 'alg_wc_price_offerings_form', array() );
		$form_options = array_merge( array(
			'enabled_fields'     => array( 'customer_name', 'customer_message', 'customer_copy' ),
			'required_fields'    => array(),
			'quantity'           => __( 'Quantity', 'price-offerings-for-woocommerce' ),
			'customer_email'     => __( 'Your email', 'price-offerings-for-woocommerce' ),
			'customer_name'      => __( 'Your name', 'price-offerings-for-woocommerce' ),
			'customer_phone'     => __( 'Your phone', 'price-offerings-for-woocommerce' ),
			'customer_message'   => __( 'Your message', 'price-offerings-for-woocommerce' ),
			'customer_copy'      => __( 'Send a copy to your email', 'price-offerings-for-woocommerce' ),
			'button_label'       => __( 'Send', 'price-offerings-for-woocommerce' ),
			'button_style'       => '',
			'footer_template'    => '',
			'required_html'      => ' <abbr class="required" title="required">*</abbr>',
			'recaptcha_site_key' => '',
		), $form_options );

		// Form options: Enabled fields
		$form_options['enabled_fields'] = array_intersect(
			array( 'price', 'quantity', 'customer_email', 'customer_name', 'customer_phone', 'customer_message', 'recaptcha', 'button', 'customer_copy' ),
			array_merge( array( 'price', 'customer_email', 'button' ), $form_options['enabled_fields'] )
		);

		// Form options: Required fields
		$form_options['required_fields'] = array_merge( array( 'price', 'customer_email' ), $form_options['required_fields'] );

		return $form_options;

	}

	/**
	 * get_form_fields.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_form_fields() {

		$form_options = $this->get_form_options();

		// Prepare logged user data
		$customer_name  = '';
		$customer_phone = '';
		$customer_email = '';
		if ( is_user_logged_in() ) {
			$current_user = wp_get_current_user();
			if ( '' != ( $meta = get_user_meta( $current_user->ID, 'nickname', true ) ) ) {
				$customer_name = $meta;
			}
			if ( '' != ( $meta = get_user_meta( $current_user->ID, 'billing_phone', true ) ) ) {
				$customer_phone = $meta;
			}
			if ( '' != ( $meta = get_user_meta( $current_user->ID, 'billing_email', true ) ) ) {
				$customer_email = $meta;
			}
		}

		// Form fields
		$fields = array();
		foreach ( $form_options['enabled_fields'] as $field ) {

			// Field data
			$data         = array();
			$default_data = array(
				'id'          => 'alg-wc-price-offerings-' . str_replace( '_', '-', $field ),
				'type'        => 'text',
				'is_required' => in_array( $field, $form_options['required_fields'] ),
				'is_label'    => true,
				'label'       => ( $form_options[ $field ] ?? '' ),
				'glue'        => '<br>',
				'value'       => '',
			);
			switch ( $field ) {
				case 'price':
					$data = array(
						'type'        => 'number',
						'label'       => '<span id="alg-wc-price-offerings-price-label" class="alg-wc-price-offerings-price-label"></span>',
					);
					break;
				case 'quantity':
					$data = array(
						'type'        => 'number',
						'min'         => 1,
					);
					break;
				case 'customer_email':
					$data = array(
						'type'        => 'email',
						'value'       => $customer_email,
					);
					break;
				case 'customer_name':
					$data = array(
						'value'       => $customer_name,
					);
					break;
				case 'customer_phone':
					$data = array(
						'type'        => 'tel',
						'value'       => $customer_phone,
					);
					break;
				case 'customer_message':
					$data = array(
						'id'          => 'alg-wc-price-offerings-message',
						'type'        => 'textarea',
					);
					break;
				case 'recaptcha':
					$data = array(
						'type'        => 'recaptcha',
						'is_label'    => false,
						'site_key'    => $form_options['recaptcha_site_key'],
					);
					break;
				case 'button':
					$data = array(
						'id'          => 'alg-wc-price-offerings-submit',
						'type'        => 'submit',
						'is_label'    => false,
						'value'       => $form_options['button_label'],
						'style'       => $form_options['button_style'],
					);
					break;
				case 'customer_copy':
					$data = array(
						'type'        => 'checkbox',
						'glue'        => ' ',
						'value'       => 'yes',
					);
					break;
			}

			// Final data
			$data = array_merge( $default_data, $data );

			// Apply filter
			$data = apply_filters( 'alg_wc_po_form_field_' . $field, $data );

			// Maybe skip the field
			if ( empty( $data ) ) {
				continue;
			}

			$fields[ $field ] = $data;

		}

		return $fields;

	}

	/**
	 * get_form_fields_html.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 *
	 * @param   string $suffix    Added to the IDs: a page can have more than one form.
	 * @param   array  $form_data Data of the product, for the form in the page.
	 */
	function get_form_fields_html( $suffix = '', $form_data = array() ) {

		$form_options = $this->get_form_options();
		$fields       = array();
		foreach ( $this->get_form_fields() as $field => $data ) {

			$id = $data['id'] . $suffix;

			// Form in the page
			if ( ! empty( $form_data ) ) {
				if ( 'price' === $field ) {
					$data['label'] = $form_data['price_label'];
					$data['step']  = $form_data['price_step'];
					$data['min']   = $form_data['min_price'];
					if ( ! empty( $form_data['max_price'] ) ) {
						$data['max'] = $form_data['max_price'];
					}
					if ( ! empty( $form_data['default_price'] ) ) {
						$data['value'] = $form_data['default_price'];
					}
				} elseif ( 'quantity' === $field && ! empty( $form_data['default_quantity'] ) ) {
					$data['value'] = $form_data['default_quantity'];
				}
			}

			// Field label
			$label = ( $data['is_label'] ?
				'<label for="' . $id . '">' .
					$data['label'] . ( $data['is_required'] ? $form_options['required_html'] : '' ) .
				'</label>' . $data['glue'] :
				''
			);

			// Field input
			switch ( $data['type'] ) {
				case 'recaptcha':
					$input = '<div class="g-recaptcha" data-sitekey="' . $data['site_key'] . '"></div>' .
						'<div class="alg-wc-price-offerings-recaptcha-msg" style="color:red;"></div>';
					break;
				case 'textarea':
					$input = '<textarea' .
						( $data['is_required'] ? ' required' : '' ) .
						' id="' . $id . '"' .
						' name="' . $data['id'] . '">' .
							$data['value'] .
					'</textarea>';
					break;
				default:
					$input = '<input' .
						' type="' . $data['type'] . '"' .
						( $data['is_required'] ? ' required' : '' ) .
						' id="' . $id . '"' .
						' name="' . $data['id'] . '"' .
						( 'submit' === $data['type'] ? ' class="alg-wc-price-offerings-submit"' : '' ) .
						( isset( $data['step'] ) ? ' step="' . esc_attr( $data['step'] ) . '"' : '' ) .
						( isset( $data['min'] ) ? ' min="' . esc_attr( $data['min'] ) . '"' : '' ) .
						( isset( $data['max'] ) ? ' max="' . esc_attr( $data['max'] ) . '"' : '' ) .
						( isset( $data['style'] ) ? ' style="' . $data['style'] . '"' : '' ) .
						( '' !== $data['value'] ? ' value="' . esc_attr( $data['value'] ) . '"' : '' ) .
					'>';
			}

			// Final field
			$fields[] = '<p class="' . $data['id'] . '-wrapper">' . $label . $input . '</p>';

		}

		return implode( '', $fields );

	}

	/**
	 * add_offer_price_form.
	 *
	 * The popup.
	 *
	 * @version 3.6.0
	 * @since   1.0.0
	 */
	function add_offer_price_form() {
		$this->output_form();
	}

	/**
	 * output_form.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 *
	 * @param   array $args Empty for the popup. For the form in the page: `suffix` for the IDs and `data` of the product.
	 */
	function output_form( $args = array() ) {
		$form_options = $this->get_form_options();
		$suffix       = ( $args['suffix'] ?? '' );
		$data         = ( $args['data'] ?? array() );
		$is_popup     = empty( $data );
		if ( $is_popup ) {
			?>
		<div id="alg-wc-price-offerings-modal" class="alg-wc-price-offerings-modal" role="dialog" aria-modal="true" aria-labelledby="alg-wc-price-offerings-form-header">
			<?php
		} else {
			?>
		<div class="alg-wc-price-offerings-inline">
			<?php
		}
		?>
			<div class="alg-wc-price-offerings-modal-content">
				<div class="alg-wc-price-offerings-modal-header">
					<?php if ( $is_popup ) : ?>
						<button type="button" class="alg-wc-price-offerings-form-close" aria-label="<?php esc_attr_e( 'Close', 'price-offerings-for-woocommerce' ); ?>">&times;</button><div id="alg-wc-price-offerings-form-header"></div>
					<?php else : ?>
						<div><?php echo wp_kses_post( $data['form_header'] ); ?></div>
					<?php endif; ?>
				</div>
				<div class="alg-wc-price-offerings-modal-body">
					<form method="post" id="alg-wc-price-offerings-form<?php echo esc_attr( $suffix ); ?>" class="alg-wc-price-offerings-form">
						<?php
						echo wp_kses(
							$this->get_form_fields_html( $suffix, $data ),
							$this->get_field_allowed_html()
						);
						?>
						<input type="hidden" id="alg-wc-price-offerings-product-id<?php echo esc_attr( $suffix ); ?>" name="alg-wc-price-offerings-product-id"<?php echo ( $is_popup ? '' : ' value="' . (int) $data['product_id'] . '"' ); ?>>
						<input type="hidden" name="alg-wc-price-offerings-variation-id" value="">
						<input type="hidden" name="alg-wc-price-offerings-variation-data" value="">
						<input type="hidden" name="alg-wc-price-offerings-customer-id" value="<?php echo (int) get_current_user_id(); ?>">
						<?php
						echo str_replace( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							'id="alg-wc-price-offerings-nonce"',
							'id="alg-wc-price-offerings-nonce' . esc_attr( $suffix ) . '"',
							wp_nonce_field( 'alg_wc_price_offerings_submit_offer', 'alg-wc-price-offerings-nonce', true, false )
						);
						?>
					</form>
				</div>
				<?php
				echo wp_kses_post(
					'' != $form_options['footer_template'] ?
					(
						'<div class="alg-wc-price-offerings-modal-footer">' .
							$form_options['footer_template'] .
						'</div>'
					) :
					''
				);
				?>
			</div>
		</div>
		<?php

	}

	/**
	 * get_field_allowed_html.
	 *
	 * @version 3.6.0
	 * @since   3.5.0
	 */
	function get_field_allowed_html() {
		$allowed_html = array(
			'input' => array(
				'type'     => true,
				'id'       => true,
				'name'     => true,
				'class'    => true,
				'style'    => true,
				'value'    => true,
				'required' => true,
				'checked'  => true,
				'min'      => true,
				'max'      => true,
				'step'     => true,
				'disabled' => true,
				'readonly' => true,
			),
		);
		return array_merge(
			wp_kses_allowed_html( 'post' ),
			$allowed_html
		);
	}

	/**
	 * is_offer_price_enabled_for_product.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function is_offer_price_enabled_for_product( $product_id ) {
		return apply_filters( 'alg_wc_price_offerings_is_enabled_for_product', true, $product_id );
	}

	/**
	 * is_offer_price_excluded_for_product.
	 *
	 * @version 3.6.1
	 * @since   1.0.0
	 *
	 * @todo    (feature) add more conditions to exclude, e.g., grouped products
	 */
	function is_offer_price_excluded_for_product( $product_id ) {

		if ( ! ( $product = wc_get_product( $product_id ) ) ) {
			return false;
		}

		// The shop cannot sell these products itself, so an accepted offer could not be bought
		if ( in_array( $product->get_type(), (array) apply_filters( 'alg_wc_po_excluded_product_types', array( 'external', 'grouped' ) ), true ) ) {
			return true;
		}

		$exclude_options = get_option( 'alg_wc_price_offerings_exclude', array() );
		$exclude_options = array_merge( array(
			'out_of_stock' => 'no',
			'with_price'   => 'no',
			'above_price'  => '',
			'below_price'  => '',
		), $exclude_options );

		if (
			( 'yes' === $exclude_options['out_of_stock'] && ! $product->is_in_stock() ) ||
			( 'yes' === $exclude_options['with_price']   && '' !== $product->get_price() ) ||
			( ! empty( $exclude_options['above_price'] ) && $product->get_price() > $exclude_options['above_price'] ) ||
			( ! empty( $exclude_options['below_price'] ) && $product->get_price() < $exclude_options['below_price'] )
		) {
			// Exclude
			return true;
		}

		// Do not exclude
		return false;

	}

	/**
	 * is_offer_allowed.
	 *
	 * Same rules as for the button. Used by the shop when it receives an offer.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function is_offer_allowed( $product_id ) {
		return apply_filters(
			'alg_wc_po_is_offer_allowed',
			(
				$this->is_offer_price_enabled_for_product( $product_id ) &&
				! $this->is_offer_price_excluded_for_product( $product_id ) &&
				$this->is_offer_price_visible_for_user()
			),
			$product_id
		);
	}

	/**
	 * is_offer_price_visible_for_user.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function is_offer_price_visible_for_user() {
		return (
			'logged_in' !== get_option( 'alg_wc_po_offer_price_button_user_visibility', 'all' ) ||
			is_user_logged_in()
		);
	}

	/**
	 * get_data_array.
	 *
	 * @version 3.6.1
	 * @since   1.0.0
	 *
	 * @param   int        $product_id Product (or variation) of the button.
	 * @param   WC_Product $product    Product (or variation) of the offer. By default it is the product of the button.
	 */
	function get_data_array( $product_id, $product = false ) {

		$form_options = get_option( 'alg_wc_price_offerings_form', array() );
		$form_options = array_merge( array(
			'price_label'      => sprintf(
				/* Translators: %s: Currency symbol placeholder. */
				__( 'Your price (%s)', 'price-offerings-for-woocommerce' ),
				'%currency_symbol%'
			),
			'price_step'       => 0.01,
			'price_min'        => 0,
			'price_max'        => 0,
			'price_default'    => 0,
			'quantity_default' => 1,
			'header_template'  => '<h3>' . sprintf(
				/* Translators: %s: Product title placeholder. */
				__( 'Suggest your price for %s', 'price-offerings-for-woocommerce' ),
				'%product_title%'
			) . '</h3>',
		), $form_options );

		$is_pp            = apply_filters( 'alg_wc_price_offerings_is_enabled_per_product', false );
		$price_step       = ( ! $is_pp || '' === ( $pp = get_post_meta( $product_id, '_alg_wc_price_offerings_price_step',       true ) ) ? $form_options['price_step']       : $pp );
		$price_min        = ( ! $is_pp || '' === ( $pp = get_post_meta( $product_id, '_alg_wc_price_offerings_min_price',        true ) ) ? $form_options['price_min']        : $pp );
		$max_price        = ( ! $is_pp || '' === ( $pp = get_post_meta( $product_id, '_alg_wc_price_offerings_max_price',        true ) ) ? $form_options['price_max']        : $pp );
		$default_price    = ( ! $is_pp || '' === ( $pp = get_post_meta( $product_id, '_alg_wc_price_offerings_default_price',    true ) ) ? $form_options['price_default']    : $pp );
		$default_quantity = ( ! $is_pp || '' === ( $pp = get_post_meta( $product_id, '_alg_wc_price_offerings_default_quantity', true ) ) ? $form_options['quantity_default'] : $pp );
		$product          = ( $product ? $product : wc_get_product( $product_id ) );

		return apply_filters( 'alg_wc_po_data_array', array(
			'price_step'       => $this->get_number( $price_step ),
			'min_price'        => $this->get_number( $price_min ),
			'max_price'        => $this->get_number( $max_price ),
			'default_price'    => $this->get_number( $default_price ),
			'default_quantity' => $default_quantity,
			'price_label'      => str_replace( '%currency_symbol%', get_woocommerce_currency_symbol(), $form_options['price_label'] ),
			'form_header'      => str_replace( '%product_title%', get_the_title( $product_id ), $form_options['header_template'] ),
			'product_id'       => $product_id,
			'options_url'      => ( $product && $product->is_type( 'variable' ) ? $product->get_permalink() : '' ),
		), $product_id, $product );

	}

	/**
	 * get_number.
	 *
	 * Prices of a product can be saved with a decimal comma, e.g., `12,50`.
	 *
	 * @version 3.6.1
	 * @since   3.6.1
	 */
	function get_number( $value ) {
		if ( ! is_string( $value ) || '' === $value || is_numeric( $value ) ) {
			return $value;
		}
		$number = wc_format_decimal( $value );
		return ( is_numeric( $number ) ? $number : $value );
	}

	/**
	 * add_offer_price_button.
	 *
	 * @version 3.6.0
	 * @since   1.0.0
	 */
	function add_offer_price_button() {

		// Get product ID
		$product_id = get_the_ID();

		// Check if enabled for current product
		if (
			! $this->is_offer_price_enabled_for_product( $product_id ) ||
			$this->is_offer_price_excluded_for_product( $product_id )
		) {
			do_action( 'alg_wc_po_offer_price_button_disabled', $product_id );
			return;
		}

		// Check if we are showing the button for the logged-in users only
		if ( ! $this->is_offer_price_visible_for_user() ) {
			return;
		}

		// Filter
		if ( ! apply_filters( 'alg_wc_po_show_offer_price_button', true, $product_id ) ) {
			return;
		}

		// The button
		do_action( 'alg_wc_po_before_offer_price_button', $product_id );
		$this->output_offer_price_button( $product_id );
		do_action( 'alg_wc_po_after_offer_price_button', $product_id );

	}

	/**
	 * output_offer_price_button.
	 *
	 * @version 3.5.0
	 * @since   2.3.0
	 *
	 * @see     https://www.php.net/manual/en/function.htmlspecialchars.php
	 * @see     https://stackoverflow.com/questions/34769665/php-json-encode-data-with-double-quotes
	 */
	function output_offer_price_button( $product_id, $do_hide = false ) {

		$button_options = get_option( 'alg_wc_price_offerings_button', array() );
		$button_options = array_merge( array(
			'class' => 'button',
			'style' => '',
			'label' => __( 'Make an offer', 'price-offerings-for-woocommerce' ),
		), $button_options );

		?>
		<p class="alg-wc-price-offerings-button-wrapper">
			<button
				type="button"
				id="alg-wc-price-offerings-button-<?php echo (int) $product_id; ?>"
				class="alg-wc-price-offerings-button <?php echo esc_attr( $button_options['class'] ); ?>"
				value="<?php echo (int) $product_id; ?>"
				style="<?php echo esc_attr( ( $do_hide ? 'display:none;' : '' ) . $button_options['style'] ); ?>"
				alg_wc_price_offerings_data="<?php echo esc_attr( wp_json_encode( $this->get_data_array( $product_id ) ) ); ?>"
			>
				<?php echo esc_html( $button_options['label'] ); ?>
			</button>
		</p>
		<?php

	}

}

endif;

return new Alg_WC_PO_Frontend();
