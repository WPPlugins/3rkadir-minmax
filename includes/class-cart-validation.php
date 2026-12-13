<?php
/**
 * Add to cart / cart update / checkout validation.
 *
 * @package R3KMM
 */

defined( 'ABSPATH' ) || exit;

/**
 * Server-side enforcement of quantity limits.
 */
final class R3KMM_Cart_Validation {

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 10, 3 );
		add_filter( 'woocommerce_update_cart_validation', array( $this, 'validate_cart_update' ), 10, 4 );
		add_action( 'woocommerce_check_cart_items', array( $this, 'validate_cart' ) );
		add_action( 'woocommerce_store_api_cart_errors', array( $this, 'validate_store_api_cart' ), 10, 2 );
	}

	/**
	 * Build the error message for a quantity, or an empty string when valid.
	 *
	 * @param array $limits   Limits (min, max).
	 * @param int   $quantity Total quantity.
	 * @return string
	 */
	public static function get_violation_message( $limits, $quantity ) {
		if ( $limits['min'] > 0 && $quantity < $limits['min'] ) {
			/* translators: %s: minimum quantity */
			return sprintf( __( 'You can purchase a minimum of %s units of this product.', '3rkadir-minmax' ), number_format_i18n( $limits['min'] ) );
		}
		if ( $limits['max'] > 0 && $quantity > $limits['max'] ) {
			/* translators: %s: maximum quantity */
			return sprintf( __( 'You can purchase a maximum of %s units of this product.', '3rkadir-minmax' ), number_format_i18n( $limits['max'] ) );
		}
		return '';
	}

	/**
	 * Quantity of a product (all variations) already in the cart.
	 *
	 * @param int    $product_id  Parent product ID.
	 * @param string $exclude_key Cart item key to ignore.
	 * @return int
	 */
	private function get_cart_quantity( $product_id, $exclude_key = '' ) {
		$total = 0;
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $total;
		}
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			if ( (string) $key !== (string) $exclude_key && (int) $item['product_id'] === (int) $product_id ) {
				$total += (int) $item['quantity'];
			}
		}
		return $total;
	}

	/**
	 * Validate when adding to the cart.
	 *
	 * @param bool $passed     Current validation state.
	 * @param int  $product_id Product ID.
	 * @param int  $quantity   Quantity being added.
	 * @return bool
	 */
	public function validate_add_to_cart( $passed, $product_id, $quantity ) {
		if ( ! $passed ) {
			return $passed;
		}
		$limits = R3KMM_Product_Rules::get_limits( (int) $product_id );
		if ( ! R3KMM_Product_Rules::has_limits( $limits ) ) {
			return $passed;
		}

		$total   = $this->get_cart_quantity( (int) $product_id ) + (int) $quantity;
		$message = self::get_violation_message( $limits, $total );
		if ( '' !== $message ) {
			wc_add_notice( $message, 'error' );
			return false;
		}
		return $passed;
	}

	/**
	 * Validate when the cart quantity is changed.
	 *
	 * @param bool   $passed        Current validation state.
	 * @param string $cart_item_key Cart item key.
	 * @param array  $values        Cart item data.
	 * @param int    $quantity      New quantity.
	 * @return bool
	 */
	public function validate_cart_update( $passed, $cart_item_key, $values, $quantity ) {
		if ( ! $passed || (int) $quantity <= 0 ) {
			return $passed;
		}
		$product_id = isset( $values['product_id'] ) ? (int) $values['product_id'] : 0;
		$limits     = R3KMM_Product_Rules::get_limits( $product_id );
		if ( ! R3KMM_Product_Rules::has_limits( $limits ) ) {
			return $passed;
		}

		$total   = $this->get_cart_quantity( $product_id, $cart_item_key ) + (int) $quantity;
		$message = self::get_violation_message( $limits, $total );
		if ( '' !== $message ) {
			wc_add_notice( $this->prefix_with_name( $product_id, $message ), 'error' );
			return false;
		}
		return $passed;
	}

	/**
	 * Collect all violations in the current cart.
	 *
	 * @return string[]
	 */
	private function get_cart_violations() {
		$messages = array();
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $messages;
		}

		$totals = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$pid            = (int) $item['product_id'];
			$totals[ $pid ] = ( $totals[ $pid ] ?? 0 ) + (int) $item['quantity'];
		}

		foreach ( $totals as $pid => $qty ) {
			$limits  = R3KMM_Product_Rules::get_limits( $pid );
			$message = R3KMM_Product_Rules::has_limits( $limits ) ? self::get_violation_message( $limits, $qty ) : '';
			if ( '' !== $message ) {
				$messages[] = $this->prefix_with_name( $pid, $message );
			}
		}
		return $messages;
	}

	/**
	 * Final validation on cart and checkout; errors here stop the payment.
	 *
	 * @return void
	 */
	public function validate_cart() {
		foreach ( $this->get_cart_violations() as $message ) {
			wc_add_notice( $message, 'error' );
		}
	}

	/**
	 * Same validation for the Cart/Checkout Blocks (Store API).
	 *
	 * @param WP_Error $errors Error collector.
	 * @return void
	 */
	public function validate_store_api_cart( $errors ) {
		if ( ! $errors instanceof WP_Error ) {
			return;
		}
		foreach ( $this->get_cart_violations() as $message ) {
			$errors->add( 'wcmmq_quantity_limit', $message );
		}
	}

	/**
	 * Prefix a message with the product name.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $message    Message.
	 * @return string
	 */
	private function prefix_with_name( $product_id, $message ) {
		$product = wc_get_product( $product_id );
		$name    = $product ? $product->get_name() : '';
		return '' !== $name ? $name . ': ' . $message : $message;
	}
}
