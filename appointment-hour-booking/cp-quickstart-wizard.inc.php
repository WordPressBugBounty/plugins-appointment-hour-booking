<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
    echo esc_html__( 'Direct access not allowed.', 'appointment-hour-booking' );
    exit;
}

global $wpdb;

$qs_nonce       = wp_create_nonce( 'cpappb_quickstart_wizard' );
$qs_list_url    = admin_url( 'admin.php?page=' . $this->menu_parameter );
$qs_site_name   = get_bloginfo( 'name' );
$qs_admin_email = get_option( 'admin_email' );
if ( ! is_email( $qs_admin_email ) ) {
    $qs_admin_email = get_the_author_meta( 'user_email', get_current_user_id() );
}

// Suggest a domain-matched "From" address when admin_email uses a free webmail provider
$qs_host       = wp_parse_url( home_url(), PHP_URL_HOST );
$qs_clean_host = preg_replace( '/^www\./i', '', (string) $qs_host );
$qs_from_email = $qs_admin_email;
if (
    '' !== $qs_clean_host &&
    strpos( $qs_clean_host, '.' ) !== false &&
    preg_match( '/@(gmail|yahoo|hotmail|outlook|live|aol|icloud)\./i', (string) $qs_admin_email )
) {
    $qs_from_email = 'bookings@' . $qs_clean_host;
}

// Detect whether only the untouched starter "Form 1" exists with 0 bookings
$qs_forms_table   = $wpdb->prefix . $this->table_items;
$qs_msgs_table    = $wpdb->prefix . $this->table_messages;
$qs_existing_rows = $wpdb->get_results( "SELECT id, form_name FROM {$qs_forms_table} ORDER BY id ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$qs_total_msgs    = intval( $wpdb->get_var( "SELECT COUNT(id) FROM {$qs_msgs_table}" ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

$qs_starter_cal_id   = 0;
$qs_starter_cal_name = '';
if ( is_array( $qs_existing_rows ) && count( $qs_existing_rows ) === 1 && 0 === $qs_total_msgs && 'Form 1' === trim( (string) $qs_existing_rows[0]->form_name ) ) {
    $qs_starter_cal_id   = intval( $qs_existing_rows[0]->id );
    $qs_starter_cal_name = (string) $qs_existing_rows[0]->form_name;
}

$qs_pages = get_pages( array(
    'post_status' => array( 'publish', 'draft', 'private' ),
    'sort_column' => 'post_title',
    'sort_order'  => 'ASC',
) );

$qs_posts = get_posts( array(
    'post_type'      => 'post',
    'post_status'    => array( 'publish', 'draft', 'private' ),
    'posts_per_page' => 100,
    'orderby'        => 'title',
    'order'          => 'ASC',
) );

$qs_can_publish_pages = current_user_can( 'publish_pages' );
$qs_can_publish_posts = current_user_can( 'publish_posts' );
$qs_is_first_run      = ( get_option( 'cp_cpappb_quickstart_pending', '' ) === '1' );

// Pre-configured use-case templates based on Appointment Hour Booking core scenarios
$qs_presets = array(
    'medical' => array(
        'title'         => __( 'Medical, Clinic & Therapy', 'appointment-hour-booking' ),
        'desc'          => __( 'Patient appointments with different visit lengths and fees.', 'appointment-hour-booking' ),
        'icon'          => 'dashicons-heart',
        'cal_name'      => __( 'Clinic Appointments', 'appointment-hour-booking' ),
        'form_title'    => __( 'Book an Appointment', 'appointment-hour-booking' ),
        'form_desc'     => __( 'Choose your appointment type, pick an available date and time, and enter your details.', 'appointment-hour-booking' ),
        'page_title'    => __( 'Book an Appointment', 'appointment-hour-booking' ),
        'working_days'  => array( false, true, true, true, true, true, false ),
        'open_h1'       => 9,
        'open_h2'       => 18,
        'military_time' => 0,
        'show_cost'     => true,
        'show_end_time' => false,
        'include_name'  => true,
        'include_phone' => true,
        'include_gdpr'  => true,
        'services'      => array(
            array( 'name' => __( 'General Consultation', 'appointment-hour-booking' ), 'duration' => 30, 'price' => 60, 'capacity' => 1 ),
            array( 'name' => __( 'Follow-up Visit', 'appointment-hour-booking' ),      'duration' => 15, 'price' => 35, 'capacity' => 1 ),
            array( 'name' => __( 'Full Check-up', 'appointment-hour-booking' ),        'duration' => 60, 'price' => 120, 'capacity' => 1 ),
        ),
    ),
    'fitness' => array(
        'title'         => __( 'Personal Training & Fitness', 'appointment-hour-booking' ),
        'desc'          => __( '1-on-1 coaching sessions or multi-spot small group workouts.', 'appointment-hour-booking' ),
        'icon'          => 'dashicons-universal-access',
        'cal_name'      => __( 'Training Sessions', 'appointment-hour-booking' ),
        'form_title'    => __( 'Book a Training Session', 'appointment-hour-booking' ),
        'form_desc'     => __( 'Select your session type and reserve your spot on the schedule.', 'appointment-hour-booking' ),
        'page_title'    => __( 'Book a Training Session', 'appointment-hour-booking' ),
        'working_days'  => array( false, true, true, true, true, true, true ),
        'open_h1'       => 7,
        'open_h2'       => 20,
        'military_time' => 0,
        'show_cost'     => true,
        'show_end_time' => true,
        'include_name'  => true,
        'include_phone' => true,
        'include_gdpr'  => false,
        'services'      => array(
            array( 'name' => __( '1-on-1 Personal Training', 'appointment-hour-booking' ), 'duration' => 60, 'price' => 50, 'capacity' => 1 ),
            array( 'name' => __( 'Small Group Bootcamp', 'appointment-hour-booking' ),     'duration' => 45, 'price' => 20, 'capacity' => 8 ),
        ),
    ),
    'classes' => array(
        'title'         => __( 'Classes, Courses & Tutoring', 'appointment-hour-booking' ),
        'desc'          => __( 'Group classes with seat capacity limits or private lessons.', 'appointment-hour-booking' ),
        'icon'          => 'dashicons-welcome-learn-more',
        'cal_name'      => __( 'Class Bookings', 'appointment-hour-booking' ),
        'form_title'    => __( 'Reserve Your Class', 'appointment-hour-booking' ),
        'form_desc'     => __( 'Pick a class and reserve your seat. Availability updates automatically.', 'appointment-hour-booking' ),
        'page_title'    => __( 'Reserve a Class', 'appointment-hour-booking' ),
        'working_days'  => array( false, true, true, true, true, true, false ),
        'open_h1'       => 9,
        'open_h2'       => 20,
        'military_time' => 1,
        'show_cost'     => true,
        'show_end_time' => true,
        'include_name'  => true,
        'include_phone' => false,
        'include_gdpr'  => false,
        'services'      => array(
            array( 'name' => __( 'Group Class', 'appointment-hour-booking' ),       'duration' => 60, 'price' => 25, 'capacity' => 12 ),
            array( 'name' => __( 'Private 1-on-1 Lesson', 'appointment-hour-booking' ), 'duration' => 45, 'price' => 45, 'capacity' => 1 ),
        ),
    ),
    'rooms' => array(
        'title'         => __( 'Rooms, Venues & Equipment', 'appointment-hour-booking' ),
        'desc'          => __( 'Hourly or half-day bookings for meeting rooms, studios, or rentals.', 'appointment-hour-booking' ),
        'icon'          => 'dashicons-building',
        'cal_name'      => __( 'Room Reservations', 'appointment-hour-booking' ),
        'form_title'    => __( 'Reserve a Room', 'appointment-hour-booking' ),
        'form_desc'     => __( 'Select the space you need and choose an available time slot.', 'appointment-hour-booking' ),
        'page_title'    => __( 'Book a Room', 'appointment-hour-booking' ),
        'working_days'  => array( true, true, true, true, true, true, true ),
        'open_h1'       => 8,
        'open_h2'       => 22,
        'military_time' => 1,
        'show_cost'     => true,
        'show_end_time' => true,
        'include_name'  => true,
        'include_phone' => true,
        'include_gdpr'  => false,
        'services'      => array(
            array( 'name' => __( 'Meeting Room (1 Hour)', 'appointment-hour-booking' ), 'duration' => 60,  'price' => 40,  'capacity' => 1 ),
            array( 'name' => __( 'Event Space (Half Day)', 'appointment-hour-booking' ), 'duration' => 240, 'price' => 180, 'capacity' => 1 ),
        ),
    ),
    'salon' => array(
        'title'         => __( 'Salon, Beauty & Wellness', 'appointment-hour-booking' ),
        'desc'          => __( 'Haircuts, spa treatments, and wellness services by duration.', 'appointment-hour-booking' ),
        'icon'          => 'dashicons-star-filled',
        'cal_name'      => __( 'Salon Bookings', 'appointment-hour-booking' ),
        'form_title'    => __( 'Book Your Treatment', 'appointment-hour-booking' ),
        'form_desc'     => __( 'Choose your preferred service and pick an open time that works for you.', 'appointment-hour-booking' ),
        'page_title'    => __( 'Book a Salon Appointment', 'appointment-hour-booking' ),
        'working_days'  => array( false, false, true, true, true, true, true ),
        'open_h1'       => 9,
        'open_h2'       => 19,
        'military_time' => 0,
        'show_cost'     => true,
        'show_end_time' => false,
        'include_name'  => true,
        'include_phone' => true,
        'include_gdpr'  => false,
        'services'      => array(
            array( 'name' => __( 'Haircut & Styling', 'appointment-hour-booking' ), 'duration' => 45, 'price' => 40, 'capacity' => 1 ),
            array( 'name' => __( 'Color & Treatment', 'appointment-hour-booking' ), 'duration' => 90, 'price' => 95, 'capacity' => 1 ),
            array( 'name' => __( 'Express Manicure', 'appointment-hour-booking' ),  'duration' => 30, 'price' => 25, 'capacity' => 1 ),
        ),
    ),
    'custom' => array(
        'title'         => __( 'General Appointments / Custom', 'appointment-hour-booking' ),
        'desc'          => __( 'Start with a clean 1-hour appointment setup and customize freely.', 'appointment-hour-booking' ),
        'icon'          => 'dashicons-calendar-alt',
        'cal_name'      => __( 'Appointments Calendar', 'appointment-hour-booking' ),
        'form_title'    => __( 'Schedule an Appointment', 'appointment-hour-booking' ),
        'form_desc'     => __( 'Please select a date and time below to book your appointment.', 'appointment-hour-booking' ),
        'page_title'    => __( 'Book an Appointment', 'appointment-hour-booking' ),
        'working_days'  => array( false, true, true, true, true, true, false ),
        'open_h1'       => 9,
        'open_h2'       => 17,
        'military_time' => 1,
        'show_cost'     => false,
        'show_end_time' => false,
        'include_name'  => true,
        'include_phone' => false,
        'include_gdpr'  => false,
        'services'      => array(
            array( 'name' => __( 'Standard Appointment', 'appointment-hour-booking' ), 'duration' => 60, 'price' => 0, 'capacity' => 1 ),
        ),
    ),
);

$qs_short_days = array(
    __( 'Sun', 'appointment-hour-booking' ),
    __( 'Mon', 'appointment-hour-booking' ),
    __( 'Tue', 'appointment-hour-booking' ),
    __( 'Wed', 'appointment-hour-booking' ),
    __( 'Thu', 'appointment-hour-booking' ),
    __( 'Fri', 'appointment-hour-booking' ),
    __( 'Sat', 'appointment-hour-booking' ),
);
?>
<div class="wrap ahb-admin-wrap ahb-qs-wrap">

    <div class="ahb-header">
        <div class="ahb-header-main">
            <h1>
                <span><?php esc_html_e( 'Appointment Hour Booking — Quick Start Wizard', 'appointment-hour-booking' ); ?></span>
                <?php if ( $qs_is_first_run ) : ?>
                    <span class="ahb-pill is-approved"><?php esc_html_e( 'Welcome!', 'appointment-hour-booking' ); ?></span>
                <?php endif; ?>
            </h1>
            <p class="ahb-header-subtitle"><?php esc_html_e( 'This quick setup covers only the essential options so you can get live in under 2 minutes — full scheduling rules, custom fields, email templates, and advanced settings are always available afterward in Calendar Settings.', 'appointment-hour-booking' ); ?></p>
        </div>
        <div class="ahb-header-actions">
            <button type="button" id="ahb_qs_dismiss_btn" class="ahb-return-link">
                <?php esc_html_e( 'Skip & Go to Calendars List', 'appointment-hour-booking' ); ?> &rarr;
            </button>
        </div>
    </div>
    <hr class="wp-header-end">

    <div class="ahb-card ahb-qs-card">
        <div class="ahb-qs-stepper" role="tablist" aria-label="<?php esc_attr_e( 'Setup steps', 'appointment-hour-booking' ); ?>">
            <div class="ahb-qs-step is-active" data-step="1">
                <span class="ahb-qs-step-num">1</span>
                <span class="ahb-qs-step-label"><?php esc_html_e( 'Use Case', 'appointment-hour-booking' ); ?></span>
            </div>
            <div class="ahb-qs-step-sep" aria-hidden="true"></div>
            <div class="ahb-qs-step" data-step="2">
                <span class="ahb-qs-step-num">2</span>
                <span class="ahb-qs-step-label"><?php esc_html_e( 'Services & Hours', 'appointment-hour-booking' ); ?></span>
            </div>
            <div class="ahb-qs-step-sep" aria-hidden="true"></div>
            <div class="ahb-qs-step" data-step="3">
                <span class="ahb-qs-step-num">3</span>
                <span class="ahb-qs-step-label"><?php esc_html_e( 'Emails & Thank You', 'appointment-hour-booking' ); ?></span>
            </div>
            <div class="ahb-qs-step-sep" aria-hidden="true"></div>
            <div class="ahb-qs-step" data-step="4">
                <span class="ahb-qs-step-num">4</span>
                <span class="ahb-qs-step-label"><?php esc_html_e( 'Publish', 'appointment-hour-booking' ); ?></span>
            </div>
        </div>

        <div id="ahb_qs_global_error" class="ahb-callout is-danger ahb-hidden" style="margin:16px 24px 0 24px;" role="alert"></div>

        <!-- ==================== STEP 1: USE CASE ==================== -->
        <div class="ahb-qs-panel is-active" data-panel="1">
            <div class="ahb-card-body">
                <div class="ahb-qs-panel-head">
                    <h2><?php esc_html_e( 'What will visitors be booking?', 'appointment-hour-booking' ); ?></h2>
                    <p class="ahb-help-text"><?php esc_html_e( 'Choose the option closest to your business. We will pre-fill realistic services, durations, and working hours that you can customize in the next step.', 'appointment-hour-booking' ); ?></p>
                </div>

                <div class="ahb-qs-usecase-grid" id="ahb_qs_usecase_grid">
                    <?php
                    $first_key = true;
                    foreach ( $qs_presets as $preset_key => $preset ) :
                        $svc_count = count( $preset['services'] );
                        $svc_names = array();
                        foreach ( $preset['services'] as $sv ) {
                            $svc_names[] = $sv['name'] . ' (' . intval( $sv['duration'] ) . 'm)';
                        }
                    ?>
                        <button type="button" class="ahb-qs-usecase-card<?php echo $first_key ? ' is-selected' : ''; ?>" data-preset="<?php echo esc_attr( $preset_key ); ?>" aria-pressed="<?php echo $first_key ? 'true' : 'false'; ?>">
                            <span class="ahb-qs-usecase-icon"><span class="dashicons <?php echo esc_attr( $preset['icon'] ); ?>" aria-hidden="true"></span></span>
                            <span class="ahb-qs-usecase-body">
                                <strong class="ahb-qs-usecase-title"><?php echo esc_html( $preset['title'] ); ?></strong>
                                <span class="ahb-qs-usecase-desc"><?php echo esc_html( $preset['desc'] ); ?></span>
                                <span class="ahb-qs-usecase-preview"><?php echo esc_html( implode( ' · ', $svc_names ) ); ?></span>
                            </span>
                            <span class="ahb-qs-usecase-check" aria-hidden="true"><span class="dashicons dashicons-yes"></span></span>
                        </button>
                    <?php
                        $first_key = false;
                    endforeach;
                    ?>
                </div>

                <div class="ahb-qs-more-note" style="margin-top:16px;">
                    <span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
                    <span><strong><?php esc_html_e( 'Just a quick starting point:', 'appointment-hour-booking' ); ?></strong> <?php esc_html_e( 'The wizard shows a simplified subset of options to save time. After finishing (or skipping), the full Calendar Settings & Form Builder lets you configure different hours per weekday or specific dates, split shifts, padding/buffer times, holidays/blocked dates, min/max lead times, custom form fields, 53+ languages, email templates, and more.', 'appointment-hour-booking' ); ?></span>
                </div>

                <?php if ( $qs_starter_cal_id > 0 ) : ?>
                    <div class="ahb-qs-target-note">
                        <span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
                        <span><?php esc_html_e( 'This wizard will configure your starter booking calendar so you are ready to go right away.', 'appointment-hour-booking' ); ?></span>
                    </div>
                <?php else : ?>
                    <div class="ahb-qs-target-note">
                        <span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
                        <span><?php esc_html_e( 'This wizard will create a brand-new booking calendar alongside your existing calendars.', 'appointment-hour-booking' ); ?></span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="ahb-card-footer">
                <button type="button" class="button ahb-qs-dismiss-trigger"><?php esc_html_e( 'Skip Setup', 'appointment-hour-booking' ); ?></button>
                <button type="button" class="button button-primary ahb-pw-btn-primary" id="ahb_qs_next_1"><?php esc_html_e( 'Continue to Services & Hours', 'appointment-hour-booking' ); ?> &rarr;</button>
            </div>
        </div>

        <!-- ==================== STEP 2: SERVICES, SCHEDULE & FIELDS ==================== -->
        <div class="ahb-qs-panel" data-panel="2">
            <div class="ahb-card-body">
                <div class="ahb-qs-panel-head">
                    <h2><?php esc_html_e( 'Customize your services & schedule', 'appointment-hour-booking' ); ?></h2>
                    <p class="ahb-help-text"><?php esc_html_e( 'Configure your core services, basic open hours, and contact fields below. Only the most common options are shown here — all advanced scheduling and form options remain available in the full Calendar Settings page.', 'appointment-hour-booking' ); ?></p>
                </div>

                <div class="ahb-qs-section">
                    <div class="ahb-edit-grid-2">
                        <div class="ahb-edit-field">
                            <label for="ahb_qs_cal_name"><?php esc_html_e( 'Calendar Name (Admin & Emails)', 'appointment-hour-booking' ); ?></label>
                            <input type="text" id="ahb_qs_cal_name" value="" placeholder="<?php esc_attr_e( 'e.g. Clinic Appointments', 'appointment-hour-booking' ); ?>" />
                        </div>
                        <div class="ahb-edit-field">
                            <label for="ahb_qs_form_title"><?php esc_html_e( 'Public Form Heading', 'appointment-hour-booking' ); ?></label>
                            <input type="text" id="ahb_qs_form_title" value="" placeholder="<?php esc_attr_e( 'e.g. Book an Appointment', 'appointment-hour-booking' ); ?>" />
                        </div>
                    </div>
                </div>

                <div class="ahb-qs-section">
                    <div class="ahb-qs-section-head">
                        <div>
                            <h3><?php esc_html_e( 'Services Offered', 'appointment-hour-booking' ); ?></h3>
                            <p class="ahb-help-text"><?php esc_html_e( 'Start times are automatically generated based on each service\'s duration and your open hours.', 'appointment-hour-booking' ); ?></p>
                        </div>
                        <button type="button" class="button button-small" id="ahb_qs_add_service">
                            <span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
                            <span><?php esc_html_e( 'Add Service', 'appointment-hour-booking' ); ?></span>
                        </button>
                    </div>
                    <div class="ahb-qs-svc-header">
                        <span><?php esc_html_e( 'Service Name', 'appointment-hour-booking' ); ?></span>
                        <span><?php esc_html_e( 'Duration', 'appointment-hour-booking' ); ?></span>
                        <span><?php esc_html_e( 'Price', 'appointment-hour-booking' ); ?></span>
                        <span><?php esc_html_e( 'Capacity', 'appointment-hour-booking' ); ?></span>
                        <span></span>
                    </div>
                    <div id="ahb_qs_services_list" class="ahb-qs-svc-list"></div>
                    <div class="ahb-qs-more-note">
                        <span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
                        <span><strong><?php esc_html_e( 'More service options in Calendar Settings:', 'appointment-hour-booking' ); ?></strong> <?php esc_html_e( 'Add buffer/padding time before & after appointments, custom time-slot intervals, quantity dropdowns, and unlimited services.', 'appointment-hour-booking' ); ?></span>
                    </div>
                </div>

                <div class="ahb-qs-section">
                    <h3><?php esc_html_e( 'Working Days & Open Hours', 'appointment-hour-booking' ); ?></h3>
                    <div class="ahb-qs-schedule-grid">
                        <div>
                            <label class="ahb-qs-sublabel"><?php esc_html_e( 'Open Days', 'appointment-hour-booking' ); ?></label>
                            <div class="ahb-fb-days-grid" id="ahb_qs_days_grid">
                                <?php foreach ( $qs_short_days as $d_idx => $d_lbl ) : ?>
                                    <label class="ahb-fb-day-pill" for="ahb_qs_wd_<?php echo intval( $d_idx ); ?>">
                                        <input type="checkbox" id="ahb_qs_wd_<?php echo intval( $d_idx ); ?>" value="<?php echo intval( $d_idx ); ?>" />
                                        <span><?php echo esc_html( $d_lbl ); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="ahb-edit-grid-3">
                            <div class="ahb-edit-field">
                                <label for="ahb_qs_open_h1"><?php esc_html_e( 'Opens at', 'appointment-hour-booking' ); ?></label>
                                <select id="ahb_qs_open_h1">
                                    <?php for ( $h = 0; $h <= 23; $h++ ) : ?>
                                        <option value="<?php echo intval( $h ); ?>"><?php echo esc_html( sprintf( '%02d:00', $h ) ); ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="ahb-edit-field">
                                <label for="ahb_qs_open_h2"><?php esc_html_e( 'Closes at', 'appointment-hour-booking' ); ?></label>
                                <select id="ahb_qs_open_h2">
                                    <?php for ( $h = 1; $h <= 23; $h++ ) : ?>
                                        <option value="<?php echo intval( $h ); ?>"><?php echo esc_html( sprintf( '%02d:00', $h ) ); ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="ahb-edit-field">
                                <label for="ahb_qs_time_fmt"><?php esc_html_e( 'Clock Format', 'appointment-hour-booking' ); ?></label>
                                <select id="ahb_qs_time_fmt">
                                    <option value="0"><?php esc_html_e( '12-hour (AM/PM)', 'appointment-hour-booking' ); ?></option>
                                    <option value="1"><?php esc_html_e( '24-hour (14:00)', 'appointment-hour-booking' ); ?></option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="ahb-qs-display-opts">
                        <label class="ahb-fb-check-row">
                            <input type="checkbox" id="ahb_qs_show_cost" value="1" />
                            <span><?php esc_html_e( 'Display total price on form', 'appointment-hour-booking' ); ?></span>
                        </label>
                        <span id="ahb_qs_currency_wrap" class="ahb-qs-currency-inline">
                            <label for="ahb_qs_currency"><?php esc_html_e( 'Currency:', 'appointment-hour-booking' ); ?></label>
                            <select id="ahb_qs_currency">
                                <option value="$">$ (USD / AUD / CAD)</option>
                                <option value="€">€ (EUR)</option>
                                <option value="£">£ (GBP)</option>
                                <option value="CHF">CHF</option>
                                <option value="¥">¥ (JPY)</option>
                                <option value="₹">₹ (INR)</option>
                            </select>
                        </span>
                        <label class="ahb-fb-check-row">
                            <input type="checkbox" id="ahb_qs_show_endtime" value="1" />
                            <span><?php esc_html_e( 'Show end time on slots (e.g. 09:00–10:00)', 'appointment-hour-booking' ); ?></span>
                        </label>
                    </div>
                    <div class="ahb-qs-more-note">
                        <span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
                        <span><strong><?php esc_html_e( 'Need a more flexible schedule?', 'appointment-hour-booking' ); ?></strong> <?php esc_html_e( 'This sets one quick default schedule. In Calendar Settings you can set different open hours for each weekday, split shifts (such as lunch breaks), special date or date-range hours, blocked holidays, min/max booking lead times (e.g. +2 hours or +30 days), and multi-month calendars.', 'appointment-hour-booking' ); ?></span>
                    </div>
                </div>

                <div class="ahb-qs-section">
                    <h3><?php esc_html_e( 'Customer Details to Collect', 'appointment-hour-booking' ); ?></h3>
                    <div class="ahb-qs-fields-checks">
                        <label class="ahb-fb-check-row is-locked">
                            <input type="checkbox" checked="checked" disabled="disabled" />
                            <span><?php esc_html_e( 'Email Address (required for confirmations)', 'appointment-hour-booking' ); ?></span>
                        </label>
                        <label class="ahb-fb-check-row">
                            <input type="checkbox" id="ahb_qs_inc_name" value="1" checked="checked" />
                            <span><?php esc_html_e( 'Full Name', 'appointment-hour-booking' ); ?></span>
                        </label>
                        <label class="ahb-fb-check-row">
                            <input type="checkbox" id="ahb_qs_inc_phone" value="1" checked="checked" />
                            <span><?php esc_html_e( 'Phone Number', 'appointment-hour-booking' ); ?></span>
                        </label>
                        <label class="ahb-fb-check-row">
                            <input type="checkbox" id="ahb_qs_inc_gdpr" value="1" />
                            <span><?php esc_html_e( 'GDPR / Terms Acceptance Checkbox', 'appointment-hour-booking' ); ?></span>
                        </label>
                    </div>
                    <div class="ahb-qs-more-note">
                        <span class="dashicons dashicons-edit" aria-hidden="true"></span>
                        <span><strong><?php esc_html_e( 'Want to customize the form further?', 'appointment-hour-booking' ); ?></strong> <?php esc_html_e( 'In the Form Builder you can add, edit, or drag-and-drop fields, customize labels & validation texts, choose visual style templates, and edit CSS styles.', 'appointment-hour-booking' ); ?></span>
                    </div>
                </div>
            </div>
            <div class="ahb-card-footer">
                <button type="button" class="button" id="ahb_qs_prev_2">&larr; <?php esc_html_e( 'Back', 'appointment-hour-booking' ); ?></button>
                <button type="button" class="button button-primary ahb-pw-btn-primary" id="ahb_qs_next_2"><?php esc_html_e( 'Continue to Emails & Thank You Page', 'appointment-hour-booking' ); ?> &rarr;</button>
            </div>
        </div>

        <!-- ==================== STEP 3: NOTIFICATIONS & THANK YOU PAGE ==================== -->
        <div class="ahb-qs-panel" data-panel="3">
            <div class="ahb-card-body">
                <div class="ahb-qs-panel-head">
                    <h2><?php esc_html_e( 'Email notifications & Confirmation page', 'appointment-hour-booking' ); ?></h2>
                    <p class="ahb-help-text"><?php esc_html_e( 'We auto-detected your WordPress admin email below. Next, choose where visitors are redirected right after completing a booking.', 'appointment-hour-booking' ); ?></p>
                </div>

                <div class="ahb-qs-section">
                    <h3><?php esc_html_e( 'Booking Notifications', 'appointment-hour-booking' ); ?></h3>
                    <div class="ahb-edit-grid-2">
                        <div class="ahb-edit-field">
                            <label for="ahb_qs_admin_email">
                                <?php esc_html_e( 'Send New Booking Alerts To (Admin Email)', 'appointment-hour-booking' ); ?>
                                <span class="ahb-pill is-approved" style="margin-left:6px;font-size:10.5px;padding:1px 7px;"><?php esc_html_e( 'Auto-detected', 'appointment-hour-booking' ); ?></span>
                            </label>
                            <input type="email" id="ahb_qs_admin_email" value="<?php echo esc_attr( $qs_admin_email ); ?>" />
                        </div>
                        <div class="ahb-edit-field">
                            <label for="ahb_qs_from_name"><?php esc_html_e( 'Sender ("From") Name', 'appointment-hour-booking' ); ?></label>
                            <input type="text" id="ahb_qs_from_name" value="<?php echo esc_attr( $qs_site_name ); ?>" placeholder="<?php esc_attr_e( 'Your Business Name', 'appointment-hour-booking' ); ?>" />
                        </div>
                        <div class="ahb-edit-field">
                            <label for="ahb_qs_from_email"><?php esc_html_e( 'Sender ("From") Email Address', 'appointment-hour-booking' ); ?></label>
                            <input type="email" id="ahb_qs_from_email" value="<?php echo esc_attr( $qs_from_email ); ?>" />
                            <p class="ahb-help-text" style="margin:3px 0 0 0;"><?php esc_html_e( 'Using an address on your website domain helps prevent spam filtering.', 'appointment-hour-booking' ); ?></p>
                        </div>
                        <div class="ahb-edit-field" style="justify-content:center;padding-top:16px;">
                            <label class="ahb-fb-check-row">
                                <input type="checkbox" id="ahb_qs_send_user_copy" value="1" checked="checked" />
                                <span><?php esc_html_e( 'Also email a booking confirmation to the customer', 'appointment-hour-booking' ); ?></span>
                            </label>
                        </div>
                    </div>
                    <div class="ahb-qs-more-note">
                        <span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
                        <span><strong><?php esc_html_e( 'More email & notification options in Calendar Settings:', 'appointment-hour-booking' ); ?></strong> <?php esc_html_e( 'Customize email subjects, HTML or Plain Text message templates with dynamic booking tags, date/language formats, anti-spam CAPTCHA, and automatic CSV reports.', 'appointment-hour-booking' ); ?></span>
                    </div>
                </div>

                <div class="ahb-qs-section">
                    <h3><?php esc_html_e( 'Confirmation / Thank You Page', 'appointment-hour-booking' ); ?></h3>
                    <p class="ahb-help-text" style="margin:0 0 12px 0;"><?php esc_html_e( 'After submitting the booking form, visitors are redirected to this page to see confirmation of their appointment.', 'appointment-hour-booking' ); ?></p>

                    <div class="ahb-pw-choice-grid-2 ahb-qs-ty-modes">
                        <label class="ahb-pw-choice-card is-selected" data-ty-mode="create">
                            <input type="radio" name="ahb_qs_ty_mode" value="create" checked="checked" />
                            <span class="ahb-pw-choice-title">
                                <span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
                                <?php esc_html_e( 'Create a Thank You page for me', 'appointment-hour-booking' ); ?>
                                <span class="ahb-pill is-approved" style="font-size:10px;padding:1px 7px;"><?php esc_html_e( 'Recommended', 'appointment-hour-booking' ); ?></span>
                            </span>
                            <span class="ahb-pw-choice-desc"><?php esc_html_e( 'Automatically creates a clean confirmation page and links it to your calendar.', 'appointment-hour-booking' ); ?></span>
                        </label>

                        <label class="ahb-pw-choice-card" data-ty-mode="existing">
                            <input type="radio" name="ahb_qs_ty_mode" value="existing" />
                            <span class="ahb-pw-choice-title">
                                <span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
                                <?php esc_html_e( 'Select an existing page', 'appointment-hour-booking' ); ?>
                            </span>
                            <span class="ahb-pw-choice-desc"><?php esc_html_e( 'Pick a WordPress page you already built.', 'appointment-hour-booking' ); ?></span>
                        </label>

                        <label class="ahb-pw-choice-card" data-ty-mode="custom">
                            <input type="radio" name="ahb_qs_ty_mode" value="custom" />
                            <span class="ahb-pw-choice-title">
                                <span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
                                <?php esc_html_e( 'Custom / External URL', 'appointment-hour-booking' ); ?>
                            </span>
                            <span class="ahb-pw-choice-desc"><?php esc_html_e( 'Redirect to any specific URL after booking.', 'appointment-hour-booking' ); ?></span>
                        </label>
                    </div>

                    <div id="ahb_qs_ty_panel_create" class="ahb-subpanel">
                        <div class="ahb-edit-grid-2">
                            <div class="ahb-edit-field">
                                <label for="ahb_qs_ty_title"><?php esc_html_e( 'Thank You Page Title', 'appointment-hour-booking' ); ?></label>
                                <input type="text" id="ahb_qs_ty_title" value="<?php echo esc_attr__( 'Booking Confirmed — Thank You', 'appointment-hour-booking' ); ?>" />
                            </div>
                            <div class="ahb-edit-field">
                                <label for="ahb_qs_ty_status"><?php esc_html_e( 'Page Status', 'appointment-hour-booking' ); ?></label>
                                <select id="ahb_qs_ty_status">
                                    <?php if ( $qs_can_publish_pages ) : ?>
                                        <option value="publish" selected="selected"><?php esc_html_e( 'Publish Immediately (Recommended)', 'appointment-hour-booking' ); ?></option>
                                    <?php endif; ?>
                                    <option value="draft" <?php selected( ! $qs_can_publish_pages ); ?>><?php esc_html_e( 'Save as Draft', 'appointment-hour-booking' ); ?></option>
                                </select>
                            </div>
                            <div class="ahb-edit-field ahb-edit-field--full">
                                <label for="ahb_qs_ty_message"><?php esc_html_e( 'Confirmation Message Displayed on Page', 'appointment-hour-booking' ); ?></label>
                                <textarea id="ahb_qs_ty_message" rows="3"><?php echo esc_textarea( __( "Thank you for your booking! Your appointment request has been received and a confirmation email has been sent to your inbox.\n\nIf you need to make any changes, please contact us.", 'appointment-hour-booking' ) ); ?></textarea>
                            </div>
                        </div>
                        <div style="margin-top:10px;">
                            <label class="ahb-fb-check-row">
                                <input type="checkbox" id="ahb_qs_ty_home_btn" value="1" checked="checked" />
                                <span><?php esc_html_e( 'Include a "Return to Home" button on the confirmation page', 'appointment-hour-booking' ); ?></span>
                            </label>
                        </div>
                    </div>

                    <div id="ahb_qs_ty_panel_existing" class="ahb-subpanel ahb-hidden">
                        <div class="ahb-edit-field">
                            <label for="ahb_qs_ty_page_id"><?php esc_html_e( 'Choose WordPress Page', 'appointment-hour-booking' ); ?></label>
                            <select id="ahb_qs_ty_page_id">
                                <option value="0"><?php esc_html_e( '-- Select a page --', 'appointment-hour-booking' ); ?></option>
                                <?php foreach ( $qs_pages as $pg ) :
                                    $pg_t = '' !== trim( $pg->post_title ) ? $pg->post_title : sprintf( __( '(no title) #%d', 'appointment-hour-booking' ), $pg->ID );
                                    $pg_s = ( 'publish' !== $pg->post_status ) ? ' [' . ucfirst( $pg->post_status ) . ']' : '';
                                ?>
                                    <option value="<?php echo intval( $pg->ID ); ?>"><?php echo esc_html( $pg_t . $pg_s ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div id="ahb_qs_ty_panel_custom" class="ahb-subpanel ahb-hidden">
                        <div class="ahb-edit-field">
                            <label for="ahb_qs_ty_custom_url"><?php esc_html_e( 'Redirect URL', 'appointment-hour-booking' ); ?></label>
                            <input type="url" id="ahb_qs_ty_custom_url" value="<?php echo esc_attr( home_url( '/' ) ); ?>" placeholder="https://example.com/thank-you/" />
                        </div>
                    </div>
                </div>
            </div>
            <div class="ahb-card-footer">
                <button type="button" class="button" id="ahb_qs_prev_3">&larr; <?php esc_html_e( 'Back', 'appointment-hour-booking' ); ?></button>
                <button type="button" class="button button-primary ahb-pw-btn-primary" id="ahb_qs_save_btn"><?php esc_html_e( 'Save Calendar & Continue to Publish', 'appointment-hour-booking' ); ?> &rarr;</button>
            </div>
        </div>

        <!-- ==================== STEP 4: PUBLISH WIZARD ==================== -->
        <div class="ahb-qs-panel" data-panel="4">
            <div class="ahb-card-body">
                <div id="ahb_qs_saved_banner" class="ahb-callout is-success">
                    <div>
                        <p><strong id="ahb_qs_saved_msg"><?php esc_html_e( 'Your booking calendar is saved and ready to publish!', 'appointment-hour-booking' ); ?></strong></p>
                        <p id="ahb_qs_saved_ty_note" class="ahb-hidden"></p>
                    </div>
                </div>

                <!-- Publish Choice Form (hidden once published) -->
                <div id="ahb_qs_publish_stage">
                    <div class="ahb-qs-panel-head">
                        <h2><?php esc_html_e( 'Where would you like to display your booking form?', 'appointment-hour-booking' ); ?></h2>
                        <p class="ahb-help-text"><?php esc_html_e( 'Create a dedicated booking page right now, embed the form into an existing page or post, or copy the shortcode.', 'appointment-hour-booking' ); ?></p>
                    </div>

                    <div class="ahb-pw-dest-grid" id="ahb_qs_pub_dest_grid">
                        <label class="ahb-pw-choice-card is-selected" data-pub-dest="0">
                            <input type="radio" name="ahb_qs_whereto" value="0" checked="checked" />
                            <span class="ahb-pw-choice-title"><?php esc_html_e( 'New Page', 'appointment-hour-booking' ); ?></span>
                            <span class="ahb-pw-choice-desc"><?php esc_html_e( 'Create a brand-new booking page.', 'appointment-hour-booking' ); ?></span>
                        </label>
                        <label class="ahb-pw-choice-card" data-pub-dest="2">
                            <input type="radio" name="ahb_qs_whereto" value="2" />
                            <span class="ahb-pw-choice-title"><?php esc_html_e( 'Existing Page', 'appointment-hour-booking' ); ?></span>
                            <span class="ahb-pw-choice-desc"><?php esc_html_e( 'Insert into a page you already have.', 'appointment-hour-booking' ); ?></span>
                        </label>
                        <label class="ahb-pw-choice-card" data-pub-dest="1">
                            <input type="radio" name="ahb_qs_whereto" value="1" />
                            <span class="ahb-pw-choice-title"><?php esc_html_e( 'New Post', 'appointment-hour-booking' ); ?></span>
                            <span class="ahb-pw-choice-desc"><?php esc_html_e( 'Publish inside a new blog post.', 'appointment-hour-booking' ); ?></span>
                        </label>
                        <label class="ahb-pw-choice-card" data-pub-dest="3">
                            <input type="radio" name="ahb_qs_whereto" value="3" />
                            <span class="ahb-pw-choice-title"><?php esc_html_e( 'Existing Post', 'appointment-hour-booking' ); ?></span>
                            <span class="ahb-pw-choice-desc"><?php esc_html_e( 'Insert into an existing blog post.', 'appointment-hour-booking' ); ?></span>
                        </label>
                        <label class="ahb-pw-choice-card" data-pub-dest="shortcode">
                            <input type="radio" name="ahb_qs_whereto" value="shortcode" />
                            <span class="ahb-pw-choice-title"><?php esc_html_e( 'Shortcode Only', 'appointment-hour-booking' ); ?></span>
                            <span class="ahb-pw-choice-desc"><?php esc_html_e( 'Copy the shortcode to paste manually.', 'appointment-hour-booking' ); ?></span>
                        </label>
                    </div>

                    <div id="ahb_qs_pub_new_panel" class="ahb-subpanel">
                        <div class="ahb-edit-grid-2">
                            <div class="ahb-edit-field">
                                <label for="ahb_qs_pub_title"><?php esc_html_e( 'Booking Page / Post Title', 'appointment-hour-booking' ); ?></label>
                                <input type="text" id="ahb_qs_pub_title" value="<?php echo esc_attr__( 'Book an Appointment', 'appointment-hour-booking' ); ?>" />
                            </div>
                            <div class="ahb-edit-field">
                                <label for="ahb_qs_pub_status"><?php esc_html_e( 'Publish Status', 'appointment-hour-booking' ); ?></label>
                                <select id="ahb_qs_pub_status">
                                    <?php if ( $qs_can_publish_pages || $qs_can_publish_posts ) : ?>
                                        <option value="publish" selected="selected"><?php esc_html_e( 'Publish Immediately (Live)', 'appointment-hour-booking' ); ?></option>
                                    <?php endif; ?>
                                    <option value="draft" <?php selected( ! $qs_can_publish_pages && ! $qs_can_publish_posts ); ?>><?php esc_html_e( 'Save as Draft (Preview first)', 'appointment-hour-booking' ); ?></option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="ahb_qs_pub_existing_page_panel" class="ahb-subpanel ahb-hidden">
                        <div class="ahb-edit-grid-2">
                            <div class="ahb-edit-field">
                                <label for="ahb_qs_pub_page_id"><?php esc_html_e( 'Select Page', 'appointment-hour-booking' ); ?></label>
                                <select id="ahb_qs_pub_page_id">
                                    <?php foreach ( $qs_pages as $pg ) :
                                        $pg_t = '' !== trim( $pg->post_title ) ? $pg->post_title : sprintf( __( '(no title) #%d', 'appointment-hour-booking' ), $pg->ID );
                                        $pg_s = ( 'publish' !== $pg->post_status ) ? ' [' . ucfirst( $pg->post_status ) . ']' : '';
                                    ?>
                                        <option value="<?php echo intval( $pg->ID ); ?>"><?php echo esc_html( $pg_t . $pg_s ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ahb-edit-field">
                                <label for="ahb_qs_pub_pos_page"><?php esc_html_e( 'Insert Position', 'appointment-hour-booking' ); ?></label>
                                <select id="ahb_qs_pub_pos_page">
                                    <option value="top"><?php esc_html_e( 'At the top of the page', 'appointment-hour-booking' ); ?></option>
                                    <option value="bottom"><?php esc_html_e( 'At the bottom of the page', 'appointment-hour-booking' ); ?></option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="ahb_qs_pub_existing_post_panel" class="ahb-subpanel ahb-hidden">
                        <div class="ahb-edit-grid-2">
                            <div class="ahb-edit-field">
                                <label for="ahb_qs_pub_post_id"><?php esc_html_e( 'Select Post', 'appointment-hour-booking' ); ?></label>
                                <select id="ahb_qs_pub_post_id">
                                    <?php foreach ( $qs_posts as $pst ) :
                                        $pst_t = '' !== trim( $pst->post_title ) ? $pst->post_title : sprintf( __( '(no title) #%d', 'appointment-hour-booking' ), $pst->ID );
                                        $pst_s = ( 'publish' !== $pst->post_status ) ? ' [' . ucfirst( $pst->post_status ) . ']' : '';
                                    ?>
                                        <option value="<?php echo intval( $pst->ID ); ?>"><?php echo esc_html( $pst_t . $pst_s ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ahb-edit-field">
                                <label for="ahb_qs_pub_pos_post"><?php esc_html_e( 'Insert Position', 'appointment-hour-booking' ); ?></label>
                                <select id="ahb_qs_pub_pos_post">
                                    <option value="top"><?php esc_html_e( 'At the top of the post', 'appointment-hour-booking' ); ?></option>
                                    <option value="bottom"><?php esc_html_e( 'At the bottom of the post', 'appointment-hour-booking' ); ?></option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="ahb_qs_pub_shortcode_panel" class="ahb-subpanel ahb-hidden">
                        <label class="ahb-qs-sublabel"><?php esc_html_e( 'Your Booking Form Shortcode', 'appointment-hour-booking' ); ?></label>
                        <div class="ahb-pw-shortcode-row">
                            <div class="ahb-pw-shortcode-box" id="ahb_qs_shortcode_display"></div>
                            <button type="button" class="button button-primary ahb-qs-copy-sc"><?php esc_html_e( 'Copy Shortcode', 'appointment-hour-booking' ); ?></button>
                        </div>
                        <p class="ahb-help-text" style="margin:8px 0 0 0;"><?php esc_html_e( 'Paste this shortcode into any WordPress page, post, Elementor widget, or block editor shortcode block.', 'appointment-hour-booking' ); ?></p>
                    </div>
                </div>

                <!-- Final Success Stage -->
                <div id="ahb_qs_done_stage" class="ahb-qs-done-stage ahb-hidden">
                    <div class="ahb-qs-done-icon" aria-hidden="true">
                        <span class="dashicons dashicons-yes-alt"></span>
                    </div>
                    <h2><?php esc_html_e( 'Your booking calendar is live!', 'appointment-hour-booking' ); ?></h2>
                    <p id="ahb_qs_done_desc" class="ahb-help-text"></p>

                    <div class="ahb-qs-done-actions">
                        <a id="ahb_qs_done_view_url" href="#" target="_blank" rel="noopener noreferrer" class="button button-primary ahb-pw-btn-primary"><?php esc_html_e( 'View Booking Page', 'appointment-hour-booking' ); ?></a>
                        <a id="ahb_qs_done_edit_url" href="#" target="_blank" rel="noopener noreferrer" class="button ahb-pw-btn-secondary"><?php esc_html_e( 'Edit Page in WordPress', 'appointment-hour-booking' ); ?></a>
                        <a id="ahb_qs_done_builder_url" href="#" class="button ahb-pw-btn-secondary"><?php esc_html_e( 'Open Full Calendar Settings', 'appointment-hour-booking' ); ?></a>
                        <a href="<?php echo esc_url( $qs_list_url ); ?>" class="button ahb-pw-btn-secondary"><?php esc_html_e( 'Go to Calendars List', 'appointment-hour-booking' ); ?></a>
                    </div>

                    <div class="ahb-qs-more-note ahb-qs-more-note--centered">
                        <span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
                        <span><?php esc_html_e( 'Need different hours per day, blocked holidays, padding times, custom email templates, or anti-spam? Click "Open Full Calendar Settings" anytime to access every configuration option.', 'appointment-hour-booking' ); ?></span>
                    </div>

                    <div class="ahb-qs-done-shortcode">
                        <span><?php esc_html_e( 'Shortcode:', 'appointment-hour-booking' ); ?></span>
                        <code id="ahb_qs_done_sc_code" class="ahb-shortcode-code"></code>
                        <button type="button" class="button button-small ahb-qs-copy-sc"><?php esc_html_e( 'Copy', 'appointment-hour-booking' ); ?></button>
                    </div>
                </div>
            </div>

            <div class="ahb-card-footer" id="ahb_qs_pub_footer">
                <div class="ahb-buttons-group">
                    <a id="ahb_qs_open_builder_link" href="#" class="button"><?php esc_html_e( 'Open Full Calendar Settings', 'appointment-hour-booking' ); ?></a>
                    <a href="<?php echo esc_url( $qs_list_url ); ?>" class="button"><?php esc_html_e( 'Finish & View Calendars', 'appointment-hour-booking' ); ?></a>
                </div>
                <button type="button" class="button button-primary ahb-pw-btn-primary" id="ahb_qs_publish_btn"><?php esc_html_e( 'Publish Booking Page', 'appointment-hour-booking' ); ?> &rarr;</button>
            </div>
        </div>
    </div>

</div>

<script type="text/javascript">
jQuery(function($) {
    var qsPresets       = <?php echo wp_json_encode( $qs_presets ); ?>;
    var qsNonce         = <?php echo wp_json_encode( $qs_nonce ); ?>;
    var qsListUrl       = <?php echo wp_json_encode( $qs_list_url ); ?>;
    var qsStarterCalId  = <?php echo intval( $qs_starter_cal_id ); ?>;

    var currentStep     = 1;
    var activePresetKey = 'medical';
    var savedCalId      = 0;
    var savedShortcode  = '';
    var savedEditCalUrl = '';

    var durations = [15, 20, 30, 45, 60, 90, 120, 180, 240, 360, 480];

    function showError(msg) {
        var $box = $('#ahb_qs_global_error');
        if (!msg) {
            $box.addClass('ahb-hidden').empty();
            return;
        }
        $box.html($('<p></p>').text(msg)).removeClass('ahb-hidden');
        $box[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function goToStep(stepNum) {
        showError('');
        currentStep = stepNum;
        $('.ahb-qs-panel').removeClass('is-active');
        $('.ahb-qs-panel[data-panel="' + stepNum + '"]').addClass('is-active');

        $('.ahb-qs-step').each(function() {
            var s = parseInt($(this).attr('data-step'), 10);
            $(this)
                .toggleClass('is-active', s === stepNum)
                .toggleClass('is-complete', s < stepNum);
        });

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function buildServiceRowHtml(svc) {
        var name = svc && svc.name ? svc.name : '';
        var dur  = svc && svc.duration ? parseInt(svc.duration, 10) : 60;
        var prc  = svc && typeof svc.price !== 'undefined' ? svc.price : 0;
        var cap  = svc && svc.capacity ? parseInt(svc.capacity, 10) : 1;

        var durOpts = '';
        var foundDur = false;
        for (var i = 0; i < durations.length; i++) {
            var d = durations[i];
            if (d === dur) foundDur = true;
            var lbl = (d >= 60 && d % 60 === 0) ? (d / 60) + (d === 60 ? ' hr' : ' hrs') : (d + ' min');
            durOpts += '<option value="' + d + '"' + (d === dur ? ' selected' : '') + '>' + lbl + '</option>';
        }
        if (!foundDur) {
            durOpts = '<option value="' + dur + '" selected>' + dur + ' min</option>' + durOpts;
        }

        return '<div class="ahb-qs-svc-row">' +
            '<input type="text" class="ahb-qs-svc-name" placeholder="<?php echo esc_js( __( 'Service name', 'appointment-hour-booking' ) ); ?>" value="' + $('<div>').text(name).html().replace(/"/g, '&quot;') + '" />' +
            '<select class="ahb-qs-svc-dur">' + durOpts + '</select>' +
            '<input type="number" min="0" step="0.01" class="ahb-qs-svc-price" value="' + prc + '" />' +
            '<input type="number" min="1" max="500" class="ahb-qs-svc-cap" value="' + cap + '" />' +
            '<button type="button" class="ahb-fb-mini-btn is-danger ahb-qs-svc-del" title="<?php echo esc_js( __( 'Remove service', 'appointment-hour-booking' ) ); ?>"><span class="dashicons dashicons-trash"></span></button>' +
        '</div>';
    }

    function refreshServiceDeleteButtons() {
        var $rows = $('#ahb_qs_services_list .ahb-qs-svc-row');
        $rows.find('.ahb-qs-svc-del').prop('disabled', $rows.length <= 1);
    }

    function applyPreset(key) {
        var p = qsPresets[key];
        if (!p) return;
        activePresetKey = key;

        $('#ahb_qs_cal_name').val(p.cal_name);
        $('#ahb_qs_form_title').val(p.form_title);
        $('#ahb_qs_pub_title').val(p.page_title);

        var $list = $('#ahb_qs_services_list').empty();
        for (var i = 0; i < p.services.length; i++) {
            $list.append(buildServiceRowHtml(p.services[i]));
        }
        refreshServiceDeleteButtons();

        for (var d = 0; d < 7; d++) {
            var checked = !!p.working_days[d];
            $('#ahb_qs_wd_' + d).prop('checked', checked).closest('.ahb-fb-day-pill').toggleClass('is-active', checked);
        }

        $('#ahb_qs_open_h1').val(String(p.open_h1));
        $('#ahb_qs_open_h2').val(String(p.open_h2));
        $('#ahb_qs_time_fmt').val(String(p.military_time));
        $('#ahb_qs_show_cost').prop('checked', !!p.show_cost);
        $('#ahb_qs_currency_wrap').toggle(!!p.show_cost);
        $('#ahb_qs_show_endtime').prop('checked', !!p.show_end_time);

        $('#ahb_qs_inc_name').prop('checked', !!p.include_name);
        $('#ahb_qs_inc_phone').prop('checked', !!p.include_phone);
        $('#ahb_qs_inc_gdpr').prop('checked', !!p.include_gdpr);
    }

    // Initialize default preset
    applyPreset(activePresetKey);

    // Step 1: Use case card click
    $('#ahb_qs_usecase_grid').on('click', '.ahb-qs-usecase-card', function() {
        var key = $(this).attr('data-preset');
        $('#ahb_qs_usecase_grid .ahb-qs-usecase-card').removeClass('is-selected').attr('aria-pressed', 'false');
        $(this).addClass('is-selected').attr('aria-pressed', 'true');
        applyPreset(key);
    });

    // Step 2: Services add/remove & working days pill sync
    $('#ahb_qs_add_service').on('click', function() {
        $('#ahb_qs_services_list').append(buildServiceRowHtml({ name: '', duration: 60, price: 0, capacity: 1 }));
        refreshServiceDeleteButtons();
        $('#ahb_qs_services_list .ahb-qs-svc-row:last .ahb-qs-svc-name').focus();
    });

    $('#ahb_qs_services_list').on('click', '.ahb-qs-svc-del', function() {
        if ($('#ahb_qs_services_list .ahb-qs-svc-row').length <= 1) return;
        $(this).closest('.ahb-qs-svc-row').remove();
        refreshServiceDeleteButtons();
    });

    $('#ahb_qs_days_grid').on('change', 'input[type="checkbox"]', function() {
        $(this).closest('.ahb-fb-day-pill').toggleClass('is-active', $(this).is(':checked'));
    });

    $('#ahb_qs_show_cost').on('change', function() {
        $('#ahb_qs_currency_wrap').toggle($(this).is(':checked'));
    });

    // Step 3: Thank You page mode switching
    $('.ahb-qs-ty-modes').on('click', '.ahb-pw-choice-card', function() {
        var mode = $(this).attr('data-ty-mode');
        $('.ahb-qs-ty-modes .ahb-pw-choice-card').removeClass('is-selected');
        $(this).addClass('is-selected').find('input[type="radio"]').prop('checked', true);

        $('#ahb_qs_ty_panel_create').toggleClass('ahb-hidden', mode !== 'create');
        $('#ahb_qs_ty_panel_existing').toggleClass('ahb-hidden', mode !== 'existing');
        $('#ahb_qs_ty_panel_custom').toggleClass('ahb-hidden', mode !== 'custom');
    });

    // Step 4: Publish destination switching
    $('#ahb_qs_pub_dest_grid').on('click', '.ahb-pw-choice-card', function() {
        var dest = $(this).attr('data-pub-dest');
        $('#ahb_qs_pub_dest_grid .ahb-pw-choice-card').removeClass('is-selected');
        $(this).addClass('is-selected').find('input[type="radio"]').prop('checked', true);

        $('#ahb_qs_pub_new_panel').toggleClass('ahb-hidden', !(dest === '0' || dest === '1'));
        $('#ahb_qs_pub_existing_page_panel').toggleClass('ahb-hidden', dest !== '2');
        $('#ahb_qs_pub_existing_post_panel').toggleClass('ahb-hidden', dest !== '3');
        $('#ahb_qs_pub_shortcode_panel').toggleClass('ahb-hidden', dest !== 'shortcode');

        $('#ahb_qs_publish_btn').toggleClass('ahb-hidden', dest === 'shortcode');
        if (dest === '0') {
            $('#ahb_qs_publish_btn').text('<?php echo esc_js( __( 'Create and Publish Booking Page', 'appointment-hour-booking' ) ); ?> \u2192');
        } else if (dest === '1') {
            $('#ahb_qs_publish_btn').text('<?php echo esc_js( __( 'Create and Publish Booking Post', 'appointment-hour-booking' ) ); ?> \u2192');
        } else if (dest === '2' || dest === '3') {
            $('#ahb_qs_publish_btn').text('<?php echo esc_js( __( 'Insert Into Selected Content', 'appointment-hour-booking' ) ); ?> \u2192');
        }
    });

    // Navigation buttons
    $('#ahb_qs_next_1').on('click', function() { goToStep(2); });
    $('#ahb_qs_prev_2').on('click', function() { goToStep(1); });
    $('#ahb_qs_next_2').on('click', function() {
        var hasNamedService = false;
        $('#ahb_qs_services_list .ahb-qs-svc-name').each(function() {
            if ($.trim($(this).val()) !== '') hasNamedService = true;
        });
        if (!hasNamedService) {
            showError('<?php echo esc_js( __( 'Please enter a name for at least one service.', 'appointment-hour-booking' ) ); ?>');
            return;
        }
        var h1 = parseInt($('#ahb_qs_open_h1').val(), 10);
        var h2 = parseInt($('#ahb_qs_open_h2').val(), 10);
        if (h2 <= h1) {
            showError('<?php echo esc_js( __( 'Closing hour must be later than opening hour.', 'appointment-hour-booking' ) ); ?>');
            return;
        }
        var anyDay = $('#ahb_qs_days_grid input:checked').length > 0;
        if (!anyDay) {
            showError('<?php echo esc_js( __( 'Please select at least one open day.', 'appointment-hour-booking' ) ); ?>');
            return;
        }
        goToStep(3);
    });
    $('#ahb_qs_prev_3').on('click', function() { goToStep(2); });

    // Step 3 -> Save Calendar & Advance to Step 4
    $('#ahb_qs_save_btn').on('click', function() {
        var $btn = $(this);
        showError('');

        var services = [];
        $('#ahb_qs_services_list .ahb-qs-svc-row').each(function() {
            var nm = $.trim($(this).find('.ahb-qs-svc-name').val() || '');
            if (nm !== '') {
                services.push({
                    name: nm,
                    duration: parseInt($(this).find('.ahb-qs-svc-dur').val(), 10) || 60,
                    price: parseFloat($(this).find('.ahb-qs-svc-price').val()) || 0,
                    capacity: parseInt($(this).find('.ahb-qs-svc-cap').val(), 10) || 1
                });
            }
        });

        var wd = [];
        for (var d = 0; d < 7; d++) {
            wd.push($('#ahb_qs_wd_' + d).is(':checked'));
        }

        var tyMode = $('input[name="ahb_qs_ty_mode"]:checked').val() || 'create';
        if (tyMode === 'existing' && parseInt($('#ahb_qs_ty_page_id').val(), 10) <= 0) {
            showError('<?php echo esc_js( __( 'Please select an existing WordPress page for the confirmation redirect, or choose "Create a Thank You page for me".', 'appointment-hour-booking' ) ); ?>');
            return;
        }

        var presetData = qsPresets[activePresetKey] || {};
        var origText   = $btn.text();
        $btn.prop('disabled', true).text('<?php echo esc_js( __( 'Saving calendar...', 'appointment-hour-booking' ) ); ?>');
        $('#ahb_qs_prev_3').prop('disabled', true);

        $.post(ajaxurl, {
            action: 'cpappb_quickstart_save',
            nonce: qsNonce,
            target_mode: (savedCalId > 0 || qsStarterCalId > 0) ? 'update' : 'new',
            target_cal_id: savedCalId > 0 ? savedCalId : qsStarterCalId,
            calendar_name: $.trim($('#ahb_qs_cal_name').val() || ''),
            form_title: $.trim($('#ahb_qs_form_title').val() || ''),
            form_desc: presetData.form_desc || '',
            services_json: JSON.stringify(services),
            working_days: JSON.stringify(wd),
            open_h1: $('#ahb_qs_open_h1').val(),
            open_h2: $('#ahb_qs_open_h2').val(),
            military_time: $('#ahb_qs_time_fmt').val(),
            show_total_cost: $('#ahb_qs_show_cost').is(':checked') ? 1 : 0,
            currency_symbol: $('#ahb_qs_currency').val(),
            show_end_time: $('#ahb_qs_show_endtime').is(':checked') ? 1 : 0,
            include_name: $('#ahb_qs_inc_name').is(':checked') ? 1 : 0,
            include_phone: $('#ahb_qs_inc_phone').is(':checked') ? 1 : 0,
            include_gdpr: $('#ahb_qs_inc_gdpr').is(':checked') ? 1 : 0,
            admin_email: $.trim($('#ahb_qs_admin_email').val() || ''),
            from_email: $.trim($('#ahb_qs_from_email').val() || ''),
            from_name: $.trim($('#ahb_qs_from_name').val() || ''),
            send_user_copy: $('#ahb_qs_send_user_copy').is(':checked') ? 1 : 0,
            ty_mode: tyMode,
            ty_title: $.trim($('#ahb_qs_ty_title').val() || ''),
            ty_message: $.trim($('#ahb_qs_ty_message').val() || ''),
            ty_status: $('#ahb_qs_ty_status').val() || 'publish',
            ty_home_btn: $('#ahb_qs_ty_home_btn').is(':checked') ? 1 : 0,
            ty_page_id: $('#ahb_qs_ty_page_id').val() || 0,
            ty_custom_url: $.trim($('#ahb_qs_ty_custom_url').val() || '')
        }).done(function(res) {
            if (res && res.success && res.data) {
                var d = res.data;
                savedCalId      = d.cal_id;
                savedShortcode  = d.shortcode;
                savedEditCalUrl = d.edit_cal_url;

                $('#ahb_qs_saved_msg').text('<?php echo esc_js( __( 'Calendar saved:', 'appointment-hour-booking' ) ); ?> ' + d.calendar_name);
                if (d.thankyou_page && d.thankyou_page.view_url) {
                    var $tyNote = $('#ahb_qs_saved_ty_note').empty().removeClass('ahb-hidden');
                    $tyNote.append(document.createTextNode('<?php echo esc_js( __( 'Confirmation page created and linked:', 'appointment-hour-booking' ) ); ?> '));
                    $tyNote.append($('<a target="_blank" rel="noopener noreferrer"></a>').attr('href', d.thankyou_page.view_url).text(d.thankyou_page.post_title));
                } else {
                    $('#ahb_qs_saved_ty_note').addClass('ahb-hidden').empty();
                }

                $('#ahb_qs_shortcode_display').text(savedShortcode);
                $('#ahb_qs_done_sc_code').text(savedShortcode);
                $('#ahb_qs_open_builder_link').attr('href', savedEditCalUrl);
                $('#ahb_qs_done_builder_url').attr('href', savedEditCalUrl);

                goToStep(4);
            } else {
                showError((res && res.data) ? res.data : '<?php echo esc_js( __( 'Could not save calendar settings. Please try again.', 'appointment-hour-booking' ) ); ?>');
            }
        }).fail(function() {
            showError('<?php echo esc_js( __( 'Network error while saving your calendar. Please try again.', 'appointment-hour-booking' ) ); ?>');
        }).always(function() {
            $btn.prop('disabled', false).text(origText);
            $('#ahb_qs_prev_3').prop('disabled', false);
        });
    });

    // Step 4 -> Publish Booking Page/Post via AJAX
    $('#ahb_qs_publish_btn').on('click', function() {
        var $btn = $(this);
        showError('');
        if (!savedCalId) return;

        var whereto = $('input[name="ahb_qs_whereto"]:checked').val() || '0';
        var insertPos = (whereto === '3') ? $('#ahb_qs_pub_pos_post').val() : $('#ahb_qs_pub_pos_page').val();
        var origText = $btn.text();

        $btn.prop('disabled', true).text('<?php echo esc_js( __( 'Publishing...', 'appointment-hour-booking' ) ); ?>');

        $.post(ajaxurl, {
            action: 'cpappb_quickstart_publish',
            nonce: qsNonce,
            cal_id: savedCalId,
            whereto: whereto,
            publishpage: $('#ahb_qs_pub_page_id').val() || 0,
            publishpost: $('#ahb_qs_pub_post_id').val() || 0,
            posttitle: $.trim($('#ahb_qs_pub_title').val() || ''),
            publishstatus: $('#ahb_qs_pub_status').val() || 'publish',
            insertposition: insertPos || 'top'
        }).done(function(res) {
            if (res && res.success && res.data) {
                var r = res.data;
                $('#ahb_qs_saved_banner, #ahb_qs_publish_stage, #ahb_qs_pub_footer').addClass('ahb-hidden');
                $('#ahb_qs_done_stage').removeClass('ahb-hidden');

                var summary = (r.post_status === 'draft')
                    ? '<?php echo esc_js( __( 'Your booking form has been added to a draft page. Preview it below and publish whenever you are ready.', 'appointment-hour-booking' ) ); ?>'
                    : '<?php echo esc_js( __( 'Your booking form is published and ready to accept appointments!', 'appointment-hour-booking' ) ); ?>';
                $('#ahb_qs_done_desc').text(summary);

                $('#ahb_qs_done_view_url').attr('href', r.url || '#').text(
                    r.post_status === 'draft'
                        ? '<?php echo esc_js( __( 'Preview Booking Page', 'appointment-hour-booking' ) ); ?>'
                        : '<?php echo esc_js( __( 'View Booking Page', 'appointment-hour-booking' ) ); ?>'
                );

                if (r.edit_url) {
                    $('#ahb_qs_done_edit_url').attr('href', r.edit_url).removeClass('ahb-hidden');
                } else {
                    $('#ahb_qs_done_edit_url').addClass('ahb-hidden');
                }

                $('.ahb-qs-step[data-step="4"]').removeClass('is-active').addClass('is-complete');
            } else {
                showError((res && res.data) ? res.data : '<?php echo esc_js( __( 'Could not publish the booking form. Please try again.', 'appointment-hour-booking' ) ); ?>');
            }
        }).fail(function() {
            showError('<?php echo esc_js( __( 'Network error while publishing. Please try again.', 'appointment-hour-booking' ) ); ?>');
        }).always(function() {
            $btn.prop('disabled', false).text(origText);
        });
    });

    // Copy Shortcode buttons
    $(document).on('click', '.ahb-qs-copy-sc', function() {
        var $btn = $(this);
        var orig = $btn.text();
        var text = savedShortcode;
        if (!text) return;

        function done() {
            $btn.text('<?php echo esc_js( __( 'Copied!', 'appointment-hour-booking' ) ); ?>');
            setTimeout(function() { $btn.text(orig); }, 1600);
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done).catch(fallbackCopy);
        } else {
            fallbackCopy();
        }

        function fallbackCopy() {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); done(); } catch (e) {}
            document.body.removeChild(ta);
        }
    });

    // Dismiss / Skip Wizard
    $('#ahb_qs_dismiss_btn, .ahb-qs-dismiss-trigger').on('click', function() {
        var $btn = $(this);
        $btn.prop('disabled', true);
        $.post(ajaxurl, {
            action: 'cpappb_quickstart_dismiss',
            nonce: qsNonce
        }).always(function() {
            window.location.href = qsListUrl;
        });
    });
});
</script>
