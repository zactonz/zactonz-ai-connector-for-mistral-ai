<?php

declare( strict_types=1 );

namespace Zactonz\AiConnectorForMistral\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zactonz\AiConnectorForMistral\Provider\MistralProfile;
use Zactonz\AiConnectorForMistral\Provider\MistralProvider;
use Zactonz\AiConnectorForMistral\Settings\MistralSettings;

class ProviderTest extends TestCase {

	protected function setUp(): void {
		zctz_test_reset_credentials();
		$GLOBALS['zctz_test_options'] = array();
	}

	public function test_the_provider_reports_its_identity(): void {
		$metadata = MistralProvider::metadata();

		$this->assertSame( MistralProfile::id(), $metadata->getId() );
		$this->assertSame( MistralProfile::name(), $metadata->getName() );
		$this->assertNotSame( '', MistralProfile::api_key_url() );
	}

	public function test_the_bundled_logo_exists(): void {
		$this->assertFileExists( dirname( __DIR__, 2 ) . '/includes/Provider/logo.svg' );
	}

	public function test_urls_are_built_from_the_configured_base_url(): void {
		$this->assertSame( MistralSettings::get_base_url(), MistralProvider::url() );
		$this->assertSame( MistralSettings::get_base_url() . '/models', MistralProvider::url( '/models' ) );
		$this->assertSame( MistralSettings::get_base_url() . '/models', MistralProvider::url( 'models' ) );
	}

	public function test_availability_follows_the_stored_credentials(): void {
		$this->assertFalse( MistralProvider::availability()->isConfigured() );

		zctz_test_seed_settings();

		$this->assertTrue( MistralProvider::availability()->isConfigured() );
	}

	public function test_the_advertised_capabilities_match_the_profile(): void {
		$this->assertTrue( MistralProfile::supports( 'text' ) );

		foreach ( array( 'vision', 'tools', 'structured', 'embedding', 'image', 'reasoning' ) as $capability ) {
			$this->assertIsBool( MistralProfile::supports( $capability ) );
		}
	}
}
