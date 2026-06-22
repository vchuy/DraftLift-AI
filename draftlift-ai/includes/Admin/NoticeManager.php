<?php
/**
 * Admin notice manager.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Admin;

/**
 * Provides a focused place for future admin notices.
 */
final class NoticeManager {
	/**
	 * Registers notice-related hooks.
	 */
	public function register(): void {
		add_action('admin_notices', [$this, 'render']);
	}

	/**
	 * Renders queued admin notices.
	 */
	public function render(): void {
		// Notice rendering will be implemented with the first business workflow.
	}
}
