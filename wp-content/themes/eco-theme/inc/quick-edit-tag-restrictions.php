<?php
/**
 * Restrict Quick Edit on News and Press to existing tags.
 *
 * Disable the corresponding require_once in functions.php to restore the
 * default WordPress behavior. The taxonomy management screens are unaffected.
 *
 * @package eco-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validate tag names before WordPress processes the Quick Edit AJAX save.
 */
function eco_theme_restrict_quick_edit_tags(): void {
	$post_id = isset( $_POST['post_ID'] ) && is_scalar( $_POST['post_ID'] )
		? absint( $_POST['post_ID'] )
		: 0;

	// Leave invalid or unauthorized requests to the native Quick Edit handler.
	if ( ! $post_id || ! check_ajax_referer( 'inlineeditnonce', '_inline_edit', false ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$taxonomies = [
		'post'  => 'post_tag',
		'press' => 'press-tag',
	];

	$post_type = get_post_type( $post_id );
	$taxonomy  = $taxonomies[ $post_type ] ?? '';

	if ( ! $taxonomy ) {
		return;
	}

	$tax_object = get_taxonomy( $taxonomy );

	if ( ! $tax_object || ! current_user_can( $tax_object->cap->assign_terms ) ) {
		return;
	}

	$message = __( 'Quick Edit only accepts existing tags. Please create new tags on the Tags screen.', 'eco-theme' );

	// Also prevent insertion if a tag disappears between validation and saving.
	// This filter is registered only for the authorized Quick Edit request.
	add_filter(
		'pre_insert_term',
		static function ( $term, $insert_taxonomy ) use ( $taxonomy, $message ) {
			if ( $taxonomy !== $insert_taxonomy || is_wp_error( $term ) ) {
				return $term;
			}

			return new WP_Error( 'eco_quick_edit_new_tag', $message );
		},
		PHP_INT_MAX,
		2
	);

	if ( ! isset( $_POST['tax_input'] ) || ! is_array( $_POST['tax_input'] ) || ! array_key_exists( $taxonomy, $_POST['tax_input'] ) ) {
		return;
	}

	$terms = $_POST['tax_input'][ $taxonomy ];

	// Use WordPress's localized tag delimiter. An empty value may remove tags.
	if ( ! is_array( $terms ) ) {
		if ( ! is_string( $terms ) ) {
			wp_die( esc_html( $message ), '', [ 'response' => 200 ] );
		}

		$terms = explode( ',', str_replace( _x( ',', 'tag delimiter' ), ',', $terms ) );
	}

	$unknown_tags = [];

	foreach ( $terms as $term ) {
		if ( ! is_string( $term ) ) {
			wp_die( esc_html( $message ), '', [ 'response' => 200 ] );
		}

		$term = trim( $term );

		// term_exists() handles slashed input and checks both slug and name.
		if ( '' !== $term && ! term_exists( $term, $taxonomy ) ) {
			$unknown_tags[] = wp_unslash( $term );
		}
	}

	if ( $unknown_tags ) {
		// Quick Edit displays a non-row AJAX response as an inline error.
		wp_die(
			esc_html(
				sprintf(
					/* translators: %s: Comma-separated unknown tag names. */
					__( 'Quick Edit only accepts existing tags. Unknown tags: %s. Please create new tags on the Tags screen.', 'eco-theme' ),
					implode( ', ', array_unique( $unknown_tags ) )
				)
			),
			'',
			[ 'response' => 200 ]
		);
	}
}
add_action( 'wp_ajax_inline-save', 'eco_theme_restrict_quick_edit_tags', 0 );
