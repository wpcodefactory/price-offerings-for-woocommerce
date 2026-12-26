<?php
/**
 * Price Offers for WooCommerce - Admin Meta Boxes - Custom Post
 *
 * @version 3.6.0
 * @since   2.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PO_Meta_Boxes_Offer' ) ) :

class Alg_WC_PO_Meta_Boxes_Offer {

	/**
	 * Constructor.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 */
	function __construct() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_alg_wc_price_offer', array( $this, 'save_meta_boxes' ) );
		add_action( 'admin_menu', array( $this, 'remove_publish_meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_notices', array( $this, 'error_notice' ) );
	}

	/**
	 * error_notice.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function error_notice() {
		if (
			alg_wc_po()->core->is_admin_single_price_offer_screen() &&
			( $message = $this->get_error() )
		) {
			echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
		}
	}

	/**
	 * get_error.
	 *
	 * The error of the last update by the current user. It is shown only once.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_error() {
		$key     = 'alg_wc_po_error_' . get_current_user_id();
		$message = get_transient( $key );
		if ( $message ) {
			delete_transient( $key );
		}
		return $message;
	}

	/**
	 * enqueue_admin_assets.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 */
	function enqueue_admin_assets() {
		if ( ! alg_wc_po()->core->is_admin_single_price_offer_screen() ) {
			return;
		}

		$min_suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min' );

		wp_enqueue_style(
			'alg-wc-price-offerings-admin-meta-boxes',
			alg_wc_po()->plugin_url() . '/assets/css/alg-wc-po-admin-meta-boxes' . $min_suffix . '.css',
			array(),
			alg_wc_po()->version
		);

		wp_enqueue_script(
			'alg-wc-price-offerings-admin-meta-boxes',
			alg_wc_po()->plugin_url() . '/assets/js/alg-wc-po-admin-meta-boxes' . $min_suffix . '.js',
			array( 'jquery' ),
			alg_wc_po()->version,
			true
		);

		wp_localize_script(
			'alg-wc-price-offerings-admin-meta-boxes',
			'alg_wc_po_ai',
			array(
				'nonce'   => wp_create_nonce( 'alg_wc_po_ai' ),
				'working' => __( 'Working...', 'price-offerings-for-woocommerce' ),
				'error'   => __( 'No answer from the shop. Please try again.', 'price-offerings-for-woocommerce' ),
				'undo'    => __( 'Undo', 'price-offerings-for-woocommerce' ),
			)
		);
	}

	/**
	 * remove_publish_meta_box.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function remove_publish_meta_box() {
		remove_meta_box( 'submitdiv', 'alg_wc_price_offer', 'side' );
	}

	/**
	 * add_meta_boxes.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function add_meta_boxes() {

		add_meta_box(
			'alg-wc-price-offer-update',
			esc_html__( 'Update', 'price-offerings-for-woocommerce' ),
			array( $this, 'meta_box_update' ),
			'alg_wc_price_offer',
			'side'
		);

		add_meta_box(
			'alg-wc-price-offer-data',
			esc_html__( 'Data', 'price-offerings-for-woocommerce' ),
			array( $this, 'meta_box_data' ),
			'alg_wc_price_offer',
			'normal'
		);

		add_meta_box(
			'alg-wc-price-offer-notes',
			esc_html__( 'Notes', 'price-offerings-for-woocommerce' ),
			array( $this, 'meta_box_notes' ),
			'alg_wc_price_offer',
			'side'
		);

		add_meta_box(
			'alg-wc-price-offer-actions',
			esc_html__( 'Actions', 'price-offerings-for-woocommerce' ),
			array( $this, 'meta_box_actions' ),
			'alg_wc_price_offer',
			'normal'
		);

		add_meta_box(
			'alg-wc-price-offer-messages',
			esc_html__( 'Messages', 'price-offerings-for-woocommerce' ),
			array( $this, 'meta_box_messages' ),
			'alg_wc_price_offer',
			'normal'
		);

	}

	/**
	 * meta_box_update.
	 *
	 * @version 3.5.1
	 * @since   2.0.0
	 *
	 * @see     https://developer.wordpress.org/reference/functions/post_submit_meta_box/
	 *
	 * @todo    (dev) better HTML, e.g., date
	 */
	function meta_box_update( $post ) {
		$post_id = (int) $post->ID;
		if ( ! ( $offer = new Alg_WC_Price_Offer( $post_id ) ) ) {
			return;
		}
		?>
		<div class="submitbox" id="submitpost">
			<div id="misc-publishing-actions">
				<div class="misc-pub-section misc-pub-post-status"><?php esc_html_e( 'Status:', 'price-offerings-for-woocommerce' ); ?>
					<span id="post-status-display"><?php echo esc_html( $offer->get_status_name() ); ?></span>
				</div>
			</div>
			<div class="misc-pub-section curtime misc-pub-curtime">
				<span id="timestamp"><?php printf(
					/* Translators: %s: Date. */
					wp_kses_post( __( 'Created: %s', 'price-offerings-for-woocommerce' ) ),
					'<b>' . esc_html( $offer->get_formatted_date() ) . '</b>'
				); ?></span>
			</div>
			<div class="misc-pub-section curtime misc-pub-curtime">
				<span id="timestamp"><?php printf(
					/* Translators: %s: Date. */
					wp_kses_post( __( 'Modified: %s', 'price-offerings-for-woocommerce' ) ),
					'<b>' . esc_html( $offer->get_formatted_modified_date() ) . '</b>'
				); ?></span>
			</div>
			<div id="major-publishing-actions">
				<div id="delete-action">
					<?php
					if ( current_user_can( 'delete_post', $post_id ) ) {
						if ( ! EMPTY_TRASH_DAYS ) {
							$delete_text = __( 'Delete permanently', 'price-offerings-for-woocommerce' );
						} else {
							$delete_text = __( 'Move to Trash', 'price-offerings-for-woocommerce' );
						}
						?>
						<a class="submitdelete deletion" href="<?php echo esc_url( get_delete_post_link( $post_id ) ); ?>"><?php echo esc_html( $delete_text ); ?></a>
						<?php
					}
					?>
				</div>
				<div id="publishing-action">
					<span class="spinner"></span>
					<input name="original_publish" type="hidden" id="original_publish" value="<?php esc_attr_e( 'Update', 'price-offerings-for-woocommerce' ); ?>" />
					<?php submit_button( __( 'Update', 'price-offerings-for-woocommerce' ), 'primary large', 'save', false, array( 'id' => 'publish' ) ); ?>
				</div>
				<div class="clear"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * meta_box_data.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) add `get_user_agent()`?
	 */
	function meta_box_data( $post ) {
		if ( ( $offer = new Alg_WC_Price_Offer( $post->ID ) ) ) {

			$allowed_fields = apply_filters(
				'alg_wc_po_meta_box_allowed_fields_frontend',
				array()
			);

			?>
			<table class="widefat striped">
				<?php if ( in_array( 'product', $allowed_fields ) || is_admin() ) : ?>
					<tr>
						<th><?php echo esc_html__( 'Product', 'price-offerings-for-woocommerce' ); ?></th>
						<td><?php
							echo wp_kses_post( $offer->get_product_name_admin_link( false ) );
							?></td>
					</tr>
				<?php endif; ?>
				<?php if ( in_array( 'price', $allowed_fields ) || is_admin() ) : ?>
					<tr>
						<th><?php echo esc_html__( 'Price', 'price-offerings-for-woocommerce' ); ?></th>
						<td><?php echo wp_kses( $offer->get_price_summary(), Alg_WC_PO_Core::get_price_allowed_html() ); ?></td>
					</tr>
				<?php endif; ?>
				<?php do_action( 'alg_wc_po_meta_box_data_after_price', $offer ); ?>
				<?php if ( in_array( 'quantity', $allowed_fields ) || is_admin() ) : ?>
					<?php if (
						false !== ( $quantity = $offer->get_quantity() ) &&
						'' !== $quantity
					) { ?>
						<tr>
							<th><?php echo esc_html__( 'Quantity', 'price-offerings-for-woocommerce' ); ?></th>
							<td><?php echo (int) $quantity; ?></td>
						</tr>
					<?php } ?>
				<?php endif; ?>
				<?php if ( in_array( 'customer', $allowed_fields ) || is_admin() ) : ?>
					<tr>
						<th><?php echo esc_html__( 'Customer', 'price-offerings-for-woocommerce' ); ?></th>
						<td><?php
							$customer_id = $offer->get_customer_id();
							if (
								! empty( $customer_id ) &&
								false !== get_userdata( $customer_id )
							) {
								echo '<a href="' . esc_url( admin_url( 'user-edit.php?user_id=' . $customer_id ) ) . '">' .
									esc_html( $offer->get_customer_name() ) .
								'</a>';
							} else {
								echo esc_html( $offer->get_customer_name() );
							}
							?> (<?php
							echo esc_html__( 'IP address', 'price-offerings-for-woocommerce' );
							?>: <?php
							echo esc_html( $offer->get_user_ip() );
							?>)<?php
							?></td>
					</tr>
				<?php endif; ?>
				<?php if ( in_array( 'phone', $allowed_fields ) || is_admin() ) : ?>
					<?php
					if (
						false !== ( $customer_phone = $offer->get_customer_phone() ) &&
						'' !== $customer_phone
					) { ?>
						<tr>
							<th><?php echo esc_html__( 'Phone', 'price-offerings-for-woocommerce' ); ?></th>
							<td>
								<a href="tel:<?php echo esc_attr( $customer_phone ); ?>"><?php echo esc_html( $customer_phone ); ?></a>
							</td>
						</tr>
					<?php } ?>
				<?php endif; ?>
				<?php if ( in_array( 'email', $allowed_fields ) || is_admin() ) : ?>
					<tr>
						<th><?php echo esc_html__( 'Email', 'price-offerings-for-woocommerce' ); ?></th>
						<td><?php echo wp_kses_post( make_clickable( $offer->get_customer_email() ) ); ?></td>
					</tr>
				<?php endif; ?>
				<?php if ( in_array( 'send_to', $allowed_fields ) || is_admin() ) : ?>
					<tr>
						<th><?php echo esc_html__( 'Sent to', 'price-offerings-for-woocommerce' ); ?></th>
						<td><?php echo wp_kses_post( make_clickable( implode( ', ', $offer->get_sent_to() ) ) ); ?></td>
					</tr>
				<?php endif; ?>
			</table>
			<?php
		}
	}

	/**
	 * meta_box_notes.
	 *
	 * @version 3.3.2
	 * @since   2.0.0
	 *
	 * @todo    (dev) better styling
	 */
	function meta_box_notes( $post ) {
		if ( ( $offer = new Alg_WC_Price_Offer( $post->ID ) ) ) {
			$notes = $offer->get_notes();
			if ( empty( $notes ) ) {
				?><p><?php echo esc_html__( 'No notes yet.', 'price-offerings-for-woocommerce' ); ?></p><?php
			} else {
				?>
				<table class="widefat striped">
				<?php
				foreach ( array_reverse( $notes ) as $note ) {
					?>
					<tr>
						<td>
							<?php echo wp_kses_post( $note['content'] ); ?><br>
							<small style="float:right;"><?php
								echo esc_html(
									date_i18n(
										Alg_WC_PO_Core::get_date_format(),
										( $note['time'] + (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) )
									)
								);
							?></small>
						</td>
					</tr>
					<?php
				}
				?>
				</table>
				<?php
			}
		}
	}

	/**
	 * meta_box_actions.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) "Send email" checkboxes
	 * @todo    (dev) better HTML, e.g., shorter names, IDs, classes?
	 * @todo    (dev) Email content: `wp_editor()`?
	 */
	function meta_box_actions( $post ) {
		if ( ( $offer = new Alg_WC_Price_Offer( $post->ID ) ) ) {
			$options = array_replace( Alg_WC_PO_Core::get_default_action_option_values(), get_option( 'alg_wc_po_actions', array() ) );
			?>

			<div>
				<h2 style="font-size: 21px; font-weight: 400; padding: 0; margin-bottom: 10px;"><?php
					printf(
						/* Translators: %s: Offer title. */
						esc_html__( 'Offer %s', 'price-offerings-for-woocommerce' ),
						esc_html( $offer->get_title() )
					);
				?></h2>
				<select id="alg-wc-price-offer-action" name="alg_wc_price_offer_action">
					<option value=""><?php
						echo esc_html__( 'Choose an action...', 'price-offerings-for-woocommerce' );
					?></option>
					<?php foreach ( Alg_WC_PO_Core::get_actions() as $action_id => $action_title ) { ?>
						<option value="<?php echo esc_attr( $action_id ); ?>"><?php
							echo esc_html( $action_title );
						?></option>
					<?php } ?>
				</select>
				<?php alg_wc_po()->core->ai->output_button( 'suggest' ); ?>
			</div>

			<div class="alg-wc-price-offer-show-for-reject alg-wc-price-offer-actions-data">

				<label for="alg-wc-price-offer-email-subject-reject" class="alg-wc-price-offer-action-label"><?php
					echo esc_html__( 'Email subject:', 'price-offerings-for-woocommerce' );
				?></label>
				<input id="alg-wc-price-offer-email-subject-reject" name="alg_wc_price_offer_email_subject_reject" class="widefat" type="text" value="<?php
					echo esc_html( $options['reject_default_email_subject'] );
				?>">

				<label for="alg-wc-price-offer-email-heading-reject" class="alg-wc-price-offer-action-label"><?php
					echo esc_html__( 'Email heading:', 'price-offerings-for-woocommerce' );
				?></label>
				<input id="alg-wc-price-offer-email-heading-reject" name="alg_wc_price_offer_email_heading_reject" class="widefat" type="text" value="<?php
					echo esc_html( $options['reject_default_email_heading'] );
				?>">

				<label for="alg-wc-price-offer-email-content-reject" class="alg-wc-price-offer-action-label"><?php
					echo esc_html__( 'Email content:', 'price-offerings-for-woocommerce' );
				?></label>
				<textarea id="alg-wc-price-offer-email-content-reject" name="alg_wc_price_offer_email_content_reject" class="widefat alg-wc-price-offer-action-email-content"><?php
					echo wp_kses_post( trim( $options['reject_default_email_content'] ) );
				?></textarea>
				<?php alg_wc_po()->core->ai->output_button( 'reply', 'reject' ); ?>

			</div>

			<div class="alg-wc-price-offer-show-for-accept alg-wc-price-offer-actions-data">

				<label for="alg-wc-price-offer-email-subject-accept" class="alg-wc-price-offer-action-label"><?php
					echo esc_html__( 'Email subject:', 'price-offerings-for-woocommerce' );
				?></label>
				<input id="alg-wc-price-offer-email-subject-accept" name="alg_wc_price_offer_email_subject_accept" class="widefat" type="text" value="<?php
					echo esc_html( $options['accept_default_email_subject'] );
				?>">

				<label for="alg-wc-price-offer-email-heading-accept" class="alg-wc-price-offer-action-label"><?php echo
					esc_html__( 'Email heading:', 'price-offerings-for-woocommerce' );
				?></label>
				<input id="alg-wc-price-offer-email-heading-accept" name="alg_wc_price_offer_email_heading_accept" class="widefat" type="text" value="<?php
					echo esc_html( $options['accept_default_email_heading'] );
				?>">

				<label for="alg-wc-price-offer-email-content-accept" class="alg-wc-price-offer-action-label"><?php
					echo esc_html__( 'Email content:', 'price-offerings-for-woocommerce' );
				?></label>
				<textarea id="alg-wc-price-offer-email-content-accept" name="alg_wc_price_offer_email_content_accept" class="widefat alg-wc-price-offer-action-email-content"><?php
					echo wp_kses_post( trim( $options['accept_default_email_content'] ) );
				?></textarea>
				<?php alg_wc_po()->core->ai->output_button( 'reply', 'accept' ); ?>

			</div>

			<div class="alg-wc-price-offer-show-for-counter alg-wc-price-offer-actions-data">

				<label for="alg-wc-price-offer-price-counter" class="alg-wc-price-offer-action-label"><?php
					printf(
						/* Translators: %s: Offer currency. */
						esc_html__( 'Counter price (%s):', 'price-offerings-for-woocommerce' ),
						esc_html( $offer->get_currency() )
					);
				?></label>
				<input id="alg-wc-price-offer-price-counter" name="alg_wc_price_offer_price_counter" type="number" step="0.0001" value="">

				<label for="alg-wc-price-offer-email-subject-counter" class="alg-wc-price-offer-action-label"><?php
					echo esc_html__( 'Email subject:', 'price-offerings-for-woocommerce' );
				?></label>
				<input id="alg-wc-price-offer-email-subject-counter" name="alg_wc_price_offer_email_subject_counter" class="widefat" type="text" value="<?php
					echo esc_html( $options['counter_default_email_subject'] );
				?>">

				<label for="alg-wc-price-offer-email-heading-counter" class="alg-wc-price-offer-action-label"><?php
					echo esc_html__( 'Email heading:', 'price-offerings-for-woocommerce' );
				?></label>
				<input id="alg-wc-price-offer-email-heading-counter" name="alg_wc_price_offer_email_heading_counter" class="widefat" type="text" value="<?php
					echo esc_html( $options['counter_default_email_heading'] );
				?>">

				<label for="alg-wc-price-offer-email-content-counter" class="alg-wc-price-offer-action-label"><?php
					echo esc_html__( 'Email content:', 'price-offerings-for-woocommerce' );
				?></label>
				<textarea id="alg-wc-price-offer-email-content-counter" name="alg_wc_price_offer_email_content_counter" class="widefat alg-wc-price-offer-action-email-content"><?php
					echo wp_kses_post( trim( $options['counter_default_email_content'] ) );
				?></textarea>
				<?php alg_wc_po()->core->ai->output_button( 'reply', 'counter' ); ?>

			</div>

			<?php
			wp_nonce_field(
				'alg_wc_po_nonce_save_meta_boxes',
				'_alg_wc_po_nonce_save_meta_boxes'
			);
		}
	}

	/**
	 * meta_box_messages.
	 *
	 * @version 3.5.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) better styling
	 */
	function meta_box_messages( $post ) {
		if ( ( $offer = new Alg_WC_Price_Offer( $post->ID ) ) ) {
			$messages = $offer->get_messages();
			if ( empty( $messages ) ) {

				?><p><?php
					echo esc_html__( 'No messages yet.', 'price-offerings-for-woocommerce' );
				?></p><?php

			} else {

				?><table class="widefat striped comments"><?php
				foreach ( array_reverse( $messages ) as $message ) {
					?>
					<tr>
						<td class="author column-author" style="width:25%;">
							<strong><?php
								echo get_avatar( $message['author_email'], 32 ) . esc_html( $message['author'] );
							?></strong><br>
							<?php
							$allowed_fields = apply_filters(
								'alg_wc_po_meta_box_allowed_fields_frontend',
								array()
							);

							if ( in_array( 'email', $allowed_fields ) || is_admin() ) :
								echo wp_kses_post( make_clickable( sanitize_email( $message['author_email'] ) ) ) . '<br>';
							endif;
							?>
							<small><?php
								echo esc_html(
									date_i18n(
										Alg_WC_PO_Core::get_date_format(),
										( $message['time'] + (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) )
									)
								);
							?></small>
						</td>
						<td class="comment column-comment column-primary"><?php
							echo wp_kses_post( make_clickable( $message['content'] ) );
						?></td>
					</tr>
					<?php
				}
				?></table><?php

			}
		}
	}

	/**
	 * check_user_capability.
	 *
	 * @version 3.6.0
	 * @since   3.5.0
	 */
	function check_user_capability( $offer_id ) {
		return (
			current_user_can( 'manage_woocommerce' ) ||
			current_user_can( 'edit_post', $offer_id ) ||
			(
				// Frontend vendor dashboard (e.g., Dokan)
				is_user_logged_in() &&
				( $product_id = ( new Alg_WC_Price_Offer( $offer_id ) )->get_product_id( true ) ) &&
				(int) get_post_field( 'post_author', $product_id ) === get_current_user_id()
			)
		);
	}

	/**
	 * save_meta_boxes.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) notices?
	 */
	function save_meta_boxes( $post_id ) {
		// Check nonce
		if (
			! isset( $_POST['_alg_wc_po_nonce_save_meta_boxes'] ) ||
			! wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_POST['_alg_wc_po_nonce_save_meta_boxes'] ) ),
				'alg_wc_po_nonce_save_meta_boxes'
			)
		) {
			return;
		}

		// Check user capability
		if ( ! $this->check_user_capability( $post_id ) ) {
			return;
		}

		// Check offer
		$offer = new Alg_WC_Price_Offer( $post_id );
		if ( ! $offer->exists() ) {
			return;
		}

		// Check action
		if ( empty( $_POST['alg_wc_price_offer_action'] ) ) {
			return;
		}

		// Temporarily remove callback
		remove_action( 'save_post_alg_wc_price_offer', array( $this, 'save_meta_boxes' ) );

		// Get action
		$action = sanitize_text_field( wp_unslash( $_POST['alg_wc_price_offer_action'] ) );

		// Action args
		$action_args = array();
		if ( in_array( $action, array( 'reject', 'accept', 'counter' ) ) ) {
			$action_args = array(
				'do_send_email' => true,
				'email_subject' => (
					isset( $_POST[ "alg_wc_price_offer_email_subject_{$action}" ] ) ?
					sanitize_text_field( wp_unslash( $_POST[ "alg_wc_price_offer_email_subject_{$action}" ] ) ) :
					''
				),
				'email_heading' => (
					isset( $_POST[ "alg_wc_price_offer_email_heading_{$action}" ] ) ?
					sanitize_text_field( wp_unslash( $_POST[ "alg_wc_price_offer_email_heading_{$action}" ] ) ) :
					''
				),
				'email_content' => (
					isset( $_POST[ "alg_wc_price_offer_email_content_{$action}" ] ) ?
					trim( wp_kses_post( wp_unslash( $_POST[ "alg_wc_price_offer_email_content_{$action}" ] ) ) ) :
					''
				),
			);
			if ( 'counter' === $action ) {
				$action_args['counter_price'] = (
					isset( $_POST['alg_wc_price_offer_price_counter'] ) ?
					sanitize_text_field( wp_unslash( $_POST['alg_wc_price_offer_price_counter'] ) ) :
					''
				);
			}
		}

		// Update status and process action
		$result = $offer->apply_action( $action, $action_args );
		if ( is_wp_error( $result ) ) {
			set_transient( 'alg_wc_po_error_' . get_current_user_id(), $result->get_error_message(), MINUTE_IN_SECONDS );
		}

		// Re-add callback
		add_action( 'save_post_alg_wc_price_offer', array( $this, 'save_meta_boxes' ) );
	}

}

endif;

return new Alg_WC_PO_Meta_Boxes_Offer();
