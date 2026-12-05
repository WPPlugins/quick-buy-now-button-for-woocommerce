<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Woo_Buy_Now_Button_Dashboard' ) ) {
	/**
	 * WordPress dashboard card: what the Buy Now button earned in the last 7 days.
	 *
	 * Reads the store's own daily totals only. Can be hidden through Screen Options.
	 */
	class Woo_Buy_Now_Button_Dashboard {

		const DAYS = 7;

		/**
		 * Add the card for users who can manage WooCommerce.
		 */
		public static function register() {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}

			wp_add_dashboard_widget( 'wbnb_dashboard_card', esc_html__( 'Buy Now Button', 'woo-buy-now-button' ), array( __CLASS__, 'render' ) );
		}

		/**
		 * Print the card.
		 */
		public static function render() {
			$stats = Woo_Buy_Now_Button_Analytics_Stats::last_days( self::DAYS );
			$since = get_option( 'wbnb_analytics_since' );
			?>
			<style>
				.wbnb-card-numbers { display: flex; flex-wrap: wrap; gap: 12px 24px; margin: 12px 0 16px; }
				.wbnb-card-numbers strong { display: block; font-size: 22px; line-height: 1.3; font-weight: 600; }
				.wbnb-card-note { color: #646970; }
			</style>

			<p class="wbnb-card-note">
				<?php
				/* translators: %d: number of days. */
				echo esc_html( sprintf( __( 'Last %d days', 'woo-buy-now-button' ), self::DAYS ) );
				?>
			</p>

			<?php if ( $stats['orders'] > 0 ) : ?>
				<div class="wbnb-card-numbers">
					<div>
						<strong><?php echo wp_kses_post( wc_price( $stats['net_revenue'] ) ); ?></strong>
						<?php esc_html_e( 'Buy Now revenue', 'woo-buy-now-button' ); ?>
					</div>
					<div>
						<strong><?php echo esc_html( number_format_i18n( $stats['orders'] ) ); ?></strong>
						<?php esc_html_e( 'Buy Now orders', 'woo-buy-now-button' ); ?>
					</div>
					<div>
						<strong><?php echo esc_html( number_format_i18n( $stats['conversion'], 1 ) ); ?>%</strong>
						<?php esc_html_e( 'Clicks that became orders', 'woo-buy-now-button' ); ?>
					</div>
				</div>
			<?php else : ?>
				<p>
					<strong>
						<?php
						/* translators: %d: number of days. */
						echo esc_html( sprintf( __( 'No Buy Now orders in the last %d days yet.', 'woo-buy-now-button' ), self::DAYS ) );
						?>
					</strong>
				</p>
				<p>
					<?php
					if ( $stats['attempts'] > 0 ) {
						/* translators: %s: number of Buy Now clicks. */
						echo esc_html( sprintf( _n( '%s Buy Now click recorded so far.', '%s Buy Now clicks recorded so far.', $stats['attempts'], 'woo-buy-now-button' ), number_format_i18n( $stats['attempts'] ) ) ) . ' ';
					}

					esc_html_e( 'Orders show here once they are paid.', 'woo-buy-now-button' );
					?>
				</p>
			<?php endif; ?>

			<?php
			/**
			 * Fires after the card's numbers.
			 *
			 * @param array $stats Totals for the card's days, see Woo_Buy_Now_Button_Analytics_Stats::last_days().
			 */
			do_action( 'woo_buy_now_dashboard_card_after_numbers', $stats );
			?>

			<?php if ( ! woo_buy_now_button()->is_pro() ) : ?>
				<p>
					<a class="button button-primary" target="_blank" rel="noopener" href="<?php echo esc_url( woo_buy_now_button()->upgrade_url( 'dashboard-card' ) ); ?>">
						<?php esc_html_e( 'See which products earn it', 'woo-buy-now-button' ); ?>
					</a>
				</p>
			<?php endif; ?>

			<?php if ( ! Woo_Buy_Now_Button_Analytics::is_enabled() ) : ?>
				<p class="wbnb-card-note">
					<?php esc_html_e( 'Buy Now Analytics is switched off, so new clicks and orders are not recorded.', 'woo-buy-now-button' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=woo-buy-now-button' ) ); ?>"><?php esc_html_e( 'Open settings', 'woo-buy-now-button' ); ?></a>
				</p>
			<?php elseif ( $since ) : ?>
				<p class="wbnb-card-note">
					<?php
					/* translators: %s: date. */
					echo esc_html( sprintf( __( 'Tracking since %s. Updated hourly.', 'woo-buy-now-button' ), wp_date( get_option( 'date_format' ), strtotime( $since . ' UTC' ) ) ) );
					?>
				</p>
			<?php endif; ?>
			<?php
		}
	}
}
