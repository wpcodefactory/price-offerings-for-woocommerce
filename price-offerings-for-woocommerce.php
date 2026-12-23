<?php
/**
 * Plugin Name: Name Your Price: Make Your Own Offer for WooCommerce
 * Plugin URI: https://wpfactory.com/item/price-offerings-for-woocommerce/
 * Description: Allows your customers to start product price negotiations with you.
 * Version: 3.5.3
 * Author: WPFactory
 * Author URI: https://wpfactory.com
 * Requires PHP: 7.3
 * Requires at least: 4.4
 * Text Domain: price-offerings-for-woocommerce
 * Domain Path: /langs
 * WC tested up to: 11.4
 * Requires Plugins: woocommerce
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package WPFactory\WC_Price_Offerings
 */

defined( 'ABSPATH' ) || exit;

if ( 'price-offerings-for-woocommerce.php' === basename( __FILE__ ) ) {
	/**
	 * Check if Pro plugin version is activated.
	 *
	 * @version 2.2.1
	 * @since   1.2.0
	 */
	$plugin = 'price-offerings-for-woocommerce-pro/price-offerings-for-woocommerce-pro.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	if (
		in_array( $plugin, (array) get_option( 'active_plugins', array() ), true ) ||
		(
			is_multisite() &&
			array_key_exists( $plugin, (array) get_site_option( 'active_sitewide_plugins', array() ) )
		)
	) {
		defined( 'ALG_WC_PO_FILE_FREE' ) || define( 'ALG_WC_PO_FILE_FREE', __FILE__ );
		return;
	}
}

/**
 * Plugin version.
 */
defined( 'ALG_WC_PO_VERSION' ) || define( 'ALG_WC_PO_VERSION', '3.5.3' );

/**
 * Plugin file.
 */
defined( 'ALG_WC_PO_FILE' ) || define( 'ALG_WC_PO_FILE', __FILE__ );

/**
 * Require main class file.
 */
require_once plugin_dir_path( __FILE__ ) . 'includes/class-alg-wc-po.php';

if ( ! function_exists( 'alg_wc_po' ) ) {
	/**
	 * Returns the main instance of Alg_WC_PO to prevent the need to use globals.
	 *
	 * @version 2.0.0
	 * @since   1.0.0
	 */
	function alg_wc_po() {
		return Alg_WC_PO::instance();
	}
}

/**
 * Initialize the plugin.
 */
add_action( 'plugins_loaded', 'alg_wc_po' );

/**
 * Registers the plugin activation hook.
 *
 * @version 3.1.0
 * @since   3.1.0
 */
register_activation_hook( ALG_WC_PO_FILE, 'Alg_WC_PO::activate' );
