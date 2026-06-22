<?php
/**
 * Main plugin coordinator.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI;

use DraftLiftAI\Admin\AdminMenu;
use DraftLiftAI\Admin\GeneratePage;
use DraftLiftAI\Admin\NoticeManager;
use DraftLiftAI\Admin\SettingsPage;
use DraftLiftAI\Api\GenerateController;
use DraftLiftAI\Api\ProviderTestController;
use DraftLiftAI\Settings\SettingsRegistrar;
use DraftLiftAI\Settings\SettingsSanitizer;

/**
 * Wires plugin services to WordPress hooks.
 */
final class Plugin {
	public const VERSION     = '0.1.0';
	public const SLUG        = 'draftlift-ai';
	public const OPTION_NAME = 'draftlift_ai_settings';
	public const TEXT_DOMAIN = 'draftlift-ai';

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Returns the plugin singleton.
	 */
	public static function instance(): self {
		if (null === self::$instance) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Registers WordPress hooks.
	 */
	public function register(): void {
		add_action('plugins_loaded', [$this, 'load_textdomain']);
		add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);

		$notice_manager           = new NoticeManager();
		$settings_sanitizer       = new SettingsSanitizer();
		$settings_registrar       = new SettingsRegistrar($settings_sanitizer);
		$generate_page            = new GeneratePage();
		$settings_page            = new SettingsPage();
		$admin_menu               = new AdminMenu($generate_page, $settings_page);
		$generate_controller      = new GenerateController();
		$provider_test_controller = new ProviderTestController();

		$notice_manager->register();
		$settings_registrar->register();
		$admin_menu->register();
		$generate_controller->register();
		$provider_test_controller->register();
	}

	/**
	 * Loads plugin translations.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(self::TEXT_DOMAIN, false, dirname(plugin_basename($this->plugin_file())) . '/languages');
	}

	/**
	 * Enqueues admin assets on DraftLift AI pages only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public function enqueue_admin_assets(string $hook_suffix): void {
		$allowed_hooks = [
			'toplevel_page_' . self::SLUG,
			self::SLUG . '_page_' . self::SLUG . '-settings',
		];

		if (! in_array($hook_suffix, $allowed_hooks, true)) {
			return;
		}

		wp_enqueue_style(
			'draftlift-ai-admin',
			plugins_url('assets/css/admin.css', $this->plugin_file()),
			[],
			self::VERSION
		);

		wp_enqueue_script(
			'draftlift-ai-admin',
			plugins_url('assets/js/admin.js', $this->plugin_file()),
			[],
			self::VERSION,
			true
		);

		wp_localize_script(
			'draftlift-ai-admin',
			'draftLiftAIAdmin',
			[
				'ajaxUrl'           => admin_url('admin-ajax.php'),
				'providerTestNonce' => wp_create_nonce(ProviderTestController::NONCE_ACTION),
			]
		);
	}

	/**
	 * Returns the main plugin file path.
	 */
	private function plugin_file(): string {
		return dirname(__DIR__) . '/draftlift-ai.php';
	}

	/**
	 * Prevents direct construction.
	 */
	private function __construct() {
	}
}
