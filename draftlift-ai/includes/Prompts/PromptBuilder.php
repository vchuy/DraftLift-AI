<?php
/**
 * Prompt builder.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Prompts;

use DraftLiftAI\Settings\DefaultSettings;

/**
 * Builds provider-agnostic prompts for structured draft generation.
 */
final class PromptBuilder {
	private const LANGUAGES = [
		'en' => 'English',
		'es' => 'Spanish',
		'uk' => 'Ukrainian',
		'de' => 'German',
		'fr' => 'French',
	];

	/**
	 * Normalizes a provider payload before prompt creation.
	 *
	 * @param array<string, mixed> $payload Raw payload.
	 * @return array<string, mixed>
	 */
	public function normalizePayload(array $payload): array {
		$topic    = $this->stringValue($payload['topic'] ?? '');
		$language = $this->choiceValue($payload['language'] ?? '', DefaultSettings::languages());
		$tone     = $this->choiceValue($payload['tone'] ?? '', DefaultSettings::tones());
		$length   = $this->choiceValue($payload['length'] ?? '', DefaultSettings::lengths());

		if ('' === $topic || '' === $language || '' === $tone || '' === $length) {
			return [];
		}

		return [
			'topic'      => $topic,
			'language'   => $language,
			'tone'       => $tone,
			'length'     => $length,
			'enable_faq' => ! empty($payload['enable_faq']),
		];
	}

	/**
	 * Builds the system prompt.
	 *
	 * @param array<string, mixed> $payload Generation payload.
	 */
	public function buildSystemPrompt(array $payload): string {
		$language = $this->languageLabel($payload['language'] ?? 'en');

		return sprintf(
			'You create WordPress draft article data in %s. Return only valid JSON matching the provided schema. Do not include markdown, HTML, code fences, comments, or extra text.',
			$language
		);
	}

	/**
	 * Builds the user prompt.
	 *
	 * @param array<string, mixed> $payload Generation payload.
	 */
	public function buildUserPrompt(array $payload): string {
		$topic      = $this->stringValue($payload['topic'] ?? '');
		$language   = $this->languageLabel($payload['language'] ?? 'en');
		$tone       = $this->stringValue($payload['tone'] ?? 'neutral');
		$length     = $this->stringValue($payload['length'] ?? 'medium');
		$enable_faq = ! empty($payload['enable_faq']);

		return sprintf(
			'Topic: %s. Language: %s. Tone: %s. Length: %s. FAQ: %s. Use concise headings and factual paragraphs. If FAQ is false, return an empty faq array.',
			$topic,
			$language,
			$tone,
			$length,
			$enable_faq ? 'true' : 'false'
		);
	}

	/**
	 * Returns a readable language label.
	 *
	 * @param mixed $language Language code.
	 */
	private function languageLabel(mixed $language): string {
		$code = $this->stringValue($language);

		return self::LANGUAGES[$code] ?? self::LANGUAGES['en'];
	}

	/**
	 * Converts scalar values to trimmed plain strings.
	 *
	 * @param mixed $value Raw value.
	 */
	private function stringValue(mixed $value): string {
		if (! is_scalar($value)) {
			return '';
		}

		return trim(wp_strip_all_tags((string) $value));
	}

	/**
	 * Sanitizes a value against an allow-list.
	 *
	 * @param mixed             $value   Raw value.
	 * @param array<int,string> $allowed Allowed values.
	 */
	private function choiceValue(mixed $value, array $allowed): string {
		$sanitized = sanitize_key($this->stringValue($value));

		return in_array($sanitized, $allowed, true) ? $sanitized : '';
	}
}
