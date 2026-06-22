<?php
/**
 * Plugin uninstall cleanup.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

if (! defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

delete_option('draftlift_ai_settings');
