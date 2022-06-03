<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Woo_Buy_Now_Button_Backend' ) ) {
	/**
	 * Plugin Back End
	 */
	class Woo_Buy_Now_Button_Backend {
		protected static $_instance = null;

		protected function __construct() {
			$this->includes();
			$this->hooks();
			$this->init();

			do_action( 'woo_buy_now_button_backend_loaded', $this );
		}

		public static function instance() {
			if ( is_null( self::$_instance ) ) {
				self::$_instance = new self();
			}

			return self::$_instance;
		}

		protected function includes() {
		}

		protected function hooks() {
			add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
			add_filter( 'plugin_action_links_' . plugin_basename( WOO_BUY_NOW_BUTTON_PLUGIN_FILE ), array( $this, 'plugin_action_links' ) );
			add_filter( 'woocommerce_get_settings_pages', array( $this, 'admin_settings_page' ), 11 );
			add_action( 'admin_menu', array( $this, 'admin_settings_menu' ) );
		}

		protected function init() {
		}

		/**
		 * Admin Scripts
		 */
		public function admin_assets() {
			wp_enqueue_script( 'buy-now-button-admin-script', untrailingslashit( plugin_dir_url( __FILE__ ) ) . '/admin/js/scripts.js', array( 'jquery' ), '1.0.0' );
		}

		/**
		 * Plugin Action Links
		 */
		public function plugin_action_links( $links ) {
			$new_links     = array();
			$settings_link = esc_url( add_query_arg( array(
				'page' => 'wc-settings',
				'tab'  => 'woo-buy-now-button',
			), admin_url( 'admin.php' ) ) );

			$new_links['settings'] = sprintf( '<a href="%1$s" title="%2$s">%2$s</a>', $settings_link, esc_attr__( 'Settings', 'woo-buy-now-button' ) );

			return array_merge( $links, $new_links );
		}

		/**
		 * Admin Settings Page
		 */
		public function admin_settings_page( $settings ) {
			$settings = include dirname( __FILE__ ) . '/admin/class-woo_buy_now_button_settings.php';

			return $settings;
		}

		/**
		 * Admin Settings Menu
		 */
		public function admin_settings_menu() {
			$page_title = esc_html__( 'Buy Now Button Settings', 'woo-buy-now-button' );
			$menu_title = esc_html__( 'Buy Now Button', 'woo-buy-now-button' );

			$settings_link = esc_url( add_query_arg(
				array(
					'page' => 'wc-settings',
					'tab'  => 'woo-buy-now-button',
				),
				admin_url( 'admin.php' )
			) );

			add_menu_page( $page_title, $menu_title, 'manage_options', $settings_link, '', 'dashicons-cart', 35 );
		}
	}
}