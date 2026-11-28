<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', function () {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ! is_singular( 'tile' ) ) {
		return;
	}

	$post_id = (int) get_queried_object_id();

	if ( ! $post_id ) {
		return;
	}

	$link = eco_theme_get_tile_redirect_url( $post_id );

	// Also guard against alternate URLs which resolve to this same Tile.
	if ( $link && (int) url_to_postid( $link ) !== $post_id ) {
		wp_redirect( $link, 302, 'eco Tile Redirect' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	if ( ! eco_theme_is_tile_page_disabled( $post_id ) ) {
		return;
	}

	global $wp_query;

	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();

	$template = get_404_template();

	if ( ! empty( $template ) && file_exists( $template ) ) {
		include $template;
		exit;
	}

	// Fallback if the theme has no 404.php.
	wp_die(
		esc_html__( 'This page is not available.', 'eco-theme' ),
		esc_html__( 'Page not found', 'eco-theme' ),
		[ 'response' => 404 ]
	);
}, 1 );
