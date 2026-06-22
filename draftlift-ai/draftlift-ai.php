<?php
/**
 * Plugin Name: DraftLift AI
 * Description: Generate one WordPress draft article at a time from a title or topic using your own OpenAI or Gemini API key.
 * Version:     0.1.0
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Author:      DraftLift AI
 * Text Domain: draftlift-ai
 * Domain Path: /languages
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
	exit;
}

require_once __DIR__ . '/includes/Autoloader.php';

\DraftLiftAI\Autoloader::register();
\DraftLiftAI\Plugin::instance()->register();
