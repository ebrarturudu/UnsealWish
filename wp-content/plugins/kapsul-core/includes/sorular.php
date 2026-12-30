<?php
/**
 * Kapsül soruları.
 *
 * @package kapsul-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Soruların tek kaynağı. Cevaplar bu sırayla saklanır; sırayı değiştirme.
 *
 * @return array[] Her soruda 'ben' (kapsül sahibi) ve 'o' (arkadaşı) biçimi.
 */
function kapsul_core_sorular() {
	return array(
		array(
			'ben' => 'Yeni bir işe başlar mıyım?',
			'o'   => 'Yeni bir işe başlar mı?',
		),
		array(
			'ben' => 'Taşınır mıyım?',
			'o'   => 'Taşınır mı?',
		),
		array(
			'ben' => 'Yurt dışına çıkar mıyım?',
			'o'   => 'Yurt dışına çıkar mı?',
		),
		array(
			'ben' => 'Yeni bir hobi edinir miyim?',
			'o'   => 'Yeni bir hobi edinir mi?',
		),
		array(
			'ben' => 'Spora düzenli gider miyim?',
			'o'   => 'Spora düzenli gider mi?',
		),
		array(
			'ben' => 'Saçımda büyük değişiklik yapar mıyım?',
			'o'   => 'Saçında büyük değişiklik yapar mı?',
		),
		array(
			'ben' => 'Ehliyet ya da sertifika alır mıyım?',
			'o'   => 'Ehliyet ya da sertifika alır mı?',
		),
		array(
			'ben' => 'Evcil hayvan sahiplenir miyim?',
			'o'   => 'Evcil hayvan sahiplenir mi?',
		),
		array(
			'ben' => '10 kitap okur muyum?',
			'o'   => '10 kitap okur mu?',
		),
		array(
			'ben' => 'Bir konsere gider miyim?',
			'o'   => 'Bir konsere gider mi?',
		),
	);
}
