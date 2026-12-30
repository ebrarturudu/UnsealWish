<?php
/**
 * Kapsül 2027 tema kurulumu.
 *
 * @package kapsul-2027
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tema desteklerini tanımlar.
 */
function kapsul_2027_kurulum() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'kapsul_2027_kurulum' );

/**
 * Tema stilini yükler.
 */
function kapsul_2027_stiller() {
	wp_enqueue_style( 'kapsul-2027', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'kapsul_2027_stiller' );
