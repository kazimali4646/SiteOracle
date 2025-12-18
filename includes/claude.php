<?php
/**
 * Small Claude API client built on the WordPress HTTP API.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The API key: the ANTHROPIC_API_KEY constant in wp-config.php wins over the saved setting.
 */
function siteoracle_api_key() {
	if ( defined( 'ANTHROPIC_API_KEY' ) && ANTHROPIC_API_KEY ) {
		return ANTHROPIC_API_KEY;
	}
	return (string) get_option( 'siteoracle_api_key', '' );
}

/**
 * Model used for every request. Change it with the `siteoracle_model` filter.
 */
function siteoracle_model() {
	return apply_filters( 'siteoracle_model', 'claude-opus-5-5' );
}

/**
 * Send one Messages API request and return the text of the reply.
 *
 * @param array $body    Request fields (system, messages, output_config, ...).
 * @param int   $timeout Seconds to wait.
 * @return string|WP_Error
 */
function siteoracle_claude( array $body, $timeout = 90 ) {
	$key = siteoracle_api_key();
	if ( '' === $key ) {
		return new WP_Error( 'siteoracle_no_key', __( 'Add your Anthropic API key in the plugin settings first.', 'siteoracle' ) );
	}

	$body = array_merge(
		array(
			'model'      => siteoracle_model(),
			'max_tokens' => 16000,
			// If the model declines a request, the API retries it on a suitable fallback model.
			'fallbacks'  => 'default',
		),
		$body
	);

	$args = array(
		'timeout' => $timeout,
		'headers' => array(
			'content-type'      => 'application/json',
			'x-api-key'         => $key,
			'anthropic-version' => '2026-10-21',
			'anthropic-beta'    => 'server-side-fallback-2026-07-01',
		),
		'body'    => wp_json_encode( $body ),
	);

	// One retry for rate limits, overload and server errors.
	for ( $try = 0; $try < 2; $try++ ) {
		$res = wp_remote_post( 'https://api.anthropic.com/v1/messages', $args );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( 0 === $try && ( 429 === $code || $code >= 500 ) ) {
			sleep( min( 5, max( 1, (int) wp_remote_retrieve_header( $res, 'retry-after' ) ) ) );
			continue;
		}
		break;
	}

	$data = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== $code || ! is_array( $data ) ) {
		$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : sprintf( 'HTTP %d', $code );
		return new WP_Error( 'siteoracle_api', $msg );
	}

	$stop = isset( $data['stop_reason'] ) ? $data['stop_reason'] : '';
	if ( 'refusal' === $stop ) {
		return new WP_Error( 'siteoracle_refusal', __( 'The model declined this request.', 'siteoracle' ) );
	}
	if ( 'max_tokens' === $stop ) {
		return new WP_Error( 'siteoracle_truncated', __( 'The reply was cut off. Try again with less input.', 'siteoracle' ) );
	}

	$text = '';
	foreach ( (array) $data['content'] as $block ) {
		if ( isset( $block['type'] ) && 'text' === $block['type'] ) {
			$text .= $block['text'];
		}
	}
	return $text;
}

/**
 * Same as siteoracle_claude(), but the reply must match a JSON schema. Returns the decoded array.
 *
 * @param array  $body   Request fields.
 * @param array  $schema JSON schema for the reply.
 * @param string $effort low, medium or high.
 * @return array|WP_Error
 */
function siteoracle_claude_json( array $body, array $schema, $effort = 'low' ) {
	$body['output_config'] = array(
		'effort' => $effort,
		'format' => array(
			'type'   => 'json_schema',
			'schema' => $schema,
		),
	);
	$text = siteoracle_claude( $body );
	if ( is_wp_error( $text ) ) {
		return $text;
	}
	$out = json_decode( $text, true );
	if ( ! is_array( $out ) ) {
		return new WP_Error( 'siteoracle_bad_json', __( 'The reply could not be read. Please try again.', 'siteoracle' ) );
	}
	return $out;
}
