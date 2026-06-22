<?php
/**
 * Draft post creator.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Content;

use RuntimeException;

/**
 * Saves generated articles as draft posts.
 */
final class DraftCreator {
	/**
	 * Final HTML sanitizer.
	 *
	 * @var HtmlSanitizer
	 */
	private HtmlSanitizer $sanitizer;

	/**
	 * Creates the draft creator.
	 *
	 * @param HtmlSanitizer|null $sanitizer Final HTML sanitizer.
	 */
	public function __construct(?HtmlSanitizer $sanitizer = null) {
		$this->sanitizer = $sanitizer ?? new HtmlSanitizer();
	}

	/**
	 * Creates a WordPress draft post.
	 *
	 * @param array<string, mixed> $article      Normalized article data.
	 * @param string               $post_content Sanitized post content.
	 * @param array<string, mixed> $metadata     Optional generation metadata.
	 *
	 * @throws RuntimeException When WordPress cannot create the draft.
	 */
	public function create(array $article, string $post_content, array $metadata = []): int {
		$title   = isset($article['title']) && is_scalar($article['title']) ? sanitize_text_field((string) $article['title']) : '';
		$excerpt = isset($article['excerpt']) && is_scalar($article['excerpt']) ? sanitize_textarea_field((string) $article['excerpt']) : '';
		$postarr = [
			'post_title'   => $title,
			'post_excerpt' => $excerpt,
			'post_content' => $this->sanitizer->sanitize($post_content),
			'post_status'  => 'draft',
			'post_type'    => 'post',
		];
		$category_id = isset($metadata['category_id']) ? absint($metadata['category_id']) : 0;

		if ('' === $title) {
			throw new RuntimeException(__('Cannot create a draft without a title.', 'draftlift-ai'));
		}

		if (0 !== $category_id && term_exists($category_id, 'category')) {
			$postarr['post_category'] = [$category_id];
		}

		$post_id = wp_insert_post($postarr, true);

		if (is_wp_error($post_id)) {
			throw new RuntimeException($post_id->get_error_message());
		}

		$post_id = (int) $post_id;

		if ($post_id <= 0) {
			throw new RuntimeException(__('WordPress did not return a valid draft post ID.', 'draftlift-ai'));
		}

		$this->save_metadata($post_id, $metadata);

		return $post_id;
	}

	/**
	 * Saves optional generation metadata.
	 *
	 * @param int                  $post_id  Post ID.
	 * @param array<string, mixed> $metadata Optional metadata.
	 */
	private function save_metadata(int $post_id, array $metadata): void {
		$provider = $this->metadata_value($metadata, 'provider');
		$model    = $this->metadata_value($metadata, 'model');

		if ('' !== $provider) {
			update_post_meta($post_id, '_draftlift_ai_provider', $provider);
		}

		if ('' !== $model) {
			update_post_meta($post_id, '_draftlift_ai_model', $model);
		}

		update_post_meta($post_id, '_draftlift_ai_generated_at', gmdate('c'));
	}

	/**
	 * Reads a safe metadata value.
	 *
	 * @param array<string, mixed> $metadata Metadata array.
	 * @param string               $key      Metadata key.
	 */
	private function metadata_value(array $metadata, string $key): string {
		if (! isset($metadata[$key]) || ! is_scalar($metadata[$key])) {
			return '';
		}

		return sanitize_text_field((string) $metadata[$key]);
	}
}
