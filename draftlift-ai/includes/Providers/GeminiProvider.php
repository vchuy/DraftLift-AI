<?php
/**
 * Gemini provider.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Providers;

use DraftLiftAI\Prompts\PromptBuilder;
use DraftLiftAI\Prompts\ResponseSchema;

/**
 * Handles Gemini API requests.
 */
final class GeminiProvider implements ProviderInterface {
	private const ENDPOINT_BASE = 'https://generativelanguage.googleapis.com/v1beta/models/';

	/**
	 * Gemini API key.
	 *
	 * @var string
	 */
	private string $api_key;

	/**
	 * Gemini model name.
	 *
	 * @var string
	 */
	private string $model;

	/**
	 * Prompt builder.
	 *
	 * @var PromptBuilder
	 */
	private PromptBuilder $prompt_builder;

	/**
	 * Creates the provider.
	 *
	 * @param string             $api_key        Gemini API key.
	 * @param string             $model          Gemini model name.
	 * @param PromptBuilder|null $prompt_builder Prompt builder.
	 */
	public function __construct(string $api_key = '', string $model = '', ?PromptBuilder $prompt_builder = null) {
		$this->api_key        = trim($api_key);
		$this->model          = '' !== trim($model) ? trim($model) : 'gemini-2.5-flash';
		$this->prompt_builder = $prompt_builder ?? new PromptBuilder();
	}

	/**
	 * Generates structured article data with Gemini.
	 *
	 * @param array<string, mixed> $payload Generation payload.
	 * @return array<string, mixed>
	 *
	 * @throws ProviderException When the request or response is invalid.
	 */
	public function generateArticle(array $payload): array {
		$this->assertConfigured();

		$payload = $this->prompt_builder->normalizePayload($payload);

		if ([] === $payload) {
			throw new ProviderException(__('Gemini received invalid generation settings.', 'draftlift-ai'), 'provider_request_invalid');
		}

		$body = wp_json_encode($this->requestBody($payload));

		if (! is_string($body)) {
			throw new ProviderException(__('Gemini request could not be prepared.', 'draftlift-ai'), 'provider_request_invalid');
		}

		$response = wp_remote_post(
			$this->endpoint(),
			[
				'timeout' => 45,
				'headers' => [
					'Content-Type'   => 'application/json',
					'Accept'         => 'application/json',
					'x-goog-api-key' => $this->api_key,
				],
				'body'    => $body,
			]
		);

		return $this->normalizeResponse($response);
	}

	/**
	 * Returns the API key option name.
	 */
	public function getKeyOptionName(): string {
		return 'gemini_api_key';
	}

	/**
	 * Returns the model option name.
	 */
	public function getModelOptionName(): string {
		return 'gemini_model';
	}

	/**
	 * Returns the provider slug.
	 */
	public function getProviderSlug(): string {
		return 'gemini';
	}

	/**
	 * Builds the Gemini request endpoint.
	 */
	private function endpoint(): string {
		return self::ENDPOINT_BASE . rawurlencode($this->model) . ':generateContent';
	}

	/**
	 * Builds the Gemini schema-guided request body.
	 *
	 * @param array<string, mixed> $payload Generation payload.
	 * @return array<string, mixed>
	 */
	private function requestBody(array $payload): array {
		return [
			'contents'         => [
				[
					'role'  => 'user',
					'parts' => [
						[
							'text' => $this->prompt_builder->buildSystemPrompt($payload) . "\n\n" . $this->prompt_builder->buildUserPrompt($payload),
						],
					],
				],
			],
			'generationConfig' => [
				'responseMimeType' => 'application/json',
				'responseSchema'   => ResponseSchema::geminiSchema(),
			],
		];
	}

	/**
	 * Normalizes the Gemini HTTP response.
	 *
	 * @param mixed $response WordPress HTTP response.
	 * @return array<string, mixed>
	 */
	private function normalizeResponse(mixed $response): array {
		if (is_wp_error($response)) {
			throw new ProviderException(__('Could not connect to Gemini. Check server network access and try again.', 'draftlift-ai'), 'provider_connection_failed');
		}

		$status_code = (int) wp_remote_retrieve_response_code($response);

		if ($status_code < 200 || $status_code >= 300) {
			throw $this->httpStatusException($status_code);
		}

		$body = wp_remote_retrieve_body($response);

		if ('' === trim($body)) {
			throw new ProviderException(__('Gemini returned an empty response. Try again.', 'draftlift-ai'), 'provider_response_invalid');
		}

		$decoded = json_decode($body, true);

		if (! is_array($decoded)) {
			throw new ProviderException(__('Gemini returned malformed JSON. Try again or choose another model.', 'draftlift-ai'), 'provider_response_invalid');
		}

		$content = $this->extractJsonText($decoded);
		$article = json_decode($content, true);

		if (! is_array($article)) {
			throw new ProviderException(__('Gemini returned malformed article JSON. Try again or choose another model.', 'draftlift-ai'), 'provider_response_invalid');
		}

		$normalized = ResponseSchema::normalize($article);

		if ([] === $normalized) {
			throw new ProviderException(__('Gemini returned an invalid article structure. Try again or choose another model.', 'draftlift-ai'), 'provider_response_invalid');
		}

		return $normalized;
	}

	/**
	 * Extracts JSON text from a Gemini response payload.
	 *
	 * @param array<string, mixed> $decoded Decoded response.
	 */
	private function extractJsonText(array $decoded): string {
		if (! isset($decoded['candidates']) || ! is_array($decoded['candidates'])) {
			throw new ProviderException(__('Gemini response did not include article content. Try again.', 'draftlift-ai'), 'provider_response_invalid');
		}

		foreach ($decoded['candidates'] as $candidate) {
			if (! is_array($candidate)) {
				continue;
			}

			$parts = $candidate['content']['parts'] ?? null;

			if (! is_array($parts)) {
				continue;
			}

			foreach ($parts as $part) {
				if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
					return trim($part['text']);
				}
			}
		}

		throw new ProviderException(__('Gemini response did not include article content. Try again.', 'draftlift-ai'), 'provider_response_invalid');
	}

	/**
	 * Ensures provider credentials are present.
	 */
	private function assertConfigured(): void {
		if ('' === $this->api_key) {
			throw new ProviderException(__('Gemini API key is missing. Add it in DraftLift AI settings.', 'draftlift-ai'), 'missing_api_key');
		}
	}

	/**
	 * Converts a Gemini HTTP status into a safe exception.
	 *
	 * @param int $status_code HTTP status code.
	 */
	private function httpStatusException(int $status_code): ProviderException {
		return match ($status_code) {
			400 => new ProviderException(__('Gemini rejected the request. Check that the selected model supports schema-guided JSON output.', 'draftlift-ai'), 'provider_request_invalid'),
			402 => new ProviderException(__('Gemini billing or quota is not available. Check billing, credits, or account limits.', 'draftlift-ai'), 'provider_rate_limited'),
			401 => new ProviderException(__('Gemini API key was rejected. Check the saved Gemini API key.', 'draftlift-ai'), 'invalid_api_key'),
			403 => new ProviderException(__('Gemini denied access. Check API key permissions, project access, billing, or whether the Generative Language API is enabled.', 'draftlift-ai'), 'provider_access_denied'),
			404 => new ProviderException(__('Gemini model was not found or is not available to this API key.', 'draftlift-ai'), 'provider_model_unavailable'),
			429 => new ProviderException(__('Gemini rate limit or quota was reached. Check billing, quota, or wait before trying again.', 'draftlift-ai'), 'provider_rate_limited'),
			default => $status_code >= 500
				? new ProviderException(__('Gemini is temporarily unavailable. Try again later.', 'draftlift-ai'), 'provider_unavailable')
				: new ProviderException(__('Gemini returned an API error. Check provider settings and try again.', 'draftlift-ai'), 'provider_api_error'),
		};
	}
}
