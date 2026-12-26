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
	 * set_variation.
	 *
	 * Sends the chosen variation with the offer.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function set_variation( form, product_id ) {
		var variation_id = '';
		var attributes   = {};
		jQuery( 'form.variations_form' ).each( function () {
			var variations_form = jQuery( this );
			var id              = parseInt( variations_form.find( 'input[name="variation_id"], input.variation_id' ).first().val(), 10 );
			if ( String( variations_form.data( 'product_id' ) ) === String( product_id ) && id > 0 ) {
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
	jQuery( '.alg-wc-price-offerings-form' ).on( 'submit', function () {
		var form = jQuery( this );
		set_variation( form, form.find( '[name="alg-wc-price-offerings-product-id"]' ).val() );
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
