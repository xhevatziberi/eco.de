<?php
/**
 * eco Child Theme
 * @package eco-child
 * @author Batlab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'ECO_VERSION', '2.0.16' );

function eco_theme_load_textdomain() {
	load_child_theme_textdomain( 'eco-theme', get_stylesheet_directory() . '/languages' );
}
add_action( 'after_setup_theme', 'eco_theme_load_textdomain' );

function eco_child_scripts_styles() {
	wp_enqueue_style( 'eco-fonts', get_stylesheet_directory_uri() . '/assets/css/ecofonts.css', [], ECO_VERSION );
	wp_enqueue_style( 'eco-breadcrumbs', get_stylesheet_directory_uri() . '/assets/css/breadcrumbs.css', [], ECO_VERSION );
	wp_enqueue_style( 'eco-child-style', get_stylesheet_directory_uri() . '/style.css', ['hello-elementor-theme-style'], ECO_VERSION );

	if ( is_singular( 'event' ) ) {
		wp_enqueue_style( 'eco-event-single', get_stylesheet_directory_uri() . '/assets/css/event-single.css', [], ECO_VERSION );
	}

	$is_elementor_editor = ( isset( $_GET['elementor-preview'] ) || ( did_action( 'elementor/loaded' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) );
	if ( ! $is_elementor_editor ) {
		wp_enqueue_script( 'eco-sienna', get_stylesheet_directory_uri() . '/assets/js/sienna.min.js', [], ECO_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}
}
add_action( 'wp_enqueue_scripts', 'eco_child_scripts_styles', 20 );


function eco_allow_svg_uploads( $mimes, $user ) {
    if ( $user && user_can( $user, 'manage_options' ) ) {
        $mimes['svg'] = 'image/svg+xml';
    }
    return $mimes;
}
add_filter( 'upload_mimes', 'eco_allow_svg_uploads', 10, 2 );

require_once get_stylesheet_directory() . '/inc/fonts.php';
include_once( get_stylesheet_directory() . '/inc/hide-internal-elementor-templates.php' );
require_once get_stylesheet_directory() . '/inc/admin-post-featured-image-column.php';
require_once get_stylesheet_directory() . '/inc/tile-links.php';
include_once( get_stylesheet_directory() . '/inc/tile-redirect.php' );
require_once get_stylesheet_directory() . '/inc/download-legacy-redirect.php';
require_once get_stylesheet_directory() . '/inc/event-taxonomies.php';
require_once get_stylesheet_directory() . '/inc/event-helpers.php';
require_once get_stylesheet_directory() . '/inc/event-section-order.php';
require_once get_stylesheet_directory() . '/inc/event-section-order-admin.php';
require_once get_stylesheet_directory() . '/inc/breadcrumbs.php';
require_once get_stylesheet_directory() . '/inc/tile-page-permalinks.php';
require_once get_stylesheet_directory() . '/inc/icon-helpers.php';
require_once get_stylesheet_directory() . '/inc/admin-access.php';
require_once get_stylesheet_directory() . '/inc/admin-menu.php';
require_once get_stylesheet_directory() . '/inc/event-taxonomy-admin.php';
require_once get_stylesheet_directory() . '/inc/elementor-template-restrictions.php';
require_once get_stylesheet_directory() . '/inc/admin-styles.php';
require_once get_stylesheet_directory() . '/inc/quick-edit-tag-restrictions.php';
require_once get_stylesheet_directory() . '/inc/post-editor-tag-restrictions.php';
