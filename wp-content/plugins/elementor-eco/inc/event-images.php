<?php
/**
 * Shared image selection for Event cards.
 */

namespace ElementorEco;

defined( 'ABSPATH' ) || exit;

class EventImages {

	/**
	 * Use Hero Image only in a highlighted presentation, not in every listing
	 * of an Event marked as a highlight.
	 */
	public static function for_content_card( $post_id, $settings ) {
		$filter = $settings['highlight_filter'] ?? 'all';
		$style  = $settings['card_style'] ?? 'default';

		$is_highlight = (bool) get_post_meta( $post_id, 'is_highlight', true );
		$highlight_presentation = 'highlighted_only' === $filter
			|| ( 'all' === $filter && in_array( $style, [ 'overlay', 'featured' ], true ) );

		return self::get_url( $post_id, $is_highlight && $highlight_presentation );
	}

	/**
	 * Regular cards: Card Image -> Featured Image.
	 * Highlight cards: Hero Image -> Card Image -> Featured Image.
	 */
	public static function get_url( $post_id, $prefer_hero = false, $size = 'large' ) {
		$fields = $prefer_hero ? [ 'hero_image', 'card_image' ] : [ 'card_image' ];

		foreach ( $fields as $field ) {
			$value = function_exists( 'get_field' )
				? get_field( $field, $post_id )
				: get_post_meta( $post_id, $field, true );

			$url = self::resolve_image( $value, $size );

			if ( $url ) {
				return $url;
			}
		}

		return get_the_post_thumbnail_url( $post_id, $size ) ?: '';
	}

	private static function resolve_image( $value, $size ) {
		if ( is_array( $value ) ) {
			$id = absint( $value['ID'] ?? $value['id'] ?? 0 );

			if ( $id ) {
				$url = wp_get_attachment_image_url( $id, $size );
				if ( $url ) {
					return $url;
				}
			}

			$url = $value['sizes'][ $size ] ?? $value['url'] ?? '';
			return is_string( $url ) ? esc_url_raw( $url, [ 'http', 'https' ] ) : '';
		}

		if ( is_numeric( $value ) && absint( $value ) ) {
			return wp_get_attachment_image_url( absint( $value ), $size ) ?: '';
		}

		if ( is_string( $value ) && filter_var( $value, FILTER_VALIDATE_URL ) ) {
			return esc_url_raw( $value, [ 'http', 'https' ] );
		}

		return '';
	}
}
