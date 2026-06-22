<?php
/**
 * Admin menu registration.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Admin;

use DraftLiftAI\Plugin;
use DraftLiftAI\Support\Capabilities;

/**
 * Registers DraftLift AI admin pages.
 */
final class AdminMenu {
	/**
	 * Generate page renderer.
	 *
	 * @var GeneratePage
	 */
	private GeneratePage $generate_page;

	/**
	 * Settings page renderer.
	 *
	 * @var SettingsPage
	 */
	private SettingsPage $settings_page;

	/**
	 * Creates the menu registrar.
	 *
	 * @param GeneratePage $generate_page Generate page renderer.
	 * @param SettingsPage $settings_page Settings page renderer.
	 */
	public function __construct(GeneratePage $generate_page, SettingsPage $settings_page) {
		$this->generate_page = $generate_page;
		$this->settings_page = $settings_page;
	}

	/**
	 * Registers admin menu hooks.
	 */
	public function register(): void {
		add_action('admin_menu', [$this, 'add_pages']);
	}

	/**
	 * Adds the plugin admin pages.
	 */
	public function add_pages(): void {
		add_menu_page(
			__('Generate Draft', 'draftlift-ai'),
			__('DraftLift AI', 'draftlift-ai'),
			Capabilities::generate(),
			Plugin::SLUG,
			[$this->generate_page, 'render'],
			'dashicons-edit-page',
			58
		);

		add_submenu_page(
			Plugin::SLUG,
			__('Generate Draft', 'draftlift-ai'),
			__('Generate Draft', 'draftlift-ai'),
			Capabilities::generate(),
			Plugin::SLUG,
			[$this->generate_page, 'render']
		);

		add_submenu_page(
			Plugin::SLUG,
			__('DraftLift AI Settings', 'draftlift-ai'),
			__('Settings', 'draftlift-ai'),
			Capabilities::manage(),
			Plugin::SLUG . '-settings',
			[$this->settings_page, 'render']
		);
	}
}
