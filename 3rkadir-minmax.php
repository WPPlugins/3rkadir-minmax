<?php
/**
 * Plugin Name:       3rkadir-MinMax
 * Description:       Set minimum and maximum purchase quantities per product, per category or store-wide in WooCommerce, with a premium admin panel.
 * Version:           2.1.0
 * Author:            3rkadir
 * Author URI:        https://github.com/3rkadir
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       3rkadir-minmax
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 *
 * @package R3KMM
 * @author  3rkadir <https://github.com/3rkadir>
 */

defined( 'ABSPATH' ) || exit;

// Never declare anything twice (e.g. a second copy of this plugin).
if ( defined( 'R3KMM_VERSION' ) || class_exists( 'R3KMM_Plugin', false ) ) {
	add_action(
		'admin_notices',
		static function () {
			global $pagenow;
			if ( current_user_can( 'activate_plugins' ) && 'plugins.php' === $pagenow ) {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'Another copy of 3rkadir-MinMax is already active. Please deactivate and delete the older copy.', '3rkadir-minmax' ) . '</p></div>';
			}
		}
	);
	return;
}

define( 'R3KMM_VERSION', '2.1.0' );
define( 'R3KMM_FILE', __FILE__ );
define( 'R3KMM_PATH', plugin_dir_path( __FILE__ ) );
define( 'R3KMM_URL', plugin_dir_url( __FILE__ ) );

// HPOS and Cart/Checkout Blocks compatibility declarations.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', R3KMM_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', R3KMM_FILE, true );
		}
	}
);

require_once R3KMM_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'R3KMM_Plugin', 'activate' ) );

R3KMM_Plugin::instance();
