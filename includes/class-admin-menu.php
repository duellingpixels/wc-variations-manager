<?php
/**
 * Admin menu registration.
 *
 * @package WC_Variations_Manager
 */

namespace WC_Variations_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Variations Manager submenu under WooCommerce Products.
 */
class Admin_Menu {

	/**
	 * The list table instance.
	 *
	 * @var Variations_List_Table|null
	 */
	private $list_table = null;

	/**
	 * Name of the per-user setting that stores "Variations per page".
	 */
	const PER_PAGE_OPTION = 'wcvm_variations_per_page';

	/**
	 * Rows per page when the user has not chosen a number.
	 */
	const PER_PAGE_DEFAULT = 20;

	/**
	 * Largest number of rows per page the plugin will save or show.
	 */
	const PER_PAGE_MAX = 200;

	/**
	 * Constructor. Hooks into admin_menu and the Screen Options save.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );

		/*
		 * WordPress saves Screen Options early in wp-admin/admin.php, before
		 * the admin_menu and load-{page} hooks run. This filter has to be in
		 * place by then, so it is added here and not in load_list_table().
		 */
		add_filter( 'set_screen_option_' . self::PER_PAGE_OPTION, array( $this, 'save_screen_option' ), 10, 3 );
	}

	/**
	 * Keep a rows-per-page number between 1 and PER_PAGE_MAX.
	 *
	 * @param mixed $value The number to check.
	 * @return int
	 */
	public static function clamp_per_page( $value ) {
		$value = absint( $value );

		if ( $value < 1 ) {
			return self::PER_PAGE_DEFAULT;
		}

		return min( $value, self::PER_PAGE_MAX );
	}

	/**
	 * Register the submenu page under Products.
	 */
	public function register_menu() {
		$hook = add_submenu_page(
			'edit.php?post_type=product',
			__( 'Variations Manager', 'wc-variations-manager' ),
			__( 'Variations Manager', 'wc-variations-manager' ),
			'edit_products',
			'wcvm-variations',
			array( $this, 'render_page' ),
			3
		);

		add_action( "load-{$hook}", array( $this, 'load_list_table' ) );
	}

	/**
	 * Initialize the list table on page load so Screen Options work.
	 */
	public function load_list_table() {
		$screen = get_current_screen();

		$screen->add_option(
			'per_page',
			array(
				'label'   => __( 'Variations per page', 'wc-variations-manager' ),
				'default' => self::PER_PAGE_DEFAULT,
				'option'  => self::PER_PAGE_OPTION,
			)
		);

		require_once WCVM_PLUGIN_DIR . 'includes/class-variations-list-table.php';
		$this->list_table = new Variations_List_Table();
	}

	/**
	 * Save the per_page screen option.
	 *
	 * WordPress core checks the Screen Options nonce (screen-options-nonce)
	 * and that a user is logged in before it calls this filter. Returning
	 * false tells WordPress not to save anything.
	 *
	 * @param mixed  $screen_option The value to save. False by default, which means "do not save".
	 * @param string $option        The option name.
	 * @param mixed  $value         The number the user entered.
	 * @return int|false|mixed
	 */
	public function save_screen_option( $screen_option, $option, $value ) {
		if ( self::PER_PAGE_OPTION !== $option ) {
			return $screen_option;
		}

		if ( ! current_user_can( 'edit_products' ) ) {
			return false;
		}

		return self::clamp_per_page( $value );
	}

	/**
	 * Render the admin page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'wc-variations-manager' ) );
		}

		$this->list_table->prepare_items();
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'Variations Manager', 'wc-variations-manager' ); ?>
			</h1>
			<hr class="wp-header-end">

			<form method="get">
				<input type="hidden" name="post_type" value="product">
				<input type="hidden" name="page" value="wcvm-variations">
				<?php
				$this->list_table->views();
				$this->list_table->search_box(
					__( 'Search variations', 'wc-variations-manager' ),
					'wcvm-search'
				);
				$this->list_table->display();
				?>
			</form>
		</div>
		<?php
	}
}
