<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
    echo esc_html__( 'Direct access not allowed.', 'appointment-hour-booking' );
    exit;
}

if ( ! class_exists( 'CP_AppBooking_MCP_Abilities' ) ) {
    @include_once dirname( __FILE__ ) . '/cp-mcp-abilities.inc.php';
}

$mcp_saved_notice = false;
if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['cpappb_mcp_save'] ) ) {
    $submitted_nonce = isset( $_POST['cpappb_mcp_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['cpappb_mcp_nonce'] ) ) : '';
    if ( wp_verify_nonce( $submitted_nonce, 'cpappb_mcp_settings_action' ) ) {
        CP_AppBooking_MCP_Abilities::save_settings(
            array(
                'enabled'      => isset( $_POST['mcp_enabled'] ) ? 1 : 0,
                'allow_write'  => isset( $_POST['mcp_allow_write'] ) ? 1 : 0,
                'respect_gdpr' => isset( $_POST['mcp_respect_gdpr'] ) ? 1 : 0,
            )
        );
        $mcp_saved_notice = true;
    }
}

$mcp_settings         = CP_AppBooking_MCP_Abilities::get_settings();
$mcp_api_available    = CP_AppBooking_MCP_Abilities::is_abilities_api_available();
$mcp_adapter_active   = CP_AppBooking_MCP_Abilities::is_mcp_adapter_available();
$mcp_gdpr_mode        = CP_AppBooking_MCP_Abilities::get_gdpr_ai_mode();
$mcp_blocked_by_gdpr  = CP_AppBooking_MCP_Abilities::is_blocked_by_gdpr();
$mcp_free_abilities   = CP_AppBooking_MCP_Abilities::get_free_abilities_catalog();
$mcp_pro_abilities    = CP_AppBooking_MCP_Abilities::get_pro_abilities_catalog();
$mcp_wp_version       = get_bloginfo( 'version' );
$mcp_rest_url         = rest_url( 'wp-abilities/v1/abilities' );
$mcp_settings_gdpr_url = admin_url( 'admin.php?page=' . $this->menu_parameter . '_settings&gotab=gdprarea' );
$mcp_list_url          = admin_url( 'admin.php?page=' . $this->menu_parameter );
$mcp_upgrade_url       = $this->plugin_download_URL;
$mcp_wp_path           = rtrim( ABSPATH, '/\\' );

$mcp_json_snippet = wp_json_encode(
    array(
        'mcpServers' => array(
            'wordpress-bookings' => array(
                'command' => 'wp',
                'args'    => array(
                    '--path=' . $mcp_wp_path,
                    'mcp-adapter',
                    'serve',
                    '--server=mcp-adapter-default-server',
                    '--user=' . wp_get_current_user()->user_login,
                ),
            ),
        ),
    ),
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
);
?>
<div class="wrap ahb-admin-wrap ahb-mcp-wrap">

    <div class="ahb-header">
        <div class="ahb-header-main">
            <h1>
                <span><?php esc_html_e( 'AI & MCP Abilities', 'appointment-hour-booking' ); ?></span>
                <span class="ahb-pill is-approved"><?php esc_html_e( 'WordPress Abilities API', 'appointment-hour-booking' ); ?></span>
            </h1>
            <p class="ahb-header-subtitle"><?php esc_html_e( 'Expose structured booking calendars, availability lookups, and appointment actions to AI assistants (Claude Desktop, Cursor, ChatGPT, and MCP-compatible agents) using the native WordPress 6.9+ Abilities API.', 'appointment-hour-booking' ); ?></p>
        </div>
        <div class="ahb-header-actions">
            <a href="<?php echo esc_url( $mcp_list_url ); ?>" class="ahb-return-link">&larr; <?php esc_html_e( 'Return to Calendars List', 'appointment-hour-booking' ); ?></a>
        </div>
    </div>
    <hr class="wp-header-end">

    <?php if ( $mcp_saved_notice ) : ?>
        <div class="ahb-callout is-success" role="status">
            <p><strong><?php esc_html_e( 'AI & MCP settings saved.', 'appointment-hour-booking' ); ?></strong> <?php esc_html_e( 'Ability registrations have been updated for all subsequent REST and MCP requests.', 'appointment-hour-booking' ); ?></p>
        </div>
    <?php endif; ?>

    <!-- Environment Status Strip -->
    <div class="ahb-mcp-status-grid">
        <div class="ahb-mcp-status-card">
            <div class="ahb-mcp-status-head">
                <span class="dashicons dashicons-superhero-alt" aria-hidden="true"></span>
                <strong><?php esc_html_e( 'WordPress Abilities API', 'appointment-hour-booking' ); ?></strong>
            </div>
            <?php if ( $mcp_api_available ) : ?>
                <span class="ahb-pill is-approved"><?php esc_html_e( 'Active', 'appointment-hour-booking' ); ?></span>
                <p class="ahb-help-text"><?php echo esc_html( sprintf( __( 'Running WordPress %s with native Abilities API support.', 'appointment-hour-booking' ), $mcp_wp_version ) ); ?></p>
            <?php else : ?>
                <span class="ahb-pill is-pending"><?php esc_html_e( 'Requires WP 6.9+', 'appointment-hour-booking' ); ?></span>
                <p class="ahb-help-text"><?php echo esc_html( sprintf( __( 'Current WordPress version is %s. Upgrade to WordPress 6.9 or newer (or install the Abilities API package) to activate ability registration.', 'appointment-hour-booking' ), $mcp_wp_version ) ); ?></p>
            <?php endif; ?>
        </div>

        <div class="ahb-mcp-status-card">
            <div class="ahb-mcp-status-head">
                <span class="dashicons dashicons-rest-api" aria-hidden="true"></span>
                <strong><?php esc_html_e( 'WordPress MCP Adapter', 'appointment-hour-booking' ); ?></strong>
            </div>
            <?php if ( $mcp_adapter_active ) : ?>
                <span class="ahb-pill is-approved"><?php esc_html_e( 'Detected', 'appointment-hour-booking' ); ?></span>
                <p class="ahb-help-text"><?php esc_html_e( 'Enabled abilities are automatically exposed as MCP tools on the default MCP server.', 'appointment-hour-booking' ); ?></p>
            <?php else : ?>
                <span class="ahb-pill"><?php esc_html_e( 'Optional Plugin', 'appointment-hour-booking' ); ?></span>
                <p class="ahb-help-text"><?php esc_html_e( 'Install the official WordPress MCP Adapter plugin to connect Claude Desktop, Cursor, or other MCP clients.', 'appointment-hour-booking' ); ?></p>
            <?php endif; ?>
        </div>

        <div class="ahb-mcp-status-card">
            <div class="ahb-mcp-status-head">
                <span class="dashicons dashicons-privacy" aria-hidden="true"></span>
                <strong><?php esc_html_e( 'GDPR AI Privacy Guard', 'appointment-hour-booking' ); ?></strong>
            </div>
            <?php if ( $mcp_blocked_by_gdpr ) : ?>
                <span class="ahb-pill is-cancelled"><?php esc_html_e( 'Blocking AI Access', 'appointment-hour-booking' ); ?></span>
                <p class="ahb-help-text"><?php esc_html_e( 'AI transmission is set to "Block" in GDPR & Privacy settings, so MCP abilities are currently paused.', 'appointment-hour-booking' ); ?> <a href="<?php echo esc_url( $mcp_settings_gdpr_url ); ?>"><?php esc_html_e( 'GDPR Settings', 'appointment-hour-booking' ); ?></a></p>
            <?php elseif ( CP_AppBooking_MCP_Abilities::should_redact_pii() ) : ?>
                <span class="ahb-pill is-approved"><?php esc_html_e( 'PII Redaction Active', 'appointment-hour-booking' ); ?></span>
                <p class="ahb-help-text"><?php esc_html_e( 'Customer emails, phone numbers, and IPs are automatically redacted in booking queries.', 'appointment-hour-booking' ); ?> <a href="<?php echo esc_url( $mcp_settings_gdpr_url ); ?>"><?php esc_html_e( 'GDPR Settings', 'appointment-hour-booking' ); ?></a></p>
            <?php else : ?>
                <span class="ahb-pill"><?php echo esc_html( ucfirst( $mcp_gdpr_mode ) ); ?></span>
                <p class="ahb-help-text"><?php esc_html_e( 'Every ability strictly enforces authenticated WordPress user capabilities per calendar.', 'appointment-hour-booking' ); ?> <a href="<?php echo esc_url( $mcp_settings_gdpr_url ); ?>"><?php esc_html_e( 'GDPR Settings', 'appointment-hour-booking' ); ?></a></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Configuration Card -->
    <form method="post" action="">
        <?php wp_nonce_field( 'cpappb_mcp_settings_action', 'cpappb_mcp_nonce' ); ?>
        <input type="hidden" name="cpappb_mcp_save" value="1" />

        <div class="ahb-card">
            <div class="ahb-card-header">
                <h2><?php esc_html_e( 'Access & Safety Controls', 'appointment-hour-booking' ); ?></h2>
            </div>
            <div class="ahb-card-body">
                <div class="ahb-mcp-toggle-list">
                    <label class="ahb-mcp-toggle-row">
                        <span class="ahb-mcp-toggle-info">
                            <strong><?php esc_html_e( 'Enable AI / MCP Abilities', 'appointment-hour-booking' ); ?></strong>
                            <span class="ahb-help-text"><?php esc_html_e( 'Registers Appointment Hour Booking read-only abilities with WordPress 6.9+ and exposes them to the REST Abilities API and WordPress MCP Adapter for authenticated users.', 'appointment-hour-booking' ); ?></span>
                        </span>
                        <span class="ahb-toggle-switch">
                            <input type="checkbox" name="mcp_enabled" value="1" <?php checked( '1', $mcp_settings['enabled'] ); ?> />
                            <span class="ahb-toggle-slider"></span>
                        </span>
                    </label>

                    <label class="ahb-mcp-toggle-row">
                        <span class="ahb-mcp-toggle-info">
                            <strong>
                                <?php esc_html_e( 'Allow Write Abilities (Update Status & Block Time Ranges)', 'appointment-hour-booking' ); ?>
                                <span class="ahb-pill is-pending" style="margin-left:6px;"><?php esc_html_e( 'Opt-in', 'appointment-hour-booking' ); ?></span>
                            </strong>
                            <span class="ahb-help-text"><?php esc_html_e( 'Disabled by default for safety. Turn on to allow authenticated AI agents to update booking statuses and block calendar time ranges.', 'appointment-hour-booking' ); ?></span>
                        </span>
                        <span class="ahb-toggle-switch">
                            <input type="checkbox" name="mcp_allow_write" value="1" <?php checked( '1', $mcp_settings['allow_write'] ); ?> />
                            <span class="ahb-toggle-slider"></span>
                        </span>
                    </label>

                    <label class="ahb-mcp-toggle-row">
                        <span class="ahb-mcp-toggle-info">
                            <strong><?php esc_html_e( 'Respect GDPR AI Privacy Mode', 'appointment-hour-booking' ); ?></strong>
                            <span class="ahb-help-text"><?php esc_html_e( 'Automatically redacts customer emails and personal data in list-bookings responses when GDPR AI mode is set to "Redact", and pauses abilities if set to "Block".', 'appointment-hour-booking' ); ?></span>
                        </span>
                        <span class="ahb-toggle-switch">
                            <input type="checkbox" name="mcp_respect_gdpr" value="1" <?php checked( '1', $mcp_settings['respect_gdpr'] ); ?> />
                            <span class="ahb-toggle-slider"></span>
                        </span>
                    </label>
                </div>
            </div>
            <div class="ahb-card-footer">
                <span class="ahb-help-text"><?php esc_html_e( 'Authentication always uses standard WordPress permissions (Application Passwords, Cookies, or WP-CLI).', 'appointment-hour-booking' ); ?></span>
                <button type="submit" class="button button-primary"><?php esc_html_e( 'Save AI & MCP Settings', 'appointment-hour-booking' ); ?></button>
            </div>
        </div>
    </form>

    <!-- Included Free Abilities Card -->
    <div class="ahb-card">
        <div class="ahb-card-header">
            <h2><?php esc_html_e( 'Included AI / MCP Abilities (Free Version)', 'appointment-hour-booking' ); ?></h2>
            <span class="ahb-pill"><?php echo esc_html( sprintf( __( '%d abilities', 'appointment-hour-booking' ), count( $mcp_free_abilities ) ) ); ?></span>
        </div>
        <div class="ahb-card-body" style="padding:0;">
            <div class="ahb-table-responsive">
                <table class="wp-list-table widefat fixed striped ahb-table">
                    <thead>
                        <tr>
                            <th style="width:270px;"><?php esc_html_e( 'Ability ID', 'appointment-hour-booking' ); ?></th>
                            <th style="width:105px;"><?php esc_html_e( 'Access', 'appointment-hour-booking' ); ?></th>
                            <th style="width:130px;"><?php esc_html_e( 'Status', 'appointment-hour-booking' ); ?></th>
                            <th><?php esc_html_e( 'Description', 'appointment-hour-booking' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $mcp_free_abilities as $ab ) :
                            $is_write = ( 'write' === $ab['mode'] );
                            if ( ! $mcp_api_available ) {
                                $st_text  = __( 'Requires WP 6.9+', 'appointment-hour-booking' );
                                $st_class = 'is-pending';
                            } elseif ( $mcp_blocked_by_gdpr ) {
                                $st_text  = __( 'GDPR Blocked', 'appointment-hour-booking' );
                                $st_class = 'is-cancelled';
                            } elseif ( '1' !== $mcp_settings['enabled'] ) {
                                $st_text  = __( 'Disabled', 'appointment-hour-booking' );
                                $st_class = '';
                            } elseif ( $is_write && '1' !== $mcp_settings['allow_write'] ) {
                                $st_text  = __( 'Write Off', 'appointment-hour-booking' );
                                $st_class = '';
                            } else {
                                $st_text  = __( 'Active', 'appointment-hour-booking' );
                                $st_class = 'is-approved';
                            }
                        ?>
                            <tr>
                                <td>
                                    <code class="ahb-mcp-ability-id"><?php echo esc_html( $ab['id'] ); ?></code>
                                    <div class="ahb-mcp-ability-label"><?php echo esc_html( $ab['label'] ); ?></div>
                                </td>
                                <td>
                                    <span class="ahb-pill <?php echo $is_write ? 'is-pending' : 'is-approved'; ?>">
                                        <?php echo $is_write ? esc_html__( 'Write', 'appointment-hour-booking' ) : esc_html__( 'Read-only', 'appointment-hour-booking' ); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="ahb-pill <?php echo esc_attr( $st_class ); ?>"><?php echo esc_html( $st_text ); ?></span>
                                </td>
                                <td><?php echo esc_html( $ab['description'] ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Commercial / Pro Additional Abilities Showcase -->
    <div class="ahb-card ahb-mcp-pro-card">
        <div class="ahb-card-header ahb-mcp-pro-header">
            <div class="ahb-mcp-pro-title-wrap">
                <span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
                <div>
                    <h2><?php esc_html_e( 'Additional AI / MCP Abilities in Commercial Versions', 'appointment-hour-booking' ); ?></h2>
                    <p class="ahb-help-text" style="margin:2px 0 0 0;"><?php esc_html_e( 'Need AI agents to create & reschedule bookings, process Stripe refunds, manage services/schedules, or work with coupons and add-ons? Commercial versions expand the same MCP namespace with full booking automation.', 'appointment-hour-booking' ); ?></p>
                </div>
            </div>
            <a href="<?php echo esc_url( $mcp_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
                <?php esc_html_e( 'View Commercial Versions', 'appointment-hour-booking' ); ?> &rarr;
            </a>
        </div>
        <div class="ahb-card-body">
            <div class="ahb-mcp-pro-grid">
                <?php foreach ( $mcp_pro_abilities as $pab ) : ?>
                    <div class="ahb-mcp-pro-item">
                        <div class="ahb-mcp-pro-item-top">
                            <code class="ahb-mcp-ability-id"><?php echo esc_html( $pab['id'] ); ?></code>
                            <span class="ahb-pill is-pro"><?php esc_html_e( 'Pro', 'appointment-hour-booking' ); ?></span>
                        </div>
                        <strong><?php echo esc_html( $pab['label'] ); ?></strong>
                        <p class="ahb-help-text"><?php echo esc_html( $pab['description'] ); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Quick Connect Guide -->
    <div class="ahb-card">
        <div class="ahb-card-header">
            <h2><?php esc_html_e( 'Quick Connect Guide (REST & MCP Clients)', 'appointment-hour-booking' ); ?></h2>
        </div>
        <div class="ahb-card-body">
            <div class="ahb-mcp-connect-grid">
                <div>
                    <label class="ahb-qs-sublabel"><?php esc_html_e( 'WordPress Abilities REST Endpoint', 'appointment-hour-booking' ); ?></label>
                    <div class="ahb-pw-shortcode-row">
                        <div class="ahb-pw-shortcode-box" id="ahb_mcp_rest_url"><?php echo esc_html( $mcp_rest_url ); ?></div>
                        <button type="button" class="button ahb-mcp-copy-btn" data-copy-target="ahb_mcp_rest_url"><?php esc_html_e( 'Copy URL', 'appointment-hour-booking' ); ?></button>
                    </div>
                    <p class="ahb-help-text" style="margin-top:8px;"><?php esc_html_e( 'Authenticate external REST calls with WordPress Application Passwords (Users → Profile → Application Passwords).', 'appointment-hour-booking' ); ?></p>
                </div>

                <div>
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                        <label class="ahb-qs-sublabel" style="margin:0;"><?php esc_html_e( 'Claude Desktop / Cursor MCP Config (WP-CLI)', 'appointment-hour-booking' ); ?></label>
                        <button type="button" class="button button-small ahb-mcp-copy-btn" data-copy-target="ahb_mcp_json_box"><?php esc_html_e( 'Copy JSON', 'appointment-hour-booking' ); ?></button>
                    </div>
                    <pre class="ahb-mcp-code-block" id="ahb_mcp_json_box"><?php echo esc_html( $mcp_json_snippet ); ?></pre>
                </div>
            </div>
        </div>
    </div>

</div>

<script type="text/javascript">
jQuery(function($) {
    $('.ahb-mcp-copy-btn').on('click', function() {
        var $btn = $(this);
        var targetId = $btn.attr('data-copy-target');
        var el = document.getElementById(targetId);
        if (!el) return;
        var text = el.textContent || el.innerText || '';
        var orig = $btn.text();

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
});
</script>
