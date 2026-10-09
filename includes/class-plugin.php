<?php
/**
 * Plugin bootstrap.
 *
 * @package Zactonz\AiConnectorForMistral
 */

declare( strict_types=1 );

namespace Zactonz\AiConnectorForMistral;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Zactonz\AiConnectorForMistral\Diagnostics\MistralSiteHealth;
use Zactonz\AiConnectorForMistral\Http\MistralRequestAuthentication;
use Zactonz\AiConnectorForMistral\Provider\MistralProfile;
use Zactonz\AiConnectorForMistral\Provider\MistralProvider;
use Zactonz\AiConnectorForMistral\Settings\MistralSettings;
use WordPress\AiClient\AiClient;

/**
 * Wires the connector into WordPress.
 *
 * @since 1.0.0
 */
class Plugin {

	/**
	 * Registers hooks.
	 *
	 * @since 1.0.0
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register_provider' ), 5 );
		add_action( 'init', array( $this, 'register_authentication' ), 21 );
		add_action( 'init', array( $this, 'initialize_settings' ) );
		add_filter(
			'plugin_action_links_' . plugin_basename( ZCTZ_MISTRAL_PLUGIN_FILE ),
			array( $this, 'plugin_action_links' )
		);

		( new MistralSiteHealth() )->init();
	}

	/**
	 * Registers the provider with the AI Client.
	 *
	 * @since 1.0.0
	 */
	public function register_provider(): void {
		if ( ! class_exists( AiClient::class ) ) {
			return;
		}

		$registry = AiClient::defaultRegistry();

		if ( $registry->hasProvider( MistralProfile::id() ) ) {
			return;
		}

		$registry->registerProvider( MistralProvider::class );
	}

	/**
	 * Applies the stored credential after core has wired the Connectors screen.
	 *
	 * Core wires connector credentials at init priority 20, so this runs later and
	 * substitutes the connector's own authentication class, which carries the
	 * provider-specific headers core knows nothing about. It reads the same option
	 * core does, and steps aside when there is no key, so an unconfigured
	 * connector never replaces a working credential with an empty one.
	 *
	 * @since 1.0.0
	 */
	public function register_authentication(): void {
		if ( ! class_exists( AiClient::class ) ) {
			return;
		}

		$registry = AiClient::defaultRegistry();

		if ( ! $registry->hasProvider( MistralProfile::id() ) ) {
			return;
		}

		$api_key = MistralSettings::get_api_key();

		if ( '' === $api_key ) {
			return;
		}

		$registry->setProviderRequestAuthentication(
			MistralProfile::id(),
			new MistralRequestAuthentication( $api_key )
		);
	}

	/**
	 * Initializes the settings screen.
	 *
	 * @since 1.0.0
	 */
	public function initialize_settings(): void {
		( new MistralSettings() )->init();
	}

	/**
	 * Adds a settings link to the plugin list table.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string> $links Existing action links.
	 * @return array<string> Action links including the settings link.
	 */
	public function plugin_action_links( array $links ): array {
		array_unshift(
			$links,
			sprintf(
				'<a href="%1$s">%2$s</a>',
				admin_url( 'options-general.php?page=zactonz-ai-connector-for-mistral-ai' ),
				esc_html__( 'Settings', 'zactonz-ai-connector-for-mistral-ai' )
			)
		);

		return $links;
	}
}
