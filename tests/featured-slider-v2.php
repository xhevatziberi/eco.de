<?php
/**
 * Read-only integration tests for Featured Slider v2.
 * Run locally: wp eval-file tests/featured-slider-v2.php
 * No documents, revisions or Elementor settings are saved.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'eco.test' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	throw new RuntimeException( 'Run this regression only via WP-CLI on eco.test.' );
}
if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	WP_CLI::error( 'Elementor must be active.' );
}
require_once WP_PLUGIN_DIR . '/elementor-eco/widgets/featured-slider-v2.php';

$reflection = new ReflectionClass( '\ElementorEco\Widgets\FeaturedSliderV2' );
$normalize  = $reflection->getMethod( 'normalize_hero_settings' );
$normalize->setAccessible( true );
$upgrade = static function ( $settings ) use ( $normalize ) {
	return $normalize->invoke( null, $settings, 'f123456' );
};

$make_widget = static function ( $settings ) {
	$widget = \Elementor\Plugin::instance()->elements_manager->create_element_instance( [
		'id'         => 'f123456',
		'elType'     => 'widget',
		'widgetType' => 'eco-featured-slider-v2',
		'settings'   => $settings,
		'elements'   => [],
	] );
	if ( ! $widget instanceof \ElementorEco\Widgets\FeaturedSliderV2 ) {
		throw new RuntimeException( 'Featured Slider v2 is not registered in Elementor.' );
	}
	return $widget;
};
$method = $reflection->getMethod( 'render' );
$method->setAccessible( true );
$render = static function ( $settings ) use ( $make_widget, $method ) {
	$widget = $make_widget( $settings );
	ob_start();
	try {
		$method->invoke( $widget );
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
	'show_hero_slide'   => 'yes',
	'hero_title'        => 'Original hero',
	'hero_kicker'       => 'Original kicker',
	'hero_lead'         => '',
	'hero_text'         => 'Original description',
	'hero_image'        => [ 'url' => 'https://example.invalid/original.jpg', 'id' => 123 ],
	'hero_primary_text' => 'Original CTA',
	'hero_primary_link' => [ 'url' => 'https://example.invalid/original', 'is_external' => 'on' ],
	'hero_secondary_text' => '',
	'hero_background_color' => '#eeeeee',
	'items' => [
		[ '_id' => 'a111111', 'title' => 'Card 1' ],
		[ '_id' => 'a222222', 'title' => 'Card 2' ],
		[ '_id' => 'a333333', 'title' => 'Card 3' ],
		[ '_id' => 'a444444', 'title' => 'Card 4' ],
	],
	'autoplay'  => 'yes',
	'interval'  => 7000,
	'show_dots' => 'yes',
];
$original = $upgrade( $legacy );
$check( 1 === count( $original['hero_slides'] ), 'Legacy widget becomes a single hero repeater row.' );
$check( 'Original hero' === $original['hero_slides'][0]['hero_title'] && '' === $original['hero_slides'][0]['hero_lead'] && '' === $original['hero_slides'][0]['hero_secondary_text'], 'Saved text and intentionally empty values are preserved.' );
$check( $legacy['hero_image'] === $original['hero_slides'][0]['hero_image'] && $legacy['hero_primary_link'] === $original['hero_slides'][0]['hero_primary_link'], 'Original media ID, URL and link options are preserved.' );
$check( $legacy['items'] === $original['items'] && $legacy['hero_background_color'] === $original['hero_background_color'] && $legacy['interval'] === $original['interval'], 'Cards, layout and style settings are unchanged.' );
$check( ! isset( $original['hero_title'] ) && ! isset( $original['additional_hero_slides'] ), 'Legacy content keys are replaced, not duplicated.' );
$check( $original === $upgrade( $original ), 'Migration is idempotent.' );
$check( $original === $upgrade( $legacy ), 'Generated first row ID is stable.' );

$additional = [
	[
		'_id'                 => 'b111111',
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
	[ '_id' => 'b333333', 'hero_title' => '', 'hero_image' => [ 'url' => '' ] ],
];
$previous_branch = array_merge( $legacy, [ 'additional_hero_slides' => $additional ] );
$multi = $upgrade( $previous_branch );
$check( 4 === count( $multi['hero_slides'] ) && $multi['hero_slides'][1] === $additional[0] && 'Topic Three' === $multi['hero_slides'][2]['hero_title'], 'Additional slides are migrated in order, retaining saved rows and IDs.' );
$check( ! empty( $multi['hero_slides'][2]['_id'] ) && $multi === $upgrade( $previous_branch ), 'Missing extra row IDs are assigned consistently.' );

$metadata = $upgrade( array_merge( $legacy, [
	'__dynamic__' => [ 'hero_title' => 'hero-tag', 'hero_image' => 'image-tag', 'other' => 'other-tag' ],
	'__globals__' => [ 'hero_primary_link' => 'link-global', 'hero_accent_color' => 'color-global' ],
] ) );
$check( [ 'hero_title' => 'hero-tag', 'hero_image' => 'image-tag' ] === $metadata['hero_slides'][0]['__dynamic__'] && [ 'other' => 'other-tag' ] === $metadata['__dynamic__'], 'Dynamic tag metadata follows the moved controls only.' );
$check( [ 'hero_primary_link' => 'link-global' ] === $metadata['hero_slides'][0]['__globals__'] && [ 'hero_accent_color' => 'color-global' ] === $metadata['__globals__'], 'Global metadata is moved without changing unrelated settings.' );

$check( [] === $upgrade( array_merge( $previous_branch, [ 'hero_slides' => [] ] ) )['hero_slides'], 'An explicitly empty new repeater never resurrects legacy slides.' );
$check( 'Original hero' === $upgrade( array_merge( $legacy, [ 'show_hero_slide' => '' ] ) )['hero_slides'][0]['hero_title'], 'Disabled hero contents are also preserved for future use.' );

$widget = $make_widget( $previous_branch );
$raw = $widget->get_raw_data();
$check( 4 === count( $raw['settings']['hero_slides'] ?? [] ) && 'Original hero' === $raw['settings']['hero_slides'][0]['hero_title'], 'Real Elementor widget exposes migrated data to the editor.' );
$controls = $widget->get_controls();
$check( isset( $controls['hero_slides'] ) && ! isset( $controls['hero_title'] ) && ! isset( $controls['additional_hero_slides'] ), 'All heroes now use a single repeater control.' );
$check( false === ( $controls['hero_slides']['prevent_empty'] ?? true ) && false === ( $controls['items']['prevent_empty'] ?? true ), 'Both repeaters permit removing the final row.' );

$legacy_html = $render( $legacy );
$check( 1 === substr_count( $legacy_html, 'data-type="hero"' ), 'Legacy widget renders one hero.' );
$check( 2 === substr_count( $legacy_html, 'data-type="cards"' ) && 3 === substr_count( $legacy_html, 'data-index=' ), 'Legacy cards and dots render as before.' );
$check( $legacy_html === $render( $original ), 'Migrated and legacy widget HTML match.' );

$html = $render( $previous_branch );
$check( 3 === substr_count( $html, 'data-type="hero"' ) && 2 === substr_count( $html, 'data-type="cards"' ), 'Populated heroes render; blank hero row is ignored.' );
$check( 5 === substr_count( $html, 'data-index=' ) && false !== strpos( $html, 'data-index="4"' ), 'One dot per rendered panel.' );
$check( 1 === preg_match_all( '/__panel--(?:hero|cards) is-active"/', $html ) && false !== strpos( $html, '__panel--hero is-active"' ), 'Exactly one first active panel.' );
$check( 1 === substr_count( $html, 'aria-current="true"' ) && 4 === preg_match_all( '/data-type="(?:hero|cards)" aria-hidden="true"/', $html ), 'Initial navigation and panel accessibility states are correct.' );
$check( 1 === substr_count( $html, '<h1 class="eco-featured-slider-v2__hero-title"' ) && 2 === substr_count( $html, '<h2 class="eco-featured-slider-v2__hero-title"' ), 'First hero is H1; other heroes use H2.' );
$first = strpos( $html, '>Original hero</h1>' );
$second = strpos( $html, '>Topic &amp; Two</h2>' );
$third = strpos( $html, '>Topic Three</h2>' );
$cards = strpos( $html, 'data-type="cards"' );
$check( false !== $first && false !== $second && false !== $third && false !== $cards && $first < $second && $second < $third && $third < $cards, 'All heroes precede the card panels in saved order.' );
$check( false !== strpos( $html, 'Second kicker' ) && false !== strpos( $html, 'Second lead' ) && false !== strpos( $html, 'Second description' ) && false !== strpos( $html, 'src="https://example.invalid/second.jpg"' ), 'Each hero has independent text and image.' );
$check( false !== strpos( $html, 'href="https://example.invalid/second" target="_blank" rel="noopener"' ) && false !== strpos( $html, 'href="https://example.invalid/secondary" rel="nofollow noopener"' ), 'Each hero has independent links and link flags.' );
$check( false !== strpos( $html, 'data-autoplay="yes" data-interval="7000"' ), 'Existing autoplay/interval preserved.' );

$reordered = $render( array_merge( $multi, [ 'hero_slides' => array_reverse( $multi['hero_slides'] ) ] ) );
$check( false !== strpos( $reordered, '>Topic Three</h1>' ) && false !== strpos( $reordered, '>Original hero</h2>' ), 'Any hero, including the original, can be reordered; H1 follows first rendered slide.' );
$removed_first = $render( array_merge( $multi, [ 'hero_slides' => array_slice( $multi['hero_slides'], 1 ) ] ) );
$check( false === strpos( $removed_first, 'Original hero' ) && false !== strpos( $removed_first, '>Topic &amp; Two</h1>' ), 'Removing the original row does not restore it.' );
$empty = $render( array_merge( $multi, [ 'hero_slides' => [] ] ) );
$check( 0 === substr_count( $empty, 'data-type="hero"' ) && 2 === substr_count( $empty, 'data-type="cards"' ) && false !== strpos( $empty, '__panel--cards is-active"' ), 'Empty hero repeater leaves only cards.' );
$hidden = $render( array_merge( $multi, [ 'show_hero_slide' => '' ] ) );
$check( 0 === substr_count( $hidden, 'data-type="hero"' ) && 2 === substr_count( $hidden, 'data-type="cards"' ), 'Disabling heroes leaves only cards.' );
$heroes_only = $render( array_merge( $multi, [ 'items' => [] ] ) );
$check( 3 === substr_count( $heroes_only, 'data-type="hero"' ) && 0 === substr_count( $heroes_only, 'data-type="cards"' ), 'Hero-only slideshow works.' );

foreach ( [ false, true ] as $autoplay ) {
	foreach ( [ false, true ] as $dots ) {
		foreach ( [ false, true ] as $arrows ) {
			$settings = array_merge( $multi, [
				'autoplay'    => $autoplay ? 'yes' : '',
				'show_dots'   => $dots ? 'yes' : '',
				'show_arrows' => $arrows ? 'yes' : '',
			] );
			$nav = $render( $settings );
			$expected_dots = $dots || ( ! $autoplay && ! $arrows ) ? 5 : 0;
			$check( $expected_dots === substr_count( $nav, 'data-index=' ) && ( $arrows ? 2 : 0 ) === substr_count( $nav, 'data-direction=' ), sprintf( 'Navigation: autoplay=%d dots=%d arrows=%d', $autoplay, $dots, $arrows ) );
		}
	}
}
$one = $render( array_merge( $original, [ 'items' => [], 'show_arrows' => 'yes', 'autoplay' => '' ] ) );
$check( 1 === substr_count( $one, 'data-type="hero"' ) && 0 === substr_count( $one, 'data-index=' ) && 0 === substr_count( $one, 'data-direction=' ), 'Single panel never shows dots or arrows.' );
$check( '' === $render( array_merge( $multi, [ 'hero_slides' => [], 'items' => [] ] ) ), 'No panels produces no slider.' );

if ( $failures ) {
	WP_CLI::error( count( $failures ) . ' featured slider regression(s) failed.' );
}
WP_CLI::success( 'All featured slider regressions passed; no saved content changed.' );
