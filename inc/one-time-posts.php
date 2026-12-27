<?php
/**
 * One-time publishing of news posts shipped with the theme.
 *
 * Each entry is created once, on the first request after deploy, then never
 * touched again (a completion option records it). Editing or deleting the post
 * in WordPress afterwards is safe: it will not be recreated.
 *
 * @package EMC_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Posts to publish once. Files live under assets/content/{dir}/.
 *
 * @return array[]
 */
function emc_one_time_posts() {
	return array(
		array(
			'key'      => 'first_jumuah_2026',
			'dir'      => 'first-jumuah-2026',
			'title'    => 'Essex Muslim Centre Makes History: First Ever Jumu’ah Held at Dairy Farm Cottage',
			'slug'     => 'first-jumuah-essex-muslim-centre',
			'category' => 'community',
			'excerpt'  => 'On Friday 25 December 2026, around 240 worshippers filled Essex Muslim Centre at Dairy Farm Cottage, Cuton Hall Lane, as Jumu’ah prayers were held there for the very first time, across three congregations, in a building that has stood for some four hundred years.',
			'photo'    => 'first-jumuah-2026-1.jpg',
			'photo_alt' => 'Worshippers listening to the khutbah at the first Jumu’ah held at Essex Muslim Centre, Dairy Farm Cottage, Chelmsford, on 25 December 2026.',
		),
	);
}

/**
 * Pick the author: the account that wrote earlier news posts, else the first administrator.
 *
 * @return int
 */
function emc_one_time_post_author() {
	$previous = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	if ( $previous ) {
		$author = (int) get_post_field( 'post_author', $previous[0] );
		if ( $author && get_userdata( $author ) ) {
			return $author;
		}
	}
	$admins = get_users(
		array(
			'role'    => 'administrator',
			'number'  => 1,
			'orderby' => 'ID',
			'fields'  => 'ID',
		)
	);
	return $admins ? (int) $admins[0] : 0;
}

/**
 * Import a theme image into the media library.
 *
 * @param string $path Absolute file path inside the theme.
 * @param string $alt  Alt text.
 * @return int Attachment ID, or 0 on failure.
 */
function emc_one_time_import_image( $path, $alt ) {
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = wp_tempnam( basename( $path ) );
	if ( ! $tmp || ! copy( $path, $tmp ) ) {
		return 0;
	}
	$id = media_handle_sideload(
		array(
			'name'     => basename( $path ),
			'tmp_name' => $tmp,
		),
		0,
		$alt
	);
	if ( is_wp_error( $id ) ) {
		if ( file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return (int) $id;
}

/**
 * Publish each pending post once.
 */
function emc_publish_one_time_posts() {
	if ( wp_installing() || ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) ) {
		return;
	}

	foreach ( emc_one_time_posts() as $item ) {
		$done_key = 'emc_one_time_post_' . $item['key'];
		if ( get_option( $done_key ) ) {
			continue;
		}

		// Lock so two simultaneous first requests cannot both publish. A stale lock (10 min) is retried.
		$lock_key = $done_key . '_lock';
		if ( ! add_option( $lock_key, time(), '', 'no' ) ) {
			if ( time() - (int) get_option( $lock_key ) < 600 ) {
				continue;
			}
			update_option( $lock_key, time(), 'no' );
		}

		// Already exists (e.g. created by hand)? Just record it.
		$existing = get_page_by_path( $item['slug'], OBJECT, 'post' );
		if ( $existing ) {
			update_option( $done_key, (int) $existing->ID, 'no' );
			delete_option( $lock_key );
			continue;
		}

		$base    = EMC_DIR . '/assets/content/' . $item['dir'] . '/';
		$content = file_exists( $base . 'post.html' ) ? file_get_contents( $base . 'post.html' ) : '';
		if ( '' === trim( (string) $content ) ) {
			delete_option( $lock_key );
			continue;
		}

		$photo_id = emc_one_time_import_image( $base . $item['photo'], $item['photo_alt'] );
		if ( ! $photo_id ) {
			delete_option( $lock_key );
			continue; // Try again on a later request rather than publish without the photo.
		}
		$content = str_replace( '{{PHOTO_URL}}', esc_url( wp_get_attachment_url( $photo_id ) ), $content );

		$category = get_category_by_slug( $item['category'] );

		// The article uses inline styles like the earlier news posts; save it unfiltered.
		kses_remove_filters();
		$post_id = wp_insert_post(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => $item['title'],
				'post_name'     => $item['slug'],
				'post_content'  => $content,
				'post_excerpt'  => $item['excerpt'],
				'post_author'   => emc_one_time_post_author(),
				'post_category' => $category ? array( (int) $category->term_id ) : array(),
			),
			true
		);
		kses_init(); // Restore the normal filters for the rest of the request.

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			delete_option( $lock_key );
			continue;
		}

		set_post_thumbnail( $post_id, $photo_id );
		wp_update_post(
			array(
				'ID'          => $photo_id,
				'post_parent' => $post_id,
			)
		);

		update_option( $done_key, (int) $post_id, 'no' );
		delete_option( $lock_key );

		do_action( 'litespeed_purge_all' ); // Show the new post in cached listings straight away.
	}
}
add_action( 'init', 'emc_publish_one_time_posts', 99 );

/**
 * One-time additions to posts published above (e.g. a photo gallery sent later).
 * Each runs once; it is skipped if its marker is already in the post.
 *
 * @return array[]
 */
function emc_one_time_post_updates() {
	return array(
		array(
			'key'       => 'first_jumuah_2026_gallery',
			'post_key'  => 'first_jumuah_2026',
			'dir'       => 'first-jumuah-2026',
			'snippet'   => 'gallery.html',
			'marker'    => 'emc-event-gallery',
			'photo'     => 'first-jumuah-2026-2.jpg',
			'photo_alt' => 'Worshippers standing in rows for Jumu’ah salah at Essex Muslim Centre, 25 December 2026.',
		),
		array(
			'key'      => 'first_jumuah_2026_wording_guaranteed',
			'post_key' => 'first_jumuah_2026',
			'marker'   => 'that none of us is guaranteed?',
			'replace'  => array( 'that none of us is promised?' => 'that none of us is guaranteed?' ),
		),
	);
}

/**
 * Apply each pending post update once.
 */
function emc_apply_one_time_post_updates() {
	if ( wp_installing() || ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) ) {
		return;
	}

	foreach ( emc_one_time_post_updates() as $item ) {
		$done_key = 'emc_one_time_update_' . $item['key'];
		if ( get_option( $done_key ) ) {
			continue;
		}
		$post_id = (int) get_option( 'emc_one_time_post_' . $item['post_key'] );
		$post    = $post_id ? get_post( $post_id ) : null;
		if ( ! $post ) {
			continue; // The post is not published yet; try again later.
		}
		if ( false !== strpos( $post->post_content, $item['marker'] ) ) {
			update_option( $done_key, 1, 'no' );
			continue;
		}

		$lock_key = $done_key . '_lock';
		if ( ! add_option( $lock_key, time(), '', 'no' ) ) {
			if ( time() - (int) get_option( $lock_key ) < 600 ) {
				continue;
			}
			update_option( $lock_key, time(), 'no' );
		}

		// Wording change: swap text in place.
		if ( ! empty( $item['replace'] ) ) {
			$content = str_replace( array_keys( $item['replace'] ), array_values( $item['replace'] ), $post->post_content );
			if ( $content !== $post->post_content ) {
				kses_remove_filters();
				$result = wp_update_post(
					array(
						'ID'           => $post_id,
						'post_content' => $content,
					),
					true
				);
				kses_init();
				if ( is_wp_error( $result ) || ! $result ) {
					delete_option( $lock_key );
					continue;
				}
				do_action( 'litespeed_purge_all' );
			}
			// Done either way: if the old text was edited away in WordPress, leave the post alone.
			update_option( $done_key, 1, 'no' );
			delete_option( $lock_key );
			continue;
		}

		$base    = EMC_DIR . '/assets/content/' . $item['dir'] . '/';
		$snippet = file_exists( $base . $item['snippet'] ) ? file_get_contents( $base . $item['snippet'] ) : '';
		$photo   = $snippet ? emc_one_time_import_image( $base . $item['photo'], $item['photo_alt'] ) : 0;
		if ( ! $photo ) {
			delete_option( $lock_key );
			continue;
		}
		wp_update_post(
			array(
				'ID'          => $photo,
				'post_parent' => $post_id,
			)
		);

		$lead    = get_post_thumbnail_id( $post_id );
		$snippet = str_replace(
			array( '{{PHOTO2_URL}}', '{{PHOTO1_URL}}' ),
			array( esc_url( wp_get_attachment_url( $photo ) ), $lead ? esc_url( wp_get_attachment_url( $lead ) ) : '' ),
			$snippet
		);
		if ( ! $lead ) {
			// No lead photo to repeat: drop its tile.
			$snippet = preg_replace( '#\s*<div style="flex: 1 1 300px; max-width: 100%;">\s*<img[^>]*src=""[^>]*>\s*</div>#', '', $snippet );
		}

		// Put the gallery before the closing banner, as in the Prayer for Rain post.
		$content = $post->post_content;
		$pos     = strpos( $content, '<!-- Closing Banner -->' );
		if ( false === $pos ) {
			$pos = strrpos( $content, '</article>' );
		}
		$content = false === $pos ? $content . $snippet : substr_replace( $content, ltrim( $snippet ) . '  ', $pos, 0 );

		kses_remove_filters();
		$result = wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => $content,
			),
			true
		);
		kses_init();

		delete_option( $lock_key );
		if ( is_wp_error( $result ) || ! $result ) {
			continue;
		}
		update_option( $done_key, 1, 'no' );
		do_action( 'litespeed_purge_all' );
	}
}
add_action( 'init', 'emc_apply_one_time_post_updates', 100 );
