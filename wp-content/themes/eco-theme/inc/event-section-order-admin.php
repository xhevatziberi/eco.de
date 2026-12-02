<?php
/**
 * Enhance the SCF Event section order textarea with a sortable list.
 *
 * Field definition stays in the editable Event Options group in SCF.
 * Store only the comma-separated allowlisted keys, not presentation markup.
 */

defined( 'ABSPATH' ) || exit;

function eco_event_order_admin_screen(): bool {
	if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) {
		return false;
	}

	$screen = get_current_screen();

	return $screen && 'post' === $screen->base && 'event' === $screen->post_type;
}

/**
 * Populate the new field from legacy settings on existing Events, even
 * before the first save. Do not write anything during rendering.
 */
function eco_event_prepare_section_order_field( $field ) {
	if ( ! eco_event_order_admin_screen() || 'textarea' !== ( $field['type'] ?? '' ) ) {
		return $field;
	}

	$post_id = function_exists( 'acf_get_form_data' ) ? acf_get_form_data( 'post_id' ) : 0;
	$post    = get_post( is_numeric( $post_id ) ? (int) $post_id : null );
	$post_id = $post instanceof WP_Post && 'event' === $post->post_type ? (int) $post->ID : 0;

	$order = $post_id ? eco_event_get_section_order( $post_id ) : eco_event_normalize_section_order( $field['value'] ?? '' );
	$field['value'] = implode( ',', $order );

	return $field;
}
add_filter( 'acf/prepare_field/name=event_section_order', 'eco_event_prepare_section_order_field' );

/**
 * Normalize submitted SCF values on the server, not just in JavaScript.
 */
function eco_event_save_section_order_field( $value, $post_id, $field ) {
	if ( ! is_numeric( $post_id ) || 'event' !== get_post_type( (int) $post_id ) ) {
		return $value;
	}

	return implode( ',', eco_event_normalize_section_order( $value, (int) $post_id ) );
}
add_filter( 'acf/update_value/name=event_section_order', 'eco_event_save_section_order_field', 10, 3 );

function eco_event_enqueue_section_order_assets( $hook_suffix ): void {
	if ( ! in_array( $hook_suffix, [ 'post.php', 'post-new.php' ], true ) || ! eco_event_order_admin_screen() ) {
		return;
	}

	$definitions = eco_event_section_definitions();
	$labels      = array_column( $definitions, 'label' );
	$keys        = array_keys( $definitions );

	wp_enqueue_style( 'eco-event-section-order', get_stylesheet_directory_uri() . '/assets/css/event-section-order-admin.css', [], ECO_VERSION );
	wp_enqueue_script( 'eco-event-section-order', get_stylesheet_directory_uri() . '/assets/js/event-section-order-admin.js', [], ECO_VERSION, true );

	wp_localize_script( 'eco-event-section-order', 'ecoEventSectionOrder', [
		'labels'       => array_combine( $keys, $labels ),
		'defaultOrder' => eco_event_get_default_section_order(),
		'moveUp'       => __( 'Move up' ),
		'moveDown'     => __( 'Move down' ),
		'reset'        => __( 'Reset to default', 'eco-theme' ),
	] );
}
add_action( 'admin_enqueue_scripts', 'eco_event_enqueue_section_order_assets' );
