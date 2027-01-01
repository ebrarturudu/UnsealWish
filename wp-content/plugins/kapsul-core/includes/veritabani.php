<?php
/**
 * Özel tablolar.
 *
 * @package kapsul-core
 */

defined( 'ABSPATH' ) || exit;

// Tablo yapısı değişince artır; tablolar bir sonraki istekte güncellenir.
define( 'KAPSUL_CORE_DB_SURUM', '3' );

/**
 * Tablo adını verir.
 *
 * @param string $ad 'kapsul', 'tahmin' veya 'not'.
 * @return string
 */
function kapsul_core_tablo( $ad ) {
	global $wpdb;
	return $wpdb->prefix . 'kapsul_' . $ad;
}

/**
 * Tabloları kurar veya günceller.
 */
function kapsul_core_tablolari_kur() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$kapsul   = kapsul_core_tablo( 'kapsul' );
	$tahmin   = kapsul_core_tablo( 'tahmin' );
	$not      = kapsul_core_tablo( 'not' );
	$karakter = $wpdb->get_charset_collate();

	// dbDelta biçime duyarlıdır: PRIMARY KEY sonrasında iki boşluk olmalı.
	dbDelta(
		"CREATE TABLE $kapsul (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slug varchar(32) NOT NULL,
			sahip_anahtari_hash char(64) NOT NULL,
			takma_ad varchar(60) NOT NULL,
			sorular text,
			cevaplar text NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug)
		) $karakter;"
	);
	dbDelta(
		"CREATE TABLE $tahmin (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			kapsul_id bigint(20) unsigned NOT NULL,
			takma_ad varchar(60) NOT NULL,
			cevaplar text NOT NULL,
			puan tinyint(3) unsigned NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY siralama (kapsul_id,puan,id)
		) $karakter;"
	);
	dbDelta(
		"CREATE TABLE $not (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			kapsul_id bigint(20) unsigned NOT NULL,
			yazan varchar(60) NOT NULL,
			metin text NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY kapsul_id (kapsul_id)
		) $karakter;"
	);

	// Kurulum yarım kaldıysa sürümü yazma ki sonraki istekte yeniden denensin.
	foreach ( array( $kapsul, $tahmin, $not ) as $tablo ) {
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $tablo ) ) ) !== $tablo ) {
			return;
		}
	}
	if ( ! $wpdb->get_var( "SHOW COLUMNS FROM $kapsul LIKE 'sorular'" ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return;
	}
	update_option( 'kapsul_core_db_surum', KAPSUL_CORE_DB_SURUM );
}

/**
 * FTP ile güncellemede etkinleştirme kancası çalışmaz; sürümü burada denetler.
 */
function kapsul_core_tablo_surumunu_denetle() {
	if ( get_option( 'kapsul_core_db_surum' ) !== KAPSUL_CORE_DB_SURUM ) {
		kapsul_core_tablolari_kur();
	}
}
add_action( 'init', 'kapsul_core_tablo_surumunu_denetle' );
