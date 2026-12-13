<?php
/**
 * Product level quantity rules and rule resolution.
 *
 * @package R3KMM
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product data tab + the rule resolver (product > category > global).
 */
final class R3KMM_Product_Rules {

	const META_MIN     = '_wcmmq_min_qty';
	const META_MAX     = '_wcmmq_max_qty';
	const NONCE_ACTION = 'wcmmq_save_product';
	const NONCE_NAME   = 'wcmmq_product_nonce';

	/**
	 * Per-request cache of resolved limits.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Register hooks.
	 */
	public function __construct() {
		if ( is_admin() ) {
			add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
			add_action( 'woocommerce_product_data_panels', array( $this, 'render_panel' ) );
			add_action( 'woocommerce_process_product_meta', array( $this, 'save' ) );
		}
		// Drop the per-request cache whenever rules may have changed.
		add_action( 'woocommerce_update_product', array( __CLASS__, 'flush_cache' ) );
		add_action( 'update_option_wcmmq_settings', array( __CLASS__, 'flush_cache' ) );
	}

	/**
	 * Flush the per-request cache.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		self::$cache = array();
	}

	/**
	 * Add "Quantity Limits" tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs['wcmmq'] = array(
			'label'    => __( 'Quantity Limits', '3rkadir-minmax' ),
			'target'   => 'wcmmq_product_data',
			'class'    => array( 'hide_if_grouped', 'hide_if_external' ),
			'priority' => 25,
		);
		return $tabs;
	}

	/**
	 * Render tab panel.
	 *
	 * @return void
	 */
	public function render_panel() {
		global $post;
		$product_id = $post ? $post->ID : 0;
		$min        = absint( get_post_meta( $product_id, self::META_MIN, true ) );
		$max        = absint( get_post_meta( $product_id, self::META_MAX, true ) );
		?>
		<div id="wcmmq_product_data" class="panel woocommerce_options_panel">
			<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
			<div class="options_group">
				<?php
				woocommerce_wp_text_input(
					array(
						'id'                => 'wcmmq_min_qty',
						'label'             => __( 'Minimum Quantity', '3rkadir-minmax' ),
						'type'              => 'number',
						'value'             => $min ? $min : '',
						'desc_tip'          => true,
						'description'       => __( 'Leave empty or 0 to use the category or global rule.', '3rkadir-minmax' ),
						'custom_attributes' => array(
							'min'  => '0',
							'step' => '1',
						),
					)
				);
				woocommerce_wp_text_input(
					array(
						'id'                => 'wcmmq_max_qty',
						'label'             => __( 'Maximum Quantity', '3rkadir-minmax' ),
						'type'              => 'number',
						'value'             => $max ? $max : '',
						'desc_tip'          => true,
						'description'       => __( 'Leave empty or 0 to use the category or global rule.', '3rkadir-minmax' ),
						'custom_attributes' => array(
							'min'  => '0',
							'step' => '1',
						),
					)
				);
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Save product limits.
	 *
	 * @param int $post_id Product ID.
	 * @return void
	 */
	public function save( $post_id ) {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$min = isset( $_POST['wcmmq_min_qty'] ) ? min( 1000000, absint( sanitize_text_field( wp_unslash( $_POST['wcmmq_min_qty'] ) ) ) ) : 0;
		$max = isset( $_POST['wcmmq_max_qty'] ) ? min( 1000000, absint( sanitize_text_field( wp_unslash( $_POST['wcmmq_max_qty'] ) ) ) ) : 0;
		if ( $min > 0 && $max > 0 && $min > $max ) {
			$max = $min;
		}

		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return;
		}
		foreach ( array(
			self::META_MIN => $min,
			self::META_MAX => $max,
		) as $key => $value ) {
			if ( $value > 0 ) {
				$product->update_meta_data( $key, $value );
			} else {
				$product->delete_meta_data( $key );
			}
		}
		$product->save_meta_data();
	}

	/**
	 * Product level rule.
	 *
	 * @param int $product_id Parent product ID.
	 * @return array{min:int,max:int}
	 */
	public static function get_product_level( $product_id ) {
		return array(
			'min' => absint( get_post_meta( $product_id, self::META_MIN, true ) ),
			'max' => absint( get_post_meta( $product_id, self::META_MAX, true ) ),
		);
	}

	/**
	 * Resolve the effective limits for a product (or variation).
	 *
	 * Priority: product > category > global. The first level that defines a
	 * minimum OR a maximum wins completely; lower levels are ignored.
	 *
	 * @param WC_Product|int $product Product object or ID.
	 * @return array{min:int,max:int,source:string} 0 means "no limit".
	 */
	public static function get_limits( $product ) {
		if ( is_numeric( $product ) ) {
			$product = wc_get_product( (int) $product );
		}
		if ( ! $product instanceof WC_Product ) {
			return array(
				'min'    => 0,
				'max'    => 0,
				'source' => 'none',
			);
		}

		$product_id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		if ( isset( self::$cache[ $product_id ] ) ) {
			return self::$cache[ $product_id ];
		}

		$result = array(
			'min'    => 0,
			'max'    => 0,
			'source' => 'none',
		);

		/**
		 * Rule levels in priority order. Pro add-ons can insert levels
		 * (role, variation, brand, date...) before the built-in ones.
		 * Each callback receives the parent product ID and returns array( 'min' => int, 'max' => int ).
		 */
		$levels = apply_filters(
			'wcmmq_rule_levels',
			array(
				'product'  => array( __CLASS__, 'get_product_level' ),
				'category' => array( 'R3KMM_Category_Rules', 'get_product_level' ),
				'global'   => array( 'R3KMM_Admin', 'get_global_limits' ),
			),
			$product_id
		);

		foreach ( $levels as $source => $callback ) {
			if ( ! is_callable( $callback ) ) {
				continue;
			}
			$level = call_user_func( $callback, $product_id );
			$min   = is_array( $level ) && isset( $level['min'] ) ? absint( $level['min'] ) : 0;
			$max   = is_array( $level ) && isset( $level['max'] ) ? absint( $level['max'] ) : 0;
			if ( $min > 0 || $max > 0 ) {
				if ( $min > 0 && $max > 0 && $min > $max ) {
					$max = $min;
				}
				$result = array(
					'min'    => $min,
					'max'    => $max,
					'source' => (string) $source,
				);
				break;
			}
		}

		/**
		 * Filter the final limits.
		 *
		 * @param array $result     Array with min, max, source.
		 * @param int   $product_id Parent product ID.
		 */
		$result = apply_filters( 'wcmmq_product_limits', $result, $product_id );

		self::$cache[ $product_id ] = $result;
		return $result;
	}

	/**
	 * Whether any limit applies.
	 *
	 * @param array $limits Result of get_limits().
	 * @return bool
	 */
	public static function has_limits( $limits ) {
		return $limits['min'] > 0 || $limits['max'] > 0;
	}
}
