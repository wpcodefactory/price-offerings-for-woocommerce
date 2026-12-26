<?php
/**
 * Price Offers for WooCommerce - Core Class
 *
 * @version 3.6.0
 * @since   1.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_Core' ) ) :

class Alg_WC_PO_Core {

	/**
	 * frontend.
	 *
	 * @version 2.2.3
	 * @since   2.2.3
	 */
	public $frontend = false;

	/**
	 * actions.
	 *
	 * @version 2.7.0
	 * @since   2.7.0
	 */
	public $actions;

	/**
	 * offer_meta_boxes.
	 *
	 * @version 3.1.0
	 * @since   3.1.0
	 */
	public $offer_meta_boxes;

	/**
	 * admin_header.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	public $admin_header;

	/**
	 * ai.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	public $ai;

	/**
	 * Constructor.
	 *
	 * @version 3.6.0
	 * @since   1.0.0
	 *
	 * @todo    (desc) list placeholders in the Actions meta box
	 * @todo    (dev) re-test empty values
	 * @todo    (feature) Offers list: filter, e.g., by product
	 * @todo    (dev) "New Offer" (manually by admin)?
	 * @todo    (dev) recheck multicurrency
	 */
	function __construct() {

		// Classes
		require_once plugin_dir_path( __FILE__ ) . 'classes/class-alg-wc-price-offer.php';
		require_once plugin_dir_path( __FILE__ ) . 'classes/class-alg-wc-po-emails.php';

		// Send emails in background
		add_action( 'alg_wc_price_offers_send_email', array( 'Alg_WC_PO_Emails', 'send_email' ), 10, 7 );

		// Custom post & statuses
		add_action( 'init', array( $this, 'create_post_type' ), 9 );
		add_action( 'init', array( $this, 'create_post_status' ), 9 );

		// Frontend
		$this->frontend = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-frontend.php';

		// Actions
		$this->actions = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-actions.php';

		// Payment gateways
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'payment_gateways' ) );

		// reCAPTCHA
		if ( $this->is_recaptcha_enabled() ) {
			add_action( 'wp_ajax_'        . 'alg_wc_price_offerings_recaptcha', array( $this, 'recaptcha_ajax' ) );
			add_action( 'wp_ajax_nopriv_' . 'alg_wc_price_offerings_recaptcha', array( $this, 'recaptcha_ajax' ) );
		}

		// REST API
		$this->maybe_init_rest_api();

		// "My offers" tab in "My account"
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-my-account.php';

		// Privacy
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-privacy.php';

		// AI
		$this->ai = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-ai.php';

		// Offer meta boxes
		$this->offer_meta_boxes = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-meta-boxes-offer.php';

		// Admin
		if ( is_admin() ) {

			// Product meta boxes
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-meta-boxes-product.php';

			// Header of the plugin's screens
			$this->admin_header = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-admin-header.php';

			// Offers list: search, bulk actions
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-offers-list.php';

			// CSS
			add_action( 'admin_enqueue_scripts', array( $this, 'admin_css' ) );

			// Custom post columns
			add_filter( 'manage_edit-alg_wc_price_offer_columns', array( $this, 'modify_columns' ) );
			add_action( 'manage_alg_wc_price_offer_posts_custom_column', array( $this, 'render_columns' ), 10, 2 );

			// Custom post actions
			add_filter( 'bulk_actions-edit-alg_wc_price_offer', array( $this, 'filter_bulk_actions' ) );
			add_filter( 'post_row_actions', array( $this, 'filter_row_actions' ), 10, 2 );

			// Add screens to WooCommerce screen IDs
			add_filter( 'woocommerce_screen_ids', array( $this, 'add_screen_ids' ) );

			// Disable "Add new"
			add_action( 'admin_menu', array( $this, 'disable_new_posts_submenu' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'disable_new_posts_buttons' ) );
			add_action( 'admin_bar_menu', array( $this, 'disable_new_posts_admin_bar' ), PHP_INT_MAX );

			// Admin loaded
			do_action( 'alg_wc_price_offerings_admin_loaded', $this );

		}

		// Core loaded
		do_action( 'alg_wc_price_offerings_core_loaded', $this );

	}

	/**
	 * is_recaptcha_enabled.
	 *
	 * @version 2.9.9
	 * @since   2.9.9
	 */
	function is_recaptcha_enabled() {
		$form_options = get_option( 'alg_wc_price_offerings_form', array() );
		$form_options = array_merge( array(
			'enabled_fields' => array( 'customer_name', 'customer_message', 'customer_copy' ),
		), $form_options );
		return ( in_array( 'recaptcha', $form_options['enabled_fields'] ) );
	}

	/**
	 * verify_recaptcha.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function verify_recaptcha( $response ) {
		$form_options = get_option( 'alg_wc_price_offerings_form', array() );
		$form_options = array_merge( array( 'recaptcha_secret_key' => '' ), $form_options );
		if ( '' === $response || '' === $form_options['recaptcha_secret_key'] ) {
			return false;
		}

		$http_response = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', array(
			'body' => array(
				'secret'   => $form_options['recaptcha_secret_key'],
				'response' => $response,
			),
		) );

		$verify = (
			(
				! is_wp_error( $http_response ) &&
				200 === wp_remote_retrieve_response_code( $http_response )
			) ?
			json_decode( wp_remote_retrieve_body( $http_response ) ) :
			false
		);

		return ( ! empty( $verify->success ) );
	}

	/**
	 * is_recaptcha_passed.
	 *
	 * Google checks each response only once. The response that was checked in the browser is remembered for the form.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function is_recaptcha_passed( $response ) {
		$key = 'alg_wc_po_rc_' . md5( $response );
		if ( '' !== $response && get_transient( $key ) ) {
			delete_transient( $key );
			return true;
		}
		return $this->verify_recaptcha( $response );
	}

	/**
	 * reCAPTCHA AJAX.
	 *
	 * @version 3.6.0
	 * @since   2.9.9
	 */
	function recaptcha_ajax() {
		$res = 0;

		if ( isset( $_POST['recaptcha_response'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$response = sanitize_text_field( wp_unslash( $_POST['recaptcha_response'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

			if ( $this->verify_recaptcha( $response ) ) {
				set_transient( 'alg_wc_po_rc_' . md5( $response ), 1, 10 * MINUTE_IN_SECONDS );
				$res = 1;
			}
		}

		echo (int) $res;
		die();
	}

	/**
	 * payment_gateways.
	 *
	 * @version 2.9.8
	 * @since   2.9.8
	 */
	function payment_gateways( $gateways ) {
		$selected_gateways = get_option( 'alg_wc_po_payment_gateways', array() );
		if (
			! empty( $selected_gateways ) &&
			isset( WC()->cart )
		) {

			// Check if there are any "price offer" items in the cart
			$is_price_offer_in_cart = false;
			foreach ( WC()->cart->get_cart() as $item_key => $item ) {
				if ( isset( $item['alg_wc_price_offer_id'] ) ) {
					$is_price_offer_in_cart = true;
					break;
				}
			}

			// Disable payment gateways
			if ( $is_price_offer_in_cart ) {
				$action   = get_option( 'alg_wc_po_payment_gateways_action', 'exclude' );
				$gateways = ( 'exclude' === $action ?
					array_diff_key(      $gateways, array_flip( $selected_gateways ) ) :
					array_intersect_key( $gateways, array_flip( $selected_gateways ) )
				);
			}

		}
		return $gateways;
	}

	/**
	 * maybe_init_rest_api.
	 *
	 * @version 3.5.0
	 * @since   2.9.0
	 *
	 * @see     https://github.com/woocommerce/woocommerce/blob/8.8.2/plugins/woocommerce/includes/rest-api/Server.php#L59
	 */
	function maybe_init_rest_api() {
		if ( 'yes' === get_option( 'alg_wc_po_rest_api_enabled', 'no' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'rest/class-alg-wc-po-rest-controller.php';
			require_once plugin_dir_path( __FILE__ ) . 'rest/class-alg-wc-po-rest.php';
			add_filter(
				'woocommerce_rest_api_get_rest_namespaces',
				array( $this, 'add_rest_controller' )
			);
		}
	}

	/**
	 * add_rest_controller.
	 *
	 * @version 3.5.0
	 * @since   2.9.0
	 */
	function add_rest_controller( $controllers ) {
		$controllers['wc/v3']['alg_wc_price_offers'] = 'Alg_WC_PO_REST_Controller';
		return $controllers;
	}

	/**
	 * get_default_email_from_name.
	 *
	 * @version 2.7.0
	 * @since   2.7.0
	 */
	function get_default_email_from_name() {
		$wc_option = WC_Emails::instance()->get_from_name();
		return ( '' === $wc_option ? get_bloginfo( 'name', 'display' ) : $wc_option );
	}

	/**
	 * get_default_email_from_address.
	 *
	 * @version 2.7.0
	 * @since   2.7.0
	 */
	function get_default_email_from_address() {
		$wc_option = WC_Emails::instance()->get_from_address();
		return ( '' === $wc_option ? get_bloginfo( 'admin_email' ) : $wc_option );
	}

	/**
	 * get_email_from_name.
	 *
	 * @version 2.7.0
	 * @since   2.7.0
	 */
	function get_email_from_name() {
		$option = get_option( 'alg_wc_po_actions_email_from_name', '' );
		return ( '' === $option ? $this->get_default_email_from_name() : $option );
	}

	/**
	 * get_email_from_address.
	 *
	 * @version 2.7.0
	 * @since   2.7.0
	 */
	function get_email_from_address() {
		$option = get_option( 'alg_wc_po_actions_email_from_address', '' );
		return ( '' === $option ? $this->get_default_email_from_address() : $option );
	}

	/**
	 * disable_new_posts_submenu.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function disable_new_posts_submenu() {
		global $submenu;
		unset( $submenu['edit.php?post_type=alg_wc_price_offer'][10] );
	}

	/**
	 * disable_new_posts_buttons.
	 *
	 * @version 3.5.0
	 * @since   2.0.0
	 *
	 * @todo    (v3.5.0) rename the CSS file to, e.g., `alg-wc-po-admin-new-posts.css`? or merge all admin CSS into a single file?
	 */
	function disable_new_posts_buttons() {
		if (
			! $this->is_admin_price_offer_list_screen() &&
			! $this->is_admin_single_price_offer_screen()
		) {
			return;
		}

		$min_suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min' );

		wp_enqueue_style(
			'alg-wc-price-offerings-admin',
			alg_wc_po()->plugin_url() . '/assets/css/alg-wc-po-admin' . $min_suffix . '.css',
			array(),
			alg_wc_po()->version
		);
	}

	/**
	 * disable_new_posts_admin_bar.
	 *
	 * @version 3.3.3
	 * @since   3.3.3
	 */
	function disable_new_posts_admin_bar( $wp_admin_bar ) {
		$wp_admin_bar->remove_node( 'new-alg_wc_price_offer' );
	}

	/**
	 * is_admin_price_offer_list_screen.
	 *
	 * @version 3.5.0
	 * @since   3.5.0
	 */
	function is_admin_price_offer_list_screen() {
		global $pagenow;
		return (
			'edit.php' === $pagenow &&
			isset( $_GET['post_type'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'alg_wc_price_offer' === sanitize_text_field( wp_unslash( $_GET['post_type'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		);
	}

	/**
	 * is_admin_single_price_offer_screen.
	 *
	 * @version 3.5.0
	 * @since   3.5.0
	 */
	function is_admin_single_price_offer_screen() {
		global $pagenow;
		return (
			'post.php' === $pagenow &&
			( $id = get_the_ID() ) &&
			'alg_wc_price_offer' === get_post_type( $id )
		);
	}

	/**
	 * admin_css.
	 *
	 * @version 3.5.0
	 * @since   2.0.0
	 *
	 * @todo    (v3.5.0) load only when necessary (offer list, product edit pages)?
	 * @todo    (v3.5.0) load for dokan (frontend)?
	 * @todo    (dev) `alg_wc_po_counter`: different color?
	 */
	function admin_css() {
		$min_suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min' );

		wp_enqueue_style(
			'alg-wc-price-offerings-admin-status',
			alg_wc_po()->plugin_url() . '/assets/css/alg-wc-po-admin-status' . $min_suffix . '.css',
			array(),
			alg_wc_po()->version
		);
	}

	/**
	 * filter_bulk_actions.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function filter_bulk_actions( $actions ) {
		unset( $actions['edit'] );
		return $actions;
	}

	/**
	 * filter_row_actions.
	 *
	 * @version 3.0.0
	 * @since   2.0.0
	 */
	function filter_row_actions( $actions, $post ) {
		if ( 'alg_wc_price_offer' === $post->post_type ) {
			$_actions = array();
			$_actions['edit']  = ( $actions['edit']  ?? null );
			$_actions['trash'] = ( $actions['trash'] ?? null );
			return $_actions;
		}
		return $actions;
	}

	/**
	 * modify_columns.
	 *
	 * @version 2.1.0
	 * @since   2.0.0
	 *
	 * @todo    (feature) sortable
	 * @todo    (dev) more columns?
	 */
	function modify_columns( $columns ) {
		unset( $columns['date'] );
		$columns['date_created'] = esc_html__( 'Created', 'price-offerings-for-woocommerce' );
		$columns['status']       = esc_html__( 'Status', 'price-offerings-for-woocommerce' );
		$columns['customer']     = esc_html__( 'Customer', 'price-offerings-for-woocommerce' );
		$columns['product']      = esc_html__( 'Product', 'price-offerings-for-woocommerce' );
		$columns['product_sku']  = esc_html__( 'SKU', 'price-offerings-for-woocommerce' );
		$columns['price']        = esc_html__( 'Price', 'price-offerings-for-woocommerce' );
		return $columns;
	}

	/**
	 * render_columns.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) links?
	 */
	function render_columns( $column, $postid ) {
		$offer = new Alg_WC_Price_Offer( $postid );
		if ( $offer->exists() ) {
			switch ( $column ) {

				case 'date_created':
					echo wp_kses(
						$offer->get_human_time_diff_date_label(),
						array( 'time' => array( 'datetime' => array(), 'title' => array() ) )
					);
					break;

				case 'customer':
					echo esc_html( $offer->get_customer_email() );
					break;

				case 'product':
					echo wp_kses_post( $offer->get_product_name_admin_link() );
					break;

				case 'product_sku':
					echo esc_html( $offer->get_product_sku() );
					break;

				case 'price':
					echo wp_kses( $offer->get_price_summary(), self::get_price_allowed_html() );
					break;

				case 'status':
					echo wp_kses_post( $offer->get_status_label() );
					break;

			}
		}
	}

	/**
	 * get_post_type_capabilities.
	 *
	 * Offers have names, emails and phones of shoppers, so only the users who can edit posts of others see them (e.g., editors and shop managers).
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_post_type_capabilities() {
		return apply_filters( 'alg_wc_po_post_type_capabilities', array(
			'edit_posts'   => 'edit_others_posts',
			'delete_posts' => 'delete_others_posts',
		) );
	}

	/**
	 * create_post_type.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 *
	 * @see     https://developer.wordpress.org/reference/functions/register_post_type/
	 *
	 * @todo    (dev) re-check `capabilities` and `capability_type`
	 */
	function create_post_type() {
		register_post_type( 'alg_wc_price_offer',
			array(
				'labels'             => array(
					'name'                    => _x( 'Offers', 'post type general name', 'price-offerings-for-woocommerce' ),
					'singular_name'           => _x( 'Offer', 'post type singular name', 'price-offerings-for-woocommerce' ),
					'menu_name'               => _x( 'Offers', 'admin menu', 'price-offerings-for-woocommerce' ),
					'name_admin_bar'          => _x( 'Offer', 'add new on admin bar', 'price-offerings-for-woocommerce' ),
					'add_new'                 => _x( 'Add New', 'offer', 'price-offerings-for-woocommerce' ),
					'add_new_item'            => __( 'Add New Offer', 'price-offerings-for-woocommerce' ),
					'new_item'                => __( 'New Offer', 'price-offerings-for-woocommerce' ),
					'edit_item'               => __( 'Edit Offer', 'price-offerings-for-woocommerce' ),
					'view_item'               => __( 'View Offer', 'price-offerings-for-woocommerce' ),
					'all_items'               => __( 'All Offers', 'price-offerings-for-woocommerce' ),
					'search_items'            => __( 'Search Offers', 'price-offerings-for-woocommerce' ),
					'parent_item_colon'       => __( 'Parent Offers:', 'price-offerings-for-woocommerce' ),
					'not_found'               => __( 'No offers found.', 'price-offerings-for-woocommerce' ),
					'not_found_in_trash'      => __( 'No offers found in Trash.', 'price-offerings-for-woocommerce' ),
				),
				'description'        => __( 'WooCommerce price offer', 'price-offerings-for-woocommerce' ),
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'query_var'          => false,
				'capabilities'       => $this->get_post_type_capabilities(),
				'map_meta_cap'       => true,
				'has_archive'        => false,
				'hierarchical'       => false,
				'menu_position'      => null,
				'supports'           => false,
				'menu_icon'          => 'dashicons-money',
			)
		);
	}

	/**
	 * get_product_meta_box_columns.
	 *
	 * @version 2.5.0
	 * @since   1.0.0
	 *
	 * @todo    (dev) move to another class/file?
	 */
	static function get_product_meta_box_columns() {
		return array(
			'title'            => esc_html__( 'Offer', 'price-offerings-for-woocommerce' ),
			'status'           => esc_html__( 'Status', 'price-offerings-for-woocommerce' ),
			'date'             => esc_html__( 'Created', 'price-offerings-for-woocommerce' ),
			'offered_price'    => esc_html__( 'Price', 'price-offerings-for-woocommerce' ),
			'quantity'         => esc_html__( 'Quantity', 'price-offerings-for-woocommerce' ),
			'customer_message' => esc_html__( 'Message', 'price-offerings-for-woocommerce' ),
			'customer_name'    => esc_html__( 'Name', 'price-offerings-for-woocommerce' ),
			'customer_phone'   => esc_html__( 'Phone', 'price-offerings-for-woocommerce' ),
			'customer_email'   => esc_html__( 'Email', 'price-offerings-for-woocommerce' ),
			'customer_id'      => esc_html__( 'Customer ID', 'price-offerings-for-woocommerce' ),
			'user_ip'          => esc_html__( 'User IP', 'price-offerings-for-woocommerce' ),
			'user_agent'       => esc_html__( 'User Agent', 'price-offerings-for-woocommerce' ),
			'sent_to'          => esc_html__( 'Sent to', 'price-offerings-for-woocommerce' ),
		);
	}

	/**
	 * get_default_action_option_values.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) move to another class/file?
	 * @todo    (dev) `esc_html__`?
	 */
	static function get_default_action_option_values() {

		$signature = __( 'Regards,', 'price-offerings-for-woocommerce' ) . PHP_EOL .
			/* Translators: %s: Site title. */
			sprintf( __( 'All at %s', 'price-offerings-for-woocommerce' ), '{site_title}' ) . PHP_EOL .
			'{site_url}';

		return array(

			'reject_default_email_subject' => '[{site_title}]: ' . __( 'Offer rejected', 'price-offerings-for-woocommerce' ),
			'reject_default_email_heading' => __( 'Offer rejected', 'price-offerings-for-woocommerce' ),
			'reject_default_email_content' => __( 'Hi, %customer_name%,', 'price-offerings-for-woocommerce' ) . PHP_EOL . PHP_EOL . // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
				__( 'We are sorry to inform you, but your offer to buy "%product_title%" for %offered_price% has been rejected.', 'price-offerings-for-woocommerce' ) . PHP_EOL . PHP_EOL . // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
				$signature,

			'accept_default_email_subject' => '[{site_title}]: ' . __( 'Offer accepted', 'price-offerings-for-woocommerce' ),
			'accept_default_email_heading' => __( 'Offer accepted', 'price-offerings-for-woocommerce' ),
			'accept_default_email_content' => __( 'Hi, %customer_name%,', 'price-offerings-for-woocommerce' ) . PHP_EOL . PHP_EOL . // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
				__( 'We are happy to inform you that your offer has been accepted. You can buy "%product_title%" for %offered_price% by clicking <a href="%add_to_cart_url%">this link</a>.', 'price-offerings-for-woocommerce' ) . PHP_EOL . PHP_EOL . // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
				$signature,

			'counter_default_email_subject' => '[{site_title}]: ' . __( 'Counter offer', 'price-offerings-for-woocommerce' ),
			'counter_default_email_heading' => __( 'Counter offer', 'price-offerings-for-woocommerce' ),
			'counter_default_email_content' => __( 'Hi, %customer_name%,', 'price-offerings-for-woocommerce' ) . PHP_EOL . PHP_EOL . // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
				__( 'Unfortunately, we can\'t go that low, but we can offer it to you for %counter_price%. You can buy "%product_title%" for %counter_price% by clicking <a href="%add_to_cart_url%">this link</a>.', 'price-offerings-for-woocommerce' ) . PHP_EOL . PHP_EOL . // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment, WordPress.WP.I18n.UnorderedPlaceholdersText
				$signature,

		);
	}

	/**
	 * get_default_reminder_options.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	static function get_default_reminder_options() {
		return array(
			'subject' => '[{site_title}]: ' . __( 'Your offer ends soon', 'price-offerings-for-woocommerce' ),
			'heading' => __( 'Your offer ends soon', 'price-offerings-for-woocommerce' ),
			'content' => __( 'Hi, %customer_name%,', 'price-offerings-for-woocommerce' ) . PHP_EOL . PHP_EOL . // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
				__( 'You can buy "%product_title%" for %accepted_price% until %valid_until%. <a href="%add_to_cart_url%">Add it to your cart</a>.', 'price-offerings-for-woocommerce' ) . PHP_EOL . PHP_EOL . // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment, WordPress.WP.I18n.UnorderedPlaceholdersText
				__( 'Regards,', 'price-offerings-for-woocommerce' ) . PHP_EOL .
				/* Translators: %s: Site title. */
				sprintf( __( 'All at %s', 'price-offerings-for-woocommerce' ), '{site_title}' ) . PHP_EOL .
				'{site_url}',
		);
	}

	/**
	 * get_actions.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	static function get_actions() {
		$actions = array(
			'open'     => esc_html__( 'Open', 'price-offerings-for-woocommerce' ),
			'reject'   => esc_html__( 'Reject', 'price-offerings-for-woocommerce' ),
			'accept'   => esc_html__( 'Accept', 'price-offerings-for-woocommerce' ),
			'counter'  => esc_html__( 'Counter', 'price-offerings-for-woocommerce' ),
			'cancel'   => esc_html__( 'Cancel', 'price-offerings-for-woocommerce' ),
			'complete' => esc_html__( 'Complete', 'price-offerings-for-woocommerce' ),
		);
		return $actions;
	}

	/**
	 * get_statuses.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function get_statuses() {
		return array(
			'alg_wc_po_open'     => esc_html__( 'Open', 'price-offerings-for-woocommerce' ),
			'alg_wc_po_reject'   => esc_html__( 'Rejected', 'price-offerings-for-woocommerce' ),
			'alg_wc_po_accept'   => esc_html__( 'Accepted', 'price-offerings-for-woocommerce' ),
			'alg_wc_po_counter'  => esc_html__( 'Counter', 'price-offerings-for-woocommerce' ),
			'alg_wc_po_cancel'   => esc_html__( 'Cancelled', 'price-offerings-for-woocommerce' ),
			'alg_wc_po_complete' => esc_html__( 'Completed', 'price-offerings-for-woocommerce' ),
		);
	}

	/**
	 * create_post_status.
	 *
	 * @version 3.5.1
	 * @since   2.0.0
	 *
	 * @see     https://developer.wordpress.org/reference/functions/register_post_status/
	 *
	 * @todo    (dev) recheck args
	 */
	function create_post_status() {
		$label_counts = array(
			/* Translators: %s: Number of offers. */
			'alg_wc_po_open'     => _n_noop(
				'Open <span class="count">(%s)</span>',
				'Open <span class="count">(%s)</span>',
				'price-offerings-for-woocommerce'
			),
			/* Translators: %s: Number of offers. */
			'alg_wc_po_reject'   => _n_noop(
				'Rejected <span class="count">(%s)</span>',
				'Rejected <span class="count">(%s)</span>',
				'price-offerings-for-woocommerce'
			),
			/* Translators: %s: Number of offers. */
			'alg_wc_po_accept'   => _n_noop(
				'Accepted <span class="count">(%s)</span>',
				'Accepted <span class="count">(%s)</span>',
				'price-offerings-for-woocommerce'
			),
			/* Translators: %s: Number of offers. */
			'alg_wc_po_counter'  => _n_noop(
				'Counter <span class="count">(%s)</span>',
				'Counter <span class="count">(%s)</span>',
				'price-offerings-for-woocommerce'
			),
			/* Translators: %s: Number of offers. */
			'alg_wc_po_cancel'   => _n_noop(
				'Cancelled <span class="count">(%s)</span>',
				'Cancelled <span class="count">(%s)</span>',
				'price-offerings-for-woocommerce'
			),
			/* Translators: %s: Number of offers. */
			'alg_wc_po_complete' => _n_noop(
				'Completed <span class="count">(%s)</span>',
				'Completed <span class="count">(%s)</span>',
				'price-offerings-for-woocommerce'
			),
		);

		foreach ( $this->get_statuses() as $id => $title ) {
			register_post_status( $id, array(
				'label'                     => $title,
				'public'                    => true,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'label_count'               => (
					$label_counts[ $id ] ??
					/* Translators: %s: Number of offers. */
					_n_noop(
						'Offer <span class="count">(%s)</span>',
						'Offers <span class="count">(%s)</span>',
						'price-offerings-for-woocommerce'
					)
				),
			) );
		}
	}

	/**
	 * get_date_format().
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	static function get_date_format() {
		return get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
	}

	/**
	 * get_price_allowed_html.
	 *
	 * @version 3.5.0
	 * @since   3.5.0
	 */
	static function get_price_allowed_html() {
		$allowed_html                      = wp_kses_allowed_html( 'post' );
		$allowed_html['bdi']               = array();
		$allowed_html['span']['translate'] = true;
		return $allowed_html;
	}

	/**
	 * add_screen_ids.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function add_screen_ids( $screen_ids ) {
		$screen_ids[] = 'alg_wc_price_offer';
		$screen_ids[] = 'edit-alg_wc_price_offer';
		return $screen_ids;
	}

	/**
	 * create_price_offer.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 *
	 * @see     https://developer.wordpress.org/reference/functions/wp_insert_post/
	 */
	static function create_price_offer( $status = false, $time = false, $meta = false ) {

		// Insert post
		$id = wp_insert_post( array(
			'post_type'   => 'alg_wc_price_offer',
			'post_status' => ( $status ? $status : 'alg_wc_po_open' ),
			'post_date'   => ( $time ? date( 'Y-m-d H:i:s', $time ) : null ), // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
		) );

		if ( $id ) {

			// Post title
			wp_update_post( array( 'ID' => $id, 'post_title' => '#' . $id ) );

			// Meta
			if ( $meta ) {
				foreach ( $meta as $key => $value ) {
					update_post_meta( $id, $key, $value );
				}
			}

			// Message
			if ( isset( $meta['customer_message'] ) && '' !== $meta['customer_message'] ) {
				if ( ( $offer = new Alg_WC_Price_Offer( $id ) ) ) {
					$offer->add_message( array(
						'user_id'      => $offer->get_customer_id(),
						'author'       => $offer->get_customer_name(),
						'author_email' => $offer->get_customer_email(),
						'content'      => $offer->get_customer_message(),
						'time'         => $offer->get_timestamp(),
					) );
				}
			}

			// Success
			return $id;
		}

		// Error
		return false;
	}

	/**
	 * get_product_offers.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) `meta_query`: replace with `meta_key` and `meta_value`?
	 */
	static function get_product_offers( $product_id = false ) {
		$offers = array();

		// Include offers for variations
		$product_id  = ( $product_id ? $product_id : get_the_ID() );
		$product     = wc_get_product( $product_id );
		$product_ids = array_merge(
			array( $product_id ),
			( $product && $product->is_type( 'variable' ) ? $product->get_children() : array() )
		);

		$query_args = array(
			'post_type'      => 'alg_wc_price_offer',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => 'product_id',
					'value'   => $product_ids,
					'compare' => 'IN',
				),
			),
		);

		$query = new WP_Query( $query_args );
		if ( $query->have_posts() ) {
			foreach ( $query->posts as $offer_id ) {
				$offer = new Alg_WC_Price_Offer( $offer_id );
				if ( $offer->exists() ) {
					$offers[ $offer_id ] = $offer;
				}
			}
		}

		return $offers;
	}

	/**
	 * is_duplicate.
	 *
	 * @version 2.9.3
	 * @since   2.9.3
	 *
	 * @todo    (dev) `offer_timestamp`, e.g., check 30-day old statuses only
	 */
	static function is_duplicate( $price_offer ) {

		// Statuses
		$post_status = get_option( 'alg_wc_po_prevent_duplicate_offers_post_status', array(
			'alg_wc_po_open',
		) );
		if ( empty( $post_status ) ) {
			$post_status = array( 'alg_wc_po_open' );
		}

		// Meta query
		$keys = get_option( 'alg_wc_po_prevent_duplicate_offers_keys', array(
			'product_id',
			'customer_id',
			'user_ip',
			'offered_price',
			'currency_code',
			'quantity',
		) );
		$meta_query = array();
		foreach ( $keys as $key ) {
			if ( isset( $price_offer[ $key ] ) ) {
				$meta_query[] = array(
					'key'   => $key,
					'value' => $price_offer[ $key ],
				);
			}
		}
		if ( count( $meta_query ) > 1 ) {
			$meta_query['relation'] = 'AND';
		}

		// Query args
		$query_args = array(
			'post_type'      => 'alg_wc_price_offer',
			'post_status'    => $post_status,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		);
		if ( ! empty( $meta_query ) ) {
			$query_args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
		$query_args = apply_filters( 'alg_wc_po_duplicate_query_args', $query_args );

		// Query
		$query = new WP_Query( $query_args );

		// Result
		return $query->have_posts();

	}

}

endif;

return new Alg_WC_PO_Core();
