<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Woo_Buy_Now_Button_Analytics_Stats' ) ) {
	/**
	 * Read Buy Now totals from the daily rollup table.
	 *
	 * The rollup is rebuilt from events and orders by Woo_Buy_Now_Button_Analytics_Store,
	 * so reads here are the same for HPOS and legacy order storage.
	 */
	class Woo_Buy_Now_Button_Analytics_Stats {

		const SUMS = 'SUM( attempts ) AS attempts, SUM( failed ) AS failed, SUM( checkouts ) AS checkouts, SUM( orders ) AS orders, SUM( items_qty ) AS items_qty, SUM( revenue ) AS revenue, SUM( refunded ) AS refunded, SUM( order_total ) AS order_total, SUM( orders_returning ) AS orders_returning, SUM( seconds_to_order ) AS seconds_to_order';

		/**
		 * Totals for a range of store-local days, both included.
		 *
		 * - orders:      orders with a Buy Now item in a counted status (paid or refunded).
		 * - revenue:     line totals of the Buy Now items, after discounts, before tax and shipping.
		 * - refunded:    refunds on those items.
		 * - net_revenue: revenue minus refunded.
		 * - order_total: full totals of those orders (tax, shipping and other items included).
		 * - conversion:  orders as a percentage of attempts (clicks), 0 to 100.
		 * - orders_returning: those orders placed by a customer who ordered before.
		 * - seconds_to_order: seconds from the Buy Now click to the order, summed over those orders.
		 *
		 * @param string $from First day, Y-m-d.
		 * @param string $to   Last day, Y-m-d.
		 *
		 * @return array
		 */
		public static function totals( $from, $to ) {
			global $wpdb;

			if ( ! self::valid_range( $from, $to ) ) {
				return self::format_row( array() );
			}

			$table = Woo_Buy_Now_Button_Analytics_Store::daily_table();

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table, name from $wpdb->prefix; one primary-key range read.
			$row = $wpdb->get_row( $wpdb->prepare(
				'SELECT ' . self::SUMS . " FROM {$table} WHERE stat_date >= %s AND stat_date <= %s",
				$from,
				$to
			), ARRAY_A );
			// phpcs:enable

			return self::format_row( (array) $row );
		}

		/**
		 * The same totals, one row per product, button source, device or day.
		 *
		 * @param string $by   'product', 'source', 'device' or 'day'.
		 * @param string $from First day, Y-m-d.
		 * @param string $to   Last day, Y-m-d.
		 *
		 * @return array[] Rows with the totals() keys plus 'key': product ID, source code, device code or day (Y-m-d).
		 */
		public static function grouped( $by, $from, $to ) {
			global $wpdb;

			$columns = array(
				'product' => 'product_id',
				'source'  => 'source',
				'device'  => 'device',
				'day'     => 'stat_date',
			);

			if ( ! is_string( $by ) || ! isset( $columns[ $by ] ) || ! self::valid_range( $from, $to ) ) {
				return array();
			}

			$column = $columns[ $by ];
			$table  = Woo_Buy_Now_Button_Analytics_Store::daily_table();

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- own table, name from $wpdb->prefix; column from the fixed list above.
			$rows = $wpdb->get_results( $wpdb->prepare(
				"SELECT {$column} AS group_key, " . self::SUMS . " FROM {$table} WHERE stat_date >= %s AND stat_date <= %s GROUP BY {$column} ORDER BY {$column}",
				$from,
				$to
			), ARRAY_A );
			// phpcs:enable

			$groups = array();

			foreach ( (array) $rows as $row ) {
				$group        = self::format_row( $row );
				$group['key'] = 'day' === $by ? $row['group_key'] : (int) $row['group_key'];
				$groups[]     = $group;
			}

			return $groups;
		}

		/**
		 * Are both days Y-m-d strings in the right order.
		 *
		 * @param mixed $from First day.
		 * @param mixed $to   Last day.
		 *
		 * @return bool
		 */
		protected static function valid_range( $from, $to ) {
			$date = '/^\d{4}-\d{2}-\d{2}\z/';

			return is_string( $from ) && is_string( $to ) && preg_match( $date, $from ) && preg_match( $date, $to ) && $from <= $to;
		}

		/**
		 * Cast a row of sums and add net revenue and the click-to-order rate.
		 *
		 * @param array $row Sums from the daily table; missing keys count as 0.
		 *
		 * @return array
		 */
		protected static function format_row( $row ) {
			$totals = array();

			foreach ( array( 'attempts', 'failed', 'checkouts', 'orders', 'items_qty', 'orders_returning', 'seconds_to_order' ) as $key ) {
				$totals[ $key ] = isset( $row[ $key ] ) ? (int) $row[ $key ] : 0;
			}

			foreach ( array( 'revenue', 'refunded', 'order_total' ) as $key ) {
				$totals[ $key ] = isset( $row[ $key ] ) ? (float) $row[ $key ] : 0.0;
			}

			$totals['net_revenue'] = $totals['revenue'] - $totals['refunded'];
			$totals['conversion']  = 0.0;

			if ( $totals['attempts'] > 0 ) {
				$totals['conversion'] = min( 100.0, round( $totals['orders'] / $totals['attempts'] * 100, 1 ) );
			}

			return $totals;
		}

		/**
		 * Totals for today and the days before it.
		 *
		 * @param int $days Number of days, today included.
		 *
		 * @return array Totals plus 'from' and 'to' (Y-m-d).
		 */
		public static function last_days( $days = 30 ) {
			$days = max( 1, absint( $days ) );
			$to   = wp_date( 'Y-m-d' );
			$from = wp_date( 'Y-m-d', strtotime( '-' . ( $days - 1 ) . ' days' ) );

			$totals         = self::totals( $from, $to );
			$totals['from'] = $from;
			$totals['to']   = $to;

			return $totals;
		}
	}
}
