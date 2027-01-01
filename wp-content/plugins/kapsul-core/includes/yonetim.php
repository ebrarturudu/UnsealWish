<?php
/**
 * Yönetim ekranı: kapsülleri listele ve sil.
 *
 * @package kapsul-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menüyü ekler.
 */
function kapsul_core_yonetim_menusu() {
	add_menu_page( 'Kapsüller', 'Kapsüller', 'manage_options', 'kapsuller', 'kapsul_core_yonetim_sayfasi', 'dashicons-archive', 26 );
}
add_action( 'admin_menu', 'kapsul_core_yonetim_menusu' );

/**
 * Kapsül listesini basar. Cevaplar ve not metinleri burada da gösterilmez.
 */
function kapsul_core_yonetim_sayfasi() {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$sayfa  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$silen  = isset( $_GET['silindi'] );
	// phpcs:enable
	$adet   = 50;
	$kapsul = kapsul_core_tablo( 'kapsul' );
	$tahmin = kapsul_core_tablo( 'tahmin' );
	$not    = kapsul_core_tablo( 'not' );
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$toplam   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $kapsul" );
	$satirlar = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT k.id, k.slug, k.takma_ad, k.sorular, k.created_at, (SELECT COUNT(*) FROM $tahmin t WHERE t.kapsul_id = k.id) AS tahmin_sayisi,
			(SELECT COUNT(*) FROM $not n WHERE n.kapsul_id = k.id) AS not_sayisi
			FROM $kapsul k ORDER BY k.id DESC LIMIT %d OFFSET %d",
			$adet,
			( $sayfa - 1 ) * $adet
		)
	);
	// phpcs:enable
	?>
	<div class="wrap">
		<h1>Kapsüller</h1>
		<?php if ( $silen ) : ?>
			<div class="notice notice-success is-dismissible"><p>Kapsül, tahminleri ve notları silindi.</p></div>
		<?php endif; ?>
		<p><?php echo esc_html( 'Toplam ' . $toplam . ' kapsül. Uygunsuz ad veya soru görürsen kapsülü silebilirsin; silinen kapsül geri gelmez.' ); ?></p>
		<table class="widefat striped">
			<thead><tr><th>Takma ad</th><th>Kendi yazdığı sorular</th><th>Tahmin</th><th>Not</th><th>Tarih</th><th>İşlem</th></tr></thead>
			<tbody>
			<?php foreach ( $satirlar as $satir ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( add_query_arg( 'k', $satir->slug, home_url( '/oyna/' ) ) ); ?>"><?php echo esc_html( $satir->takma_ad ); ?></a></td>
					<td>
						<?php
						foreach ( $satir->sorular ? json_decode( $satir->sorular, true ) : array() as $soru ) {
							if ( 0 === strpos( $soru, 'ozel:' ) ) {
								echo esc_html( substr( $soru, 5 ) ) . '<br>';
							}
						}
						?>
					</td>
					<td><?php echo esc_html( $satir->tahmin_sayisi ); ?></td>
					<td><?php echo esc_html( $satir->not_sayisi ); ?></td>
					<td><?php echo esc_html( get_date_from_gmt( $satir->created_at, 'd.m.Y H:i' ) ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Bu kapsül, bütün tahminleri ve notları silinsin mi?');">
							<input type="hidden" name="action" value="kapsul_sil">
							<input type="hidden" name="id" value="<?php echo esc_attr( $satir->id ); ?>">
							<?php wp_nonce_field( 'kapsul_sil_' . $satir->id, '_wpnonce', true, true ); ?>
							<button class="button button-link-delete" type="submit">Sil</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		echo wp_kses_post(
			(string) paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%', admin_url( 'admin.php?page=kapsuller' ) ),
					'format'  => '',
					'current' => $sayfa,
					'total'   => (int) ceil( $toplam / $adet ),
				)
			)
		);
		?>
	</div>
	<?php
}

/**
 * Kapsülü, tahminlerini ve notlarını siler.
 */
function kapsul_core_kapsul_sil() {
	global $wpdb;
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Bu işlem için yetkin yok.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'kapsul_sil_' . $id );

	$wpdb->delete( kapsul_core_tablo( 'tahmin' ), array( 'kapsul_id' => $id ), '%d' );
	$wpdb->delete( kapsul_core_tablo( 'not' ), array( 'kapsul_id' => $id ), '%d' );
	$wpdb->delete( kapsul_core_tablo( 'kapsul' ), array( 'id' => $id ), '%d' );
	wp_safe_redirect( admin_url( 'admin.php?page=kapsuller&silindi=1' ) );
	exit;
}
add_action( 'admin_post_kapsul_sil', 'kapsul_core_kapsul_sil' );
