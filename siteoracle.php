<?php
/**
 * Plugin Name:       SiteOracle – AI Answers from Your Own Pages
 * Description:       A question box for your visitors. Claude answers from your own pages and posts only, and links the pages it used. Add it with the [siteoracle] shortcode.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Kazim Ali
 * License:           GPL-2.0-or-later
 * Text Domain:       siteoracle
 */

defined( 'ABSPATH' ) || exit;

define( 'SITEORACLE_VERSION', '1.0.0' );

require_once __DIR__ . '/includes/claude.php';
require_once __DIR__ . '/includes/answer.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/settings.php';
	require_once __DIR__ . '/includes/admin.php';
}

add_shortcode( 'siteoracle', function ( $atts ) {
	$atts = shortcode_atts( array(
		'title'       => __( 'Ask a question', 'siteoracle' ),
		'placeholder' => __( 'e.g. Do you ship to Canada?', 'siteoracle' ),
	), $atts, 'siteoracle' );

	wp_enqueue_style( 'siteoracle', plugins_url( 'assets/answers.css', __FILE__ ), array(), SITEORACLE_VERSION );
	wp_enqueue_script( 'siteoracle', plugins_url( 'assets/answers.js', __FILE__ ), array(), SITEORACLE_VERSION, true );
	wp_localize_script( 'siteoracle', 'SITEORACLE', array(
		'url'   => esc_url_raw( rest_url( 'siteoracle/v1/ask' ) ),
		'i18n'  => array(
			'thinking' => __( 'Looking through the site…', 'siteoracle' ),
			'sources'  => __( 'From these pages:', 'siteoracle' ),
			'error'    => __( 'Sorry, something went wrong. Please try again.', 'siteoracle' ),
		),
	) );

	$uid = wp_unique_id( 'siteoracle-q-' );
	ob_start();
	?>
	<div class="siteoracle">
		<form class="siteoracle-form">
			<label class="siteoracle-title" for="<?php echo esc_attr( $uid ); ?>"><?php echo esc_html( $atts['title'] ); ?></label>
			<div class="siteoracle-row">
				<input type="text" class="siteoracle-q" id="<?php echo esc_attr( $uid ); ?>" maxlength="300" required placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>">
				<button type="submit"><?php esc_html_e( 'Ask', 'siteoracle' ); ?></button>
			</div>
		</form>
		<div class="siteoracle-out" aria-live="polite"></div>
	</div>
	<?php
	return ob_get_clean();
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'siteoracle/v1', '/ask', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'args'                => array(
			'question' => array(
				'type'              => 'string',
				'required'          => true,
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => function ( $v ) {
					return is_string( $v ) && '' !== trim( $v ) && mb_strlen( $v ) <= 300;
				},
			),
		),
		'callback'            => 'siteoracle_rest_ask',
	) );
} );

function siteoracle_rest_ask( WP_REST_Request $req ) {
	$question = trim( $req->get_param( 'question' ) );

	// Each visitor gets a limited number of questions per hour, to keep API costs in check.
	$limit = (int) get_option( 'siteoracle_hourly_limit', 10 );
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key   = 'siteoracle_rl_' . md5( $ip . wp_salt( 'nonce' ) );
	$used  = (int) get_transient( $key );
	if ( $limit > 0 && $used >= $limit ) {
		return new WP_Error( 'siteoracle_limit', __( "You've asked a lot of questions. Please try again in an hour.", 'siteoracle' ), array( 'status' => 429 ) );
	}
	set_transient( $key, $used + 1, HOUR_IN_SECONDS );

	$out = siteoracle_answer( $question );
	if ( is_wp_error( $out ) ) {
		// Don't show API details to visitors.
		return new WP_Error( 'siteoracle_failed', __( 'Sorry, something went wrong. Please try again.', 'siteoracle' ), array( 'status' => 502 ) );
	}
	return rest_ensure_response( $out );
}
