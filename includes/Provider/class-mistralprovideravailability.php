<?php
/**
 * Availability check for the Mistral AI connector.
 *
 * @package Zactonz\AiConnectorForMistral\Provider
 */

declare( strict_types=1 );

namespace Zactonz\AiConnectorForMistral\Provider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Zactonz\AiConnectorForMistral\Settings\MistralSettings;
use WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface;

/**
 * Reports whether the connector holds usable credentials.
 *
 * @since 1.0.0
 */
class MistralProviderAvailability implements ProviderAvailabilityInterface {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 */
	public function isConfigured(): bool {
		return MistralSettings::has_credentials();
	}
}
