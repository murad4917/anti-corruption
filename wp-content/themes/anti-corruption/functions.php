<?php
/**
 * Theme setup and assets for Anti Corruption.
 *
 * @package Anti_Corruption
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function anre_integrity_setup(): void {
	load_theme_textdomain( 'anre-integrity', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array(
		'height'      => 80,
		'width'       => 240,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );

	register_nav_menus( array(
		'primary' => __( 'Primary menu', 'anre-integrity' ),
	) );
}
add_action( 'after_setup_theme', 'anre_integrity_setup' );

function anre_integrity_bilingual_text( string $english, string $amharic ): void {
	printf(
		'<span data-anre-english="%1$s" data-anre-amharic="%2$s">%1$s</span>',
		esc_attr( $english ),
		esc_attr( $amharic )
	);
}

function anre_integrity_custom_text( string $key, string $default_english, string $default_amharic ): void {
	$english = (string) get_theme_mod( 'anre_integrity_' . $key . '_en', $default_english );
	$amharic = (string) get_theme_mod( 'anre_integrity_' . $key . '_am', $default_amharic );

	anre_integrity_bilingual_text(
		'' !== trim( $english ) ? $english : $default_english,
		'' !== trim( $amharic ) ? $amharic : $default_amharic
	);
}

require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/report-manual-files.php';
require_once get_template_directory() . '/inc/best-practices.php';

function anre_integrity_enqueue_assets(): void {
	$theme_version = wp_get_theme()->get( 'Version' );
	$theme_file    = get_stylesheet_directory() . '/style.css';

	wp_enqueue_style(
		'anre-integrity-style',
		get_stylesheet_uri(),
		array(),
		file_exists( $theme_file ) ? (string) filemtime( $theme_file ) : $theme_version
	);

	$colors = array(
		'--anre-green'      => sanitize_hex_color( get_theme_mod( 'anre_integrity_color_primary', '#176b52' ) ),
		'--anre-green-dark' => sanitize_hex_color( get_theme_mod( 'anre_integrity_color_primary_dark', '#10513f' ) ),
		'--anre-gold'       => sanitize_hex_color( get_theme_mod( 'anre_integrity_color_accent', '#e2b764' ) ),
		'--anre-ink'        => sanitize_hex_color( get_theme_mod( 'anre_integrity_color_text', '#172a35' ) ),
		'--anre-paper'      => sanitize_hex_color( get_theme_mod( 'anre_integrity_color_background', '#f7f8f5' ) ),
		'--anre-surface'    => sanitize_hex_color( get_theme_mod( 'anre_integrity_color_surface', '#ffffff' ) ),
		'--anre-hero-start' => sanitize_hex_color( get_theme_mod( 'anre_integrity_color_hero_start', '#102d34' ) ),
		'--anre-hero-end'   => sanitize_hex_color( get_theme_mod( 'anre_integrity_color_hero_end', '#206653' ) ),
	);
	$color_rules = array();

	foreach ( $colors as $property => $value ) {
		if ( $value ) {
			$color_rules[] = $property . ':' . $value;
		}
	}

	if ( $color_rules ) {
		wp_add_inline_style( 'anre-integrity-style', ':root{' . implode( ';', $color_rules ) . ';}' );
	}

	wp_enqueue_script(
		'anre-integrity-navigation',
		get_template_directory_uri() . '/assets/js/navigation.js',
		array(),
		$theme_version,
		true
	);

	if ( is_front_page() ) {
		wp_enqueue_script(
			'anre-integrity-hero-carousel',
			get_template_directory_uri() . '/assets/js/hero-carousel.js',
			array(),
			$theme_version,
			true
		);
	}

	wp_enqueue_script(
		'anre-integrity-pwa',
		get_template_directory_uri() . '/assets/js/pwa.js',
		array(),
		$theme_version,
		true
	);

	wp_localize_script(
		'anre-integrity-pwa',
		'anreIntegrityPwa',
		array(
			'serviceWorkerUrl' => add_query_arg( 'anre_integrity_service_worker', '1', home_url( '/' ) ),
			'scope'            => wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'anre_integrity_enqueue_assets' );

function anre_integrity_add_pwa_metadata(): void {
	$icon_path = get_template_directory() . '/assets/images/anti-corruption-icon-180.png';
	$icon_url  = get_template_directory_uri() . '/assets/images/anti-corruption-icon-180.png';
	$icon_url  = add_query_arg(
		'ver',
		file_exists( $icon_path ) ? (string) filemtime( $icon_path ) : (string) wp_get_theme()->get( 'Version' ),
		$icon_url
	);
	$color     = sanitize_hex_color( get_theme_mod( 'anre_integrity_color_primary', '#176b52' ) );

	printf(
		'<link rel="manifest" href="%1$s"><link rel="apple-touch-icon" href="%2$s"><meta name="theme-color" content="%3$s"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="%4$s">' . "\n",
		esc_url( add_query_arg( 'anre_integrity_manifest', '1', home_url( '/' ) ) ),
		esc_url( $icon_url ),
		esc_attr( $color ?: '#176b52' ),
		esc_attr( get_bloginfo( 'name' ) ?: 'Anti Corruption' )
	);
}
add_action( 'wp_head', 'anre_integrity_add_pwa_metadata', 1 );

function anre_integrity_serve_pwa_resources(): void {
	if ( isset( $_GET['anre_integrity_manifest'] ) ) {
		$home_url = home_url( '/' );
		$theme_uri = get_template_directory_uri();
		$icon_files = array(
			'192'          => 'anti-corruption-icon-192.png',
			'512'          => 'anti-corruption-icon-512.png',
			'512-maskable' => 'anti-corruption-icon-512-maskable.png',
		);
		$icon_urls = array();
		foreach ( $icon_files as $size => $filename ) {
			$icon_path         = get_template_directory() . '/assets/images/' . $filename;
			$icon_urls[ $size ] = add_query_arg(
				'ver',
				file_exists( $icon_path ) ? (string) filemtime( $icon_path ) : (string) wp_get_theme()->get( 'Version' ),
				$theme_uri . '/assets/images/' . $filename
			);
		}
		$manifest = array(
			'id'             => $home_url,
			'name'           => get_bloginfo( 'name' ) ?: 'Anti Corruption',
			'short_name'     => 'Anti-corruption',
			'description'    => __( 'Anti-corruption reporting and public accountability.', 'anre-integrity' ),
			'start_url'      => $home_url,
			'scope'          => $home_url,
			'display'        => 'standalone',
			'background_color' => '#f7f8f5',
			'theme_color'      => sanitize_hex_color( get_theme_mod( 'anre_integrity_color_primary', '#176b52' ) ) ?: '#176b52',
			'icons'          => array(
				array(
					'src'     => $icon_urls['192'],
					'sizes'   => '192x192',
					'type'    => 'image/png',
					'purpose' => 'any',
				),
				array(
					'src'     => $icon_urls['512'],
					'sizes'   => '512x512',
					'type'    => 'image/png',
					'purpose' => 'any',
				),
				array(
					'src'     => $icon_urls['512-maskable'],
					'sizes'   => '512x512',
					'type'    => 'image/png',
					'purpose' => 'maskable',
				),
			),
		);

		status_header( 200 );
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		header( 'Cache-Control: no-store, private, max-age=0' );
		echo wp_json_encode( $manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		exit;
	}

	if ( isset( $_GET['anre_integrity_service_worker'] ) ) {
		$service_worker = get_template_directory() . '/assets/js/service-worker.js';
		$source         = is_readable( $service_worker ) ? file_get_contents( $service_worker ) : false;
		if ( false === $source ) {
			status_header( 500 );
			exit;
		}

		$site_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/';
		$theme_uri = wp_json_encode( get_template_directory_uri(), JSON_UNESCAPED_SLASHES );
		status_header( 200 );
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Cache-Control: no-store, private, max-age=0' );
		header( 'Service-Worker-Allowed: ' . $site_path );
		header( 'X-Content-Type-Options: nosniff' );
		echo str_replace( '__ANRE_THEME_URI__', $theme_uri, $source );
		exit;
	}
}
add_action( 'template_redirect', 'anre_integrity_serve_pwa_resources', 0 );
