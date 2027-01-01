<?php
/**
 * Plugin Name: Kapsül Core
 * Description: 2027 Tahmin Kapsülü'nün işlevleri. Kısa kodlar: [kapsul_pasta], [kapsul_olustur], [kapsul_oyna]
 * Version: 0.4.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Text Domain: kapsul-core
 *
 * @package kapsul-core
 */

defined( 'ABSPATH' ) || exit;

define( 'KAPSUL_CORE_SURUM', '0.4.0' );

require_once __DIR__ . '/includes/sorular.php';
require_once __DIR__ . '/includes/veritabani.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/notlar.php';
require_once __DIR__ . '/includes/arayuz.php';
require_once __DIR__ . '/includes/yonetim.php';

register_activation_hook( __FILE__, 'kapsul_core_tablolari_kur' );

/**
 * Pasta dosyalarını kaydeder; stili yalnızca kısa kodun olduğu sayfada yükler.
 */
function kapsul_core_pasta_dosyalari() {
	wp_register_style( 'kapsul-pasta', plugins_url( 'assets/pasta.css', __FILE__ ), array(), KAPSUL_CORE_SURUM );
	wp_register_script(
		'kapsul-pasta',
		plugins_url( 'assets/pasta.js', __FILE__ ),
		array(),
		KAPSUL_CORE_SURUM,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	// Stil <head> içinde yüklensin ki sayfa biçimsiz görünüp zıplamasın.
	$yazi = get_post();
	if ( is_singular() && $yazi && has_shortcode( $yazi->post_content, 'kapsul_pasta' ) ) {
		wp_enqueue_style( 'kapsul-pasta' );
	}
}
add_action( 'wp_enqueue_scripts', 'kapsul_core_pasta_dosyalari' );

/**
 * [kapsul_pasta] kısa kodu. Maddeler tarayıcıda kalır, sunucuya gönderilmez.
 *
 * @return string
 */
function kapsul_core_pasta_kisa_kodu() {
	wp_enqueue_style( 'kapsul-pasta' );
	wp_enqueue_script( 'kapsul-pasta' );

	$kimlik = wp_unique_id( 'kapsul-pasta-' );

	ob_start();
	?>
	<div class="kapsul-pasta">
		<noscript><p>Pastayı hazırlamak için tarayıcında JavaScript açık olmalı.</p></noscript>

		<form class="kp-form" autocomplete="off">
			<fieldset class="kp-modlar">
				<legend>Bu pasta ne için?</legend>
				<label><input type="radio" name="<?php echo esc_attr( $kimlik ); ?>-mod" value="basardim" checked><span>Başardıklarım</span></label>
				<label><input type="radio" name="<?php echo esc_attr( $kimlik ); ?>-mod" value="basaramadim"><span>Başaramadıklarım</span></label>
			</fieldset>

			<label class="kp-etiket" for="<?php echo esc_attr( $kimlik ); ?>-madde">Bir madde yaz, pastaya mum olsun</label>
			<div class="kp-satir">
				<input class="kp-madde" id="<?php echo esc_attr( $kimlik ); ?>-madde" type="text" maxlength="80" enterkeyhint="done">
				<button class="kp-dugme" type="submit">Ekle</button>
			</div>
			<p class="kp-sayac"></p>
		</form>

		<div class="kp-sahne">
			<div class="kp-mumlar" role="group" aria-label="Pastadaki mumlar"></div>
			<div class="kp-govde" aria-hidden="true"><span>2026</span></div>
			<div class="kp-tabak" aria-hidden="true"></div>
			<div class="kp-konfeti" aria-hidden="true"></div>
		</div>

		<p class="kp-durum" role="status"></p>

		<div class="kp-bitti" hidden>
			<button class="kp-dugme kp-indir" type="button">Görseli indir</button>
			<button class="kp-dugme kp-ikincil kp-yak" type="button">Mumları yeniden yak</button>
			<div class="kp-onizleme" hidden>
				<p>İndirme başlamadıysa görsele basılı tutup kaydedebilirsin.</p>
				<img alt="Yıl sonu pastası görseli">
			</div>
		</div>

		<ol class="kp-liste"></ol>
		<p class="kp-gizlilik">Yazdıkların yalnızca bu sayfada durur; kaydedilmez, sayfayı yenileyince silinir.</p>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'kapsul_pasta', 'kapsul_core_pasta_kisa_kodu' );
