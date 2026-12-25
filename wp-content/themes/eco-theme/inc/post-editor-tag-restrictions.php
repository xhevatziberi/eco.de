<?php
/**
 * Restrict the News and Press post editors to existing tags.
 *
 * Disable the corresponding require_once in functions.php to restore normal
 * editor term creation independently of the Quick Edit restriction.
 * The taxonomy management screens and non-editor PHP term creation are unchanged.
 *
 * @package eco-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get the tag taxonomy for a supported post type.
 *
 * @return array<string, string>
 */
function eco_theme_post_editor_tag_taxonomies(): array {
	return [
		'post'  => 'post_tag',
		'press' => 'press-tag',
	];
}

/**
 * Keep the classic editor save, but remove unknown tag names before saving.
 */
function eco_theme_restrict_classic_editor_tags(): void {
	if ( 'editpost' !== ( $_POST['action'] ?? '' ) ) {
		return;
	}

	$post_id = isset( $_POST['post_ID'] ) && is_scalar( $_POST['post_ID'] )
		? absint( $_POST['post_ID'] )
		: 0;

	$nonce = isset( $_POST['_wpnonce'] ) && is_string( $_POST['_wpnonce'] )
		? wp_unslash( $_POST['_wpnonce'] )
		: '';

	// Leave invalid or unauthorized requests to the native post save handler.
	if ( ! $post_id || ! wp_verify_nonce( $nonce, 'update-post_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$taxonomies = eco_theme_post_editor_tag_taxonomies();
	$taxonomy   = $taxonomies[ get_post_type( $post_id ) ] ?? '';
	$tax_object = $taxonomy ? get_taxonomy( $taxonomy ) : false;

	if ( ! $tax_object || ! current_user_can( $tax_object->cap->assign_terms ) ) {
		return;
	}

	// Guard against term creation during this editor save, including races
	// between validation and assignment. Do not register this filter globally.
	add_filter(
		'pre_insert_term',
		static function ( $term, $insert_taxonomy ) use ( $taxonomy ) {
			if ( $taxonomy !== $insert_taxonomy || is_wp_error( $term ) ) {
				return $term;
			}

			return new WP_Error(
				'eco_post_editor_new_tag',
				__( 'Please create new tags on the Tags management screen.', 'eco-theme' )
			);
		},
		PHP_INT_MAX,
		2
	);

	if ( ! isset( $_POST['tax_input'] ) || ! is_array( $_POST['tax_input'] ) || ! array_key_exists( $taxonomy, $_POST['tax_input'] ) ) {
		return;
	}

	$terms = $_POST['tax_input'][ $taxonomy ];

	if ( is_string( $terms ) ) {
		$terms = explode( ',', str_replace( _x( ',', 'tag delimiter' ), ',', $terms ) );
	} elseif ( ! is_array( $terms ) ) {
		return;
	}

	$existing_tags = [];
	$has_unknown   = false;

	foreach ( $terms as $term ) {
		if ( ! is_string( $term ) ) {
			$has_unknown = true;
			continue;
		}

		$term = trim( $term );

		if ( '' === $term ) {
			continue;
		}

		// Keep the submitted, slashed name for WordPress's native sanitizer.
		if ( term_exists( $term, $taxonomy ) ) {
			$existing_tags[] = $term;
		} else {
			$has_unknown = true;
		}
	}

	if ( ! $has_unknown ) {
		return;
	}

	// Preserve the intended existing-tag selection and save the article's
	// other changes. Do not silently create or assign an unknown tag.
	$_POST['tax_input'][ $taxonomy ] = $existing_tags;

	add_filter(
		'redirect_post_location',
		static function ( $location, $redirect_post_id ) use ( $post_id ) {
			if ( $post_id !== (int) $redirect_post_id ) {
				return $location;
			}

			return add_query_arg( 'eco_unknown_tags', '1', $location );
		},
		10,
		2
	);
}
add_action( 'load-post.php', 'eco_theme_restrict_classic_editor_tags' );

/**
 * Explain why unknown tags were not assigned following a classic editor save.
 */
function eco_theme_post_editor_unknown_tags_notice(): void {
	if ( '1' !== ( $_GET['eco_unknown_tags'] ?? '' ) ) {
		return;
	}

	$screen     = get_current_screen();
	$taxonomies = eco_theme_post_editor_tag_taxonomies();

	if ( ! $screen || 'post' !== $screen->base || ! isset( $taxonomies[ $screen->post_type ] ) ) {
		return;
	}

	echo '<div class="notice notice-warning is-dismissible"><p>';
	echo esc_html__( 'Unknown tags were not added. Please create new tags on the Tags management screen before assigning them to a post.', 'eco-theme' );
	echo '</p></div>';
}
add_action( 'admin_notices', 'eco_theme_post_editor_unknown_tags_notice' );

/**
 * Reject term creation through the REST collection endpoints used by the
 * block editor. Searches, existing-term assignment and term updates remain
 * available through their normal routes and permissions.
 *
 * @param mixed           $response Current REST response.
 * @param array           $handler  Matched route handler.
 * @param WP_REST_Request $request  REST request.
 * @return mixed
 */
function eco_theme_restrict_rest_tag_creation( $response, $handler, $request ) {
	if ( null !== $response || 'POST' !== $request->get_method() ) {
		return $response;
	}

	$route = untrailingslashit( $request->get_route() );

	foreach ( eco_theme_post_editor_tag_taxonomies() as $taxonomy ) {
		$collection_route = rest_get_route_for_taxonomy_items( $taxonomy );

		if ( ! $collection_route || 0 !== strcasecmp( $route, untrailingslashit( $collection_route ) ) ) {
			continue;
		}

		return new WP_Error(
			'eco_post_editor_new_tag',
			__( 'Please select an existing tag. Create new tags on the Tags management screen.', 'eco-theme' ),
			[ 'status' => 403 ]
		);
	}

	return $response;
}
add_filter( 'rest_request_before_callbacks', 'eco_theme_restrict_rest_tag_creation', 10, 3 );
