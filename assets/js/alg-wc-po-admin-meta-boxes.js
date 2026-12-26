/**
 * Price Offers for WooCommerce - Admin Meta Boxes JS
 *
 * @version 3.6.0
 * @since   3.5.0
 *
 * @author  WPFactory
 */

/* "Actions" meta box */
jQuery( document ).ready( function () {
	jQuery( '#alg-wc-price-offer-action' ).on( 'change' , function () {
		jQuery( '.alg-wc-price-offer-actions-data' ).hide();
		jQuery( '.alg-wc-price-offer-show-for-' + jQuery( this ).val() ).show();
		if ( 'counter' === jQuery( this ).val() ) {
			jQuery( '#alg-wc-price-offer-price-counter' ).prop( 'required', true );
		} else {
			jQuery( '#alg-wc-price-offer-price-counter' ).prop( 'required', false );
		}
	} );
} );

/* AI: "Suggest an answer" and "Write the reply" */
jQuery( document ).ready( function ( $ ) {
	$( '.alg-wc-po-ai-button' ).on( 'click', function () {
		var button  = $( this );
		var buttons = $( '.alg-wc-po-ai-button' );
		var result  = button.closest( '.alg-wc-po-ai' ).find( '.alg-wc-po-ai-result' );
		var reply   = button.data( 'reply' );

		function show( title, text, is_error ) {
			result.empty().toggleClass( 'is-error', !! is_error ).append( $( '<strong>' ).text( title ) );
			if ( text ) {
				result.append( $( '<p>' ).text( text ) );
			}
		}

		buttons.prop( 'disabled', true );
		show( alg_wc_po_ai.working );

		$.post( ajaxurl, {
			action: 'alg_wc_po_ai',
			nonce: alg_wc_po_ai.nonce,
			offer_id: $( '#post_ID' ).val(),
			task: button.data( 'task' ),
			reply: reply
		} ).done( function ( response ) {
			var data = ( response && response.data ) || {};
			if ( ! response || ! response.success ) {
				show( data.message || alg_wc_po_ai.error, '', true );
				return;
			}
			show( data.title, data.text );
			if ( data.answer ) {
				$( '#alg-wc-price-offer-action' ).val( data.answer ).trigger( 'change' );
				if ( 'counter' === data.answer ) {
					$( '#alg-wc-price-offer-price-counter' ).val( data.counter );
				}
				return;
			}
			var before = {};
			$.each( [ 'subject', 'heading', 'content' ], function ( i, name ) {
				var field = $( '#alg-wc-price-offer-email-' + name + '-' + reply );
				before[ name ] = field.val();
				field.val( data[ name ] );
			} );
			$( '<button type="button" class="button-link">' ).text( alg_wc_po_ai.undo ).on( 'click', function () {
				$.each( before, function ( name, value ) {
					$( '#alg-wc-price-offer-email-' + name + '-' + reply ).val( value );
				} );
				result.empty();
				button.trigger( 'focus' );
			} ).appendTo( result );
		} ).fail( function ( xhr ) {
			var data = ( xhr.responseJSON && xhr.responseJSON.data ) || {};
			show( data.message || alg_wc_po_ai.error, '', true );
		} ).always( function () {
			buttons.prop( 'disabled', false );
		} );
	} );
} );
