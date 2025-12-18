<?php
/**
 * Settings → SiteOracle: what to search, limits and wording.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_init', function () {
	register_setting( 'siteoracle', 'siteoracle_post_types', array(
		'type'              => 'array',
		'default'           => array( 'page', 'post' ),
		'sanitize_callback' => function ( $v ) {
			$public = get_post_types( array( 'public' => true ) );
			$v      = array_values( array_intersect( array_map( 'sanitize_key', (array) $v ), $public ) );
			return $v ? $v : array( 'page' );
		},
	) );
	register_setting( 'siteoracle', 'siteoracle_always', array(
		'type'              => 'string',
		'sanitize_callback' => function ( $v ) {
			return implode( ',', array_slice( array_filter( array_map( 'absint', explode( ',', (string) $v ) ) ), 0, 3 ) );
		},
	) );
	register_setting( 'siteoracle', 'siteoracle_hourly_limit', array(
		'type'              => 'integer',
		'default'           => 10,
		'sanitize_callback' => 'absint',
	) );
	register_setting( 'siteoracle', 'siteoracle_fallback', array(
		'type'              => 'string',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	register_setting( 'siteoracle', 'siteoracle_extra', array(
		'type'              => 'string',
		'sanitize_callback' => 'sanitize_textarea_field',
	) );

	add_settings_section( 'siteoracle_main', __( 'Answers', 'siteoracle' ), function () {
		echo '<p>' . esc_html__( 'Add the question box to any page or post with the shortcode', 'siteoracle' ) . ' <code>[siteoracle]</code>.</p>';
	}, 'siteoracle' );

	add_settings_field( 'siteoracle_post_types', __( 'Search in', 'siteoracle' ), function () {
		$current = (array) get_option( 'siteoracle_post_types', array( 'page', 'post' ) );
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			printf(
				'<label style="margin-right:14px"><input type="checkbox" name="siteoracle_post_types[]" value="%s" %s> %s</label>',
				esc_attr( $type->name ),
				checked( in_array( $type->name, $current, true ), true, false ),
				esc_html( $type->labels->name )
			);
		}
	}, 'siteoracle', 'siteoracle_main' );

	add_settings_field( 'siteoracle_always', __( 'Always include', 'siteoracle' ), function () {
		printf( '<input type="text" name="siteoracle_always" value="%s" class="regular-text" placeholder="12, 40">', esc_attr( get_option( 'siteoracle_always', '' ) ) );
		echo '<p class="description">' . esc_html__( 'Up to 3 page IDs sent with every question, such as your FAQ or shipping page.', 'siteoracle' ) . '</p>';
	}, 'siteoracle', 'siteoracle_main' );

	add_settings_field( 'siteoracle_hourly_limit', __( 'Questions per visitor', 'siteoracle' ), function () {
		printf( '<input type="number" min="0" name="siteoracle_hourly_limit" value="%d" class="small-text"> %s', (int) get_option( 'siteoracle_hourly_limit', 10 ), esc_html__( 'per hour (0 = no limit)', 'siteoracle' ) );
	}, 'siteoracle', 'siteoracle_main' );

	add_settings_field( 'siteoracle_fallback', __( 'When nothing matches', 'siteoracle' ), function () {
		printf(
			'<input type="text" name="siteoracle_fallback" value="%s" class="large-text" placeholder="%s">',
			esc_attr( get_option( 'siteoracle_fallback', '' ) ),
			esc_attr__( "I couldn't find that on this site. Please get in touch and we'll help.", 'siteoracle' )
		);
	}, 'siteoracle', 'siteoracle_main' );

	add_settings_field( 'siteoracle_extra', __( 'Extra instructions', 'siteoracle' ), function () {
		printf(
			'<textarea name="siteoracle_extra" rows="3" class="large-text" placeholder="%s">%s</textarea>',
			esc_attr__( 'e.g. Point people to the Contact page for bookings.', 'siteoracle' ),
			esc_textarea( get_option( 'siteoracle_extra', '' ) )
		);
	}, 'siteoracle', 'siteoracle_main' );
} );

// Settings changes affect answers, so start the cache fresh.
add_action( 'update_option_siteoracle_extra', 'siteoracle_bump_cache' );
add_action( 'update_option_siteoracle_always', 'siteoracle_bump_cache' );
add_action( 'update_option_siteoracle_post_types', 'siteoracle_bump_cache' );
function siteoracle_bump_cache() {
	update_option( 'siteoracle_cache_ver', (int) get_option( 'siteoracle_cache_ver', 1 ) + 1, false );
}
