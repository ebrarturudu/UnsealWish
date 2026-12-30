<?php
/**
 * Tekil sayfa şablonu.
 *
 * @package kapsul-2027
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class(); ?>>
		<h1 class="sayfa-baslik"><?php echo esc_html( wp_strip_all_tags( get_the_title() ) ); ?></h1>
		<?php the_content(); ?>
	</article>
	<?php
endwhile;

get_footer();
