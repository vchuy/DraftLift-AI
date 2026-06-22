<?php
/**
 * Lightweight logger.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Support;

/**
 * Provides a narrow logging surface for future diagnostics.
 */
final class Logger {
	/**
	 * Logs a debug message when WordPress debugging is enabled.
	 *
	 * @param string $message Message to log.
	 */
	public function debug(string $message): void {
		if (defined('WP_DEBUG') && true === WP_DEBUG) {
			error_log('[DraftLift AI] ' . $message); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}
