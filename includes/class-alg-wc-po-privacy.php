<?php
/**
 * Price Offers for WooCommerce - Privacy
 *
 * @version 3.6.0
 * @since   3.6.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_Privacy' ) ) :

class Alg_WC_PO_Privacy {

	/**
	 * Constructor.
	 *
	 * Offers are a part of the WordPress tools "Export Personal Data" and "Erase Personal Data".
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function __construct() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'add_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'add_eraser' ) );
		add_action( 'admin_init', array( $this, 'add_policy_text' ) );
	}

	/**
	 * add_exporter.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function add_exporter( $exporters ) {
		$exporters['alg-wc-price-offers'] = array(
			'exporter_friendly_name' => __( 'Price offers', 'price-offerings-for-woocommerce' ),
			'callback'               => array( $this, 'export' ),
		);
		return $exporters;
	}

	/**
	 * add_eraser.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function add_eraser( $erasers ) {
		$erasers['alg-wc-price-offers'] = array(
			'eraser_friendly_name' => __( 'Price offers', 'price-offerings-for-woocommerce' ),
			'callback'             => array( $this, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * get_offer_ids.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_offer_ids( $email, $page ) {
		$meta_query = array(
			'relation' => 'OR',
			array(
				'key'   => 'customer_email',
				'value' => $email,
			),
		);
		if ( ( $user = get_user_by( 'email', $email ) ) ) {
			$meta_query[] = array(
				'key'   => 'customer_id',
				'value' => $user->ID,
			);
		}
		return get_posts( array(
			'post_type'      => 'alg_wc_price_offer',
			'post_status'    => array_merge( array_keys( alg_wc_po()->core->get_statuses() ), array( 'trash' ) ),
			'posts_per_page' => 50,
			'paged'          => $page,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		) );
	}

	/**
	 * export.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function export( $email, $page = 1 ) {
		$offer_ids = $this->get_offer_ids( $email, $page );
		$data      = array();
		$fields    = array(
			'product_title'    => __( 'Product', 'price-offerings-for-woocommerce' ),
			'offered_price'    => __( 'Price', 'price-offerings-for-woocommerce' ),
			'currency_code'    => __( 'Currency code', 'price-offerings-for-woocommerce' ),
			'quantity'         => __( 'Quantity', 'price-offerings-for-woocommerce' ),
			'customer_name'    => __( 'Name', 'price-offerings-for-woocommerce' ),
			'customer_email'   => __( 'Email', 'price-offerings-for-woocommerce' ),
			'customer_phone'   => __( 'Phone', 'price-offerings-for-woocommerce' ),
			'customer_message' => __( 'Message', 'price-offerings-for-woocommerce' ),
			'user_ip'          => __( 'IP address', 'price-offerings-for-woocommerce' ),
			'user_agent'       => __( 'User Agent', 'price-offerings-for-woocommerce' ),
		);
		foreach ( $offer_ids as $offer_id ) {
			$offer = new Alg_WC_Price_Offer( $offer_id );
			$rows  = array(
				array( 'name' => __( 'Date', 'price-offerings-for-woocommerce' ), 'value' => $offer->get_formatted_date() ),
			);
			foreach ( $fields as $key => $title ) {
				$value = $offer->get( $key, '' );
				if ( is_scalar( $value ) && '' !== (string) $value ) {
					$rows[] = array( 'name' => $title, 'value' => (string) $value );
				}
			}
			$data[] = array(
				'group_id'    => 'alg_wc_price_offers',
				'group_label' => __( 'Price offers', 'price-offerings-for-woocommerce' ),
				'item_id'     => 'alg-wc-price-offer-' . $offer_id,
				'data'        => $rows,
			);
		}
		return array(
			'data' => $data,
			'done' => ( count( $offer_ids ) < 50 ),
		);
	}

	/**
	 * erase.
	 *
	 * The offer itself (product, price, status) stays, without any data of the person.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function erase( $email, $page = 1 ) {
		$offer_ids = $this->get_offer_ids( $email, 1 ); // Always the first page: erased offers are not found again.
		foreach ( $offer_ids as $offer_id ) {
			foreach ( array( 'customer_name', 'customer_email', 'customer_phone', 'customer_message', 'user_ip', 'user_agent', 'copy_to_customer', 'messages', 'token' ) as $key ) {
				delete_post_meta( $offer_id, $key );
			}
			update_post_meta( $offer_id, 'customer_id', 0 );
			$offer = new Alg_WC_Price_Offer( $offer_id );
			$offer->add_note( esc_html__( 'Personal data was erased.', 'price-offerings-for-woocommerce' ) );
			wp_update_post( array( 'ID' => $offer_id, 'post_author' => 0 ) );
		}
		return array(
			'items_removed'  => ! empty( $offer_ids ),
			'items_retained' => false,
			'messages'       => array(),
			'done'           => ( count( $offer_ids ) < 50 ),
		);
	}

	/**
	 * add_policy_text.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function add_policy_text() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				__( 'Price offers', 'price-offerings-for-woocommerce' ),
				'<p>' . esc_html__( 'When you send us a price offer, we save the data from the form (for example your name, email address, phone number and message), your IP address and your browser. We use it to answer your offer.', 'price-offerings-for-woocommerce' ) . '</p>' .
				( alg_wc_po()->core->ai->is_connected() ?
					'<p>' . esc_html__( 'We may use an AI service (WPFactory AI and its provider Anthropic) to write our answer. It gets the offered price and the text of your message, but not your name, email address or phone number.', 'price-offerings-for-woocommerce' ) . '</p>' :
					''
				)
			);
		}
	}

}

endif;

return new Alg_WC_PO_Privacy();
