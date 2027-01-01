<?php
/**
 * EMC Theme — Khutbah Reflections archive (category: khutbah-reflections).
 * Every Jumu'ah khutbah summary in one place: the latest featured, the rest as cards.
 *
 * Optional post meta on each reflection: emc_khateeb (speaker), emc_khutbah_theme (short theme).
 *
 * @package emc-theme
 */

get_header();

$term  = get_queried_object();
$paged = max( 1, (int) get_query_var( 'paged' ) );

/**
 * Speaker and theme for a reflection, from post meta.
 *
 * @param int $post_id Post ID.
 * @return array{khateeb:string,theme:string}
 */
if ( ! function_exists( 'emc_khutbah_card_meta' ) ) :
function emc_khutbah_card_meta( $post_id ) {
	return array(
		'khateeb' => (string) get_post_meta( $post_id, 'emc_khateeb', true ),
		'theme'   => (string) get_post_meta( $post_id, 'emc_khutbah_theme', true ),
	);
}
endif;
?>

<section class="page-hero page-hero--archive khutbah-hero" aria-label="<?php esc_attr_e( 'Khutbah Reflections', 'emc-theme' ); ?>">
	<div class="container">
		<div class="page-hero-content">
			<span class="page-hero-badge">
				<i class="fas fa-mosque" aria-hidden="true"></i>
				<?php esc_html_e( 'Every Friday', 'emc-theme' ); ?>
			</span>
			<h1><?php echo esc_html( $term && ! empty( $term->name ) ? $term->name : __( 'Khutbah Reflections', 'emc-theme' ) ); ?></h1>
			<p>
				<?php
				$desc = $term ? term_description( $term ) : '';
				echo $desc ? wp_kses_post( wp_strip_all_tags( $desc ) ) : esc_html__( 'The message of each Jumu’ah khutbah at Essex Muslim Centre, with the Qur’an and hadith it drew on and the key lessons to take home.', 'emc-theme' );
				?>
			</p>
			<div class="khutbah-hero-actions">
				<a class="btn btn-primary" href="<?php echo esc_url( home_url( '/prayer-times/' ) ); ?>">
					<i class="far fa-clock" aria-hidden="true"></i>
					<?php esc_html_e( 'Jumu’ah times', 'emc-theme' ); ?>
				</a>
			</div>
		</div>
	</div>
</section>

<section class="section-padding khutbah-archive">
	<div class="container">
		<?php if ( have_posts() ) : ?>

			<?php
			$first = ( 1 === $paged );
			while ( have_posts() ) :
				the_post();
				$meta = emc_khutbah_card_meta( get_the_ID() );

				if ( $first ) :
					$first = false;
					?>
					<article <?php post_class( 'khutbah-feature' ); ?>>
						<a class="khutbah-feature-media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
							<?php
							if ( has_post_thumbnail() ) {
								the_post_thumbnail( 'large', array( 'loading' => 'eager', 'alt' => '' ) );
							} else {
								echo '<span class="khutbah-feature-placeholder"><i class="fas fa-book-quran"></i></span>';
							}
							?>
						</a>
						<div class="khutbah-feature-body">
							<span class="khutbah-label"><?php esc_html_e( 'Latest khutbah', 'emc-theme' ); ?></span>
							<time class="khutbah-date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
								<?php echo esc_html( get_the_date( 'l j F Y' ) ); ?>
							</time>
							<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<?php if ( $meta['khateeb'] ) : ?>
								<p class="khutbah-speaker"><i class="fas fa-user" aria-hidden="true"></i> <?php echo esc_html( $meta['khateeb'] ); ?></p>
							<?php endif; ?>
							<div class="khutbah-excerpt"><?php the_excerpt(); ?></div>
							<a class="btn btn-primary" href="<?php the_permalink(); ?>">
								<?php esc_html_e( 'Read the reflection', 'emc-theme' ); ?>
								<i class="fas fa-arrow-right" aria-hidden="true"></i>
							</a>
						</div>
					</article>

					<?php if ( $wp_query->post_count > 1 ) : ?>
						<h2 class="khutbah-section-title"><?php esc_html_e( 'Previous khutbahs', 'emc-theme' ); ?></h2>
						<div class="khutbah-grid">
					<?php endif; ?>
					<?php
					continue;
				endif;

				if ( 1 !== $paged && 0 === $wp_query->current_post ) {
					echo '<div class="khutbah-grid">';
				}
				?>
				<article <?php post_class( 'khutbah-card' ); ?>>
					<a class="khutbah-card-media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
						<?php
						if ( has_post_thumbnail() ) {
							the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) );
						} else {
							echo '<span class="khutbah-feature-placeholder"><i class="fas fa-book-quran"></i></span>';
						}
						?>
					</a>
					<div class="khutbah-card-body">
						<time class="khutbah-date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time>
						<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						<?php if ( $meta['khateeb'] ) : ?>
							<p class="khutbah-speaker"><i class="fas fa-user" aria-hidden="true"></i> <?php echo esc_html( $meta['khateeb'] ); ?></p>
						<?php endif; ?>
					</div>
				</article>
				<?php
			endwhile;

			if ( ( 1 === $paged && $wp_query->post_count > 1 ) || ( 1 !== $paged ) ) {
				echo '</div>';
			}

			the_posts_pagination(
				array(
					'mid_size'  => 2,
					'prev_text' => '<i class="fas fa-arrow-left" aria-hidden="true"></i> ' . __( 'Newer', 'emc-theme' ),
					'next_text' => __( 'Older', 'emc-theme' ) . ' <i class="fas fa-arrow-right" aria-hidden="true"></i>',
				)
			);
			?>

		<?php else : ?>
			<div class="khutbah-empty">
				<i class="fas fa-book-quran" aria-hidden="true"></i>
				<h2><?php esc_html_e( 'Reflections are coming soon', 'emc-theme' ); ?></h2>
				<p><?php esc_html_e( 'A summary of each Friday khutbah will appear here.', 'emc-theme' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
