<?php
/**
 * Regression test: wp --url=https://eco.test eval-file tests/publication-type-badges.php
 * Uses a metadata filter for a synthetic ID; no database writes.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'eco.test' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	throw new RuntimeException( 'Run only via WP-CLI on eco.test.' );
}

if ( ! class_exists( '\\Elementor\\Widget_Base' ) ) {
	WP_CLI::error( 'Elementor must be active.' );
}

require_once WP_PLUGIN_DIR . '/elementor-eco/widgets/content-cards.php';
require_once WP_PLUGIN_DIR . '/elementor-eco/inc/content-cards-ajax.php';

$post_id = 2147483647;
$value   = '';
$failures = [];

$metadata = static function ( $check, $object_id, $key, $single ) use ( $post_id, &$value ) {
	if ( $post_id === (int) $object_id && 'publication_type' === $key ) {
		return [ $value ];
	}

	return $check;
};

add_filter( 'get_post_metadata', $metadata, 10, 4 );

try {
	foreach ( [ '\\ElementorEco\\Widgets\\ContentCards', '\\ElementorEco\\ContentCardsAjax' ] as $class ) {
		$method = new ReflectionMethod( $class, 'get_badge_label' );
		$method->setAccessible( true );

		$cases = [
			[ '', 'study', 'auto', __( 'Study', 'elementor-eco' ) ],
			[ 'study', 'study', 'auto', __( 'Study', 'elementor-eco' ) ],
			[ 'legacy', 'study', 'auto', __( 'Study', 'elementor-eco' ) ],
			[ 'whitepaper', 'study', 'auto', __( 'White Paper', 'elementor-eco' ) ],
			[ 'whitepaper', 'study', 'post_type', __( 'White Paper', 'elementor-eco' ) ],
			[ 'whitepaper', 'study', 'hide', '' ],
			[ 'whitepaper', 'study', 'custom', 'Custom badge' ],
			[ 'whitepaper', 'post', 'auto', 'News' ],
		];

		foreach ( $cases as $case ) {
			list( $value, $type, $source, $expected ) = $case;
			$actual = $method->invoke( null, $post_id, $type, [
				'badge_source'      => $source,
				'badge_custom_text' => 'Custom badge',
			] );

			$message = sprintf( '%s | %s | %s | %s', $class, $value, $type, $source );
			WP_CLI::log( ( $expected === $actual ? 'PASS: ' : 'FAIL: ' ) . $message );

			if ( $expected !== $actual ) {
				$failures[] = $message;
			}
		}
	}
} finally {
	remove_filter( 'get_post_metadata', $metadata, 10 );
}

if ( $failures ) {
	WP_CLI::error( implode( "\n", $failures ) );
}

WP_CLI::success( 'Publication badge regression checks passed.' );
