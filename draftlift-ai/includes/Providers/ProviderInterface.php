<?php
/**
 * Provider contract.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Providers;

/**
 * Defines the AI provider generation boundary.
 */
interface ProviderInterface {
	/**
	 * Generates structured article data.
	 *
	 * @param array<string, mixed> $payload Generation payload.
	 * @return array<string, mixed>
	 *
	 * @throws ProviderException When the provider request fails.
	 */
	public function generateArticle(array $payload): array;

	/**
	 * Returns the settings option key for this provider API key.
	 */
	public function getKeyOptionName(): string;

	/**
	 * Returns the settings option key for this provider model.
	 */
	public function getModelOptionName(): string;

	/**
	 * Returns the provider slug.
	 */
	public function getProviderSlug(): string;
}
