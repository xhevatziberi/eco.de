<?php
/**
 * Local WordPress integration regression for member/partner visibility.
 * Run from eco.test: wp eval-file tests/event-partner-membership.php
 * Fixtures are temporary and removed even if an assertion fails.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'eco.test' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	throw new RuntimeException( 'Run this regression only via WP-CLI on eco.test.' );
}

$plugin = WP_PLUGIN_DIR . '/elementor-eco';
require_once $plugin . '/widgets/member-carousel.php';
require_once $plugin . '/widgets/logo-grid.php';
require_once $plugin . '/widgets/logo-cloud.php';

$members  = get_term_by( 'slug', 'members', 'member-category' );
$partners = get_term_by( 'slug', 'partners', 'member-category' );
if ( ! $members || ! $partners || ! function_exists( 'update_field' ) || ! function_exists( 'eco_event_get_partner_groups' ) ) {
	WP_CLI::error( 'Expected local member categories, SCF and eco theme.' );
}

$failures = [];
$check = static function ( $condition, $message ) use ( &$failures ) {
	WP_CLI::log( ( $condition ? 'PASS: ' : 'FAIL: ' ) . $message );
	if ( ! $condition ) {
		$failures[] = $message;
	}
};

$invoke = static function ( $class, $method, array $args = [], $static = false ) {
	$reflection = new ReflectionClass( $class );
	$fn = $reflection->getMethod( $method );
	$fn->setAccessible( true );
	return $fn->invokeArgs( $static ? null : $reflection->newInstanceWithoutConstructor(), $args );
};

$member_ajax = 'ElementorEco\\Members_Ajax';
$fixtures = [];
$created = [];
$filter = null;
$original_post = $GLOBALS['post'] ?? null;

try {
	// Reuse a local logo without modifying or deleting its attachment.
	$logo_id = 0;
	foreach ( get_posts( [
		'post_type' => 'member',
		'post_status' => 'publish',
		'posts_per_page' => 30,
		'meta_key' => '_thumbnail_id',
		'fields' => 'ids',
	] ) as $candidate ) {
		$thumbnail = get_post_thumbnail_id( $candidate );
		if ( $thumbnail && wp_get_attachment_image_url( $thumbnail, 'full' ) ) {
			$logo_id = $thumbnail;
			break;
		}
	}
	if ( ! $logo_id ) {
		throw new RuntimeException( 'No reusable local member logo found.' );
	}

	$run = wp_generate_password( 8, false, false );
	$cases = [
		'A' => [],
		'B' => [ (int) $members->term_id ],
		'C' => [ (int) $members->term_id, (int) $partners->term_id ],
		'Z' => [ (int) $partners->term_id ],
	];

	foreach ( $cases as $letter => $terms ) {
		$title = $letter . ' ECO regression ' . $run;
		$url = 'https://example.invalid/' . strtolower( $letter ) . '-' . $run;
		$id = wp_insert_post( [
			'post_type' => 'member',
			'post_status' => 'publish',
			'post_title' => $title,
		], true );
		if ( is_wp_error( $id ) || ! $id ) {
			throw new RuntimeException( 'Could not create local member fixture.' );
		}
		$created[] = $id;
		$result = wp_set_object_terms( $id, $terms, 'member-category' );
		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}
		update_field( 'field_686be768d07f1', $url, $id );
		set_post_thumbnail( $id, $logo_id );
		$fixtures[ $letter ] = [ 'id' => $id, 'title' => $title, 'url' => $url ];
	}

	// Keep real widget queries deterministic without modifying existing records.
	$ids = array_column( $fixtures, 'id' );
	$filter = static function ( $query ) use ( $ids ) {
		if ( 'member' === $query->get( 'post_type' ) ) {
			$query->set( 'post__in', $ids );
		}
	};
	add_action( 'pre_get_posts', $filter, 99 );

	$member_ajax::invalidate_cache();
	$check( [ 'A', 'B', 'C' ] === $member_ajax::get_available_letters(), 'Directory alphabet excludes partner-only initial.' );
	foreach ( $fixtures as $letter => $fixture ) {
		$check( ( 'Z' !== $letter ) === \ElementorEco\Member_Query::is_member( $fixture['id'] ), 'Member details eligibility: ' . $letter );
	}

	foreach ( $fixtures as $letter => $fixture ) {
		$data = $invoke( $member_ajax, 'get_members_html', [ $letter, true ], true );
		$expected = 'Z' !== $letter;
		$check( $expected === ( false !== strpos( $data['html'], $fixture['title'] ) ) && ( $expected ? 1 : 0 ) === (int) $data['total'], 'Directory visibility and count: ' . $letter );
	}

	$carousel = 'ElementorEco\\Widgets\\MemberCarousel';
	$settings = [ 'number_of_members' => 20, 'orderby' => 'title', 'order' => 'ASC' ];
	$rows = $invoke( $carousel, 'get_members', [ $settings ] );
	$check( array_slice( $ids, 0, 3 ) === array_column( $rows, 'id' ), 'Member Carousel default excludes partner-only records.' );

	$settings['member_categories'] = [ (int) $members->term_id ];
	$rows = $invoke( $carousel, 'get_members', [ $settings ] );
	$check( [ $fixtures['B']['id'], $fixtures['C']['id'] ] === array_column( $rows, 'id' ), 'Explicit Members category remains usable in Member Carousel.' );

	$settings['member_categories'] = [ (int) $partners->term_id ];
	$rows = $invoke( $carousel, 'get_members', [ $settings ] );
	$check( [ $fixtures['C']['id'], $fixtures['Z']['id'] ] === array_column( $rows, 'id' ), 'Explicit Partners category remains usable in Member Carousel.' );

	$logos = $invoke( 'ElementorEco\\Widgets\\LogoGrid', 'get_member_logos', [ [ 'orderby' => 'title', 'order' => 'ASC' ] ] );
	$check( array_column( array_slice( $fixtures, 0, 3 ), 'title' ) === array_column( $logos, 'title' ), 'Member Logo Grid excludes partner-only records.' );

	ob_start();
	$invoke( 'ElementorEco\\Widgets\\LogoCloud', 'render' );
	$cloud = ob_get_clean();
	foreach ( $fixtures as $letter => $fixture ) {
		$check( ( 'Z' !== $letter ) === ( false !== strpos( $cloud, $fixture['url'] ) || false !== strpos( $cloud, str_replace( '/', '\\/', $fixture['url'] ) ) ), 'Member Logo Cloud visibility: ' . $letter );
	}

	// A direct taxonomy edit (without saving the post) must invalidate cached output.
	$version = $member_ajax::get_cache_version();
	wp_set_object_terms( $fixtures['Z']['id'], [ (int) $partners->term_id, (int) $members->term_id ], 'member-category' );
	$check( $version !== $member_ajax::get_cache_version(), 'Category assignment invalidates directory caches.' );
	$data = $invoke( $member_ajax, 'get_members_html', [ 'Z', true ], true );
	$check( 1 === (int) $data['total'] && false !== strpos( $data['html'], $fixtures['Z']['title'] ), 'Both-category member is visible immediately after reassignment.' );
	$check( in_array( 'Z', $member_ajax::get_available_letters(), true ), 'Alphabet updates immediately after category assignment.' );

	$version = $member_ajax::get_cache_version();
	wp_remove_object_terms( $fixtures['Z']['id'], (int) $members->term_id, 'member-category' );
	$check( $version !== $member_ajax::get_cache_version(), 'Category removal invalidates directory caches.' );
	$data = $invoke( $member_ajax, 'get_members_html', [ 'Z', true ], true );
	$check( 0 === (int) $data['total'], 'Partner-only record is hidden immediately after category removal.' );

	$event_id = wp_insert_post( [
		'post_type' => 'event',
		'post_status' => 'draft',
		'post_title' => 'ECO partner layout regression ' . $run,
	], true );
	if ( is_wp_error( $event_id ) || ! $event_id ) {
		throw new RuntimeException( 'Could not create local event fixture.' );
	}
	$created[] = $event_id;
	update_field( 'field_6a1dc5fddbf42', [
		[
			'field_6a1dc61ddbf43' => 'Partner test',
			'field_6a1dc66bdbf44' => 'other',
			'field_6a1dc690dbf45' => [ $fixtures['Z']['id'] ],
		],
	], $event_id );
	$GLOBALS['post'] = get_post( $event_id );
	$render_partners = static function () {
		ob_start();
		include get_stylesheet_directory() . '/template-parts/event/section-partners.php';
		return ob_get_clean();
	};

	delete_post_meta( $event_id, 'partner_groups_layout' );
	$markup = $render_partners();
	$check( false !== strpos( $markup, 'eco-event-partner-groups--stacked' ), 'Missing event layout defaults to stacked.' );
	$check( false !== strpos( $markup, $fixtures['Z']['title'] ), 'Partner-only record remains visible in event partner group.' );

	foreach ( [ 'stacked' => 'stacked', 'side_by_side' => 'side-by-side', 'invalid' => 'stacked' ] as $value => $expected ) {
		update_post_meta( $event_id, 'partner_groups_layout', $value );
		$check( false !== strpos( $render_partners(), 'eco-event-partner-groups--' . $expected ), 'Event layout: ' . $value . ' → ' . $expected );
	}
} catch ( Throwable $error ) {
	$failures[] = $error->getMessage();
	WP_CLI::warning( $error->getMessage() );
} finally {
	if ( $filter ) {
		remove_action( 'pre_get_posts', $filter, 99 );
	}
	$GLOBALS['post'] = $original_post;
	foreach ( array_reverse( $created ) as $post_id ) {
		wp_delete_post( $post_id, true );
		if ( get_post( $post_id ) ) {
			$failures[] = 'Fixture cleanup failed: ' . $post_id;
		}
	}
	$member_ajax::invalidate_cache();
}

if ( $failures ) {
	WP_CLI::error( count( $failures ) . ' regression failure(s): ' . implode( '; ', $failures ) );
}
WP_CLI::success( 'All member and event partner regressions passed; temporary fixtures removed.' );
