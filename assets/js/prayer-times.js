/**
 * EMC Prayer Times — prayer-times.js
 *
 * Uses real 2026 prayer data from prayer-data.json (exported from MasjidBox athan XLSX).
 * Features:
 *  - Today's widget: adhan + iqamah from real data, live countdown to next prayer
 *  - Hijri date display from real data
 *  - Monthly timetable: prev/next month navigation, today row highlighted
 *  - Friday Jumu'ah time shown in timetable
 *
 * Data shape (per entry):
 *  { date:"DD/MM/YYYY", hijri:"...", adhan:{fajr,sunrise,dhuhr,asr,maghrib,isha,jumuah}, iqamah:{fajr,dhuhr,asr,maghrib,isha,jumuah} }
 */
document.addEventListener('DOMContentLoaded', () => {

    const DAYS   = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
    const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    const HIJRI_MONTHS = ['Muharram', 'Safar', 'Rabi Al-Awwal', 'Rabi Al-Thani', 'Jumada Al-Awwal', 'Jumada Al-Thani', 'Rajab', 'Sha\'ban', 'Ramadan', 'Shawwal', 'Dhul-Qa\'dah', 'Dhul-Hijjah'];
    const SITE_TIME_ZONE = (typeof emcPrayer !== 'undefined' && emcPrayer.timezone)
        ? emcPrayer.timezone
        : Intl.DateTimeFormat().resolvedOptions().timeZone;

    /* ------------------------------------------------------------------ */
    /*  Helpers                                                             */
    /* ------------------------------------------------------------------ */

    /**
     * Parse "HH:MM" (24-hr) into total minutes from midnight.
     * Returns null if string is empty / falsy.
     */
    function parseTime(str) {
        if (!str || str.trim() === '') return null;
        const parts = str.trim().split(':');
        if (parts.length < 2) return null;
        return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
    }

    /**
     * Format minutes-from-midnight into "H:MM AM/PM".
     */
    function fmtTime(mins) {
        if (mins === null || mins === undefined) return '—';
        const h24 = Math.floor(mins / 60) % 24;
        const m   = mins % 60;
        const ampm = h24 < 12 ? 'AM' : 'PM';
        const h12  = h24 % 12 || 12;
        return `${h12}:${String(m).padStart(2, '0')} ${ampm}`;
    }

    function zonedParts(d) {
        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: SITE_TIME_ZONE,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23',
        }).formatToParts(d);

        const get = (type) => parts.find(part => part.type === type)?.value || '';
        return {
            year: parseInt(get('year'), 10),
            month: parseInt(get('month'), 10),
            day: parseInt(get('day'), 10),
            hour: parseInt(get('hour'), 10),
            minute: parseInt(get('minute'), 10),
            second: parseInt(get('second'), 10),
        };
    }

    /** Build a "DD/MM/YYYY" key from the WordPress site timezone */
    function dateKey(d) {
        const parts = zonedParts(d);
        const dd = String(parts.day).padStart(2, '0');
        const mm = String(parts.month).padStart(2, '0');
        return `${dd}/${mm}/${parts.year}`;
    }

    function ordinal(n) {
        const mod100 = n % 100;
        if (mod100 >= 11 && mod100 <= 13) return `${n}th`;
        if (n % 10 === 1) return `${n}st`;
        if (n % 10 === 2) return `${n}nd`;
        if (n % 10 === 3) return `${n}rd`;
        return `${n}th`;
    }

    function formatGregorian(d) {
        const parts = zonedParts(d);
        const month = new Intl.DateTimeFormat('en-GB', {
            timeZone: SITE_TIME_ZONE,
            month: 'long',
        }).format(d);
        return `${ordinal(parts.day)} ${month} ${parts.year}`;
    }

    function formatHijri(d) {
        try {
            const parts = new Intl.DateTimeFormat('en-GB-u-ca-islamic-umalqura', {
                timeZone: SITE_TIME_ZONE,
                day: 'numeric',
                month: 'numeric',
                year: 'numeric',
            }).formatToParts(d);
            const day = parts.find(part => part.type === 'day')?.value || '';
            const monthNumber = parseInt(parts.find(part => part.type === 'month')?.value || '', 10);
            const month = HIJRI_MONTHS[monthNumber - 1] || '';
            const year = parts.find(part => part.type === 'year')?.value || '';
            return `${day} ${month} ${year}`.trim();
        } catch (_) {
            return '';
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Load JSON data                                                      */
    /* ------------------------------------------------------------------ */

    // emcPrayer.dataUrl is injected by wp_localize_script in template-prayer-times.php
    const dataUrl = (typeof emcPrayer !== 'undefined' && emcPrayer.dataUrl)
        ? emcPrayer.dataUrl
        : '/wp-content/themes/emc-theme/assets/js/prayer-data.json'; // fallback

    initDailyRefresh();
    initJumuahCard();

    /**
     * Jumu'ah card: show this week's special arrangement (times and venue)
     * when the "Special Jumu'ah dates" setting has one for this Friday.
     */
    function initJumuahCard() {
        const exceptions = (typeof emcPrayer !== 'undefined' && emcPrayer.jumuahExceptions) || {};
        const p = zonedParts(new Date());
        const friday = new Date(Date.UTC(p.year, p.month - 1, p.day));
        friday.setUTCDate(friday.getUTCDate() + ((5 - friday.getUTCDay() + 7) % 7));
        const key = `${String(friday.getUTCDate()).padStart(2, '0')}/${String(friday.getUTCMonth() + 1).padStart(2, '0')}/${friday.getUTCFullYear()}`;
        const special = exceptions[key];
        if (!special) return;

        const firstEl   = document.getElementById('pt-jumuah-first');
        const secondEl  = document.getElementById('pt-jumuah-second');
        const specialEl = document.getElementById('pt-jumuah-special');
        if (firstEl) firstEl.textContent = fmtTime(parseTime(special.first));
        if (secondEl && special.second) secondEl.textContent = fmtTime(parseTime(special.second));
        if (specialEl) {
            const day = new Intl.DateTimeFormat('en-GB', { timeZone: 'UTC', weekday: 'long', day: 'numeric', month: 'long' }).format(friday);
            specialEl.textContent = `${day}${special.location ? ' at ' + special.location : ''}`;
            specialEl.hidden = false;
        }
    }

    fetch(dataUrl)
        .then(r => r.json())
        .then(rawData => {
            // Build a map: "DD/MM/YYYY" -> entry
            const dataMap = {};
            rawData.forEach(entry => { dataMap[entry.date] = entry; });

            initTodayWidget(dataMap);
            initMonthlyTimetable(dataMap);
            initScrollReveal();
        })
        .catch(err => {
            console.warn('[EMC] Could not load prayer-data.json:', err);
            // Graceful fallback: hide timetable loading state
            initScrollReveal();
        });

    /**
     * Reload at the first minute of a new day in the WordPress timezone.
     * This keeps the date badge, prayer widget and timetable in sync.
     */
    function initDailyRefresh() {
        let activeDateKey = dateKey(new Date());

        setInterval(() => {
            const latestDateKey = dateKey(new Date());
            if (latestDateKey !== activeDateKey) {
                activeDateKey = latestDateKey;
                window.location.reload();
            }
        }, 60000);
    }
    /* ------------------------------------------------------------------ */
    /*  Today's Widget                                                      */
    /* ------------------------------------------------------------------ */

    function initTodayWidget(dataMap) {
        const today    = new Date();
        const key      = dateKey(today);
        const entry    = dataMap[key];

        const gregEl = document.getElementById('gregorian-today');
        if (gregEl) gregEl.textContent = formatGregorian(today);

        const hijriEl = document.getElementById('hijri-today');
        if (hijriEl) hijriEl.textContent = formatHijri(today);

        if (!entry) return; // No prayer-time data for today (e.g. next year)

        const adhan  = entry.adhan;
        const iqamah = entry.iqamah;

        // Ordered prayer list used by the widget (matches template PHP order)
        const WIDGET_PRAYERS = [
            { key: 'fajr',    label: 'Fajr',    hasIqamah: true  },
            { key: 'sunrise', label: 'Sunrise',  hasIqamah: false },
            { key: 'dhuhr',   label: 'Dhuhr',   hasIqamah: true  },
            { key: 'asr',     label: 'Asr',     hasIqamah: true  },
            { key: 'maghrib', label: 'Maghrib',  hasIqamah: true  },
            { key: 'isha',    label: 'Isha',    hasIqamah: true  },
        ];

        // Build a time-sorted list of adhan times for countdown
        const prayerTimesMinutes = [];
        WIDGET_PRAYERS.forEach(p => {
            const mins = parseTime(adhan[p.key]);
            if (mins !== null) {
                prayerTimesMinutes.push({ label: p.label, mins });
            }
        });

        // Update pt-row elements already in the DOM (set by PHP)
        const ptRows = document.querySelectorAll('.pt-row');
        ptRows.forEach(row => {
            const name = row.getAttribute('data-prayer');
            const prayer = WIDGET_PRAYERS.find(p => p.label === name);
            if (!prayer) return;

            const adhanTime  = adhan[prayer.key]  ? fmtTime(parseTime(adhan[prayer.key]))  : '—';
            const iqamaTime  = prayer.hasIqamah && iqamah[prayer.key] ? fmtTime(parseTime(iqamah[prayer.key])) : '—';

            const adhanEl = row.querySelector('.pt-adhan');
            const iqamaEl = row.querySelector('.pt-iqama');
            if (adhanEl) adhanEl.textContent = adhanTime;
            if (iqamaEl) iqamaEl.textContent = iqamaTime;
        });

        // ── Live Countdown to next prayer ──────────────────────────────
        const countdownEl     = document.getElementById('live-countdown');
        const nextPrayerNameEl = document.getElementById('next-prayer-name');

        function updateCountdown() {
            const now     = new Date();
            const nowParts = zonedParts(now);
            const nowMins = nowParts.hour * 60 + nowParts.minute;
            const nowSecs = nowParts.second;

            // Find next prayer (first one that is still in the future)
            let next = prayerTimesMinutes.find(p => p.mins > nowMins);
            if (!next) {
                // All passed today — next is Fajr tomorrow (data not available, show Fajr label)
                next = prayerTimesMinutes[0];
            }

            if (nextPrayerNameEl) nextPrayerNameEl.textContent = next.label;

            let diffMins = next.mins - nowMins;
            if (diffMins < 0) diffMins += 24 * 60; // next day
            let diffSecs = diffMins * 60 - nowSecs;
            if (diffSecs < 0) diffSecs = 0;

            const hh = Math.floor(diffSecs / 3600);
            const mm = Math.floor((diffSecs % 3600) / 60);
            const ss = diffSecs % 60;
            const pad = n => String(n).padStart(2, '0');

            if (countdownEl) countdownEl.textContent = `${pad(hh)}:${pad(mm)}:${pad(ss)}`;

            // Highlight active / next prayer row
            const ptRows2 = document.querySelectorAll('.pt-row');
            ptRows2.forEach(row => {
                const name = row.getAttribute('data-prayer');
                const isNext = (name === next.label);
                row.classList.toggle('active', isNext);
                const badge = row.querySelector('.next-badge');
                if (badge) badge.style.display = isNext ? '' : 'none';
            });
        }

        setInterval(updateCountdown, 1000);
        updateCountdown();
    }

    /* ------------------------------------------------------------------ */
    /*  Monthly Timetable                                                   */
    /* ------------------------------------------------------------------ */

    function initMonthlyTimetable(dataMap) {
        const today = new Date();
        const todayParts = zonedParts(today);
        let currentYear  = todayParts.year;
        let currentMonth = todayParts.month - 1; // 0-indexed
        const downloadBtn = document.getElementById('download-timetable-pdf');

        // Update table headers to include Iqamah columns
        const thead = document.querySelector('#timetable thead tr');
        if (thead) {
            thead.innerHTML = `
                <th>Date</th>
                <th>Day</th>
                <th><i class="fas fa-sun"></i> Fajr</th>
                <th class="iqamah-col">Iqamah</th>
                <th><i class="fas fa-cloud-sun"></i> Sunrise</th>
                <th><i class="fas fa-sun"></i> Dhuhr</th>
                <th class="iqamah-col">Iqamah</th>
                <th><i class="fas fa-sun"></i> Asr</th>
                <th class="iqamah-col">Iqamah</th>
                <th><i class="fas fa-moon"></i> Maghrib</th>
                <th><i class="fas fa-moon"></i> Isha</th>
                <th class="iqamah-col">Iqamah</th>
                <th><i class="fas fa-star-and-crescent"></i> Jumu'ah</th>
            `;
        }

        function renderTimetable(year, month) {
            const body      = document.getElementById('timetable-body');
            const titleEl   = document.querySelector('.month-current');
            const headingEl = document.getElementById('timetable-heading');
            const prevBtn   = document.getElementById('prev-month');
            const nextBtn   = document.getElementById('next-month');
            if (!body) return;

            // Nav labels
            if (titleEl)  titleEl.textContent = `${MONTHS[month]} ${year}`;
            if (headingEl) headingEl.textContent = `${MONTHS[month]} ${year} Timetable`;
            if (prevBtn)  prevBtn.innerHTML = `<i class="fas fa-chevron-left"></i> ${MONTHS[(month - 1 + 12) % 12]}`;
            if (nextBtn)  nextBtn.innerHTML = `${MONTHS[(month + 1) % 12]} <i class="fas fa-chevron-right"></i>`;

            const daysInMonth    = new Date(year, month + 1, 0).getDate();
            const todayDate      = zonedParts(new Date());
            const isCurrentMonth = todayDate.year === year && (todayDate.month - 1) === month;

            const jumuahOverride = (typeof emcPrayer !== 'undefined' && emcPrayer.jumuahOverride)
                ? emcPrayer.jumuahOverride.trim()
                : '';
            const jumuahExceptions = (typeof emcPrayer !== 'undefined' && emcPrayer.jumuahExceptions) || {};

            let html = '';
            let hasData = false;
            for (let d = 1; d <= daysInMonth; d++) {
                const dateObj  = new Date(year, month, d);
                const dayName  = DAYS[dateObj.getDay()];
                const isFriday = dateObj.getDay() === 5;
                const isToday  = isCurrentMonth && todayDate.day === d;

                const dd  = String(d).padStart(2, '0');
                const mm  = String(month + 1).padStart(2, '0');
                const key = `${dd}/${mm}/${year}`;
                const entry = dataMap[key];
                if (entry) hasData = true;

                const a = entry ? entry.adhan  : {};
                const q = entry ? entry.iqamah : {};

                const fmt = (obj, k) => {
                    const v = parseTime(obj[k]);
                    return v !== null ? fmtTime(v) : '—';
                };

                // Jumu'ah: a special arrangement for this date, else the manual
                // override, else the timetable's adhan time (Friday only)
                const special = jumuahExceptions[key];
                const jumuahCell = isFriday
                    ? `<td class="jumuah-col">${special ? fmtTime(parseTime(special.first)) + (special.second ? ' &amp; ' + fmtTime(parseTime(special.second)) : '') : (jumuahOverride || fmt(a, 'jumuah'))}</td>`
                    : `<td class="jumuah-col">—</td>`;

                html += `
                    <tr class="${isToday ? 'is-today' : ''} ${isFriday ? 'is-friday' : ''}">
                        <td>${d}${isToday ? '<span class="today-tag">Today</span>' : ''}</td>
                        <td class="day-col">${dayName}</td>
                        <td>${fmt(a, 'fajr')}</td>
                        <td class="iqamah-col dimmed">${fmt(q, 'fajr')}</td>
                        <td>${fmt(a, 'sunrise')}</td>
                        <td>${fmt(a, 'dhuhr')}</td>
                        <td class="iqamah-col dimmed">${fmt(q, 'dhuhr')}</td>
                        <td>${fmt(a, 'asr')}</td>
                        <td class="iqamah-col dimmed">${fmt(q, 'asr')}</td>
                        <td>${fmt(a, 'maghrib')}</td>
                        <td>${fmt(a, 'isha')}</td>
                        <td class="iqamah-col dimmed">${fmt(q, 'isha')}</td>
                        ${jumuahCell}
                    </tr>`;
            }

            body.innerHTML = html || '<tr><td colspan="13" style="text-align:center;padding:2rem;color:#999;">No data available for this month.</td></tr>';

            if (downloadBtn) {
                downloadBtn.disabled = !hasData;
                downloadBtn.title = hasData
                    ? `Download ${MONTHS[month]} ${year} timetable as PDF`
                    : 'No timetable data is available for this month';
            }
        }

        renderTimetable(currentYear, currentMonth);

        document.getElementById('prev-month')?.addEventListener('click', () => {
            currentMonth--;
            if (currentMonth < 0) { currentMonth = 11; currentYear--; }
            renderTimetable(currentYear, currentMonth);
        });

        document.getElementById('next-month')?.addEventListener('click', () => {
            currentMonth++;
            if (currentMonth > 11) { currentMonth = 0; currentYear++; }
            renderTimetable(currentYear, currentMonth);
        });

        downloadBtn?.addEventListener('click', () => {
            if (!window.EMCPrayerPDF || downloadBtn.disabled) return;

            window.EMCPrayerPDF.downloadMonth(dataMap, currentYear, currentMonth, {
                siteName: (typeof emcPrayer !== 'undefined' && emcPrayer.siteName)
                    ? emcPrayer.siteName
                    : 'Essex Muslim Centre',
                location: (typeof emcPrayer !== 'undefined' && emcPrayer.location)
                    ? emcPrayer.location
                    : 'Chelmsford, Essex'
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Scroll Reveal                                                       */
    /* ------------------------------------------------------------------ */

    function initScrollReveal() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('reveal');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.scroll-reveal').forEach(el => observer.observe(el));
    }
});
