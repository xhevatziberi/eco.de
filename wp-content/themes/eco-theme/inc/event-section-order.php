<?php
/**
 * Shared section order for both Event layouts.
 *
 * Hero stays fixed. Benefits remain part of Intro. Individual section
 * templates still decide whether they have enough content to render.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Allowlisted section keys and their existing template parts.
 */
function eco_event_section_definitions(): array {
	return [
		'intro'        => [ 'label' => __( 'About the event', 'eco-theme' ), 'part' => 'intro' ],
		'agenda'       => [ 'label' => __( 'Agenda', 'eco-theme' ), 'part' => 'agenda' ],
		'elementor'    => [ 'label' => __( 'Elementor Content', 'eco-theme' ), 'part' => '' ],
		'speakers'     => [ 'label' => __( 'Speakers', 'eco-theme' ), 'part' => 'people', 'args' => [ 'type' => 'speakers' ] ],
		'partners'     => [ 'label' => __( 'Partners', 'eco-theme' ), 'part' => 'partners' ],
		'impressions'  => [ 'label' => __( 'Impressions', 'eco-theme' ), 'part' => 'gallery' ],
		'location'     => [ 'label' => __( 'Location', 'eco-theme' ), 'part' => 'location' ],
		'registration' => [ 'label' => __( 'Registration', 'eco-theme' ), 'part' => 'registration' ],
		'series'       => [ 'label' => __( 'Event Series', 'eco-theme' ), 'part' => 'series' ],
		'faq'          => [ 'label' => __( 'Frequently asked questions', 'eco-theme' ), 'part' => 'faq' ],
		'contacts'     => [ 'label' => __( 'Your Contacts', 'eco-theme' ), 'part' => 'people', 'args' => [ 'type' => 'contacts' ] ],
	];
}

/**
 * Preserve the previous layout, including the saved legacy Elementor slot.
 * Passing no post ID returns the standard reset/default order.
 */
function eco_event_get_default_section_order( $post_id = 0 ): array {
	$order = array_keys( eco_event_section_definitions() );

	if ( ! $post_id ) {
		return $order;
	}

	$order = array_values( array_diff( $order, [ 'elementor' ] ) );
	$positions = [
		'after_hero'          => 0,
		'after_intro'         => 1,
		'after_agenda'        => 2,
		'before_registration' => array_search( 'registration', $order, true ),
		'after_registration'  => array_search( 'registration', $order, true ) + 1,
	];
	$position = eco_event_get_elementor_content_position( $post_id );

	array_splice( $order, $positions[ $position ] ?? 2, 0, [ 'elementor' ] );

	return $order;
}

/**
 * Accept only known, unique section keys. Missing sections are appended in
 * their default relative order, so older/partial values never lose content.
 */
function eco_event_normalize_section_order( $value, $post_id = 0 ): array {
	$default = eco_event_get_default_section_order( $post_id );
	$values  = is_string( $value ) ? explode( ',', $value ) : ( is_array( $value ) ? $value : [] );
	$order   = [];

	foreach ( $values as $key ) {
		if ( ! is_string( $key ) ) {
			continue;
		}

		$key = trim( $key );

		if ( in_array( $key, $default, true ) && ! in_array( $key, $order, true ) ) {
			$order[] = $key;
		}
	}

	return array_merge( $order, array_values( array_diff( $default, $order ) ) );
}

function eco_event_get_section_order( $post_id = null ): array {
	$post_id = $post_id ?: get_the_ID();

	// Empty meta means the Event still uses its original section order.
	return eco_event_normalize_section_order( get_post_meta( $post_id, 'event_section_order', true ), $post_id );
}

/**
 * Render every section once in the configured order, using the existing
 * section templates and their content/visibility checks.
 */
function eco_event_render_sections( $post_id = null ): void {
	$definitions = eco_event_section_definitions();

	foreach ( eco_event_get_section_order( $post_id ) as $key ) {
		if ( 'elementor' === $key ) {
			eco_event_the_content_area();
			continue;
		}

		$section = $definitions[ $key ];

		get_template_part( 'template-parts/event/section', $section['part'], $section['args'] ?? [] );
	}
}
