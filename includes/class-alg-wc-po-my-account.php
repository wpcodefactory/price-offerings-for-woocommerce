<?php
/**
 * Price Offers for WooCommerce - My Account
 *
 * @version 3.6.0
 * @since   3.6.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_My_Account' ) ) :

class Alg_WC_PO_My_Account {

	/**
	 * endpoint.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	public $endpoint = 'price-offers';

	/**
	 * Constructor.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function __construct() {

		// Permalinks are updated on the next page load after the option was changed
		foreach ( array( 'add_option_', 'update_option_', 'delete_option_' ) as $hook ) {
			add_action( $hook . 'alg_wc_po_my_account', array( $this, 'schedule_flush' ) );
		}
		add_action( 'init', array( $this, 'maybe_flush' ), PHP_INT_MAX );

		if ( 'yes' !== get_option( 'alg_wc_po_my_account', 'no' ) ) {
			return;
		}

		$this->endpoint = sanitize_title( apply_filters( 'alg_wc_po_my_account_endpoint', $this->endpoint ) );

		add_filter( 'woocommerce_get_query_vars', array( $this, 'add_query_var' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'add_menu_item' ) );
		add_filter( 'woocommerce_endpoint_' . $this->endpoint . '_title', array( $this, 'get_title' ) );
		add_action( 'woocommerce_account_' . $this->endpoint . '_endpoint', array( $this, 'output' ) );
	}

	/**
	 * schedule_flush.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function schedule_flush() {
		update_option( 'alg_wc_po_flush_permalinks', 'yes' );
	}

	/**
	 * maybe_flush.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function maybe_flush() {
		if ( 'yes' === get_option( 'alg_wc_po_flush_permalinks', 'no' ) ) {
			delete_option( 'alg_wc_po_flush_permalinks' );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * add_query_var.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function add_query_var( $query_vars ) {
		$query_vars[ $this->endpoint ] = $this->endpoint;
		return $query_vars;
	}

	/**
	 * get_title.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_title() {
		return __( 'My offers', 'price-offerings-for-woocommerce' );
	}

	/**
	 * add_menu_item.
	 *
	 * After "Orders".
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function add_menu_item( $items ) {
		$position = array_search( 'orders', array_keys( $items ), true );
		$position = ( false === $position ? 1 : $position + 1 );
		return (
			array_slice( $items, 0, $position, true ) +
			array( $this->endpoint => $this->get_title() ) +
			array_slice( $items, $position, null, true )
		);
	}

	/**
	 * output.
	 *
	 * Only the offers that were sent by the logged-in user: an email address alone does not prove who the shopper is.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function output( $page ) {
		$page  = max( absint( $page ), 1 );
		$query = new WP_Query( array(
			'post_type'      => 'alg_wc_price_offer',
			'post_status'    => array_keys( alg_wc_po()->core->get_statuses() ),
			'posts_per_page' => 20,
			'paged'          => $page,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'   => 'customer_id',
					'value' => get_current_user_id(),
				),
			),
		) );

		if ( ! $query->have_posts() ) {
			wc_print_notice( esc_html__( 'You have not sent any offers yet.', 'price-offerings-for-woocommerce' ), 'notice' );
			return;
		}

		$columns = array(
			'product' => __( 'Product', 'price-offerings-for-woocommerce' ),
			'date'    => __( 'Date', 'price-offerings-for-woocommerce' ),
			'price'   => __( 'Your price', 'price-offerings-for-woocommerce' ),
			'status'  => __( 'Answer', 'price-offerings-for-woocommerce' ),
			'action'  => __( 'Actions', 'price-offerings-for-woocommerce' ),
		);
		?>
		<table class="woocommerce-orders-table shop_table shop_table_responsive my_account_orders account-orders-table alg-wc-price-offers-table">
			<thead>
				<tr>
					<?php foreach ( $columns as $title ) : ?>
						<th scope="col"><?php echo esc_html( $title ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $query->posts as $offer_id ) : ?>
					<?php $offer = new Alg_WC_Price_Offer( $offer_id ); ?>
					<tr>
						<td data-title="<?php echo esc_attr( $columns['product'] ); ?>"><?php $this->output_product( $offer ); ?></td>
						<td data-title="<?php echo esc_attr( $columns['date'] ); ?>"><?php echo esc_html( get_post_time( get_option( 'date_format' ), false, $offer_id, true ) ); ?></td>
						<td data-title="<?php echo esc_attr( $columns['price'] ); ?>"><?php
							echo wp_kses( $offer->get_price_html(), Alg_WC_PO_Core::get_price_allowed_html() );
							if ( $offer->get_quantity() > 1 ) {
								echo ' &times; ' . (int) $offer->get_quantity();
							}
						?></td>
						<td data-title="<?php echo esc_attr( $columns['status'] ); ?>"><?php $this->output_status( $offer ); ?></td>
						<td data-title="<?php echo esc_attr( $columns['action'] ); ?>"><?php
							if ( $offer->is_valid() && $offer->get_product() && ( $url = $offer->get_token_url() ) ) {
								echo '<a class="woocommerce-button button" href="' . esc_url( $url ) . '">' . esc_html__( 'Add to cart', 'price-offerings-for-woocommerce' ) . '</a>';
							}
						?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( $query->max_num_pages > 1 ) : ?>
			<div class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination">
				<?php if ( $page > 1 ) : ?>
					<a class="woocommerce-button button" href="<?php echo esc_url( wc_get_endpoint_url( $this->endpoint, $page - 1 ) ); ?>"><?php esc_html_e( 'Previous', 'price-offerings-for-woocommerce' ); ?></a>
				<?php endif; ?>
				<?php if ( $page < $query->max_num_pages ) : ?>
					<a class="woocommerce-button button" href="<?php echo esc_url( wc_get_endpoint_url( $this->endpoint, $page + 1 ) ); ?>"><?php esc_html_e( 'Next', 'price-offerings-for-woocommerce' ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif;
	}

	/**
	 * output_product.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function output_product( $offer ) {
		$product = $offer->get_product();
		if ( $product && $product->is_visible() ) {
			echo '<a href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $product->get_name() ) . '</a>';
		} else {
			echo esc_html( $product ? $product->get_name() : $offer->get( 'product_title', '' ) );
		}
	}

	/**
	 * output_status.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function output_status( $offer ) {
		$labels = array(
			'alg_wc_po_open'     => __( 'Waiting for an answer', 'price-offerings-for-woocommerce' ),
			'alg_wc_po_reject'   => __( 'Rejected', 'price-offerings-for-woocommerce' ),
			'alg_wc_po_accept'   => __( 'Accepted', 'price-offerings-for-woocommerce' ),
			'alg_wc_po_counter'  => __( 'New price from the shop', 'price-offerings-for-woocommerce' ),
			'alg_wc_po_cancel'   => __( 'Cancelled', 'price-offerings-for-woocommerce' ),
			'alg_wc_po_complete' => __( 'Bought', 'price-offerings-for-woocommerce' ),
		);
		$status = $offer->get_status();
		echo esc_html( $labels[ $status ] ?? $offer->get_status_name() );
		if ( 'alg_wc_po_counter' === $status ) {
			echo ': <strong>' . wp_kses( $offer->get_accepted_price_html(), Alg_WC_PO_Core::get_price_allowed_html() ) . '</strong>';
		}
		do_action( 'alg_wc_po_my_account_after_status', $offer );
	}

}

endif;

return new Alg_WC_PO_My_Account();
