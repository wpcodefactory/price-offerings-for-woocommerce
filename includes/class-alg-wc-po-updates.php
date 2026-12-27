<?php
/**
 * Price Offers for WooCommerce - Updates Class
 *
 * @version 3.5.0
 * @since   2.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_Updates' ) ) :

class Alg_WC_PO_Updates {

	/**
	 * Constructor.
	 *
	 * @version 3.5.0
	 * @since   2.0.0
	 */
	function __construct() {
		add_action( 'alg_wc_price_offerings_before_version_update', array( $this, 'schedule_update_events' ) );
		add_action( 'alg_wc_po_version_update_from_before_v200', array( $this, 'convert_price_offers_from_meta_to_custom_posts' ) );
	}

	/**
	 * schedule_update_events.
	 *
	 * @version 3.6.1
	 * @since   2.0.0
	 */
	function schedule_update_events( $version ) {
		if ( '' !== get_option( 'alg_wc_price_offerings_version', '' ) && $this->has_old_offers() ) {
			wp_schedule_single_event( time(), 'alg_wc_po_version_update_from_before_v200' );
		}
	}

	/**
	 * has_old_offers.
	 *
	 * Offers from before v2.0.0. In some shops they were not moved, because the event had no handler.
	 *
	 * @version 3.6.1
	 * @since   3.6.1
	 */
	function has_old_offers() {
		global $wpdb;
		return (bool) $wpdb->get_var( "SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key = '_alg_wc_price_offerings' LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * remove_old_offer.
	 *
	 * One by one, so nothing is lost or moved twice when the event stops halfway.
	 *
	 * @version 3.6.1
	 * @since   3.6.1
	 */
	function remove_old_offer( $product_id, $key ) {
		$offers = get_post_meta( $product_id, '_alg_wc_price_offerings', true );
		unset( $offers[ $key ] );
		if ( empty( $offers ) ) {
			delete_post_meta( $product_id, '_alg_wc_price_offerings' );
		} else {
			update_post_meta( $product_id, '_alg_wc_price_offerings', wp_slash( $offers ) );
		}
	}

	/**
	 * convert_price_offers_from_meta_to_custom_posts.
	 *
	 * @version 3.6.1
	 * @since   2.0.0
	 */
	function convert_price_offers_from_meta_to_custom_posts() {

		// WP Query
		$query_args = array(
			'post_type'      => 'product',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_alg_wc_price_offerings',
					'compare' => 'EXISTS',
				),
			),
		);
		$query = new WP_Query( $query_args );
		if ( $query->have_posts() ) {

			// Get offers from meta
			$offers = array();
			foreach ( $query->posts as $product_id ) {
				$product_offers = get_post_meta( $product_id, '_alg_wc_price_offerings', true );
				if ( ! empty( $product_offers ) ) {
					foreach ( $product_offers as $key => $product_offer ) {
						$product_offer['product_id'] = $product_id;
						$product_offer['old_key']    = $key;
						$offers[] = $product_offer;
					}
				}
			}

			// Sort by time
			usort( $offers, function( $a, $b ) {
				if ( $a['offer_timestamp'] == $b['offer_timestamp'] ) {
					return 0;
				}
				return ( $a['offer_timestamp'] < $b['offer_timestamp'] ? -1 : 1 );
			} );

			// Add offers as custom posts
			foreach ( $offers as $offer ) {
				$status = ( ! empty( $offer['status'] ) ? 'alg_wc_po_' . $offer['status'] : false );
				$time   = $offer['offer_timestamp'];
				$key    = $offer['old_key'];
				unset( $offer['offer_timestamp'] );
				unset( $offer['status'] );
				unset( $offer['old_key'] );
				if ( Alg_WC_PO_Core::create_price_offer( $status, $time, $offer ) ) {
					$this->remove_old_offer( $offer['product_id'], $key );
				}
			}

		}
	}

}

endif;

return new Alg_WC_PO_Updates();
