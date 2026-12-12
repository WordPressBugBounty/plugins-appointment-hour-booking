<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'CP_AppBooking_MCP_Abilities' ) ) {

    class CP_AppBooking_MCP_Abilities {

        const OPTION_NAME   = 'cpappb_mcp_settings';
        const CATEGORY_SLUG = 'appointment-hour-booking';

        /** @var CP_AppBookingPlugin */
        private $plugin;

        public function __construct( $plugin ) {
            $this->plugin = $plugin;

            if ( self::is_abilities_api_available() ) {
                add_action( 'wp_abilities_api_categories_init', array( $this, 'register_category' ) );
                add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
            }
        }

        /**
         * Returns true when WordPress 6.9+ Abilities API is available.
         */
        public static function is_abilities_api_available() {
            return (
                function_exists( 'wp_register_ability' ) &&
                function_exists( 'wp_register_ability_category' )
            );
        }

        /**
         * Returns true when the WordPress MCP Adapter plugin is active.
         */
        public static function is_mcp_adapter_available() {
            return (
                class_exists( 'WP\\MCP\\Core\\McpAdapter' ) ||
                did_action( 'mcp_adapter_init' ) > 0 ||
                has_action( 'mcp_adapter_init' ) !== false
            );
        }

        /**
         * Returns default settings for AI / MCP Abilities.
         */
        public static function get_defaults() {
            return array(
                'enabled'      => '1',
                'allow_write'  => '0',
                'respect_gdpr' => '1',
            );
        }

        /**
         * Returns normalized settings array.
         */
        public static function get_settings() {
            $saved = get_option( self::OPTION_NAME, array() );
            if ( ! is_array( $saved ) ) {
                $saved = array();
            }
            $defaults = self::get_defaults();
            return array(
                'enabled'      => ( isset( $saved['enabled'] ) && '0' === (string) $saved['enabled'] ) ? '0' : $defaults['enabled'],
                'allow_write'  => ( isset( $saved['allow_write'] ) && '1' === (string) $saved['allow_write'] ) ? '1' : '0',
                'respect_gdpr' => ( isset( $saved['respect_gdpr'] ) && '0' === (string) $saved['respect_gdpr'] ) ? '0' : '1',
            );
        }

        /**
         * Saves normalized settings array.
         */
        public static function save_settings( $raw ) {
            $clean = array(
                'enabled'      => ! empty( $raw['enabled'] ) ? '1' : '0',
                'allow_write'  => ! empty( $raw['allow_write'] ) ? '1' : '0',
                'respect_gdpr' => ! empty( $raw['respect_gdpr'] ) ? '1' : '0',
            );
            update_option( self::OPTION_NAME, $clean );
            return $clean;
        }

        /**
         * Returns the active GDPR AI mode ('block', 'redact', or 'allow').
         */
        public static function get_gdpr_ai_mode() {
            if ( class_exists( 'CP_AppBooking_GDPR' ) ) {
                return (string) CP_AppBooking_GDPR::get_setting( 'ai_gdpr_mode', 'redact' );
            }
            return 'allow';
        }

        /**
         * Checks whether MCP abilities are blocked by GDPR AI privacy settings.
         */
        public static function is_blocked_by_gdpr() {
            $settings = self::get_settings();
            if ( '1' !== $settings['respect_gdpr'] ) {
                return false;
            }
            return ( 'block' === self::get_gdpr_ai_mode() );
        }

        /**
         * Checks whether PII redaction should be applied to booking text returned to AI agents.
         */
        public static function should_redact_pii() {
            $settings = self::get_settings();
            if ( '1' !== $settings['respect_gdpr'] ) {
                return false;
            }
            return ( 'redact' === self::get_gdpr_ai_mode() );
        }

        /**
         * Catalog of abilities included in the Free version (used for registration and admin UI).
         */
        public static function get_free_abilities_catalog() {
            return array(
                array(
                    'id'          => 'appointment-hour-booking/list-calendars',
                    'label'       => __( 'List Booking Calendars', 'appointment-hour-booking' ),
                    'description' => __( 'Lists all Appointment Hour Booking calendars the authenticated user can access, including IDs, names, shortcodes, and service counts.', 'appointment-hour-booking' ),
                    'mode'        => 'read',
                ),
                array(
                    'id'          => 'appointment-hour-booking/get-calendar-details',
                    'label'       => __( 'Get Calendar Configuration', 'appointment-hour-booking' ),
                    'description' => __( 'Returns services (name, duration, price, capacity, padding), working days, open hours, and date restriction rules for a specific calendar.', 'appointment-hour-booking' ),
                    'mode'        => 'read',
                ),
                array(
                    'id'          => 'appointment-hour-booking/get-available-slots',
                    'label'       => __( 'Check Available Time Slots', 'appointment-hour-booking' ),
                    'description' => __( 'Calculates open bookable time slots and remaining capacity for a calendar, service, and date range while excluding existing bookings, admin blocks, and holidays.', 'appointment-hour-booking' ),
                    'mode'        => 'read',
                ),
                array(
                    'id'          => 'appointment-hour-booking/list-bookings',
                    'label'       => __( 'List Bookings', 'appointment-hour-booking' ),
                    'description' => __( 'Queries booking records filtered by calendar, date range, status, or search keyword. Respects GDPR PII redaction when enabled.', 'appointment-hour-booking' ),
                    'mode'        => 'read',
                ),
                array(
                    'id'          => 'appointment-hour-booking/get-booking-stats',
                    'label'       => __( 'Get Booking Statistics', 'appointment-hour-booking' ),
                    'description' => __( 'Returns aggregated booking counts, appointment totals, estimated revenue, status breakdown, and per-service volume for a date range.', 'appointment-hour-booking' ),
                    'mode'        => 'read',
                ),
                array(
                    'id'          => 'appointment-hour-booking/update-booking-status',
                    'label'       => __( 'Update Booking Status', 'appointment-hour-booking' ),
                    'description' => __( 'Changes the status of a booking (e.g., Approved, Pending, Cancelled, Attended) with an optional note. Requires Write Abilities to be enabled.', 'appointment-hour-booking' ),
                    'mode'        => 'write',
                ),
                array(
                    'id'          => 'appointment-hour-booking/block-time-range',
                    'label'       => __( 'Block Calendar Time Range', 'appointment-hour-booking' ),
                    'description' => __( 'Blocks a date (or list of dates) and start-to-end time window across one or more calendars to prevent bookings. Requires Write Abilities to be enabled.', 'appointment-hour-booking' ),
                    'mode'        => 'write',
                ),
            );
        }

        /**
         * Catalog of additional AI / MCP abilities available in Commercial (Pro) versions.
         */
        public static function get_pro_abilities_catalog() {
            return array(
                array(
                    'id'          => 'appointment-hour-booking/create-booking',
                    'label'       => __( 'Create New Booking', 'appointment-hour-booking' ),
                    'description' => __( 'Programmatically create confirmed appointments with full custom form fields, availability verification, and automated confirmation emails.', 'appointment-hour-booking' ),
                    'mode'        => 'write',
                ),
                array(
                    'id'          => 'appointment-hour-booking/edit-booking',
                    'label'       => __( 'Reschedule & Edit Booking', 'appointment-hour-booking' ),
                    'description' => __( 'Move existing appointments to new dates or time slots and update customer details directly from an AI assistant.', 'appointment-hour-booking' ),
                    'mode'        => 'write',
                ),
                array(
                    'id'          => 'appointment-hour-booking/cancel-and-refund',
                    'label'       => __( 'Cancel Booking & Trigger Refund', 'appointment-hour-booking' ),
                    'description' => __( 'Cancel a paid appointment and trigger automated payment gateway refunds (such as Stripe) with customer notifications.', 'appointment-hour-booking' ),
                    'mode'        => 'write',
                ),
                array(
                    'id'          => 'appointment-hour-booking/manage-services-schedule',
                    'label'       => __( 'Manage Services & Special Schedules', 'appointment-hour-booking' ),
                    'description' => __( 'Create or update services, prices, capacities, and per-service Special Open Hours schedules via AI tools.', 'appointment-hour-booking' ),
                    'mode'        => 'write',
                ),
                array(
                    'id'          => 'appointment-hour-booking/manage-coupons-addons',
                    'label'       => __( 'Coupons, Payments & External Sync', 'appointment-hour-booking' ),
                    'description' => __( 'Generate discount coupons, inspect payment gateway records, and interact with Google Calendar, Zoom Meetings, and SMS add-ons.', 'appointment-hour-booking' ),
                    'mode'        => 'write',
                ),
            );
        }

        /**
         * Registers the Appointment Hour Booking ability category.
         */
        public function register_category() {
            if ( ! function_exists( 'wp_register_ability_category' ) ) {
                return;
            }

            wp_register_ability_category(
                self::CATEGORY_SLUG,
                array(
                    'label'       => __( 'Appointment Hour Booking', 'appointment-hour-booking' ),
                    'description' => __( 'Tools for inspecting booking calendars, checking slot availability, viewing booking analytics, and managing appointments.', 'appointment-hour-booking' ),
                )
            );
        }

        /**
         * Registers all enabled Free abilities on wp_abilities_api_init.
         */
        public function register_abilities() {
            if ( ! function_exists( 'wp_register_ability' ) ) {
                return;
            }

            $settings = self::get_settings();
            if ( '1' !== $settings['enabled'] || self::is_blocked_by_gdpr() ) {
                return;
            }

            $readonly_meta = array(
                'show_in_rest' => true,
                'public'       => true,
                'mcp'          => array(
                    'public' => true,
                    'type'   => 'tool',
                ),
                'annotations'  => array(
                    'readonly'    => true,
                    'destructive' => false,
                    'idempotent'  => true,
                ),
            );

            // 1. list-calendars
            wp_register_ability(
                'appointment-hour-booking/list-calendars',
                array(
                    'label'               => __( 'List Booking Calendars', 'appointment-hour-booking' ),
                    'description'         => __( 'Lists all Appointment Hour Booking calendars accessible to the current user, including calendar ID, name, shortcode, and service count.', 'appointment-hour-booking' ),
                    'category'            => self::CATEGORY_SLUG,
                    'input_schema'        => array(
                        'type'                 => 'object',
                        'properties'           => array(),
                        'additionalProperties' => false,
                    ),
                    'output_schema'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'count'     => array( 'type' => 'integer' ),
                            'calendars' => array(
                                'type'  => 'array',
                                'items' => array(
                                    'type'       => 'object',
                                    'properties' => array(
                                        'id'             => array( 'type' => 'integer' ),
                                        'name'           => array( 'type' => 'string' ),
                                        'shortcode'      => array( 'type' => 'string' ),
                                        'services_count' => array( 'type' => 'integer' ),
                                        'date_format'    => array( 'type' => 'string' ),
                                    ),
                                ),
                            ),
                        ),
                    ),
                    'permission_callback' => array( $this, 'perm_read_any_calendar' ),
                    'execute_callback'    => array( $this, 'exec_list_calendars' ),
                    'meta'                => $readonly_meta,
                )
            );

            // 2. get-calendar-details
            wp_register_ability(
                'appointment-hour-booking/get-calendar-details',
                array(
                    'label'               => __( 'Get Calendar Configuration', 'appointment-hour-booking' ),
                    'description'         => __( 'Returns detailed configuration for a booking calendar: services (name, duration, price, capacity, padding), working days, open hours, and date bounds.', 'appointment-hour-booking' ),
                    'category'            => self::CATEGORY_SLUG,
                    'input_schema'        => array(
                        'type'       => 'object',
                        'properties' => array(
                            'calendar_id' => array(
                                'type'        => 'integer',
                                'description' => __( 'ID of the booking calendar.', 'appointment-hour-booking' ),
                                'minimum'     => 1,
                            ),
                        ),
                        'required'   => array( 'calendar_id' ),
                    ),
                    'output_schema'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'id'               => array( 'type' => 'integer' ),
                            'name'             => array( 'type' => 'string' ),
                            'shortcode'        => array( 'type' => 'string' ),
                            'date_format'      => array( 'type' => 'string' ),
                            'clock_format'     => array( 'type' => 'string' ),
                            'working_days'     => array( 'type' => 'array' ),
                            'min_date'         => array( 'type' => 'string' ),
                            'max_date'         => array( 'type' => 'string' ),
                            'invalid_dates'    => array( 'type' => 'string' ),
                            'avoid_overlapping'=> array( 'type' => 'boolean' ),
                            'services'         => array( 'type' => 'array' ),
                            'open_hours'       => array( 'type' => 'array' ),
                        ),
                    ),
                    'permission_callback' => array( $this, 'perm_read_calendar' ),
                    'execute_callback'    => array( $this, 'exec_get_calendar_details' ),
                    'meta'                => $readonly_meta,
                )
            );

            // 3. get-available-slots
            wp_register_ability(
                'appointment-hour-booking/get-available-slots',
                array(
                    'label'               => __( 'Check Available Time Slots', 'appointment-hour-booking' ),
                    'description'         => __( 'Returns available bookable time slots and remaining capacity for a calendar, service, and date range (up to 31 days), excluding booked and blocked slots.', 'appointment-hour-booking' ),
                    'category'            => self::CATEGORY_SLUG,
                    'input_schema'        => array(
                        'type'       => 'object',
                        'properties' => array(
                            'calendar_id'   => array(
                                'type'        => 'integer',
                                'description' => __( 'ID of the booking calendar.', 'appointment-hour-booking' ),
                                'minimum'     => 1,
                            ),
                            'service_index' => array(
                                'type'        => 'integer',
                                'description' => __( 'Zero-based index of the service (defaults to 0).', 'appointment-hour-booking' ),
                                'minimum'     => 0,
                                'default'     => 0,
                            ),
                            'start_date'    => array(
                                'type'        => 'string',
                                'description' => __( 'Start date in YYYY-MM-DD format (defaults to today).', 'appointment-hour-booking' ),
                            ),
                            'end_date'      => array(
                                'type'        => 'string',
                                'description' => __( 'End date in YYYY-MM-DD format (defaults to start_date; max 31 days).', 'appointment-hour-booking' ),
                            ),
                        ),
                        'required'   => array( 'calendar_id' ),
                    ),
                    'output_schema'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'calendar_id' => array( 'type' => 'integer' ),
                            'service'     => array( 'type' => 'object' ),
                            'start_date'  => array( 'type' => 'string' ),
                            'end_date'    => array( 'type' => 'string' ),
                            'days'        => array( 'type' => 'array' ),
                        ),
                    ),
                    'permission_callback' => array( $this, 'perm_read_calendar' ),
                    'execute_callback'    => array( $this, 'exec_get_available_slots' ),
                    'meta'                => $readonly_meta,
                )
            );

            // 4. list-bookings
            wp_register_ability(
                'appointment-hour-booking/list-bookings',
                array(
                    'label'               => __( 'List Bookings', 'appointment-hour-booking' ),
                    'description'         => __( 'Queries appointment bookings filtered by calendar ID, appointment date range, status, or search text. Automatically applies GDPR PII redaction when enabled.', 'appointment-hour-booking' ),
                    'category'            => self::CATEGORY_SLUG,
                    'input_schema'        => array(
                        'type'       => 'object',
                        'properties' => array(
                            'calendar_id' => array(
                                'type'        => 'integer',
                                'description' => __( 'Optional calendar ID to filter by (omit for all accessible calendars).', 'appointment-hour-booking' ),
                                'minimum'     => 0,
                            ),
                            'date_from'   => array(
                                'type'        => 'string',
                                'description' => __( 'Optional start appointment date filter (YYYY-MM-DD).', 'appointment-hour-booking' ),
                            ),
                            'date_to'     => array(
                                'type'        => 'string',
                                'description' => __( 'Optional end appointment date filter (YYYY-MM-DD).', 'appointment-hour-booking' ),
                            ),
                            'status'      => array(
                                'type'        => 'string',
                                'description' => __( 'Optional status filter (e.g., Approved, Pending, Cancelled, Attended).', 'appointment-hour-booking' ),
                            ),
                            'search'      => array(
                                'type'        => 'string',
                                'description' => __( 'Optional keyword to match in booking details or email.', 'appointment-hour-booking' ),
                            ),
                            'limit'       => array(
                                'type'        => 'integer',
                                'description' => __( 'Maximum number of bookings to return (1–100, default 25).', 'appointment-hour-booking' ),
                                'minimum'     => 1,
                                'maximum'     => 100,
                                'default'     => 25,
                            ),
                        ),
                    ),
                    'output_schema'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'count'        => array( 'type' => 'integer' ),
                            'pii_redacted' => array( 'type' => 'boolean' ),
                            'bookings'     => array( 'type' => 'array' ),
                        ),
                    ),
                    'permission_callback' => array( $this, 'perm_read_calendar_optional' ),
                    'execute_callback'    => array( $this, 'exec_list_bookings' ),
                    'meta'                => $readonly_meta,
                )
            );

            // 5. get-booking-stats
            wp_register_ability(
                'appointment-hour-booking/get-booking-stats',
                array(
                    'label'               => __( 'Get Booking Statistics', 'appointment-hour-booking' ),
                    'description'         => __( 'Returns booking counts, appointment totals, estimated revenue, status distribution, and service volume for a date range.', 'appointment-hour-booking' ),
                    'category'            => self::CATEGORY_SLUG,
                    'input_schema'        => array(
                        'type'       => 'object',
                        'properties' => array(
                            'calendar_id' => array(
                                'type'        => 'integer',
                                'description' => __( 'Optional calendar ID (omit for all accessible calendars).', 'appointment-hour-booking' ),
                                'minimum'     => 0,
                            ),
                            'date_from'   => array(
                                'type'        => 'string',
                                'description' => __( 'Optional start appointment date (YYYY-MM-DD, defaults to 30 days ago).', 'appointment-hour-booking' ),
                            ),
                            'date_to'     => array(
                                'type'        => 'string',
                                'description' => __( 'Optional end appointment date (YYYY-MM-DD, defaults to 30 days ahead).', 'appointment-hour-booking' ),
                            ),
                        ),
                    ),
                    'output_schema'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'date_from'          => array( 'type' => 'string' ),
                            'date_to'            => array( 'type' => 'string' ),
                            'total_bookings'     => array( 'type' => 'integer' ),
                            'total_appointments' => array( 'type' => 'integer' ),
                            'total_revenue'      => array( 'type' => 'number' ),
                            'status_breakdown'   => array( 'type' => 'object' ),
                            'service_breakdown'  => array( 'type' => 'object' ),
                        ),
                    ),
                    'permission_callback' => array( $this, 'perm_read_calendar_optional' ),
                    'execute_callback'    => array( $this, 'exec_get_booking_stats' ),
                    'meta'                => $readonly_meta,
                )
            );

            // Write abilities are only registered when explicitly enabled in AI & MCP settings.
            if ( '1' !== $settings['allow_write'] ) {
                return;
            }

            // 6. update-booking-status
            wp_register_ability(
                'appointment-hour-booking/update-booking-status',
                array(
                    'label'               => __( 'Update Booking Status', 'appointment-hour-booking' ),
                    'description'         => __( 'Updates the status of an existing booking (for example Approved, Pending, Cancelled, Rejected, or Attended) with an optional reason.', 'appointment-hour-booking' ),
                    'category'            => self::CATEGORY_SLUG,
                    'input_schema'        => array(
                        'type'       => 'object',
                        'properties' => array(
                            'booking_id' => array(
                                'type'        => 'integer',
                                'description' => __( 'Booking record ID from list-bookings.', 'appointment-hour-booking' ),
                                'minimum'     => 1,
                            ),
                            'status'     => array(
                                'type'        => 'string',
                                'description' => __( 'New status (Approved, Pending, Cancelled, Cancelled by customer, Rejected, or Attended).', 'appointment-hour-booking' ),
                            ),
                            'reason'     => array(
                                'type'        => 'string',
                                'description' => __( 'Optional note or cancellation reason.', 'appointment-hour-booking' ),
                            ),
                        ),
                        'required'   => array( 'booking_id', 'status' ),
                    ),
                    'output_schema'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'updated'    => array( 'type' => 'boolean' ),
                            'booking_id' => array( 'type' => 'integer' ),
                            'calendar_id'=> array( 'type' => 'integer' ),
                            'status'     => array( 'type' => 'string' ),
                        ),
                    ),
                    'permission_callback' => array( $this, 'perm_write_booking' ),
                    'execute_callback'    => array( $this, 'exec_update_booking_status' ),
                    'meta'                => array(
                        'show_in_rest' => true,
                        'public'       => true,
                        'mcp'          => array(
                            'public' => true,
                            'type'   => 'tool',
                        ),
                        'annotations'  => array(
                            'readonly'    => false,
                            'destructive' => false,
                            'idempotent'  => true,
                        ),
                    ),
                )
            );

            // 7. block-time-range
            wp_register_ability(
                'appointment-hour-booking/block-time-range',
                array(
                    'label'               => __( 'Block Calendar Time Range', 'appointment-hour-booking' ),
                    'description'         => __( 'Blocks one or more dates and a start-to-end time range across one or more calendars so visitors cannot book during that window.', 'appointment-hour-booking' ),
                    'category'            => self::CATEGORY_SLUG,
                    'input_schema'        => array(
                        'type'       => 'object',
                        'properties' => array(
                            'calendar_ids' => array(
                                'type'        => 'array',
                                'description' => __( 'Array of calendar IDs to block (pass an empty array to block all accessible calendars).', 'appointment-hour-booking' ),
                                'items'       => array( 'type' => 'integer' ),
                            ),
                            'dates'        => array(
                                'type'        => 'array',
                                'description' => __( 'One or more dates in YYYY-MM-DD format.', 'appointment-hour-booking' ),
                                'items'       => array( 'type' => 'string' ),
                                'minItems'    => 1,
                            ),
                            'start_time'   => array(
                                'type'        => 'string',
                                'description' => __( 'Start time in 24-hour HH:MM format (e.g., 12:00).', 'appointment-hour-booking' ),
                            ),
                            'end_time'     => array(
                                'type'        => 'string',
                                'description' => __( 'End time in 24-hour HH:MM format (e.g., 14:00 or 24:00).', 'appointment-hour-booking' ),
                            ),
                        ),
                        'required'   => array( 'dates', 'start_time', 'end_time' ),
                    ),
                    'output_schema'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'blocked_entries' => array( 'type' => 'integer' ),
                            'calendar_ids'    => array( 'type' => 'array' ),
                            'dates'           => array( 'type' => 'array' ),
                            'slot'            => array( 'type' => 'string' ),
                        ),
                    ),
                    'permission_callback' => array( $this, 'perm_write_calendars' ),
                    'execute_callback'    => array( $this, 'exec_block_time_range' ),
                    'meta'                => array(
                        'show_in_rest' => true,
                        'public'       => true,
                        'mcp'          => array(
                            'public' => true,
                            'type'   => 'tool',
                        ),
                        'annotations'  => array(
                            'readonly'    => false,
                            'destructive' => false,
                            'idempotent'  => false,
                        ),
                    ),
                )
            );
        }

        // =========================================================
        // Permission Callbacks
        // =========================================================

        private function is_runtime_allowed( $require_write = false ) {
            $settings = self::get_settings();
            if ( '1' !== $settings['enabled'] || self::is_blocked_by_gdpr() ) {
                return false;
            }
            if ( $require_write && '1' !== $settings['allow_write'] ) {
                return false;
            }
            return is_user_logged_in();
        }

        public function perm_read_any_calendar( $input = null ) {
            if ( ! $this->is_runtime_allowed( false ) ) {
                return false;
            }
            if ( current_user_can( 'manage_options' ) ) {
                return true;
            }
            return ! empty( $this->get_accessible_calendar_ids() );
        }

        public function perm_read_calendar( $input = null ) {
            if ( ! $this->is_runtime_allowed( false ) ) {
                return false;
            }
            $cal_id = ( is_array( $input ) && isset( $input['calendar_id'] ) ) ? intval( $input['calendar_id'] ) : 0;
            if ( $cal_id <= 0 ) {
                return current_user_can( 'manage_options' ) || ! empty( $this->get_accessible_calendar_ids() );
            }
            return (bool) $this->plugin->check_current_user_access( $cal_id );
        }

        public function perm_read_calendar_optional( $input = null ) {
            if ( ! $this->is_runtime_allowed( false ) ) {
                return false;
            }
            $cal_id = ( is_array( $input ) && isset( $input['calendar_id'] ) ) ? intval( $input['calendar_id'] ) : 0;
            if ( $cal_id > 0 ) {
                return (bool) $this->plugin->check_current_user_access( $cal_id );
            }
            return $this->perm_read_any_calendar();
        }

        public function perm_write_booking( $input = null ) {
            global $wpdb;
            if ( ! $this->is_runtime_allowed( true ) ) {
                return false;
            }
            $booking_id = ( is_array( $input ) && isset( $input['booking_id'] ) ) ? intval( $input['booking_id'] ) : 0;
            if ( $booking_id <= 0 ) {
                return current_user_can( 'manage_options' );
            }
            $form_id = intval( $wpdb->get_var( $wpdb->prepare( "SELECT formid FROM {$wpdb->prefix}{$this->plugin->table_messages} WHERE id = %d", $booking_id ) ) );
            if ( $form_id <= 0 ) {
                return current_user_can( 'manage_options' );
            }
            return (bool) $this->plugin->check_current_user_access_settings( $form_id );
        }

        public function perm_write_calendars( $input = null ) {
            if ( ! $this->is_runtime_allowed( true ) ) {
                return false;
            }
            $ids = ( is_array( $input ) && isset( $input['calendar_ids'] ) && is_array( $input['calendar_ids'] ) ) ? $input['calendar_ids'] : array();
            if ( empty( $ids ) ) {
                return current_user_can( 'manage_options' ) || ! empty( $this->get_writable_calendar_ids() );
            }
            foreach ( $ids as $id ) {
                if ( ! $this->plugin->check_current_user_access_settings( intval( $id ) ) ) {
                    return false;
                }
            }
            return true;
        }

        // =========================================================
        // Execute Callbacks
        // =========================================================

        public function exec_list_calendars( $input = array() ) {
            global $wpdb;
            $table = $wpdb->prefix . $this->plugin->table_items;
            $rows  = $wpdb->get_results( "SELECT id, form_name, form_structure, date_format FROM {$table} ORDER BY id ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

            $calendars = array();
            if ( is_array( $rows ) ) {
                foreach ( $rows as $row ) {
                    $cal_id = intval( $row->id );
                    if ( ! $this->plugin->check_current_user_access( $cal_id ) ) {
                        continue;
                    }
                    $fapp           = $this->extract_fapp_field( $row->form_structure );
                    $services_count = ( $fapp && isset( $fapp->services ) && is_array( $fapp->services ) ) ? count( $fapp->services ) : 0;

                    $calendars[] = array(
                        'id'             => $cal_id,
                        'name'           => (string) $row->form_name,
                        'shortcode'      => '[' . $this->plugin->shorttag . ' id="' . $cal_id . '"]',
                        'services_count' => $services_count,
                        'date_format'    => ! empty( $row->date_format ) ? (string) $row->date_format : 'mm/dd/yy',
                    );
                }
            }

            return array(
                'count'     => count( $calendars ),
                'calendars' => $calendars,
            );
        }

        public function exec_get_calendar_details( $input ) {
            global $wpdb;
            $cal_id = isset( $input['calendar_id'] ) ? intval( $input['calendar_id'] ) : 0;
            $row    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}{$this->plugin->table_items} WHERE id = %d", $cal_id ) );

            if ( ! $row ) {
                return new WP_Error( 'ahb_calendar_not_found', __( 'Booking calendar not found.', 'appointment-hour-booking' ), array( 'status' => 404 ) );
            }

            $fapp = $this->extract_fapp_field( $row->form_structure );
            if ( ! $fapp ) {
                return new WP_Error( 'ahb_calendar_field_missing', __( 'No appointment calendar field was found in this form.', 'appointment-hour-booking' ), array( 'status' => 400 ) );
            }

            $services = array();
            if ( isset( $fapp->services ) && is_array( $fapp->services ) ) {
                foreach ( $fapp->services as $idx => $svc ) {
                    $services[] = array(
                        'index'          => intval( $idx ),
                        'name'           => isset( $svc->name ) ? (string) $svc->name : '',
                        'duration'       => isset( $svc->duration ) ? intval( $svc->duration ) : 60,
                        'price'          => isset( $svc->price ) ? floatval( $svc->price ) : 0.0,
                        'capacity'       => isset( $svc->capacity ) ? max( 1, intval( $svc->capacity ) ) : 1,
                        'padding_before' => isset( $svc->pb ) ? intval( $svc->pb ) : 0,
                        'padding_after'  => isset( $svc->pa ) ? intval( $svc->pa ) : 0,
                    );
                }
            }

            $day_names    = array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' );
            $working_days = array();
            if ( isset( $fapp->working_dates ) && is_array( $fapp->working_dates ) ) {
                for ( $d = 0; $d < 7; $d++ ) {
                    if ( ! empty( $fapp->working_dates[ $d ] ) ) {
                        $working_days[] = $day_names[ $d ];
                    }
                }
            }

            $open_hours = array();
            $oh_rules   = $this->resolve_open_hours_rules_list( $fapp, 0 );
            foreach ( $oh_rules as $rule ) {
                $open_hours[] = array(
                    'type' => isset( $rule->type ) ? (string) $rule->type : 'all',
                    'date' => isset( $rule->d ) ? (string) $rule->d : '',
                    'from' => sprintf( '%02d:%02d', isset( $rule->h1 ) ? intval( $rule->h1 ) : 0, isset( $rule->m1 ) ? intval( $rule->m1 ) : 0 ),
                    'to'   => sprintf( '%02d:%02d', isset( $rule->h2 ) ? intval( $rule->h2 ) : 0, isset( $rule->m2 ) ? intval( $rule->m2 ) : 0 ),
                );
            }

            return array(
                'id'                => intval( $row->id ),
                'name'              => (string) $row->form_name,
                'shortcode'         => '[' . $this->plugin->shorttag . ' id="' . intval( $row->id ) . '"]',
                'date_format'       => ! empty( $row->date_format ) ? (string) $row->date_format : 'mm/dd/yy',
                'clock_format'      => ( isset( $fapp->militaryTime ) && intval( $fapp->militaryTime ) === 0 ) ? '12h' : '24h',
                'working_days'      => $working_days,
                'min_date'          => isset( $fapp->minDate ) ? (string) $fapp->minDate : '',
                'max_date'          => isset( $fapp->maxDate ) ? (string) $fapp->maxDate : '',
                'invalid_dates'     => isset( $fapp->invalidDates ) ? (string) $fapp->invalidDates : '',
                'avoid_overlapping' => ! isset( $fapp->avoidOverlaping ) || (bool) $fapp->avoidOverlaping,
                'services'          => $services,
                'open_hours'        => $open_hours,
            );
        }

        public function exec_get_available_slots( $input ) {
            global $wpdb;

            $cal_id        = isset( $input['calendar_id'] ) ? intval( $input['calendar_id'] ) : 0;
            $service_index = isset( $input['service_index'] ) ? max( 0, intval( $input['service_index'] ) ) : 0;
            $today         = current_time( 'Y-m-d' );
            $start_date    = ! empty( $input['start_date'] ) ? sanitize_text_field( $input['start_date'] ) : $today;
            $end_date      = ! empty( $input['end_date'] ) ? sanitize_text_field( $input['end_date'] ) : $start_date;

            if ( ! $this->is_valid_iso_date( $start_date ) || ! $this->is_valid_iso_date( $end_date ) ) {
                return new WP_Error( 'ahb_invalid_date', __( 'Dates must use YYYY-MM-DD format.', 'appointment-hour-booking' ), array( 'status' => 400 ) );
            }
            if ( $end_date < $start_date ) {
                return new WP_Error( 'ahb_invalid_range', __( 'end_date must be on or after start_date.', 'appointment-hour-booking' ), array( 'status' => 400 ) );
            }

            $start_ts = strtotime( $start_date . ' 00:00:00 UTC' );
            $end_ts   = strtotime( $end_date . ' 00:00:00 UTC' );
            $num_days = intval( ( $end_ts - $start_ts ) / 86400 ) + 1;
            if ( $num_days > 31 ) {
                return new WP_Error( 'ahb_range_too_large', __( 'Please request at most 31 days at a time.', 'appointment-hour-booking' ), array( 'status' => 400 ) );
            }

            $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}{$this->plugin->table_items} WHERE id = %d", $cal_id ) );
            if ( ! $row ) {
                return new WP_Error( 'ahb_calendar_not_found', __( 'Booking calendar not found.', 'appointment-hour-booking' ), array( 'status' => 404 ) );
            }

            $fapp = $this->extract_fapp_field( $row->form_structure );
            if ( ! $fapp || empty( $fapp->services ) || ! isset( $fapp->services[ $service_index ] ) ) {
                return new WP_Error( 'ahb_service_not_found', __( 'Requested service was not found on this calendar.', 'appointment-hour-booking' ), array( 'status' => 404 ) );
            }

            $service           = $fapp->services[ $service_index ];
            $duration          = max( 5, isset( $service->duration ) ? intval( $service->duration ) : 60 );
            $capacity          = max( 1, isset( $service->capacity ) ? intval( $service->capacity ) : 1 );
            $pb                = isset( $service->pb ) ? max( 0, intval( $service->pb ) ) : 0;
            $pa                = isset( $service->pa ) ? max( 0, intval( $service->pa ) ) : 0;
            $oh_index          = isset( $service->ohindex ) ? intval( $service->ohindex ) : 0;
            $avoid_overlapping = ! isset( $fapp->avoidOverlaping ) || (bool) $fapp->avoidOverlaping;
            $date_format       = ! empty( $row->date_format ) ? (string) $row->date_format : 'mm/dd/yy';
            $now_ts            = current_time( 'timestamp' );

            // Resolve step interval
            $use_duration_step = isset( $fapp->bSlotsCheckbox ) ? (bool) $fapp->bSlotsCheckbox : true;
            $custom_step       = isset( $fapp->bSlots ) ? intval( $fapp->bSlots ) : 30;
            $step              = ( $use_duration_step || $custom_step <= 0 ) ? ( $duration + $pb + $pa ) : $custom_step;
            if ( $step <= 0 ) {
                $step = $duration;
            }

            // Collect existing active bookings & blocks for this calendar in date range
            $occupied = $this->collect_occupied_intervals( $cal_id, $start_date, $end_date );
            $oh_rules = $this->resolve_open_hours_rules_list( $fapp, $oh_index );
            $min_bound = $this->parse_bound( isset( $fapp->minDate ) ? $fapp->minDate : '', $date_format, $now_ts );
            $max_bound = $this->parse_bound( isset( $fapp->maxDate ) ? $fapp->maxDate : '', $date_format, $now_ts );

            $days_output = array();
            for ( $offset = 0; $offset < $num_days; $offset++ ) {
                $date_str = gmdate( 'Y-m-d', $start_ts + ( $offset * 86400 ) );
                $dow      = intval( gmdate( 'w', $start_ts + ( $offset * 86400 ) ) );

                $day_slots = array();

                // Date-level min/max & invalidDates check
                $date_allowed = true;
                if ( is_array( $min_bound ) && 'date' === $min_bound['type'] && $date_str < $min_bound['date'] ) {
                    $date_allowed = false;
                }
                if ( is_array( $max_bound ) && 'date' === $max_bound['type'] && $date_str > $max_bound['date'] ) {
                    $date_allowed = false;
                }
                if ( $date_allowed && ! empty( $fapp->invalidDates ) && $this->is_invalid_date( $date_str, $fapp->invalidDates ) ) {
                    $date_allowed = false;
                }

                if ( $date_allowed ) {
                    $special_rules = array();
                    $weekday_rules = array();
                    $all_rules     = array();

                    foreach ( $oh_rules as $rule ) {
                        $rtype = isset( $rule->type ) ? (string) $rule->type : '';
                        if ( 'special' === $rtype && isset( $rule->d ) && $rule->d === $date_str ) {
                            $special_rules[] = $rule;
                        } elseif ( $rtype === 'd' . $dow ) {
                            $weekday_rules[] = $rule;
                        } elseif ( 'all' === $rtype ) {
                            $all_rules[] = $rule;
                        }
                    }

                    $active_rules = array();
                    if ( ! empty( $special_rules ) ) {
                        $active_rules = $special_rules;
                    } elseif ( ! isset( $fapp->working_dates ) || ! is_array( $fapp->working_dates ) || ! empty( $fapp->working_dates[ $dow ] ) ) {
                        $active_rules = ! empty( $weekday_rules ) ? $weekday_rules : $all_rules;
                    }

                    $day_occupied = isset( $occupied[ $date_str ] ) ? $occupied[ $date_str ] : array();
                    $seen_starts  = array();

                    foreach ( $active_rules as $rule ) {
                        $r_start = ( isset( $rule->h1 ) ? intval( $rule->h1 ) : 0 ) * 60 + ( isset( $rule->m1 ) ? intval( $rule->m1 ) : 0 );
                        $r_end   = ( isset( $rule->h2 ) ? intval( $rule->h2 ) : 0 ) * 60 + ( isset( $rule->m2 ) ? intval( $rule->m2 ) : 0 );
                        if ( $r_end <= $r_start ) {
                            continue;
                        }

                        for ( $cur = $r_start; ( $cur + $duration ) <= $r_end; $cur += $step ) {
                            if ( isset( $seen_starts[ $cur ] ) ) {
                                continue;
                            }
                            $seen_starts[ $cur ] = true;

                            $slot_end = $cur + $duration;
                            $slot_ts  = strtotime( $date_str . ' ' . sprintf( '%02d:%02d:00', intdiv( $cur, 60 ), $cur % 60 ) . ' UTC' );

                            if ( is_array( $min_bound ) && 'timestamp' === $min_bound['type'] && $slot_ts < $min_bound['ts'] ) {
                                continue;
                            }
                            if ( is_array( $max_bound ) && 'timestamp' === $max_bound['type'] && $slot_ts > $max_bound['ts'] ) {
                                continue;
                            }

                            $cand_start_pad = $cur - $pb;
                            $cand_end_pad   = $slot_end + $pa;
                            $used_capacity  = 0;
                            $hard_blocked   = false;

                            foreach ( $day_occupied as $occ ) {
                                // Overlap check
                                if ( $cand_start_pad < $occ['end'] && $cand_end_pad > $occ['start'] ) {
                                    if ( $occ['is_admin_block'] ) {
                                        $hard_blocked = true;
                                        break;
                                    }
                                    $same_service = ( $occ['service'] === (string) $service->name );
                                    if ( $same_service && $occ['start'] === $cur && $occ['end'] === $slot_end ) {
                                        $used_capacity += $occ['quant'];
                                    } elseif ( $avoid_overlapping || $same_service ) {
                                        $hard_blocked = true;
                                        break;
                                    }
                                }
                            }

                            if ( $hard_blocked ) {
                                continue;
                            }

                            $remaining = $capacity - $used_capacity;
                            if ( $remaining > 0 ) {
                                $day_slots[] = array(
                                    'start'              => sprintf( '%02d:%02d', intdiv( $cur, 60 ), $cur % 60 ),
                                    'end'                => sprintf( '%02d:%02d', intdiv( $slot_end, 60 ), $slot_end % 60 ),
                                    'remaining_capacity' => $remaining,
                                );
                            }
                        }
                    }
                }

                $days_output[] = array(
                    'date'            => $date_str,
                    'available_count' => count( $day_slots ),
                    'slots'           => $day_slots,
                );
            }

            return array(
                'calendar_id' => $cal_id,
                'service'     => array(
                    'index'    => $service_index,
                    'name'     => isset( $service->name ) ? (string) $service->name : '',
                    'duration' => $duration,
                    'price'    => isset( $service->price ) ? floatval( $service->price ) : 0.0,
                    'capacity' => $capacity,
                ),
                'start_date'  => $start_date,
                'end_date'    => $end_date,
                'days'        => $days_output,
            );
        }

        public function exec_list_bookings( $input = array() ) {
            global $wpdb;

            $cal_id    = isset( $input['calendar_id'] ) ? intval( $input['calendar_id'] ) : 0;
            $date_from = ! empty( $input['date_from'] ) ? sanitize_text_field( $input['date_from'] ) : '';
            $date_to   = ! empty( $input['date_to'] ) ? sanitize_text_field( $input['date_to'] ) : '';
            $status_f  = isset( $input['status'] ) ? trim( sanitize_text_field( $input['status'] ) ) : '';
            $search    = isset( $input['search'] ) ? trim( sanitize_text_field( $input['search'] ) ) : '';
            $limit     = isset( $input['limit'] ) ? max( 1, min( 100, intval( $input['limit'] ) ) ) : 25;

            $accessible_ids = $this->get_accessible_calendar_ids();
            if ( $cal_id > 0 ) {
                $target_ids = array( $cal_id );
            } else {
                $target_ids = $accessible_ids;
            }

            if ( empty( $target_ids ) ) {
                return array(
                    'count'        => 0,
                    'pii_redacted' => self::should_redact_pii(),
                    'bookings'     => array(),
                );
            }

            $placeholders = implode( ',', array_fill( 0, count( $target_ids ), '%d' ) );
            $table        = $wpdb->prefix . $this->plugin->table_messages;
            $sql          = $wpdb->prepare(
                "SELECT id, formid, time, notifyto, data, posted_data FROM {$table} WHERE formid IN ({$placeholders}) ORDER BY id DESC LIMIT 500",
                $target_ids
            );
            $rows = $wpdb->get_results( $sql );

            $redact_pii = self::should_redact_pii();
            $bookings   = array();

            if ( is_array( $rows ) ) {
                foreach ( $rows as $row ) {
                    $posted = @unserialize( $row->posted_data );
                    if ( ! is_array( $posted ) ) {
                        $posted = array();
                    }

                    $apps          = ( isset( $posted['apps'] ) && is_array( $posted['apps'] ) ) ? $posted['apps'] : array();
                    $is_admin_blk  = ( $row->notifyto === $this->plugin->blocked_by_admin_indicator );
                    $matched_apps  = array();
                    $primary_status = 'Approved';

                    foreach ( $apps as $app ) {
                        $app_date   = isset( $app['date'] ) ? (string) $app['date'] : '';
                        $raw_status = isset( $app['cancelled'] ) ? trim( (string) $app['cancelled'] ) : '';
                        $norm_stat  = ( '' === $raw_status ) ? 'Approved' : $raw_status;

                        if ( '' !== $date_from && '' !== $app_date && $app_date < $date_from ) {
                            continue;
                        }
                        if ( '' !== $date_to && '' !== $app_date && $app_date > $date_to ) {
                            continue;
                        }
                        if ( '' !== $status_f && strcasecmp( $norm_stat, $status_f ) !== 0 ) {
                            continue;
                        }

                        $primary_status = $norm_stat;
                        $matched_apps[] = array(
                            'service'  => isset( $app['service'] ) ? (string) $app['service'] : '',
                            'date'     => $app_date,
                            'slot'     => isset( $app['slot'] ) ? (string) $app['slot'] : '',
                            'duration' => isset( $app['duration'] ) ? intval( $app['duration'] ) : 0,
                            'quantity' => isset( $app['quant'] ) ? max( 1, intval( $app['quant'] ) ) : 1,
                            'price'    => isset( $app['price'] ) ? floatval( $app['price'] ) : 0.0,
                            'status'   => $norm_stat,
                        );
                    }

                    if ( ( '' !== $date_from || '' !== $date_to || '' !== $status_f ) && empty( $matched_apps ) ) {
                        continue;
                    }

                    if ( '' !== $search ) {
                        $haystack = (string) $row->notifyto . ' ' . (string) $row->data;
                        if ( stripos( $haystack, $search ) === false ) {
                            continue;
                        }
                    }

                    $summary_text = trim( (string) $row->data );
                    $customer_em  = (string) $row->notifyto;
                    if ( $redact_pii && ! $is_admin_blk ) {
                        if ( class_exists( 'CP_AppBooking_GDPR' ) ) {
                            $summary_text = CP_AppBooking_GDPR::sanitize_for_ai( $summary_text );
                        } else {
                            $summary_text = preg_replace( '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '[REDACTED EMAIL]', $summary_text );
                        }
                        $customer_em = '[REDACTED]';
                    }

                    $bookings[] = array(
                        'booking_id'     => intval( $row->id ),
                        'calendar_id'    => intval( $row->formid ),
                        'submitted_at'   => (string) $row->time,
                        'status'         => $is_admin_blk ? 'Blocked by Admin' : $primary_status,
                        'is_admin_block' => $is_admin_blk,
                        'customer_email' => $customer_em,
                        'final_price'    => isset( $posted['final_price'] ) ? floatval( $posted['final_price'] ) : 0.0,
                        'appointments'   => $matched_apps,
                        'summary'        => $summary_text,
                    );

                    if ( count( $bookings ) >= $limit ) {
                        break;
                    }
                }
            }

            return array(
                'count'        => count( $bookings ),
                'pii_redacted' => $redact_pii,
                'bookings'     => $bookings,
            );
        }

        public function exec_get_booking_stats( $input = array() ) {
            global $wpdb;

            $cal_id    = isset( $input['calendar_id'] ) ? intval( $input['calendar_id'] ) : 0;
            $now_ts    = current_time( 'timestamp' );
            $date_from = ! empty( $input['date_from'] ) ? sanitize_text_field( $input['date_from'] ) : gmdate( 'Y-m-d', $now_ts - ( 30 * 86400 ) );
            $date_to   = ! empty( $input['date_to'] ) ? sanitize_text_field( $input['date_to'] ) : gmdate( 'Y-m-d', $now_ts + ( 30 * 86400 ) );

            $target_ids = ( $cal_id > 0 ) ? array( $cal_id ) : $this->get_accessible_calendar_ids();
            if ( empty( $target_ids ) ) {
                return array(
                    'date_from'          => $date_from,
                    'date_to'            => $date_to,
                    'total_bookings'     => 0,
                    'total_appointments' => 0,
                    'total_revenue'      => 0.0,
                    'status_breakdown'   => array(),
                    'service_breakdown'  => array(),
                );
            }

            $placeholders = implode( ',', array_fill( 0, count( $target_ids ), '%d' ) );
            $table        = $wpdb->prefix . $this->plugin->table_messages;
            $rows         = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT id, notifyto, posted_data FROM {$table} WHERE formid IN ({$placeholders}) ORDER BY id DESC LIMIT 2000",
                    $target_ids
                )
            );

            $total_bookings     = 0;
            $total_appointments = 0;
            $total_revenue      = 0.0;
            $status_breakdown   = array();
            $service_breakdown  = array();

            if ( is_array( $rows ) ) {
                foreach ( $rows as $row ) {
                    if ( $row->notifyto === $this->plugin->blocked_by_admin_indicator ) {
                        continue;
                    }
                    $posted = @unserialize( $row->posted_data );
                    if ( ! is_array( $posted ) || empty( $posted['apps'] ) || ! is_array( $posted['apps'] ) ) {
                        continue;
                    }

                    $booking_matched = false;
                    foreach ( $posted['apps'] as $app ) {
                        $app_date = isset( $app['date'] ) ? (string) $app['date'] : '';
                        if ( '' !== $date_from && '' !== $app_date && $app_date < $date_from ) {
                            continue;
                        }
                        if ( '' !== $date_to && '' !== $app_date && $app_date > $date_to ) {
                            continue;
                        }

                        $booking_matched = true;
                        $total_appointments++;

                        $raw_stat = isset( $app['cancelled'] ) ? trim( (string) $app['cancelled'] ) : '';
                        $stat_lbl = ( '' === $raw_stat ) ? 'Approved' : $raw_stat;
                        if ( ! isset( $status_breakdown[ $stat_lbl ] ) ) {
                            $status_breakdown[ $stat_lbl ] = 0;
                        }
                        $status_breakdown[ $stat_lbl ]++;

                        $svc_name = isset( $app['service'] ) && '' !== trim( (string) $app['service'] ) ? (string) $app['service'] : __( '(Unnamed Service)', 'appointment-hour-booking' );
                        if ( ! isset( $service_breakdown[ $svc_name ] ) ) {
                            $service_breakdown[ $svc_name ] = 0;
                        }
                        $service_breakdown[ $svc_name ]++;

                        if ( 'Cancelled' !== $stat_lbl && 'Cancelled by customer' !== $stat_lbl && 'Rejected' !== $stat_lbl ) {
                            $total_revenue += isset( $app['price'] ) ? floatval( $app['price'] ) : 0.0;
                        }
                    }

                    if ( $booking_matched ) {
                        $total_bookings++;
                    }
                }
            }

            return array(
                'date_from'          => $date_from,
                'date_to'            => $date_to,
                'total_bookings'     => $total_bookings,
                'total_appointments' => $total_appointments,
                'total_revenue'      => round( $total_revenue, 2 ),
                'status_breakdown'   => $status_breakdown,
                'service_breakdown'  => $service_breakdown,
            );
        }

        public function exec_update_booking_status( $input ) {
            global $wpdb;

            $booking_id = isset( $input['booking_id'] ) ? intval( $input['booking_id'] ) : 0;
            $status_in  = isset( $input['status'] ) ? trim( sanitize_text_field( $input['status'] ) ) : '';
            $reason     = isset( $input['reason'] ) ? trim( sanitize_text_field( $input['reason'] ) ) : '';

            $row = $wpdb->get_row( $wpdb->prepare( "SELECT id, formid FROM {$wpdb->prefix}{$this->plugin->table_messages} WHERE id = %d", $booking_id ) );
            if ( ! $row ) {
                return new WP_Error( 'ahb_booking_not_found', __( 'Booking not found.', 'appointment-hour-booking' ), array( 'status' => 404 ) );
            }

            $allowed_statuses = $this->plugin->get_status_list();
            $matched_label    = null;
            foreach ( $allowed_statuses as $st ) {
                if ( strcasecmp( $st, $status_in ) === 0 ) {
                    $matched_label = $st;
                    break;
                }
            }
            if ( null === $matched_label ) {
                return new WP_Error(
                    'ahb_invalid_status',
                    sprintf(
                        /* translators: %s: comma-separated list of valid statuses */
                        __( 'Invalid status. Allowed values: %s', 'appointment-hour-booking' ),
                        implode( ', ', $allowed_statuses )
                    ),
                    array( 'status' => 400 )
                );
            }

            $internal_status = ( 'Approved' === $matched_label ) ? '' : $matched_label;

            // Preserve optional reason cleanly without leaking $_REQUEST state
            $prev_rs = isset( $_REQUEST['rs'] ) ? $_REQUEST['rs'] : null; // phpcs:ignore WordPress.Security.NonceVerification
            if ( '' !== $reason ) {
                $_REQUEST['rs'] = $reason;
            }
            $this->plugin->update_status( $booking_id, $internal_status );
            if ( null === $prev_rs ) {
                unset( $_REQUEST['rs'] );
            } else {
                $_REQUEST['rs'] = $prev_rs;
            }

            return array(
                'updated'     => true,
                'booking_id'  => $booking_id,
                'calendar_id' => intval( $row->formid ),
                'status'      => $matched_label,
            );
        }

        public function exec_block_time_range( $input ) {
            global $wpdb;

            $raw_dates  = ( isset( $input['dates'] ) && is_array( $input['dates'] ) ) ? $input['dates'] : array();
            $start_time = isset( $input['start_time'] ) ? trim( sanitize_text_field( $input['start_time'] ) ) : '';
            $end_time   = isset( $input['end_time'] ) ? trim( sanitize_text_field( $input['end_time'] ) ) : '';
            $req_cals   = ( isset( $input['calendar_ids'] ) && is_array( $input['calendar_ids'] ) ) ? $input['calendar_ids'] : array();

            if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', $start_time, $m1 ) || ! preg_match( '/^(\d{1,2}):(\d{2})$/', $end_time, $m2 ) ) {
                return new WP_Error( 'ahb_invalid_time', __( 'start_time and end_time must use 24-hour HH:MM format.', 'appointment-hour-booking' ), array( 'status' => 400 ) );
            }

            $h1        = intval( $m1[1] );
            $min1      = intval( $m1[2] );
            $h2        = intval( $m2[1] );
            $min2      = intval( $m2[2] );
            $start_min = ( $h1 * 60 ) + $min1;
            $end_min   = ( $h2 * 60 ) + $min2;

            if (
                $h1 < 0 || $h1 > 23 || $min1 < 0 || $min1 > 59 ||
                $h2 < 0 || $h2 > 24 || $min2 < 0 || $min2 > 59 || ( 24 === $h2 && $min2 > 0 ) ||
                $end_min <= $start_min
            ) {
                return new WP_Error( 'ahb_invalid_time_range', __( 'end_time must be after start_time within 00:00–24:00.', 'appointment-hour-booking' ), array( 'status' => 400 ) );
            }

            $clean_dates = array();
            foreach ( $raw_dates as $d ) {
                $d = trim( sanitize_text_field( $d ) );
                if ( $this->is_valid_iso_date( $d ) ) {
                    $clean_dates[] = $d;
                }
            }
            $clean_dates = array_values( array_unique( $clean_dates ) );
            if ( empty( $clean_dates ) ) {
                return new WP_Error( 'ahb_invalid_dates', __( 'Provide at least one valid date in YYYY-MM-DD format.', 'appointment-hour-booking' ), array( 'status' => 400 ) );
            }

            $target_cals = array();
            if ( empty( $req_cals ) ) {
                $target_cals = $this->get_writable_calendar_ids();
            } else {
                foreach ( $req_cals as $cid ) {
                    $cid = intval( $cid );
                    if ( $cid > 0 && $this->plugin->check_current_user_access_settings( $cid ) ) {
                        $target_cals[] = $cid;
                    }
                }
            }
            $target_cals = array_values( array_unique( $target_cals ) );
            if ( empty( $target_cals ) ) {
                return new WP_Error( 'ahb_no_calendars', __( 'No accessible booking calendars found to block.', 'appointment-hour-booking' ), array( 'status' => 404 ) );
            }

            $duration        = $end_min - $start_min;
            $normalized_slot = sprintf( '%02d:%02d/%02d:%02d', $h1, $min1, $h2, $min2 );
            $current_user    = wp_get_current_user();
            $ipaddr          = class_exists( 'CP_AppBooking_GDPR' ) ? CP_AppBooking_GDPR::get_processed_ip() : '';
            $inserted_count  = 0;

            foreach ( $clean_dates as $date_str ) {
                foreach ( $target_cals as $cal_id ) {
                    $apps = array(
                        array(
                            'id'           => 1,
                            'cancelled'    => '',
                            'serviceindex' => -1,
                            'service'      => __( '[all services]', 'appointment-hour-booking' ),
                            'duration'     => $duration,
                            'price'        => 0,
                            'date'         => $date_str,
                            'slot'         => $normalized_slot,
                            'military'     => 0,
                            'field'        => '',
                            'quant'        => 0,
                        ),
                    );

                    $apptext        = __( 'BLOCKED BY ADMIN', 'appointment-hour-booking' ) . "\n\n" . $this->plugin->get_appointments_text( $apps );
                    $params         = array( 'apps' => $apps );

                    $ok = $wpdb->insert(
                        $wpdb->prefix . $this->plugin->table_messages,
                        array(
                            'formid'      => $cal_id,
                            'time'        => current_time( 'mysql' ),
                            'ipaddr'      => $ipaddr,
                            'notifyto'    => $this->plugin->blocked_by_admin_indicator,
                            'posted_data' => serialize( $params ),
                            'data'        => $apptext,
                            'whoadded'    => '' . intval( $current_user->ID ),
                        )
                    );
                    if ( false !== $ok ) {
                        $inserted_count++;
                    }
                }
            }

            do_action( 'cpappb_cache_clean', 0 );

            return array(
                'blocked_entries' => $inserted_count,
                'calendar_ids'    => $target_cals,
                'dates'           => $clean_dates,
                'slot'            => $normalized_slot,
            );
        }

        // =========================================================
        // Internal Helpers
        // =========================================================

        private function get_writable_calendar_ids() {
            global $wpdb;
            $table = $wpdb->prefix . $this->plugin->table_items;
            $ids   = $wpdb->get_col( "SELECT id FROM {$table} ORDER BY id ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $out   = array();
            if ( is_array( $ids ) ) {
                foreach ( $ids as $id ) {
                    $id = intval( $id );
                    if ( $this->plugin->check_current_user_access_settings( $id ) ) {
                        $out[] = $id;
                    }
                }
            }
            return $out;
        }

        private function get_accessible_calendar_ids() {
            global $wpdb;
            $table = $wpdb->prefix . $this->plugin->table_items;
            $ids   = $wpdb->get_col( "SELECT id FROM {$table} ORDER BY id ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $out   = array();
            if ( is_array( $ids ) ) {
                foreach ( $ids as $id ) {
                    $id = intval( $id );
                    if ( $this->plugin->check_current_user_access( $id ) ) {
                        $out[] = $id;
                    }
                }
            }
            return $out;
        }

        private function extract_fapp_field( $raw_structure ) {
            if ( empty( $raw_structure ) ) {
                return null;
            }
            $decoded = json_decode( $this->plugin->cleanJSON( $raw_structure ) );
            if ( ! is_array( $decoded ) || empty( $decoded[0] ) || ! is_array( $decoded[0] ) ) {
                return null;
            }
            foreach ( $decoded[0] as $field ) {
                if ( is_object( $field ) && isset( $field->ftype ) && 'fapp' === $field->ftype ) {
                    return $field;
                }
            }
            return null;
        }

        private function resolve_open_hours_rules_list( $fapp, $oh_index = 0 ) {
            if ( isset( $fapp->allOH[ $oh_index ]->openhours ) && is_array( $fapp->allOH[ $oh_index ]->openhours ) ) {
                return $fapp->allOH[ $oh_index ]->openhours;
            }
            if ( isset( $fapp->openhours[0]->openhours ) && is_array( $fapp->openhours[0]->openhours ) ) {
                return $fapp->openhours[0]->openhours;
            }
            if ( isset( $fapp->openhours ) && is_array( $fapp->openhours ) ) {
                return $fapp->openhours;
            }
            return array();
        }

        private function collect_occupied_intervals( $cal_id, $start_date, $end_date ) {
            global $wpdb;
            $table = $wpdb->prefix . $this->plugin->table_messages;
            $rows  = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT notifyto, posted_data FROM {$table} WHERE formid = %d ORDER BY id DESC LIMIT 1500",
                    $cal_id
                )
            );

            $map = array();
            if ( ! is_array( $rows ) ) {
                return $map;
            }

            foreach ( $rows as $row ) {
                $posted = @unserialize( $row->posted_data );
                if ( ! is_array( $posted ) || empty( $posted['apps'] ) || ! is_array( $posted['apps'] ) ) {
                    continue;
                }
                $is_admin_blk = ( $row->notifyto === $this->plugin->blocked_by_admin_indicator );

                foreach ( $posted['apps'] as $app ) {
                    $app_date = isset( $app['date'] ) ? (string) $app['date'] : '';
                    if ( '' === $app_date || $app_date < $start_date || $app_date > $end_date ) {
                        continue;
                    }
                    $status = isset( $app['cancelled'] ) ? trim( (string) $app['cancelled'] ) : '';
                    if ( '' !== $status && 'Pending' !== $status && 'Attended' !== $status ) {
                        continue;
                    }

                    $slot_str = isset( $app['slot'] ) ? trim( (string) $app['slot'] ) : '';
                    if ( ! preg_match( '/^(\d{1,2}):(\d{2})\s*[\/-]\s*(\d{1,2}):(\d{2})$/', $slot_str, $m ) ) {
                        continue;
                    }
                    $s_min = intval( $m[1] ) * 60 + intval( $m[2] );
                    $e_min = intval( $m[3] ) * 60 + intval( $m[4] );
                    if ( $e_min <= $s_min ) {
                        continue;
                    }

                    if ( ! isset( $map[ $app_date ] ) ) {
                        $map[ $app_date ] = array();
                    }
                    $map[ $app_date ][] = array(
                        'start'          => $s_min,
                        'end'            => $e_min,
                        'service'        => isset( $app['service'] ) ? (string) $app['service'] : '',
                        'quant'          => isset( $app['quant'] ) ? max( 1, intval( $app['quant'] ) ) : 1,
                        'is_admin_block' => $is_admin_blk || ( isset( $app['serviceindex'] ) && intval( $app['serviceindex'] ) === -1 ),
                    );
                }
            }
            return $map;
        }

        private function is_valid_iso_date( $str ) {
            if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $str, $m ) ) {
                return false;
            }
            return checkdate( intval( $m[2] ), intval( $m[3] ), intval( $m[1] ) );
        }

        private function parse_bound( $spec, $date_format, $now_ts ) {
            $spec = trim( (string) $spec );
            if ( '' === $spec ) {
                return null;
            }
            $today_ts = strtotime( gmdate( 'Y-m-d', $now_ts ) . ' 00:00:00 UTC' );

            if ( preg_match( '/^[+-]?\d+$/', $spec ) ) {
                return array(
                    'type' => 'date',
                    'date' => gmdate( 'Y-m-d', $today_ts + ( intval( $spec ) * 86400 ) ),
                );
            }
            if ( preg_match( '/^([+-]?\d+)\s*h$/i', $spec, $m ) ) {
                return array(
                    'type' => 'timestamp',
                    'ts'   => $now_ts + ( intval( $m[1] ) * 3600 ),
                );
            }
            if ( preg_match_all( '/([+-]?\d+)\s*([dwmy])/i', $spec, $matches, PREG_SET_ORDER ) ) {
                $cleaned = trim( preg_replace( '/([+-]?\d+)\s*([dwmy])/i', '', $spec ) );
                if ( '' === $cleaned ) {
                    $dt = new DateTime( '@' . $today_ts );
                    $dt->setTimezone( new DateTimeZone( 'UTC' ) );
                    $units = array( 'd' => 'days', 'w' => 'weeks', 'm' => 'months', 'y' => 'years' );
                    foreach ( $matches as $part ) {
                        $val = intval( $part[1] );
                        $dt->modify( ( $val >= 0 ? '+' : '' ) . $val . ' ' . $units[ strtolower( $part[2] ) ] );
                    }
                    return array(
                        'type' => 'date',
                        'date' => $dt->format( 'Y-m-d' ),
                    );
                }
            }
            $fixed = $this->parse_date_string( $spec, $date_format );
            if ( false !== $fixed ) {
                return array( 'type' => 'date', 'date' => $fixed );
            }
            return null;
        }

        private function is_invalid_date( $iso_date, $invalid_str ) {
            $entries = explode( ',', (string) $invalid_str );
            foreach ( $entries as $entry ) {
                $entry = trim( $entry );
                if ( '' === $entry ) {
                    continue;
                }
                if ( strpos( $entry, '-' ) !== false && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $entry ) ) {
                    $parts = explode( '-', $entry, 2 );
                    $d1    = $this->parse_date_string( $parts[0], 'mm/dd/yy' );
                    $d2    = $this->parse_date_string( $parts[1], 'mm/dd/yy' );
                    if ( $d1 && $d2 && $iso_date >= $d1 && $iso_date <= $d2 ) {
                        return true;
                    }
                } else {
                    $d = $this->parse_date_string( $entry, 'mm/dd/yy' );
                    if ( $d && $iso_date === $d ) {
                        return true;
                    }
                }
            }
            return false;
        }

        private function parse_date_string( $raw, $date_format = 'mm/dd/yy' ) {
            $raw = trim( (string) $raw );
            if ( '' === $raw ) {
                return false;
            }
            if ( $this->is_valid_iso_date( $raw ) ) {
                return $raw;
            }
            if ( preg_match( '/^(\d{1,2})[\/\.\-](\d{1,2})[\/\.\-](\d{4})$/', $raw, $m ) ) {
                $is_dmy = ( strpos( strtolower( (string) $date_format ), 'dd/mm' ) === 0 || strpos( strtolower( (string) $date_format ), 'dd.mm' ) === 0 || strpos( strtolower( (string) $date_format ), 'dd-mm' ) === 0 );
                $month  = $is_dmy ? intval( $m[2] ) : intval( $m[1] );
                $day    = $is_dmy ? intval( $m[1] ) : intval( $m[2] );
                $year   = intval( $m[3] );
                if ( checkdate( $month, $day, $year ) ) {
                    return sprintf( '%04d-%02d-%02d', $year, $month, $day );
                }
            }
            return false;
        }
    }
}
