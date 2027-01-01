<?php
/**
 * Prayer timetable maintenance tools: automatic forward extension (year
 * rollover) and a month-by-month manual editor, on top of the Masjidbox
 * XLSX/CSV importer in inc/prayer-timetable-import.php.
 *
 * Masjidbox exports one calendar year at a time, so without this the
 * timetable runs out at year-end and every page relying on it goes blank
 * until someone imports the next year's file.
 *
 * @package emc-theme
 */

defined( 'ABSPATH' ) || exit;

define( 'EMC_PRAYER_EXTEND_HOOK', 'emc_prayer_extend_timetable_cron' );
define( 'EMC_PRAYER_EXTEND_MIN_DAYS_AHEAD', 400 );

/**
 * Schedule the daily forward-extension check.
 */
function emc_prayer_schedule_extend() {
	if ( ! wp_next_scheduled( EMC_PRAYER_EXTEND_HOOK ) ) {
		wp_schedule_event( time(), 'daily', EMC_PRAYER_EXTEND_HOOK );
	}
}
add_action( 'init', 'emc_prayer_schedule_extend' );
add_action( EMC_PRAYER_EXTEND_HOOK, 'emc_prayer_extend_timetable' );

/** Stop the schedule if this theme is ever switched away from. */
function emc_prayer_unschedule_extend() {
	$timestamp = wp_next_scheduled( EMC_PRAYER_EXTEND_HOOK );
	if ( $timestamp ) {
		wp_unschedule_event( $timestamp, EMC_PRAYER_EXTEND_HOOK );
	}
}
add_action( 'switch_theme', 'emc_prayer_unschedule_extend' );

/**
 * Extend the active timetable forward so it always covers at least
 * EMC_PRAYER_EXTEND_MIN_DAYS_AHEAD days from today, generating any missing
 * dates by copying the same calendar date from one year earlier.
 *
 * Iqamah and Jumu'ah times are the mosque's own fixed schedule and carry
 * forward safely. Adhan times are astronomically calculated and only
 * approximate the next year's real times this way (typically within a
 * minute for the same calendar date, but not guaranteed) — every generated
 * entry is flagged 'carried_over' so the admin screen can surface it until
 * a real import or manual edit confirms it.
 *
 * When a real import is already active, writes in place as routine
 * maintenance (does not disturb the "undo last import" chain). When only
 * the theme's bundled fallback timetable is active (no import has ever been
 * made), the extended data is promoted into a real managed import instead —
 * otherwise there is nowhere safe to persist the generated dates, since the
 * bundled file lives in the theme's own source tree, not in the uploads
 * directory this feature manages.
 *
 * @return array{added:int,through:string}|null Null when nothing needed extending.
 */
function emc_prayer_extend_timetable() {
	static $running = false;
	if ( $running ) {
		return null; // Guard against the save hook below re-entering this function.
	}
	$running = true;

	$result = emc_prayer_extend_timetable_run();

	$running = false;
	return $result;
}

/**
 * Implementation of emc_prayer_extend_timetable(), separated so the
 * re-entrancy guard above wraps every return path in one place.
 *
 * @return array{added:int,through:string}|null
 */
function emc_prayer_extend_timetable_run() {
	$data = emc_prayer_load_active_data();
	if ( ! $data ) {
		return null; // Nothing imported yet; nothing to extend from.
	}

	$timezone = emc_site_timezone();
	$index    = array();
	$latest   = null;
	foreach ( $data as $entry ) {
		$index[ $entry['date'] ] = true;
		$date = DateTimeImmutable::createFromFormat( '!d/m/Y', $entry['date'], $timezone );
		if ( $date && ( ! $latest || $date > $latest ) ) {
			$latest = $date;
		}
	}

	$today  = new DateTimeImmutable( 'today', $timezone );
	$target = $today->modify( '+' . EMC_PRAYER_EXTEND_MIN_DAYS_AHEAD . ' days' );
	if ( ! $latest || $latest >= $target ) {
		return null; // Already covers far enough ahead.
	}

	$by_date = array();
	foreach ( $data as $entry ) {
		$by_date[ $entry['date'] ] = $entry;
	}

	$added  = 0;
	$cursor = $latest->modify( '+1 day' );
	while ( $cursor <= $target ) {
		$key = $cursor->format( 'd/m/Y' );
		if ( ! isset( $index[ $key ] ) ) {
			$source_key = $cursor->modify( '-1 year' )->format( 'd/m/Y' );
			if ( isset( $by_date[ $source_key ] ) ) {
				$source = $by_date[ $source_key ];
				$data[] = array(
					'date'         => $key,
					'hijri'        => '',
					'adhan'        => $source['adhan'],
					'iqamah'       => $source['iqamah'],
					'carried_over' => true,
				);
				$index[ $key ] = true;
				$added++;
			}
		}
		$cursor = $cursor->modify( '+1 day' );
	}

	if ( ! $added ) {
		return null;
	}

	usort(
		$data,
		static function ( $left, $right ) use ( $timezone ) {
			return DateTimeImmutable::createFromFormat( '!d/m/Y', $left['date'], $timezone )
				<=> DateTimeImmutable::createFromFormat( '!d/m/Y', $right['date'], $timezone );
		}
	);

	$import          = get_option( 'emc_prayer_timetable_import', array() );
	$has_real_import = is_array( $import ) && ! empty( $import['file'] ) && file_exists( $import['file'] );

	if ( $has_real_import ) {
		emc_prayer_write_active_file( $data );
	} else {
		// Only the bundled theme timetable was active. Promote it to a real
		// managed import so there is a file in uploads/ to keep extending,
		// and so the admin screen, manual editor and Masjidbox export all
		// operate on one consistent source from here on.
		emc_save_prayer_timetable_data( $data, __( 'Bundled theme timetable (auto-extended)', 'emc-theme' ), array( 'mode' => 'extend' ) );
	}

	return array(
		'added'   => $added,
		'through' => $target->format( 'd/m/Y' ),
	);
}

/**
 * Overwrite the currently active timetable file in place, without creating
 * a new versioned file or touching the undo pointer. Used for routine
 * maintenance (forward extension) rather than an intentional import or
 * manual edit — those go through emc_save_prayer_timetable_data() instead.
 *
 * @param array $data Complete timetable entries.
 * @return bool
 */
function emc_prayer_write_active_file( $data ) {
	$import = get_option( 'emc_prayer_timetable_import', array() );
	if ( ! is_array( $import ) || empty( $import['file'] ) ) {
		return false; // Only the bundled fallback is active; nothing to overwrite safely.
	}

	$json = wp_json_encode( array_values( $data ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	if ( false === $json ) {
		return false;
	}

	$written = file_put_contents( $import['file'], $json, LOCK_EX );
	if ( false === $written || strlen( $json ) !== $written ) {
		return false;
	}

	$import['days']        = count( $data );
	$import['extended_at'] = current_time( 'mysql' );
	update_option( 'emc_prayer_timetable_import', $import, false );

	return true;
}

/**
 * Count and date range of currently carried-over (unconfirmed) entries.
 *
 * @return array{count:int,first:string,last:string}|null
 */
function emc_prayer_carried_over_summary() {
	$data  = emc_prayer_load_active_data();
	$count = 0;
	$first = null;
	$last  = null;
	foreach ( $data as $entry ) {
		if ( empty( $entry['carried_over'] ) ) {
			continue;
		}
		$count++;
		if ( null === $first ) {
			$first = $entry['date'];
		}
		$last = $entry['date'];
	}
	return $count ? array( 'count' => $count, 'first' => $first, 'last' => $last ) : null;
}

/**
 * Render the "Edit a month directly" section of the Prayer Timetable screen.
 *
 * @param int $month 1-12.
 * @param int $year  Four-digit year.
 */
function emc_prayer_render_month_editor( $month, $year ) {
	$data = emc_prayer_load_active_data();
	$by_date = array();
	foreach ( $data as $entry ) {
		$by_date[ $entry['date'] ] = $entry;
	}

	$sections    = emc_prayer_section_columns();
	$days_in     = (int) gmdate( 't', mktime( 0, 0, 0, $month, 1, $year ) );
	$prev        = $month > 1 ? array( $month - 1, $year ) : array( 12, $year - 1 );
	$next        = $month < 12 ? array( $month + 1, $year ) : array( 1, $year + 1 );
	$base_url    = admin_url( 'admin.php?page=emc-prayer-timetable' );
	?>
	<h2 style="margin-top:28px;"><?php esc_html_e( 'Edit a month directly', 'emc-theme' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Change just the times you need without preparing a file. Carried-over (unconfirmed) dates are highlighted — editing a row confirms it.', 'emc-theme' ); ?></p>
	<p>
		<a class="button" href="<?php echo esc_url( add_query_arg( array( 'edit_month' => $prev[0], 'edit_year' => $prev[1] ), $base_url ) ); ?>">&larr; <?php echo esc_html( gmdate( 'F Y', mktime( 0, 0, 0, $prev[0], 1, $prev[1] ) ) ); ?></a>
		<strong style="margin:0 10px;"><?php echo esc_html( gmdate( 'F Y', mktime( 0, 0, 0, $month, 1, $year ) ) ); ?></strong>
		<a class="button" href="<?php echo esc_url( add_query_arg( array( 'edit_month' => $next[0], 'edit_year' => $next[1] ), $base_url ) ); ?>"><?php echo esc_html( gmdate( 'F Y', mktime( 0, 0, 0, $next[0], 1, $next[1] ) ) ); ?> &rarr;</a>
	</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'emc_prayer_timetable_manual_edit' ); ?>
		<input type="hidden" name="action" value="emc_prayer_timetable_manual_edit">
		<input type="hidden" name="emc_prayer_month" value="<?php echo esc_attr( $month ); ?>">
		<input type="hidden" name="emc_prayer_year" value="<?php echo esc_attr( $year ); ?>">
		<div style="overflow-x:auto;">
			<table class="widefat striped" style="min-width:1100px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Date', 'emc-theme' ); ?></th>
						<?php foreach ( $sections as $section => $fields ) : foreach ( $fields as $field ) : ?>
							<th style="font-size:11px;white-space:nowrap;"><?php echo esc_html( emc_prayer_field_label( $section . '.' . $field ) ); ?></th>
						<?php endforeach; endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php for ( $d = 1; $d <= $days_in; $d++ ) :
						$date_key = sprintf( '%02d/%02d/%04d', $d, $month, $year );
						$entry    = $by_date[ $date_key ] ?? null;
						$carried  = ! empty( $entry['carried_over'] );
					?>
						<tr<?php echo $carried ? ' style="background:#fdf6e3;"' : ''; ?>>
							<td style="white-space:nowrap;">
								<?php echo esc_html( gmdate( 'D j', mktime( 0, 0, 0, $month, $d, $year ) ) ); ?>
								<?php if ( $carried ) : ?><br><span class="description" style="color:#8a6d1e;"><?php esc_html_e( 'carried over', 'emc-theme' ); ?></span><?php endif; ?>
							</td>
							<?php foreach ( $sections as $section => $fields ) : foreach ( $fields as $field ) : ?>
								<td><input type="text" size="6" style="width:100%;min-width:60px;" name="emc_prayer_rows[<?php echo esc_attr( $date_key ); ?>][<?php echo esc_attr( $section ); ?>][<?php echo esc_attr( $field ); ?>]" value="<?php echo esc_attr( $entry[ $section ][ $field ] ?? '' ); ?>"></td>
							<?php endforeach; endforeach; ?>
						</tr>
					<?php endfor; ?>
				</tbody>
			</table>
		</div>
		<p class="description"><?php esc_html_e( 'Format HH:MM (24-hour) or h:mma, e.g. 13:15 or 1:15pm. Leave a field as it is to keep its current value.', 'emc-theme' ); ?></p>
		<?php submit_button( __( 'Save This Month', 'emc-theme' ) ); ?>
	</form>
	<?php
}

/**
 * Save edits submitted from the month editor.
 */
function emc_handle_prayer_timetable_manual_edit() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to edit prayer times.', 'emc-theme' ), 403 );
	}
	check_admin_referer( 'emc_prayer_timetable_manual_edit' );

	$month = max( 1, min( 12, absint( $_POST['emc_prayer_month'] ?? 0 ) ) );
	$year  = absint( $_POST['emc_prayer_year'] ?? 0 );
	if ( ! $month || $year < 2020 || $year > 2100 ) {
		wp_die( esc_html__( 'Invalid month.', 'emc-theme' ) );
	}

	$rows = isset( $_POST['emc_prayer_rows'] ) && is_array( $_POST['emc_prayer_rows'] ) ? wp_unslash( $_POST['emc_prayer_rows'] ) : array();
	$current = emc_prayer_load_active_data();
	$index   = array();
	foreach ( $current as $position => $entry ) {
		$index[ $entry['date'] ] = $position;
	}

	$sections = emc_prayer_section_columns();
	$changed  = 0;
	$invalid  = array();

	foreach ( $rows as $date => $fields ) {
		$date = sanitize_text_field( $date );
		if ( ! preg_match( '/^\d{2}\/\d{2}\/\d{4}$/', $date ) || ! is_array( $fields ) ) {
			continue;
		}
		$position = $index[ $date ] ?? null;
		$existing = null !== $position ? $current[ $position ] : null;
		$built    = array(
			'date'  => $date,
			'hijri' => $existing['hijri'] ?? '',
			'adhan' => array(),
			'iqamah' => array(),
		);
		$has_value = false;
		foreach ( $sections as $section => $section_fields ) {
			foreach ( $section_fields as $field ) {
				$raw  = $fields[ $section ][ $field ] ?? '';
				$time = emc_prayer_normalize_time( $raw );
				if ( false === $time ) {
					$invalid[] = $date . ' — ' . emc_prayer_field_label( $section . '.' . $field );
					$time      = $existing[ $section ][ $field ] ?? '';
				}
				$built[ $section ][ $field ] = $time;
				if ( '' !== $time ) {
					$has_value = true;
				}
			}
		}
		if ( ! $has_value ) {
			continue; // Blank row; nothing to save.
		}
		if ( null !== $existing && $existing['adhan'] === $built['adhan'] && $existing['iqamah'] === $built['iqamah'] ) {
			continue; // Unchanged.
		}
		if ( null !== $position ) {
			$current[ $position ] = $built;
		} else {
			$current[]      = $built;
			$index[ $date ] = count( $current ) - 1;
		}
		$changed++;
	}

	$redirect_args = array( 'page' => 'emc-prayer-timetable', 'edit_month' => $month, 'edit_year' => $year );

	if ( ! $changed ) {
		$redirect_args['edit_result'] = 'nochange';
		wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'admin.php' ) ) );
		exit;
	}

	usort(
		$current,
		static function ( $left, $right ) {
			return DateTime::createFromFormat( '!d/m/Y', $left['date'] ) <=> DateTime::createFromFormat( '!d/m/Y', $right['date'] );
		}
	);

	emc_save_prayer_timetable_data(
		$current,
		sprintf( 'Manual edit — %s', gmdate( 'F Y', mktime( 0, 0, 0, $month, 1, $year ) ) )
	);

	$redirect_args['edit_result'] = 'saved';
	$redirect_args['edit_count']  = $changed;
	if ( $invalid ) {
		set_transient( 'emc_prayer_manual_edit_invalid', $invalid, MINUTE_IN_SECONDS );
	}
	wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_emc_prayer_timetable_manual_edit', 'emc_handle_prayer_timetable_manual_edit' );

/**
 * Masjidbox's own CSV column layout, keyed by the type of file it expects.
 *
 * Masjidbox imports Athan and Iqamah as two separate files, each
 * semicolon-delimited with a trailing semicolon on every line (including
 * the header) and no Jumu'ah column in either — Masjidbox handles Friday
 * prayer separately from the daily timetable. Matches the templates
 * Masjidbox itself exports, field for field.
 *
 * @return array<string,string[]>
 */
function emc_prayer_masjidbox_columns() {
	return array(
		'athan'  => array( 'fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha' ),
		'iqamah' => array( 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha' ),
	);
}

/**
 * Every calendar year currently present in the active timetable.
 *
 * @return int[] Ascending.
 */
function emc_prayer_available_years() {
	$years = array();
	foreach ( emc_prayer_load_active_data() as $entry ) {
		$years[ (int) substr( $entry['date'], -4 ) ] = true;
	}
	ksort( $years, SORT_NUMERIC );
	return array_keys( $years );
}

/**
 * Render the "Export for Masjidbox" section of the Prayer Timetable screen.
 */
function emc_prayer_render_masjidbox_export() {
	$years = emc_prayer_available_years();
	if ( ! $years ) {
		return;
	}
	$default_year = (int) current_time( 'Y' );
	if ( ! in_array( $default_year, $years, true ) ) {
		$default_year = end( $years );
	}
	?>
	<h2 style="margin-top:28px;"><?php esc_html_e( 'Export for Masjidbox', 'emc-theme' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Download one calendar year in the two-file format Masjidbox itself uses, to upload into the Masjidbox app so its prayer times match the website.', 'emc-theme' ); ?></p>
	<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
		<?php wp_nonce_field( 'emc_prayer_masjidbox_export' ); ?>
		<input type="hidden" name="action" value="emc_prayer_masjidbox_export">
		<label for="emc-masjidbox-year"><?php esc_html_e( 'Year', 'emc-theme' ); ?></label>
		<select id="emc-masjidbox-year" name="year">
			<?php foreach ( $years as $year ) : ?>
				<option value="<?php echo esc_attr( $year ); ?>" <?php selected( $default_year, $year ); ?>><?php echo esc_html( $year ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" name="format" value="athan" class="button"><?php esc_html_e( 'Download Athan CSV', 'emc-theme' ); ?></button>
		<button type="submit" name="format" value="iqamah" class="button"><?php esc_html_e( 'Download Iqamah CSV', 'emc-theme' ); ?></button>
	</form>
	<?php
}

/**
 * Stream one Masjidbox-format CSV (Athan or Iqamah) for the requested year.
 */
function emc_handle_prayer_masjidbox_export() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to download prayer times.', 'emc-theme' ), 403 );
	}
	check_admin_referer( 'emc_prayer_masjidbox_export' );

	$format  = isset( $_GET['format'] ) ? sanitize_key( wp_unslash( $_GET['format'] ) ) : '';
	$columns = emc_prayer_masjidbox_columns();
	if ( ! isset( $columns[ $format ] ) ) {
		wp_die( esc_html__( 'Invalid export format.', 'emc-theme' ) );
	}
	$year = isset( $_GET['year'] ) ? absint( $_GET['year'] ) : 0;
	if ( $year < 2020 || $year > 2100 ) {
		wp_die( esc_html__( 'Invalid year.', 'emc-theme' ) );
	}

	$by_date = array();
	foreach ( emc_prayer_load_active_data() as $entry ) {
		$by_date[ $entry['date'] ] = $entry;
	}

	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="masjidbox-timetable-' . $format . '-' . $year . '.csv"' );
	header( 'X-Content-Type-Options: nosniff' );

	$fields = $columns[ $format ];
	$output = fopen( 'php://output', 'w' );

	// Written as raw semicolon-joined lines, not fputcsv(), to match
	// Masjidbox's own template byte for byte: a trailing semicolon after
	// the last column on every line, including the header. Every value
	// here is a plain date or HH:MM time, so no escaping is needed.
	fwrite( $output, 'date;' . implode( ';', $fields ) . ";\n" );

	$days_in_year = (int) gmdate( 'z', mktime( 0, 0, 0, 12, 31, $year ) ) + 1;
	for ( $day_of_year = 0; $day_of_year < $days_in_year; $day_of_year++ ) {
		$timestamp = mktime( 0, 0, 0, 1, 1 + $day_of_year, $year );
		$date_key  = gmdate( 'd/m/Y', $timestamp );
		$entry     = $by_date[ $date_key ] ?? null;

		$section = 'athan' === $format ? 'adhan' : 'iqamah';
		$row     = array( $date_key );
		foreach ( $fields as $field ) {
			$row[] = $entry[ $section ][ $field ] ?? '';
		}
		fwrite( $output, implode( ';', $row ) . ";\n" );
	}

	fclose( $output );
	exit;
}
add_action( 'admin_post_emc_prayer_masjidbox_export', 'emc_handle_prayer_masjidbox_export' );

/**
 * One-time timetable fixes. The new year was filled in by copying last year's
 * dates, which brought back old iqamah times; each fix here sets one prayer's
 * iqamah over a date range and saves through the normal import path, so it
 * appears in the admin history and can be undone there.
 *
 * @return array[]
 */
function emc_prayer_one_time_fixes() {
	return array(
		array(
			'key'    => 'isha_2000_jan_mar_2027',
			'prayer' => 'isha',
			'time'   => '20:00',
			'from'   => '01/01/2027',
			'to'     => '15/03/2027',
		),
	);
}

/**
 * Apply each pending timetable fix once.
 */
function emc_prayer_apply_one_time_fixes() {
	if ( wp_installing() || ! function_exists( 'emc_prayer_load_active_data' ) ) {
		return;
	}
	$timezone = emc_site_timezone();
	foreach ( emc_prayer_one_time_fixes() as $fix ) {
		$done_key = 'emc_prayer_fix_' . $fix['key'];
		if ( get_option( $done_key ) || ! add_option( $done_key . '_lock', time(), '', 'no' ) ) {
			continue;
		}
		$from = DateTimeImmutable::createFromFormat( '!d/m/Y', $fix['from'], $timezone );
		$to   = DateTimeImmutable::createFromFormat( '!d/m/Y', $fix['to'], $timezone );
		$data = emc_prayer_load_active_data();
		if ( ! $data || ! $from || ! $to ) {
			delete_option( $done_key . '_lock' );
			continue;
		}

		$changed = 0;
		foreach ( $data as $position => $entry ) {
			$date = DateTimeImmutable::createFromFormat( '!d/m/Y', $entry['date'], $timezone );
			if ( ! $date || $date < $from || $date > $to ) {
				continue;
			}
			if ( ( $entry['iqamah'][ $fix['prayer'] ] ?? '' ) !== $fix['time'] ) {
				$data[ $position ]['iqamah'][ $fix['prayer'] ] = $fix['time'];
				$changed++;
			}
		}

		if ( $changed ) {
			$saved = emc_save_prayer_timetable_data( $data, sprintf( 'Fix %s iqamah %s, %s to %s', $fix['prayer'], $fix['time'], $fix['from'], $fix['to'] ) );
			if ( is_wp_error( $saved ) ) {
				delete_option( $done_key . '_lock' );
				continue;
			}
			do_action( 'litespeed_purge_all' );
		}
		update_option( $done_key, $changed, 'no' );
		delete_option( $done_key . '_lock' );
	}
}
add_action( 'init', 'emc_prayer_apply_one_time_fixes', 20 );
