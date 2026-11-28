<?php
/**
 * Shared Tile destination resolution.
 *
 * A valid Internal Page takes precedence over an Outside Link.
 * Disable Tile Page suppresses only the Tile's own page.
 */

defined( 'ABSPATH' ) || exit;

function eco_theme_get_tile_field( string $field, int $tile_id ) {
	if ( function_exists( 'get_field' ) ) {
		return get_field( $field, $tile_id );
	}

	return get_post_meta( $tile_id, $field, true );
}

/**
 * Resolve the selected Page in the current WPML language.
 */
function eco_theme_get_tile_internal_page_id( int $tile_id ): int {
	$value = eco_theme_get_tile_field( 'internal_page', $tile_id );

	if ( ! $value instanceof WP_Post && ! is_numeric( $value ) && ! ( is_array( $value ) && ! empty( $value['ID'] ) ) ) {
		return 0;
	}

	$page_id = eco_theme_normalize_post_object_id( $value );

	if ( ! $page_id || 'page' !== get_post_type( $page_id ) ) {
		return 0;
	}

	$translated_id = eco_theme_get_translated_post_id( $page_id );

	foreach ( array_unique( [ $translated_id, $page_id ] ) as $candidate_id ) {
		$page = get_post( $candidate_id );

		if ( $page && 'page' === $page->post_type && 'publish' === $page->post_status ) {
			return (int) $page->ID;
		}
	}

	return 0;
}

function eco_theme_is_tile_page_disabled( int $tile_id ): bool {
	return (bool) eco_theme_get_tile_field( 'disable_tile_page', $tile_id );
}

/**
 * Return an explicitly configured redirect, or an empty string.
 * The Tile's own permalink is not a redirect destination.
 */
function eco_theme_get_tile_redirect_url( int $tile_id ): string {
	if ( ! $tile_id || 'tile' !== get_post_type( $tile_id ) ) {
		return '';
	}

	$page_id = eco_theme_get_tile_internal_page_id( $tile_id );

	if ( $page_id ) {
		$url = get_permalink( $page_id );

		if ( $url ) {
			return $url;
		}
	}

	$link = eco_theme_get_tile_field( 'link', $tile_id );

	if ( is_array( $link ) ) {
		$link = $link['url'] ?? '';
	}

	if ( ! is_string( $link ) || '' === trim( $link ) ) {
		return '';
	}

	$link = esc_url_raw( trim( $link ), [ 'http', 'https' ] );
	$scheme = wp_parse_url( $link, PHP_URL_SCHEME );
	$host = wp_parse_url( $link, PHP_URL_HOST );

	if ( ! $host || ! in_array( strtolower( (string) $scheme ), [ 'http', 'https' ], true ) ) {
		return '';
	}

	$current_url = get_permalink( $tile_id );

	if ( $current_url && untrailingslashit( $current_url ) === untrailingslashit( $link ) ) {
		return '';
	}

	return $link;
}

/**
 * Resolve the clickable destination used by Tile cards and breadcrumbs.
 */
function eco_theme_get_tile_destination_url( int $tile_id ): string {
	if ( ! $tile_id || 'tile' !== get_post_type( $tile_id ) ) {
		return '';
	}

	$redirect = eco_theme_get_tile_redirect_url( $tile_id );

	if ( $redirect ) {
		return $redirect;
	}

	return eco_theme_is_tile_page_disabled( $tile_id ) ? '' : ( get_permalink( $tile_id ) ?: '' );
}
