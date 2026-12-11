<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( !is_admin() )
{
    echo 'Direct access not allowed.';
    exit;
}

$is_admin = current_user_can('manage_options');

$cpid = 'CP_AHB';

$gotab = '';
if ( !empty($_POST["nonce"]) && wp_verify_nonce( sanitize_text_field(wp_unslash($_POST["nonce"])), 'cpappb_actions_admin') )
{
    if (isset($_POST["gotab"]))
    {
        $gotab = sanitize_text_field(wp_unslash($_POST["gotab"]));
        if ($gotab == '')
            $message = 'Email report settings updated.';
        else if ($gotab == 'fixarea')
            $message = 'Troubleshoot settings updated.';
        else if ($gotab == 'csvarea')
            $message = 'CSV settings updated.';
        else if ($gotab == 'schedulecalarea')
            $message = 'Schedule Calendar View settings updated.';
        else if ($gotab == 'miscsettings')
            $message = 'Misc settings updated.';
        else if ($gotab == 'css')
            $message = 'Custom CSS updated.';
        else if ($gotab == 'js')
            $message = 'Custom javascript updated.';
        else if ($gotab == 'gdprarea') {
            $gdpr_action = isset($_POST["ahb_gdpr_action"]) ? sanitize_text_field(wp_unslash($_POST["ahb_gdpr_action"])) : '';
            if ($gdpr_action === 'purge_ips_anonymize')
                $message = __('All stored IP addresses have been anonymized.', 'appointment-hour-booking');
            else if ($gdpr_action === 'purge_ips_clear')
                $message = __('All stored IP addresses have been cleared.', 'appointment-hour-booking');
            else if ($gdpr_action === 'run_retention_now')
                $message = __('Data retention cleanup completed.', 'appointment-hour-booking');
            else
                $message = __('GDPR & Privacy settings updated.', 'appointment-hour-booking');
        }
    }
    else
        if (isset($_GET["gotab"]))
            $gotab = sanitize_text_field(wp_unslash($_GET["gotab"]));
}
else if (isset($_GET["gotab"]))
{
    $gotab = sanitize_text_field(wp_unslash($_GET["gotab"]));
}

$nonce = wp_create_nonce( 'cpappb_actions_admin' );

?>
<script>
// Move to an external file
jQuery(function(){
	var $ = jQuery,
		flag_css_editor = true,
		flag_js_editor = true;
    <?php
          if ($gotab == 'css' || $gotab == 'js')
          {
			if(function_exists('wp_enqueue_code_editor'))
			{
				$settings_js = wp_enqueue_code_editor(array('type' => 'application/javascript'));
				$settings_css = wp_enqueue_code_editor(array('type' => 'text/css'));

				// Bail if user disabled CodeMirror.
				if(!(false === $settings_js && false === $settings_css))
				{
					if ($gotab == 'css') print sprintf('{flag_css_editor = false; wp.codeEditor.initialize( "ahb_styles_container", %s );}',wp_json_encode( $settings_css ));

					if ($gotab == 'js') print sprintf('{flag_js_editor = false; wp.codeEditor.initialize( "ahb_javascript_container", %s );}',wp_json_encode( $settings_js ));
				}
			}
          }
    ?>

	$('.ahb-tab-wrapper .nav-tab').click(
		function(){
			$('.ahb-tab-wrapper .nav-tab.nav-tab-active').removeClass('nav-tab-active');
			$(this).addClass('nav-tab-active');

			var tab = $(this).data('tab');
			$('.ahb-tab.tab-active').removeClass('tab-active');
			$('.ahb-tab[data-tab="'+tab+'"]').addClass('tab-active');

			<?php
			// This function is used to load the code editor of WordPress
			if(function_exists('wp_enqueue_code_editor'))
			{
				$settings_js = wp_enqueue_code_editor(array('type' => 'application/javascript'));
				$settings_css = wp_enqueue_code_editor(array('type' => 'text/css'));

				// Bail if user disabled CodeMirror.
				if(!(false === $settings_js && false === $settings_css))
				{
					print sprintf('if(tab == 3 && flag_css_editor){flag_css_editor = false; wp.codeEditor.initialize( "ahb_styles_container", %s );}',wp_json_encode( $settings_css ));

					print sprintf('if(tab == 4 && flag_js_editor){flag_js_editor = false; wp.codeEditor.initialize( "ahb_javascript_container", %s );}',wp_json_encode( $settings_js ));
				}
			}
			?>
		}
	);

	// Add one-click Copy button to each Sample Styles card (except informational link card)
	$('.ahb-csssample').each(function(){
		var $card = $(this);
		var $code = $card.find('.ahb-csssamplecode');
		if ($code.find('a').length > 0) return;
		var $btn = $('<button type="button" class="ahb-copy-snippet-btn"><?php echo esc_js(__('Copy','appointment-hour-booking')); ?></button>');
		$btn.on('click', function(){
			var txt = $.trim($code.text());
			function done(){
				$btn.addClass('is-copied').text('<?php echo esc_js(__('Copied!','appointment-hour-booking')); ?>');
				setTimeout(function(){
					$btn.removeClass('is-copied').text('<?php echo esc_js(__('Copy','appointment-hour-booking')); ?>');
				}, 1500);
			}
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(txt).then(done).catch(fallbackCopy);
			} else {
				fallbackCopy();
			}
			function fallbackCopy(){
				var ta = document.createElement('textarea');
				ta.value = txt;
				ta.style.position = 'fixed';
				ta.style.left = '-9999px';
				document.body.appendChild(ta);
				ta.select();
				try { document.execCommand('copy'); done(); } catch(e){}
				document.body.removeChild(ta);
			}
		});
		$card.find('.ahb-csssampleheader').append($btn);
	});
});
</script>
<div class="wrap ahb-admin-wrap">
<div class="ahb-header">
	<div class="ahb-header-main">
		<h1><?php esc_html_e('Appointment Hour Booking - General Settings','appointment-hour-booking'); ?></h1>
		<p class="ahb-header-subtitle"><?php esc_html_e('Configure global email reports, CSV export rules, schedule views, privacy controls, and custom CSS/JS.','appointment-hour-booking'); ?></p>
	</div>
	<div class="ahb-header-actions">
		<a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter)); ?>" class="ahb-return-link">&larr; <?php esc_html_e('Return to the calendars list','appointment-hour-booking'); ?></a>
	</div>
</div>
<hr class="wp-header-end">

<?php
    if (isset($message) && $message != '') echo "<div id='setting-error-settings_updated' class='updated'><h2>".esc_html($message)."</h2></div>";
?>
<nav class="nav-tab-wrapper ahb-tab-wrapper">
	<a href="javascript:void(0);" class="nav-tab<?php if ($gotab == '') echo ' nav-tab-active'; ?>" data-tab="1"><?php esc_html_e('Email Report Settings','appointment-hour-booking'); ?></a>
	<a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'fixarea') echo ' nav-tab-active'; ?>"  data-tab="2"><?php esc_html_e('Troubleshoot Area','appointment-hour-booking'); ?></a>
    <a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'csvarea') echo ' nav-tab-active'; ?>"  data-tab="5"><?php esc_html_e('CSV Settings','appointment-hour-booking'); ?></a>
    <?php if ($is_admin) { ?>
    <a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'schedulecalarea') echo ' nav-tab-active'; ?>"  data-tab="6"><?php esc_html_e('Schedule Calendar Contents','appointment-hour-booking'); ?></a>
    <?php } ?>
    <a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'miscsettings') echo ' nav-tab-active'; ?>"  data-tab="7"><?php esc_html_e('Misc Settings','appointment-hour-booking'); ?></a>
    <?php if ($is_admin) { ?>
    <a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'gdprarea') echo ' nav-tab-active'; ?>" data-tab="8"><span class="dashicons dashicons-lock" aria-hidden="true"></span><?php esc_html_e('GDPR & Privacy','appointment-hour-booking'); ?></a>
    <?php } ?>
	<a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'css') echo ' nav-tab-active'; ?>"  data-tab="3"><?php esc_html_e('Edit Styles','appointment-hour-booking'); ?></a>
    <?php if ($is_admin) { ?>
	<a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'js') echo ' nav-tab-active'; ?>"  data-tab="4"><?php esc_html_e('Edit Scripts','appointment-hour-booking'); ?></a>
    <?php } ?>
</nav>

<!-- TAB 1 -->
<div class="ahb-tab<?php if ($gotab == '') echo ' tab-active'; ?>" data-tab="1">
	<div class="ahb-card">
	<div class="ahb-card-header">
		<h2><?php esc_html_e('Automatic Email Reports','appointment-hour-booking'); ?></h2>
	</div>
	<div class="ahb-card-body">
	<p class="ahb-help-text" style="margin-top:0;">
    <?php 
    echo wp_kses( 
        __( 'Automatic email reports for <b>ALL forms</b>: Send submissions in CSV format via email.', 'appointment-hour-booking' ),
        array(
            'b' => array(),
        )
    ); 
    ?>
    </p>
	<form name="updatereportsettings" action="" method="post">
     <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
     <input name="gotab" type="hidden" value="" />
     <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
     <table class="form-table">
        <tr valign="top">
        <td scope="row" colspan="2">
          <div class="ahb-inline-schedule-row">
            <span class="ahb-inline-schedule-item">
              <strong><?php esc_html_e('Enable Reports?','appointment-hour-booking'); ?></strong>
              <?php $option = get_option('cp_cpappb_rep_enable', 'no'); ?>
              <select name="cp_cpappb_rep_enable">
               <option value="no"<?php if ($option == 'no' || $option == '') echo ' selected'; ?>><?php esc_html_e('No','appointment-hour-booking'); ?></option>
               <option value="yes"<?php if ($option == 'yes') echo ' selected'; ?>><?php esc_html_e('Yes','appointment-hour-booking'); ?></option>
              </select>
            </span>
            <span class="ahb-inline-schedule-item">
              <strong><?php esc_html_e('Send report every','appointment-hour-booking'); ?>:</strong>
              <input type="text" name="cp_cpappb_rep_days" size="2" value="<?php echo esc_attr(get_option('cp_cpappb_rep_days', '1')); ?>" />
              <span><?php esc_html_e('days','appointment-hour-booking'); ?></span>
            </span>
            <span class="ahb-inline-schedule-item">
              <strong><?php esc_html_e('Send after this hour (server time)','appointment-hour-booking'); ?>:</strong>
              <select name="cp_cpappb_rep_hour">
               <?php
                 $hour = get_option('cp_cpappb_rep_hour', '0');
                 for ($k=0;$k<24;$k++)
                     echo '<option value="'.intval($k).'"'.($hour==$k?' selected':'').'>'.($k<10?'0':'').intval($k).'</option>';
               ?>
              </select>
            </span>
          </div>
        </td>
        </tr>
        <!-- NEW: Report Content Mode Setting -->
        <tr valign="top">
        <th scope="row"><?php esc_html_e('Report Content Mode','appointment-hour-booking'); ?></th>
        <td>
          <?php $rep_mode = get_option('cp_cpappb_rep_mode', 'new'); ?>
          <label style="font-weight:normal; display:block; margin-bottom:6px;">
            <input type="radio" name="cp_cpappb_rep_mode" value="new" <?php checked($rep_mode, 'new'); ?> />
            <?php esc_html_e('Only new/unread submissions (Current behavior)','appointment-hour-booking'); ?>
          </label>
          <label style="font-weight:normal; display:block;">
            <input type="radio" name="cp_cpappb_rep_mode" value="active" <?php checked($rep_mode, 'active'); ?> />
            <?php esc_html_e('Complete active booking list for the calendar','appointment-hour-booking'); ?>
          </label>
        </td>
        </tr>
        <tr valign="top">
        <th scope="row"><?php esc_html_e('Send email from','appointment-hour-booking'); ?></th>
        <td><input type="text" name="cp_cpappb_fp_from_email" size="70" value="<?php echo esc_attr(get_option('cp_cpappb_fp_from_email', get_the_author_meta('user_email', get_current_user_id()) )); ?>" /></td>
        </tr>
        <tr valign="top">
        <th scope="row"><?php esc_html_e('Send to email(s)','appointment-hour-booking'); ?></th>
        <td><input type="text" name="cp_cpappb_rep_emails" size="70" value="<?php echo esc_attr(get_option('cp_cpappb_rep_emails', '')); ?>" /></td>
        </tr>
        <tr valign="top">
        <th scope="row"><?php esc_html_e('Email subject','appointment-hour-booking'); ?></th>
        <td><input type="text" name="cp_cpappb_rep_subject" size="70" value="<?php echo esc_attr(get_option('cp_cpappb_rep_subject', 'Submissions report...')); ?>" /></td>
        </tr>
        <tr valign="top">
        <th scope="row"><?php esc_html_e('Email format?','appointment-hour-booking'); ?></th>
        <td>
          <?php $option = get_option('cp_cpappb_rep_emailformat', 'text'); ?>
          <select name="cp_cpappb_rep_emailformat">
           <option value="text"<?php if ($option != 'html') echo ' selected'; ?>><?php esc_html_e('Plain Text (default)','appointment-hour-booking'); ?></option>
           <option value="html"<?php if ($option == 'html') echo ' selected'; ?>><?php esc_html_e('HTML (use html in the textarea below)','appointment-hour-booking'); ?></option>
          </select>
        </td>
        </tr>
        <tr valign="top">
        <th scope="row"><?php esc_html_e('Email Text (CSV file will be attached','appointment-hour-booking'); ?>)</th>
        <td><textarea type="text" name="cp_cpappb_rep_message" rows="3" cols="80"><?php echo esc_textarea(get_option('cp_cpappb_rep_message', 'Attached you will find the data from the form submissions.')); ?></textarea></td>
        </tr>
     </table>
     <input type="submit" value="<?php esc_html_e('Update Report Settings','appointment-hour-booking'); ?>" class="button button-primary" />
     </form>
     <div class="clear"></div>
     <p class="ahb-help-text"><?php esc_html_e('Note: For setting up a report only for a specific form use the setting area available for that when editing each form settings','appointment-hour-booking'); ?>.</p>
	</div>
	</div>
</div>

<!-- TAB 2 -->
<div class="ahb-tab<?php if ($gotab == 'fixarea') echo ' tab-active'; ?>" data-tab="2">
	<div class="ahb-card">
	<div class="ahb-card-header">
		<h2><?php esc_html_e('Troubleshoot Area','appointment-hour-booking'); ?></h2>
	</div>
	<div class="ahb-card-body">
	<div class="ahb-callout is-warning"><p><strong><?php esc_html_e('Important!','appointment-hour-booking'); ?>:</strong> <?php esc_html_e('Use this area only if you are experiencing conflicts with third party plugins, with the theme scripts or with the character encoding.','appointment-hour-booking'); ?></p></div>
    <form  method="post" action="" name="cpformconf2">
        <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
        <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
        <input name="gotab" type="hidden" value="fixarea" />
	    <table class="form-table">
            <tbody>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Script load method','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<select id="ccscriptload" name="ccscriptload">
        <option value="0" <?php if (get_option('CP_APPB_LOAD_SCRIPTS',"1") == "1") echo 'selected'; ?>><?php esc_html_e('Classic (Recommended)','appointment-hour-booking'); ?></option>
        <option value="1" <?php if (get_option('CP_APPB_LOAD_SCRIPTS',"1") != "1") echo 'selected'; ?>><?php esc_html_e('Direct','appointment-hour-booking'); ?></option>
       </select><br>
	    				<em><?php esc_html_e('Change the script load method if the form doesn\'t appear in the public website.','appointment-hour-booking'); ?></em>
	    			</td>
	    		</tr>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Character encoding','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<select id="cccharsets" name="cccharsets">
	    					<option value=""><?php esc_html_e('Keep current charset (Recommended)','appointment-hour-booking'); ?></option>
                            <option value="utf8_general_ci">UTF-8 (<?php esc_html_e('try this first','appointment-hour-booking'); ?>)</option>
                            <option value="latin1_swedish_ci">latin1_swedish_ci</option>
	    				</select><br>
	    				<em><?php esc_html_e('Update the charset if you are getting problems displaying special/non-latin characters. After updated you need to edit the special characters again.','appointment-hour-booking'); ?></em>
	    			</td>
	    		</tr>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Auto-fix character for CSV files?','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<select id="csvcharautofix" name="csvcharautofix">
	    					<option <?php if (get_option('CP_APPB_CSV_CHARFIX',"") == "") echo 'selected'; ?> value=""><?php esc_html_e('Yes','appointment-hour-booking'); ?></option>
                            <option <?php if (get_option('CP_APPB_CSV_CHARFIX',"") == "1") echo 'selected'; ?> value="1"><?php esc_html_e('No','appointment-hour-booking'); ?></option>
	    				</select><br>
	    				<em><?php esc_html_e('Set to "No" if special characters appear with question marks "?" in the CSV file.','appointment-hour-booking'); ?></em>
	    			</td>
	    		</tr>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Field separator for CSV files?','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<select id="csvseparator" name="csvseparator">
	    					<option <?php if (get_option('CP_APPB_CSV_SEPARATOR',",") == ",") echo 'selected'; ?> value=","><?php esc_html_e('comma: ","','appointment-hour-booking'); ?></option>
                            <option <?php if (get_option('CP_APPB_CSV_SEPARATOR',",") == ";") echo 'selected'; ?> value=";"><?php esc_html_e('semicolon: ";"','appointment-hour-booking'); ?></option>
	    				</select><br>
	    				<em><?php esc_html_e('Change it if you get the CSV columns mixed','appointment-hour-booking'); ?></em>
	    			</td>
	    		</tr>
	    	</tbody>
	    </table>
	    <input type="submit" value="<?php esc_html_e('Update Changes','appointment-hour-booking'); ?>" class="button button-primary" />
    </form>
	</div>
	</div>
</div>


<!-- TAB 5 -->
<div class="ahb-tab<?php if ($gotab == 'csvarea') echo ' tab-active'; ?>" data-tab="5">
	<div class="ahb-card">
	<div class="ahb-card-header">
		<h2><?php esc_html_e('CSV Settings Area','appointment-hour-booking'); ?></h2>
	</div>
	<div class="ahb-card-body">
    <form  method="post" action="" name="cpformconf5">
        <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
        <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
        <input name="gotab" type="hidden" value="csvarea" />
	    <table class="form-table">
            <tbody>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Exclude fields from "Booking Orders" CSV export','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<input name="bocsvexclude" type="text" value="<?php echo esc_attr(get_option('cp_cpappb_bocsvexclude',"")); ?>" /><br />
                        <em><?php echo wp_kses( 
                                __( 'Enter field names comma separated, example: <b>final_price,referrer,fieldname1,fieldname2</b>', 'appointment-hour-booking' ), 
                                array(
                                    'b' => array(),
                                ) 
                            ); ?></em>
	    			</td>
	    		</tr>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php  esc_html_e('Exclude fields from "Schedule List View" CSV export','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<input name="schcsvexclude" type="text" value="<?php echo esc_attr(get_option('cp_cpappb_schcsvexclude',"")); ?>" /><br />
                        <em><?php echo wp_kses( 
                                                __( 'Enter field names comma separated, example: <b>paid,cancelled</b>', 'appointment-hour-booking' ), 
                                                array(
                                                    'b' => array(),
                                                ) 
                                            ); ?></em>
	    			</td>
	    		</tr>
	    	</tbody>
	    </table>
	    <input type="submit" value="<?php esc_html_e('Update Changes','appointment-hour-booking'); ?>" class="button button-primary" />
    </form>
	</div>
	</div>
</div>

<?php if ($is_admin) { ?>
<!-- TAB 6 -->
<div class="ahb-tab<?php if ($gotab == 'schedulecalarea') echo ' tab-active'; ?>" data-tab="6">
	<div class="ahb-card">
	<div class="ahb-card-header">
		<h2><?php esc_html_e('Schedule Calendar Contents','appointment-hour-booking'); ?></h2>
	</div>
	<div class="ahb-card-body">
    <p>In this area you can customize the data displayed in the "<strong>Schedule Calendar View</strong>" of the dashboard accessible through the "<strong>Schedule</strong>" button in the <a href="<?php print esc_attr(admin_url('admin.php?page='.$this->menu_parameter));?>">calendars list</a>. For the commercial version of the plugin this also allows to customize the data displayed in the schedule calendar view you can publish in the public website.</p>
	<p>For <strong>help and more configuration options</strong> check "<a href="https://apphourbooking.dwbooster.com/blog/2018/11/01/schedule-calendar-contents-customization/" target="_blank">Customizing the schedule calendar contents and colors</a>".
	
    <form  method="post" action="" name="cpformconf6">
        <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
        <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
        <input name="gotab" type="hidden" value="schedulecalarea" />
	    <table class="form-table">
            <tbody>
                <tr valign="top">
	    	 		<th colspan="2" style="border-top: 1px dotted black">
	    				<label><?php esc_html_e('CONTENTS FOR CALENDAR DISPLAYED ADMIN AREA','appointment-hour-booking'); ?>:</label>
	    			</th>
                </tr>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Event title','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<input name="schcaltitle_admin" type="text" value="<?php echo esc_attr(get_option('cp_cpappb_schcaltitle_admin',CP_CPAPPB_SCHCALTITLE_ADMIN)); ?>" /><br />
                        <em>Check the <a href="https://apphourbooking.dwbooster.com/faq#q81" target="_blank">list of tags available for the contents</a>.</em>
                        <em><br />The following additional tags are available for the specific time listed: <b>%app_service% - %app_date% - %app_slot% - %app_quantity% - %app_status%</b> </em>
	    			</td>
	    		</tr>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Event Content','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<textarea cols="80" rows="3"  name="schcalcontent_admin"><?php echo esc_textarea(get_option('cp_cpappb_schcalcontent_admin',CP_CPAPPB_SCHCALCONTENT_ADMIN)); ?></textarea><br />
                        <em>Check the <a href="https://apphourbooking.dwbooster.com/faq#q81" target="_blank">list of tags available for the contents</a>.</em>
                        <em><br />The following additional tags are available for the specific time listed: <b>%app_service% - %app_date% - %app_slot% - %app_quantity% - %app_status%</b> </em>
	    			</td>
	    		</tr>
                <tr valign="top">
	    	 		<th colspan="2" style="border-top: 1px dotted black">
	    				<label><?php esc_html_e('CONTENTS FOR CALENDAR DISPLAYED PUBLIC WEBSITE','appointment-hour-booking'); ?>:</label>
	    			</th>
                </tr>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Event title','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<input name="schcaltitle_public" type="text" value="<?php echo esc_attr(get_option('cp_cpappb_schcaltitle_public',CP_CPAPPB_SCHCALTITLE_PUBLIC)); ?>" /><br />
                        <em>Check the <a href="https://apphourbooking.dwbooster.com/faq#q81" target="_blank">list of tags available for the contents</a>.</em>
                        <em><br />The following additional tags are available for the specific time listed: <b>%app_service% - %app_date% - %app_slot% - %app_quantity% - %app_status%</b> </em>
	    			</td>
	    		</tr>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Event Content','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<textarea cols="80" rows="3" name="schcalcontent_public"><?php echo esc_textarea(get_option('cp_cpappb_schcalcontent_public',CP_CPAPPB_SCHCALCONTENT_PUBLIC)); ?></textarea><br />
                        <em>Check the <a href="https://apphourbooking.dwbooster.com/faq#q81" target="_blank">list of tags available for the contents</a>.</em>
                        <em><br />The following additional tags are available for the specific time listed: <b>%app_service% - %app_date% - %app_slot% - %app_quantity% - %app_status%</b> </em>
	    			</td>
	    		</tr>
                <tr valign="top">
	    	 		<th colspan="2" style="border-top: 1px dotted black">
	    				<label><?php esc_html_e('ADVANCED SETTINGS','appointment-hour-booking'); ?>:</label>
	    			</th>
                </tr>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Include admin blocked times?','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<select id="cp_cpappb_sch_admin_blockedt" name="cp_cpappb_sch_admin_blockedt">
	    					<option value=""  <?php if (get_option('cp_cpappb_sch_admin_blockedt','') != "Yes") echo 'selected'; ?> >No</option>
                            <option value="Yes"  <?php if (get_option('cp_cpappb_sch_admin_blockedt','') == 'Yes') echo 'selected'; ?>  >Yes</option>
	    				</select>
	    			</td>
	    		</tr>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Exclude calendar from schedule contents','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<input size="80" name="cp_cpappb_schcalcontent_exclude" value="<?php echo esc_attr(get_option('cp_cpappb_schcalcontent_exclude','')); ?>" /><br />
                        <em>Indicate the calendar ID to be excluded, ex: <strong>fieldname1</strong>. Comma separated for multiple IDs.</em>
	    			</td>
	    		</tr>
	    		<tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Other parameters','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
                        <textarea cols="80" rows="3" name="cp_cpappb_schcalcontent_otherparams"><?php echo esc_textarea(get_option('cp_cpappb_schcalcontent_otherparams','')); ?></textarea><br />
                        <em><a href="https://wordpress.dwbooster.com/demos/multi-view/17-selecting-hours-to-be-shown.html" target="_blank">Click for sample "Other Parameters"</a>.</em>
	    			</td>
	    		</tr>
	    	</tbody>
	    </table>
	    <input type="submit" value="<?php esc_html_e('Update Changes','appointment-hour-booking'); ?>" class="button button-primary" />
    </form>
	</div>
	</div>
</div>
<?php } ?>


<!-- TAB 7: MISC SETTINGS -->
<div class="ahb-tab<?php if ($gotab == 'miscsettings') echo ' tab-active'; ?>" data-tab="7">
	<div class="ahb-card">
	<div class="ahb-card-header">
		<h2><?php esc_html_e('Misc Settings','appointment-hour-booking'); ?></h2>
	</div>
	<div class="ahb-card-body">
    <form  method="post" action="" name="cpformconf7">
        <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
        <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
        <input name="gotab" type="hidden" value="miscsettings" />
	    <table class="form-table">
            <tbody>
                <tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Protect the forms against the spam bots','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<select id="cp_cpappb_honeypot" name="cp_cpappb_honeypot">
	    					<option value=""  <?php if (get_option('cp_cpappb_honeypot','') == "") echo 'selected'; ?> ><?php esc_html_e('No','appointment-hour-booking'); ?></option>
                            <option value="Yes"  <?php if (get_option('cp_cpappb_honeypot','') != '') echo 'selected'; ?>  ><?php esc_html_e('Yes','appointment-hour-booking'); ?></option>
	    				</select>
                        <br />
                       <?php esc_html_e('* Adds a hidden text field to the forms to trap the spam bots (honeypot feature).','appointment-hour-booking'); ?>
	    			</td>
	    		</tr>
                <tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Store user\'s IP address?','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<select id="cp_cpappb_storeip" name="cp_cpappb_storeip">
	    					<option value=""  <?php if (get_option('cp_cpappb_storeip', CP_APPBOOK_DEFAULT_track_IP) == "") echo 'selected'; ?> ><?php esc_html_e('No','appointment-hour-booking'); ?></option>
                            <option value="Yes"  <?php if (get_option('cp_cpappb_storeip',CP_APPBOOK_DEFAULT_track_IP) != '') echo 'selected'; ?>  ><?php esc_html_e('Yes','appointment-hour-booking'); ?></option>
	    				</select>
                        <br />
                        <em><?php esc_html_e('For IP anonymization and full privacy controls, see the "GDPR & Privacy" tab.', 'appointment-hour-booking'); ?></em>
	    			</td>
	    		</tr>
                <tr valign="top">
	    			<th scope="row">
	    				<label><?php esc_html_e('Language of the dashboard area','appointment-hour-booking'); ?></label>
	    			</th>
	    			<td>
	    				<select id="cp_cpappb_admin_language" name="cp_cpappb_admin_language">
	    					<option value=""  <?php if (get_option('cp_cpappb_admin_language', '') == '') echo 'selected'; ?> ><?php esc_html_e('Automatically detected from WordPress settings','appointment-hour-booking'); ?></option>
                            <option value="english"  <?php if (get_option('cp_cpappb_admin_language','') == 'english') echo 'selected'; ?>  >English</option>
	    				</select>     
                        <br />                         
	    			</td>
	    		</tr> 				
	    	</tbody>
	    </table>
	    <input type="submit" value="<?php esc_html_e('Update Changes','appointment-hour-booking'); ?>" class="button button-primary" />
    </form>
	</div>
	</div>
</div>


<!-- TAB 3 -->
<div class="ahb-tab<?php if ($gotab == 'css') echo ' tab-active'; ?>" data-tab="3">
	<div class="ahb-card">
	<div class="ahb-card-header">
		<h2><?php esc_html_e('Edit Styles','appointment-hour-booking'); ?></h2>
	</div>
	<div class="ahb-card-body">
	<p><?php esc_html_e('Use this area to add custom CSS styles. These styles will be safe even after updating the plugin.','appointment-hour-booking'); ?></p>
    <p><?php esc_html_e('For commonly used CSS styles please check the following FAQ section:','appointment-hour-booking'); ?> <a href="https://apphourbooking.dwbooster.com/faq#design">https://apphourbooking.dwbooster.com/faq#design</a></p>
    <form method="post" action="" name="cpformconf3">
         <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
         <input name="cfwpp_edit" type="hidden" value="css" />
         <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
         <input name="gotab" type="hidden" value="css" />
	     <div class="ahb-code-editor-container">
    	    <textarea name="editionarea" id="ahb_styles_container" style="width:100%;min-height:500px;"><?php if (get_option($cpid.'_CSS', '')) echo esc_textarea(base64_decode(get_option($cpid.'_CSS', ''))); else echo '/* Styles definition here */'; ?></textarea>
	     </div>
	     <input type="submit" value="<?php esc_html_e('Save Styles','appointment-hour-booking'); ?>" class="button button-primary" />
    </form>
	</div>
	</div>

   <div class="ahb-card">
	<div class="ahb-card-header">
		<h3><?php esc_html_e('Sample Styles','appointment-hour-booking'); ?></h3>
	</div>
	<div class="ahb-card-body">
		<div class="ahb-csssample-grid">

        <div class="ahb-csssample">
         <div class="ahb-csssampleheader">
           <?php esc_html_e('Make the calendar 100% width / responsive:','appointment-hour-booking'); ?>
         </div>
         <div class="ahb-csssamplecode">
           #fbuilder .ui-datepicker-inline { max-width:none !important; }
         </div>
        </div>

        <div class="ahb-csssample">
         <div class="ahb-csssampleheader">
           <?php esc_html_e('Hide the service drop-down:','appointment-hour-booking'); ?>
         </div>
         <div class="ahb-csssamplecode">
           .ahbfield_service { display: none }
         </div>
        </div>

        <div class="ahb-csssample">
         <div class="ahb-csssampleheader">
           <?php esc_html_e('Make the send button in a hover format:','appointment-hour-booking'); ?>
         </div>
         <div class="ahb-csssamplecode">
           .pbSubmit:hover {
               background-color: #4CAF50;
               color: white;
           }
         </div>
        </div>

        <div class="ahb-csssample">
         <div class="ahb-csssampleheader">
           <?php esc_html_e('Change the color of all form field labels:','appointment-hour-booking'); ?>
         </div>
         <div class="ahb-csssamplecode">
           #fbuilder, #fbuilder label, #fbuilder span { color: #00f; }
         </div>
        </div>

        <div class="ahb-csssample">
         <div class="ahb-csssampleheader">
           <?php esc_html_e('Change color of fonts into all fields','appointment-hour-booking'); ?>:
         </div>
         <div class="ahb-csssamplecode">
           #fbuilder input[type=text],
           #fbuilder textarea,
           #fbuilder select {
             color: #00f;
           }
         </div>
        </div>

        <div class="ahb-csssample">
         <div class="ahb-csssampleheader">
           <?php esc_html_e('Change the calendar header color:','appointment-hour-booking'); ?>
         </div>
         <div class="ahb-csssamplecode">
           #fbuilder .ui-datepicker-header { background:#6cc72b ; color:#444; text-shadow:none; }
         </div>
        </div>

        <div class="ahb-csssample">
         <div class="ahb-csssampleheader">
           <?php esc_html_e('Other styles:','appointment-hour-booking'); ?>
         </div>
         <div class="ahb-csssamplecode">
           <?php esc_html_e('For other styles check the design section in the FAQ:','appointment-hour-booking'); ?> <a href="https://apphourbooking.dwbooster.com/faq#design">https://apphourbooking.dwbooster.com/faq#design</a>
         </div>
        </div>

		</div>
	</div>
   </div>

</div>

<?php if ($is_admin) { ?>
<!-- TAB 4 -->
<div class="ahb-tab<?php if ($gotab == 'js') echo ' tab-active'; ?>" data-tab="4">
	<div class="ahb-card">
	<div class="ahb-card-header">
		<h2><?php esc_html_e('Edit Scripts','appointment-hour-booking'); ?></h2>
	</div>
	<div class="ahb-card-body">
	<p><?php esc_html_e('Use this area to add custom scripts. These scripts will be safe even after updating the plugin.','appointment-hour-booking'); ?></p>
    <form method="post" action="" name="cpformconf4">
         <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
         <input name="cfwpp_edit" type="hidden" value="js" />
         <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
         <input name="gotab" type="hidden" value="js" />
	     <div class="ahb-code-editor-container">
		     <textarea name="editionarea" id="ahb_javascript_container" style="width:100%;min-height:500px;"><?php  if (get_option($cpid.'_JS', '')) echo esc_textarea(base64_decode(get_option($cpid.'_JS', ''))); else echo '// Javascript code here'; ?></textarea>
	     </div>
	     <input type="submit" value="<?php esc_html_e('Save Scripts','appointment-hour-booking'); ?>" class="button button-primary" />
     </form>
	</div>
	</div>
</div>
<?php } ?>

<?php if ($is_admin) { ?>
<!-- TAB 8: GDPR & PRIVACY CONTROLS -->
<div class="ahb-tab<?php if ($gotab == 'gdprarea') echo ' tab-active'; ?>" data-tab="8">
    <?php
    $gdpr_ip_mode            = CP_AppBooking_GDPR::get_setting('ip_mode', 'anonymize');
    $gdpr_retention_days     = intval(CP_AppBooking_GDPR::get_setting('retention_days', 0));
    $gdpr_retention_action   = CP_AppBooking_GDPR::get_setting('retention_action', 'anonymize');
    $gdpr_erasure_action     = CP_AppBooking_GDPR::get_setting('erasure_action', 'anonymize');
    $gdpr_delete_uploads     = CP_AppBooking_GDPR::get_setting('delete_uploads', '1');
    $gdpr_ai_mode            = CP_AppBooking_GDPR::get_setting('ai_gdpr_mode', 'redact');
    $gdpr_captcha_cookieless = CP_AppBooking_GDPR::get_setting('captcha_cookieless', '1');
    ?>
    <div class="ahb-gdpr-card">
        <div class="ahb-gdpr-card-header">
            <div>
                <h2><span class="dashicons dashicons-lock" aria-hidden="true" style="font-size:18px;width:18px;height:18px;vertical-align:-3px;margin-right:4px;color:var(--ahb-primary);"></span><?php esc_html_e('GDPR & Privacy Controls', 'appointment-hour-booking'); ?></h2>
                <p style="margin:4px 0 0;color:#646970;"><?php esc_html_e('Manage IP anonymization, automated data retention, WordPress personal data export/erasure, cookie-less CAPTCHA, and external AI privacy.', 'appointment-hour-booking'); ?></p>
            </div>
            <div class="ahb-gdpr-links">
                <a href="<?php echo esc_url(admin_url('export-personal-data.php')); ?>" class="button"><?php esc_html_e('WP Data Export', 'appointment-hour-booking'); ?></a>
                <a href="<?php echo esc_url(admin_url('erase-personal-data.php')); ?>" class="button"><?php esc_html_e('WP Data Erasure', 'appointment-hour-booking'); ?></a>
                <a href="<?php echo esc_url(admin_url('options-privacy.php')); ?>" class="button"><?php esc_html_e('WP Privacy Guide', 'appointment-hour-booking'); ?></a>
            </div>
        </div>

        <form method="post" action="" name="cpformconf_gdpr">
            <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
            <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
            <input name="gotab" type="hidden" value="gdprarea" />

            <table class="form-table">
                <tbody>
                    <tr valign="top">
                        <th scope="row"><label for="gdpr_ip_mode"><?php esc_html_e('Visitor IP Address Storage', 'appointment-hour-booking'); ?></label></th>
                        <td>
                            <select id="gdpr_ip_mode" name="gdpr_ip_mode">
                                <option value="anonymize" <?php selected($gdpr_ip_mode, 'anonymize'); ?>><?php esc_html_e('Anonymize IP (Recommended — masks last octet / IPv6 suffix)', 'appointment-hour-booking'); ?></option>
                                <option value="none" <?php selected($gdpr_ip_mode, 'none'); ?>><?php esc_html_e('Do Not Store IP Addresses', 'appointment-hour-booking'); ?></option>
                                <option value="full" <?php selected($gdpr_ip_mode, 'full'); ?>><?php esc_html_e('Store Full IP Address (Legacy)', 'appointment-hour-booking'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Uses WordPress wp_privacy_anonymize_ip() before saving bookings or sending admin notifications.', 'appointment-hour-booking'); ?></p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row"><label for="gdpr_ai_mode"><?php esc_html_e('AI Reply Assistant Privacy (Pollinations.ai)', 'appointment-hour-booking'); ?></label></th>
                        <td>
                            <select id="gdpr_ai_mode" name="gdpr_ai_mode">
                                <option value="redact" <?php selected($gdpr_ai_mode, 'redact'); ?>><?php esc_html_e('Redact emails, phones & IPs before sending (Recommended)', 'appointment-hour-booking'); ?></option>
                                <option value="block" <?php selected($gdpr_ai_mode, 'block'); ?>><?php esc_html_e('Block external AI transmission completely', 'appointment-hour-booking'); ?></option>
                                <option value="allow" <?php selected($gdpr_ai_mode, 'allow'); ?>><?php esc_html_e('Send full booking message without redaction', 'appointment-hour-booking'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Prevents customer PII from being transmitted in third-party AI API requests.', 'appointment-hour-booking'); ?></p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row"><label for="gdpr_retention_days"><?php esc_html_e('Auto-Cleanup After (Days)', 'appointment-hour-booking'); ?></label></th>
                        <td>
                            <input type="number" min="0" id="gdpr_retention_days" name="gdpr_retention_days" value="<?php echo esc_attr($gdpr_retention_days); ?>" class="small-text" />
                            <p class="description"><?php esc_html_e('Set to 0 to disable. Runs daily via WP-Cron. Bookings with upcoming future appointment dates are never purged early.', 'appointment-hour-booking'); ?></p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row"><label for="gdpr_retention_action"><?php esc_html_e('Retention Cleanup Action', 'appointment-hour-booking'); ?></label></th>
                        <td>
                            <select id="gdpr_retention_action" name="gdpr_retention_action">
                                <option value="anonymize" <?php selected($gdpr_retention_action, 'anonymize'); ?>><?php esc_html_e('Anonymize PII (Keep slot & stats)', 'appointment-hour-booking'); ?></option>
                                <option value="delete" <?php selected($gdpr_retention_action, 'delete'); ?>><?php esc_html_e('Permanently Delete Records', 'appointment-hour-booking'); ?></option>
                            </select>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row"><label for="gdpr_erasure_action"><?php esc_html_e('WP Personal Data Eraser Behavior', 'appointment-hour-booking'); ?></label></th>
                        <td>
                            <select id="gdpr_erasure_action" name="gdpr_erasure_action">
                                <option value="anonymize" <?php selected($gdpr_erasure_action, 'anonymize'); ?>><?php esc_html_e('Anonymize PII (Preserve slot availability)', 'appointment-hour-booking'); ?></option>
                                <option value="delete" <?php selected($gdpr_erasure_action, 'delete'); ?>><?php esc_html_e('Permanently Delete Booking Rows', 'appointment-hour-booking'); ?></option>
                            </select>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row"><?php esc_html_e('Uploaded Files Cleanup', 'appointment-hour-booking'); ?></th>
                        <td>
                            <label style="font-weight:normal;">
                                <input type="checkbox" name="gdpr_delete_uploads" value="1" <?php checked($gdpr_delete_uploads, '1'); ?> />
                                <?php esc_html_e('Also delete customer-uploaded files from wp-content/uploads when erasing, anonymizing, or deleting bookings', 'appointment-hour-booking'); ?>
                            </label>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row"><?php esc_html_e('Cookie-less CAPTCHA Mode', 'appointment-hour-booking'); ?></th>
                        <td>
                            <label style="font-weight:normal;">
                                <input type="checkbox" name="gdpr_captcha_cookieless" value="1" <?php checked($gdpr_captcha_cookieless, '1'); ?> />
                                <?php esc_html_e('Enable Cookie-less CAPTCHA Mode (Transient-based)', 'appointment-hour-booking'); ?>
                            </label>
                            <p class="description"><?php esc_html_e('Validates CAPTCHA submissions using short-lived hashed WordPress transients and per-load client tokens—no PHPSESSID or rand_code cookies are set, and full-page caching stays intact.', 'appointment-hour-booking'); ?></p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row"><?php esc_html_e('GDPR Consent Checkboxes', 'appointment-hour-booking'); ?></th>
                        <td>
                            <p class="description" style="margin-top:0;"><?php esc_html_e('Add optional or required acceptance/GDPR checkboxes directly inside each booking form using the Form Builder. Their submitted values are automatically included in WordPress Personal Data Exports and erased/anonymized upon GDPR erasure requests.', 'appointment-hour-booking'); ?></p>
                        </td>
                    </tr>
                </tbody>
            </table>

            <p class="submit">
                <input type="submit" value="<?php esc_attr_e('Save Privacy Settings', 'appointment-hour-booking'); ?>" class="button button-primary" />
            </p>
        </form>
    </div>

    <div class="ahb-gdpr-card">
        <h3 style="margin-top:0;"><?php esc_html_e('Privacy Maintenance Utilities', 'appointment-hour-booking'); ?></h3>
        <p style="color:#646970;"><?php esc_html_e('Apply privacy rules retroactively to existing bookings in the database.', 'appointment-hour-booking'); ?></p>
        <div class="ahb-gdpr-utilities">
            <form method="post" action="" onsubmit="return confirm('<?php echo esc_js(__('Anonymize all stored IP addresses in existing bookings?', 'appointment-hour-booking')); ?>');">
                <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                <input name="gotab" type="hidden" value="gdprarea" />
                <input name="ahb_gdpr_action" type="hidden" value="purge_ips_anonymize" />
                <button type="submit" class="button"><?php esc_html_e('Anonymize All Stored IPs', 'appointment-hour-booking'); ?></button>
            </form>

            <form method="post" action="" onsubmit="return confirm('<?php echo esc_js(__('Permanently clear all IP addresses from existing bookings?', 'appointment-hour-booking')); ?>');">
                <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                <input name="gotab" type="hidden" value="gdprarea" />
                <input name="ahb_gdpr_action" type="hidden" value="purge_ips_clear" />
                <button type="submit" class="button"><?php esc_html_e('Clear All Stored IPs', 'appointment-hour-booking'); ?></button>
            </form>

            <form method="post" action="" onsubmit="return confirm('<?php echo esc_js(__('Run the configured retention cleanup right now?', 'appointment-hour-booking')); ?>');">
                <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                <input name="gotab" type="hidden" value="gdprarea" />
                <input name="ahb_gdpr_action" type="hidden" value="run_retention_now" />
                <button type="submit" class="button"><?php esc_html_e('Run Retention Cleanup Now', 'appointment-hour-booking'); ?></button>
            </form>
        </div>
    </div>
</div>
<?php } ?>
</div>
