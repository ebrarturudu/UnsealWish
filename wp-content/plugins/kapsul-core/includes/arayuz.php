<?php
/**
 * [kapsul_olustur] ve [kapsul_oyna] kısa kodları.
 *
 * @package kapsul-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Açık olan tekil sayfada verilen kısa kod var mı?
 *
 * @param string $kod Kısa kod adı.
 * @return bool
 */
function kapsul_core_sayfada_var( $kod ) {
	$yazi = get_post();
	return is_singular() && $yazi && has_shortcode( $yazi->post_content, $kod );
}

/**
 * Dosyaları kaydeder; stili yalnızca ilgili sayfalarda yükler.
 */
function kapsul_core_oyun_dosyalari() {
	$ana = dirname( __DIR__ ) . '/kapsul-core.php';
	wp_register_style( 'kapsul-oyun', plugins_url( 'assets/oyun.css', $ana ), array(), KAPSUL_CORE_SURUM );
	wp_register_script(
		'kapsul-oyun',
		plugins_url( 'assets/oyun.js', $ana ),
		array(),
		KAPSUL_CORE_SURUM,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	if ( kapsul_core_sayfada_var( 'kapsul_olustur' ) || kapsul_core_sayfada_var( 'kapsul_oyna' ) ) {
		wp_enqueue_style( 'kapsul-oyun' );
	}
}
add_action( 'wp_enqueue_scripts', 'kapsul_core_oyun_dosyalari' );

/**
 * Kişiye özel kapsül linkleri arama motorlarına girmesin.
 *
 * @param array $robots Robots yönergeleri.
 * @return array
 */
function kapsul_core_robots( $robots ) {
	if ( isset( $_GET['k'] ) && kapsul_core_sayfada_var( 'kapsul_oyna' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return wp_robots_no_robots( $robots );
	}
	return $robots;
}
add_filter( 'wp_robots', 'kapsul_core_robots' );

/**
 * Kısa kodda verilen yolu ("/oyna/") veya tam adresi URL'ye çevirir.
 *
 * @param string $yol Yol veya adres.
 * @return string
 */
function kapsul_core_sayfa_adresi( $yol ) {
	return preg_match( '#^https?://#i', $yol ) ? $yol : home_url( '/' . ltrim( $yol, '/' ) );
}

/**
 * Takma ad, honeypot ve gönder düğmesinden oluşan form. Soruları oyun.js yazar.
 *
 * @param string $dugme Düğme yazısı.
 */
function kapsul_core_form( $dugme ) {
	$kimlik = wp_unique_id( 'kapsul-form-' );
	?>
	<form class="ko-form" autocomplete="off">
		<label class="ko-etiket" for="<?php echo esc_attr( $kimlik ); ?>-ad">Takma adın</label>
		<input class="ko-girdi ko-ad" id="<?php echo esc_attr( $kimlik ); ?>-ad" type="text" maxlength="30" required>
		<div class="ko-sorular"></div>
		<div class="ko-gizli" aria-hidden="true">
			<label>Bu alanı boş bırak <input class="ko-web" type="text" tabindex="-1" autocomplete="off"></label>
		</div>
		<button class="ko-dugme" type="submit"><?php echo esc_html( $dugme ); ?></button>
		<p class="ko-hata" role="alert"></p>
	</form>
	<?php
}

/**
 * Soru seçicinin ihtiyaç duyduğu veri.
 *
 * @return array
 */
function kapsul_core_arayuz_verisi() {
	$gruplar = array();
	foreach ( kapsul_core_havuz() as $ad => $sorular ) {
		$gruplar[] = array(
			'ad'      => $ad,
			'sorular' => wp_list_pluck( $sorular, 0 ),
		);
	}
	return array(
		'gruplar'    => $gruplar,
		'varsayilan' => kapsul_core_varsayilan_sorular(),
		'ozelSinir'  => KAPSUL_CORE_OZEL_SORU,
	);
}

/**
 * [kapsul_olustur oyna="/oyna/"]
 *
 * @param array|string $ozellikler Kısa kod özellikleri.
 * @return string
 */
function kapsul_core_olustur_kisa_kodu( $ozellikler ) {
	$ozellikler = shortcode_atts( array( 'oyna' => '/oyna/' ), $ozellikler, 'kapsul_olustur' );
	wp_enqueue_style( 'kapsul-oyun' );
	wp_enqueue_script( 'kapsul-oyun' );

	ob_start();
	?>
	<div class="kapsul-oyun" data-kapsul="olustur" data-api="<?php echo esc_url( rest_url( 'kapsul/v1/kapsul' ) ); ?>" data-oyna="<?php echo esc_url( kapsul_core_sayfa_adresi( $ozellikler['oyna'] ) ); ?>">
		<noscript><p>Kapsül açmak için tarayıcında JavaScript açık olmalı.</p></noscript>

		<div class="ko-form-bolumu" hidden>
			<p>2027'de neler olacak? Gizlice cevapla, linki paylaş; arkadaşların seni ne kadar tanıyor görelim.</p>
			<p>Beğenmediğin soruyu değiştirebilir, en fazla <?php echo esc_html( KAPSUL_CORE_OZEL_SORU ); ?> tanesini kendin yazabilirsin.</p>
			<?php kapsul_core_form( 'Kapsülü kilitle' ); ?>
		</div>

		<dialog class="ko-secici" aria-label="Soru seç">
			<form class="ko-ozel-form" autocomplete="off">
				<label class="ko-etiket">Kendi sorunu yaz
					<input class="ko-girdi ko-ozel" type="text" maxlength="<?php echo esc_attr( KAPSUL_CORE_OZEL_UZUNLUK ); ?>" placeholder="Ayşe maratona katılır mı?">
				</label>
				<p class="ko-ozel-not">Arkadaşının okuyacağı gibi yaz.</p>
				<button class="ko-dugme" type="submit">Bu soruyu kullan</button>
			</form>
			<div class="ko-havuz"></div>
			<button class="ko-dugme ko-ikincil ko-vazgec" type="button">Vazgeç</button>
		</dialog>
		<script type="application/json" class="ko-veri"><?php echo wp_json_encode( kapsul_core_arayuz_verisi(), JSON_HEX_TAG | JSON_HEX_AMP ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>

		<div class="ko-sonuc" hidden>
			<div class="ko-kapsul" aria-hidden="true"><span class="ko-kapak"></span><span class="ko-govde"></span><span class="ko-kilit"></span></div>
			<h2 class="ko-baslik" tabindex="-1">Kapsülün hazır!</h2>
			<label class="ko-etiket">Arkadaşlarına gönder
				<input class="ko-girdi ko-link" type="text" readonly>
			</label>
			<div class="ko-dugmeler">
				<button class="ko-dugme ko-paylas" type="button" hidden>Paylaş</button>
				<button class="ko-dugme ko-kopyala" type="button" data-kaynak=".ko-link">Linki kopyala</button>
				<a class="ko-dugme ko-ikincil ko-git" href="#">Kapsülüme git</a>
			</div>

			<div class="ko-anahtar-kutusu">
				<label class="ko-etiket">Sahip anahtarın (kimseyle paylaşma)
					<input class="ko-girdi ko-anahtar" type="text" readonly>
				</label>
				<p>Bu anahtarı bir yere kaydet. Notlarını başka bir telefonda yalnızca bununla açabilirsin. Kapsülün senin olduğunu yalnızca bu kanıtlar; kaybolursa geri getiremeyiz.</p>
				<button class="ko-dugme ko-ikincil ko-kopyala" type="button" data-kaynak=".ko-anahtar">Anahtarı kopyala</button>
			</div>

			<p class="ko-durum" role="status"></p>
			<button class="ko-dugme ko-ikincil ko-yeni" type="button">Yeni bir kapsül aç</button>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'kapsul_olustur', 'kapsul_core_olustur_kisa_kodu' );

/**
 * [kapsul_oyna olustur="/olustur/"]
 *
 * @param array|string $ozellikler Kısa kod özellikleri.
 * @return string
 */
function kapsul_core_oyna_kisa_kodu( $ozellikler ) {
	$ozellikler = shortcode_atts( array( 'olustur' => '/olustur/' ), $ozellikler, 'kapsul_oyna' );
	wp_enqueue_style( 'kapsul-oyun' );
	wp_enqueue_script( 'kapsul-oyun' );

	ob_start();
	?>
	<div class="kapsul-oyun" data-kapsul="oyna" data-api="<?php echo esc_url( rest_url( 'kapsul/v1/kapsul' ) ); ?>">
		<noscript><p>Tahmin etmek için tarayıcında JavaScript açık olmalı.</p></noscript>

		<h2 class="ko-baslik" tabindex="-1" hidden></h2>
		<p class="ko-puan" aria-hidden="true" hidden></p>
		<p class="ko-durum" role="status"></p>

		<div class="ko-form-bolumu" hidden>
			<p>Sence hangileri olacak? Tahmin et, sıralamaya gir.</p>
			<?php kapsul_core_form( 'Tahminimi gönder' ); ?>
		</div>

		<div class="ko-siralama" hidden>
			<h3>Onu en iyi kim tanıyor?</h3>
			<p class="ko-bos">Henüz tahmin yok.</p>
			<ol class="ko-liste"></ol>
		</div>

		<section class="ko-notlar" hidden>
			<h3>Gelecek notların</h3>
			<p class="ko-not-ozeti"></p>
			<ul class="ko-not-listesi"></ul>
		</section>

		<section class="ko-not-bolumu" hidden>
			<h3 class="ko-not-baslik"></h3>
			<form class="ko-not-formu" autocomplete="off">
				<label class="ko-etiket ko-yazan-alani">Adın
					<input class="ko-girdi ko-yazan" type="text" maxlength="30" required>
				</label>
				<label class="ko-etiket">Notun
					<textarea class="ko-girdi ko-metin" rows="4" maxlength="<?php echo esc_attr( KAPSUL_CORE_NOT_UZUNLUK ); ?>" required></textarea>
				</label>
				<div class="ko-gizli" aria-hidden="true">
					<label>Bu alanı boş bırak <input class="ko-web" type="text" tabindex="-1" autocomplete="off"></label>
				</div>
				<p>Not, 31 Aralık 2027’ye kadar kilitli kalır; sonra yalnızca kapsülün sahibine açılır.</p>
				<button class="ko-dugme" type="submit">Notu kilitle</button>
				<p class="ko-hata" role="alert"></p>
			</form>
			<p class="ko-not-durum" role="status"></p>
		</section>

		<a class="ko-dugme ko-ikincil" href="<?php echo esc_url( kapsul_core_sayfa_adresi( $ozellikler['olustur'] ) ); ?>">Sen de kapsül aç</a>

		<details class="ko-sahip" hidden>
			<summary>Bu kapsül senin mi?</summary>
			<form class="ko-sahip-formu" autocomplete="off">
				<label class="ko-etiket">Sahip anahtarın
					<input class="ko-girdi ko-sahip-anahtari" type="text" maxlength="40" autocapitalize="none" spellcheck="false" required>
				</label>
				<button class="ko-dugme" type="submit">Kapsülümü göster</button>
				<p class="ko-hata" role="alert"></p>
			</form>
		</details>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'kapsul_oyna', 'kapsul_core_oyna_kisa_kodu' );
