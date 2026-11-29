<?php
/** Transport-only SSE consumer. No application roles or Gutenberg decisions. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
function smpc_generation_stream( array $payload, ?callable $on_delta = null ) {
    if ( ! function_exists( 'curl_init' ) ) {
        return new WP_Error( 'sm_stream_unavailable', 'PHP cURL is required.' );
    }
    $origin = smpc_origin();
    $key = (string) get_option( 'smpc_api_key', '' );
    if ( ! $origin || strlen( $key ) < 24 ) {
        return new WP_Error( 'sm_generation_transport', 'Backend is not configured.' );
    }
    $handle = curl_init( $origin . '/api/capabilities/ai/generate-stream' );
    if ( false === $handle ) { return new WP_Error( 'sm_generation_transport', 'Streaming transport unavailable.' ); }
    $pending = '';
    $bytes = 0;
    $deltas = 0;
    $result = null;
    $error = '';
    $complete = false;
    $process = static function ( string $frame ) use ( &$result, &$error, &$complete, &$deltas, $on_delta ): void {
        $data_lines = array();
        foreach ( preg_split( '/\r?\n/', $frame ) as $line ) {
            if ( str_starts_with( $line, 'data:' ) ) { $data_lines[] = ltrim( substr( $line, 5 ), ' ' ); }
        }
        if ( ! $data_lines ) { return; }
        $event = json_decode( implode( "\n", $data_lines ), true );
        if ( ! is_array( $event ) ) { return; }
        if ( 'delta' === ( $event['type'] ?? null ) && is_string( $event['text'] ?? null ) ) {
            if ( $complete ) { $error = 'invalid_stream_order'; return; }
            $deltas += strlen( $event['text'] );
            if ( $deltas > 120000 ) { $error = 'stream_oversize'; return; }
            if ( $on_delta ) { $on_delta( $event['text'] ); }
        } elseif ( 'final' === ( $event['type'] ?? null ) && is_array( $event['result'] ?? null ) ) {
            if ( $complete ) { $error = 'invalid_stream_order'; return; }
            $complete = true;
            $result = $event['result'];
        } elseif ( 'error' === ( $event['type'] ?? null ) ) {
            $error = 'provider_stream_failed';
        }
    };
    $writer = static function ( $curl, string $chunk ) use ( &$pending, &$bytes, &$error, $process ): int {
        $length = strlen( $chunk );
        $bytes += $length;
        if ( $bytes > 1000000 ) { $error = 'stream_oversize'; return 0; }
        $pending .= str_replace( "\r\n", "\n", $chunk );
        if ( strlen( $pending ) > 65536 ) { $error = 'stream_frame_oversize'; return 0; }
        while ( false !== ( $end = strpos( $pending, "\n\n" ) ) ) {
            $frame = substr( $pending, 0, $end );
            $pending = substr( $pending, $end + 2 );
            $process( $frame );
            if ( '' !== $error ) { return 0; }
        }
        return $length;
    };
    $ready = curl_setopt_array( $handle, array(
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => wp_json_encode( array_merge( $payload, array( 'stream' => true ) ) ),
        CURLOPT_HTTPHEADER => array( 'X-Consumer-Key: ' . $key, 'X-Request-Id: ' . wp_generate_uuid4(), 'Content-Type: application/json', 'Accept: text/event-stream' ),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_WRITEFUNCTION => $writer,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 250,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ) );
    if ( ! $ready ) { curl_close( $handle ); return new WP_Error( 'sm_stream_unavailable', 'Cannot configure transport.' ); }
    if ( ! $on_delta ) { ob_start(); }
    try { $ok = curl_exec( $handle ); }
    finally { if ( ! $on_delta ) { ob_end_clean(); } }
    $status = (int) curl_getinfo( $handle, CURLINFO_HTTP_CODE );
    curl_close( $handle );
    if ( false === $ok || '' !== $error || 200 !== $status || ! $complete || ! is_array( $result ) ) {
        return new WP_Error( 'sm_generation_transport', 'Streaming request failed or ended without a final result.',
            array( 'status' => 502, 'streamError' => $error ) );
    }
    return smpc_generation_result( $result );
}
