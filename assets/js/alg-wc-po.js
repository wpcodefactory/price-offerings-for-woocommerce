/**
 * Price Offers for WooCommerce - Frontend JS
 *
 * @version 3.6.0
 * @since   1.0.0
 *
 * @author  WPFactory
 */

jQuery( document ).ready( function () {

	/**
	 * modal.
	 *
	 * @version 2.3.0
	 * @since   1.0.0
	 */
	var modal = jQuery( '#alg-wc-price-offerings-modal' );

	/**
	 * The button that opened the modal. It gets the focus back.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	var opener = null;

	/**
	 * Product of the last opened form.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	var last_product_id = null;

	/**
	 * close_modal.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function close_modal() {
		if ( ! modal.is( ':visible' ) ) {
			return;
		}
		modal.css( 'display', 'none' );
		if ( opener ) {
			opener.focus();
		}
	}

	/**
	 * get_variations_forms.
	 *
	 * @version 3.6.1
	 * @since   3.6.1
	 */
	function get_variations_forms() {
		return jQuery( 'form' ).filter( function () {
			return jQuery( this ).is( '.variations_form' ) || jQuery( this ).find( 'input[name="variation_id"]' ).length > 0;
		} );
	}

	/**
	 * get_variation_id.
	 *
	 * @version 3.6.1
	 * @since   3.6.1
	 */
	function get_variation_id( variations_form ) {
		return parseInt( variations_form.find( 'input[name="variation_id"], input.variation_id' ).first().val(), 10 ) || 0;
	}

	/**
	 * get_parent_id.
	 *
	 * @version 3.6.1
	 * @since   3.6.1
	 */
	function get_parent_id( variations_form ) {
		return String( variations_form.data( 'product_id' ) || variations_form.find( 'input[name="product_id"]' ).first().val() || '' );
	}

	/**
	 * get_options_forms.
	 *
	 * @version 3.6.1
	 * @since   3.6.1
	 */
	function get_options_forms( product_id ) {
		return get_variations_forms().filter( function () {
			return get_parent_id( jQuery( this ) ) === String( product_id ) && jQuery( this ).find( 'input[name="variation_id"], input.variation_id' ).length > 0;
		} );
	}

	/**
	 * is_missing_options.
	 *
	 * True if the options of the product are on the page, and they are not chosen yet.
	 *
	 * @version 3.6.1
	 * @since   3.6.1
	 */
	function is_missing_options( product_id ) {
		var forms = get_options_forms( product_id );
		return forms.length > 0 && 0 === forms.filter( function () {
			return get_variation_id( jQuery( this ) ) > 0;
		} ).length;
	}

	/**
	 * set_variation.
	 *
	 * Sends the chosen variation with the offer. The button can be for the product or for the variation.
	 *
	 * @version 3.6.1
	 * @since   3.6.0
	 */
	function set_variation( form, product_id ) {
		var variation_id = '';
		var attributes   = {};
		get_variations_forms().each( function () {
			var variations_form = jQuery( this );
			var id              = get_variation_id( variations_form );
			if ( id > 0 && ( get_parent_id( variations_form ) === String( product_id ) || String( id ) === String( product_id ) ) ) {
				variation_id = id;
				variations_form.find( 'select[name^="attribute_"], input[name^="attribute_"]' ).each( function () {
					var field = jQuery( this );
					if ( ! field.is( ':radio' ) || field.is( ':checked' ) ) {
						attributes[ field.attr( 'name' ) ] = field.val();
					}
				} );
			}
		} );
		form.find( '[name="alg-wc-price-offerings-variation-id"]' ).val( variation_id );
		form.find( '[name="alg-wc-price-offerings-variation-data"]' ).val( variation_id ? JSON.stringify( attributes ) : '' );
	}

	/**
	 * When the user clicks on the button, fill in values and open the modal.
	 *
	 * @version 3.6.0
	 * @since   1.0.0
	 */
	jQuery( '.alg-wc-price-offerings-button' ).on( 'click', function () {

		// Get data
		var data           = JSON.parse( jQuery( this ).attr( 'alg_wc_price_offerings_data' ) );
		var is_new_product = ( last_product_id !== data['product_id'] );

		// Product options first
		if ( data['options_url'] ) {
			if ( is_missing_options( data['product_id'] ) ) {
				window.alert( alg_wc_po_object.choose_options );
				return;
			}
			if ( ! get_options_forms( data['product_id'] ).length && ! jQuery( 'body' ).hasClass( 'postid-' + data['product_id'] ) ) {
				window.location.href = data['options_url'];
				return;
			}
		}

		// Fill in price input
		var input = jQuery( '#alg-wc-price-offerings-price' );
		input.attr( 'step', data['price_step'] );
		input.attr( 'min', data['min_price'] );
		if ( 0 != data['max_price'] ) {
			input.attr( 'max', data['max_price'] );
		} else {
			input.removeAttr( 'max' );
		}
		if ( 0 != data['default_price'] ) {
			input.val( data['default_price'] );
		} else if ( null !== last_product_id && is_new_product ) {
			input.val( '' );
		}

		// Fill in quantity input
		if ( 0 != data['default_quantity'] ) {
			var quantity_input = jQuery( '#alg-wc-price-offerings-quantity' );
			if ( quantity_input.length ) {
				quantity_input.val( data['default_quantity'] );
			}
		}

		// Price label
		jQuery( '#alg-wc-price-offerings-price-label' ).html( data['price_label'] );

		// Fill in form header
		jQuery( '#alg-wc-price-offerings-form-header' ).html( data['form_header'] );

		// Product ID (hidden input)
		jQuery( '#alg-wc-price-offerings-product-id' ).val( data['product_id'] );
		last_product_id = data['product_id'];

		// Show the form
		opener = this;
		modal.css( 'display', 'block' );
		input.trigger( 'focus' );

	} );

	/**
	 * Chosen variation: on submit, so it is always the current one.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	jQuery( '.alg-wc-price-offerings-form' ).on( 'submit', function ( e ) {
		var form       = jQuery( this );
		var product_id = form.find( '[name="alg-wc-price-offerings-product-id"]' ).val();
		if ( is_missing_options( product_id ) ) {
			e.preventDefault();
			e.stopImmediatePropagation();
			window.alert( alg_wc_po_object.choose_options );
			return;
		}
		set_variation( form, product_id );
	} );

	/**
	 * When the user clicks on the "x" button, close the modal.
	 *
	 * @version 3.6.0
	 * @since   1.0.0
	 */
	jQuery( '.alg-wc-price-offerings-form-close' ).on( 'click', close_modal );

	/**
	 * When the user clicks anywhere outside of the modal, close it.
	 *
	 * @version 3.6.0
	 * @since   1.0.0
	 */
	jQuery( window ).on( 'click', function ( e ) {
		if ( modal.is( e.target ) ) {
			close_modal();
		}
	} );

	/**
	 * When the user presses ESC, close the modal.
	 *
	 * @version 3.6.0
	 * @since   1.0.0
	 */
	jQuery( document ).on( 'keyup', function ( e ) {
		if ( 27 === e.keyCode ) {
			close_modal();
		}
	} );

	/**
	 * The Tab key stays in the modal.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	modal.on( 'keydown', function ( e ) {
		if ( 9 !== e.keyCode ) {
			return;
		}
		var fields = modal.find( 'a[href], button, input, select, textarea, iframe' ).filter( ':visible:not(:disabled)' );
		var first  = fields.get( 0 );
		var last   = fields.get( fields.length - 1 );
		if ( e.shiftKey && document.activeElement === first ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		}
	} );

} );
