<?php
/**
 * Article response parser.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Content;

use InvalidArgumentException;

/**
 * Normalizes structured provider data into a trusted shape.
 */
final class ArticleParser {
	private const MIN_TITLE_LENGTH         = 12;
	private const MIN_INTRO_LENGTH         = 80;
	private const MIN_SECTION_HEADING_LENGTH = 8;
	private const MIN_SECTION_TEXT_LENGTH  = 120;
	private const MIN_VALID_SECTIONS       = 3;
	private const MIN_PARAGRAPH_SECTIONS   = 2;
	private const MAX_FILLER_OCCURRENCES   = 2;
	private const FILLER_PHRASES           = [
		'in today\'s world',
		'it is important to note',
		'in conclusion',
		'as we have seen',
		'unlock the power of',
		'delve into',
		'this comprehensive guide',
	];

	/**
	 * Parses, cleans, and quality-validates provider article data.
	 *
	 * @param array<string, mixed> $payload Structured provider payload.
	 * @return array<string, mixed>
	 *
	 * @throws InvalidArgumentException When the provider payload is invalid.
	 */
	public function parse(array $payload): array {
		$this->assert_required_keys($payload);

		$title    = $this->plain_text($payload['title'], 'title');
		$excerpt  = $this->plain_text($payload['excerpt'], 'excerpt');
		$intro    = $this->plain_text($payload['intro'], 'intro');
		$sections = $this->sections($payload['sections']);
		$faq      = $this->faq($payload['faq']);

		if ('' === $title || '' === $intro) {
			throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
		}

		$article = [
			'title'    => $title,
			'excerpt'  => $excerpt,
			'intro'    => $intro,
			'sections' => $sections,
			'faq'      => $faq,
		];

		$this->validate_quality($article);

		return $article;
	}

	/**
	 * Validates required top-level keys.
	 *
	 * @param array<string, mixed> $payload Structured provider payload.
	 */
	private function assert_required_keys(array $payload): void {
		foreach (['title', 'excerpt', 'intro', 'sections', 'faq'] as $key) {
			if (! array_key_exists($key, $payload)) {
				throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
			}
		}
	}

	/**
	 * Normalizes article sections.
	 *
	 * @param mixed $sections Raw sections.
	 * @return array<int, array<string, mixed>>
	 */
	private function sections(mixed $sections): array {
		if (! is_array($sections)) {
			throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
		}

		$normalized = [];

		foreach ($sections as $section) {
			if (! is_array($section)) {
				throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
			}

			foreach (['heading', 'paragraphs', 'list_items'] as $key) {
				if (! array_key_exists($key, $section)) {
					throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
				}
			}

			$heading    = $this->plain_text($section['heading'], 'section heading');
			$paragraphs = $this->string_list($section['paragraphs'], 'section paragraph');
			$list_items = $this->string_list($section['list_items'], 'section list item');

			// Empty paragraphs/list items are removed above; empty sections are ignored and revalidated later.
			if ([] === $paragraphs && [] === $list_items) {
				continue;
			}

			if ('' === $heading) {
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
	 * Normalizes FAQ items.
	 *
	 * @param mixed $faq Raw FAQ items.
	 * @return array<int, array<string, string>>
	 */
	private function faq(mixed $faq): array {
		if (! is_array($faq)) {
			throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
		}

		$normalized = [];

		foreach ($faq as $item) {
			if (! is_array($item)) {
				throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
			}

			if (! array_key_exists('question', $item) || ! array_key_exists('answer', $item)) {
				throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
			}

			$question = $this->plain_text($item['question'], 'FAQ question');
			$answer   = $this->plain_text($item['answer'], 'FAQ answer');

			if ('' === $question || '' === $answer) {
				throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
			}

			$normalized[] = [
				'question' => $question,
				'answer'   => $answer,
			];
		}

		return $normalized;
	}

	/**
	 * Normalizes a list of text strings.
	 *
	 * @param mixed  $values Raw values.
	 * @param string $label  Field label for errors.
	 * @return array<int, string>
	 */
	private function string_list(mixed $values, string $label): array {
		if (! is_array($values)) {
			throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
		}

		$items = [];

		foreach ($values as $value) {
			$item = $this->plain_text($value, $label);

			if ('' !== $item) {
				$items[] = $item;
			}
		}

		return $items;
	}

	/**
	 * Converts scalar provider data to trusted plain text.
	 *
	 * @param mixed $value Raw provider value.
	 * @param string $label Field label for errors.
	 */
	private function plain_text(mixed $value, string $label): string {
		if (! is_string($value)) {
			throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
		}

		$text = trim((string) $value);

		if ($this->contains_html($text)) {
			unset($label);

			throw new InvalidArgumentException(__('Generated article did not pass quality validation.', 'draftlift-ai'));
		}

		return trim(sanitize_text_field($text));
	}

	/**
	 * Checks whether text contains HTML tags.
	 *
	 * @param string $text Text to inspect.
	 */
	private function contains_html(string $text): bool {
		return 1 === preg_match('/<\s*\/?\s*[a-z][^>]*>/i', $text);
	}

	/**
	 * Applies deterministic content quality guardrails.
	 *
	 * @param array<string, mixed> $article Normalized article.
	 */
	private function validate_quality(array $article): void {
		if (
			$this->text_length((string) $article['title']) < self::MIN_TITLE_LENGTH ||
			$this->text_length((string) $article['intro']) < self::MIN_INTRO_LENGTH
		) {
			throw new InvalidArgumentException(__('Generated article was too short to save as a draft.', 'draftlift-ai'));
		}

		$sections = is_array($article['sections']) ? $article['sections'] : [];

		if (count($sections) < self::MIN_VALID_SECTIONS) {
			throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
		}

		$this->validate_sections($sections);
		$this->validate_filler_phrases($article);
		$this->validate_repetition($sections);
	}

	/**
	 * Validates section-level thresholds.
	 *
	 * @param array<int, mixed> $sections Normalized sections.
	 */
	private function validate_sections(array $sections): void {
		$sections_with_paragraphs = 0;

		foreach ($sections as $section) {
			if (! is_array($section)) {
				throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
			}

			$heading    = isset($section['heading']) ? (string) $section['heading'] : '';
			$paragraphs = isset($section['paragraphs']) && is_array($section['paragraphs']) ? $section['paragraphs'] : [];
			$list_items = isset($section['list_items']) && is_array($section['list_items']) ? $section['list_items'] : [];

			if ($this->text_length($heading) < self::MIN_SECTION_HEADING_LENGTH) {
				throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
			}

			if ([] === $paragraphs && [] === $list_items) {
				throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
			}

			if ([] !== $paragraphs) {
				$sections_with_paragraphs++;
			}

			if ($this->section_text_length($heading, $paragraphs, $list_items) < self::MIN_SECTION_TEXT_LENGTH) {
				throw new InvalidArgumentException(__('Generated article was too short to save as a draft.', 'draftlift-ai'));
			}
		}

		if ($sections_with_paragraphs < self::MIN_PARAGRAPH_SECTIONS) {
			throw new InvalidArgumentException(__('Generated article structure was incomplete.', 'draftlift-ai'));
		}
	}

	/**
	 * Validates generic filler phrase repetition.
	 *
	 * @param array<string, mixed> $article Normalized article.
	 */
	private function validate_filler_phrases(array $article): void {
		$text  = $this->article_text($article);
		$total = 0;

		foreach (self::FILLER_PHRASES as $phrase) {
			$total += substr_count($text, $phrase);
		}

		if ($total > self::MAX_FILLER_OCCURRENCES) {
			throw new InvalidArgumentException(__('Generated article contained too much repetitive filler text.', 'draftlift-ai'));
		}
	}

	/**
	 * Validates simple heading and paragraph repetition.
	 *
	 * @param array<int, mixed> $sections Normalized sections.
	 */
	private function validate_repetition(array $sections): void {
		$headings   = [];
		$paragraphs = [];

		foreach ($sections as $section) {
			if (! is_array($section)) {
				continue;
			}

			$heading_key = $this->normalize_for_comparison((string) ($section['heading'] ?? ''));

			if ('' !== $heading_key) {
				if (isset($headings[$heading_key])) {
					throw new InvalidArgumentException(__('Generated article contained too much repetitive filler text.', 'draftlift-ai'));
				}

				$headings[$heading_key] = true;
			}

			$section_paragraphs = isset($section['paragraphs']) && is_array($section['paragraphs']) ? $section['paragraphs'] : [];

			foreach ($section_paragraphs as $paragraph) {
				$paragraph_key = $this->normalize_for_comparison((string) $paragraph);

				if ('' === $paragraph_key) {
					continue;
				}

				if (isset($paragraphs[$paragraph_key])) {
					throw new InvalidArgumentException(__('Generated article contained too much repetitive filler text.', 'draftlift-ai'));
				}

				$paragraphs[$paragraph_key] = true;
			}
		}
	}

	/**
	 * Returns the total section text length.
	 *
	 * @param string            $heading    Section heading.
	 * @param array<int, mixed> $paragraphs Section paragraphs.
	 * @param array<int, mixed> $list_items Section list items.
	 */
	private function section_text_length(string $heading, array $paragraphs, array $list_items): int {
		$text = $heading . ' ' . implode(' ', array_map('strval', $paragraphs)) . ' ' . implode(' ', array_map('strval', $list_items));

		return $this->text_length($text);
	}

	/**
	 * Builds normalized whole-article text for phrase checks.
	 *
	 * @param array<string, mixed> $article Normalized article.
	 */
	private function article_text(array $article): string {
		$parts = [
			(string) ($article['title'] ?? ''),
			(string) ($article['excerpt'] ?? ''),
			(string) ($article['intro'] ?? ''),
		];

		$sections = isset($article['sections']) && is_array($article['sections']) ? $article['sections'] : [];

		foreach ($sections as $section) {
			if (! is_array($section)) {
				continue;
			}

			$parts[] = (string) ($section['heading'] ?? '');
			$parts   = array_merge($parts, array_map('strval', isset($section['paragraphs']) && is_array($section['paragraphs']) ? $section['paragraphs'] : []));
			$parts   = array_merge($parts, array_map('strval', isset($section['list_items']) && is_array($section['list_items']) ? $section['list_items'] : []));
		}

		return $this->lowercase(implode(' ', $parts));
	}

	/**
	 * Normalizes text for lightweight repetition checks.
	 *
	 * @param string $text Text to normalize.
	 */
	private function normalize_for_comparison(string $text): string {
		$normalized = $this->lowercase($text);
		$normalized = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $normalized);
		$normalized = trim((string) preg_replace('/\s+/', ' ', $normalized));

		return $this->text_length($normalized) >= 20 ? $normalized : '';
	}

	/**
	 * Converts text to lowercase with multibyte support when available.
	 *
	 * @param string $text Text to convert.
	 */
	private function lowercase(string $text): string {
		return function_exists('mb_strtolower') ? mb_strtolower($text) : strtolower($text);
	}

	/**
	 * Returns a multibyte-safe text length when available.
	 *
	 * @param string $text Text to measure.
	 */
	private function text_length(string $text): int {
		return function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
	}
}
