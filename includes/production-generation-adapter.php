<?php
/**
 * SyndaMorph production-generation boundary adapter — POC transport implementation.
 * Contract traced to plugin/includes/ai-models.php::syndamorph_models_generate().
 *
 * WordPress owns prompts, agent decisions, validation, budget policy and persistence.
 * The backend owns provider API credentials, model authorization and inference transport.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function smpc_generation_payload(
    string $provider, string $model, string $system, string $input,
    int $max_tokens = 1200, bool $stream = false, array $images = array(), string $cache_prefix = ''
) {
    if ( 'anthropic' !== $provider || '' === trim( $system ) || '' === trim( $input ) ||
        $max_tokens < 1 || $max_tokens > 128000 || count( $images ) > 4 ) {
        return new WP_Error( 'sm_generation_invalid', 'Invalid model generation request.' );
    }
    foreach ( $images as $image ) {
        if ( ! is_array( $image ) || ! in_array( $image['media_type'] ?? '', array( 'image/png','image/jpeg' ), true ) ||
            ! is_string( $image['data'] ?? null ) || strlen( $image['data'] ) > 2000000 ||
            false === base64_decode( $image['data'], true ) ) {
            return new WP_Error( 'sm_vision_invalid', 'Invalid inspection screenshot.' );
        }
    }
    if ( $stream ) {
        // Do not quietly pretend SSE/callback delivery works.
        return new WP_Error( 'sm_generation_stream_unsupported', 'Streaming transport has not been migrated.' );
    }
    $payload = array(
        'provider' => $provider, 'system' => $system, 'input' => $input,
        'maxTokens' => $max_tokens, 'stream' => false,
        'images' => $images, 'cachePrefix' => $cache_prefix,
    );
    // Backend selects/authorizes its configured model. A consumer-provided model is a constraint only.
    if ( '' !== $model ) { $payload['model'] = $model; }
    return $payload;
}
function smpc_generation_result( array $reply ) {
    $usage = is_array( $reply['usage'] ?? null ) ? $reply['usage'] : array();
    $reported = isset( $usage['inputTokens'], $usage['outputTokens'] );
    $reported_usage = array();
    foreach ( array( 'inputTokens','outputTokens','cacheReadTokens','cacheWriteTokens' ) as $key ) {
        $reported_usage[$key] = isset( $usage[$key] ) && is_numeric( $usage[$key] ) && $usage[$key] >= 0
            ? (int) $usage[$key] : 0;
    }
    $status = (string) ( $reply['stopReason'] ?? '' );
    $error = (string) ( $reply['error'] ?? '' );
    if ( 'end_turn' !== $status || '' !== $error ) {
        return new WP_Error( 'generation_token_limit' === $error ? 'sm_generation_token_limit' : 'sm_generation_incomplete',
            'Provider generation did not complete.', array(
                'status' => 502, 'stopReason' => $status, 'outputTokens' => $reported_usage['outputTokens'],
                'usage' => $reported_usage,
            ) );
    }
    if ( ! is_string( $reply['text'] ?? null ) || '' === trim( $reply['text'] ) ||
        strlen( $reply['text'] ) > 120000 ) {
        return new WP_Error( 'sm_generation_invalid', 'Provider returned invalid text.',
            array( 'status' => 502, 'usage' => $reported_usage ) );
    }
    return array(
        'text' => $reply['text'],
        'model' => sanitize_text_field( (string) ( $reply['model'] ?? '' ) ),
        'usage' => $reported_usage,
        'metering' => $reported ? 'provider_reported' : 'unavailable',
    );
}
function smpc_models_generate_compatible(
    string $provider, string $model, string $system, string $input,
    int $max_tokens = 1200, bool $stream = false, ?callable $on_delta = null,
    array $images = array(), string $cache_prefix = ''
) {
    $payload = smpc_generation_payload( $provider, $model, $system, $input,
        $max_tokens, $stream, $images, $cache_prefix );
    if ( is_wp_error( $payload ) ) { return $payload; }
    $reply = smpc_remote( 'POST', '/api/capabilities/ai/generate', $payload );
    if ( is_wp_error( $reply ) ) { return $reply; }
    return smpc_generation_result( $reply );
}
