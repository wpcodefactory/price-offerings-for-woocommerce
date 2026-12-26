<?php
/**
 * Price Offers for WooCommerce - Settings
 *
 * @version 3.6.0
 * @since   1.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_Settings' ) ) :

class Alg_WC_PO_Settings extends WC_Settings_Page {

	/**
	 * Constructor.
	 *
	 * @version 3.6.0
	 * @since   1.0.0
	 */
	function __construct() {

		$this->id    = 'alg_wc_price_offerings';
		$this->label = __( 'Price Offers', 'price-offerings-for-woocommerce' );
		parent::__construct();

		// Sections
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-settings-section.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-settings-general.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-settings-button.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-settings-form.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-settings-styling.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-settings-email.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-settings-actions.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-settings-admin.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-settings-automation.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-settings-advanced.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-po-settings-compatibility.php';

		// Header
		add_action( 'all_admin_notices', array( $this, 'output_header' ), 0 );

	}

	/**
	 * output_header.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function output_header() {
		$header = alg_wc_po()->core->admin_header;
		if ( ! $header || ! $header->is_settings_screen() ) {
			return;
		}
		global $current_section;
		$this->remove_library_title();
		$header->output( $this->get_section_groups( $this->get_sections() ), (string) $current_section );
	}

	/**
	 * get_section_groups.
	 *
	 * The tabs in the header. A section that is not in a group gets its own tab. The order of the sections is not changed.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_section_groups( $sections ) {
		$titles = array(
			'form'     => __( 'Button and Form', 'price-offerings-for-woocommerce' ),
			'emails'   => __( 'Emails', 'price-offerings-for-woocommerce' ),
			'advanced' => __( 'More', 'price-offerings-for-woocommerce' ),
		);
		$section_groups = apply_filters( 'alg_wc_po_section_groups', array(
			'button'        => 'form',
			'form'          => 'form',
			'styling'       => 'form',
			'email'         => 'emails',
			'actions'       => 'emails',
			'advanced'      => 'advanced',
			'compatibility' => 'advanced',
		) );
		$groups = array();
		foreach ( $sections as $id => $label ) {
			$group = ( isset( $section_groups[ $id ], $titles[ $section_groups[ $id ] ] ) ? $section_groups[ $id ] : '' );
			$key   = ( '' !== $group ? 'group_' . $group : 'section_' . $id );
			if ( ! isset( $groups[ $key ] ) ) {
				$groups[ $key ] = array(
					'title'    => ( '' !== $group ? $titles[ $group ] : $label ),
					'sections' => array(),
				);
			}
			$groups[ $key ]['sections'][ $id ] = $label;
		}
		return $groups;
	}

	/**
	 * remove_library_title.
	 *
	 * Removes the logo and title that the WPFactory admin menu library prints. For the plugin's settings tab only.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function remove_library_title() {
		global $wp_filter;
		if ( empty( $wp_filter['all_admin_notices'] ) ) {
			return;
		}
		foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = $callback['function'];
				if (
					is_array( $function ) &&
					is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
					'add_page_title' === $function[1]
				) {
					remove_action( 'all_admin_notices', $function, $priority );
				}
			}
		}
	}

	/**
	 * output_sections.
	 *
	 * The sections are tabs in the header.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 *
	 * @see     Alg_WC_PO_Settings::output_header()
	 */
	function output_sections() {}

	/**
	 * output.
	 *
	 * Each group of settings is a card. The settings themselves are not changed.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function output() {
		$pro_box = apply_filters( 'alg_wc_price_offerings_settings', $this->get_pro_box_html() );
		echo '<div class="alg-wc-po' . ( '' !== $pro_box ? ' has-pro-box' : '' ) . '">';
		echo wp_kses_post( $pro_box );
		echo '<div class="alg-wc-po-main">';
		foreach ( $this->get_settings() as $field ) {
			if ( 'title' === $field['type'] ) {
				echo '<div class="alg-wc-po-card">';
			}
			if ( $this->is_locked( $field ) ) {
				ob_start();
				WC_Admin_Settings::output_fields( array( $field ) );
				echo preg_replace( '/<\\/th>/', $this->get_pro_badge_html() . '</th>', ob_get_clean(), 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				WC_Admin_Settings::output_fields( array( $field ) );
			}
			if ( 'sectionend' === $field['type'] ) {
				echo '</div>';
			}
		}
		echo '</div></div>';
	}

	/**
	 * is_locked.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function is_locked( $field ) {
		return ( isset( $field['custom_attributes'] ) && is_array( $field['custom_attributes'] ) && isset( $field['custom_attributes']['disabled'] ) );
	}

	/**
	 * get_pro_url.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_pro_url() {
		return 'https://wpfactory.com/item/price-offers-for-woocommerce/';
	}

	/**
	 * get_pro_badge_html.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_pro_badge_html() {
		return ' <a class="alg-wc-po-pro-badge" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Pro', 'price-offerings-for-woocommerce' ) . '</a>';
	}

	/**
	 * get_pro_box_html.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_pro_box_html() {
		$features = array(
			__( 'Offers for selected products, variations and categories', 'price-offerings-for-woocommerce' ),
			__( 'Different limits for each product', 'price-offerings-for-woocommerce' ),
			__( 'Accept and reject offers automatically, by price or by % of the product price', 'price-offerings-for-woocommerce' ),
			__( 'A minimum offer as % of the product price', 'price-offerings-for-woocommerce' ),
			__( 'Offers that expire, with a reminder email', 'price-offerings-for-woocommerce' ),
			__( 'Offers in the Dokan vendor dashboard', 'price-offerings-for-woocommerce' ),
		);
		return '<div class="alg-wc-po-card alg-wc-po-pro-box">' .
			'<h2>' . esc_html__( 'Do more with Pro', 'price-offerings-for-woocommerce' ) . '</h2>' .
			'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
			'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'price-offerings-for-woocommerce' ) . '</a>' .
		'</div>';
	}

	/**
	 * save_settings_for_current_section.
	 *
	 * Locked fields are not sent by the browser. Without this, their saved values would be replaced with empty values.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	protected function save_settings_for_current_section() {
		WC_Admin_Settings::save_fields( array_values( array_filter( $this->get_settings(), function ( $field ) {
			return ! $this->is_locked( $field );
		} ) ) );
	}

	/**
	 * get_settings.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function get_settings() {
		global $current_section;
		return array_merge(
			apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			array(
				array(
					'title'     => __( 'Reset Settings', 'price-offerings-for-woocommerce' ),
					'type'      => 'title',
					'id'        => $this->id . '_' . $current_section . '_reset_options',
				),
				array(
					'title'     => __( 'Reset section settings', 'price-offerings-for-woocommerce' ),
					'desc'      => '<strong>' . __( 'Reset', 'price-offerings-for-woocommerce' ) . '</strong>',
					'desc_tip'  => __( 'Check the box and save changes to reset.', 'price-offerings-for-woocommerce' ),
					'id'        => $this->id . '_' . $current_section . '_reset',
					'default'   => 'no',
					'type'      => 'checkbox',
				),
				array(
					'type'      => 'sectionend',
					'id'        => $this->id . '_' . $current_section . '_reset_options',
				),
			)
		);
	}

	/**
	 * maybe_reset_settings.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function maybe_reset_settings() {
		global $current_section;
		if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
			foreach ( $this->get_settings() as $value ) {
				if ( isset( $value['id'] ) ) {
					$id = explode( '[', $value['id'] );
					delete_option( $id[0] );
				}
			}
			add_action(
				'admin_notices',
				array( $this, 'admin_notices_settings_reset_success' ),
				PHP_INT_MAX
			);
		}
	}

	/**
	 * admin_notices_settings_reset_success.
	 *
	 * @version 3.3.1
	 * @since   1.0.0
	 */
	function admin_notices_settings_reset_success() {
		echo '<div class="notice notice-success is-dismissible"><p><strong>' .
			esc_html__( 'Your settings have been reset.', 'price-offerings-for-woocommerce' ) .
		'</strong></p></div>';
	}

	/**
	 * save.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function save() {
		parent::save();
		$this->maybe_reset_settings();
	}

}

endif;

return new Alg_WC_PO_Settings();
