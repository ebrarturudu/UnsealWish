<?php
/**
 * Soru havuzu.
 *
 * @package kapsul-core
 */

defined( 'ABSPATH' ) || exit;

// Her kapsülde bu kadar soru olur; en fazla şu kadarını sahibi kendisi yazar.
define( 'KAPSUL_CORE_SORU_SAYISI', 10 );
define( 'KAPSUL_CORE_OZEL_SORU', 3 );
define( 'KAPSUL_CORE_OZEL_UZUNLUK', 80 );

/**
 * Hazır sorular: grup => anahtar => [ sahibin gördüğü, arkadaşının gördüğü ].
 *
 * Kapsüller anahtarları saklar: metni düzeltebilirsin ama anahtarı değiştirme veya silme.
 *
 * @return array[]
 */
function kapsul_core_havuz() {
	return array(
		'İş ve okul'          => array(
			'yeni-is'    => array( 'Yeni bir işe başlar mıyım?', 'Yeni bir işe başlar mı?' ),
			'sertifika'  => array( 'Ehliyet ya da sertifika alır mıyım?', 'Ehliyet ya da sertifika alır mı?' ),
			'zam'        => array( 'Terfi ya da zam alır mıyım?', 'Terfi ya da zam alır mı?' ),
			'yeni-dil'   => array( 'Yeni bir dil öğrenmeye başlar mıyım?', 'Yeni bir dil öğrenmeye başlar mı?' ),
			'kendi-isi'  => array( 'Kendi işimi kurar mıyım?', 'Kendi işini kurar mı?' ),
		),
		'Aşk ve arkadaşlık'   => array(
			'ask'        => array( 'Âşık olur muyum?', 'Âşık olur mu?' ),
			'evlilik'    => array( 'Nişanlanır ya da evlenir miyim?', 'Nişanlanır ya da evlenir mi?' ),
			'barisma'    => array( 'Küs olduğum biriyle barışır mıyım?', 'Küs olduğu biriyle barışır mı?' ),
			'yeni-dost'  => array( 'Yeni bir yakın arkadaş edinir miyim?', 'Yeni bir yakın arkadaş edinir mi?' ),
			'surpriz'    => array( 'Birine sürpriz parti yapar mıyım?', 'Birine sürpriz parti yapar mı?' ),
		),
		'Seyahat ve taşınma'  => array(
			'tasinma'    => array( 'Taşınır mıyım?', 'Taşınır mı?' ),
			'yurt-disi'  => array( 'Yurt dışına çıkar mıyım?', 'Yurt dışına çıkar mı?' ),
			'tek-tatil'  => array( 'Tek başıma tatile çıkar mıyım?', 'Tek başına tatile çıkar mı?' ),
			'kamp'       => array( 'Çadırda kamp yapar mıyım?', 'Çadırda kamp yapar mı?' ),
			'yeni-sehir' => array( 'Hiç gitmediğim bir şehri gezer miyim?', 'Hiç gitmediği bir şehri gezer mi?' ),
		),
		'Sağlık'              => array(
			'spor'       => array( 'Spora düzenli gider miyim?', 'Spora düzenli gider mi?' ),
			'erken'      => array( 'Erken kalkmayı alışkanlık yapar mıyım?', 'Erken kalkmayı alışkanlık yapar mı?' ),
			'kosu'       => array( 'Durmadan 5 kilometre koşar mıyım?', 'Durmadan 5 kilometre koşar mı?' ),
			'sekersiz'   => array( 'Bir ay şekersiz kalır mıyım?', 'Bir ay şekersiz kalır mı?' ),
			'evde-yemek' => array( 'Daha çok evde yemek yapar mıyım?', 'Daha çok evde yemek yapar mı?' ),
		),
		'Eğlence'             => array(
			'hobi'       => array( 'Yeni bir hobi edinir miyim?', 'Yeni bir hobi edinir mi?' ),
			'kitap'      => array( '10 kitap okur muyum?', '10 kitap okur mu?' ),
			'konser'     => array( 'Bir konsere gider miyim?', 'Bir konsere gider mi?' ),
			'dizi'       => array( 'Bir diziyi bir günde bitirir miyim?', 'Bir diziyi bir günde bitirir mi?' ),
			'enstruman'  => array( 'Bir enstrüman çalmayı öğrenir miyim?', 'Bir enstrüman çalmayı öğrenir mi?' ),
		),
		'Çılgın sorular'      => array(
			'sac'        => array( 'Saçımda büyük değişiklik yapar mıyım?', 'Saçında büyük değişiklik yapar mı?' ),
			'hayvan'     => array( 'Evcil hayvan sahiplenir miyim?', 'Evcil hayvan sahiplenir mi?' ),
			'dovme'      => array( 'Dövme yaptırır mıyım?', 'Dövme yaptırır mı?' ),
			'parasut'    => array( 'Yamaç paraşütü yapar mıyım?', 'Yamaç paraşütü yapar mı?' ),
			'unlu'       => array( 'Bir ünlüyle fotoğraf çektirir miyim?', 'Bir ünlüyle fotoğraf çektirir mi?' ),
		),
	);
}

/**
 * Hazır seçili gelen sorular. Soru havuzundan önce açılan kapsüllerin cevapları da
 * bu sıradadır; sırayı değiştirme.
 *
 * @return string[]
 */
function kapsul_core_varsayilan_sorular() {
	return array( 'yeni-is', 'tasinma', 'yurt-disi', 'hobi', 'spor', 'sac', 'sertifika', 'hayvan', 'kitap', 'konser' );
}

/**
 * Gelen soru listesini doğrular. Öğeler havuz anahtarı ya da "ozel:Soru metni" biçimindedir.
 *
 * @param string[] $sorular Tam olarak KAPSUL_CORE_SORU_SAYISI öğe.
 * @return string[]|WP_Error Temizlenmiş liste.
 */
function kapsul_core_sorulari_dogrula( $sorular ) {
	$havuz = array_merge( ...array_values( kapsul_core_havuz() ) );
	$temiz = array();
	$ozel  = 0;
	foreach ( $sorular as $soru ) {
		if ( 0 === strpos( $soru, 'ozel:' ) ) {
			$metin = kapsul_core_duz_metin( substr( $soru, 5 ) );
			if ( '' === $metin || mb_strlen( $metin ) > KAPSUL_CORE_OZEL_UZUNLUK || ++$ozel > KAPSUL_CORE_OZEL_SORU ) {
				return new WP_Error( 'kapsul_soru', 'Kendi sorularını kontrol et: en fazla 3 soru, her biri en çok 80 karakter.', array( 'status' => 400 ) );
			}
			$temiz[] = 'ozel:' . $metin;
		} elseif ( isset( $havuz[ $soru ] ) ) {
			$temiz[] = $soru;
		} else {
			return new WP_Error( 'kapsul_soru', 'Sorulardan biri tanınmadı. Sayfayı yenileyip tekrar dene.', array( 'status' => 400 ) );
		}
	}
	if ( count( array_unique( $temiz ) ) !== count( $temiz ) ) {
		return new WP_Error( 'kapsul_soru', 'Aynı soruyu iki kez seçemezsin.', array( 'status' => 400 ) );
	}
	return $temiz;
}

/**
 * Kapsülün sorularını arkadaşının göreceği biçimde verir.
 *
 * @param string|null $json Kayıtlı liste; eski kapsüllerde boştur.
 * @return string[]
 */
function kapsul_core_soru_metinleri( $json ) {
	$sorular = $json ? json_decode( $json, true ) : kapsul_core_varsayilan_sorular();
	$havuz   = array_merge( ...array_values( kapsul_core_havuz() ) );
	return array_map(
		function ( $soru ) use ( $havuz ) {
			return 0 === strpos( $soru, 'ozel:' ) ? substr( $soru, 5 ) : $havuz[ $soru ][1];
		},
		$sorular
	);
}
