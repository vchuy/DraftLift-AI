<?php
/**
 * Capability helpers.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Support;

/**
 * Centralizes admin capability checks.
 */
final class Capabilities {
	/**
	 * Returns the capability required to manage DraftLift AI.
	 */
	public static function manage(): string {
		return 'manage_options';
	}

	/**
	 * Returns the capability required to generate draft posts.
	 */
	public static function generate(): string {
		return 'edit_posts';
	}

	/**
	 * Checks whether the current user can manage the plugin.
	 */
	public static function current_user_can_manage(): bool {
		return current_user_can(self::manage());
	}

	/**
	 * Checks whether the current user can generate drafts.
	 */
	public static function current_user_can_generate(): bool {
		return current_user_can(self::generate());
	}
}
