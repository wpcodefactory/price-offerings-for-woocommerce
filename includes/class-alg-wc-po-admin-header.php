<?php
/**
 * Price Offers for WooCommerce - Admin Header
 *
 * @version 3.6.0
 * @since   3.6.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_Admin_Header' ) ) :

class Alg_WC_PO_Admin_Header {

	/**
	 * Constructor.
	 *
	 * The bar at the top of the plugin's screens: settings, offers list, one offer.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );
		add_action( 'all_admin_notices', array( $this, 'output_for_offers' ), 0 );
	}

	/**
	 * is_settings_screen.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function is_settings_screen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		return (
			isset( $_GET['page'], $_GET['tab'] ) &&
			'wc-settings' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) &&
			'alg_wc_price_offerings' === sanitize_text_field( wp_unslash( $_GET['tab'] ) )
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * is_offers_screen.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function is_offers_screen() {
		$screen = ( function_exists( 'get_current_screen' ) ? get_current_screen() : false );
		return ( $screen && 'alg_wc_price_offer' === $screen->post_type );
	}

	/**
	 * enqueue_styles.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function enqueue_styles() {
		if ( ! $this->is_settings_screen() && ! $this->is_offers_screen() ) {
			return;
		}
		$file = 'assets/css/alg-wc-po-admin-screens' . ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min' ) . '.css';
		wp_enqueue_style(
			'alg-wc-price-offerings-admin-screens',
			alg_wc_po()->plugin_url() . '/' . $file,
			array(),
			alg_wc_po()->version . '.' . filemtime( alg_wc_po()->plugin_path() . '/' . $file ) // Caches must not serve an older file.
		);
	}

	/**
	 * output_for_offers.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function output_for_offers() {
		if ( $this->is_offers_screen() ) {
			$this->output();
		}
	}

	/**
	 * output.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 *
	 * @param   array  $groups  Tabs. See `Alg_WC_PO_Settings::get_section_groups()`.
	 * @param   string $current ID of the current section.
	 */
	function output( $groups = array(), $current = '' ) {
		$current_group = array();
		foreach ( $groups as $group ) {
			if ( isset( $group['sections'][ $current ] ) ) {
				$current_group = $group;
			}
		}
		$settings_url = admin_url( 'admin.php?page=wc-settings&tab=alg_wc_price_offerings' );
		?>
		<?php // The second class is for the scroll script of the WPFactory admin menu library. ?>
		<div class="alg-wc-po-header wpfam-woocommerce-layout__header<?php echo ( $groups ? ' has-tabs' : '' ); ?>">
			<div class="alg-wc-po-header__top">
				<img src="<?php echo esc_url( alg_wc_po()->plugin_url() . '/assets/images/icon.svg' ); ?>" alt="" width="40" height="40">
				<div class="alg-wc-po-header__name">
					<strong><?php esc_html_e( 'Name Your Price: Make Your Own Offer for WooCommerce', 'price-offerings-for-woocommerce' ); ?></strong>
					<span><?php
						/* Translators: %s: Version number. */
						echo esc_html( sprintf( __( 'Version %s', 'price-offerings-for-woocommerce' ), alg_wc_po()->version ) );
					?></span>
				</div>
				<div class="alg-wc-po-header__links">
					<?php echo wp_kses_post( alg_wc_po()->core->ai->pill() ); ?>
					<?php if ( ! $this->is_settings_screen() ) : ?>
						<?php if ( current_user_can( 'manage_woocommerce' ) ) : ?>
							<a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Settings', 'price-offerings-for-woocommerce' ); ?></a>
						<?php endif; ?>
					<?php else : ?>
						<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=alg_wc_price_offer' ) ); ?>"><?php esc_html_e( 'Offers', 'price-offerings-for-woocommerce' ); ?></a>
					<?php endif; ?>
					<a href="https://wpfactory.com/docs/name-your-price-make-offer/" target="_blank"><?php esc_html_e( 'Documentation', 'price-offerings-for-woocommerce' ); ?></a>
					<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'price-offerings-for-woocommerce' ); ?></a>
				</div>
			</div>
			<?php if ( $groups ) : ?>
				<nav class="alg-wc-po-header__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'price-offerings-for-woocommerce' ); ?>">
					<?php foreach ( $groups as $group ) : ?>
						<a href="<?php echo esc_url( $settings_url . '&section=' . key( $group['sections'] ) ); ?>"<?php echo ( $group === $current_group ? ' class="current" aria-current="' . ( count( $group['sections'] ) > 1 ? 'true' : 'page' ) . '"' : '' ); ?>><?php echo esc_html( $group['title'] ); ?></a>
					<?php endforeach; ?>
				</nav>
				<?php if ( $current_group && count( $current_group['sections'] ) > 1 ) : ?>
					<nav class="alg-wc-po-header__subtabs" aria-label="<?php echo esc_attr( $current_group['title'] ); ?>">
						<?php foreach ( $current_group['sections'] as $id => $label ) : ?>
							<a href="<?php echo esc_url( $settings_url . '&section=' . $id ); ?>"<?php echo ( (string) $id === (string) $current ? ' class="current" aria-current="page"' : '' ); ?>><?php echo esc_html( $label ); ?></a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

}

endif;

return new Alg_WC_PO_Admin_Header();
