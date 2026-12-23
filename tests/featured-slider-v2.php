<?php
/**
 * Local WordPress regression for the full-width hero slideshow.
 * Run from eco.test: wp eval-file tests/featured-slider-v2.php
 * Read-only; no posts or Elementor settings are saved.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'eco.test' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	throw new RuntimeException( 'Run this regression only via WP-CLI on eco.test.' );
}

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	WP_CLI::error( 'Elementor must be active.' );
}
require_once WP_PLUGIN_DIR . '/elementor-eco/widgets/featured-slider-v2.php';

$reflection = new ReflectionClass( '\ElementorEco\Widgets\FeaturedSliderV2' );
$widget     = $reflection->newInstanceWithoutConstructor();
$method     = $reflection->getMethod( 'render_slider' );
$method->setAccessible( true );
$render = static function ( $settings ) use ( $widget, $method ) {
	ob_start();
	try {
		$method->invoke( $widget, $settings );
		return ob_get_contents();
	} finally {
		ob_end_clean();
	}
};

$failures = [];
$check = static function ( $condition, $message ) use ( &$failures ) {
	WP_CLI::log( ( $condition ? 'PASS: ' : 'FAIL: ' ) . $message );
	if ( ! $condition ) {
		$failures[] = $message;
	}
};

$legacy = [
	'show_hero_slide' => 'yes',
	'hero_title'      => 'Original hero',
	'hero_kicker'     => 'Original kicker',
	'hero_image'      => [ 'url' => 'https://example.invalid/original.jpg' ],
	'hero_primary_text' => 'Original CTA',
	'hero_primary_link' => [ 'url' => 'https://example.invalid/original' ],
	'items' => [
		[ 'title' => 'Card 1' ],
		[ 'title' => 'Card 2' ],
		[ 'title' => 'Card 3' ],
		[ 'title' => 'Card 4' ],
	],
	'autoplay' => 'yes',
	'interval' => 7000,
	'show_dots' => 'yes',
];

$legacy_html = $render( $legacy );
$check( 1 === substr_count( $legacy_html, 'data-type="hero"' ), 'Existing widget renders one original hero.' );
$check( 2 === substr_count( $legacy_html, 'data-type="cards"' ), 'Existing four cards still render in two panels.' );
$check( 3 === substr_count( $legacy_html, 'data-index=' ), 'Existing dot count is unchanged.' );
$check( $legacy_html === $render( array_merge( $legacy, [ 'additional_hero_slides' => [] ] ) ), 'Empty repeater is identical to legacy settings.' );

$additional = [
	[
		'hero_title'          => 'Topic & Two',
		'hero_kicker'         => 'Second kicker',
		'hero_lead'           => 'Second lead',
		'hero_text'           => 'Second description',
		'hero_image'          => [ 'url' => 'https://example.invalid/second.jpg' ],
		'hero_primary_text'   => 'Second CTA',
		'hero_primary_link'   => [ 'url' => 'https://example.invalid/second', 'is_external' => 'on' ],
		'hero_secondary_text' => 'Secondary CTA',
		'hero_secondary_link' => [ 'url' => 'https://example.invalid/secondary', 'nofollow' => 'on' ],
	],
	[ 'hero_title' => 'Topic Three' ],
	[ 'hero_title' => '', 'hero_image' => [ 'url' => '' ] ],
];
$multi = array_merge( $legacy, [ 'additional_hero_slides' => $additional ] );
$html = $render( $multi );

$check( 3 === substr_count( $html, 'data-type="hero"' ), 'Two populated extra heroes render; empty row skipped.' );
$check( 2 === substr_count( $html, 'data-type="cards"' ), 'Additional heroes do not change card grouping.' );
$check( 5 === substr_count( $html, 'data-index=' ), 'One dot per hero and card panel.' );
$check( false !== strpos( $html, 'data-index="4"' ), 'Last dot targets final card panel.' );
$check( 1 === preg_match_all( '/__panel--(?:hero|cards) is-active"/', $html ), 'Exactly one initial active panel.' );
$check( false !== strpos( $html, '__panel--hero is-active"' ), 'First hero remains initially active.' );
$check( 1 === substr_count( $html, '<h1 class="eco-featured-slider-v2__hero-title"' ) && 2 === substr_count( $html, '<h2 class="eco-featured-slider-v2__hero-title"' ), 'One original H1; additional heroes use H2.' );
$first = strpos( $html, '>Original hero</h1>' );
$second = strpos( $html, '>Topic &amp; Two</h2>' );
$third = strpos( $html, '>Topic Three</h2>' );
$cards = strpos( $html, 'data-type="cards"' );
$check( false !== $first && false !== $second && false !== $third && false !== $cards && $first < $second && $second < $third && $third < $cards, 'Original, extra heroes in repeater order, then card panels.' );
$check( false !== strpos( $html, 'Second kicker' ) && false !== strpos( $html, 'Second lead' ) && false !== strpos( $html, 'Second description' ), 'Extra hero content is independent.' );
$check( false !== strpos( $html, 'src="https://example.invalid/second.jpg"' ), 'Extra hero uses its own image.' );
$check( false !== strpos( $html, 'href="https://example.invalid/second" target="_blank" rel="noopener"' ) && false !== strpos( $html, 'href="https://example.invalid/secondary" rel="nofollow noopener"' ), 'Per-slide links and link flags are preserved.' );
$check( false !== strpos( $html, 'data-autoplay="yes" data-interval="7000"' ), 'Existing autoplay and interval apply to all panels.' );

$reordered = $render( array_merge( $multi, [ 'additional_hero_slides' => array_reverse( $additional ) ] ) );
$check( strpos( $reordered, '>Topic Three</h2>' ) < strpos( $reordered, '>Topic &amp; Two</h2>' ), 'Reordering the repeater reorders hero panels.' );
$hidden = $render( array_merge( $multi, [ 'show_hero_slide' => '' ] ) );
$check( 0 === substr_count( $hidden, 'data-type="hero"' ) && 2 === substr_count( $hidden, 'data-type="cards"' ) && false !== strpos( $hidden, '__panel--cards is-active"' ) && 2 === substr_count( $hidden, 'data-index=' ), 'Disabling heroes leaves only card panels.' );
$heroes_only = $render( array_merge( $multi, [ 'items' => [] ] ) );
$check( 3 === substr_count( $heroes_only, 'data-type="hero"' ) && 0 === substr_count( $heroes_only, 'data-type="cards"' ) && 3 === substr_count( $heroes_only, 'data-index=' ), 'Hero-only slideshow is supported.' );
$one = $render( array_merge( $legacy, [ 'items' => [] ] ) );
$check( 1 === substr_count( $one, 'data-type="hero"' ) && 0 === substr_count( $one, 'data-index=' ), 'Single hero does not generate unnecessary dots.' );
$check( 0 === substr_count( $render( array_merge( $multi, [ 'show_dots' => '' ] ) ), 'data-index=' ), 'Dots can still be disabled.' );
$check( '' === $render( array_merge( $multi, [ 'show_hero_slide' => '', 'items' => [] ] ) ), 'No panels produces no slider.' );

if ( $failures ) {
	WP_CLI::error( count( $failures ) . ' featured slider regression(s) failed.' );
}
WP_CLI::success( 'All featured slider regressions passed; no saved content changed.' );
