<?php
/**
 * Price Offers for WooCommerce - Actions
 *
 * @version 3.6.0
 * @since   2.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_Actions' ) ) :

class Alg_WC_PO_Actions {

	/**
	 * Constructor.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 */
	function __construct() {

		// "Add to cart" action
		add_action( 'wp_loaded', array( $this, 'add_to_cart' ), PHP_INT_MAX );
		add_filter( 'woocommerce_coupon_get_discount_amount', array( $this, 'exclude_cart_item_from_coupons' ), PHP_INT_MAX, 5 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_product_price' ) );
		add_filter( 'woocommerce_cart_item_is_purchasable', array( $this, 'force_cart_item_is_purchasable' ), PHP_INT_MAX, 3 );
		add_filter( 'woocommerce_cart_item_quantity', array( $this, 'cart_item_quantity' ), PHP_INT_MAX, 3 );

		// Cart and checkout blocks
		add_filter( 'woocommerce_store_api_product_quantity_minimum', array( $this, 'store_api_quantity' ), PHP_INT_MAX, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_maximum', array( $this, 'store_api_quantity' ), PHP_INT_MAX, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_editable', array( $this, 'store_api_quantity_editable' ), PHP_INT_MAX, 3 );

		// Order item meta
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_offer_id_to_order_item_meta' ), 10, 3 );
		add_filter( 'woocommerce_order_item_display_meta_key', array( $this, 'order_item_meta_display' ), 10, 2 );

		// Auto-Complete
		$hooks = get_option( 'alg_wc_po_auto_complete', array( 'woocommerce_checkout_order_processed' ) );
		foreach ( $hooks as $hook ) {
			if ( 'woocommerce_checkout_order_processed' === $hook ) {
				add_action( $hook, array( $this, 'complete_offer_from_cart' ), PHP_INT_MAX, 3 );
				add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'complete_offer_from_order' ), PHP_INT_MAX ); // The checkout block.
			} else {
				add_action( $hook, array( $this, 'complete_offer_from_order' ), PHP_INT_MAX );
			}
		}

		// Auto-Uncomplete
		$hooks = get_option( 'alg_wc_po_auto_uncomplete', array( 'woocommerce_cancelled_order' ) );
		foreach ( $hooks as $hook ) {
			add_action( $hook, array( $this, 'uncomplete_offer' ) );
		}

		// "Create offer" action
		add_action( 'init', array( $this, 'offer_price' ) );
		add_action( 'template_redirect', array( $this, 'no_cache' ) );

	}

	/**
	 * add_offer_id_to_order_item_meta.
	 *
	 * @version 3.4.0
	 * @since   3.4.0
	 */
	function add_offer_id_to_order_item_meta( $item, $cart_item_key, $cart_item ) {
		if ( isset( $cart_item['alg_wc_price_offer_id'] ) ) {
			$item->add_meta_data(
				'_alg_wc_price_offer_id',
				wc_clean( $cart_item['alg_wc_price_offer_id'] )
			);
		}
	}

	/**
	 * order_item_meta_display.
	 *
	 * @version 3.4.0
	 * @since   3.4.0
	 */
	function order_item_meta_display( $display_key, $meta ) {
		return (
			'_alg_wc_price_offer_id' === $meta->key ?
			__( 'Offer ID', 'price-offerings-for-woocommerce' ) :
			$display_key
		);
	}

	/**
	 * exclude_cart_item_from_coupons.
	 *
	 * @version 2.8.0
	 * @since   2.8.0
	 */
	function exclude_cart_item_from_coupons( $discount, $discounting_amount, $cart_item, $single, $coupon ) {
		return (
			'yes' === get_option( 'alg_wc_po_exclude_cart_items_from_coupons', 'yes' ) &&
			! empty( $cart_item['alg_wc_price_offer_id'] ) ?
		0 : $discount );
	}

	/**
	 * apply_product_price.
	 *
	 * Offers that are no longer valid leave the cart: they must never be sold at the normal price or for free without a word.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 */
	function apply_product_price( $cart_object ) {
		foreach ( $cart_object->get_cart() as $item_key => $item ) {
			if ( ! isset(
				$item['alg_wc_price_offer'],
				$item['alg_wc_price_offer_id'] )
			) {
				continue;
			}

			$offer = new Alg_WC_Price_Offer( $item['alg_wc_price_offer_id'] );

			// Remove
			if ( ! $offer->is_valid_for_cart() ) {
				unset( $cart_object->cart_contents[ $item_key ] );
				$this->add_notice( sprintf(
					/* Translators: %s: Product title. */
					__( 'The offer for "%s" is no longer valid, so it was removed from your cart.', 'price-offerings-for-woocommerce' ),
					$item['data']->get_name()
				) );
				continue;
			}

			// New price
			$price          = $item['alg_wc_price_offer'];
			$accepted_price = $offer->get_accepted_price();
			if (
				is_numeric( $accepted_price ) &&
				(float) $accepted_price !== (float) ( $item['alg_wc_po_accepted_price'] ?? $price )
			) {
				$price = $accepted_price;
				$cart_object->cart_contents[ $item_key ]['alg_wc_price_offer']       = $price;
				$cart_object->cart_contents[ $item_key ]['alg_wc_po_accepted_price'] = $price;
				$this->add_notice( sprintf(
					/* Translators: %s: Product title. */
					__( 'The shop sent you a new price for "%s". Your cart was updated.', 'price-offerings-for-woocommerce' ),
					$item['data']->get_name()
				) );
			}
			$item['data']->set_price( $price );

			// Quantity
			$quantity = $this->get_cart_item_quantity( $offer, $item['data'] );
			if ( 1 === $quantity ) {
				$item['data']->set_sold_individually( true );
			}
			if ( (float) $quantity !== (float) $item['quantity'] ) {
				$cart_object->cart_contents[ $item_key ]['quantity'] = $quantity;
			}

		}
	}

	/**
	 * get_cart_item_quantity.
	 *
	 * An offer is always sold in the quantity of the offer.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_cart_item_quantity( $offer, $product ) {
		return ( $product->is_sold_individually() ? 1 : max( (int) $offer->get_quantity(), 1 ) );
	}

	/**
	 * store_api_quantity.
	 *
	 * The cart and checkout blocks: fixed quantity.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function store_api_quantity( $value, $product, $cart_item = null ) {
		return ( isset( $cart_item['alg_wc_price_offer'], $cart_item['alg_wc_price_offer_id'], $cart_item['quantity'] ) ? $cart_item['quantity'] : $value );
	}

	/**
	 * store_api_quantity_editable.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function store_api_quantity_editable( $value, $product, $cart_item = null ) {
		return ( isset( $cart_item['alg_wc_price_offer'], $cart_item['alg_wc_price_offer_id'] ) ? false : $value );
	}

	/**
	 * add_notice.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function add_notice( $message, $type = 'error' ) {
		if ( ! function_exists( 'wc_add_notice' ) || ! WC()->session ) {
			return;
		}
		if ( ! wc_has_notice( $message, $type ) ) {
			wc_add_notice( $message, $type );
		}
		$this->keep_session();
	}

	/**
	 * keep_session.
	 *
	 * Guests need the session cookie, or the notice is lost after a redirect.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function keep_session() {
		if (
			! headers_sent() &&
			WC()->session &&
			is_callable( array( WC()->session, 'has_session' ) ) &&
			! WC()->session->has_session()
		) {
			WC()->session->set_customer_session_cookie( true );
		}
	}

	/**
	 * uncomplete_offer.
	 *
	 * @version 3.6.0
	 * @since   2.7.0
	 *
	 * @todo    (feature) add more hooks?
	 */
	function uncomplete_offer( $order_id ) {
		if (
			( $order = wc_get_order( $order_id ) ) &&
			( $offer_ids = $order->get_meta( '_alg_wc_price_offer_ids' ) ) &&
			is_array( $offer_ids )
		) {
			foreach ( $offer_ids as $offer_id ) {
				$offer = new Alg_WC_Price_Offer( $offer_id );
				if ( 'alg_wc_po_complete' !== $offer->get_status() ) {
					continue;
				}
				if (
					( $offer_order_id = (int) $offer->get( 'order_id' ) ) &&
					$offer_order_id !== (int) $order->get_id()
				) {
					// The shopper bought it with another order
					continue;
				}
				$offer->update_status( 'alg_wc_po_accept',
					esc_html__( 'Reason: order cancelled.', 'price-offerings-for-woocommerce' ) );
			}
		}
	}

	/**
	 * complete_offer_from_order.
	 *
	 * @version 3.6.0
	 * @since   3.4.0
	 *
	 * @param   int|WC_Order $order_id Order ID or order object.
	 *
	 * @todo    (feature) add more hooks?
	 * @todo    (dev) `$offer->delete_token()`?
	 */
	function complete_offer_from_order( $order_id ) {
		if ( ( $order = wc_get_order( $order_id ) ) ) {
			$offer_ids = array();
			foreach ( $order->get_items() as $item_key => $item ) {
				if ( $item->get_meta( '_alg_wc_price_offer_id' ) ) {
					$offer_id = wc_clean( $item->get_meta( '_alg_wc_price_offer_id' ) );
					$offer    = new Alg_WC_Price_Offer( $offer_id );
					if ( $offer->complete( $order->get_id() ) ) {
						$offer_ids[] = $offer_id;
					}
				}
			}
			if ( ! empty( $offer_ids ) ) {
				if ( '' === ( $_offer_ids = $order->get_meta( '_alg_wc_price_offer_ids' ) ) ) {
					$_offer_ids = array();
				}
				$order->update_meta_data( '_alg_wc_price_offer_ids', array_unique( array_merge( $_offer_ids, $offer_ids ) ) );
				$order->save();
			}
		}
	}

	/**
	 * complete_offer_from_cart.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 *
	 * @todo    (feature) admin order meta box: "Related offers" (use `$order->get_meta( '_alg_wc_price_offer_ids' )`)
	 * @todo    (feature) add more hooks?
	 * @todo    (dev) `$offer->delete_token()`?
	 */
	function complete_offer_from_cart( $order_id, $posted_data, $order ) {
		$offer_ids = array();
		foreach ( WC()->cart->get_cart() as $item_key => $item ) {
			if ( isset( $item['alg_wc_price_offer_id'] ) ) {
				$offer_id = wc_clean( $item['alg_wc_price_offer_id'] );
				$offer    = new Alg_WC_Price_Offer( $offer_id );
				if ( $offer->complete( $order_id ) ) {
					$offer_ids[] = $offer_id;
				}
			}
		}
		if ( ! empty( $offer_ids ) ) {
			$order->update_meta_data( '_alg_wc_price_offer_ids', array_unique( $offer_ids ) );
			$order->save();
		}
	}

	/**
	 * add_to_cart.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) better (and maybe customizable) notices
	 */
	function add_to_cart() {
		if (
			empty( $_GET['alg_wc_price_offer_id'] ) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			empty( $_GET['alg_wc_price_offer_token'] ) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			! is_string( $_GET['alg_wc_price_offer_id'] ) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			! is_string( $_GET['alg_wc_price_offer_token'] ) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			! WC()->cart
		) {
			return;
		}

		$offer_id    = sanitize_text_field( wp_unslash( $_GET['alg_wc_price_offer_id'] ) );    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$offer_token = sanitize_text_field( wp_unslash( $_GET['alg_wc_price_offer_token'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$offer      = new Alg_WC_Price_Offer( $offer_id );
		$is_owner   = ( $offer->exists() && is_string( $offer->get_token() ) && hash_equals( $offer->get_token(), $offer_token ) );
		$product_id = ( $is_owner ? $offer->get_product_id() : 0 );
		$product    = ( $product_id ? wc_get_product( $product_id ) : false );

		// Not valid
		if ( ! $is_owner || ! $offer->is_valid() || ! $product ) {
			$message = ( $is_owner && $offer->is_valid() ?
				esc_html__( 'Product not found.', 'price-offerings-for-woocommerce' ) :
				esc_html__( 'The link is no longer valid.', 'price-offerings-for-woocommerce' )
			);
			$this->add_notice( apply_filters( 'alg_wc_po_invalid_link_message', $message, $offer, $is_owner ) );
			wp_safe_redirect( $product && $product->is_visible() ? $product->get_permalink() : wc_get_cart_url() );
			exit;
		}

		// The same offer is in the cart already
		$in_cart = false;
		foreach ( WC()->cart->get_cart() as $item_key => $item ) {
			if ( isset( $item['alg_wc_price_offer_id'] ) && (int) $offer_id === (int) $item['alg_wc_price_offer_id'] ) {
				if ( ! $in_cart && (float) $offer->get_accepted_price() === (float) ( $item['alg_wc_po_accepted_price'] ?? $item['alg_wc_price_offer'] ) ) {
					$in_cart = true;
				} else {
					WC()->cart->remove_cart_item( $item_key );
				}
			}
		}

		if ( $in_cart ) {
			$this->add_notice( esc_html__( 'Product is already in the cart.', 'price-offerings-for-woocommerce' ) );
		} else {

			$cart_item_data = array(
				'alg_wc_price_offer'       => $offer->get_accepted_price(),
				'alg_wc_price_offer_id'    => $offer_id,
				'alg_wc_po_accepted_price' => $offer->get_accepted_price(),
			);

			add_filter( 'woocommerce_is_purchasable',              array( $this, 'product_is_purchasable' ), PHP_INT_MAX, 2 );
			add_filter( 'woocommerce_variation_is_purchasable',    array( $this, 'product_is_purchasable' ), PHP_INT_MAX, 2 );

			WC()->cart->add_to_cart(
				$product_id,
				$this->get_cart_item_quantity( $offer, $product ),
				0,
				( is_array( $offer->get( 'variation' ) ) ? $offer->get( 'variation' ) : array() ),
				$cart_item_data
			);

			remove_filter( 'woocommerce_is_purchasable',           array( $this, 'product_is_purchasable' ), PHP_INT_MAX );
			remove_filter( 'woocommerce_variation_is_purchasable', array( $this, 'product_is_purchasable' ), PHP_INT_MAX );

		}

		$this->keep_session();
		wp_safe_redirect( 'checkout' === get_option( 'alg_wc_po_link_target', 'cart' ) && ! WC()->cart->is_empty() && ! wc_notice_count( 'error' ) ? wc_get_checkout_url() : wc_get_cart_url() );
		exit;
	}

	/**
	 * product_is_purchasable.
	 *
	 * @version 2.6.0
	 * @since   2.6.0
	 */
	function product_is_purchasable( $is_purchasable, $product ) {
		if ( ! $is_purchasable && '' === $product->get_price() ) {
			return (
				$product->exists() &&
				( 'publish' === $product->get_status() || current_user_can( 'edit_post', $product->get_id() ) ) &&
				(
					'variation' !== $product->get_type() ||
					(
						( $parent = wc_get_product( $product->get_parent_id() ) ) &&
						( 'publish' === $parent->get_status() || current_user_can( 'edit_post', $parent->get_id() ) )
					)
				)
			);
		}
		return $is_purchasable;
	}

	/**
	 * force_cart_item_is_purchasable.
	 *
	 * @version 2.6.0
	 * @since   2.6.0
	 */
	function force_cart_item_is_purchasable( $is_purchasable, $key, $values ) {
		return ( isset( $values['alg_wc_price_offer'], $values['alg_wc_price_offer_id'] ) ? true : $is_purchasable );
	}

	/**
	 * cart_item_quantity.
	 *
	 * @version 3.5.0
	 * @since   2.6.0
	 *
	 * @todo    (dev) make this optional || only for qty != 1
	 */
	function cart_item_quantity( $product_quantity, $cart_item_key, $cart_item ) {
		if ( isset( $cart_item['alg_wc_price_offer'], $cart_item['alg_wc_price_offer_id'] ) ) {
			return sprintf(
				'<label class="screen-reader-text" for="%1$s">%2$s</label><span id="%1$s">%3$s</span>',
				esc_attr( uniqid( 'quantity_' ) ),
				esc_html__( 'Quantity', 'price-offerings-for-woocommerce' ),
				$cart_item['quantity']
			);
		}
		return $product_quantity;
	}

	/**
	 * check_offer.
	 *
	 * The shop checks the offer itself: the limits in the browser are easy to skip.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 *
	 * @param   WC_Product $product    Product (or variation) of the offer.
	 * @param   int        $product_id Product (or variation) of the button.
	 *
	 * @return  true|string Error message.
	 */
	function check_offer( $product, $product_id ) {
		$frontend = alg_wc_po()->core->frontend;

		// Product, user
		if ( ! $frontend->is_offer_allowed( $product_id ) ) {
			return __( 'Sorry, you cannot make an offer for this product.', 'price-offerings-for-woocommerce' );
		}

		// Fields. A field that was removed from the form is not checked.
		$fields = $frontend->get_form_fields();
		$posted = array();
		foreach ( $fields as $field => $data ) {
			$key = 'alg-wc-price-offerings-' . ( 'customer_message' === $field ? 'message' : str_replace( '_', '-', $field ) );
			if ( ( $data['id'] ?? '' ) !== $key || in_array( $field, array( 'recaptcha', 'button', 'customer_copy' ), true ) ) {
				continue;
			}
			$posted[ $field ] = ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( '' === $posted[ $field ] && ! empty( $data['is_required'] ) ) {
				return __( 'Please fill in all required fields.', 'price-offerings-for-woocommerce' );
			}
		}

		// Email
		if ( isset( $posted['customer_email'] ) && '' !== $posted['customer_email'] && ! is_email( $posted['customer_email'] ) ) {
			return __( 'Please enter a valid email address.', 'price-offerings-for-woocommerce' );
		}

		// Quantity
		if ( isset( $posted['quantity'] ) && '' !== $posted['quantity'] && ( ! is_numeric( $posted['quantity'] ) || $posted['quantity'] <= 0 ) ) {
			return __( 'Please enter a valid quantity.', 'price-offerings-for-woocommerce' );
		}

		// Price
		if ( isset( $posted['price'] ) && '' !== $posted['price'] ) {
			$price = $posted['price'];
			if ( ! is_numeric( $price ) || $price < 0 ) {
				return __( 'Please enter a valid price.', 'price-offerings-for-woocommerce' );
			}
			$limits = $frontend->get_data_array( $product_id, $product );
			if ( is_numeric( $limits['min_price'] ) && $price < $limits['min_price'] ) {
				return sprintf(
					/* Translators: %s: Price. */
					__( 'Your price is too low. Please offer at least %s.', 'price-offerings-for-woocommerce' ),
					wp_strip_all_tags( wc_price( $limits['min_price'] ) )
				);
			}
			if ( ! empty( $limits['max_price'] ) && is_numeric( $limits['max_price'] ) && $price > $limits['max_price'] ) {
				return sprintf(
					/* Translators: %s: Price. */
					__( 'Your price is too high. Please offer %s or less.', 'price-offerings-for-woocommerce' ),
					wp_strip_all_tags( wc_price( $limits['max_price'] ) )
				);
			}
		}

		// reCAPTCHA
		if ( isset( $fields['recaptcha'] ) ) {
			$response = ( isset( $_POST['g-recaptcha-response'] ) && is_string( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( ! alg_wc_po()->core->is_recaptcha_passed( $response ) ) {
				$form_options = array_merge( array(
					'recaptcha_error_msg' => __( 'reCAPTCHA check failed.', 'price-offerings-for-woocommerce' ),
				), get_option( 'alg_wc_price_offerings_form', array() ) );
				return $form_options['recaptcha_error_msg'];
			}
		}

		return true;
	}

	/**
	 * offer_price.
	 *
	 * @version 3.6.1
	 * @since   1.0.0
	 *
	 * @todo    (dev) start with "Create price offer"
	 * @todo    (feature) optionally require user to be registered to offer a price
	 * @todo    (feature) optional *plain text* email and optional *no wrapping in WC email template*
	 * @todo    (feature) separate *customer copy* email *template and subject*
	 * @todo    (feature) `%product_title%` etc. in notice, subject, heading etc.
	 * @todo    (dev) check if mail has really been sent
	 * @todo    (dev) recheck "From" header
	 */
	function offer_price() {
		if ( isset(
			$_POST['alg-wc-price-offerings-submit'],
			$_POST['alg-wc-price-offerings-nonce'],
			$_POST['alg-wc-price-offerings-product-id'],
			$_POST['alg-wc-price-offerings-customer-id']
		) ) {

			// Verify nonce
			if (
				! wp_verify_nonce(
					sanitize_text_field( wp_unslash( $_POST['alg-wc-price-offerings-nonce'] ) ),
					'alg_wc_price_offerings_submit_offer'
				)
			) {
				wc_add_notice(
					__( 'Your session has expired. Please refresh the page and try again.', 'price-offerings-for-woocommerce' ),
					'error'
				);
				return;
			}

			// Product
			$product_id = intval( $_POST['alg-wc-price-offerings-product-id'] );
			$product    = wc_get_product( $product_id );
			if ( ! is_a( $product, 'WC_Product' ) ) {
				return;
			}

			// Chosen variation
			$button_product_id = $product_id;
			$variation_data    = array();
			if ( ! empty( $_POST['alg-wc-price-offerings-variation-id'] ) && $product->is_type( 'variable' ) ) {
				$variation = wc_get_product( intval( $_POST['alg-wc-price-offerings-variation-id'] ) );
				if ( $variation && $variation->is_type( 'variation' ) && $product_id === (int) $variation->get_parent_id() ) {
					$product        = $variation;
					$product_id     = $variation->get_id();
					$variation_data = $this->get_posted_variation( $variation );
				}
			} elseif ( $product->is_type( 'variation' ) ) {
				$variation_data = $this->get_posted_variation( $product );
			}

			// Check
			$is_allowed = $this->check_offer( $product, $button_product_id );
			if ( true === $is_allowed && $this->is_missing_options( $product, $variation_data ) ) {
				$is_allowed = $this->get_missing_options_message();
			}
			$is_allowed = apply_filters( 'alg_wc_po_check_offer', $is_allowed, $product );
			if ( true !== $is_allowed ) {
				$this->add_notice( (string) $is_allowed );
				return;
			}

			// Email options
			$email_options = get_option( 'alg_wc_price_offerings_email', array() );
			$email_options = array_merge( array(
				'address'  => '%admin_email%',
				'subject'  => '[{site_title}]: ' . __( 'Price offer', 'price-offerings-for-woocommerce' ),
				'heading'  => __( 'Price offer', 'price-offerings-for-woocommerce' ),
				'template' =>
					sprintf(
						/* Translators: %s: Product title placeholder. */
						__( 'Product: %s', 'price-offerings-for-woocommerce' ),
						'%product_title%'
					) .
					'<br>' . PHP_EOL .
					sprintf(
						/* Translators: %s: Offered price placeholder. */
						__( 'Offered price: %s', 'price-offerings-for-woocommerce' ),
						'%offered_price%'
					) .
					'<br>' . PHP_EOL .
					sprintf(
						/* Translators: %1$s: Customer name placeholder, %2$s: Customer email placeholder. */
						__( 'From: %1$s %2$s', 'price-offerings-for-woocommerce' ),
						'%customer_name%',
						'%customer_email%'
					) .
					'<br>' . PHP_EOL .
					sprintf(
						/* Translators: %s: Customer message placeholder. */
						__( 'Message: %s', 'price-offerings-for-woocommerce' ),
						'%customer_message%'
					)
			), $email_options );

			// Email address
			$admin_email = get_option( 'admin_email' );
			if ( '' == $email_options['address'] ) {
				$email_options['address'] = $admin_email;
			} else {
				$product_author_email = (
					( $author_id = get_post_field( 'post_author', $product_id ) ) &&
					( $user_info = get_userdata( $author_id ) ) &&
					isset( $user_info->user_email ) ?
						$user_info->user_email :
						$admin_email
				);
				$email_options['address'] = str_replace(
					array( '%admin_email%', '%product_author_email%' ),
					array( $admin_email, $product_author_email ),
					$email_options['address']
				);
			}

			// Price offer array
			$price_offer = apply_filters( 'alg_wc_po_price_offer', array(
				'offer_timestamp'  => current_time( 'timestamp' ),
				'product_id'       => $product_id,
				'product_title'    => $product->get_title(),
				'product_sku'      => $product->get_sku(),
				'product_url'      => $product->get_permalink(),
				'currency_code'    => get_woocommerce_currency(),
				'customer_id'      => get_current_user_id(),
				'user_ip'          => ( isset( $_SERVER['REMOTE_ADDR'] )     ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )     : '' ),
				'user_agent'       => ( isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '' ),
				'sent_to'          => $email_options['address'],
				'offered_price'    => ( isset( $_POST['alg-wc-price-offerings-price'] )          ? sanitize_text_field( wp_unslash( $_POST['alg-wc-price-offerings-price'] ) )          : '' ),
				'quantity'         => ( isset( $_POST['alg-wc-price-offerings-quantity'] )       ? sanitize_text_field( wp_unslash( $_POST['alg-wc-price-offerings-quantity'] ) )       : '' ),
				'customer_message' => ( isset( $_POST['alg-wc-price-offerings-message'] )        ? sanitize_text_field( wp_unslash( $_POST['alg-wc-price-offerings-message'] ) )        : '' ),
				'customer_name'    => ( isset( $_POST['alg-wc-price-offerings-customer-name'] )  ? sanitize_text_field( wp_unslash( $_POST['alg-wc-price-offerings-customer-name'] ) )  : '' ),
				'customer_phone'   => ( isset( $_POST['alg-wc-price-offerings-customer-phone'] ) ? sanitize_text_field( wp_unslash( $_POST['alg-wc-price-offerings-customer-phone'] ) ) : '' ),
				'customer_email'   => ( isset( $_POST['alg-wc-price-offerings-customer-email'] ) ? sanitize_text_field( wp_unslash( $_POST['alg-wc-price-offerings-customer-email'] ) ) : '' ),
				'copy_to_customer' => ( isset( $_POST['alg-wc-price-offerings-customer-copy'] )  ? sanitize_text_field( wp_unslash( $_POST['alg-wc-price-offerings-customer-copy'] ) )  : 'no' ),
			), $product );
			if ( ! empty( $variation_data ) ) {
				$price_offer['variation'] = $variation_data;
			}

			// Prevent duplicate offers
			if (
				'yes' === get_option( 'alg_wc_po_prevent_duplicate_offers', 'no' ) &&
				Alg_WC_PO_Core::is_duplicate( $price_offer )
			) {
				$message = get_option( 'alg_wc_po_prevent_duplicate_offers_notice',
					__( 'You have already sent this offer.', 'price-offerings-for-woocommerce' ) );
				wc_add_notice( $message, 'error' );
				return;
			}

			// Create price offer
			$offer_id = Alg_WC_PO_Core::create_price_offer( false, false, $price_offer );

			// Email content
			$placeholders = array(
				'%product_title%'    => $price_offer['product_title'],
				'%product_sku%'      => $price_offer['product_sku'],
				'%product_url%'      => $price_offer['product_url'],
				'%currency_code%'    => $price_offer['currency_code'],
				'%offered_price%'    => wc_price( $price_offer['offered_price'], array( 'currency' => $price_offer['currency_code'] ) ),
				'%quantity%'         => Alg_WC_Price_Offer::escape_shortcodes( $price_offer['quantity'] ),
				'%customer_message%' => Alg_WC_Price_Offer::escape_shortcodes( $price_offer['customer_message'] ),
				'%customer_name%'    => Alg_WC_Price_Offer::escape_shortcodes( $price_offer['customer_name'] ),
				'%customer_phone%'   => Alg_WC_Price_Offer::escape_shortcodes( $price_offer['customer_phone'] ),
				'%customer_email%'   => Alg_WC_Price_Offer::escape_shortcodes( $price_offer['customer_email'] ),
				'%user_ip%'          => $price_offer['user_ip'],
				'%user_agent%'       => Alg_WC_Price_Offer::escape_shortcodes( $price_offer['user_agent'] ),
			);
			$email_content = str_replace( array_keys( $placeholders ), $placeholders, $email_options['template'] );

			// Send email
			Alg_WC_PO_Emails::send_email(
				$email_options['address'],
				$email_options['subject'],
				$email_content,
				$email_options['heading'],
				$price_offer['customer_email'],
				$price_offer['customer_name']
			);
			if ( 'yes' === $price_offer['copy_to_customer'] ) {
				Alg_WC_PO_Emails::send_email(
					$price_offer['customer_email'],
					$email_options['subject'],
					$email_content,
					$email_options['heading'],
					$price_offer['customer_email'],
					$price_offer['customer_name']
				);
			}

			// Notice
			$notice_options = get_option( 'alg_wc_price_offerings_customer_notice', array() );
			$notice_options = array_merge( array(
				'message' => __( 'Your price offer has been sent.', 'price-offerings-for-woocommerce' ),
			), $notice_options );
			wc_add_notice( $notice_options['message'], 'notice' );

			// Action
			do_action( 'alg_wc_po_price_offer_created', $offer_id );

			// Redirect, so that a page refresh does not send the offer again. The argument keeps cached pages out.
			$this->keep_session();
			$url = ( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' );
			if ( '' !== $url && ! headers_sent() && apply_filters( 'alg_wc_po_redirect_after_offer', ! ( defined( 'DOING_AJAX' ) && DOING_AJAX ), $offer_id ) ) {
				wp_safe_redirect( add_query_arg( 'alg_wc_po_sent', '1', $url ) );
				exit;
			}

		}
	}

	/**
	 * get_posted_variation.
	 *
	 * Options that the shopper chose for a variation with "Any ..." attributes.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_posted_variation( $variation ) {
		$posted = ( isset( $_POST['alg-wc-price-offerings-variation-data'] ) && is_string( $_POST['alg-wc-price-offerings-variation-data'] ) ? json_decode( wp_unslash( $_POST['alg-wc-price-offerings-variation-data'] ), true ) : array() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$data   = array();
		foreach ( $variation->get_variation_attributes() as $key => $value ) {
			if ( '' === $value && isset( $posted[ $key ] ) && is_string( $posted[ $key ] ) ) {
				$data[ $key ] = sanitize_text_field( $posted[ $key ] );
			}
		}
		return $data;
	}

	/**
	 * is_missing_options.
	 *
	 * The cart needs all options of the product, so an offer without them could not be bought.
	 *
	 * @version 3.6.1
	 * @since   3.6.1
	 */
	function is_missing_options( $product, $variation_data ) {
		if ( $product->is_type( 'variable' ) ) {
			return ! empty( $product->get_available_variations( 'objects' ) ); // If there is nothing to choose from, then it is an offer for the product
		}
		if ( $product->is_type( 'variation' ) ) {
			foreach ( $product->get_variation_attributes() as $key => $value ) {
				if ( '' === $value && '' === ( $variation_data[ $key ] ?? '' ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * get_missing_options_message.
	 *
	 * @version 3.6.1
	 * @since   3.6.1
	 */
	function get_missing_options_message() {
		return __( 'Please choose the product options before you make an offer.', 'price-offerings-for-woocommerce' );
	}

	/**
	 * no_cache.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function no_cache() {
		if ( isset( $_GET['alg_wc_po_sent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
			nocache_headers();
		}
	}

}

endif;

return new Alg_WC_PO_Actions();
