<?php
/**
 * Provider exception.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Providers;

use RuntimeException;
use Throwable;

/**
 * Represents an AI provider failure.
 */
final class ProviderException extends RuntimeException {
	/**
	 * Public error type for safe admin messaging.
	 *
	 * @var string
	 */
	private string $type;

	/**
	 * Creates a provider exception.
	 *
	 * @param string         $message  Safe error message.
	 * @param string         $type     Safe error type.
	 * @param int            $code     Numeric exception code.
	 * @param Throwable|null $previous Previous exception.
	 */
	public function __construct(string $message = '', string $type = 'provider_error', int $code = 0, ?Throwable $previous = null) {
		parent::__construct($message, $code, $previous);

		$this->type = sanitize_key($type);
	}

	/**
	 * Returns the safe provider error type.
	 */
	public function getType(): string {
		return $this->type;
	}
}
