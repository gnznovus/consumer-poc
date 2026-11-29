<?php
/**
 * Read-only provider metadata adapter, based on SyndaMorph's real models catalog/settings
 * return shapes. Credentials, model enablement and price policy stay server-side.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function smpc_catalog_normalize( array $raw, string $provider ) {
    if ( $provider !== ( $raw['provider'] ?? '' ) || ! is_array( $raw['models'] ?? null ) ) {
        return new WP_Error( 'sm_model_invalid', 'Global provider returned an invalid catalog.' );
    }
    $models = array();
    foreach ( $raw['models'] as $entry ) {
        if ( ! is_array( $entry ) || ! is_string( $entry['id'] ?? null ) ||
            ! preg_match( '/^[a-z0-9][a-z0-9._-]{1,127}$/iD', $entry['id'] ) ) { continue; }
        $pricing = $entry['pricing'] ?? null;
        if ( ! is_array( $pricing ) || ! is_numeric( $pricing['input'] ?? null ) ||
            ! is_numeric( $pricing['output'] ?? null ) || (float) $pricing['input'] <= 0 ||
            (float) $pricing['output'] <= 0 ) {
            $pricing = null; // Never invent a rate for an unpriced model.
        }
        $models[] = array(
            'id' => $entry['id'],
            'name' => sanitize_text_field( (string) ( $entry['name'] ?? $entry['id'] ) ),
            'pricing' => $pricing,
            'maxOutputTokens' => max( 0, (int) ( $entry['maxOutputTokens'] ?? 0 ) ),
        );
    }
    if ( ! $models ) {
        return new WP_Error( 'sm_model_empty', 'Global provider returned no usable models.' );
    }
    $settings = array(
        'provider' => $provider,
        'model' => sanitize_text_field( (string) ( $raw['selectedModel'] ?? '' ) ),
        'maxJobUsd' => (float) ( $raw['maxJobBudgetUsd'] ?? 0 ),
        'enabled' => true === ( $raw['enabled'] ?? false ),
        'configured' => true === ( $raw['configured'] ?? false ),
        'pricingSource' => sanitize_text_field( (string) ( $raw['pricingSource'] ?? '' ) ),
    );
    foreach ( $models as $entry ) {
        if ( $entry['id'] === $settings['model'] && is_array( $entry['pricing'] ) ) {
            $settings['inputPrice'] = (float) $entry['pricing']['input'];
            $settings['outputPrice'] = (float) $entry['pricing']['output'];
            break;
        }
    }
    // Do not claim that a provider's first page is the entire catalog.
    return array(
        'provider' => $provider, 'models' => $models,
        'stale' => false, 'has_more' => 'first_page_only' === ( $raw['pagination'] ?? '' ),
        'checked_at' => is_string( $raw['checkedAt'] ?? null ) ? $raw['checkedAt'] : null,
        'settings' => $settings,
    );
}
function smpc_models_catalog_compatible( string $provider ) {
    if ( 'anthropic' !== $provider ) {
        return new WP_Error( 'sm_model_unsupported', 'This provider is not configured in the POC backend.' );
    }
    $raw = smpc_remote( 'GET', '/api/capabilities/ai/catalog' );
    if ( is_wp_error( $raw ) ) { return $raw; }
    return smpc_catalog_normalize( $raw, $provider );
}

/**
 * Maps server-owned provider settings without requiring live model discovery.
 * Unlike the model catalog, this remains usable if the upstream model API is down.
 */
function smpc_models_settings_compatible() {
    $raw = smpc_remote( 'GET', '/api/capabilities/ai/settings' );
    if ( is_wp_error( $raw ) ) { return $raw; }
    if ( 'anthropic' !== ( $raw['provider'] ?? '' ) ||
        ! is_string( $raw['selectedModel'] ?? null ) ||
        ! is_numeric( $raw['maxJobBudgetUsd'] ?? null ) ) {
        return new WP_Error( 'sm_model_invalid', 'Invalid backend provider settings.' );
    }
    $pricing = is_array( $raw['pricing'] ?? null ) ? $raw['pricing'] : array();
    return array(
        'provider' => 'anthropic',
        'model' => sanitize_text_field( $raw['selectedModel'] ),
        'maxJobUsd' => (float) $raw['maxJobBudgetUsd'],
        'inputPrice' => is_numeric( $pricing['input'] ?? null ) ? (float) $pricing['input'] : 0.0,
        'outputPrice' => is_numeric( $pricing['output'] ?? null ) ? (float) $pricing['output'] : 0.0,
        'enabled' => true === ( $raw['enabled'] ?? false ),
        'configured' => true === ( $raw['configured'] ?? false ),
        'hasProviderCredential' => true === ( $raw['hasProviderCredential'] ?? false ),
        'pricingSource' => sanitize_text_field( (string) ( $raw['pricingSource'] ?? '' ) ),
    );
}
