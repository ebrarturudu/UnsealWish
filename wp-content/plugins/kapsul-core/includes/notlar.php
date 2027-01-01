<?php
/**
 * Gelecek notları: 31 Aralık 2027'ye kadar kilitli.
 *
 * @package kapsul-core
 */

defined( 'ABSPATH' ) || exit;

define( 'KAPSUL_CORE_NOT_ACILIS', '2027-12-31 00:00:00' );
define( 'KAPSUL_CORE_NOT_UZUNLUK', 500 );
define( 'KAPSUL_CORE_NOT_SINIRI', 200 );

/**
 * Notların açılmasına kalan saniye; 0 ise açıktır. WordPress'in saat dilimi ayarına bağlı değildir.
 *
 * @param int|null $simdi Unix zamanı; verilmezse sunucu saati.
 * @return int
 */
function kapsul_core_nota_kalan( $simdi = null ) {
	$acilis = new DateTimeImmutable( KAPSUL_CORE_NOT_ACILIS, new DateTimeZone( 'Europe/Istanbul' ) );
	return max( 0, $acilis->getTimestamp() - ( null === $simdi ? time() : $simdi ) );
}

/**
 * Not uçlarını kaydeder.
 */
function kapsul_core_not_api_kaydet() {
	$metin = array(
		'type'              => 'string',
		'required'          => true,
		'minLength'         => 1,
		'validate_callback' => 'rest_validate_request_arg',
		'sanitize_callback' => 'rest_sanitize_request_arg',
	);
	register_rest_route(
		'kapsul/v1',
		'/kapsul/(?P<slug>[a-f0-9]{16})/not',
		array(
			'methods'             => 'POST',
			'callback'            => 'kapsul_core_api_not_birak',
			'permission_callback' => '__return_true',
			'args'                => array(
				'takma_ad' => array( 'maxLength' => 30 ) + $metin,
				'metin'    => array( 'maxLength' => KAPSUL_CORE_NOT_UZUNLUK ) + $metin,
				// Honeypot.
				'web'      => array(
					'required'  => false,
					'default'   => '',
					'minLength' => 0,
					'maxLength' => 0,
				) + $metin,
			),
		)
	);
	register_rest_route(
		'kapsul/v1',
		'/kapsul/(?P<slug>[a-f0-9]{16})/notlar',
		array(
			'methods'             => 'GET',
			'callback'            => 'kapsul_core_api_notlar',
			'permission_callback' => 'kapsul_core_sahip_mi',
		)
	);
}
add_action( 'rest_api_init', 'kapsul_core_not_api_kaydet' );

/**
 * Sahip anahtarını denetler. Anahtar adreste değil başlıkta gelir; böylece erişim kayıtlarına yazılmaz.
 *
 * @param WP_REST_Request $istek İstek.
 * @return true|WP_Error
 */
function kapsul_core_sahip_mi( $istek ) {
	$kapsul = kapsul_core_kapsul_bul( $istek['slug'] );
	if ( is_wp_error( $kapsul ) ) {
		return $kapsul;
	}
	if ( ! hash_equals( $kapsul->sahip_anahtari_hash, hash( 'sha256', (string) $istek->get_header( 'X-Kapsul-Anahtar' ) ) ) ) {
		return new WP_Error( 'kapsul_anahtar', 'Bu anahtar bu kapsüle ait değil.', array( 'status' => 403 ) );
	}
	return true;
}

/**
 * Bir kapsüldeki not sayısı.
 *
 * @param int $kapsul_id Kapsül id'si.
 * @return int
 */
function kapsul_core_not_sayisi( $kapsul_id ) {
	global $wpdb;
	$tablo = kapsul_core_tablo( 'not' );
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $tablo WHERE kapsul_id = %d", $kapsul_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * POST /kapsul/{slug}/not
 *
 * @param WP_REST_Request $istek İstek.
 * @return WP_REST_Response|WP_Error
 */
function kapsul_core_api_not_birak( $istek ) {
	global $wpdb;
	$ad = kapsul_core_takma_ad( $istek );
	if ( is_wp_error( $ad ) ) {
		return $ad;
	}
	// Etiketler silinmez ("<3" kalsın); metin yalnızca JSON olarak döner ve sayfaya textContent ile basılır.
	$metin = str_replace( array( "\r\n", "\r", "\t" ), array( "\n", "\n", ' ' ), wp_check_invalid_utf8( $istek['metin'] ) );
	$metin = trim( preg_replace( '/[\x00-\x09\x0B-\x1F\x7F]/', '', $metin ) );
	if ( '' === $metin ) {
		return new WP_Error( 'kapsul_not_bos', 'Önce notunu yaz.', array( 'status' => 400 ) );
	}
	if ( ! kapsul_core_nota_kalan() ) {
		return new WP_Error( 'kapsul_not_kapali', 'Notlar açıldı; artık yeni not bırakılamıyor.', array( 'status' => 403 ) );
	}
	$sinir = kapsul_core_istek_siniri( 'not', 20 );
	if ( is_wp_error( $sinir ) ) {
		return $sinir;
	}
	$kapsul = kapsul_core_kapsul_bul( $istek['slug'] );
	if ( is_wp_error( $kapsul ) ) {
		return $kapsul;
	}
	if ( kapsul_core_not_sayisi( $kapsul->id ) >= KAPSUL_CORE_NOT_SINIRI ) {
		return new WP_Error( 'kapsul_not_dolu', 'Bu kapsül notlarla doldu.', array( 'status' => 409 ) );
	}

	$eklendi = $wpdb->insert(
		kapsul_core_tablo( 'not' ),
		array(
			'kapsul_id'  => $kapsul->id,
			'yazan'      => $ad,
			'metin'      => $metin,
			'created_at' => current_time( 'mysql', true ),
		),
		array( '%d', '%s', '%s', '%s' )
	);
	return $eklendi ? new WP_REST_Response( array( 'kilitlendi' => true ), 201 ) : kapsul_core_kayit_hatasi();
}

/**
 * GET /kapsul/{slug}/notlar. Kilit açılmadan metinler veritabanından okunmaz bile.
 *
 * @param WP_REST_Request $istek İstek.
 * @return WP_REST_Response|WP_Error
 */
function kapsul_core_api_notlar( $istek ) {
	global $wpdb;
	$kapsul = kapsul_core_kapsul_bul( $istek['slug'] );
	if ( is_wp_error( $kapsul ) ) {
		return $kapsul;
	}
	$kalan = kapsul_core_nota_kalan();
	$veri  = array(
		'sayi'      => kapsul_core_not_sayisi( $kapsul->id ),
		'kalan_gun' => (int) ceil( $kalan / DAY_IN_SECONDS ),
	);
	if ( ! $kalan ) {
		$tablo          = kapsul_core_tablo( 'not' );
		$veri['notlar'] = $wpdb->get_results(
			$wpdb->prepare( "SELECT yazan, metin FROM $tablo WHERE kapsul_id = %d ORDER BY id ASC", $kapsul->id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}
	$yanit = new WP_REST_Response( $veri );
	$yanit->header( 'Cache-Control', 'no-store' );
	return $yanit;
}
