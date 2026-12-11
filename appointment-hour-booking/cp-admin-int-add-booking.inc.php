<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

$this->item = intval($_GET["cal"]);

$current_user = wp_get_current_user();
$current_user_access = current_user_can('manage_options');

if ( !is_admin() || (!$current_user_access && !@in_array($current_user->ID, unserialize($this->get_option("cp_user_access","")))))
{
    echo 'Direct access not allowed.';
    exit;
}

$message = '';

if ( 'POST' == $_SERVER['REQUEST_METHOD'] && isset( $_POST[$this->prefix.'_pform_process'] ) )
    echo '<div id="setting-error-settings_updated" class="updated settings-error"><p><strong>Booking added. It appears now in the <a href="?page='.esc_attr($this->menu_parameter).'&cal='.intval($this->item).'&list=1">bookings list</a>.</strong></p></div>';

$nonce = wp_create_nonce( 'cpappb_actions_admin' );

?>
<div class="wrap ahb-admin-wrap ahb-admin-wrap--narrow">

<div class="ahb-header">
	<div class="ahb-header-main">
		<h1><?php esc_html_e('Add Booking','appointment-hour-booking'); ?></h1>
		<p class="ahb-header-subtitle"><?php echo esc_html($this->get_option('form_name','')); ?></p>
	</div>
	<div class="ahb-header-actions">
		<a href="<?php print esc_attr(admin_url('admin.php?page='.$this->menu_parameter));?>" class="ahb-return-link">&larr; <?php esc_html_e('Return to the calendars list','appointment-hour-booking'); ?></a>
	</div>
</div>

<div class="ahb-callout">
	<p><?php esc_html_e('This page is for adding bookings from the administration area. The captcha and payment process are disabled in order to allow the website manager easily adding bookings.','appointment-hour-booking'); ?></p>
</div>

<div class="ahb-card">
	<div class="ahb-card-body ahb-public-form-host">
		<script>var cpapphourbk_in_admin=true;</script>
		<?php $this->output_filter_content(array('id' => $this->item)); ?>
	</div>
</div>

</div>


