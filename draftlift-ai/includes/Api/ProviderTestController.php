<?php
/**
 * Provider connection test AJAX controller.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Api;

use DraftLiftAI\Plugin;
use DraftLiftAI\Providers\ProviderException;
use DraftLiftAI\Providers\ProviderFactory;
use DraftLiftAI\Providers\ProviderInterface;
use DraftLiftAI\Settings\DefaultSettings;
use DraftLiftAI\Support\Capabilities;
use DraftLiftAI\Support\Logger;
use WP_Error;

/**
 * Handles lightweight provider connection validation.
 */
final class ProviderTestController {
	/**
	 * Provider test nonce action.
	 */
	public const NONCE_ACTION = 'draftlift_ai_test_provider';

	/**
	 * Logger for safe diagnostics.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Creates the controller.
	 *
	 * @param Logger|null $logger Logger instance.
	 */
	public function __construct(?Logger $logger = null) {
		$this->logger = $logger ?? new Logger();
	}

	/**
	 * Registers AJAX hooks.
	 */
	public function register(): void {
		add_action('wp_ajax_draftlift_ai_test_provider', [$this, 'handle']);
	}

	/**
	 * Handles provider test AJAX requests.
	 */
	public function handle(): void {
		if (! $this->has_valid_nonce()) {
			wp_send_json_error(['message' => __('Invalid request nonce.', 'draftlift-ai')], 403);
		}

		if (! Capabilities::current_user_can_manage()) {
			wp_send_json_error(['message' => __('You do not have permission to test provider settings.', 'draftlift-ai')], 403);
		}

		$settings = $this->request_settings();
		$provider = $this->make_provider($settings);

		if (is_wp_error($provider)) {
			$this->log_error($provider);
			wp_send_json_error(['message' => $this->safe_error_message($provider)], 400);
		}

		$result = $this->test_provider($provider, $settings);

		if (is_wp_error($result)) {
			$this->log_error($result);
			wp_send_json_error(['message' => $this->safe_error_message($result)], 400);
		}

		wp_send_json_success(
			[
				'message' => sprintf(
					/* translators: %s: provider name. */
					__('%s connection successful.', 'draftlift-ai'),
					$this->provider_label($provider->getProviderSlug())
				),
			]
		);
	}

	/**
	 * Checks the AJAX nonce.
	 */
	private function has_valid_nonce(): bool {
		return isset($_POST['nonce']) &&
			is_scalar($_POST['nonce']) &&
			false !== wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['nonce'])), self::NONCE_ACTION);
	}

	/**
	 * Reads current settings form values without saving them.
	 *
	 * @return array<string, mixed>
	 */
	private function request_settings(): array {
		$defaults = DefaultSettings::get();
		$input    = isset($_POST[Plugin::OPTION_NAME]) && is_array($_POST[Plugin::OPTION_NAME]) ? wp_unslash($_POST[Plugin::OPTION_NAME]) : [];

		return [
			'provider'       => $this->choice($input['provider'] ?? '', DefaultSettings::providers(), (string) $defaults['provider']),
			'openai_api_key' => $this->text($input['openai_api_key'] ?? ''),
			'openai_model'   => $this->text($input['openai_model'] ?? $defaults['openai_model']),
			'gemini_api_key' => $this->text($input['gemini_api_key'] ?? ''),
			'gemini_model'   => $this->text($input['gemini_model'] ?? $defaults['gemini_model']),
		];
	}

	/**
	 * Creates the selected provider.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return ProviderInterface|WP_Error
	 */
	private function make_provider(array $settings): ProviderInterface|WP_Error {
		try {
			return (new ProviderFactory())->make($settings);
		} catch (ProviderException $exception) {
			return new WP_Error('provider_rejected_request', __('Provider rejected the request.', 'draftlift-ai'), ['detail' => $exception->getMessage()]);
		}
	}

	/**
	 * Runs a lightweight provider/model availability check.
	 *
	 * @param ProviderInterface    $provider Provider instance.
	 * @param array<string, mixed> $settings Current settings.
	 * @return true|WP_Error
	 */
	private function test_provider(ProviderInterface $provider, array $settings): bool|WP_Error {
		$api_key = $this->setting($settings, $provider->getKeyOptionName());
		$model   = $this->setting($settings, $provider->getModelOptionName());

		if ('' === $api_key) {
			return new WP_Error('missing_api_key', __('Provider API key is missing.', 'draftlift-ai'));
		}

		if ('' === $model) {
			return new WP_Error('model_unavailable', __('Model is not available for this API key.', 'draftlift-ai'));
		}

		return match ($provider->getProviderSlug()) {
			'openai' => $this->test_openai($api_key, $model),
			'gemini' => $this->test_gemini($api_key, $model),
			default  => new WP_Error('provider_rejected_request', __('Provider rejected the request.', 'draftlift-ai')),
		};
	}

	/**
	 * Tests OpenAI model access.
	 *
	 * @param string $api_key OpenAI API key.
	 * @param string $model   OpenAI model.
	 * @return true|WP_Error
	 */
	private function test_openai(string $api_key, string $model): bool|WP_Error {
		$response = wp_remote_get(
			'https://api.openai.com/v1/models/' . rawurlencode($model),
			[
				'timeout' => 20,
				'headers' => [
					'Authorization' => 'Bearer ' . $api_key,
					'Accept'        => 'application/json',
				],
			]
		);

		return $this->response_result($response);
	}

	/**
	 * Tests Gemini model access.
	 *
	 * @param string $api_key Gemini API key.
	 * @param string $model   Gemini model.
	 * @return true|WP_Error
	 */
	private function test_gemini(string $api_key, string $model): bool|WP_Error {
		$response = wp_remote_get(
			'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model),
			[
				'timeout' => 20,
				'headers' => [
					'Accept'         => 'application/json',
					'x-goog-api-key' => $api_key,
				],
			]
		);

		return $this->response_result($response);
	}

	/**
	 * Converts an HTTP response into a safe result.
	 *
	 * @param mixed $response WordPress HTTP response.
	 * @return true|WP_Error
	 */
	private function response_result(mixed $response): bool|WP_Error {
		if (is_wp_error($response)) {
			return new WP_Error('provider_connection_failed', __('Provider connection failed.', 'draftlift-ai'), ['detail' => $response->get_error_code()]);
		}

		$status_code = (int) wp_remote_retrieve_response_code($response);

		if ($status_code >= 200 && $status_code < 300) {
			return true;
		}

		return match ($status_code) {
			0 => new WP_Error('provider_connection_failed', __('Provider connection failed.', 'draftlift-ai'), ['detail' => 'status_0']),
			400 => new WP_Error('provider_rejected_request', __('Provider rejected the request.', 'draftlift-ai'), ['detail' => 'status_400']),
			401 => new WP_Error('provider_invalid_key', __('Provider API key is invalid.', 'draftlift-ai'), ['detail' => 'status_401']),
			402, 429 => new WP_Error('provider_quota_unavailable', __('Provider quota or billing is not available.', 'draftlift-ai'), ['detail' => 'status_' . $status_code]),
			403 => new WP_Error('provider_access_denied', __('Provider access is denied.', 'draftlift-ai'), ['detail' => 'status_403']),
			404 => new WP_Error('model_unavailable', __('Model is not available for this API key.', 'draftlift-ai'), ['detail' => 'status_404']),
			default => new WP_Error('provider_rejected_request', __('Provider rejected the request.', 'draftlift-ai'), ['detail' => 'status_' . $status_code]),
		};
	}

	/**
	 * Returns a safe public error message.
	 *
	 * @param WP_Error $error Error object.
	 */
	private function safe_error_message(WP_Error $error): string {
		return match ($error->get_error_code()) {
			'missing_api_key',
			'provider_invalid_key',
			'provider_connection_failed',
			'model_unavailable',
			'provider_quota_unavailable',
			'provider_access_denied',
			'provider_rejected_request' => sanitize_text_field($error->get_error_message()),
			default => __('Provider connection failed.', 'draftlift-ai'),
		};
	}

	/**
	 * Logs short safe diagnostics.
	 *
	 * @param WP_Error $error Error object.
	 */
	private function log_error(WP_Error $error): void {
		$detail = $error->get_error_data();
		$detail = is_array($detail) && isset($detail['detail']) && is_scalar($detail['detail']) ? sanitize_text_field((string) $detail['detail']) : '';

		$this->logger->debug(
			sprintf(
				'provider_test_failed code=%s detail=%s',
				sanitize_key($error->get_error_code()),
				$detail
			)
		);
	}

	/**
	 * Reads a scalar setting.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @param string               $key      Setting key.
	 */
	private function setting(array $settings, string $key): string {
		return isset($settings[$key]) && is_scalar($settings[$key]) ? trim((string) $settings[$key]) : '';
	}

	/**
	 * Sanitizes a text value.
	 *
	 * @param mixed $value Raw value.
	 */
	private function text(mixed $value): string {
		return is_scalar($value) ? sanitize_text_field((string) $value) : '';
	}

	/**
	 * Sanitizes an allow-listed value.
	 *
	 * @param mixed             $value   Raw value.
	 * @param array<int,string> $allowed Allowed values.
	 * @param string            $default Default value.
	 */
	private function choice(mixed $value, array $allowed, string $default): string {
		$value = sanitize_key($this->text($value));

		return in_array($value, $allowed, true) ? $value : $default;
	}

	/**
	 * Returns a provider display label.
	 *
	 * @param string $provider Provider slug.
	 */
	private function provider_label(string $provider): string {
		return 'gemini' === $provider ? __('Gemini', 'draftlift-ai') : __('OpenAI', 'draftlift-ai');
	}
}
