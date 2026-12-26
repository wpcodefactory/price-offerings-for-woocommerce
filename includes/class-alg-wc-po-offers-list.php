<?php
/**
 * Price Offers for WooCommerce - Offers List
 *
 * @version 3.6.0
 * @since   3.6.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_Offers_List' ) ) :

class Alg_WC_PO_Offers_List {

	/**
	 * Constructor.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function __construct() {
		add_filter( 'posts_search', array( $this, 'search' ), 10, 2 );
		add_filter( 'bulk_actions-edit-alg_wc_price_offer', array( $this, 'add_bulk_actions' ), 20 );
		add_filter( 'handle_bulk_actions-edit-alg_wc_price_offer', array( $this, 'handle_bulk_actions' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'bulk_notice' ) );
		add_filter( 'removable_query_args', array( $this, 'removable_query_args' ) );
	}

	/**
	 * search.
	 *
	 * Finds offers by email, name, phone, product and SKU, not only by number.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function search( $search, $query ) {
		global $wpdb;
		if (
			! is_admin() ||
			! $query->is_main_query() ||
			'alg_wc_price_offer' !== $query->get( 'post_type' ) ||
			'' === $search ||
			'' === ( $term = trim( (string) $query->get( 's' ) ) )
		) {
			return $search;
		}
		$keys = array( 'customer_email', 'customer_name', 'customer_phone', 'product_title', 'product_sku' );
		return " AND ( ( 1=1 {$search} )" . $wpdb->prepare(
			" OR {$wpdb->posts}.ID IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ( " . implode( ', ', array_fill( 0, count( $keys ), '%s' ) ) . ' ) AND meta_value LIKE %s ) ) ', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			array_merge( $keys, array( '%' . $wpdb->esc_like( $term ) . '%' ) )
		);
	}

	/**
	 * add_bulk_actions.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function add_bulk_actions( $actions ) {
		return array_merge( array(
			'alg_wc_po_accept' => __( 'Accept and send email', 'price-offerings-for-woocommerce' ),
			'alg_wc_po_reject' => __( 'Reject and send email', 'price-offerings-for-woocommerce' ),
		), $actions );
	}

	/**
	 * handle_bulk_actions.
	 *
	 * WordPress has checked the nonce. Only open offers are answered: the others already have an answer.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function handle_bulk_actions( $redirect_url, $bulk_action, $offer_ids ) {
		if ( ! in_array( $bulk_action, array( 'alg_wc_po_accept', 'alg_wc_po_reject' ), true ) ) {
			return $redirect_url;
		}
		$action  = substr( $bulk_action, strlen( 'alg_wc_po_' ) );
		$changed = 0;
		$skipped = 0;
		foreach ( $offer_ids as $offer_id ) {
			$offer = new Alg_WC_Price_Offer( (int) $offer_id );
			if (
				$offer->has_status( array( 'alg_wc_po_open' ) ) &&
				alg_wc_po()->core->offer_meta_boxes->check_user_capability( $offer_id ) &&
				true === $offer->apply_action( $action, Alg_WC_Price_Offer::get_default_action_args( $action ) )
			) {
				$changed++;
			} else {
				$skipped++;
			}
		}
		return add_query_arg( array(
			'alg_wc_po_bulk'    => $action,
			'alg_wc_po_changed' => $changed,
			'alg_wc_po_skipped' => $skipped,
		), $redirect_url );
	}

	/**
	 * bulk_notice.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function bulk_notice() {
		if (
			! isset( $_GET['alg_wc_po_bulk'], $_GET['alg_wc_po_changed'], $_GET['alg_wc_po_skipped'] ) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			! alg_wc_po()->core->is_admin_price_offer_list_screen()
		) {
			return;
		}
		$is_accept = ( 'accept' === sanitize_key( wp_unslash( $_GET['alg_wc_po_bulk'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$changed   = absint( $_GET['alg_wc_po_changed'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$skipped   = absint( $_GET['alg_wc_po_skipped'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$messages  = array();
		if ( $changed ) {
			$messages[] = sprintf(
				( $is_accept ?
					/* Translators: %d: Number of offers. */
					_n( '%d offer accepted, email sent.', '%d offers accepted, emails sent.', $changed, 'price-offerings-for-woocommerce' ) :
					/* Translators: %d: Number of offers. */
					_n( '%d offer rejected, email sent.', '%d offers rejected, emails sent.', $changed, 'price-offerings-for-woocommerce' )
				),
				$changed
			);
		}
		if ( $skipped ) {
			$messages[] = sprintf(
				/* Translators: %d: Number of offers. */
				_n( '%d offer was skipped: only open offers with a price are changed.', '%d offers were skipped: only open offers with a price are changed.', $skipped, 'price-offerings-for-woocommerce' ),
				$skipped
			);
		}
		echo '<div class="notice notice-' . ( $changed ? 'success' : 'warning' ) . ' is-dismissible"><p>' . esc_html( implode( ' ', $messages ) ) . '</p></div>';
	}

	/**
	 * removable_query_args.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function removable_query_args( $args ) {
		return array_merge( $args, array( 'alg_wc_po_bulk', 'alg_wc_po_changed', 'alg_wc_po_skipped' ) );
	}

}

endif;

return new Alg_WC_PO_Offers_List();
