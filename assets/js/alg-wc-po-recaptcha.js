/**
 * Price Offers for WooCommerce - reCAPTCHA JS
 *
 * @version 3.6.0
 * @since   2.9.9
 *
 * @author  WPFactory
 */

jQuery( document ).ready( function () {

	/**
	 * Form submit.
	 *
	 * A page can have more than one form: each has its own reCAPTCHA.
	 *
	 * @version 3.6.0
	 * @since   2.9.9
	 *
	 * @todo    (dev) clear error message on the reCAPTCHA checkbox click?
	 */
	jQuery( '.alg-wc-price-offerings-form' ).on( 'submit', function () {

		var form     = jQuery( this );
		var message  = form.find( '.alg-wc-price-offerings-recaptcha-msg' );
		var response = form.find( '[name="g-recaptcha-response"]' ).val();

		// Clear error message
		message.text( '' );

		// Force submit (success)
		if ( form.data( 'alg-wc-price-offerings-force-submit' ) ) {
			form.data( 'alg-wc-price-offerings-force-submit', false );
			form.append( '<input type="hidden" name="alg-wc-price-offerings-submit" value="true">' );
			return true;
		}

		// Empty reCAPTCHA response
		if ( ! response ) {
			message.text( alg_wc_po_recaptcha_object.error_msg );
			return false;
		}

		// AJAX
		jQuery.ajax( {
			type:     'POST',
			dataType: 'json',
			url:      alg_wc_po_recaptcha_object.ajax_url,
			data:     {
				action:             'alg_wc_price_offerings_recaptcha',
				recaptcha_response: response,
			},
			success:  function ( msg ) {
				if ( msg ) {
					// Success
					form.data( 'alg-wc-price-offerings-force-submit', true );
					form.trigger( 'submit' );
				} else {
					// Error
					message.text( alg_wc_po_recaptcha_object.error_msg );
				}
			},
			error:    function () {
				message.text( alg_wc_po_recaptcha_object.error_msg );
			},
		} );

		// The end
		return false;

	} );

} );
