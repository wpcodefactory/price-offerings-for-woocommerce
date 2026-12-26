<?php
/**
 * Price Offers for WooCommerce - Automation Section Settings
 *
 * @version 3.6.0
 * @since   3.3.2
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_Settings_Automation' ) ) :

class Alg_WC_PO_Settings_Automation extends Alg_WC_PO_Settings_Section {

	/**
	 * Constructor.
	 *
	 * @version 3.3.2
	 * @since   3.3.2
	 */
	function __construct() {
		$this->id   = 'automation';
		$this->desc = __( 'Automation', 'price-offerings-for-woocommerce' );
		parent::__construct();
	}

	/**
	 * get_settings.
	 *
	 * @version 3.6.0
	 * @since   3.3.2
	 */
	function get_settings() {
		$reminder = Alg_WC_PO_Core::get_default_reminder_options();
		return array(

			// Prevent Duplicate Offers
			array(
				'title'    => __( 'Prevent Duplicate Offers', 'price-offerings-for-woocommerce' ),
				'desc'     => __( 'Checks for duplicated offers, e.g., "Open" offers with the same product ID, customer ID, user IP, offered price, currency code, and quantity.', 'price-offerings-for-woocommerce' ),
				'id'       => 'alg_wc_po_prevent_duplicate_offers_options',
				'type'     => 'title',
			),
			array(
				'title'    => __( 'Prevent duplicate offers', 'price-offerings-for-woocommerce' ),
				'desc'     => __( 'Enable', 'price-offerings-for-woocommerce' ),
				'id'       => 'alg_wc_po_prevent_duplicate_offers',
				'type'     => 'checkbox',
				'default'  => 'no',
			),
			array(
				'title'    => __( 'Statuses', 'price-offerings-for-woocommerce' ),
				'desc_tip' => __( 'If empty, it will use the "Open" status.', 'price-offerings-for-woocommerce' ),
				'id'       => 'alg_wc_po_prevent_duplicate_offers_post_status',
				'type'     => 'multiselect',
				'class'    => 'chosen_select',
				'default'  => array( 'alg_wc_po_open' ),
				'options'  => alg_wc_po()->core->get_statuses(),
			),
			array(
				'title'    => __( 'Fields', 'price-offerings-for-woocommerce' ),
				'id'       => 'alg_wc_po_prevent_duplicate_offers_keys',
				'type'     => 'multiselect',
				'class'    => 'chosen_select',
				'default'  => array(
					'product_id',
					'customer_id',
					'user_ip',
					'offered_price',
					'currency_code',
					'quantity',
				),
				'options'  => array(
					'product_id'     => __( 'Product ID', 'price-offerings-for-woocommerce' ),
					'customer_id'    => __( 'Customer ID', 'price-offerings-for-woocommerce' ),
					'user_ip'        => __( 'User IP', 'price-offerings-for-woocommerce' ),
					'offered_price'  => __( 'Offered price', 'price-offerings-for-woocommerce' ),
					'currency_code'  => __( 'Currency code', 'price-offerings-for-woocommerce' ),
					'quantity'       => __( 'Quantity', 'price-offerings-for-woocommerce' ),
					'product_sku'    => __( 'Product SKU', 'price-offerings-for-woocommerce' ),
					'product_title'  => __( 'Product title', 'price-offerings-for-woocommerce' ),
					'customer_name'  => __( 'Customer name', 'price-offerings-for-woocommerce' ),
					'customer_phone' => __( 'Customer phone', 'price-offerings-for-woocommerce' ),
					'customer_email' => __( 'Customer email', 'price-offerings-for-woocommerce' ),
				),
			),
			array(
				'title'    => __( 'Customer notice', 'price-offerings-for-woocommerce' ),
				'id'       => 'alg_wc_po_prevent_duplicate_offers_notice',
				'type'     => 'textarea',
				'default'  => __( 'You have already sent this offer.', 'price-offerings-for-woocommerce' ),
			),
			array(
				'id'       => 'alg_wc_po_prevent_duplicate_offers_options',
				'type'     => 'sectionend',
			),

			// Auto-Accept
			array(
				'title'             => __( 'Auto-Accept Options', 'price-offerings-for-woocommerce' ),
				'desc'              => $this->get_pro_note(),
				'id'                => 'alg_wc_po_auto_accept_options',
				'type'              => 'title',
			),
			array(
				'title'             => __( 'Minimum price', 'price-offerings-for-woocommerce' ),
				'desc_tip'          =>
					__( 'Minimum price to auto-accept offers.', 'price-offerings-for-woocommerce' ) . ' ' .
					__( 'You can change this option on per product basis.', 'price-offerings-for-woocommerce' ) . ' ' .
					__( 'Set to zero to disable.', 'price-offerings-for-woocommerce' ),
				'id'                => 'alg_wc_po_auto_accept[min_price]',
				'type'              => 'number',
				'default'           => 0,
				'custom_attributes' => apply_filters( 'alg_wc_price_offerings_settings', array( 'disabled' => 'disabled' ) ),
			),
			array(
				'title'             => __( 'Minimum % of the product price', 'price-offerings-for-woocommerce' ),
				'desc_tip'          => __( 'Offers at or above this percent of the product price are accepted.', 'price-offerings-for-woocommerce' ) . ' ' .
					__( 'If set, it is used instead of the price above. Products without a price still use the price above.', 'price-offerings-for-woocommerce' ) . ' ' .
					__( 'Set to zero to disable.', 'price-offerings-for-woocommerce' ),
				'id'                => 'alg_wc_po_auto_accept[min_percent]',
				'type'              => 'number',
				'default'           => 0,
				'custom_attributes' => $this->get_pro_attributes( array( 'min' => 0, 'step' => 0.01 ) ),
			),
			array(
				'title'             => __( 'Customer notice', 'price-offerings-for-woocommerce' ),
				'id'                => 'alg_wc_po_auto_accept[notice]',
				'type'              => 'textarea',
				'default'           => __( 'Your price offer has been accepted.', 'price-offerings-for-woocommerce' ),
				'custom_attributes' => apply_filters( 'alg_wc_price_offerings_settings', array( 'disabled' => 'disabled' ) ),
			),
			array(
				'id'                => 'alg_wc_po_auto_accept_options',
				'type'              => 'sectionend',
			),

			// Auto-Reject
			array(
				'title'             => __( 'Auto-Reject Options', 'price-offerings-for-woocommerce' ),
				'desc'              => $this->get_pro_note(),
				'id'                => 'alg_wc_po_auto_reject_options',
				'type'              => 'title',
			),
			array(
				'title'             => __( 'Maximum price', 'price-offerings-for-woocommerce' ),
				'desc_tip'          =>
					__( 'Maximum price to auto-reject offers.', 'price-offerings-for-woocommerce' ) . ' ' .
					__( 'You can change this option on per product basis.', 'price-offerings-for-woocommerce' ) . ' ' .
					__( 'Set to zero to disable.', 'price-offerings-for-woocommerce' ),
				'id'                => 'alg_wc_po_auto_reject[max_price]',
				'type'              => 'number',
				'default'           => 0,
				'custom_attributes' => apply_filters( 'alg_wc_price_offerings_settings', array( 'disabled' => 'disabled' ) ),
			),
			array(
				'title'             => __( 'Maximum % of the product price', 'price-offerings-for-woocommerce' ),
				'desc_tip'          => __( 'Offers at or below this percent of the product price are rejected.', 'price-offerings-for-woocommerce' ) . ' ' .
					__( 'If set, it is used instead of the price above. Products without a price still use the price above.', 'price-offerings-for-woocommerce' ) . ' ' .
					__( 'Set to zero to disable.', 'price-offerings-for-woocommerce' ),
				'id'                => 'alg_wc_po_auto_reject[max_percent]',
				'type'              => 'number',
				'default'           => 0,
				'custom_attributes' => $this->get_pro_attributes( array( 'min' => 0, 'step' => 0.01 ) ),
			),
			array(
				'title'             => __( 'Customer notice', 'price-offerings-for-woocommerce' ),
				'id'                => 'alg_wc_po_auto_reject[notice]',
				'type'              => 'textarea',
				'default'           => __( 'Your price offer has been rejected.', 'price-offerings-for-woocommerce' ),
				'custom_attributes' => apply_filters( 'alg_wc_price_offerings_settings', array( 'disabled' => 'disabled' ) ),
			),
			array(
				'id'                => 'alg_wc_po_auto_reject_options',
				'type'              => 'sectionend',
			),

			// Expiry
			array(
				'title'             => __( 'Offers That Expire', 'price-offerings-for-woocommerce' ),
				'desc'              => trim(
					__( 'An accepted price (or your counter price) can be used for a limited time. Offers that you accepted before you enable this do not expire.', 'price-offerings-for-woocommerce' ) . ' ' .
					$this->get_pro_note()
				),
				'id'                => 'alg_wc_po_expire_options',
				'type'              => 'title',
			),
			array(
				'title'             => __( 'Valid for (days)', 'price-offerings-for-woocommerce' ),
				'desc_tip'          => __( 'Set to zero to disable.', 'price-offerings-for-woocommerce' ),
				'desc'              => sprintf(
					/* Translators: %s: Placeholder name. */
					__( 'To show the date in your emails, add %s to the "Accept" and "Counter" emails in "Actions".', 'price-offerings-for-woocommerce' ),
					'<code>%valid_until%</code>'
				),
				'id'                => 'alg_wc_po_expire_days',
				'type'              => 'number',
				'default'           => 0,
				'custom_attributes' => $this->get_pro_attributes( array( 'min' => 0, 'step' => 1 ) ),
			),
			array(
				'title'             => __( 'Send a reminder (days before the end)', 'price-offerings-for-woocommerce' ),
				'desc_tip'          => __( 'Must be less than "Valid for". Set to zero to send no reminder.', 'price-offerings-for-woocommerce' ),
				'id'                => 'alg_wc_po_reminder[days]',
				'type'              => 'number',
				'default'           => 0,
				'custom_attributes' => $this->get_pro_attributes( array( 'min' => 0, 'step' => 1 ) ),
			),
			array(
				'title'             => __( 'Reminder subject', 'price-offerings-for-woocommerce' ),
				'id'                => 'alg_wc_po_reminder[subject]',
				'type'              => 'text',
				'default'           => $reminder['subject'],
				'custom_attributes' => apply_filters( 'alg_wc_price_offerings_settings', array( 'disabled' => 'disabled' ) ),
			),
			array(
				'title'             => __( 'Reminder heading', 'price-offerings-for-woocommerce' ),
				'id'                => 'alg_wc_po_reminder[heading]',
				'type'              => 'text',
				'default'           => $reminder['heading'],
				'custom_attributes' => apply_filters( 'alg_wc_price_offerings_settings', array( 'disabled' => 'disabled' ) ),
			),
			array(
				'title'             => __( 'Reminder content', 'price-offerings-for-woocommerce' ),
				'desc'              => $this->placeholders_msg( array(
					'{site_title}',
					'{site_url}',
					'%product_title%',
					'%product_url%',
					'%accepted_price%',
					'%currency_code%',
					'%quantity%',
					'%customer_name%',
					'%add_to_cart_url%',
					'%valid_until%',
				) ),
				'id'                => 'alg_wc_po_reminder[content]',
				'type'              => 'textarea',
				'default'           => $reminder['content'],
				'css'               => 'width:100%;height:200px;',
				'custom_attributes' => apply_filters( 'alg_wc_price_offerings_settings', array( 'disabled' => 'disabled' ) ),
			),
			array(
				'id'                => 'alg_wc_po_expire_options',
				'type'              => 'sectionend',
			),

			// Auto-Complete
			array(
				'title'    => __( 'Auto-Complete Options', 'price-offerings-for-woocommerce' ),
				'id'       => 'alg_wc_po_auto_complete_options',
				'type'     => 'title',
			),
			array(
				'title'    => __( 'Triggers', 'price-offerings-for-woocommerce' ),
				'desc_tip' => __( 'Please note that "Order status completed" and "Payment complete" triggers will work only for orders created starting from the plugin v3.4.0.', 'price-offerings-for-woocommerce' ),
				'id'       => 'alg_wc_po_auto_complete',
				'type'     => 'multiselect',
				'class'    => 'wc-enhanced-select',
				'default'  => array( 'woocommerce_checkout_order_processed' ),
				'options'  => array(
					'woocommerce_checkout_order_processed' => __( 'Checkout order processed', 'price-offerings-for-woocommerce' ),
					'woocommerce_payment_complete'         => __( 'Payment complete', 'price-offerings-for-woocommerce' ),
					'woocommerce_order_status_completed'   => __( 'Order status completed', 'price-offerings-for-woocommerce' ),
				),
			),
			array(
				'id'       => 'alg_wc_po_auto_complete_options',
				'type'     => 'sectionend',
			),

			// Auto-Uncomplete
			array(
				'title'   => __( 'Auto-Uncomplete Options', 'price-offerings-for-woocommerce' ),
				'desc'    => __( 'The offer is open to the customer again, with the same link and price.', 'price-offerings-for-woocommerce' ),
				'id'      => 'alg_wc_po_auto_uncomplete_options',
				'type'    => 'title',
			),
			array(
				'title'   => __( 'Triggers', 'price-offerings-for-woocommerce' ),
				'id'      => 'alg_wc_po_auto_uncomplete',
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'default' => array( 'woocommerce_cancelled_order' ),
				'options' => array(
					'woocommerce_cancelled_order'        => __( 'Order cancelled by the customer', 'price-offerings-for-woocommerce' ),
					'woocommerce_order_status_cancelled' => __( 'Order status cancelled (by the customer, by you, or by WooCommerce)', 'price-offerings-for-woocommerce' ),
					'woocommerce_order_status_failed'    => __( 'Order status failed (the payment did not go through)', 'price-offerings-for-woocommerce' ),
					'woocommerce_order_status_refunded'  => __( 'Order status refunded', 'price-offerings-for-woocommerce' ),
				),
			),
			array(
				'id'      => 'alg_wc_po_auto_uncomplete_options',
				'type'    => 'sectionend',
			),

		);
	}

}

endif;

return new Alg_WC_PO_Settings_Automation();
