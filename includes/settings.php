<?php
/**
 * Settings → SiteOracle: the API key, plus any fields the plugin adds to the `siteoracle` page.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_options_page(
		__( 'SiteOracle', 'siteoracle' ),
		__( 'SiteOracle', 'siteoracle' ),
		'manage_options',
		'siteoracle',
		'siteoracle_render_settings'
	);
} );

add_action( 'admin_init', function () {
	register_setting( 'siteoracle', 'siteoracle_api_key', array(
		'type'              => 'string',
		'sanitize_callback' => function ( $value ) {
			$value = trim( sanitize_text_field( (string) $value ) );
			// An empty box keeps the saved key, so the masked field never wipes it.
			return '' === $value ? (string) get_option( 'siteoracle_api_key', '' ) : $value;
		},
		'show_in_rest'      => false,
	) );

	add_settings_section( 'siteoracle_api', __( 'Anthropic API', 'siteoracle' ), function () {
		echo '<p>' . esc_html__( 'Requests go straight from this site to the Anthropic API. Create a key in the Claude Console, under API keys.', 'siteoracle' ) . '</p>';
	}, 'siteoracle' );

	add_settings_field( 'siteoracle_api_key', __( 'API key', 'siteoracle' ), function () {
		if ( defined( 'ANTHROPIC_API_KEY' ) && ANTHROPIC_API_KEY ) {
			echo '<p>' . esc_html__( 'Using the ANTHROPIC_API_KEY constant from wp-config.php.', 'siteoracle' ) . '</p>';
			return;
		}
		$saved = '' !== (string) get_option( 'siteoracle_api_key', '' );
		printf(
			'<input type="password" name="siteoracle_api_key" value="" class="regular-text" autocomplete="off" placeholder="%s">',
			esc_attr( $saved ? __( 'Saved. Enter a new key to replace it.', 'siteoracle' ) : 'sk-ant-...' )
		);
		echo '<p class="description">' . esc_html__( 'Tip: define ANTHROPIC_API_KEY in wp-config.php instead, to keep the key out of the database.', 'siteoracle' ) . '</p>';
	}, 'siteoracle', 'siteoracle_api' );
} );

// Keep the key out of the autoloaded options.
add_action( 'add_option_siteoracle_api_key', function () {
	wp_set_option_autoload( 'siteoracle_api_key', false );
} );

function siteoracle_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'SiteOracle', 'siteoracle' ); ?></h1>
		<form method="post" action="options.php">
			<?php
			settings_fields( 'siteoracle' );
			do_settings_sections( 'siteoracle' );
			submit_button();
			?>
		</form>
	</div>
	<?php
}
