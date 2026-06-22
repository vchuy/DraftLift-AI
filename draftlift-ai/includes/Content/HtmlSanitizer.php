<?php
/**
 * Final HTML sanitizer.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Content;

/**
 * Sanitizes generated HTML before it is saved.
 */
final class HtmlSanitizer {
	/**
	 * Sanitizes controlled article HTML.
	 *
	 * @param string $html Controlled formatter output.
	 */
	public function sanitize(string $html): string {
		return wp_kses($html, $this->allowed_html());
	}

	/**
	 * Returns the allowed HTML policy for generated content.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function allowed_html(): array {
		$class = [
			'class' => true,
		];

		return [
			'section' => $class,
			'div'     => $class,
			'h2'      => $class,
			'h3'      => $class,
			'p'       => $class,
			'ul'      => $class,
			'ol'      => $class,
			'li'      => [],
			'strong'  => [],
			'em'      => [],
		];
	}
}
