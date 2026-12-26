<?php
/**
 * Price Offers for WooCommerce - REST Price Offer Class
 *
 * @version 3.6.0
 * @since   2.9.0
 *
 * @author  WPFactory
 *
 * @see     https://github.com/woocommerce/woocommerce/blob/8.8.2/plugins/woocommerce/includes/abstracts/abstract-wc-data.php
 * @see     https://github.com/woocommerce/woocommerce/blob/8.8.2/plugins/woocommerce/includes/class-wc-coupon.php
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_REST' ) ) :

class Alg_WC_PO_REST extends WC_Data {

	/**
	 * offer.
	 *
	 * @version 2.9.0
	 * @since   2.9.0
	 */
	public $offer;

	/**
	 * Constructor.
	 *
	 * @version 2.9.0
	 * @since   2.9.0
	 *
	 * @todo    (dev) merge `Alg_WC_PO_REST` and `Alg_WC_Price_Offer` classes
	 */
	function __construct( $id ) {
		parent::__construct( $id );
		if ( 'alg_wc_price_offer' === get_post_type( $id ) ) {
			$this->set_id( $id );
			$this->offer = new Alg_WC_Price_Offer( $id );
		}
	}

	/**
	 * get_status.
	 *
	 * @version 2.9.0
	 * @since   2.9.0
	 */
	function get_status() {
		return $this->offer->get_status();
	}

	/**
	 * set_status.
	 *
	 * @version 2.9.0
	 * @since   2.9.0
	 */
	function set_status( $status ) {
		return $this->offer->update_status( $status );
	}

	/**
	 * process_action.
	 *
	 * @version 3.6.0
	 * @since   2.9.0
	 *
	 * @todo    (dev) check if new status is not equal to old status (same for the `set_status()` function?)
	 *
	 * @return  bool|WP_Error
	 */
	function process_action( $action, $counter_price = null ) {
		$args = Alg_WC_Price_Offer::get_default_action_args( $action );
		if ( 'counter' === $action ) {
			$args['counter_price'] = $counter_price;
		}
		return $this->offer->apply_action( $action, $args );
	}

}

endif;
