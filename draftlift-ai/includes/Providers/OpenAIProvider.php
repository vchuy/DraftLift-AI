<?php
/**
 * OpenAI provider.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Providers;

use DraftLiftAI\Prompts\PromptBuilder;
use DraftLiftAI\Prompts\ResponseSchema;

/**
 * Handles OpenAI API requests.
 */
final class OpenAIProvider implements ProviderInterface {
	private const ENDPOINT = 'https://api.openai.com/v1/responses';

	/**
	 * OpenAI API key.
	 *
	 * @var string
	 */
	private string $api_key;

	/**
	 * OpenAI model name.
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
	 * @param string             $api_key        OpenAI API key.
	 * @param string             $model          OpenAI model name.
	 * @param PromptBuilder|null $prompt_builder Prompt builder.
	 */
	public function __construct(string $api_key = '', string $model = '', ?PromptBuilder $prompt_builder = null) {
		$this->api_key        = trim($api_key);
		$this->model          = '' !== trim($model) ? trim($model) : 'gpt-4.1-mini';
		$this->prompt_builder = $prompt_builder ?? new PromptBuilder();
	}

	/**
	 * Generates structured article data with OpenAI.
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
			throw new ProviderException(__('OpenAI received invalid generation settings.', 'draftlift-ai'), 'provider_request_invalid');
		}

		$body = wp_json_encode($this->requestBody($payload));

		if (! is_string($body)) {
			throw new ProviderException(__('OpenAI request could not be prepared.', 'draftlift-ai'), 'provider_request_invalid');
		}

		$response = wp_remote_post(
			self::ENDPOINT,
			[
				'timeout' => 45,
				'headers' => [
					'Authorization' => 'Bearer ' . $this->api_key,
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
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
		return 'openai_api_key';
	}

	/**
	 * Returns the model option name.
	 */
	public function getModelOptionName(): string {
		return 'openai_model';
	}

	/**
	 * Returns the provider slug.
	 */
	public function getProviderSlug(): string {
		return 'openai';
	}

	/**
	 * Builds the OpenAI structured output request body.
	 *
	 * @param array<string, mixed> $payload Generation payload.
	 * @return array<string, mixed>
	 */
	private function requestBody(array $payload): array {
		return [
			'model' => $this->model,
			'input' => [
				[
					'role'    => 'system',
					'content' => $this->prompt_builder->buildSystemPrompt($payload),
				],
				[
					'role'    => 'user',
					'content' => $this->prompt_builder->buildUserPrompt($payload),
				],
			],
			'text'  => [
				'format' => [
					'type'   => 'json_schema',
					'name'   => 'draftlift_article',
					'strict' => true,
					'schema' => ResponseSchema::jsonSchema(),
				],
			],
		];
	}

	/**
	 * Normalizes the OpenAI HTTP response.
	 *
	 * @param mixed $response WordPress HTTP response.
	 * @return array<string, mixed>
	 */
	private function normalizeResponse(mixed $response): array {
		if (is_wp_error($response)) {
			throw new ProviderException(__('Could not connect to OpenAI. Check server network access and try again.', 'draftlift-ai'), 'provider_connection_failed');
		}

		$status_code = (int) wp_remote_retrieve_response_code($response);

		if ($status_code < 200 || $status_code >= 300) {
			throw $this->httpStatusException($status_code);
		}

		$body = wp_remote_retrieve_body($response);

		if ('' === trim($body)) {
			throw new ProviderException(__('OpenAI returned an empty response. Try again.', 'draftlift-ai'), 'provider_response_invalid');
		}

		$decoded = json_decode($body, true);

		if (! is_array($decoded)) {
			throw new ProviderException(__('OpenAI returned malformed JSON. Try again or choose another model.', 'draftlift-ai'), 'provider_response_invalid');
		}

		$content = $this->extractJsonText($decoded);
		$article = json_decode($content, true);

		if (! is_array($article)) {
			throw new ProviderException(__('OpenAI returned malformed article JSON. Try again or choose another model.', 'draftlift-ai'), 'provider_response_invalid');
		}

		$normalized = ResponseSchema::normalize($article);

		if ([] === $normalized) {
			throw new ProviderException(__('OpenAI returned an invalid article structure. Try again or choose another model.', 'draftlift-ai'), 'provider_response_invalid');
		}

		return $normalized;
	}

	/**
	 * Extracts JSON text from an OpenAI Responses API payload.
	 *
	 * @param array<string, mixed> $decoded Decoded response.
	 */
	private function extractJsonText(array $decoded): string {
		if (isset($decoded['output_text']) && is_string($decoded['output_text'])) {
			return trim($decoded['output_text']);
		}

		if (! isset($decoded['output']) || ! is_array($decoded['output'])) {
			throw new ProviderException(__('OpenAI response did not include article content. Try again.', 'draftlift-ai'), 'provider_response_invalid');
		}

		foreach ($decoded['output'] as $item) {
			if (! is_array($item) || ! isset($item['content']) || ! is_array($item['content'])) {
				continue;
			}

			foreach ($item['content'] as $content) {
				if (is_array($content) && isset($content['text']) && is_string($content['text'])) {
					return trim($content['text']);
				}
			}
		}

		throw new ProviderException(__('OpenAI response did not include article content. Try again.', 'draftlift-ai'), 'provider_response_invalid');
	}

	/**
	 * Ensures provider credentials are present.
	 */
	private function assertConfigured(): void {
		if ('' === $this->api_key) {
			throw new ProviderException(__('OpenAI API key is missing. Add it in DraftLift AI settings.', 'draftlift-ai'), 'missing_api_key');
		}
	}

	/**
	 * Converts an OpenAI HTTP status into a safe exception.
	 *
	 * @param int $status_code HTTP status code.
	 */
	private function httpStatusException(int $status_code): ProviderException {
		return match ($status_code) {
			400 => new ProviderException(__('OpenAI rejected the request. Check that the selected model supports structured JSON output.', 'draftlift-ai'), 'provider_request_invalid'),
			402 => new ProviderException(__('OpenAI billing or quota is not available. Check billing, credits, or account limits.', 'draftlift-ai'), 'provider_rate_limited'),
			401 => new ProviderException(__('OpenAI API key was rejected. Check the saved OpenAI API key.', 'draftlift-ai'), 'invalid_api_key'),
			403 => new ProviderException(__('OpenAI denied access. Check account permissions, project access, or model access.', 'draftlift-ai'), 'provider_access_denied'),
			404 => new ProviderException(__('OpenAI model was not found or is not available to this API key.', 'draftlift-ai'), 'provider_model_unavailable'),
			429 => new ProviderException(__('OpenAI rate limit or quota was reached. Check billing, quota, or wait before trying again.', 'draftlift-ai'), 'provider_rate_limited'),
			default => $status_code >= 500
				? new ProviderException(__('OpenAI is temporarily unavailable. Try again later.', 'draftlift-ai'), 'provider_unavailable')
				: new ProviderException(__('OpenAI returned an API error. Check provider settings and try again.', 'draftlift-ai'), 'provider_api_error'),
		};
	}
}
