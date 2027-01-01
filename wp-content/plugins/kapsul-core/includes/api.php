<?php
/**
 * REST API: /wp-json/kapsul/v1
 *
 * Uçlar girişsizdir ve kullanıcı oturumuyla işlem yapmaz; bu yüzden nonce yerine
 * şema doğrulaması, honeypot ve istek sınırı kullanılır.
 *
 * @package kapsul-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Uçları kaydeder.
 */
function kapsul_core_api_kaydet() {
	$denetim = array(
		'validate_callback' => 'rest_validate_request_arg',
		'sanitize_callback' => 'rest_sanitize_request_arg',
	);
	$form    = array(
		'takma_ad' => $denetim + array(
			'type'      => 'string',
			'required'  => true,
			'minLength' => 1,
			'maxLength' => 30,
		),
		'cevaplar' => $denetim + array(
			'type'     => 'array',
			'required' => true,
			'minItems' => KAPSUL_CORE_SORU_SAYISI,
			'maxItems' => KAPSUL_CORE_SORU_SAYISI,
			'items'    => array( 'type' => 'boolean' ),
		),
		// Honeypot: insanlar bu alanı görmez, dolu gelirse istek reddedilir.
		'web'      => $denetim + array(
			'type'      => 'string',
			'default'   => '',
			'maxLength' => 0,
		),
	);

	register_rest_route(
		'kapsul/v1',
		'/kapsul',
		array(
			'methods'             => 'POST',
			'callback'            => 'kapsul_core_api_olustur',
			'permission_callback' => '__return_true',
			'args'                => $form + array(
				'sorular' => $denetim + array(
					'type'     => 'array',
					'default'  => kapsul_core_varsayilan_sorular(),
					'minItems' => KAPSUL_CORE_SORU_SAYISI,
					'maxItems' => KAPSUL_CORE_SORU_SAYISI,
					'items'    => array( 'type' => 'string' ),
				),
			),
		)
	);
	register_rest_route(
		'kapsul/v1',
		'/kapsul/(?P<slug>[a-f0-9]{16})',
		array(
			'methods'             => 'GET',
			'callback'            => 'kapsul_core_api_oku',
			'permission_callback' => '__return_true',
		)
	);
	register_rest_route(
		'kapsul/v1',
		'/kapsul/(?P<slug>[a-f0-9]{16})/tahmin',
		array(
			'methods'             => 'POST',
			'callback'            => 'kapsul_core_api_tahmin',
			'permission_callback' => '__return_true',
			'args'                => $form,
		)
	);
}
add_action( 'rest_api_init', 'kapsul_core_api_kaydet' );

/**
 * IP başına saatlik istek sınırı. IP saklanmaz, tuzlu özeti geçici tutulur.
 *
 * @param string $tur      İşlem adı.
 * @param int    $en_fazla Saatlik sınır.
 * @return true|WP_Error
 */
function kapsul_core_istek_siniri( $tur, $en_fazla ) {
	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ikili  = filter_var( $ip, FILTER_VALIDATE_IP ) ? inet_pton( $ip ) : '';
	// Bir IPv6 kullanıcısı bütün /64 bloğuna sahiptir; ilk 8 baytı say.
	$ikili   = 16 === strlen( $ikili ) ? substr( $ikili, 0, 8 ) : $ikili;
	$anahtar = 'kapsul_' . $tur . '_' . substr( hash_hmac( 'sha256', $ikili, wp_salt() ), 0, 32 );

	$kayit = get_transient( $anahtar );
	if ( ! is_array( $kayit ) || $kayit['bitis'] <= time() ) {
		$kayit = array(
			'sayi'  => 0,
			'bitis' => time() + HOUR_IN_SECONDS,
		);
	}
	if ( $kayit['sayi'] >= $en_fazla ) {
		return new WP_Error(
			'kapsul_cok_istek',
			'Çok fazla deneme yapıldı. Biraz sonra tekrar dene.',
			array( 'status' => 429 )
		);
	}
	++$kayit['sayi'];
	set_transient( $anahtar, $kayit, max( 1, $kayit['bitis'] - time() ) );
	return true;
}

/**
 * Tek satırlık düz metin. sanitize_text_field() "<3" yazısını "&lt;3" yapar; çıktıda ayrıca
 * kaçışlandığı için burada geri çevrilir.
 *
 * @param string $metin Ham metin.
 * @return string
 */
function kapsul_core_duz_metin( $metin ) {
	return trim( wp_specialchars_decode( sanitize_text_field( $metin ), ENT_NOQUOTES ) );
}

/**
 * Takma adı temizler.
 *
 * @param WP_REST_Request $istek İstek.
 * @return string|WP_Error
 */
function kapsul_core_takma_ad( $istek ) {
	$ad = kapsul_core_duz_metin( $istek['takma_ad'] );
	if ( '' === $ad ) {
		return new WP_Error( 'kapsul_takma_ad', 'Bir takma ad yaz.', array( 'status' => 400 ) );
	}
	return $ad;
}

/**
 * Slug ile kapsülü bulur.
 *
 * @param string $slug Kapsül kodu.
 * @return object|WP_Error
 */
function kapsul_core_kapsul_bul( $slug ) {
	global $wpdb;
	$tablo  = kapsul_core_tablo( 'kapsul' );
	$kapsul = $wpdb->get_row(
		$wpdb->prepare( "SELECT id, sahip_anahtari_hash, takma_ad, sorular, cevaplar FROM $tablo WHERE slug = %s", $slug ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	);
	if ( ! $kapsul ) {
		return new WP_Error( 'kapsul_yok', 'Bu kapsül bulunamadı.', array( 'status' => 404 ) );
	}
	return $kapsul;
}

/**
 * İlk 20 tahmin; eşit puanda önce gelen üstte.
 *
 * @param int $kapsul_id Kapsül id'si.
 * @return array[]
 */
function kapsul_core_siralama( $kapsul_id ) {
	global $wpdb;
	$tablo    = kapsul_core_tablo( 'tahmin' );
	$satirlar = $wpdb->get_results(
		$wpdb->prepare( "SELECT takma_ad, puan FROM $tablo WHERE kapsul_id = %d ORDER BY puan DESC, id ASC LIMIT 20", $kapsul_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	);
	return array_map(
		function ( $satir ) {
			return array(
				'takma_ad' => $satir->takma_ad,
				'puan'     => (int) $satir->puan,
			);
		},
		$satirlar
	);
}

/**
 * Kayıt hatası.
 *
 * @return WP_Error
 */
function kapsul_core_kayit_hatasi() {
	return new WP_Error( 'kapsul_kayit', 'Kaydedilemedi. Biraz sonra tekrar dene.', array( 'status' => 500 ) );
}

/**
 * POST /kapsul
 *
 * @param WP_REST_Request $istek İstek.
 * @return WP_REST_Response|WP_Error
 */
function kapsul_core_api_olustur( $istek ) {
	global $wpdb;
	$ad = kapsul_core_takma_ad( $istek );
	if ( is_wp_error( $ad ) ) {
		return $ad;
	}
	$sorular = kapsul_core_sorulari_dogrula( $istek['sorular'] );
	if ( is_wp_error( $sorular ) ) {
		return $sorular;
	}
	$sinir = kapsul_core_istek_siniri( 'olustur', 10 );
	if ( is_wp_error( $sinir ) ) {
		return $sinir;
	}

	$slug    = bin2hex( random_bytes( 8 ) );
	$anahtar = bin2hex( random_bytes( 16 ) );
	$eklendi = $wpdb->insert(
		kapsul_core_tablo( 'kapsul' ),
		array(
			'slug'                => $slug,
			'sahip_anahtari_hash' => hash( 'sha256', $anahtar ),
			'takma_ad'            => $ad,
			'sorular'             => wp_json_encode( $sorular ),
			'cevaplar'            => wp_json_encode( $istek['cevaplar'] ),
			'created_at'          => current_time( 'mysql', true ),
		),
		'%s'
	);
	if ( ! $eklendi ) {
		return kapsul_core_kayit_hatasi();
	}

	// Sahip anahtarı yalnızca bu yanıtta görünür.
	$yanit = new WP_REST_Response(
		array(
			'slug'           => $slug,
			'sahip_anahtari' => $anahtar,
		),
		201
	);
	$yanit->header( 'Cache-Control', 'no-store' );
	return $yanit;
}

/**
 * GET /kapsul/{slug}. Cevaplar dönmez.
 *
 * @param WP_REST_Request $istek İstek.
 * @return WP_REST_Response|WP_Error
 */
function kapsul_core_api_oku( $istek ) {
	$kapsul = kapsul_core_kapsul_bul( $istek['slug'] );
	if ( is_wp_error( $kapsul ) ) {
		return $kapsul;
	}
	$yanit = new WP_REST_Response(
		array(
			'takma_ad'    => $kapsul->takma_ad,
			'sorular'     => kapsul_core_soru_metinleri( $kapsul->sorular ),
			'siralama'    => kapsul_core_siralama( $kapsul->id ),
			'notlar_acik' => ! kapsul_core_nota_kalan(),
		)
	);
	$yanit->header( 'Cache-Control', 'no-store' );
	return $yanit;
}

/**
 * POST /kapsul/{slug}/tahmin. Yalnızca toplam puan döner, hangi cevabın tuttuğu dönmez.
 *
 * @param WP_REST_Request $istek İstek.
 * @return WP_REST_Response|WP_Error
 */
function kapsul_core_api_tahmin( $istek ) {
	global $wpdb;
	$ad = kapsul_core_takma_ad( $istek );
	if ( is_wp_error( $ad ) ) {
		return $ad;
	}
	$sinir = kapsul_core_istek_siniri( 'tahmin', 60 );
	if ( is_wp_error( $sinir ) ) {
		return $sinir;
	}
	$kapsul = kapsul_core_kapsul_bul( $istek['slug'] );
	if ( is_wp_error( $kapsul ) ) {
		return $kapsul;
	}

	$tahminler = $istek['cevaplar'];
	$puan      = 0;
	foreach ( json_decode( $kapsul->cevaplar, true ) as $i => $cevap ) {
		if ( $cevap === $tahminler[ $i ] ) {
			++$puan;
		}
	}

	$eklendi = $wpdb->insert(
		kapsul_core_tablo( 'tahmin' ),
		array(
			'kapsul_id'  => $kapsul->id,
			'takma_ad'   => $ad,
			'cevaplar'   => wp_json_encode( $tahminler ),
			'puan'       => $puan,
			'created_at' => current_time( 'mysql', true ),
		),
		array( '%d', '%s', '%s', '%d', '%s' )
	);
	if ( ! $eklendi ) {
		return kapsul_core_kayit_hatasi();
	}

	return new WP_REST_Response(
		array(
			'puan'     => $puan,
			'siralama' => kapsul_core_siralama( $kapsul->id ),
		),
		201
	);
}
