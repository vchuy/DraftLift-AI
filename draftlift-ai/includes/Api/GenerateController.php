<?php
/**
 * Generate Draft AJAX controller.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Api;

use DraftLiftAI\Content\ArticleFormatter;
use DraftLiftAI\Content\ArticleParser;
use DraftLiftAI\Content\DraftCreator;
use DraftLiftAI\Content\HtmlSanitizer;
use DraftLiftAI\Providers\ProviderException;
use DraftLiftAI\Providers\ProviderFactory;
use DraftLiftAI\Settings\DefaultSettings;
use DraftLiftAI\Support\Capabilities;
use DraftLiftAI\Support\Helpers;
use DraftLiftAI\Support\Logger;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use WP_Error;

/**
 * Handles wp_ajax_draftlift_ai_generate_draft.
 */
final class GenerateController {
	/**
	 * Generation pipeline service boundary.
	 *
	 * @var callable
	 */
	private $generation_pipeline;

	/**
	 * Logger for safe diagnostics.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Creates the controller.
	 *
	 * @param callable|null $generation_pipeline Generation pipeline service.
	 * @param Logger|null   $logger              Logger instance.
	 */
	public function __construct(?callable $generation_pipeline = null, ?Logger $logger = null) {
		$this->generation_pipeline = $generation_pipeline ?? [$this, 'generate_draft'];
		$this->logger              = $logger ?? new Logger();
	}

	/**
	 * Registers AJAX hooks.
	 */
	public function register(): void {
		add_action('wp_ajax_draftlift_ai_generate_draft', [$this, 'handle']);
	}

	/**
	 * Handles a generate draft AJAX request.
	 */
	public function handle(): void {
		if (! $this->has_valid_nonce()) {
			wp_send_json_error(['message' => __('Invalid request nonce.', 'draftlift-ai')], 403);
		}

		if (! Capabilities::current_user_can_generate()) {
			wp_send_json_error(['message' => __('You do not have permission to generate drafts.', 'draftlift-ai')], 403);
		}

		$request = $this->sanitize_request();

		if (is_wp_error($request)) {
			wp_send_json_error(['message' => $this->safe_error_message($request)], 400);
		}

		$result = $this->call_generation_pipeline_service($request);

		if (is_wp_error($result)) {
			$this->log_error($result);
			wp_send_json_error(['message' => $this->safe_error_message($result)], 500);
		}

		$response = $this->normalize_pipeline_result($result);

		if (is_wp_error($response)) {
			$this->log_error($response);
			wp_send_json_error(['message' => $this->safe_error_message($response)], 500);
		}

		wp_send_json_success(
			$response
		);
	}

	/**
	 * Checks the AJAX nonce without exiting automatically.
	 */
	private function has_valid_nonce(): bool {
		return false !== check_ajax_referer('draftlift_ai_generate_draft', 'nonce', false);
	}

	/**
	 * Sanitizes the Generate Draft request.
	 *
	 * @return array<string, string|int>|WP_Error
	 */
	private function sanitize_request(): array|WP_Error {
		$provider       = $this->sanitize_choice($this->posted_value('provider'), DefaultSettings::providers());
		$topic_or_title = sanitize_text_field($this->posted_value('topic_or_title'));
		$language       = $this->sanitize_choice($this->posted_value('language'), DefaultSettings::languages());
		$tone           = $this->sanitize_choice($this->posted_value('tone'), DefaultSettings::tones());
		$length         = $this->sanitize_choice($this->posted_value('length'), DefaultSettings::lengths());
		$category_id    = absint($this->posted_value('category'));

		if ('' === $provider) {
			return new WP_Error('invalid_provider', __('Please select a valid AI provider.', 'draftlift-ai'));
		}

		if ('' === $topic_or_title) {
			return new WP_Error('missing_topic_or_title', __('Please enter a topic or title.', 'draftlift-ai'));
		}

		if ('' === $language || '' === $tone || '' === $length) {
			return new WP_Error('invalid_generation_options', __('Please select valid generation options.', 'draftlift-ai'));
		}

		if (0 !== $category_id && ! term_exists($category_id, 'category')) {
			return new WP_Error('invalid_category', __('Please select a valid category.', 'draftlift-ai'));
		}

		return [
			'provider'       => $provider,
			'topic_or_title' => $topic_or_title,
			'language'       => $language,
			'tone'           => $tone,
			'length'         => $length,
			'category_id'    => $category_id,
		];
	}

	/**
	 * Reads a scalar POST value as an unslashed string.
	 *
	 * @param string $key Request key.
	 */
	private function posted_value(string $key): string {
		if (! isset($_POST[$key]) || ! is_scalar($_POST[$key])) {
			return '';
		}

		return trim(wp_unslash((string) $_POST[$key]));
	}

	/**
	 * Sanitizes an allow-listed request value.
	 *
	 * @param string            $value   Raw value.
	 * @param array<int,string> $allowed Allowed values.
	 */
	private function sanitize_choice(string $value, array $allowed): string {
		$sanitized = sanitize_key($value);

		return in_array($sanitized, $allowed, true) ? $sanitized : '';
	}

	/**
	 * Calls the generation pipeline service.
	 *
	 * @param array<string, string|int> $request Sanitized request.
	 * @return array{post_id:int,edit_url:string,title:string}|WP_Error
	 */
	private function call_generation_pipeline_service(array $request): array|WP_Error {
		$result = call_user_func($this->generation_pipeline, $request);

		if (is_wp_error($result) || is_array($result)) {
			return $result;
		}

		return new WP_Error(
			'invalid_generation_result',
			__('Draft generation returned an invalid result.', 'draftlift-ai')
		);
	}

	/**
	 * Runs the end-to-end generation pipeline.
	 *
	 * @param array<string, string|int> $request Sanitized request.
	 * @return array{post_id:int,edit_url:string,title:string}|WP_Error
	 */
	private function generate_draft(array $request): array|WP_Error {
		try {
			$settings             = Helpers::settings();
			$settings['provider'] = (string) $request['provider'];

			$provider = (new ProviderFactory())->make($settings);
			$raw      = $provider->generateArticle($this->provider_payload($request, $settings));
			$article  = (new ArticleParser())->parse($raw);
			$html     = (new ArticleFormatter($settings))->format($article);
			$html     = (new HtmlSanitizer())->sanitize($html);
			$post_id  = (new DraftCreator())->create(
				$article,
				$html,
				[
					'provider'    => $provider->getProviderSlug(),
					'model'       => $this->provider_model($settings, $provider->getModelOptionName()),
					'category_id' => (int) $request['category_id'],
				]
			);
			$edit_url = get_edit_post_link($post_id, 'raw');

			return [
				'post_id'  => $post_id,
				'edit_url' => is_string($edit_url) && '' !== $edit_url ? $edit_url : $this->fallback_edit_url($post_id),
				'title'    => (string) $article['title'],
			];
		} catch (ProviderException $exception) {
			return $this->pipeline_error($exception->getType(), $exception, $exception->getMessage());
		} catch (InvalidArgumentException $exception) {
			return $this->pipeline_error(
				'invalid_article',
				$exception,
				$exception->getMessage()
			);
		} catch (RuntimeException $exception) {
			return $this->pipeline_error(
				'draft_create_failed',
				$exception,
				__('WordPress could not create the draft post. Check post permissions and try again.', 'draftlift-ai')
			);
		} catch (Throwable $exception) {
			return $this->pipeline_error('unexpected_generation_error', $exception);
		}
	}

	/**
	 * Builds the provider payload from request and settings.
	 *
	 * @param array<string, string|int> $request  Sanitized request.
	 * @param array<string, mixed>      $settings Plugin settings.
	 * @return array<string, mixed>
	 */
	private function provider_payload(array $request, array $settings): array {
		return [
			'topic'      => (string) $request['topic_or_title'],
			'language'   => (string) $request['language'],
			'tone'       => (string) $request['tone'],
			'length'     => (string) $request['length'],
			'enable_faq' => 1 === (int) ($settings['enable_faq'] ?? 0),
		];
	}

	/**
	 * Reads the selected provider model safely.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $key      Model option key.
	 */
	private function provider_model(array $settings, string $key): string {
		if (! isset($settings[$key]) || ! is_scalar($settings[$key])) {
			return '';
		}

		return sanitize_text_field((string) $settings[$key]);
	}

	/**
	 * Builds a deterministic edit URL fallback for a created draft.
	 *
	 * @param int $post_id Post ID.
	 */
	private function fallback_edit_url(int $post_id): string {
		return admin_url('post.php?post=' . absint($post_id) . '&action=edit');
	}

	/**
	 * Converts a thrown pipeline error into a safe WP_Error.
	 *
	 * @param string    $code      Error code.
	 * @param Throwable $exception Original exception.
	 * @param string    $message   Safe public message.
	 */
	private function pipeline_error(string $code, Throwable $exception, string $message = ''): WP_Error {
		return new WP_Error(
			$code,
			'' !== $message ? $message : __('Draft generation failed. Please check your settings and try again.', 'draftlift-ai'),
			[
				'detail' => substr($exception::class . ': ' . $exception->getMessage(), 0, 300),
			]
		);
	}

	/**
	 * Normalizes the future pipeline response before returning JSON.
	 *
	 * @param array<string, mixed> $result Pipeline result.
	 * @return array{post_id:int,edit_url:string,title:string}|WP_Error
	 */
	private function normalize_pipeline_result(array $result): array|WP_Error {
		$post_id  = isset($result['post_id']) ? absint($result['post_id']) : 0;
		$edit_url = isset($result['edit_url']) && is_scalar($result['edit_url']) ? esc_url_raw((string) $result['edit_url']) : '';
		$title    = isset($result['title']) && is_scalar($result['title']) ? sanitize_text_field((string) $result['title']) : '';

		if (0 === $post_id || '' === $edit_url || '' === $title) {
			return new WP_Error(
				'invalid_generation_result',
				__('Draft generation returned an invalid result.', 'draftlift-ai')
			);
		}

		return [
			'post_id'  => $post_id,
			'edit_url' => $edit_url,
			'title'    => $title,
		];
	}

	/**
	 * Returns a safe public error message.
	 *
	 * @param WP_Error $error Error object.
	 */
	private function safe_error_message(WP_Error $error): string {
		return match ($error->get_error_code()) {
			'invalid_provider',
			'missing_topic_or_title',
			'invalid_generation_options',
			'invalid_category',
			'invalid_generation_result',
			'missing_api_key',
			'invalid_api_key',
			'provider_access_denied',
			'provider_model_unavailable',
			'provider_rate_limited',
			'provider_request_invalid',
			'provider_connection_failed',
			'provider_response_invalid',
			'provider_unavailable',
			'provider_api_error',
			'invalid_article',
			'draft_create_failed' => sanitize_text_field($error->get_error_message()),
			default => __('Draft generation failed.', 'draftlift-ai'),
		};
	}

	/**
	 * Logs a short internal error summary without raw provider output.
	 *
	 * @param WP_Error $error Error object.
	 */
	private function log_error(WP_Error $error): void {
		$detail = $error->get_error_data();

		if (! is_array($detail) || ! isset($detail['detail']) || ! is_scalar($detail['detail'])) {
			$this->logger->debug('generation_failed code=' . sanitize_key($error->get_error_code()));
			return;
		}

		$this->logger->debug(
			sprintf(
				'generation_failed code=%s detail=%s',
				sanitize_key($error->get_error_code()),
				sanitize_text_field((string) $detail['detail'])
			)
		);
	}
}
