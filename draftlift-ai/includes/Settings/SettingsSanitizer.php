<?php
/**
 * Settings sanitizer.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Settings;

use DraftLiftAI\Plugin;
use DraftLiftAI\Support\Capabilities;

/**
 * Sanitizes the draftlift_ai_settings option array.
 */
final class SettingsSanitizer {
	/**
	 * Sanitizes settings before they are stored.
	 *
	 * @param mixed $input Raw Settings API input.
	 * @return array<string, string|int>
	 */
	public function sanitize(mixed $input): array {
		$defaults = DefaultSettings::get();

		if (! $this->request_is_allowed()) {
			return $this->stored_settings($defaults);
		}

		if (! is_array($input)) {
			return $defaults;
		}

		return [
			'provider'            => $this->sanitize_choice($input['provider'] ?? '', DefaultSettings::providers(), (string) $defaults['provider']),
			'openai_api_key'      => $this->sanitize_secret($input['openai_api_key'] ?? ''),
			'openai_model'        => $this->sanitize_string($input['openai_model'] ?? $defaults['openai_model']),
			'gemini_api_key'      => $this->sanitize_secret($input['gemini_api_key'] ?? ''),
			'gemini_model'        => $this->sanitize_string($input['gemini_model'] ?? $defaults['gemini_model']),
			'default_language'    => $this->sanitize_choice($input['default_language'] ?? '', DefaultSettings::languages(), (string) $defaults['default_language']),
			'default_tone'        => $this->sanitize_choice($input['default_tone'] ?? '', DefaultSettings::tones(), (string) $defaults['default_tone']),
			'default_length'      => $this->sanitize_choice($input['default_length'] ?? '', DefaultSettings::lengths(), (string) $defaults['default_length']),
			'default_post_type'   => 'post',
			'default_post_status' => 'draft',
			'html_wrapper_class'  => $this->sanitize_css_classes($input['html_wrapper_class'] ?? ''),
			'html_style_preset'   => $this->sanitize_choice($input['html_style_preset'] ?? '', DefaultSettings::htmlStylePresets(), (string) $defaults['html_style_preset']),
			'enable_faq'          => $this->sanitize_checkbox($input['enable_faq'] ?? 0),
		];
	}

	/**
	 * Sanitizes a scalar setting value.
	 *
	 * @param mixed $value Raw value.
	 */
	private function sanitize_string(mixed $value): string {
		if (! is_scalar($value)) {
			return '';
		}

		return sanitize_text_field(wp_unslash((string) $value));
	}

	/**
	 * Sanitizes an API key without creating notices or logs.
	 *
	 * @param mixed $value Raw API key.
	 */
	private function sanitize_secret(mixed $value): string {
		return trim($this->sanitize_string($value));
	}

	/**
	 * Sanitizes a value against an allow-list.
	 *
	 * @param mixed             $value   Raw value.
	 * @param array<int,string> $allowed Allowed values.
	 * @param string            $default Fallback value.
	 */
	private function sanitize_choice(mixed $value, array $allowed, string $default): string {
		$sanitized = $this->sanitize_string($value);

		return in_array($sanitized, $allowed, true) ? $sanitized : $default;
	}

	/**
	 * Sanitizes a checkbox value to 1 or 0.
	 *
	 * @param mixed $value Raw checkbox value.
	 */
	private function sanitize_checkbox(mixed $value): int {
		return '1' === (string) $value || 1 === $value || true === $value ? 1 : 0;
	}

	/**
	 * Sanitizes a short space-separated CSS class list.
	 *
	 * @param mixed $value Raw class list.
	 */
	private function sanitize_css_classes(mixed $value): string {
		if (! is_scalar($value)) {
			return '';
		}

		$classes = preg_split('/\s+/', trim(wp_unslash((string) $value))) ?: [];
		$classes = array_slice($classes, 0, 4);
		$sanitized = [];

		foreach ($classes as $class_name) {
			$class_name = sanitize_html_class($class_name);

			if ('' !== $class_name && 'dla-article' !== $class_name) {
				$sanitized[] = $class_name;
			}
		}

		return implode(' ', array_unique($sanitized));
	}

	/**
	 * Checks the Settings API save request explicitly.
	 */
	private function request_is_allowed(): bool {
		if (! Capabilities::current_user_can_manage()) {
			return false;
		}

		if (! isset($_POST['_wpnonce']) || ! is_scalar($_POST['_wpnonce'])) {
			return false;
		}

		$nonce = sanitize_text_field(wp_unslash((string) $_POST['_wpnonce']));

		return false !== wp_verify_nonce($nonce, Plugin::OPTION_NAME . '-options');
	}

	/**
	 * Returns the current stored settings without widening the option shape.
	 *
	 * @param array<string, string|int> $defaults Default settings.
	 * @return array<string, string|int>
	 */
	private function stored_settings(array $defaults): array {
		$stored = get_option(Plugin::OPTION_NAME, []);

		if (! is_array($stored)) {
			return $defaults;
		}

		return [
			'provider'            => $this->sanitize_choice($stored['provider'] ?? '', DefaultSettings::providers(), (string) $defaults['provider']),
			'openai_api_key'      => $this->sanitize_secret($stored['openai_api_key'] ?? ''),
			'openai_model'        => $this->sanitize_string($stored['openai_model'] ?? $defaults['openai_model']),
			'gemini_api_key'      => $this->sanitize_secret($stored['gemini_api_key'] ?? ''),
			'gemini_model'        => $this->sanitize_string($stored['gemini_model'] ?? $defaults['gemini_model']),
			'default_language'    => $this->sanitize_choice($stored['default_language'] ?? '', DefaultSettings::languages(), (string) $defaults['default_language']),
			'default_tone'        => $this->sanitize_choice($stored['default_tone'] ?? '', DefaultSettings::tones(), (string) $defaults['default_tone']),
			'default_length'      => $this->sanitize_choice($stored['default_length'] ?? '', DefaultSettings::lengths(), (string) $defaults['default_length']),
			'default_post_type'   => 'post',
			'default_post_status' => 'draft',
			'html_wrapper_class'  => $this->sanitize_css_classes($stored['html_wrapper_class'] ?? ''),
			'html_style_preset'   => $this->sanitize_choice($stored['html_style_preset'] ?? '', DefaultSettings::htmlStylePresets(), (string) $defaults['html_style_preset']),
			'enable_faq'          => $this->sanitize_checkbox($stored['enable_faq'] ?? $defaults['enable_faq']),
		];
	}
}
