<?php
/**
 * AI response schema definition.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Prompts;

/**
 * Describes the structured article payload expected from providers.
 */
final class ResponseSchema {
	/**
	 * Returns the canonical JSON schema for generated articles.
	 *
	 * @return array<string, mixed>
	 */
	public static function jsonSchema(): array {
		return [
			'type'                 => 'object',
			'additionalProperties' => false,
			'required'             => ['title', 'excerpt', 'intro', 'sections', 'faq'],
			'properties'           => [
				'title'    => ['type' => 'string'],
				'excerpt'  => ['type' => 'string'],
				'intro'    => ['type' => 'string'],
				'sections' => [
					'type'  => 'array',
					'items' => [
						'type'                 => 'object',
						'additionalProperties' => false,
						'required'             => ['heading', 'paragraphs', 'list_items'],
						'properties'           => [
							'heading'    => ['type' => 'string'],
							'paragraphs' => [
								'type'  => 'array',
								'items' => ['type' => 'string'],
							],
							'list_items' => [
								'type'  => 'array',
								'items' => ['type' => 'string'],
							],
						],
					],
				],
				'faq'      => [
					'type'  => 'array',
					'items' => [
						'type'                 => 'object',
						'additionalProperties' => false,
						'required'             => ['question', 'answer'],
						'properties'           => [
							'question' => ['type' => 'string'],
							'answer'   => ['type' => 'string'],
						],
					],
				],
			],
		];
	}

	/**
	 * Returns a Gemini-compatible schema derived from the canonical schema.
	 *
	 * @return array<string, mixed>
	 */
	public static function geminiSchema(): array {
		return self::convertTypesForGemini(self::jsonSchema());
	}

	/**
	 * Normalizes and validates a decoded provider response.
	 *
	 * @param mixed $response Decoded response.
	 * @return array<string, mixed>
	 */
	public static function normalize(mixed $response): array {
		if (! is_array($response)) {
			return [];
		}

		foreach (['title', 'excerpt', 'intro', 'sections', 'faq'] as $key) {
			if (! array_key_exists($key, $response)) {
				return [];
			}
		}

		$title   = self::stringValue($response['title'] ?? null);
		$excerpt = self::stringValue($response['excerpt'] ?? null);
		$intro   = self::stringValue($response['intro'] ?? null);

		if ('' === $title || '' === $excerpt || '' === $intro) {
			return [];
		}

		$sections = self::normalizeSections($response['sections'] ?? null);
		$faq      = is_array($response['faq']) ? self::normalizeFaq($response['faq']) : null;

		if ([] === $sections || null === $faq) {
			return [];
		}

		return [
			'title'    => $title,
			'excerpt'  => $excerpt,
			'intro'    => $intro,
			'sections' => $sections,
			'faq'      => $faq,
		];
	}

	/**
	 * Normalizes section data.
	 *
	 * @param mixed $sections Raw sections.
	 * @return array<int, array<string, mixed>>
	 */
	private static function normalizeSections(mixed $sections): array {
		if (! is_array($sections)) {
			return [];
		}

		$normalized = [];

		foreach ($sections as $section) {
			if (! is_array($section)) {
				continue;
			}

			$heading    = self::stringValue($section['heading'] ?? null);
			$paragraphs = self::stringList($section['paragraphs'] ?? null);
			$list_items = self::stringList($section['list_items'] ?? null);

			if ('' === $heading || ([] === $paragraphs && [] === $list_items)) {
				continue;
			}

			$normalized[] = [
				'heading'    => $heading,
				'paragraphs' => $paragraphs,
				'list_items' => $list_items,
			];
		}

		return $normalized;
	}

	/**
	 * Normalizes FAQ data.
	 *
	 * @param mixed $faq Raw FAQ data.
	 * @return array<int, array<string, string>>
	 */
	private static function normalizeFaq(mixed $faq): array {
		if (! is_array($faq)) {
			return [];
		}

		$normalized = [];

		foreach ($faq as $item) {
			if (! is_array($item)) {
				continue;
			}

			$question = self::stringValue($item['question'] ?? null);
			$answer   = self::stringValue($item['answer'] ?? null);

			if ('' === $question || '' === $answer) {
				continue;
			}

			$normalized[] = [
				'question' => $question,
				'answer'   => $answer,
			];
		}

		return $normalized;
	}

	/**
	 * Converts a mixed value to a trimmed string.
	 *
	 * @param mixed $value Raw value.
	 */
	private static function stringValue(mixed $value): string {
		if (! is_scalar($value)) {
			return '';
		}

		return trim((string) $value);
	}

	/**
	 * Converts a mixed value to a string list.
	 *
	 * @param mixed $values Raw values.
	 * @return array<int, string>
	 */
	private static function stringList(mixed $values): array {
		if (! is_array($values)) {
			return [];
		}

		$items = [];

		foreach ($values as $value) {
			$item = self::stringValue($value);

			if ('' !== $item) {
				$items[] = $item;
			}
		}

		return $items;
	}

	/**
	 * Converts JSON Schema type values for Gemini.
	 *
	 * @param array<string, mixed> $schema Schema fragment.
	 * @return array<string, mixed>
	 */
	private static function convertTypesForGemini(array $schema): array {
		unset($schema['additionalProperties']);

		if (isset($schema['type']) && is_string($schema['type'])) {
			$schema['type'] = strtoupper($schema['type']);
		}

		foreach (['properties', 'items'] as $key) {
			if (! isset($schema[$key])) {
				continue;
			}

			if (isset($schema[$key]['type'])) {
				$schema[$key] = self::convertTypesForGemini($schema[$key]);
				continue;
			}

			if (is_array($schema[$key])) {
				foreach ($schema[$key] as $child_key => $child_schema) {
					if (is_array($child_schema)) {
						$schema[$key][$child_key] = self::convertTypesForGemini($child_schema);
					}
				}
			}
		}

		return $schema;
	}
}
