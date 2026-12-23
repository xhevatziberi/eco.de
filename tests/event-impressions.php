<?php
/**
 * Regression tests on eco.test: wp eval-file tests/event-impressions.php
 * Temporary event fixtures are removed in finally; existing media is read only.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'eco.test' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	throw new RuntimeException( 'Run only via WP-CLI on eco.test.' );
}
if ( ! class_exists( '\Elementor\Widget_Base' ) || ! function_exists( 'update_field' ) || ! function_exists( 'eco_event_get_section_heading' ) ) {
	WP_CLI::error( 'Elementor, SCF and eco-theme must be active.' );
}
require_once WP_PLUGIN_DIR . '/elementor-eco/widgets/event-impressions.php';

$failures = [];
$check = static function ( $condition, $message ) use ( &$failures ) {
	WP_CLI::log( ( $condition ? 'PASS: ' : 'FAIL: ' ) . $message );
	if ( ! $condition ) {
		$failures[] = $message;
	}
};

$make_widget = static function ( $settings ) {
	$widget = \Elementor\Plugin::instance()->elements_manager->create_element_instance( [
		'id'         => 'ef12345',
		'elType'     => 'widget',
		'widgetType' => 'eco-event-impressions',
		'settings'   => $settings,
		'elements'   => [],
	] );
	if ( ! $widget instanceof \ElementorEco\Widgets\EventImpressions ) {
		throw new RuntimeException( 'Event Impressions widget was not registered.' );
	}
	return $widget;
};
$reflection = new ReflectionClass( '\ElementorEco\Widgets\EventImpressions' );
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
$invoke = static function ( $method, $args = [] ) use ( $reflection ) {
	$fn = $reflection->getMethod( $method );
	$fn->setAccessible( true );
	return $fn->invokeArgs( $reflection->newInstanceWithoutConstructor(), $args );
};

$created = [];
$old_post = $GLOBALS['post'] ?? null;
$map = null;
try {
	// Reuse a real local media entry without modifying it.
	$attachment_id = 0;
	foreach ( get_posts( [
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => [ 'image/jpeg', 'image/png' ],
		'posts_per_page' => 50,
		'fields'         => 'ids',
	] ) as $candidate ) {
		if ( wp_get_attachment_image( $candidate, 'medium_large' ) ) {
			$attachment_id = (int) $candidate;
			break;
		}
	}
	if ( ! $attachment_id ) {
		throw new RuntimeException( 'No reusable image attachment found.' );
	}

	$fixture = static function ( $status, $title, $password = '' ) use ( &$created ) {
		$id = wp_insert_post( [
			'post_type'     => 'event',
			'post_status'   => $status,
			'post_title'    => $title,
			'post_password' => $password,
		], true );
		if ( is_wp_error( $id ) || ! $id ) {
			throw new RuntimeException( 'Unable to create temporary event fixture.' );
		}
		$created[] = $id;
		return $id;
	};

	$event = $fixture( 'publish', 'ECO gallery fixture ' . wp_generate_password( 8, false, false ) );
	$other_event = $fixture( 'publish', 'ECO translated gallery fixture' );
	$draft = $fixture( 'draft', 'ECO draft gallery fixture' );
	$private = $fixture( 'private', 'ECO private gallery fixture' );
	$protected = $fixture( 'publish', 'ECO protected gallery fixture', wp_generate_password( 16, false, false ) );
	foreach ( [ $event, $other_event, $draft, $private, $protected ] as $id ) {
		update_field( 'field_eco_event_049', [ $attachment_id ], $id );
		update_field( 'field_eco_event_079', 'https://example.invalid/event-album', $id );
		update_field( 'field_eco_event_080', 'Fixture album', $id );
		update_field( 'field_eco_event_86', 'Fixture atmosphere', $id );
		update_field( 'field_eco_event_87', 'Fixture event heading', $id );
	}
	update_field( 'field_eco_event_87', 'Translated fixture heading', $other_event );

	$widget = $make_widget( [] );
	$source_control = $widget->get_controls( 'image_source' );
	$editor_source_control = $source_control;

	// Elementor 4.x omits editor-only metadata, including select options, in
	// optimized frontend/WP-CLI control stacks. Inspect a fresh isolated stack
	// with full controls, then restore the frontend mode before rendering tests.
	$performance = '\Elementor\Core\Frontend\Performance';
	if ( ! isset( $source_control['options'] ) && class_exists( $performance ) && property_exists( $performance, 'is_frontend' ) && $performance::should_optimize_controls() ) {
		$frontend_flag = new ReflectionProperty( $performance, 'is_frontend' );
		$frontend_flag->setAccessible( true );
		$previous_mode = $frontend_flag->getValue();
		$manager = \Elementor\Plugin::instance()->controls_manager;
		$probe = new class extends \ElementorEco\Widgets\EventImpressions {
			public function get_unique_name() {
				return parent::get_unique_name() . '-regression-control-probe';
			}
		};
		try {
			$frontend_flag->setValue( null, false );
			$stack = $probe->get_stack( false );
			$editor_source_control = $stack['controls']['image_source'] ?? [];
		} finally {
			$manager->delete_stack( $probe );
			$frontend_flag->setValue( null, $previous_mode );
		}
	}

	$check(
		\Elementor\Controls_Manager::SELECT === ( $source_control['type'] ?? '' )
		&& 'manual' === ( $source_control['default'] ?? '' )
		&& isset( $editor_source_control['options']['manual'], $editor_source_control['options']['current'], $editor_source_control['options']['selected'] ),
		'Widget registers all three image sources.'
	);
	if ( ! wp_style_is( 'eco-event-impressions-style', 'registered' ) ) {
		// The frontend registration action is not fired automatically by WP-CLI.
		\ElementorEco\Plugin::instance()->widget_scripts();
	}
	$check( in_array( 'eco-event-impressions-style', $widget->get_style_depends(), true ) && wp_style_is( 'eco-event-impressions-style', 'registered' ), 'Standalone asset is registered.' );
	$options = $invoke( 'get_event_options' );
	$check( isset( $options[ $event ], $options[ $other_event ] ), 'Published events can be selected.' );
	$check( ! isset( $options[ $draft ] ) && ! isset( $options[ $private ] ) && ! isset( $options[ $protected ] ), 'Draft, private and password-protected events are excluded from selection.' );

	$manual = [
		'image_source' => 'manual',
		'manual_gallery' => [
			[ 'id' => $attachment_id ],
			[ 'url' => 'https://example.invalid/two.jpg', 'alt' => 'Two & three' ],
			[ 'url' => 'https://example.invalid/three.jpg' ],
			[ 'url' => 'https://example.invalid/four.jpg' ],
			[ 'url' => 'https://example.invalid/five.jpg' ],
			[ 'url' => 'https://example.invalid/six.jpg' ],
			[ 'url' => 'https://example.invalid/seven.jpg' ],
		],
		'gallery_layout' => 'mosaic',
		'show_heading' => 'yes',
		'heading_source' => 'custom',
		'eyebrow' => 'Manual atmosphere',
		'heading_title' => 'Manual & gallery',
		'show_album_button' => 'yes',
		'album_link' => [ 'url' => 'https://example.invalid/manual-album', 'is_external' => 'on', 'nofollow' => 'on' ],
		'album_label' => 'See album',
		'image_limit' => 6,
	];

	$html = $render( $manual );
	$check( false !== strpos( $html, 'eco-event-impressions--mosaic' ) && false !== strpos( $html, 'data-image-count="6"' ), 'Manual gallery renders mosaic with the default six-image limit.' );
	$check( false !== strpos( $html, 'Manual atmosphere' ) && false !== strpos( $html, 'Manual &amp; gallery' ), 'Custom heading is escaped and displayed.' );
	$check( false !== strpos( $html, 'href="https://example.invalid/manual-album"' ) && false !== strpos( $html, 'target="_blank"' ) && false !== strpos( $html, 'rel="noopener noreferrer nofollow"' ) && false !== strpos( $html, 'See album' ), 'Manual button respects URL, label and safe link attributes.' );
	$check( false === strpos( $html, 'https://example.invalid/seven.jpg' ), 'Image limit excludes later images.' );
	$all = $render( array_merge( $manual, [ 'image_limit' => 0, 'gallery_layout' => 'grid' ] ) );
	$check( false !== strpos( $all, 'eco-event-impressions--grid' ) && false !== strpos( $all, 'data-image-count="7"' ), 'Uniform layout and unlimited image selection work.' );

	$hidden = $render( array_merge( $manual, [ 'show_heading' => '', 'show_album_button' => '' ] ) );
	$check( false === strpos( $hidden, 'eco-event-impressions__heading' ) && false === strpos( $hidden, 'eco-event-impressions__button' ) && false !== strpos( $hidden, 'data-image-count="6"' ), 'Heading and button can be independently hidden.' );

	$only_link = $render( array_merge( $manual, [ 'manual_gallery' => [] ] ) );
	$check( false === strpos( $only_link, 'eco-event-impressions__gallery' ) && false !== strpos( $only_link, 'href="https://example.invalid/manual-album"' ), 'Album-only content does not render an empty gallery.' );
	$empty = $render( array_merge( $manual, [ 'manual_gallery' => [], 'album_link' => [ 'url' => '' ] ] ) );
	$check( '' === $empty, 'Empty content has no public placeholder or heading.' );
	$unsafe = $render( array_merge( $manual, [ 'manual_gallery' => [], 'album_link' => [ 'url' => 'javascript:alert(1)' ] ] ) );
	$check( '' === $unsafe, 'Unsafe album URLs are rejected.' );

	$images = $invoke( 'get_image_html', [
		[ 0, [ 'url' => 'javascript:alert(1)' ], 'https://example.invalid/a.jpg', [ 'url' => 'https://example.invalid/b.jpg', 'alt' => 'A & B' ], $attachment_id, [ 'ID' => $attachment_id ] ],
		'medium_large',
		3,
	] );
	$check( 3 === count( $images ) && false !== strpos( $images[0], '/a.jpg' ) && false !== strpos( $images[1], 'alt="A &amp; B"' ) && false !== strpos( $images[2], 'loading="lazy"' ), 'Invalid rows do not count toward limit; URL, alt and attachment IDs work.' );
	$scf_arrays = $invoke( 'get_image_html', [
		[ [ 'ID' => $attachment_id, 'alt' => 'SCF alt' ], [ 'sizes' => [ 'medium_large' => 'https://example.invalid/scaled.jpg' ], 'url' => 'https://example.invalid/full.jpg' ] ],
		'medium_large',
		0,
	] );
	$check( 2 === count( $scf_arrays ) && false !== strpos( $scf_arrays[0], 'alt="SCF alt"' ) && false !== strpos( $scf_arrays[1], 'scaled.jpg' ), 'SCF array format retains image alt and appropriate size.' );

	$event_settings = [ 'image_source' => 'selected', 'event_id' => $event, 'heading_source' => 'source' ];
	$selected = $render( $event_settings );
	$check( false !== strpos( $selected, 'Fixture atmosphere' ) && false !== strpos( $selected, 'Fixture event heading' ) && false !== strpos( $selected, 'Fixture album' ) && false !== strpos( $selected, 'data-image-count="1"' ), 'Selected event uses its actual SCF gallery, heading and album fields.' );
	$custom = $render( array_merge( $event_settings, [ 'heading_source' => 'custom', 'eyebrow' => '', 'heading_title' => 'Custom title' ] ) );
	$check( false !== strpos( $custom, 'Custom title' ) && false === strpos( $custom, 'Fixture atmosphere' ) && false !== strpos( $custom, 'Fixture album' ), 'Event heading can be overridden without replacing album or images.' );

	$GLOBALS['post'] = get_post( $event );
	$current = $render( [ 'image_source' => 'current' ] );
	$check( false !== strpos( $current, 'Fixture event heading' ) && false !== strpos( $current, 'data-image-count="1"' ), 'Current-event source resolves real event context.' );

	foreach ( [ $draft, $private, $protected, $attachment_id, 0 ] as $id ) {
		$check( '' === $render( [ 'image_source' => 'selected', 'event_id' => $id ] ), 'Reject non-public or invalid selected source: ' . $id );
	}
	$GLOBALS['post'] = get_post( $attachment_id );
	$check( '' === $render( [ 'image_source' => 'current' ] ), 'Current source is empty outside an event.' );

	// Verify that rendering truly resolves the selected ID through WPML's filter.
	$map = static function ( $object_id, $type ) use ( $event, $other_event ) {
		return 'event' === $type && (int) $object_id === $event ? $other_event : $object_id;
	};
	add_filter( 'wpml_object_id', $map, PHP_INT_MAX, 2 );
	$translated = $render( $event_settings );
	$check( false !== strpos( $translated, 'Translated fixture heading' ), 'Selected event uses the WPML-resolved event ID.' );
	remove_filter( 'wpml_object_id', $map, PHP_INT_MAX );
	$map = null;

	// The existing event section must still behave as it did before this widget.
	$GLOBALS['post'] = get_post( $event );
	ob_start();
	try {
		include get_stylesheet_directory() . '/template-parts/event/section-gallery.php';
		$existing = ob_get_contents();
	} finally {
		ob_end_clean();
	}
	$check( false !== strpos( $existing, 'eco-event-gallery-section' ) && false !== strpos( $existing, 'Fixture event heading' ) && false !== strpos( $existing, 'Fixture album' ), 'Original event gallery template remains functional.' );
} finally {
	if ( $map ) {
		remove_filter( 'wpml_object_id', $map, PHP_INT_MAX );
	}
	$GLOBALS['post'] = $old_post;
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}
}

foreach ( $created as $id ) {
	$check( ! get_post( $id ), 'Removed temporary event fixture: ' . $id );
}
if ( $failures ) {
	WP_CLI::error( count( $failures ) . ' Event Impressions regression(s) failed.' );
}
WP_CLI::success( 'All Event Impressions regressions passed; temporary fixtures removed.' );
