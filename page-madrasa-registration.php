<?php
/**
 * Template Name: Madrasa Registration
 * Template Post Type: page
 *
 * Registration page for Essex Muslim Centre's weekend Madrasa.
 *
 * Replaces the old "register via an Event" workaround with a direct
 * application into IBEAMS: the form itself is fetched server-side from
 * IBEAMS' public application-form API and echoed inline, so submissions
 * create a real application in IBEAMS instead of a WordPress form entry.
 *
 * @package emc-theme
 */

get_header();
?>
<main class="madrasa-reg-page">
    <section class="madrasa-reg-hero" aria-labelledby="madrasa-reg-title">
        <div class="container madrasa-reg-hero-inner">
            <span class="madrasa-reg-eyebrow"><i class="fas fa-book-open" aria-hidden="true"></i> <?php esc_html_e( 'Weekend Madrasa', 'emc-theme' ); ?></span>
            <h1 id="madrasa-reg-title"><?php esc_html_e( 'Madrasa Registration', 'emc-theme' ); ?></h1>
            <p><?php esc_html_e( 'Register your child for Qur’an, Islamic Studies, and Hifdh classes at Essex Muslim Centre. Applications are reviewed by our Madrasa admin team, who will contact you to confirm admission.', 'emc-theme' ); ?></p>
        </div>
    </section>

    <section class="madrasa-reg-section" id="madrasa-registration-form">
        <div class="container"><div class="madrasa-reg-layout">
            <article class="madrasa-reg-form-card">
                <header class="madrasa-reg-form-header">
                    <span class="madrasa-reg-form-icon" aria-hidden="true"><i class="fas fa-graduation-cap"></i></span>
                    <div>
                        <span><?php esc_html_e( 'Student Application', 'emc-theme' ); ?></span>
                        <h2><?php esc_html_e( 'Register your child for the Madrasa', 'emc-theme' ); ?></h2>
                        <p><?php esc_html_e( 'Please complete the form below. All fields marked are required by our admissions team.', 'emc-theme' ); ?></p>
                    </div>
                </header>

                <div class="madrasa-reg-embed">
                    <?php
                    /**
                     * Fetch the IBEAMS public application form server-side and
                     * echo its markup directly, exactly as IBEAMS instructs.
                     *
                     * The remote URL is never exposed to the browser and must
                     * never be linked to directly or used as an <iframe src> —
                     * only ever fetched here, server-side.
                     */
                    $ibeams_form_url = 'https://emc.ibeams1.uk/api/application-form/?form=only';
                    $ibeams_response = wp_remote_get(
                        $ibeams_form_url,
                        array( 'timeout' => 15 )
                    );

                    if ( is_wp_error( $ibeams_response ) || 200 !== (int) wp_remote_retrieve_response_code( $ibeams_response ) ) {
                        if ( is_wp_error( $ibeams_response ) ) {
                            error_log( 'EMC Madrasa registration: IBEAMS form fetch failed — ' . $ibeams_response->get_error_message() );
                        } else {
                            error_log( 'EMC Madrasa registration: IBEAMS form fetch returned HTTP ' . wp_remote_retrieve_response_code( $ibeams_response ) );
                        }
                        ?>
                        <div class="madrasa-reg-error">
                            <i class="fas fa-triangle-exclamation" aria-hidden="true"></i>
                            <p><?php esc_html_e( 'The registration form could not be loaded right now. Please try again shortly, or contact the Madrasa office directly.', 'emc-theme' ); ?></p>
                            <a class="btn btn-outline" href="mailto:info@essexmuslimcentre.org"><?php esc_html_e( 'Email the Madrasa office', 'emc-theme' ); ?></a>
                        </div>
                        <?php
                    } else {
                        // Trusted, documented IBEAMS endpoint built specifically for server-side embedding — intentionally unescaped.
                        echo wp_remote_retrieve_body( $ibeams_response ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    }
                    ?>
                </div>
            </article>

            <aside class="madrasa-reg-info">
                <div class="madrasa-reg-info-card">
                    <i class="fas fa-list-check" aria-hidden="true"></i>
                    <h2><?php esc_html_e( 'Our Programmes', 'emc-theme' ); ?></h2>
                    <ul>
                        <li><span><i class="fas fa-check" aria-hidden="true"></i></span><?php esc_html_e( 'Qur’an for Beginners (Qaa’idah, Arabic reading & writing)', 'emc-theme' ); ?></li>
                        <li><span><i class="fas fa-check" aria-hidden="true"></i></span><?php esc_html_e( 'Qur’an Recitation (Tajweed & fluency)', 'emc-theme' ); ?></li>
                        <li><span><i class="fas fa-check" aria-hidden="true"></i></span><?php esc_html_e( 'Islamic Studies (Aqeedah, Hadith, Fiqh, Akhlaaq, Aadaab & Islamic History)', 'emc-theme' ); ?></li>
                        <li><span><i class="fas fa-check" aria-hidden="true"></i></span><?php esc_html_e( 'Hifdh Programme (Full / Partial memorisation)', 'emc-theme' ); ?></li>
                    </ul>
                </div>
                <div class="madrasa-reg-info-card">
                    <i class="fas fa-users" aria-hidden="true"></i>
                    <h2><?php esc_html_e( 'What happens next?', 'emc-theme' ); ?></h2>
                    <ol>
                        <li><span>1</span><?php esc_html_e( 'A member of the Madrasa admin team reviews your registration.', 'emc-theme' ); ?></li>
                        <li><span>2</span><?php esc_html_e( 'We contact you by phone or email to confirm admission and answer any questions.', 'emc-theme' ); ?></li>
                        <li><span>3</span><?php esc_html_e( 'We let you know the start date and welcome your child to the Madrasa, insha’Allah.', 'emc-theme' ); ?></li>
                    </ol>
                </div>
                <div class="madrasa-reg-info-note">
                    <i class="fas fa-circle-info" aria-hidden="true"></i>
                    <p><?php esc_html_e( 'Minimum admission age is 5 years old. Classes currently run for school years Nursery to Year 6.', 'emc-theme' ); ?></p>
                </div>
            </aside>
        </div></div>
    </section>
</main>
<?php get_footer(); ?>
