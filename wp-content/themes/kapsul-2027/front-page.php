<?php
/**
 * Ana sayfa: iki bölümün tanıtımı ve bağlantıları.
 *
 * @package kapsul-2027
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<h1 class="sayfa-baslik">2027’ye hazır mısın?</h1>
<p class="tanitim">Yeni yıl için küçük bir oyun, geçen yıl için küçük bir kutlama.</p>
<section class="kart">
	<span class="kart-simge" aria-hidden="true">💌</span>
	<h2>Tahmin kapsülü</h2>
	<p>2027’n hakkında 10 soruyu gizlice cevapla, linki arkadaşlarına gönder. Bakalım seni en iyi kim tanıyor?</p>
	<a class="kart-dugme" href="<?php echo esc_url( home_url( '/olustur/' ) ); ?>">Kapsülünü oluştur</a>
</section>
<section class="kart">
	<span class="kart-simge" aria-hidden="true">🎂</span>
	<h2>Yıl sonu pastası</h2>
	<p>2026’da başardıkların ya da başaramadıkların birer mum olsun. Mumları söndür, pastanı paylaş.</p>
	<a class="kart-dugme" href="<?php echo esc_url( home_url( '/pasta/' ) ); ?>">Pastanı hazırla</a>
</section>
<?php
get_footer();
