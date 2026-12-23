<?php
/**
 * Shared visibility policy for public member queries.
 * The Member CPT also stores reusable event partners.
 */

namespace ElementorEco;

defined( 'ABSPATH' ) || exit;

final class Member_Query {

	const TAXONOMY = 'member-category';

	/**
	 * Resolve the canonical category and, if available, its WPML translation.
	 * Do not depend on environment-specific term IDs.
	 */
	private static function category_ids( $slug ) {
		$term = get_term_by( 'slug', $slug, self::TAXONOMY );

		if ( ! $term || is_wp_error( $term ) ) {
			return [];
		}

		$id = (int) $term->term_id;
		$translated_id = (int) apply_filters( 'wpml_object_id', $id, self::TAXONOMY, true );

		return array_values( array_unique( array_filter( [ $id, $translated_id ] ) ) );
	}

	/**
	 * Keep legacy uncategorized records and genuine members; only exclude
	 * organizations that are partners without also being members.
	 * Combine with existing taxonomy filters without changing their relation.
	 */
	public static function restrict_to_members( array $args ): array {
		$partners = self::category_ids( 'partners' );

		if ( ! $partners ) {
			return $args;
		}

		$visibility = [
			'relation' => 'OR',
			[
				'taxonomy'         => self::TAXONOMY,
				'field'            => 'term_id',
				'terms'            => $partners,
				'operator'         => 'NOT IN',
				'include_children' => false,
			],
		];

		$members = self::category_ids( 'members' );
		if ( $members ) {
			$visibility[] = [
				'taxonomy'         => self::TAXONOMY,
				'field'            => 'term_id',
				'terms'            => $members,
				'operator'         => 'IN',
				'include_children' => false,
			];
		}

		$args['tax_query'] = empty( $args['tax_query'] )
			? $visibility
			: [ 'relation' => 'AND', $args['tax_query'], $visibility ];

		return $args;
	}

	/**
	 * An editor can still explicitly build a carousel of partners.
	 */
	public static function selects_partners( array $categories ): bool {
		return (bool) array_intersect( $categories, self::category_ids( 'partners' ) );
	}

	/**
	 * Use the same policy for individual member details as for the directory.
	 */
	public static function is_member( $post_id ): bool {
		$partners = self::category_ids( 'partners' );
		$members  = self::category_ids( 'members' );

		return ! $partners || ! has_term( $partners, self::TAXONOMY, $post_id )
			|| ( $members && has_term( $members, self::TAXONOMY, $post_id ) );
	}
}
