<?php
defined( 'ABSPATH' ) || exit;

/**
 * Build the native Download Monitor URL for a supported legacy endpoint.
 *
 * @param string|null $request_uri Request URI to inspect. Defaults to the current request.
 * @param array|null  $query_args Query arguments to preserve. Defaults to the current GET arguments.
 * @return string Redirect URL, or an empty string when the request is not a legacy DLM URL.
 */
function eco_theme_get_legacy_download_redirect_url( $request_uri = null, $query_args = null ) {
	$request_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
	if ( ! in_array( $request_method, [ 'GET', 'HEAD' ], true ) ) {
		return '';
	}

	if ( null === $request_uri ) {
		if ( empty( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
			return '';
		}

		$request_uri = wp_unslash( $_SERVER['REQUEST_URI'] );
	}

	if ( ! is_string( $request_uri ) || '' === $request_uri ) {
		return '';
	}

	$request_path = wp_parse_url( $request_uri, PHP_URL_PATH );
	if ( ! is_string( $request_path ) ) {
		return '';
	}

	$site_home = get_option( 'home' );
	if ( ! is_string( $site_home ) || '' === $site_home ) {
		return '';
	}

	$home_path = wp_parse_url( $site_home, PHP_URL_PATH );
	$home_path = is_string( $home_path ) ? untrailingslashit( $home_path ) : '';

	if ( '' !== $home_path && 0 !== strpos( $request_path, trailingslashit( $home_path ) ) ) {
		return '';
	}

	$relative_path = ltrim( substr( $request_path, strlen( $home_path ) ), '/' );
	if ( ! preg_match( '#^(?:en/)?Download/([1-9][0-9]*)/?$#D', $relative_path, $matches ) ) {
		return '';
	}

	$download_id = absint( $matches[1] );
	if ( ! $download_id || 'dlm_download' !== get_post_type( $download_id ) ) {
		return '';
	}

	if ( null === $query_args ) {
		$query_args = wp_unslash( $_GET );
	}
	if ( ! is_array( $query_args ) ) {
		$query_args = [];
	}

	// Do not let query-string route vars replace the ID in the path or invoke attachment routing.
	$conflicting_query_vars = [
		'attachment',
		'attachment-id',
		'attachment-slug',
		'download',
		'download-id',
		'lang',
		'name',
		'p',
		'page',
		'page-id',
		'pagename',
		'post',
		'post-id',
		'post-type',
		'post-type-archive',
	];

	foreach ( array_keys( $query_args ) as $key ) {
		$normalized_key = strtolower( str_replace( '_', '-', (string) $key ) );
		if ( in_array( $normalized_key, $conflicting_query_vars, true ) ) {
			unset( $query_args[ $key ] );
		}
	}

	$redirect_path = preg_replace( '#/Download/(?=[0-9]+/?$)#D', '/download/', $request_path );
	if ( ! is_string( $redirect_path ) ) {
		return '';
	}

	$home = wp_parse_url( home_url( '/' ) );
	if ( ! is_array( $home ) || empty( $home['host'] ) || empty( $home['scheme'] ) ) {
		return '';
	}

	$scheme = strtolower( $home['scheme'] );
	if ( ! in_array( $scheme, [ 'http', 'https' ], true ) ) {
		return '';
	}

	$redirect_url = $scheme . '://' . $home['host'];
	if ( isset( $home['port'] ) ) {
		$redirect_url .= ':' . (int) $home['port'];
	}
	$redirect_url .= $redirect_path;

	return $query_args ? add_query_arg( $query_args, $redirect_url ) : $redirect_url;
}

/**
 * Redirect legacy uppercase URLs before Download Monitor and attachment handling.
 */
function eco_theme_redirect_legacy_download() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}

	$redirect_url = eco_theme_get_legacy_download_redirect_url();
	if ( ! $redirect_url || ! wp_validate_redirect( $redirect_url, '' ) ) {
		return;
	}

	if ( wp_safe_redirect( $redirect_url, 302, 'eco Legacy Download Redirect' ) ) {
		exit;
	}
}
add_action( 'parse_request', 'eco_theme_redirect_legacy_download', -1 );
