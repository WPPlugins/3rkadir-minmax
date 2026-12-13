<?php
/**
 * Storefront behaviour: quantity inputs, variations, loop buttons, assets.
 *
 * @package R3KMM
 */

defined( 'ABSPATH' ) || exit;

/**
 * Frontend integration.
 */
final class R3KMM_Front {

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_filter( 'woocommerce_quantity_input_args', array( $this, 'filter_quantity_args' ), 20, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'filter_variation_data' ), 20, 3 );
		add_filter( 'woocommerce_loop_add_to_cart_args', array( $this, 'filter_loop_args' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'filter_loop_url' ), 20, 2 );
		add_filter( 'woocommerce_store_api_product_quantity_minimum', array( $this, 'store_api_min' ), 20, 2 );
		add_filter( 'woocommerce_store_api_product_quantity_maximum', array( $this, 'store_api_max' ), 20, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Quantity input arguments (min, max, start value, step).
	 *
	 * @param array      $args    Input args.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function filter_quantity_args( $args, $product ) {
		if ( ! $product instanceof WC_Product ) {
			return $args;
		}
		$limits = R3KMM_Product_Rules::get_limits( $product );
		if ( ! R3KMM_Product_Rules::has_limits( $limits ) ) {
			return $args;
		}

		$args['step'] = 1;

		if ( $limits['min'] > 0 ) {
			$args['min_value'] = $limits['min'];
		}
		if ( $limits['max'] > 0 ) {
			$existing          = isset( $args['max_value'] ) ? (float) $args['max_value'] : 0;
			$args['max_value'] = $existing > 0 ? min( $existing, $limits['max'] ) : $limits['max'];
		}

		$value = isset( $args['input_value'] ) ? (float) $args['input_value'] : 0;
		if ( $limits['min'] > 0 ) {
			$value = max( $value, $limits['min'] );
		}
		if ( ! empty( $args['max_value'] ) ) {
			$value = min( $value, (float) $args['max_value'] );
		}
		$args['input_value'] = $value;

		$classes   = isset( $args['classes'] ) ? (array) $args['classes'] : array();
		$classes[] = 'wcmmq-qty';
		$args['classes'] = $classes;

		return $args;
	}

	/**
	 * Variation data so WooCommerce's own script updates min/max on variation change.
	 *
	 * @param array                $data      Variation data.
	 * @param WC_Product_Variable  $parent    Parent product.
	 * @param WC_Product_Variation $variation Variation.
	 * @return array
	 */
	public function filter_variation_data( $data, $parent, $variation ) {
		$limits = R3KMM_Product_Rules::get_limits( $variation );
		if ( ! R3KMM_Product_Rules::has_limits( $limits ) ) {
			return $data;
		}
		if ( $limits['min'] > 0 ) {
			$data['min_qty'] = $limits['min'];
		}
		if ( $limits['max'] > 0 ) {
			$existing        = isset( $data['max_qty'] ) ? (float) $data['max_qty'] : 0;
			$data['max_qty'] = $existing > 0 ? min( $existing, $limits['max'] ) : $limits['max'];
		}
		return $data;
	}

	/**
	 * Shop/archive "Add to cart" buttons (AJAX) start at the minimum quantity.
	 *
	 * @param array      $args    Button args.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function filter_loop_args( $args, $product ) {
		$min = $this->get_simple_loop_min( $product );
		if ( $min > 1 ) {
			$args['quantity'] = $min;
			$args['attributes']['data-quantity'] = $min;
		}
		return $args;
	}

	/**
	 * Non-AJAX archive buttons: pass the minimum quantity in the URL.
	 *
	 * @param string     $url     Add to cart URL.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function filter_loop_url( $url, $product ) {
		$min = $this->get_simple_loop_min( $product );
		return $min > 1 ? add_query_arg( 'quantity', $min, $url ) : $url;
	}

	/**
	 * Minimum quantity for simple products shown in loops (0 if not applicable).
	 *
	 * @param WC_Product $product Product.
	 * @return int
	 */
	private function get_simple_loop_min( $product ) {
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
			return 0;
		}
		$limits = R3KMM_Product_Rules::get_limits( $product );
		return $limits['min'];
	}

	/**
	 * Cart/Checkout Blocks: minimum quantity.
	 *
	 * @param int        $value   Default minimum.
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public function store_api_min( $value, $product ) {
		$limits = R3KMM_Product_Rules::get_limits( $product );
		return $limits['min'] > 0 ? $limits['min'] : $value;
	}

	/**
	 * Cart/Checkout Blocks: maximum quantity.
	 *
	 * @param int        $value   Default maximum (stock based).
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public function store_api_max( $value, $product ) {
		$limits = R3KMM_Product_Rules::get_limits( $product );
		if ( $limits['max'] <= 0 ) {
			return $value;
		}
		return $value ? min( (int) $value, $limits['max'] ) : $limits['max'];
	}

	/**
	 * Load the tiny validation script only where it is useful.
	 *
	 * @return void
	 */
	public function enqueue() {
		$needed = is_cart();
		if ( ! $needed && is_product() ) {
			$limits = R3KMM_Product_Rules::get_limits( (int) get_queried_object_id() );
			$needed = R3KMM_Product_Rules::has_limits( $limits );
		}
		if ( ! $needed ) {
			return;
		}

		wp_enqueue_script(
			'wcmmq-front',
			R3KMM_URL . 'assets/js/front.js',
			array(),
			R3KMM_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'wcmmq-front',
			'wcmmqData',
			array(
				/* translators: %s: minimum quantity */
				'min'     => __( 'You can purchase a minimum of %s units of this product.', '3rkadir-minmax' ),
				/* translators: %s: maximum quantity */
				'max'     => __( 'You can purchase a maximum of %s units of this product.', '3rkadir-minmax' ),
				'invalid' => __( 'The selected quantity is outside the allowed limits.', '3rkadir-minmax' ),
			)
		);
	}
}
