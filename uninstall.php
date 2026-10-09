<?php
/**
 * Removes the connector's stored options when the plugin is deleted.
 *
 * WordPress registers one API key option per connector and this connector writes
 * that option rather than keeping a second copy, so deleting the
 * plugin takes the credential with it instead of leaving a usable key behind.
 *
 * @package Zactonz\AiConnectorForMistral
 */

declare( strict_types=1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$zctz_mistral_options = array(
	'zctz_mistral_settings',
	'connectors_ai_' . str_replace( '-', '_', 'mistral' ) . '_api_key',
);

foreach ( $zctz_mistral_options as $zctz_mistral_option ) {
	delete_option( $zctz_mistral_option );

	if ( is_multisite() ) {
		delete_site_option( $zctz_mistral_option );
	}
}
