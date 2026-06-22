<?php
/**
 * Provider factory.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Providers;

use DraftLiftAI\Prompts\PromptBuilder;

/**
 * Creates provider instances from sanitized settings.
 */
final class ProviderFactory {
	/**
	 * Prompt builder shared by providers.
	 *
	 * @var PromptBuilder
	 */
	private PromptBuilder $prompt_builder;

	/**
	 * Creates the provider factory.
	 *
	 * @param PromptBuilder|null $prompt_builder Prompt builder.
	 */
	public function __construct(?PromptBuilder $prompt_builder = null) {
		$this->prompt_builder = $prompt_builder ?? new PromptBuilder();
	}

	/**
	 * Creates the configured provider.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 *
	 * @throws ProviderException When the provider is unsupported.
	 */
	public function make(array $settings): ProviderInterface {
		$provider = isset($settings['provider']) && is_scalar($settings['provider']) ? sanitize_key((string) $settings['provider']) : 'openai';

		return match ($provider) {
			'openai' => new OpenAIProvider(
				$this->setting($settings, 'openai_api_key'),
				$this->setting($settings, 'openai_model'),
				$this->prompt_builder
			),
			'gemini' => new GeminiProvider(
				$this->setting($settings, 'gemini_api_key'),
				$this->setting($settings, 'gemini_model'),
				$this->prompt_builder
			),
			default  => throw new ProviderException(__('Unsupported AI provider.', 'draftlift-ai')),
		};
	}

	/**
	 * Reads a scalar setting as text.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @param string               $key      Setting key.
	 */
	private function setting(array $settings, string $key): string {
		if (! isset($settings[$key]) || ! is_scalar($settings[$key])) {
			return '';
		}

		return sanitize_text_field((string) $settings[$key]);
	}
}
