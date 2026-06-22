<?php
/**
 * General support helpers.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Support;

use DraftLiftAI\Plugin;
use DraftLiftAI\Settings\DefaultSettings;

/**
 * Small utility methods shared across plugin classes.
 */
final class Helpers {
	/**
	 * Returns plugin settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function settings(): array {
		$settings = get_option(Plugin::OPTION_NAME, []);
		$defaults = DefaultSettings::get();

		if (! is_array($settings)) {
			$settings = [];
		}

		$merged = [];

		foreach ($defaults as $key => $default) {
			$merged[$key] = array_key_exists($key, $settings) ? $settings[$key] : $default;
		}

		return $merged;
	}
}
