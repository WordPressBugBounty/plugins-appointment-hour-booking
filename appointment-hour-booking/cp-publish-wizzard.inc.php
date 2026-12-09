<?php
if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
	echo esc_html__( 'Direct access not allowed.', 'appointment-hour-booking' );
	exit;
}

$ahb_form_rows = $wpdb->get_results( "SELECT id, form_name FROM {$wpdb->prefix}cpappbk_forms ORDER BY form_name" );
$ahb_forms     = array();
if ( is_array( $ahb_form_rows ) ) {
	foreach ( $ahb_form_rows as $row ) {
		$ahb_forms[] = array(
			'value' => intval( $row->id ),
			'label' => $row->form_name,
		);
	}
}

$ahb_selected_id = intval( $this->item );
if ( $ahb_selected_id <= 0 && ! empty( $ahb_forms ) ) {
	$ahb_selected_id = intval( $ahb_forms[0]['value'] );
}

$ahb_can_publish_pages = current_user_can( 'publish_pages' );
$ahb_can_publish_posts = current_user_can( 'publish_posts' );
$ahb_wizard_submitted  = ( $this->get_param( 'cp_apphourbooking_do_action_loaded' ) === 'wizard' );
$ahb_res               = is_array( $this->wizard_result ) ? $this->wizard_result : array();
$ahb_list_url          = admin_url( 'admin.php?page=' . $this->menu_parameter );
$ahb_wizard_url        = admin_url( 'admin.php?page=' . $this->menu_parameter . '&pwizard=1' );
$ahb_widgets_url       = admin_url( 'widgets.php' );
$ahb_upgrade_url       = $this->plugin_download_URL;

$ahb_existing_pages = get_pages( array(
	'post_status' => array( 'publish', 'draft', 'private' ),
	'sort_column' => 'post_title',
	'sort_order'  => 'ASC',
) );

$ahb_existing_posts = get_posts( array(
	'numberposts' => 200,
	'post_status' => array( 'publish', 'draft', 'private' ),
	'orderby'     => 'title',
	'order'       => 'ASC',
) );
?>

<style type="text/css">
.ahb-pw-wrap {
	max-width: 860px;
	margin: 20px 20px 30px 0;
	font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
	color: #1d2327;
}
.ahb-pw-header {
	display: flex;
	align-items: center;
	justify-content: space-between;
	flex-wrap: wrap;
	gap: 12px;
	margin-bottom: 18px;
}
.ahb-pw-header h1 {
	margin: 0;
	padding: 0;
	font-size: 23px;
	font-weight: 600;
	line-height: 1.3;
}
.ahb-pw-header p {
	margin: 4px 0 0;
	color: #50575e;
	font-size: 13px;
}
.ahb-pw-back {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	text-decoration: none;
	font-size: 13px;
	font-weight: 500;
	color: #2271b1;
	padding: 6px 12px;
	border: 1px solid #c3c4c7;
	border-radius: 4px;
	background: #ffffff;
}
.ahb-pw-back:hover {
	background: #f6f7f7;
	color: #135e96;
}
.ahb-pw-card {
	background: #ffffff;
	border: 1px solid #dcdcde;
	border-radius: 8px;
	box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
	margin-bottom: 20px;
	overflow: hidden;
}
.ahb-pw-card-body {
	padding: 24px;
}
.ahb-pw-card-footer {
	display: flex;
	align-items: center;
	justify-content: space-between;
	flex-wrap: wrap;
	gap: 12px;
	padding: 16px 24px;
	background: #f6f7f7;
	border-top: 1px solid #e2e4e7;
}
.ahb-pw-field {
	margin-bottom: 22px;
}
.ahb-pw-field:last-child {
	margin-bottom: 0;
}
.ahb-pw-label {
	display: block;
	font-size: 14px;
	font-weight: 600;
	color: #1d2327;
	margin-bottom: 8px;
}
.ahb-pw-help {
	margin: 6px 0 0;
	font-size: 12px;
	color: #646970;
}
.ahb-pw-select,
.ahb-pw-input {
	width: 100%;
	max-width: 100%;
	min-height: 38px;
	padding: 6px 12px;
	font-size: 14px;
	border: 1px solid #8c8f94;
	border-radius: 5px;
	background: #ffffff;
	color: #1d2327;
	box-sizing: border-box;
}
.ahb-pw-select:focus,
.ahb-pw-input:focus {
	border-color: #2271b1;
	box-shadow: 0 0 0 1px #2271b1;
	outline: none;
}
.ahb-pw-dest-grid {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
	gap: 10px;
}
.ahb-pw-choice-card {
	position: relative;
	display: flex;
	flex-direction: column;
	gap: 4px;
	padding: 13px 14px;
	border: 1.5px solid #dcdcde;
	border-radius: 7px;
	background: #ffffff;
	cursor: pointer;
	transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
	user-select: none;
}
.ahb-pw-choice-card:hover {
	border-color: #8c8f94;
	background: #fafafa;
}
.ahb-pw-choice-card.is-selected {
	border-color: #2271b1;
	background: #f0f6fc;
	box-shadow: 0 0 0 1px #2271b1;
}
.ahb-pw-choice-card.is-disabled {
	opacity: 0.55;
	cursor: not-allowed;
}
.ahb-pw-choice-card input[type="radio"] {
	position: absolute;
	opacity: 0;
	pointer-events: none;
}
.ahb-pw-choice-title {
	display: flex;
	align-items: center;
	gap: 7px;
	font-size: 13px;
	font-weight: 600;
	color: #1d2327;
	flex-wrap: wrap;
}
.ahb-pw-choice-desc {
	font-size: 12px;
	color: #50575e;
	line-height: 1.35;
}
.ahb-pw-pro-tag {
	display: inline-block;
	padding: 1px 6px;
	font-size: 10px;
	font-weight: 700;
	text-transform: uppercase;
	letter-spacing: 0.03em;
	border-radius: 999px;
	background: #f0f0f1;
	color: #50575e;
}
.ahb-pw-choice-grid-2 {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
	gap: 10px;
}
.ahb-pw-subpanel {
	margin-top: 18px;
	padding: 18px 20px;
	background: #f9fafb;
	border: 1px solid #e2e4e7;
	border-radius: 7px;
}
.ahb-pw-hidden {
	display: none !important;
}
.ahb-pw-btn-primary {
	display: inline-flex !important;
	align-items: center;
	gap: 6px;
	min-height: 38px !important;
	padding: 0 18px !important;
	font-size: 14px !important;
	font-weight: 600 !important;
	border-radius: 5px !important;
}
.ahb-pw-btn-secondary {
	display: inline-flex !important;
	align-items: center;
	gap: 6px;
	min-height: 38px !important;
	padding: 0 15px !important;
	font-size: 13px !important;
	font-weight: 500 !important;
	border-radius: 5px !important;
}
.ahb-pw-shortcode-row {
	display: flex;
	align-items: stretch;
	gap: 8px;
	flex-wrap: wrap;
}
.ahb-pw-shortcode-box {
	flex: 1 1 260px;
	padding: 10px 14px;
	background: #f6f7f7;
	border: 1px dashed #8c8f94;
	border-radius: 5px;
	font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
	font-size: 13px;
	font-weight: 600;
	color: #1d2327;
	display: flex;
	align-items: center;
	word-break: break-all;
}
.ahb-pw-result-banner {
	display: flex;
	align-items: flex-start;
	gap: 14px;
	padding: 20px 24px;
	border-bottom: 1px solid #e2e4e7;
}
.ahb-pw-result-banner.is-success {
	background: #edfaef;
}
.ahb-pw-result-banner.is-info {
	background: #f0f6fc;
}
.ahb-pw-result-banner.is-error {
	background: #fcf0f1;
}
.ahb-pw-result-banner h2 {
	margin: 0 0 4px;
	font-size: 18px;
	font-weight: 600;
	color: #1d2327;
}
.ahb-pw-result-banner p {
	margin: 0;
	font-size: 13px;
	color: #3c434a;
}
.ahb-pw-meta-pills {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
	margin: 14px 0 18px;
}
.ahb-pw-pill {
	display: inline-flex;
	align-items: center;
	gap: 5px;
	padding: 4px 10px;
	border-radius: 999px;
	font-size: 12px;
	font-weight: 600;
	background: #f0f0f1;
	color: #2c3338;
}
.ahb-pw-pill.is-published {
	background: #d7f5dc;
	color: #155724;
}
.ahb-pw-pill.is-draft {
	background: #fcf3cf;
	color: #7d5a00;
}
.ahb-pw-actions {
	display: flex;
	flex-wrap: wrap;
	gap: 10px;
	margin-top: 16px;
}
.ahb-pw-manual-header {
	padding: 14px 24px;
	background: #f6f7f7;
	border-bottom: 1px solid #e2e4e7;
	font-size: 14px;
	font-weight: 600;
	color: #1d2327;
}
.ahb-pw-tips {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
	gap: 12px;
	margin-top: 16px;
}
.ahb-pw-tip {
	padding: 12px 14px;
	border: 1px solid #e2e4e7;
	border-radius: 6px;
	background: #fafafa;
	font-size: 12px;
	color: #50575e;
	line-height: 1.45;
}
.ahb-pw-tip strong {
	display: block;
	color: #1d2327;
	margin-bottom: 4px;
	font-size: 13px;
}
.ahb-pw-pos-preview {
	display: flex;
	flex-direction: column;
	gap: 3px;
	margin-top: 6px;
	padding: 6px 8px;
	border-radius: 4px;
	background: #ffffff;
	border: 1px solid #dcdcde;
}
.ahb-pw-pos-bar {
	height: 6px;
	border-radius: 2px;
	background: #dcdcde;
}
.ahb-pw-pos-bar.is-form {
	height: 10px;
	background: #2271b1;
}
</style>

<div class="ahb-pw-wrap">
	<div class="ahb-pw-header">
		<div>
			<h1><?php esc_html_e( 'Publish Appointment Hour Booking Form', 'appointment-hour-booking' ); ?></h1>
			<p><?php esc_html_e( 'Create a new booking page, insert the calendar into an existing page or post, or copy the shortcode.', 'appointment-hour-booking' ); ?></p>
		</div>
		<a href="<?php echo esc_url( $ahb_list_url ); ?>" class="ahb-pw-back">
			&larr; <?php esc_html_e( 'Return to calendars list', 'appointment-hour-booking' ); ?>
		</a>
	</div>

<?php if ( $ahb_wizard_submitted ) : ?>
	<?php
	$ahb_ok         = ! empty( $ahb_res['success'] ) && ! empty( $ahb_res['url'] );
	$ahb_action     = isset( $ahb_res['action'] ) ? $ahb_res['action'] : '';
	$ahb_embed_type = isset( $ahb_res['embed_type'] ) ? $ahb_res['embed_type'] : 'shortcode';
	$ahb_status     = isset( $ahb_res['post_status'] ) ? $ahb_res['post_status'] : '';
	$ahb_post_type  = isset( $ahb_res['post_type'] ) ? $ahb_res['post_type'] : 'page';
	$ahb_position   = isset( $ahb_res['position'] ) ? $ahb_res['position'] : 'top';
	$ahb_result_url = ! empty( $ahb_res['url'] ) ? $ahb_res['url'] : $this->postURL;
	$ahb_edit_url   = ! empty( $ahb_res['edit_url'] ) ? $ahb_res['edit_url'] : '';
	$ahb_post_title = ! empty( $ahb_res['post_title'] ) ? $ahb_res['post_title'] : __( 'Booking Form', 'appointment-hour-booking' );
	$ahb_banner_cls = ! $ahb_ok ? 'is-error' : ( 'already_exists' === $ahb_action ? 'is-info' : 'is-success' );
	$ahb_cal_url    = admin_url( 'admin.php?page=' . $this->menu_parameter . '&cal=' . intval( $ahb_selected_id ) );
	?>
	<div class="ahb-pw-card">
		<div class="ahb-pw-result-banner <?php echo esc_attr( $ahb_banner_cls ); ?>">
			<?php if ( ! $ahb_ok ) : ?>
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63638" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:2px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
				<div>
					<h2><?php esc_html_e( 'Could not publish the booking form', 'appointment-hour-booking' ); ?></h2>
					<p><?php echo esc_html( ! empty( $ahb_res['error'] ) ? $ahb_res['error'] : __( 'Please check your selection and try again.', 'appointment-hour-booking' ) ); ?></p>
				</div>
			<?php elseif ( 'already_exists' === $ahb_action ) : ?>
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2271b1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:2px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
				<div>
					<h2><?php esc_html_e( 'Booking form is already on this page', 'appointment-hour-booking' ); ?></h2>
					<p><?php esc_html_e( 'No duplicate form was added because this booking form is already embedded in the selected content.', 'appointment-hour-booking' ); ?></p>
				</div>
			<?php else : ?>
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1e6e3e" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:2px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
				<div>
					<h2>
						<?php
						if ( 'created' === $ahb_action && 'draft' === $ahb_status ) {
							esc_html_e( 'Draft created successfully!', 'appointment-hour-booking' );
						} elseif ( 'updated' === $ahb_action ) {
							esc_html_e( 'Booking form added to your content!', 'appointment-hour-booking' );
						} else {
							esc_html_e( 'Booking form published successfully!', 'appointment-hour-booking' );
						}
						?>
					</h2>
					<p>
						<?php
						echo esc_html( $ahb_post_title );
						if ( ! empty( $ahb_result_url ) ) {
							echo ' &mdash; <a href="' . esc_url( $ahb_result_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $ahb_result_url ) . '</a>';
						}
						?>
					</p>
				</div>
			<?php endif; ?>
		</div>

		<div class="ahb-pw-card-body">
			<?php if ( $ahb_ok ) : ?>
				<div class="ahb-pw-meta-pills">
					<span class="ahb-pw-pill">
						<?php echo ( 'post' === $ahb_post_type ) ? esc_html__( 'Post', 'appointment-hour-booking' ) : esc_html__( 'Page', 'appointment-hour-booking' ); ?>
					</span>
					<?php if ( 'publish' === $ahb_status ) : ?>
						<span class="ahb-pw-pill is-published"><?php esc_html_e( 'Published (Live)', 'appointment-hour-booking' ); ?></span>
					<?php elseif ( 'draft' === $ahb_status ) : ?>
						<span class="ahb-pw-pill is-draft"><?php esc_html_e( 'Draft (Not Public Yet)', 'appointment-hour-booking' ); ?></span>
					<?php elseif ( ! empty( $ahb_status ) ) : ?>
						<span class="ahb-pw-pill"><?php echo esc_html( ucfirst( $ahb_status ) ); ?></span>
					<?php endif; ?>
					<?php if ( 'updated' === $ahb_action ) : ?>
						<span class="ahb-pw-pill">
							<?php
							echo ( 'bottom' === $ahb_position )
								? esc_html__( 'Inserted at Bottom / Footer', 'appointment-hour-booking' )
								: esc_html__( 'Inserted at Top', 'appointment-hour-booking' );
							?>
						</span>
					<?php endif; ?>
					<span class="ahb-pw-pill">
						<?php
						echo ( 'block' === $ahb_embed_type )
							? esc_html__( 'Block Editor Block', 'appointment-hour-booking' )
							: esc_html__( 'Shortcode', 'appointment-hour-booking' );
						?>
					</span>
				</div>

				<?php if ( 'draft' === $ahb_status ) : ?>
					<p style="margin:0 0 16px;color:#50575e;font-size:13px;">
						<?php esc_html_e( 'This item was saved as a draft so you can preview it first. Click "Edit in WordPress" whenever you are ready to publish it.', 'appointment-hour-booking' ); ?>
					</p>
				<?php endif; ?>

				<div class="ahb-pw-actions">
					<a class="button button-primary ahb-pw-btn-primary" href="<?php echo esc_url( $ahb_result_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php
						echo ( 'draft' === $ahb_status )
							? esc_html__( 'Preview Booking Form', 'appointment-hour-booking' )
							: esc_html__( 'View Published Booking Form', 'appointment-hour-booking' );
						?>
					</a>
					<?php if ( ! empty( $ahb_edit_url ) ) : ?>
						<a class="button button-secondary ahb-pw-btn-secondary" href="<?php echo esc_url( $ahb_edit_url ); ?>">
							<?php echo ( 'post' === $ahb_post_type ) ? esc_html__( 'Edit Post in WordPress', 'appointment-hour-booking' ) : esc_html__( 'Edit Page in WordPress', 'appointment-hour-booking' ); ?>
						</a>
					<?php endif; ?>
					<a class="button button-secondary ahb-pw-btn-secondary" href="<?php echo esc_url( $ahb_cal_url ); ?>">
						<?php esc_html_e( 'Edit Form Settings & Availability', 'appointment-hour-booking' ); ?>
					</a>
				</div>
			<?php else : ?>
				<div class="ahb-pw-actions">
					<a class="button button-primary ahb-pw-btn-primary" href="<?php echo esc_url( $ahb_wizard_url . '&cal=' . intval( $ahb_selected_id ) ); ?>">
						<?php esc_html_e( 'Try Again', 'appointment-hour-booking' ); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $ahb_ok ) : ?>
		<div class="ahb-pw-card-footer">
			<a href="<?php echo esc_url( $ahb_wizard_url . '&cal=' . intval( $ahb_selected_id ) ); ?>" style="text-decoration:none;font-weight:500;">
				&larr; <?php esc_html_e( 'Publish to another page or post', 'appointment-hour-booking' ); ?>
			</a>
			<a href="<?php echo esc_url( $ahb_list_url ); ?>" style="text-decoration:none;color:#50575e;">
				<?php esc_html_e( 'Go to Calendars List', 'appointment-hour-booking' ); ?> &rarr;
			</a>
		</div>
		<?php endif; ?>
	</div>

<?php else : ?>

	<form method="post" action="<?php echo esc_url( $ahb_wizard_url . '&cal=' . intval( $ahb_selected_id ) ); ?>" name="regForm" id="regForm">
		<input name="cp_apphourbooking_do_action_loaded" type="hidden" value="wizard" />
		<input name="anonce" type="hidden" value="<?php echo esc_attr( wp_create_nonce( 'cpappb_actions_pwizard' ) ); ?>" />

		<div class="ahb-pw-card">
			<div class="ahb-pw-card-body">

				<!-- 1. Calendar selector -->
				<div class="ahb-pw-field">
					<label class="ahb-pw-label" for="cpapphourbk_id">
						<?php esc_html_e( '1. Select Booking Calendar', 'appointment-hour-booking' ); ?>
					</label>
					<select id="cpapphourbk_id" name="cpapphourbk_id" class="ahb-pw-select" onchange="ahbWizardUpdateShortcode();">
						<?php foreach ( $ahb_forms as $form_opt ) : ?>
							<option value="<?php echo intval( $form_opt['value'] ); ?>"<?php selected( intval( $form_opt['value'] ), $ahb_selected_id ); ?>>
								<?php echo esc_html( $form_opt['label'] ); ?> (ID: <?php echo intval( $form_opt['value'] ); ?>)
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<!-- 2. Destination selector -->
				<div class="ahb-pw-field">
					<span class="ahb-pw-label"><?php esc_html_e( '2. Where would you like to publish it?', 'appointment-hour-booking' ); ?></span>
					<div class="ahb-pw-dest-grid" id="ahb_whereto_group">
						<label class="ahb-pw-choice-card is-selected" data-whereto="0">
							<input type="radio" name="whereto" value="0" checked="checked" />
							<span class="ahb-pw-choice-title">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2271b1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
								<?php esc_html_e( 'New Page', 'appointment-hour-booking' ); ?>
							</span>
							<span class="ahb-pw-choice-desc"><?php esc_html_e( 'Create a dedicated booking page', 'appointment-hour-booking' ); ?></span>
						</label>

						<label class="ahb-pw-choice-card" data-whereto="2">
							<input type="radio" name="whereto" value="2" />
							<span class="ahb-pw-choice-title">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2271b1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
								<?php esc_html_e( 'Existing Page', 'appointment-hour-booking' ); ?>
							</span>
							<span class="ahb-pw-choice-desc"><?php esc_html_e( 'Insert into a page you already have', 'appointment-hour-booking' ); ?></span>
						</label>

						<label class="ahb-pw-choice-card" data-whereto="1">
							<input type="radio" name="whereto" value="1" />
							<span class="ahb-pw-choice-title">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2271b1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
								<?php esc_html_e( 'New Post', 'appointment-hour-booking' ); ?>
							</span>
							<span class="ahb-pw-choice-desc"><?php esc_html_e( 'Create a new blog post', 'appointment-hour-booking' ); ?></span>
						</label>

						<label class="ahb-pw-choice-card" data-whereto="3">
							<input type="radio" name="whereto" value="3" />
							<span class="ahb-pw-choice-title">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2271b1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
								<?php esc_html_e( 'Existing Post', 'appointment-hour-booking' ); ?>
							</span>
							<span class="ahb-pw-choice-desc"><?php esc_html_e( 'Insert into an existing post', 'appointment-hour-booking' ); ?></span>
						</label>

						<label class="ahb-pw-choice-card" data-whereto="4">
							<input type="radio" name="whereto" value="4" />
							<span class="ahb-pw-choice-title">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#646970" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="15" y1="3" x2="15" y2="21"/></svg>
								<?php esc_html_e( 'Widget Area', 'appointment-hour-booking' ); ?>
								<span class="ahb-pw-pro-tag"><?php esc_html_e( 'Pro', 'appointment-hour-booking' ); ?></span>
							</span>
							<span class="ahb-pw-choice-desc"><?php esc_html_e( 'Sidebar, header, or footer', 'appointment-hour-booking' ); ?></span>
						</label>
					</div>

					<!-- Panel A: New Page / New Post options -->
					<div id="ahb_panel_new" class="ahb-pw-subpanel">
						<div class="ahb-pw-field">
							<label class="ahb-pw-label" for="ahb_posttitle" id="ahb_posttitle_label">
								<?php esc_html_e( 'Page Title', 'appointment-hour-booking' ); ?>
							</label>
							<input type="text" id="ahb_posttitle" name="posttitle" class="ahb-pw-input" value="<?php echo esc_attr__( 'Booking Form', 'appointment-hour-booking' ); ?>" placeholder="<?php echo esc_attr__( 'e.g. Book an Appointment', 'appointment-hour-booking' ); ?>" />
						</div>

						<div class="ahb-pw-field">
							<span class="ahb-pw-label"><?php esc_html_e( 'Publication Status', 'appointment-hour-booking' ); ?></span>
							<div class="ahb-pw-choice-grid-2" id="ahb_status_group">
								<label class="ahb-pw-choice-card<?php echo $ahb_can_publish_pages ? ' is-selected' : ' is-disabled'; ?>" id="ahb_status_publish_card">
									<input type="radio" name="publishstatus" value="publish" id="ahb_status_publish" <?php checked( $ahb_can_publish_pages ); ?> <?php disabled( ! $ahb_can_publish_pages ); ?> />
									<span class="ahb-pw-choice-title">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#1e6e3e" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="8 12 11 15 16 9"/></svg>
										<?php esc_html_e( 'Publish Immediately', 'appointment-hour-booking' ); ?>
									</span>
									<span class="ahb-pw-choice-desc"><?php esc_html_e( 'Make the booking page live and visible to visitors right away.', 'appointment-hour-booking' ); ?></span>
								</label>

								<label class="ahb-pw-choice-card<?php echo ! $ahb_can_publish_pages ? ' is-selected' : ''; ?>" id="ahb_status_draft_card">
									<input type="radio" name="publishstatus" value="draft" id="ahb_status_draft" <?php checked( ! $ahb_can_publish_pages ); ?> />
									<span class="ahb-pw-choice-title">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#996800" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
										<?php esc_html_e( 'Save as Draft', 'appointment-hour-booking' ); ?>
									</span>
									<span class="ahb-pw-choice-desc"><?php esc_html_e( 'Create as a private draft so you can review and publish it later.', 'appointment-hour-booking' ); ?></span>
								</label>
							</div>
						</div>
					</div>

					<!-- Panel B: Existing Page / Existing Post options -->
					<div id="ahb_panel_existing" class="ahb-pw-subpanel ahb-pw-hidden">
						<div class="ahb-pw-field" id="ahb_existing_page_wrap">
							<label class="ahb-pw-label" for="ahb_publishpage">
								<?php esc_html_e( 'Select Existing Page', 'appointment-hour-booking' ); ?>
							</label>
							<?php if ( ! empty( $ahb_existing_pages ) ) : ?>
								<select id="ahb_publishpage" name="publishpage" class="ahb-pw-select">
									<?php foreach ( $ahb_existing_pages as $pg ) : ?>
										<?php
										/* translators: %d: page ID */
										$pg_title  = '' !== trim( $pg->post_title ) ? $pg->post_title : sprintf( __( '(no title) #%d', 'appointment-hour-booking' ), $pg->ID );
										$pg_suffix = ( 'publish' !== $pg->post_status ) ? ' [' . ucfirst( $pg->post_status ) . ']' : '';
										?>
										<option value="<?php echo intval( $pg->ID ); ?>">
											<?php echo esc_html( $pg_title . $pg_suffix ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							<?php else : ?>
								<p class="ahb-pw-help" style="color:#b32d2e;"><?php esc_html_e( 'No existing pages found. Choose "New Page" to create one.', 'appointment-hour-booking' ); ?></p>
							<?php endif; ?>
						</div>

						<div class="ahb-pw-field ahb-pw-hidden" id="ahb_existing_post_wrap">
							<label class="ahb-pw-label" for="ahb_publishpost">
								<?php esc_html_e( 'Select Existing Post', 'appointment-hour-booking' ); ?>
							</label>
							<?php if ( ! empty( $ahb_existing_posts ) ) : ?>
								<select id="ahb_publishpost" name="publishpost" class="ahb-pw-select">
									<?php foreach ( $ahb_existing_posts as $pst ) : ?>
										<?php
										/* translators: %d: post ID */
										$pst_title  = '' !== trim( $pst->post_title ) ? $pst->post_title : sprintf( __( '(no title) #%d', 'appointment-hour-booking' ), $pst->ID );
										$pst_suffix = ( 'publish' !== $pst->post_status ) ? ' [' . ucfirst( $pst->post_status ) . ']' : '';
										?>
										<option value="<?php echo intval( $pst->ID ); ?>">
											<?php echo esc_html( $pst_title . $pst_suffix ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							<?php else : ?>
								<p class="ahb-pw-help" style="color:#b32d2e;"><?php esc_html_e( 'No existing posts found. Choose "New Post" to create one.', 'appointment-hour-booking' ); ?></p>
							<?php endif; ?>
						</div>

						<div class="ahb-pw-field">
							<span class="ahb-pw-label"><?php esc_html_e( 'Where on the page should the form be inserted?', 'appointment-hour-booking' ); ?></span>
							<div class="ahb-pw-choice-grid-2" id="ahb_position_group">
								<label class="ahb-pw-choice-card is-selected" data-pos="top">
									<input type="radio" name="insertposition" value="top" checked="checked" />
									<span class="ahb-pw-choice-title"><?php esc_html_e( 'Top of Page', 'appointment-hour-booking' ); ?></span>
									<span class="ahb-pw-choice-desc"><?php esc_html_e( 'Insert the booking form above the existing content.', 'appointment-hour-booking' ); ?></span>
									<div class="ahb-pw-pos-preview" aria-hidden="true">
										<div class="ahb-pw-pos-bar is-form"></div>
										<div class="ahb-pw-pos-bar" style="width:90%;"></div>
										<div class="ahb-pw-pos-bar" style="width:72%;"></div>
									</div>
								</label>

								<label class="ahb-pw-choice-card" data-pos="bottom">
									<input type="radio" name="insertposition" value="bottom" />
									<span class="ahb-pw-choice-title"><?php esc_html_e( 'Footer / Bottom of Page', 'appointment-hour-booking' ); ?></span>
									<span class="ahb-pw-choice-desc"><?php esc_html_e( 'Append the booking form below the existing content.', 'appointment-hour-booking' ); ?></span>
									<div class="ahb-pw-pos-preview" aria-hidden="true">
										<div class="ahb-pw-pos-bar" style="width:90%;"></div>
										<div class="ahb-pw-pos-bar" style="width:72%;"></div>
										<div class="ahb-pw-pos-bar is-form"></div>
									</div>
								</label>
							</div>
							<p class="ahb-pw-help"><?php esc_html_e( 'Tip: If the page uses a visual page builder (like Elementor), you can also use the dedicated widget or copy the shortcode below.', 'appointment-hour-booking' ); ?></p>
						</div>
					</div>

					<!-- Panel C: Widget Area (Pro notice + Shortcode block tip) -->
					<div id="ahb_panel_widget" class="ahb-pw-subpanel ahb-pw-hidden">
						<p style="margin:0 0 8px;font-size:13px;color:#1d2327;font-weight:600;">
							<?php esc_html_e( 'Dedicated Sidebar Widget (Commercial Version)', 'appointment-hour-booking' ); ?>
						</p>
						<p style="margin:0 0 14px;font-size:13px;color:#3c434a;line-height:1.5;">
							<?php esc_html_e( 'The dedicated Appointment Hour Booking widget is included in the commercial versions. On WordPress block-based widget areas, you can also insert the "Appointment Hour Booking" block or paste the shortcode below into a Shortcode block.', 'appointment-hour-booking' ); ?>
						</p>
						<div style="display:flex;flex-wrap:wrap;gap:10px;">
							<a href="<?php echo esc_url( $ahb_widgets_url ); ?>" class="button button-secondary ahb-pw-btn-secondary">
								<?php esc_html_e( 'Open Widgets Screen', 'appointment-hour-booking' ); ?> &rarr;
							</a>
							<a href="<?php echo esc_url( $ahb_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary ahb-pw-btn-primary">
								<?php esc_html_e( 'View Commercial Versions', 'appointment-hour-booking' ); ?> &#8599;
							</a>
						</div>
					</div>
				</div>

			</div>

			<div class="ahb-pw-card-footer" id="ahb_wizard_footer">
				<span style="font-size:12px;color:#646970;" id="ahb_footer_hint">
					<?php esc_html_e( 'You can edit the page content or form settings at any time afterwards.', 'appointment-hour-booking' ); ?>
				</span>
				<button type="submit" id="subbtnnow" class="button button-primary ahb-pw-btn-primary">
					<?php echo $ahb_can_publish_pages ? esc_html__( 'Create & Publish Page', 'appointment-hour-booking' ) : esc_html__( 'Save Draft Page', 'appointment-hour-booking' ); ?>
				</button>
			</div>
		</div>
	</form>

<?php endif; ?>

	<!-- Manual embedding & shortcode card -->
	<div class="ahb-pw-card">
		<div class="ahb-pw-manual-header">
			<?php esc_html_e( 'Manual Embedding (Shortcode, Block Editor & Page Builders)', 'appointment-hour-booking' ); ?>
		</div>
		<div class="ahb-pw-card-body">
			<p style="margin:0 0 10px;font-size:13px;color:#50575e;">
				<?php esc_html_e( 'Paste this shortcode anywhere inside a page, post, or page-builder text module:', 'appointment-hour-booking' ); ?>
			</p>
			<div class="ahb-pw-shortcode-row">
				<div class="ahb-pw-shortcode-box" id="ahb_shortcode_text">[<?php echo esc_html( $this->shorttag ); ?> id="<?php echo intval( $ahb_selected_id ); ?>"]</div>
				<button type="button" class="button button-secondary ahb-pw-btn-secondary" id="ahb_copy_shortcode_btn" onclick="ahbCopyShortcode();">
					<?php esc_html_e( 'Copy Shortcode', 'appointment-hour-booking' ); ?>
				</button>
			</div>

			<div class="ahb-pw-tips">
				<div class="ahb-pw-tip">
					<strong><?php esc_html_e( 'Block Editor (Gutenberg)', 'appointment-hour-booking' ); ?></strong>
					<?php esc_html_e( 'Click the "+" button in any page or post and search for "Appointment Hour Booking" to insert the block with a live visual preview.', 'appointment-hour-booking' ); ?>
				</div>
				<?php if ( defined( 'ELEMENTOR_PATH' ) ) : ?>
				<div class="ahb-pw-tip">
					<strong><?php esc_html_e( 'Elementor', 'appointment-hour-booking' ); ?></strong>
					<?php esc_html_e( 'Drag the "Appointment Hour Booking" widget directly from the Elementor widgets panel onto your layout.', 'appointment-hour-booking' ); ?>
				</div>
				<?php endif; ?>
				<div class="ahb-pw-tip">
					<strong><?php esc_html_e( 'Classic Editor', 'appointment-hour-booking' ); ?></strong>
					<?php esc_html_e( 'Use the toolbar icon', 'appointment-hour-booking' ); ?>
					<img src="<?php echo esc_url( plugins_url( '/images/cp_form.gif', __FILE__ ) ); ?>" alt="" style="vertical-align:middle;margin:0 3px;" />
					<?php esc_html_e( 'above the editor to insert a booking form directly.', 'appointment-hour-booking' ); ?>
				</div>
			</div>
		</div>
	</div>
</div>

<script type="text/javascript">
(function() {
	var shorttag        = <?php echo wp_json_encode( $this->shorttag ); ?>;
	var canPublishPages = <?php echo $ahb_can_publish_pages ? 'true' : 'false'; ?>;
	var canPublishPosts = <?php echo $ahb_can_publish_posts ? 'true' : 'false'; ?>;
	var hasPages        = <?php echo ! empty( $ahb_existing_pages ) ? 'true' : 'false'; ?>;
	var hasPosts        = <?php echo ! empty( $ahb_existing_posts ) ? 'true' : 'false'; ?>;

	var labels = {
		pageTitle: <?php echo wp_json_encode( __( 'Page Title', 'appointment-hour-booking' ) ); ?>,
		postTitle: <?php echo wp_json_encode( __( 'Post Title', 'appointment-hour-booking' ) ); ?>,
		btnPubPage: <?php echo wp_json_encode( __( 'Create & Publish Page', 'appointment-hour-booking' ) ); ?>,
		btnDraftPage: <?php echo wp_json_encode( __( 'Save Draft Page', 'appointment-hour-booking' ) ); ?>,
		btnPubPost: <?php echo wp_json_encode( __( 'Create & Publish Post', 'appointment-hour-booking' ) ); ?>,
		btnDraftPost: <?php echo wp_json_encode( __( 'Save Draft Post', 'appointment-hour-booking' ) ); ?>,
		btnInsertPage: <?php echo wp_json_encode( __( 'Insert Form into Page', 'appointment-hour-booking' ) ); ?>,
		btnInsertPost: <?php echo wp_json_encode( __( 'Insert Form into Post', 'appointment-hour-booking' ) ); ?>,
		copyBtn: <?php echo wp_json_encode( __( 'Copy Shortcode', 'appointment-hour-booking' ) ); ?>,
		copiedBtn: <?php echo wp_json_encode( __( 'Copied!', 'appointment-hour-booking' ) ); ?>
	};

	function getCheckedVal(name, fallback) {
		var el = document.querySelector('input[name="' + name + '"]:checked');
		return el ? el.value : fallback;
	}

	function syncCardGroup(groupId) {
		var group = document.getElementById(groupId);
		if (!group) return;
		var cards = group.querySelectorAll('.ahb-pw-choice-card');
		for (var i = 0; i < cards.length; i++) {
			var radio = cards[i].querySelector('input[type="radio"]');
			if (radio && radio.checked) {
				cards[i].classList.add('is-selected');
			} else {
				cards[i].classList.remove('is-selected');
			}
		}
	}

	function refreshWizardUI() {
		var whereto    = getCheckedVal('whereto', '0');
		var panelNew   = document.getElementById('ahb_panel_new');
		var panelExist = document.getElementById('ahb_panel_existing');
		var panelWidg  = document.getElementById('ahb_panel_widget');
		var pageWrap   = document.getElementById('ahb_existing_page_wrap');
		var postWrap   = document.getElementById('ahb_existing_post_wrap');
		var footer     = document.getElementById('ahb_wizard_footer');
		var submitBtn  = document.getElementById('subbtnnow');
		var titleLabel = document.getElementById('ahb_posttitle_label');
		var pubRadio   = document.getElementById('ahb_status_publish');
		var draftRadio = document.getElementById('ahb_status_draft');
		var pubCard    = document.getElementById('ahb_status_publish_card');

		if (!panelNew) return;

		panelNew.classList.add('ahb-pw-hidden');
		panelExist.classList.add('ahb-pw-hidden');
		panelWidg.classList.add('ahb-pw-hidden');
		footer.classList.remove('ahb-pw-hidden');
		submitBtn.disabled = false;

		if (whereto === '0' || whereto === '1') {
			panelNew.classList.remove('ahb-pw-hidden');
			var isPage = (whereto === '0');
			var canPub = isPage ? canPublishPages : canPublishPosts;
			titleLabel.textContent = isPage ? labels.pageTitle : labels.postTitle;

			if (pubRadio && pubCard) {
				pubRadio.disabled = !canPub;
				if (!canPub) {
					pubCard.classList.add('is-disabled');
					if (draftRadio) draftRadio.checked = true;
				} else {
					pubCard.classList.remove('is-disabled');
				}
			}

			var statusVal = getCheckedVal('publishstatus', 'draft');
			if (isPage) {
				submitBtn.textContent = (statusVal === 'publish') ? labels.btnPubPage : labels.btnDraftPage;
			} else {
				submitBtn.textContent = (statusVal === 'publish') ? labels.btnPubPost : labels.btnDraftPost;
			}
		} else if (whereto === '2') {
			panelExist.classList.remove('ahb-pw-hidden');
			pageWrap.classList.remove('ahb-pw-hidden');
			postWrap.classList.add('ahb-pw-hidden');
			submitBtn.textContent = labels.btnInsertPage;
			submitBtn.disabled = !hasPages;
		} else if (whereto === '3') {
			panelExist.classList.remove('ahb-pw-hidden');
			pageWrap.classList.add('ahb-pw-hidden');
			postWrap.classList.remove('ahb-pw-hidden');
			submitBtn.textContent = labels.btnInsertPost;
			submitBtn.disabled = !hasPosts;
		} else if (whereto === '4') {
			panelWidg.classList.remove('ahb-pw-hidden');
			footer.classList.add('ahb-pw-hidden');
		}

		syncCardGroup('ahb_whereto_group');
		syncCardGroup('ahb_status_group');
		syncCardGroup('ahb_position_group');
	}

	window.ahbWizardUpdateShortcode = function() {
		var sel = document.getElementById('cpapphourbk_id');
		var box = document.getElementById('ahb_shortcode_text');
		var frm = document.getElementById('regForm');
		if (!sel || !box) return;
		var calId = parseInt(sel.value, 10) || 1;
		box.textContent = '[' + shorttag + ' id="' + calId + '"]';
		if (frm && frm.action) {
			frm.action = frm.action.replace(/([?&])cal=\d*/, '$1cal=' + calId);
		}
	};

	window.ahbCopyShortcode = function() {
		var box = document.getElementById('ahb_shortcode_text');
		var btn = document.getElementById('ahb_copy_shortcode_btn');
		if (!box) return;
		var text = box.textContent.trim();

		function markCopied() {
			if (!btn) return;
			btn.textContent = labels.copiedBtn;
			setTimeout(function() {
				btn.textContent = labels.copyBtn;
			}, 1800);
		}

		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(markCopied).catch(fallbackCopy);
		} else {
			fallbackCopy();
		}

		function fallbackCopy() {
			var ta = document.createElement('textarea');
			ta.value = text;
			ta.style.position = 'fixed';
			ta.style.top = '0';
			ta.style.left = '-9999px';
			ta.setAttribute('readonly', '');
			document.body.appendChild(ta);
			ta.focus();
			ta.select();
			try { document.execCommand('copy'); markCopied(); } catch (e) {}
			document.body.removeChild(ta);
		}
	};

	var radios = document.querySelectorAll('#regForm input[type="radio"]');
	for (var r = 0; r < radios.length; r++) {
		radios[r].addEventListener('change', refreshWizardUI);
	}
	refreshWizardUI();
})();
</script>
