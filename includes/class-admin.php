<?php
/**
 * Premium admin panel: top bar, settings (global + category rules).
 *
 * @package R3KMM
 * @author  3rkadir <https://github.com/3rkadir>
 */

defined( 'ABSPATH' ) || exit;

/**
 * 3rkadir-MinMax admin screen.
 */
final class R3KMM_Admin {

	// The option name is unchanged on purpose: settings of the previous plugin are kept.
	const OPTION = 'wcmmq_settings';
	const GROUP  = 'r3mm_settings_group';
	const PAGE   = '3rkadir-minmax';

	/**
	 * Settings page hook suffix.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'redirect_legacy' ), 1 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'in_admin_header', array( $this, 'render_bar' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( $this, 'capability' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( R3KMM_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Global limits (0 = not set).
	 *
	 * @return array{min:int,max:int}
	 */
	public static function get_global_limits() {
		$options = get_option( self::OPTION, array() );
		$options = is_array( $options ) ? $options : array();
		return array(
			'min' => isset( $options['min'] ) ? absint( $options['min'] ) : 0,
			'max' => isset( $options['max'] ) ? absint( $options['max'] ) : 0,
		);
	}

	/**
	 * Sanitize a quantity: non-negative integer, capped to a sane maximum.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function sanitize_qty( $value ) {
		return min( 1000000, absint( sanitize_text_field( (string) $value ) ) );
	}

	/**
	 * Capability for saving through options.php.
	 *
	 * @return string
	 */
	public function capability() {
		return self::capability_name();
	}

	/**
	 * Capability required for the settings page.
	 *
	 * @return string
	 */
	public static function capability_name() {
		return current_user_can( 'manage_woocommerce' ) ? 'manage_woocommerce' : 'manage_options';
	}

	/**
	 * URL of the settings page.
	 *
	 * @return string
	 */
	public static function settings_url() {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * Is the current request our settings page?
	 *
	 * @return bool
	 */
	public static function is_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check.
		return isset( $_GET['page'] ) && self::PAGE === sanitize_key( wp_unslash( $_GET['page'] ) );
	}

	/**
	 * Old page slugs keep working: redirect them to the current page.
	 *
	 * @return void
	 */
	public function redirect_legacy() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only redirect.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( in_array( $page, array( '3r-minmax', 'wcmmq-settings', 'wcmmq', 'wc-min-max', 'wc-min-max-quantity', 'woocommerce-minimum-maksimum-adet-secimi', 'min-max-adet-ayarlari' ), true ) && current_user_can( self::capability_name() ) ) {
			wp_safe_redirect( self::settings_url() );
			exit;
		}
	}

	/**
	 * Logo as data URI (used in the bar).
	 *
	 * @return string
	 */
	private static function logo_uri() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#818cf8"/><stop offset="1" stop-color="#7c3aed"/></linearGradient></defs><rect width="64" height="64" rx="16" fill="url(#g)"/><text x="32" y="43" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="30" font-weight="800" fill="#ffffff" letter-spacing="-1">3R</text></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Menu icon (monochrome).
	 *
	 * @return string
	 */
	private static function menu_icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><text x="10" y="14.5" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="11" font-weight="800" fill="#a7aaad">3R</text></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Top level menu (independent from WooCommerce).
	 *
	 * @return void
	 */
	public function add_menu() {
		$this->hook = (string) add_menu_page(
			'3rkadir-MinMax',
			'3rkadir-MinMax',
			self::capability_name(),
			self::PAGE,
			array( $this, 'render_page' ),
			self::menu_icon(),
			56
		);
	}

	/**
	 * Body class for scoped styles.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		return self::is_page() ? $classes . ' r3mm-page' : $classes;
	}

	/**
	 * Settings link on the plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::settings_url() ) . '">' . esc_html__( 'Settings', '3rkadir-minmax' ) . '</a>' );
		return $links;
	}

	/**
	 * Register the setting.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(
					'min' => 0,
					'max' => 0,
				),
			)
		);
	}

	/**
	 * Sanitize settings. Category limits are stored as term meta.
	 *
	 * @param mixed $input Raw input (already unslashed by options.php).
	 * @return array{min:int,max:int}
	 */
	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$min   = isset( $input['min'] ) ? self::sanitize_qty( $input['min'] ) : 0;
		$max   = isset( $input['max'] ) ? self::sanitize_qty( $input['max'] ) : 0;

		$range_fixed = false;
		if ( $min > 0 && $max > 0 && $min > $max ) {
			$max         = $min;
			$range_fixed = true;
		}

		if ( class_exists( 'R3KMM_Category_Rules' ) && taxonomy_exists( 'product_cat' ) && isset( $input['categories'] ) && is_array( $input['categories'] ) ) {
			foreach ( array_slice( $input['categories'], 0, 2000, true ) as $term_id => $limits ) {
				$term_id = absint( $term_id );
				if ( ! $term_id || ! is_array( $limits ) || ! term_exists( $term_id, 'product_cat' ) || ! current_user_can( 'edit_term', $term_id ) ) {
					continue;
				}
				$cat_min = isset( $limits['min'] ) ? self::sanitize_qty( $limits['min'] ) : 0;
				$cat_max = isset( $limits['max'] ) ? self::sanitize_qty( $limits['max'] ) : 0;
				if ( $cat_min > 0 && $cat_max > 0 && $cat_min > $cat_max ) {
					$cat_max     = $cat_min;
					$range_fixed = true;
				}
				foreach ( array(
					R3KMM_Category_Rules::META_MIN => $cat_min,
					R3KMM_Category_Rules::META_MAX => $cat_max,
				) as $key => $value ) {
					if ( $value > 0 ) {
						update_term_meta( $term_id, $key, $value );
					} else {
						delete_term_meta( $term_id, $key );
					}
				}
			}
		}

		if ( $range_fixed ) {
			add_settings_error(
				self::OPTION,
				'r3mm_range',
				__( 'The maximum quantity cannot be lower than the minimum quantity. The maximum was set equal to the minimum.', '3rkadir-minmax' ),
				'warning'
			);
		}

		return array(
			'min' => $min,
			'max' => $max,
		);
	}

	/**
	 * Premium top bar with the 3R logo (printed above notices).
	 *
	 * @return void
	 */
	public function render_bar() {
		if ( ! self::is_page() ) {
			return;
		}
		?>
		<div class="r3mm-bar">
			<div class="r3mm-brand">
				<img class="r3mm-logo" src="<?php echo esc_attr( self::logo_uri() ); ?>" width="44" height="44" alt="3R">
				<div class="r3mm-brand-text">
					<strong><?php echo esc_html( '3rkadir-MinMax' ); ?></strong>
					<span><?php esc_html_e( 'Premium quantity limit management', '3rkadir-minmax' ); ?></span>
				</div>
				<span class="r3mm-ver">v<?php echo esc_html( R3KMM_VERSION ); ?></span>
			</div>
			<nav class="r3mm-nav" aria-label="<?php esc_attr_e( 'Quick links', '3rkadir-minmax' ); ?>">
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>"><?php esc_html_e( 'Products', '3rkadir-minmax' ); ?></a>
					<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ) ); ?>"><?php esc_html_e( 'Categories', '3rkadir-minmax' ); ?></a>
				<?php endif; ?>
				<a href="mailto:3rkadir@gmail.com"><?php esc_html_e( 'Support', '3rkadir-minmax' ); ?></a>
			</nav>
		</div>
		<?php
	}

	/**
	 * Human readable range.
	 *
	 * @param int $min Min.
	 * @param int $max Max.
	 * @return string
	 */
	private static function format_range( $min, $max ) {
		if ( ! $min && ! $max ) {
			return __( 'No limit', '3rkadir-minmax' );
		}
		if ( $min && $max ) {
			/* translators: 1: minimum, 2: maximum */
			return sprintf( __( 'Min %1$s · Max %2$s', '3rkadir-minmax' ), number_format_i18n( $min ), number_format_i18n( $max ) );
		}
		if ( $min ) {
			/* translators: %s: minimum quantity */
			return sprintf( __( 'Min %s', '3rkadir-minmax' ), number_format_i18n( $min ) );
		}
		/* translators: %s: maximum quantity */
		return sprintf( __( 'Max %s', '3rkadir-minmax' ), number_format_i18n( $max ) );
	}

	/**
	 * Number of products that have their own rule.
	 *
	 * @return int
	 */
	private static function count_products_with_rules() {
		if ( ! post_type_exists( 'product' ) ) {
			return 0;
		}
		$query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'     => '_wcmmq_min_qty',
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
					array(
						'key'     => '_wcmmq_max_qty',
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		return (int) $query->found_posts;
	}

	/**
	 * A "−  [n]  +" number control.
	 *
	 * @param string $name  Field name.
	 * @param int    $value Value.
	 * @param string $label Accessible label.
	 * @return void
	 */
	private static function stepper( $name, $value, $label ) {
		?>
		<div class="r3mm-stepper">
			<button type="button" data-step="-1" aria-label="<?php esc_attr_e( 'Decrease', '3rkadir-minmax' ); ?>">&minus;</button>
			<input type="number" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ? $value : '' ); ?>" data-initial="<?php echo esc_attr( $value ? $value : '' ); ?>" min="0" step="1" placeholder="0" aria-label="<?php echo esc_attr( $label ); ?>">
			<button type="button" data-step="1" aria-label="<?php esc_attr_e( 'Increase', '3rkadir-minmax' ); ?>">+</button>
		</div>
		<?php
	}

	/**
	 * Recursively print category rows.
	 *
	 * @param array $children Terms grouped by parent ID.
	 * @param int   $parent   Parent term ID.
	 * @param int   $depth    Depth.
	 * @return void
	 */
	private function render_category_rows( $children, $parent, $depth ) {
		if ( empty( $children[ $parent ] ) ) {
			return;
		}
		foreach ( $children[ $parent ] as $term ) {
			$limits = R3KMM_Category_Rules::get_term_limits( $term->term_id );
			$active = $limits['min'] > 0 || $limits['max'] > 0;
			?>
			<tr class="r3mm-row<?php echo $active ? ' has-rule' : ''; ?>" data-name="<?php echo esc_attr( function_exists( 'mb_strtolower' ) ? mb_strtolower( $term->name ) : strtolower( $term->name ) ); ?>">
				<td class="r3mm-cat" style="padding-left:<?php echo (int) ( 16 + $depth * 22 ); ?>px">
					<?php echo $depth ? '<span class="r3mm-branch" aria-hidden="true">&#8627;</span> ' : ''; ?>
					<strong><?php echo esc_html( $term->name ); ?></strong>
					<span class="r3mm-badge"><?php esc_html_e( 'Rule active', '3rkadir-minmax' ); ?></span>
				</td>
				<td><?php self::stepper( self::OPTION . '[categories][' . (int) $term->term_id . '][min]', $limits['min'], __( 'Minimum Quantity', '3rkadir-minmax' ) ); ?></td>
				<td><?php self::stepper( self::OPTION . '[categories][' . (int) $term->term_id . '][max]', $limits['max'], __( 'Maximum Quantity', '3rkadir-minmax' ) ); ?></td>
				<td class="r3mm-clear-cell"><button type="button" class="r3mm-clear" aria-label="<?php esc_attr_e( 'Clear', '3rkadir-minmax' ); ?>" title="<?php esc_attr_e( 'Clear', '3rkadir-minmax' ); ?>">&times;</button></td>
			</tr>
			<?php
			$this->render_category_rows( $children, (int) $term->term_id, $depth + 1 );
		}
	}

	/**
	 * Settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( self::capability_name() ) ) {
			return;
		}
		$g        = self::get_global_limits();
		$has_cats = class_exists( 'R3KMM_Category_Rules' ) && taxonomy_exists( 'product_cat' );
		$terms    = $has_cats ? get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		) : array();
		$terms    = is_wp_error( $terms ) ? array() : $terms;
		$children = array();
		$cat_rule = 0;
		foreach ( $terms as $term ) {
			$children[ (int) $term->parent ][] = $term;
			$l                                 = R3KMM_Category_Rules::get_term_limits( $term->term_id );
			$cat_rule                         += ( $l['min'] > 0 || $l['max'] > 0 ) ? 1 : 0;
		}
		?>
		<div class="wrap r3mm-wrap">
			<h1 class="r3mm-title"><?php esc_html_e( 'Quantity limits', '3rkadir-minmax' ); ?></h1>
			<?php settings_errors(); ?>

			<div class="r3mm-stats">
				<div class="r3mm-stat">
					<span class="r3mm-stat-label"><?php esc_html_e( 'Global rule', '3rkadir-minmax' ); ?></span>
					<span class="r3mm-stat-value"><?php echo esc_html( self::format_range( $g['min'], $g['max'] ) ); ?></span>
				</div>
				<div class="r3mm-stat">
					<span class="r3mm-stat-label"><?php esc_html_e( 'Categories with a rule', '3rkadir-minmax' ); ?></span>
					<span class="r3mm-stat-value"><?php echo esc_html( number_format_i18n( $cat_rule ) ); ?></span>
				</div>
				<div class="r3mm-stat">
					<span class="r3mm-stat-label"><?php esc_html_e( 'Products with a rule', '3rkadir-minmax' ); ?></span>
					<span class="r3mm-stat-value"><?php echo esc_html( number_format_i18n( self::count_products_with_rules() ) ); ?></span>
				</div>
			</div>

			<section class="r3mm-card">
				<h2><?php esc_html_e( 'Rule priority', '3rkadir-minmax' ); ?></h2>
				<p class="r3mm-sub"><?php esc_html_e( 'The most specific rule always wins.', '3rkadir-minmax' ); ?></p>
				<ol class="r3mm-flow">
					<li><b>1</b><div><strong><?php esc_html_e( 'Product rule', '3rkadir-minmax' ); ?></strong><span><?php esc_html_e( 'Set in the product’s Quantity Limits tab. Overrides everything.', '3rkadir-minmax' ); ?></span></div></li>
					<li><b>2</b><div><strong><?php esc_html_e( 'Category rule', '3rkadir-minmax' ); ?></strong><span><?php esc_html_e( 'Used when the product has no rule.', '3rkadir-minmax' ); ?></span></div></li>
					<li><b>3</b><div><strong><?php esc_html_e( 'Global rule', '3rkadir-minmax' ); ?></strong><span><?php esc_html_e( 'Used when neither the product nor its category has a rule.', '3rkadir-minmax' ); ?></span></div></li>
				</ol>
			</section>

			<form method="post" action="options.php" id="r3mm-form">
				<?php settings_fields( self::GROUP ); ?>

				<section class="r3mm-card">
					<h2><?php esc_html_e( 'Global Rules', '3rkadir-minmax' ); ?></h2>
					<p class="r3mm-sub"><?php esc_html_e( 'Applies to every product that has no product or category rule. Leave empty or 0 for no limit.', '3rkadir-minmax' ); ?></p>
					<div class="r3mm-grid">
						<div class="r3mm-field">
							<label><?php esc_html_e( 'Global Minimum Quantity', '3rkadir-minmax' ); ?></label>
							<?php self::stepper( self::OPTION . '[min]', $g['min'], __( 'Global Minimum Quantity', '3rkadir-minmax' ) ); ?>
						</div>
						<div class="r3mm-field">
							<label><?php esc_html_e( 'Global Maximum Quantity', '3rkadir-minmax' ); ?></label>
							<?php self::stepper( self::OPTION . '[max]', $g['max'], __( 'Global Maximum Quantity', '3rkadir-minmax' ) ); ?>
						</div>
					</div>
				</section>

				<section class="r3mm-card">
					<div class="r3mm-card-head">
						<div>
							<h2><?php esc_html_e( 'Category Rules', '3rkadir-minmax' ); ?></h2>
							<p class="r3mm-sub"><?php esc_html_e( 'Limits entered here are saved to the category and can also be edited on the category screen. Product-level limits override category limits.', '3rkadir-minmax' ); ?></p>
						</div>
						<?php if ( $terms ) : ?>
							<input type="search" id="r3mm-search" class="r3mm-search" placeholder="<?php esc_attr_e( 'Search categories…', '3rkadir-minmax' ); ?>" aria-label="<?php esc_attr_e( 'Search categories…', '3rkadir-minmax' ); ?>">
						<?php endif; ?>
					</div>
					<?php if ( $terms ) : ?>
						<div class="r3mm-table-wrap">
							<table class="r3mm-table">
								<thead><tr>
									<th><?php esc_html_e( 'Category', '3rkadir-minmax' ); ?></th>
									<th><?php esc_html_e( 'Minimum Quantity', '3rkadir-minmax' ); ?></th>
									<th><?php esc_html_e( 'Maximum Quantity', '3rkadir-minmax' ); ?></th>
									<th></th>
								</tr></thead>
								<tbody id="r3mm-rows"><?php $this->render_category_rows( $children, 0, 0 ); ?></tbody>
							</table>
							<p class="r3mm-empty" id="r3mm-empty" hidden><?php esc_html_e( 'No categories match your search.', '3rkadir-minmax' ); ?></p>
						</div>
					<?php else : ?>
						<p class="r3mm-empty"><?php esc_html_e( 'No product categories found.', '3rkadir-minmax' ); ?></p>
					<?php endif; ?>
				</section>

				<div class="r3mm-savebar" id="r3mm-savebar">
					<span class="r3mm-dirty" id="r3mm-dirty" hidden><i></i><?php esc_html_e( 'You have unsaved changes.', '3rkadir-minmax' ); ?></span>
					<button type="submit" class="r3mm-save"><?php esc_html_e( 'Save changes', '3rkadir-minmax' ); ?></button>
				</div>
			</form>

			<p class="r3mm-foot"><?php esc_html_e( 'Made by 3rkadir', '3rkadir-minmax' ); ?> · <a href="https://github.com/3rkadir" target="_blank" rel="noopener">github.com/3rkadir</a></p>
		</div>
		<?php
	}

	/**
	 * Assets: premium panel on our page, tab icon on the product screen.
	 *
	 * @param string $hook Hook suffix.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( '' !== $this->hook && $hook === $this->hook ) {
			wp_enqueue_style( 'r3mm-settings', R3KMM_URL . 'assets/css/settings.css', array(), R3KMM_VERSION );
			wp_enqueue_script( 'r3mm-settings', R3KMM_URL . 'assets/js/settings.js', array(), R3KMM_VERSION, true );
			return;
		}
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( $screen && 'product' === $screen->post_type ) {
			wp_enqueue_style( 'r3mm-admin', R3KMM_URL . 'assets/css/admin.css', array(), R3KMM_VERSION );
		}
	}
}
