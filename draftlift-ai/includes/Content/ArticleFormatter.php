<?php
/**
 * Article HTML formatter.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Content;

use DraftLiftAI\Settings\DefaultSettings;

/**
 * Converts normalized article data into controlled plugin HTML.
 */
final class ArticleFormatter {
	/**
	 * Output settings.
	 *
	 * @var array<string, mixed>
	 */
	private array $settings;

	/**
	 * Creates the formatter.
	 *
	 * @param array<string, mixed> $settings Output settings.
	 */
	public function __construct(array $settings = []) {
		$this->settings = array_merge(DefaultSettings::get(), $settings);
	}

	/**
	 * Formats normalized article data as HTML.
	 *
	 * @param array<string, mixed> $article Normalized article data.
	 */
	public function format(array $article): string {
		$html = sprintf('<div class="%s">', esc_attr($this->wrapper_classes()));

		$html .= sprintf('<div class="dla-intro">%s</div>', esc_html((string) $article['intro']));

		if (isset($article['sections']) && is_array($article['sections'])) {
			foreach ($article['sections'] as $section) {
				if (! is_array($section)) {
					continue;
				}

				$html .= '<section class="dla-section">';
				$html .= sprintf('<h2 class="dla-section-title">%s</h2>', esc_html((string) $section['heading']));
				$html .= $this->paragraphs($section['paragraphs'] ?? []);
				$html .= $this->list_items($section['list_items'] ?? []);
				$html .= '</section>';
			}
		}

		$html .= $this->faq($article['faq'] ?? []);
		$html .= '</div>';

		return $html;
	}

	/**
	 * Builds the deterministic outer wrapper class list.
	 */
	private function wrapper_classes(): string {
		$classes = ['dla-article'];
		$preset  = $this->setting_string('html_style_preset');

		if ('' !== $preset && 'default' !== $preset && in_array($preset, DefaultSettings::htmlStylePresets(), true)) {
			$classes[] = 'dla-preset-' . $preset;
		}

		$extra_classes = preg_split('/\s+/', $this->setting_string('html_wrapper_class')) ?: [];

		foreach ($extra_classes as $class_name) {
			$class_name = sanitize_html_class($class_name);

			if ('' !== $class_name && ! in_array($class_name, $classes, true)) {
				$classes[] = $class_name;
			}
		}

		return implode(' ', $classes);
	}

	/**
	 * Returns a scalar setting as a sanitized string.
	 *
	 * @param string $key Setting key.
	 */
	private function setting_string(string $key): string {
		if (! isset($this->settings[$key]) || ! is_scalar($this->settings[$key])) {
			return '';
		}

		return sanitize_text_field((string) $this->settings[$key]);
	}

	/**
	 * Formats section paragraphs.
	 *
	 * @param mixed $paragraphs Normalized paragraphs.
	 */
	private function paragraphs(mixed $paragraphs): string {
		if (! is_array($paragraphs)) {
			return '';
		}

		$html = '';

		foreach ($paragraphs as $paragraph) {
			$html .= sprintf('<p class="dla-paragraph">%s</p>', esc_html((string) $paragraph));
		}

		return $html;
	}

	/**
	 * Formats section list items.
	 *
	 * @param mixed $items Normalized list items.
	 */
	private function list_items(mixed $items): string {
		if (! is_array($items) || [] === $items) {
			return '';
		}

		$html = '<ul class="dla-list">';

		foreach ($items as $item) {
			$html .= sprintf('<li>%s</li>', esc_html((string) $item));
		}

		$html .= '</ul>';

		return $html;
	}

	/**
	 * Formats FAQ items.
	 *
	 * @param mixed $faq Normalized FAQ items.
	 */
	private function faq(mixed $faq): string {
		if (! is_array($faq) || [] === $faq) {
			return '';
		}

		$html = '<section class="dla-faq">';
		$html .= '<h2 class="dla-faq-title">' . esc_html__('FAQ', 'draftlift-ai') . '</h2>';

		foreach ($faq as $item) {
			if (! is_array($item)) {
				continue;
			}

			$html .= '<div class="dla-faq-item">';
			$html .= sprintf('<h3 class="dla-faq-question">%s</h3>', esc_html((string) $item['question']));
			$html .= sprintf('<p class="dla-faq-answer">%s</p>', esc_html((string) $item['answer']));
			$html .= '</div>';
		}

		$html .= '</section>';

		return $html;
	}
}
