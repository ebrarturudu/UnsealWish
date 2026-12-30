<?php
/**
 * Varsayılan şablon: yazı listesi, tekil yazı ve bulunamadı durumu.
 *
 * @package kapsul-2027
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( have_posts() ) :
	while ( have_posts() ) :
		the_post();
		$kapsul_baslik = wp_strip_all_tags( get_the_title() );
		?>
		<article <?php post_class(); ?>>
			<?php if ( is_singular() ) : ?>
				<h1 class="sayfa-baslik"><?php echo esc_html( $kapsul_baslik ); ?></h1>
				<?php the_content(); ?>
			<?php else : ?>
				<h2><a href="<?php echo esc_url( get_permalink() ); ?>"><?php echo esc_html( $kapsul_baslik ); ?></a></h2>
				<?php the_excerpt(); ?>
			<?php endif; ?>
		</article>
		<?php
	endwhile;
	the_posts_pagination();
else :
	?>
	<h1 class="sayfa-baslik">Burada bir şey yok</h1>
	<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana sayfaya dön</a></p>
	<?php
endif;

get_footer();
