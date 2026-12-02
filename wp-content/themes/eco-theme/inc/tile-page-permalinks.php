<?php
/**
 * Public Page permalinks under a selected Tile breadcrumb parent.
 *
 * The actual WordPress Page, its post type, native parent and SCF content
 * remain unchanged. Use the existing hierarchical Tile rewrite rules and
 * resolve an exact virtual Page path before WordPress runs its main query.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolve a single SCF Post Object ID in the language of the owning post.
 *
 * Read the stored ID, rather than a value translated in the current request
 * language: sitemap generation and admin requests can link to other languages.
 */
function eco_theme_tile_page_relationship_id( int $post_id, string $field, string $type, $language = null ): int {
	$value = get_post_meta( $post_id, $field, true );

	if ( ! is_numeric( $value ) ) {
		return 0;
	}

	$id = absint( $value );

	if ( ! $id || get_post_type( $id ) !== $type ) {
		return 0;
	}

	if ( $language ) {
		$id = absint( apply_filters( 'wpml_object_id', $id, $type, false, $language ) );
	}

	return $id;
}

/**
 * Find the published Tile selected as the Page's breadcrumb parent.
 */
function eco_theme_tile_page_parent_id( $page ): int {
	if ( ! $page instanceof WP_Post || 'page' !== $page->post_type || 'publish' !== $page->post_status || ! $page->post_name ) {
		return 0;
	}

	// Never move WordPress's designated front page or posts page.
	foreach ( [ 'page_on_front', 'page_for_posts' ] as $option ) {
		$special_id = absint( get_option( $option ) );

		if ( $special_id ) {
			$special_id = absint( apply_filters( 'wpml_object_id', $special_id, 'page', true, eco_theme_tile_page_language( $page ) ) );

			if ( $special_id === (int) $page->ID ) {
				return 0;
			}
		}
	}

	// Do not shadow rewrite endpoints or numeric pagination paths.
	if ( preg_match( '/^(?:[0-9]+|feed|rdf|rss|rss2|atom|embed|trackback|attachment|page|comment-page-[0-9]+|download|download-id)$/i', $page->post_name ) ) {
		return 0;
	}

	$id = eco_theme_tile_page_relationship_id( (int) $page->ID, 'breadcrumb_parent', 'tile', eco_theme_tile_page_language( $page ) );
	$parent = $id ? get_post( $id ) : null;

	return $parent && 'publish' === $parent->post_status && 'tile' === $parent->post_type ? $id : 0;
}

function eco_theme_tile_page_language( $post ) {
	return apply_filters( 'wpml_element_language_code', null, [
		'element_id'   => (int) $post->ID,
		'element_type' => $post->post_type,
	] );
}

/**
 * Look up exact slugs across languages. The caller verifies the language
 * and parent explicitly, so an unrelated translated slug cannot take over.
 */
function eco_theme_tile_page_slug_posts( string $slug, string $type, array $args = [] ): array {
	return get_posts( array_merge( [
		'post_type'              => $type,
		'post_status'            => 'publish',
		'post_name__in'          => [ $slug ],
		'posts_per_page'         => -1,
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		'suppress_filters'      => true,
		'update_post_meta_cache' => true,
		'update_post_term_cache' => false,
	], $args ) );
}

/**
 * Return the virtual Page URL, or an empty string if it is not safe to use.
 */
function eco_theme_get_tile_page_permalink( int $page_id ): string {
	if ( ! get_option( 'permalink_structure' ) ) {
		return '';
	}

	$page      = get_post( $page_id );
	$parent_id = eco_theme_tile_page_parent_id( $page );

	if ( ! $parent_id ) {
		return '';
	}

	$language = eco_theme_tile_page_language( $page );

	// Two published Pages must never claim the same virtual URL.
	foreach ( eco_theme_tile_page_slug_posts( $page->post_name, 'page', [ 'meta_key' => 'breadcrumb_parent' ] ) as $other ) {
		if ( (int) $other->ID !== $page_id && eco_theme_tile_page_language( $other ) === $language && eco_theme_tile_page_parent_id( $other ) === $parent_id ) {
			return '';
		}
	}

	// A real child Tile owns its URL unless it explicitly links to this Page.
	// This exception lets the Page replace that Tile's redirect without a loop.
	$tiles = eco_theme_tile_page_slug_posts( $page->post_name, 'tile', [
		'post_parent' => $parent_id,
		'post_status' => [ 'publish', 'private', 'draft', 'pending', 'future' ],
	] );

	foreach ( $tiles as $tile ) {
		if ( 'publish' !== $tile->post_status || eco_theme_tile_page_relationship_id( (int) $tile->ID, 'internal_page', 'page', $language ) !== $page_id ) {
			return '';
		}
	}

	// Use the native Tile permalink, not its configured link destination.
	// This inherits the WPML CPT base slug and all native Tile ancestors.
	$tile_url = get_permalink( $parent_id );

	if ( ! is_string( $tile_url ) || ! wp_parse_url( $tile_url, PHP_URL_HOST ) || ! trim( (string) wp_parse_url( $tile_url, PHP_URL_PATH ), '/' ) ) {
		return '';
	}

	$parts = explode( '?', $tile_url, 2 );
	$url   = user_trailingslashit( untrailingslashit( $parts[0] ) . '/' . $page->post_name, 'page' );

	// Preserve WPML's language argument if the site uses query-string URLs.
	if ( isset( $parts[1] ) ) {
		$url .= '?' . $parts[1];
	}

	return $url;
}

/**
 * Generate links for the actual Page, including menu and language links.
 */
function eco_theme_tile_page_link( $link, $post_id, $sample = false ) {
	if ( $sample ) {
		return $link;
	}

	return eco_theme_get_tile_page_permalink( (int) $post_id ) ?: $link;
}
add_filter( 'page_link', 'eco_theme_tile_page_link', 100, 3 );

function eco_theme_tile_page_path( string $url ): string {
	return trim( rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) ), '/' );
}

/**
 * Resolve virtual Page URLs in the native Tile rewrite namespace.
 *
 * Match the complete generated URL, never just the last slug. Only change
 * the main query for a uniquely resolved, published Page.
 */
function eco_theme_resolve_tile_page_request( $wp ): void {
	if ( is_admin() || empty( $wp->query_vars['tile'] ) || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$q = $wp->query_vars;

	foreach ( [ 'attachment', 'attachment_id', 'feed', 'embed', 'tb', 'paged', 'cpage' ] as $endpoint ) {
		if ( ! empty( $q[ $endpoint ] ) ) {
			return;
		}
	}

	$requested_path = eco_theme_tile_page_path( wp_unslash( $_SERVER['REQUEST_URI'] ) );
	$match_path     = $requested_path;
	$page_number    = absint( $q['page'] ?? 0 );

	if ( $page_number > 1 ) {
		$suffix = '/' . $page_number;
		if ( substr( $match_path, -strlen( $suffix ) ) !== $suffix ) {
			return;
		}
		$match_path = substr( $match_path, 0, -strlen( $suffix ) );
	}

	$slug = sanitize_title_for_query( basename( $match_path ) );

	if ( ! $slug ) {
		return;
	}

	$current_language = apply_filters( 'wpml_current_language', null );
	$matches          = [];

	foreach ( eco_theme_tile_page_slug_posts( $slug, 'page', [ 'meta_key' => 'breadcrumb_parent' ] ) as $page ) {
		$language = eco_theme_tile_page_language( $page );

		if ( $current_language && $language && $current_language !== $language ) {
			continue;
		}

		$url = eco_theme_get_tile_page_permalink( (int) $page->ID );

		if ( $url && eco_theme_tile_page_path( $url ) === $match_path ) {
			$matches[] = (int) $page->ID;
		}
	}

	if ( count( $matches ) !== 1 ) {
		return;
	}

	// Do not hijack an explicit query for a different object.
	foreach ( [ 'p', 'page_id' ] as $id_var ) {
		if ( ! empty( $q[ $id_var ] ) && absint( $q[ $id_var ] ) !== $matches[0] ) {
			return;
		}
	}

	unset( $q['tile'], $q['name'], $q['pagename'], $q['p'], $q['error'] );
	$q['post_type'] = 'page';
	$q['page_id']   = $matches[0];

	$wp->query_vars = $q;
}
add_action( 'parse_request', 'eco_theme_resolve_tile_page_request', 99 );

/**
 * Redirect the old native Page URL to the current virtual URL.
 * Keep tracking parameters but not stale routing/language parameters.
 */
function eco_theme_redirect_tile_page_permalink(): void {
	if ( ! is_page() || is_preview() || is_customize_preview() || is_feed() || is_embed() || is_trackback() || is_paged() || get_query_var( 'cpage' ) || get_query_var( 'page' ) > 1 || isset( $_GET['elementor-preview'] ) ) {
		return;
	}

	if ( ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', [ 'GET', 'HEAD' ], true ) || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$url = eco_theme_get_tile_page_permalink( (int) get_queried_object_id() );

	if ( ! $url || eco_theme_tile_page_path( $url ) === eco_theme_tile_page_path( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) {
		return;
	}

	$query = wp_unslash( $_GET );

	foreach ( [ 'p', 'page_id', 'name', 'pagename', 'post_type', 'tile', 'lang' ] as $key ) {
		unset( $query[ $key ] );
	}

	$url = $query ? add_query_arg( $query, $url ) : $url;

	if ( wp_validate_redirect( $url, '' ) && wp_safe_redirect( $url, 301, 'eco Tile Page Permalink' ) ) {
		exit;
	}
}
add_action( 'template_redirect', 'eco_theme_redirect_tile_page_permalink', 2 );

/**
 * Yoast indexables may still contain the old Page URL after deployment.
 * Respect an explicit custom canonical and preserve excluded/noindex pages.
 */
function eco_theme_tile_page_canonical( $url ) {
	if ( ! $url || ! is_page() || get_query_var( 'page' ) > 1 || get_query_var( 'cpage' ) ) {
		return $url;
	}

	$id = (int) get_queried_object_id();

	if ( get_post_meta( $id, '_yoast_wpseo_canonical', true ) ) {
		return $url;
	}

	return eco_theme_get_tile_page_permalink( $id ) ?: $url;
}
add_filter( 'wpseo_canonical', 'eco_theme_tile_page_canonical', 99 );
add_filter( 'wpseo_opengraph_url', 'eco_theme_tile_page_canonical', 99 );

/**
 * Avoid duplicate sitemap entries when a Tile and its Internal Page share
 * the same URL. The normal Page entry uses the page_link filter.
 */
function eco_theme_tile_page_sitemap_entry( $entry, $type, $post ) {
	if ( ! $entry || ! $post instanceof WP_Post || 'tile' !== $post->post_type ) {
		return $entry;
	}

	$page_id = eco_theme_tile_page_relationship_id( (int) $post->ID, 'internal_page', 'page', eco_theme_tile_page_language( $post ) );
	$url     = $page_id ? eco_theme_get_tile_page_permalink( $page_id ) : '';

	if ( $url && untrailingslashit( $url ) === untrailingslashit( get_permalink( $post ) ) ) {
		return false;
	}

	return $entry;
}
add_filter( 'wpseo_sitemap_entry', 'eco_theme_tile_page_sitemap_entry', 99, 3 );
