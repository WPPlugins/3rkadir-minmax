<?php
/**
 * Category level quantity rules.
 *
 * @package R3KMM
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds min/max fields to product categories and resolves category limits.
 */
final class R3KMM_Category_Rules {

	const META_MIN     = 'wcmmq_min_qty';
	const META_MAX     = 'wcmmq_max_qty';
	const NONCE_ACTION = 'wcmmq_save_category';
	const NONCE_NAME   = 'wcmmq_category_nonce';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		if ( is_admin() ) {
			add_action( 'product_cat_add_form_fields', array( $this, 'render_add_fields' ) );
			add_action( 'product_cat_edit_form_fields', array( $this, 'render_edit_fields' ) );
			add_action( 'created_product_cat', array( $this, 'save' ) );
			add_action( 'edited_product_cat', array( $this, 'save' ) );
		}
	}

	/**
	 * Fields on the "add category" form.
	 *
	 * @return void
	 */
	public function render_add_fields() {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="form-field">
			<label for="wcmmq_min_qty"><?php esc_html_e( 'Minimum Quantity', '3rkadir-minmax' ); ?></label>
			<input type="number" id="wcmmq_min_qty" name="wcmmq_min_qty" value="" min="0" step="1" />
		</div>
		<div class="form-field">
			<label for="wcmmq_max_qty"><?php esc_html_e( 'Maximum Quantity', '3rkadir-minmax' ); ?></label>
			<input type="number" id="wcmmq_max_qty" name="wcmmq_max_qty" value="" min="0" step="1" />
			<p><?php esc_html_e( 'Leave empty or 0 for no limit. Product-level limits override category limits.', '3rkadir-minmax' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Fields on the "edit category" form.
	 *
	 * @param WP_Term $term Term being edited.
	 * @return void
	 */
	public function render_edit_fields( $term ) {
		$limits = self::get_term_limits( $term->term_id );
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<tr class="form-field">
			<th scope="row"><label for="wcmmq_min_qty"><?php esc_html_e( 'Minimum Quantity', '3rkadir-minmax' ); ?></label></th>
			<td><input type="number" id="wcmmq_min_qty" name="wcmmq_min_qty" value="<?php echo esc_attr( $limits['min'] ? $limits['min'] : '' ); ?>" min="0" step="1" /></td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="wcmmq_max_qty"><?php esc_html_e( 'Maximum Quantity', '3rkadir-minmax' ); ?></label></th>
			<td>
				<input type="number" id="wcmmq_max_qty" name="wcmmq_max_qty" value="<?php echo esc_attr( $limits['max'] ? $limits['max'] : '' ); ?>" min="0" step="1" />
				<p class="description"><?php esc_html_e( 'Leave empty or 0 for no limit. Product-level limits override category limits.', '3rkadir-minmax' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save category limits.
	 *
	 * @param int $term_id Term ID.
	 * @return void
	 */
	public function save( $term_id ) {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}

		$min = isset( $_POST['wcmmq_min_qty'] ) ? min( 1000000, absint( sanitize_text_field( wp_unslash( $_POST['wcmmq_min_qty'] ) ) ) ) : 0;
		$max = isset( $_POST['wcmmq_max_qty'] ) ? min( 1000000, absint( sanitize_text_field( wp_unslash( $_POST['wcmmq_max_qty'] ) ) ) ) : 0;
		if ( $min > 0 && $max > 0 && $min > $max ) {
			$max = $min;
		}

		foreach ( array(
			self::META_MIN => $min,
			self::META_MAX => $max,
		) as $key => $value ) {
			if ( $value > 0 ) {
				update_term_meta( $term_id, $key, $value );
			} else {
				delete_term_meta( $term_id, $key );
			}
		}
	}

	/**
	 * Limits of a single category (0 = not set).
	 *
	 * @param int $term_id Term ID.
	 * @return array{min:int,max:int}
	 */
	public static function get_term_limits( $term_id ) {
		return array(
			'min' => absint( get_term_meta( $term_id, self::META_MIN, true ) ),
			'max' => absint( get_term_meta( $term_id, self::META_MAX, true ) ),
		);
	}

	/**
	 * Category level rule for a product.
	 *
	 * For each assigned category the nearest ancestor (or itself) that has a rule is used.
	 * When several categories apply, the strictest combination wins (highest min, lowest max).
	 *
	 * @param int $product_id Parent product ID.
	 * @return array{min:int,max:int}
	 */
	public static function get_product_level( $product_id ) {
		$result = array(
			'min' => 0,
			'max' => 0,
		);
		$terms  = get_the_terms( $product_id, 'product_cat' );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return $result;
		}

		foreach ( $terms as $term ) {
			$current = $term;
			$guard   = 0;
			while ( $current && ! is_wp_error( $current ) && $guard < 20 ) {
				++$guard;
				$limits = self::get_term_limits( $current->term_id );
				if ( $limits['min'] > 0 || $limits['max'] > 0 ) {
					$result['min'] = max( $result['min'], $limits['min'] );
					if ( $limits['max'] > 0 ) {
						$result['max'] = $result['max'] > 0 ? min( $result['max'], $limits['max'] ) : $limits['max'];
					}
					break;
				}
				$current = $current->parent ? get_term( $current->parent, 'product_cat' ) : null;
			}
		}

		return $result;
	}
}
