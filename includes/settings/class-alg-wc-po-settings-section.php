<?php
/**
 * Price Offers for WooCommerce - Section Settings
 *
 * @version 3.6.0
 * @since   1.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_Settings_Section' ) ) :

class Alg_WC_PO_Settings_Section {

	/**
	 * id.
	 *
	 * @version 2.9.0
	 * @since   2.9.0
	 */
	public $id;

	/**
	 * desc.
	 *
	 * @version 2.9.0
	 * @since   2.9.0
	 */
	public $desc;

	/**
	 * Constructor.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function __construct() {
		add_filter(
			'woocommerce_get_sections_alg_wc_price_offerings',
			array( $this, 'settings_section' )
		);
		add_filter(
			'woocommerce_get_settings_alg_wc_price_offerings_' . $this->id,
			array( $this, 'get_settings' ),
			PHP_INT_MAX
		);
	}

	/**
	 * settings_section.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function settings_section( $sections ) {
		$sections[ $this->id ] = $this->desc;
		return $sections;
	}

	/**
	 * get_pro_note.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 *
	 * @return  string Empty in the Pro version.
	 */
	function get_pro_note() {
		return apply_filters( 'alg_wc_price_offerings_settings', sprintf(
			/* Translators: %s: Plugin link. */
			__( 'You will need %s to use this option.', 'price-offerings-for-woocommerce' ),
			'<a href="https://wpfactory.com/item/price-offers-for-woocommerce/" target="_blank">' .
				__( 'Name Your Price: Make Your Own Offer for WooCommerce Pro', 'price-offerings-for-woocommerce' ) .
			'</a>'
		) );
	}

	/**
	 * get_pro_attributes.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 *
	 * @return  array The attributes. The field is also locked if it is not the Pro version.
	 */
	function get_pro_attributes( $attributes ) {
		$locked = apply_filters( 'alg_wc_price_offerings_settings', array( 'disabled' => 'disabled' ) );
		return ( is_array( $locked ) ? array_merge( $attributes, $locked ) : $attributes );
	}

	/**
	 * placeholders_msg.
	 *
	 * @version 2.0.0
	 * @since   1.0.0
	 */
	function placeholders_msg( $values ) {
		return sprintf(
			/* Translators: %s: Placeholder name(s). */
			_n(
				'Available placeholder: %s.',
				'Available placeholders: %s.',
				count( $values ),
				'price-offerings-for-woocommerce'
			),
			'<code>' .
				implode( '</code>, <code>', $values ) .
			'</code>'
		);
	}

	/**
	 * get_terms.
	 *
	 * @version 2.2.4
	 * @since   1.0.0
	 */
	function get_terms( $args ) {
		if ( ! is_array( $args ) ) {
			$_taxonomy = $args;
			$args = array(
				'taxonomy'   => $_taxonomy,
				'orderby'    => 'name',
				'hide_empty' => false,
			);
		}
		global $wp_version;
		if ( version_compare( $wp_version, '4.5.0', '>=' ) ) {
			$_terms = get_terms( $args );
		} else {
			$_taxonomy = $args['taxonomy'];
			unset( $args['taxonomy'] );
			$_terms = get_terms( $_taxonomy, $args ); // phpcs:ignore WordPress.WP.DeprecatedParameters.Get_termsParam2Found
		}
		$_terms_options = array();
		if ( ! empty( $_terms ) && ! is_wp_error( $_terms ) ) {
			foreach ( $_terms as $_term ) {
				$_terms_options[ $_term->term_id ] = $_term->name . ' (' . $_term->slug . ')';
			}
		}
		return $_terms_options;
	}

}

endif;
