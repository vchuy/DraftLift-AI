<?php
/**
 * Autoloads DraftLift AI classes.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI;

/**
 * Minimal PSR-4 style autoloader for plugin classes.
 */
final class Autoloader {
	/**
	 * Registers the autoload callback.
	 */
	public static function register(): void {
		spl_autoload_register([self::class, 'autoload']);
	}

	/**
	 * Loads a class file when it belongs to this plugin namespace.
	 *
	 * @param string $class Fully qualified class name.
	 */
	private static function autoload(string $class): void {
		$prefix = __NAMESPACE__ . '\\';

		if (! str_starts_with($class, $prefix)) {
			return;
		}

		$relative_class = substr($class, strlen($prefix));
		$file           = __DIR__ . '/' . str_replace('\\', '/', $relative_class) . '.php';

		if (is_readable($file)) {
			require_once $file;
		}
	}
}
