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
		array(
			'key'                  => 'khutbah_2027_01_01',
			'dir'                  => 'khutbah-2027-01-01',
			'title'                => 'Taqwa, the Hijri Calendar and Our Bond with Al-Aqsa',
			'slug'                 => 'khutbah-1-january-2027',
			'category'             => 'khutbah-reflections',
			'category_name'        => 'Khutbah Reflections',
			'category_description' => 'The message of each Jumu’ah khutbah at Essex Muslim Centre, with the Qur’an and hadith it drew on and the key lessons to take home.',
			'date'                 => '2027-01-01 14:30:00',
			'excerpt'              => 'Sheikh Mahmood Al Madani on walking through life with taqwa, reconnecting with the Islamic calendar Allah set by the moon, sharing Islam with wisdom, and keeping our bond with al-Masjid Al-Aqsa.',
			'photo'                => 'sheikh-mahmud-al-madani.jpg',
			'photo_alt'            => 'Sheikh Mahmood Al Madani at Essex Muslim Centre.',
			'images'               => array(
				'HALL_URL' => array(
					'file' => 'khutbah-2027-01-01-hall.jpg',
					'alt'  => 'Sheikh Mahmood Al Madani delivering the Jumu’ah khutbah at Essex Muslim Centre on 1 January 2027.',
				),
			),
			'meta'                 => array(
				'emc_khateeb'       => 'Sheikh Mahmood Al Madani',
				'emc_khutbah_theme' => 'Taqwa, the Hijri calendar and Al-Aqsa',
			),
		),
		array(
			'key'                  => 'khutbah_2027_01_01_second',
			'dir'                  => 'khutbah-2027-01-01-second',
			'title'                => 'The One Day That Matters: Lessons from Al-Isrā’ wal-Miʿrāj',
			'slug'                 => 'khutbah-1-january-2027-second-jumuah',
			'category'             => 'khutbah-reflections',
			'category_name'        => 'Khutbah Reflections',
			'category_description' => 'The message of each Jumu’ah khutbah at Essex Muslim Centre, with the Qur’an and hadith it drew on and the key lessons to take home.',
			'date'                 => '2027-01-01 14:08:00',
			'excerpt'              => 'Sheikh Mahmud Hasan Kamal on the Day when neither wealth nor children will help us, and what the Prophet ﷺ was shown on the Night Journey about backbiting, interest, prayer and serving the deen.',
			'photo'                => 'sheikh-mahmud-hasan-kamal.jpg',
			'photo_alt'            => 'Sheikh Mahmud Hasan Kamal at Essex Muslim Centre.',
			'images'               => array(
				'HALL_URL' => array(
					'file' => 'khutbah-2027-01-01-second-hall.jpg',
					'alt'  => 'Sheikh Mahmud Hasan Kamal delivering the second Jumu’ah khutbah at Essex Muslim Centre on 1 January 2027.',
				),
			),
			'meta'                 => array(
				'emc_khateeb'       => 'Sheikh Mahmud Hasan Kamal',
				'emc_khutbah_theme' => 'The Day of Judgment and lessons from Al-Isra wal-Miraj',
			),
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
 * Add an audio file to the media library, attached to a post.
 *
 * @param string $path    Absolute path to the file in the theme.
 * @param int    $post_id Post to attach it to.
 * @param string $title   Media library title.
 * @return int Attachment ID, or 0 on failure.
 */
function emc_one_time_import_audio( $path, $post_id, $title ) {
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
		(int) $post_id,
		$title
	);
	if ( is_wp_error( $id ) ) {
		if ( file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}
		return 0;
	}
	return (int) $id;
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

		// Further photos, each replacing its own {{PLACEHOLDER}} in the article.
		$extra_ids = array();
		$missing   = false;
		foreach ( isset( $item['images'] ) ? $item['images'] : array() as $placeholder => $image ) {
			$image_id = emc_one_time_import_image( $base . $image['file'], $image['alt'] );
			if ( ! $image_id ) {
				$missing = true;
				break;
			}
			$extra_ids[] = $image_id;
			$content     = str_replace( '{{' . $placeholder . '}}', esc_url( wp_get_attachment_url( $image_id ) ), $content );
		}
		if ( $missing ) {
			delete_option( $lock_key );
			continue;
		}

		if ( ! empty( $item['category_name'] ) ) {
			emc_one_time_ensure_category( $item['category'], $item['category_name'], isset( $item['category_description'] ) ? $item['category_description'] : '' );
		}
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
				'post_date'     => isset( $item['date'] ) ? $item['date'] : '',
				'meta_input'    => isset( $item['meta'] ) ? $item['meta'] : array(),
			),
			true
		);
		kses_init(); // Restore the normal filters for the rest of the request.

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			delete_option( $lock_key );
			continue;
		}

		set_post_thumbnail( $post_id, $photo_id );
		// Optional khutbah recording ('audio' => file in the post's folder), played in the post banner.
		if ( ! empty( $item['audio'] ) ) {
			$audio_id = emc_one_time_import_audio( $base . $item['audio'], $post_id, $item['title'] . ' (recording)' );
			if ( $audio_id ) {
				update_post_meta( $post_id, 'emc_khutbah_audio', $audio_id );
			}
		}
		foreach ( array_merge( array( $photo_id ), $extra_ids ) as $attachment_id ) {
			wp_update_post(
				array(
					'ID'          => $attachment_id,
					'post_parent' => $post_id,
				)
			);
		}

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
			'key'       => 'khutbah_2027_01_01_capital_al',
			'post_key'  => 'khutbah_2027_01_01',
			// Capital "Al" in Al-Aqsa and Al-Isra: title, excerpt, content and theme meta.
			'regex_all' => array( '/(?<![A-Za-z])al-(Aq[sṣ][aā]|Isr[aā])/u' => 'Al-$1' ),
		),
		array(
			'key'       => 'khutbah_2027_01_01_second_capital_al',
			'post_key'  => 'khutbah_2027_01_01_second',
			// Capital "Al" in Al-Aqsa and Al-Isra: title, excerpt, content and theme meta.
			'regex_all' => array( '/(?<![A-Za-z])al-(Aq[sṣ][aā]|Isr[aā])/u' => 'Al-$1' ),
		),
		array(
			'key'      => 'khutbah_2027_01_01_audio',
			'post_key' => 'khutbah_2027_01_01',
			'dir'      => 'khutbah-2027-01-01',
			'audio'    => 'khutbah-2027-01-01.m4a',
			'title'    => 'Khutbah recording: Sheikh Mahmood Al Madani, 1 January 2027',
		),
		array(
			'key'      => 'khutbah_2027_01_01_second_audio',
			'post_key' => 'khutbah_2027_01_01_second',
			'dir'      => 'khutbah-2027-01-01-second',
			'audio'    => 'khutbah-2027-01-01-second.m4a',
			'title'    => 'Khutbah recording: Sheikh Mahmud Hasan Kamal, 1 January 2027',
		),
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
			'key'         => 'khutbah_2027_01_01_publish_now',
			'post_key'    => 'khutbah_2027_01_01',
			'marker'      => '',
			'publish_now' => true,
		),
		array(
			'key'           => 'khutbah_2027_01_01_headshot',
			'post_key'      => 'khutbah_2027_01_01',
			'marker'        => '-headshot.jpg',
			// Speaker card: a square face crop reads better in the small circle than the full-length photo.
			'replace_regex' => array(
				'#<img src="[^"]*" width="96" height="96" alt="Sheikh Mahmud Al Madani">#' => '<img src="/wp-content/themes/emc-theme/assets/content/khutbah-2027-01-01/sheikh-mahmud-al-madani-headshot.jpg" width="96" height="96" alt="Sheikh Mahmud Al Madani">',
			),
		),
		array(
			'key'           => 'khutbah_2027_01_01_headshot_any_order',
			'post_key'      => 'khutbah_2027_01_01',
			'marker'        => '-headshot.jpg',
			// WordPress re-saved this post with its attributes reordered, so match the speaker image in any order.
			'replace_regex' => array(
				'#<img [^>]*alt="Sheikh Mahmud Al Madani"[^>]*>#' => '<img src="/wp-content/themes/emc-theme/assets/content/khutbah-2027-01-01/sheikh-mahmud-al-madani-headshot.jpg" width="96" height="96" alt="Sheikh Mahmud Al Madani">',
			),
		),
		array(
			'key'           => 'khutbah_2027_01_01_second_headshot',
			'post_key'      => 'khutbah_2027_01_01_second',
			'marker'        => '-headshot.jpg',
			// Speaker card: a square face crop reads better in the small circle than the full-length photo.
			'replace_regex' => array(
				'#<img src="[^"]*" width="96" height="96" alt="Sheikh Mahmud Hasan Kamal">#' => '<img src="/wp-content/themes/emc-theme/assets/content/khutbah-2027-01-01-second/sheikh-mahmud-hasan-kamal-headshot.jpg" width="96" height="96" alt="Sheikh Mahmud Hasan Kamal">',
			),
		),
		array(
			'key'      => 'khutbah_2027_01_01_spelling_mahmood_short',
			'post_key' => 'khutbah_2027_01_01',
			'marker'   => 'Sheikh Mahmood explained',
			'replace'  => array(
				'Sheikh Mahmud invited'   => 'Sheikh Mahmood invited',
				'Sheikh Mahmud explained' => 'Sheikh Mahmood explained',
				'Sheikh Mahmud turned'    => 'Sheikh Mahmood turned',
			),
		),
		array(
			'key'            => 'khutbah_2027_01_01_spelling_mahmood',
			'post_key'       => 'khutbah_2027_01_01',
			'marker'         => 'Mahmood Al Madani',
			'replace'        => array( 'Mahmud Al Madani' => 'Mahmood Al Madani' ),
			'text_elsewhere' => array( 'Mahmud Al Madani' => 'Mahmood Al Madani' ), // Excerpt, khateeb meta and photo alt text.
		),
		array(
			'key'      => 'khutbah_2027_01_01_second_spelling_mahmood',
			'post_key' => 'khutbah_2027_01_01_second',
			'marker'   => 'Mahmood Al Madani',
			'replace'  => array( 'Mahmud Al Madani' => 'Mahmood Al Madani' ),
		),
		array(
			'key'      => 'khutbah_2027_01_01_first_label',
			'post_key' => 'khutbah_2027_01_01',
			'marker'   => 'First Jumu&#8217;ah (12:30pm)',
			'replace'  => array(
				'Jumu&#8217;ah khutbah &middot; Friday 1 January 2027' => 'First Jumu&#8217;ah (12:30pm) &middot; Friday 1 January 2027',
				'<p class="emc-khutbah-more">' => '<p>Also from this Friday: <a href="/2027/01/01/khutbah-1-january-2027-second-jumuah/">Sheikh Mahmud Hasan Kamal on the one day that matters, with lessons from al-Isrā&#8217; wal-Miʿrāj</a> (second Jumu&#8217;ah).</p>' . "\n\n  " . '<p class="emc-khutbah-more">',
			),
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
		// Pattern replacement everywhere the post shows text: title, excerpt, content, theme meta.
		if ( ! empty( $item['regex_all'] ) ) {
			$fields = array(
				'post_title'   => $post->post_title,
				'post_excerpt' => $post->post_excerpt,
				'post_content' => $post->post_content,
			);
			$update = array();
			foreach ( $fields as $field => $value ) {
				$new = $value;
				foreach ( $item['regex_all'] as $pattern => $replacement ) {
					$new = (string) preg_replace( $pattern, $replacement, $new );
				}
				if ( $new !== $value ) {
					$update[ $field ] = $new;
				}
			}
			if ( $update ) {
				kses_remove_filters();
				wp_update_post( array_merge( array( 'ID' => $post_id ), $update ) );
				kses_init();
			}
			$theme = (string) get_post_meta( $post_id, 'emc_khutbah_theme', true );
			if ( '' !== $theme ) {
				foreach ( $item['regex_all'] as $pattern => $replacement ) {
					$theme = (string) preg_replace( $pattern, $replacement, $theme );
				}
				update_post_meta( $post_id, 'emc_khutbah_theme', $theme );
			}
			do_action( 'litespeed_purge_all' );
			update_option( $done_key, 1, 'no' );
			continue;
		}
		// Attach the khutbah recording: it plays in the post's banner (see content-single.php).
		if ( ! empty( $item['audio'] ) ) {
			if ( ! get_post_meta( $post_id, 'emc_khutbah_audio', true ) && add_option( $done_key . '_lock', time(), '', 'no' ) ) {
				$audio_id = emc_one_time_import_audio( EMC_DIR . '/assets/content/' . $item['dir'] . '/' . $item['audio'], $post_id, $item['title'] );
				delete_option( $done_key . '_lock' );
				if ( ! $audio_id ) {
					continue; // Try again on a later request.
				}
				update_post_meta( $post_id, 'emc_khutbah_audio', $audio_id );
				do_action( 'litespeed_purge_all' );
			}
			update_option( $done_key, 1, 'no' );
			continue;
		}
		// Publish a scheduled post straight away.
		if ( ! empty( $item['publish_now'] ) ) {
			if ( 'future' === $post->post_status ) {
				wp_update_post(
					array(
						'ID'            => $post_id,
						'post_status'   => 'publish',
						'post_date'     => current_time( 'mysql' ),
						'post_date_gmt' => current_time( 'mysql', true ),
					)
				);
				do_action( 'litespeed_purge_all' );
			}
			update_option( $done_key, 1, 'no' );
			continue;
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
		if ( ! empty( $item['replace'] ) || ! empty( $item['replace_regex'] ) ) {
			$content = $post->post_content;
			if ( ! empty( $item['replace'] ) ) {
				$content = str_replace( array_keys( $item['replace'] ), array_values( $item['replace'] ), $content );
			}
			if ( ! empty( $item['replace_regex'] ) ) {
				foreach ( $item['replace_regex'] as $pattern => $replacement ) {
					$content = (string) preg_replace( $pattern, $replacement, $content, 1 );
				}
			}
			// Same text swap in the excerpt, the khateeb meta and the post's photo alt text.
			if ( ! empty( $item['text_elsewhere'] ) ) {
				$from    = array_keys( $item['text_elsewhere'] );
				$to      = array_values( $item['text_elsewhere'] );
				$excerpt = str_replace( $from, $to, $post->post_excerpt );
				if ( $excerpt !== $post->post_excerpt ) {
					wp_update_post( array( 'ID' => $post_id, 'post_excerpt' => $excerpt ) );
				}
				$khateeb = (string) get_post_meta( $post_id, 'emc_khateeb', true );
				if ( '' !== $khateeb ) {
					update_post_meta( $post_id, 'emc_khateeb', str_replace( $from, $to, $khateeb ) );
				}
				$attachments = get_posts( array( 'post_type' => 'attachment', 'post_parent' => $post_id, 'posts_per_page' => 20, 'fields' => 'ids' ) );
				foreach ( array_unique( array_merge( $attachments, array( (int) get_post_thumbnail_id( $post_id ) ) ) ) as $attachment_id ) {
					$alt = $attachment_id ? (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) : '';
					if ( '' !== $alt ) {
						update_post_meta( $attachment_id, '_wp_attachment_image_alt', str_replace( $from, $to, $alt ) );
					}
				}
				do_action( 'litespeed_purge_all' );
			}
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

/**
 * Create a category if it does not exist yet.
 *
 * @param string $slug        Category slug.
 * @param string $name        Category name.
 * @param string $description Category description.
 */
function emc_one_time_ensure_category( $slug, $name, $description = '' ) {
	if ( get_category_by_slug( $slug ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/taxonomy.php';
	wp_insert_term(
		$name,
		'category',
		array(
			'slug'        => $slug,
			'description' => $description,
		)
	);
}

/**
 * Menu links to add once to the assigned header menus.
 * 'after' names the label of the existing top-level item to place it after.
 *
 * @return array[]
 */
function emc_one_time_menu_items() {
	return array(
		array(
			'key'           => 'khutbah_reflections',
			'label'         => 'Khutbah Reflections',
			'category'      => 'khutbah-reflections',
			'category_name' => 'Khutbah Reflections',
			'category_desc' => 'The message of each Jumu’ah khutbah at Essex Muslim Centre, with the Qur’an and hadith it drew on and the key lessons to take home.',
			'after'         => 'Events',
			'locations'     => array( 'primary', 'mobile' ),
		),
	);
}

/**
 * Add each pending menu link once. Removing it later in Appearance > Menus is respected.
 */
function emc_apply_one_time_menu_items() {
	if ( wp_installing() ) {
		return;
	}
	foreach ( emc_one_time_menu_items() as $item ) {
		$done_key = 'emc_one_time_menu_' . $item['key'];
		if ( get_option( $done_key ) || ! add_option( $done_key . '_lock', time(), '', 'no' ) ) {
			continue;
		}

		emc_one_time_ensure_category( $item['category'], $item['category_name'], $item['category_desc'] );
		$category = get_category_by_slug( $item['category'] );
		if ( ! $category ) {
			delete_option( $done_key . '_lock' );
			continue;
		}

		$locations = get_nav_menu_locations();
		$menus     = array();
		foreach ( $item['locations'] as $location ) {
			if ( ! empty( $locations[ $location ] ) ) {
				$menus[ (int) $locations[ $location ] ] = true;
			}
		}

		foreach ( array_keys( $menus ) as $menu_id ) {
			$items  = wp_get_nav_menu_items( $menu_id );
			$exists = false;
			$after  = null;
			foreach ( $items ? $items : array() as $menu_item ) {
				if ( 'taxonomy' === $menu_item->type && (int) $menu_item->object_id === (int) $category->term_id ) {
					$exists = true;
				}
				if ( 0 === (int) $menu_item->menu_item_parent && 0 === strcasecmp( trim( $menu_item->title ), $item['after'] ) ) {
					$after = $menu_item;
				}
			}
			if ( $exists ) {
				continue;
			}

			// Make room straight after the chosen item, then insert.
			$position = $after ? (int) $after->menu_order + 1 : count( (array) $items ) + 1;
			foreach ( $items ? $items : array() as $menu_item ) {
				if ( (int) $menu_item->menu_order >= $position ) {
					wp_update_post(
						array(
							'ID'         => $menu_item->ID,
							'menu_order' => (int) $menu_item->menu_order + 1,
						)
					);
				}
			}
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'     => $item['label'],
					'menu-item-object'    => 'category',
					'menu-item-object-id' => (int) $category->term_id,
					'menu-item-type'      => 'taxonomy',
					'menu-item-status'    => 'publish',
					'menu-item-position'  => $position,
				)
			);
		}

		update_option( $done_key, 1, 'no' );
		delete_option( $done_key . '_lock' );
		do_action( 'litespeed_purge_all' );
	}
}
add_action( 'init', 'emc_apply_one_time_menu_items', 98 );

/**
 * One-time menu moves: put an existing category link under a dropdown in one menu location only.
 *
 * @return array[]
 */
function emc_one_time_menu_moves() {
	return array(
		array(
			'key'      => 'khutbah_reflections_desktop_dropdown',
			'category' => 'khutbah-reflections',
			'location' => 'primary',       // Desktop header. The mobile menu keeps it at the top level.
			'keep'     => 'mobile',        // Skip if both locations share one menu, so mobile is not changed.
			'parent'   => 'Others',
		),
	);
}

/**
 * Apply each pending menu move once.
 */
function emc_apply_one_time_menu_moves() {
	if ( wp_installing() ) {
		return;
	}
	foreach ( emc_one_time_menu_moves() as $move ) {
		$done_key = 'emc_one_time_menu_move_' . $move['key'];
		if ( get_option( $done_key ) || ! add_option( $done_key . '_lock', time(), '', 'no' ) ) {
			continue;
		}

		$locations = get_nav_menu_locations();
		$menu_id   = ! empty( $locations[ $move['location'] ] ) ? (int) $locations[ $move['location'] ] : 0;
		$shared    = $menu_id && ! empty( $locations[ $move['keep'] ] ) && (int) $locations[ $move['keep'] ] === $menu_id;
		$category  = get_category_by_slug( $move['category'] );
		if ( ! $menu_id || $shared || ! $category ) {
			update_option( $done_key, 'skipped', 'no' );
			delete_option( $done_key . '_lock' );
			continue;
		}

		$items  = (array) wp_get_nav_menu_items( $menu_id );
		$target = null;
		$parent = null;
		foreach ( $items as $menu_item ) {
			if ( 'taxonomy' === $menu_item->type && (int) $menu_item->object_id === (int) $category->term_id ) {
				$target = $menu_item;
			}
			if ( 0 === (int) $menu_item->menu_item_parent && 0 === strcasecmp( trim( $menu_item->title ), $move['parent'] ) ) {
				$parent = $menu_item;
			}
		}
		if ( ! $target || ! $parent ) {
			update_option( $done_key, 'skipped', 'no' );
			delete_option( $done_key . '_lock' );
			continue;
		}

		// First item in the dropdown: straight after the parent in menu order.
		wp_update_nav_menu_item(
			$menu_id,
			$target->ID,
			array(
				'menu-item-title'     => $target->title,
				'menu-item-object'    => 'category',
				'menu-item-object-id' => (int) $category->term_id,
				'menu-item-type'      => 'taxonomy',
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => (int) $parent->ID,
				'menu-item-position'  => (int) $parent->menu_order + 1,
			)
		);
		// Everything after the parent moves one place down to make room.
		foreach ( $items as $menu_item ) {
			if ( $menu_item->ID !== $target->ID && (int) $menu_item->menu_order > (int) $parent->menu_order ) {
				wp_update_post(
					array(
						'ID'         => $menu_item->ID,
						'menu_order' => (int) $menu_item->menu_order + 1,
					)
				);
			}
		}

		update_option( $done_key, 1, 'no' );
		delete_option( $done_key . '_lock' );
		do_action( 'litespeed_purge_all' );
	}
}
add_action( 'init', 'emc_apply_one_time_menu_moves', 98 );

/**
 * One-time: take down the Dairy Farm Cottage Jumu'ah venue notice now, rather than
 * waiting for its end date. Only clears the notice while it is still that one, so a
 * newer notice set in WordPress is never touched.
 */
function emc_one_time_clear_jumuah_venue_notice() {
	if ( wp_installing() || get_option( 'emc_one_time_notice_cleared_jumuah_venue' ) ) {
		return;
	}
	$values = get_option( 'emc_site_content_values', array() );
	$title  = is_array( $values ) ? (string) ( $values['emc_site_notice_title'] ?? '' ) : '';
	if ( false !== stripos( $title, 'venue change' ) && false !== stripos( $title, 'Jumu' ) ) {
		foreach ( array( 'emc_site_notice_title', 'emc_site_notice_text', 'emc_site_notice_link', 'emc_site_notice_link_label', 'emc_site_notice_start', 'emc_site_notice_end' ) as $key ) {
			$values[ $key ] = '';
		}
		update_option( 'emc_site_content_values', $values );
		do_action( 'litespeed_purge_all' );
	}
	update_option( 'emc_one_time_notice_cleared_jumuah_venue', 1, 'no' );
}
add_action( 'init', 'emc_one_time_clear_jumuah_venue_notice', 97 );
