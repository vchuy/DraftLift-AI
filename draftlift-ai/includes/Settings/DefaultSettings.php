<?php
/**
 * Default plugin settings.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Settings;

/**
 * Provides defaults for the single settings array option.
 */
final class DefaultSettings {
	/**
	 * Returns default settings.
	 *
	 * @return array<string, string|int>
	 */
	public static function get(): array {
		return [
			'provider'            => 'openai',
			'openai_api_key'      => '',
			'openai_model'        => 'gpt-4.1-mini',
			'gemini_api_key'      => '',
			'gemini_model'        => 'gemini-2.5-flash',
			'default_language'    => 'en',
			'default_tone'        => 'neutral',
			'default_length'      => 'medium',
			'default_post_type'   => 'post',
			'default_post_status' => 'draft',
			'html_wrapper_class'  => '',
			'html_style_preset'   => 'default',
			'enable_faq'          => 1,
		];
	}

	/**
	 * Returns allowed provider slugs.
	 *
	 * @return array<int, string>
	 */
	public static function providers(): array {
		return ['openai', 'gemini'];
	}

	/**
	 * Returns allowed language codes.
	 *
	 * @return array<int, string>
	 */
	public static function languages(): array {
		return ['en', 'es', 'uk', 'de', 'fr'];
	}

	/**
	 * Returns allowed tone values.
	 *
	 * @return array<int, string>
	 */
	public static function tones(): array {
		return ['neutral', 'expert', 'friendly'];
	}

	/**
	 * Returns allowed length values.
	 *
	 * @return array<int, string>
	 */
	public static function lengths(): array {
		return ['short', 'medium', 'long'];
	}

	/**
	 * Returns allowed HTML style presets.
	 *
	 * @return array<int, string>
	 */
	public static function htmlStylePresets(): array {
		return ['default', 'clean', 'blog', 'minimal'];
	}
}
