<?php
/**
 * Timed site notice and date-specific Jumu'ah arrangements.
 *
 * - Site notice: a bar pinned to the bottom of every page between a start
 *   and end date (Website Content → "Site notice"). It shows and hides
 *   itself by date, so it never needs to be remembered and switched off.
 * - Jumu'ah exceptions: one line per Friday whose times or venue differ
 *   from normal. The header bar, Prayer Times card and monthly table use
 *   them for that date only.
 *
 * Dates are checked in the browser as well as on the server, so pages
 * served from cache still switch at the right time.
 *
 * @package emc-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Today's date (Y-m-d) at the centre.
 *
 * @return string
 */
function emc_site_today() {
	return ( new DateTimeImmutable( 'now', emc_site_timezone() ) )->format( 'Y-m-d' );
}

/**
 * Parse a Y-m-d date setting.
 *
 * @param string $value Setting value.
 * @return string Y-m-d or ''.
 */
function emc_site_notice_date( $value ) {
	$value = trim( (string) $value );
	$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
	return $date && $date->format( 'Y-m-d' ) === $value ? $value : '';
}

/**
 * The configured notice, or null when there is nothing to show (now or later).
 *
 * @return array|null
 */
function emc_site_notice() {
	$text  = trim( (string) emc_site_setting( 'emc_site_notice_text', '' ) );
	$title = trim( (string) emc_site_setting( 'emc_site_notice_title', '' ) );
	if ( '' === $text && '' === $title ) {
		return null;
	}

	$start = emc_site_notice_date( emc_site_setting( 'emc_site_notice_start', '' ) );
	$end   = emc_site_notice_date( emc_site_setting( 'emc_site_notice_end', '' ) );
	$today = emc_site_today();
	if ( $end && $today > $end ) {
		return null;
	}

	return array(
		'title'      => $title,
		'text'       => $text,
		'link'       => (string) emc_site_setting( 'emc_site_notice_link', '' ),
		'link_label' => (string) emc_site_setting( 'emc_site_notice_link_label', '' ),
		'start'      => $start,
		'end'        => $end,
		'active'     => ! $start || $today >= $start,
	);
}

/**
 * Date-specific Jumu'ah arrangements, keyed by DD/MM/YYYY.
 *
 * One line per Friday: "25/12/2026 | 12:30 | 13:10 | Venue". The second
 * time and the venue are optional; lines starting with # are ignored.
 *
 * @return array<string,array{first:string,second:string,location:string}>
 */
function emc_jumuah_exceptions() {
	$raw        = (string) emc_site_setting( 'emc_jumuah_exceptions', '' );
	$exceptions = array();

	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || '#' === $line[0] ) {
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line ) );
		$date  = function_exists( 'emc_prayer_normalize_date' ) ? emc_prayer_normalize_date( $parts[0] ) : $parts[0];
		if ( ! $date ) {
			continue;
		}

		$times = array();
		foreach ( array( 1, 2 ) as $index ) {
			$value = $parts[ $index ] ?? '';
			$time  = function_exists( 'emc_prayer_normalize_time' ) ? emc_prayer_normalize_time( $value ) : $value;
			$times[] = is_string( $time ) ? $time : '';
		}
		if ( '' === $times[0] ) {
			continue;
		}

		$exceptions[ $date ] = array(
			'first'    => $times[0],
			'second'   => $times[1],
			'location' => sanitize_text_field( $parts[3] ?? '' ),
		);
	}

	return $exceptions;
}

/**
 * Add the Jumu'ah exceptions to the prayer scripts' data.
 *
 * @param array $data Data passed to emcPrayer.
 * @return array
 */
function emc_prayer_script_data( $data ) {
	$data['jumuahExceptions'] = (object) emc_jumuah_exceptions();
	return $data;
}

/**
 * Print the site notice bar.
 */
function emc_render_site_notice() {
	if ( is_admin() ) {
		return;
	}
	$notice = emc_site_notice();
	if ( ! $notice ) {
		return;
	}
	?>
	<div class="emc-site-notice" id="emc-site-notice" role="region" aria-label="<?php esc_attr_e( 'Important notice', 'emc-theme' ); ?>"
		data-start="<?php echo esc_attr( $notice['start'] ); ?>" data-end="<?php echo esc_attr( $notice['end'] ); ?>"
		<?php echo $notice['active'] ? '' : 'hidden'; ?>>
		<div class="container emc-site-notice-inner">
			<i class="fas fa-bullhorn emc-site-notice-icon" aria-hidden="true"></i>
			<div class="emc-site-notice-body">
				<?php if ( $notice['title'] ) : ?><strong class="emc-site-notice-title"><?php echo esc_html( $notice['title'] ); ?></strong><?php endif; ?>
				<?php if ( $notice['text'] ) : ?><span class="emc-site-notice-text"><?php echo nl2br( esc_html( $notice['text'] ) ); ?></span><?php endif; ?>
			</div>
			<?php if ( $notice['link'] ) : ?>
				<a class="emc-site-notice-link" href="<?php echo esc_url( $notice['link'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $notice['link_label'] ?: __( 'Directions', 'emc-theme' ) ); ?></a>
			<?php endif; ?>
			<button type="button" class="emc-site-notice-toggle" aria-expanded="true" aria-controls="emc-site-notice"><span class="screen-reader-text"><?php esc_html_e( 'Show less', 'emc-theme' ); ?></span><i class="fas fa-chevron-down" aria-hidden="true"></i></button>
		</div>
	</div>
	<script>
	(function () {
		var bar = document.getElementById('emc-site-notice');
		if (!bar) return;
		var tz = <?php echo wp_json_encode( emc_site_timezone_string() ); ?>;
		var today;
		try {
			today = new Intl.DateTimeFormat('en-CA', { timeZone: tz, year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
		} catch (e) {
			today = new Date().toISOString().slice(0, 10);
		}
		var start = bar.getAttribute('data-start'), end = bar.getAttribute('data-end');
		var show = (!start || today >= start) && (!end || today <= end);
		bar.hidden = !show;
		if (!show) return;

		// Keep page content clear of the fixed bar, and sit just above the
		// cookie banner while a first-time visitor still has it on screen.
		function pad() {
			var cookie = document.getElementById('cookie-banner');
			var lift = cookie && cookie.classList.contains('show') && !cookie.style.transform ? cookie.offsetHeight : 0;
			if (bar.style.bottom !== lift + 'px') bar.style.bottom = lift + 'px';
			if (document.body.style.paddingBottom !== bar.offsetHeight + 'px') document.body.style.paddingBottom = bar.offsetHeight + 'px';
		}
		pad();
		window.addEventListener('resize', pad, { passive: true });
		if ('ResizeObserver' in window) new ResizeObserver(pad).observe(bar);
		if ('MutationObserver' in window) {
			new MutationObserver(pad).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style'] });
		}

		// Visitors can shrink it to the title for this visit, never remove it.
		var toggle = bar.querySelector('.emc-site-notice-toggle');
		var key = 'emcNoticeMin:' + start + ':' + end;
		function setMin(min) {
			bar.classList.toggle('is-minimised', min);
			toggle.setAttribute('aria-expanded', min ? 'false' : 'true');
			toggle.querySelector('.screen-reader-text').textContent = min ? 'Show more' : 'Show less';
			try { sessionStorage.setItem(key, min ? '1' : ''); } catch (e) {}
		}
		try { if (sessionStorage.getItem(key)) setMin(true); } catch (e) {}
		toggle.addEventListener('click', function () { setMin(!bar.classList.contains('is-minimised')); });
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'emc_render_site_notice', 5 );
