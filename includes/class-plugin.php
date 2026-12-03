<?php
/**
 * Main plugin class.
 *
 * @package WC_Variations_Manager
 */

namespace WC_Variations_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin class. Wires all components together.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor. Loads dependencies and hooks.
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Require class files.
	 */
	private function load_dependencies() {
		require_once WCVM_PLUGIN_DIR . 'includes/class-admin-menu.php';
		require_once WCVM_PLUGIN_DIR . 'includes/class-assets.php';
		require_once WCVM_PLUGIN_DIR . 'includes/class-inline-editor.php';
		require_once WCVM_PLUGIN_DIR . 'includes/class-quick-editor.php';
	}

	/**
	 * Initialize hooks for all components.
	 */
	private function init_hooks() {
		add_action( 'init', array( $this, 'load_textdomain' ) );

		new Admin_Menu();
		new Assets();
		new Inline_Editor();
		new Quick_Editor();
	}

	/**
	 * Load plugin text domain for translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'wc-variations-manager',
			false,
			dirname( plugin_basename( WCVM_PLUGIN_FILE ) ) . '/languages'
		);
	}
}
