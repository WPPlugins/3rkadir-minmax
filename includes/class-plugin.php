<?php
/**
 * Main plugin bootstrap.
 *
 * @package R3KMM
 * @author  3rkadir <https://github.com/3rkadir>
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the modules. The settings page is always available, even without WooCommerce.
 */
final class R3KMM_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var R3KMM_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return R3KMM_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'boot' ), 20 );
	}

	/**
	 * Activation: switch off the previous "WooCommerce Minimum Maksimum Adet Seçimi" copy.
	 * Settings are kept: the same option and meta keys are used.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$older = array(
			'woocommerce-minimum-maksimum-adet-secimi/woocommerce-minimum-maksimum-adet-secimi.php',
			'3r-minmax/3r-minmax.php',
		);
		foreach ( $older as $file ) {
			if ( is_plugin_active( $file ) ) {
				deactivate_plugins( $file, true );
			}
		}
	}

	/**
	 * Notices are shown only where they matter: the Plugins screen and our own page.
	 *
	 * @return bool
	 */
	private static function can_show_notice() {
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return current_user_can( 'activate_plugins' ) && ( 'plugins.php' === $pagenow || '3rkadir-minmax' === $page );
	}

	/**
	 * Boot modules.
	 *
	 * @return void
	 */
	public function boot() {
		// The previous plugin (same features) must not run together with this one.
		if ( defined( 'WCMMQ_VERSION' ) || defined( 'R3MM_VERSION' ) ) {
			add_action( 'admin_notices', array( $this, 'old_copy_notice' ) );
			return;
		}

		require_once R3KMM_PATH . 'includes/class-admin.php';
		if ( is_admin() ) {
			new R3KMM_Admin();
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_woocommerce_notice' ) );
			return;
		}

		require_once R3KMM_PATH . 'includes/class-category-rules.php';
		require_once R3KMM_PATH . 'includes/class-product-rules.php';
		require_once R3KMM_PATH . 'includes/class-cart-validation.php';
		require_once R3KMM_PATH . 'includes/class-front.php';

		new R3KMM_Category_Rules();
		new R3KMM_Product_Rules();
		new R3KMM_Cart_Validation();
		new R3KMM_Front();
	}

	/**
	 * Notice when the previous plugin is still active.
	 *
	 * @return void
	 */
	public function old_copy_notice() {
		if ( self::can_show_notice() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( '3rkadir-MinMax is paused because an older version of this plugin (“3r-MinMax” or “WooCommerce Minimum Maksimum Adet Seçimi”) is still active. Deactivate it; all your settings are kept.', '3rkadir-minmax' ) . '</p></div>';
		}
	}

	/**
	 * Admin notice when WooCommerce is missing.
	 *
	 * @return void
	 */
	public function missing_woocommerce_notice() {
		if ( self::can_show_notice() ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( '3rkadir-MinMax requires WooCommerce to be installed and active.', '3rkadir-minmax' ) . '</p></div>';
		}
	}
}
