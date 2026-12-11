<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( !is_admin() )
{
    echo 'Direct access not allowed.';
    exit;
}


$current_user_access = current_user_can('manage_options');

global $wpdb, $cpappb_addons_active_list, $cpappb_addons_objs_list;

$message = "";


if (isset($_GET['a']) && $_GET['a'] == '1' && $current_user_access)
{
    $this->verify_nonce (sanitize_text_field($_GET["anonce"]), 'cpappb_actions_list');
    define('CP_APPBOOK_DEFAULT_fp_from_email', get_the_author_meta('user_email', get_current_user_id()) );
    define('CP_APPBOOK_DEFAULT_fp_destination_emails', CP_APPBOOK_DEFAULT_fp_from_email);

    $wpdb->insert( $wpdb->prefix."cpappbk_forms", array(
                                      'form_name' => stripcslashes(sanitize_text_field($_GET["name"])),

                                      'form_structure' => CP_APPBOOK_DEFAULT_form_structure,

                                      'fp_from_email' => $this->get_option('fp_from_email', CP_APPBOOK_DEFAULT_fp_from_email),
                                      'fp_destination_emails' => $this->get_option('fp_destination_emails', CP_APPBOOK_DEFAULT_fp_destination_emails),
                                      'fp_subject' => $this->get_option('fp_subject', CP_APPBOOK_DEFAULT_fp_subject),
                                      'fp_inc_additional_info' => $this->get_option('fp_inc_additional_info', CP_APPBOOK_DEFAULT_fp_inc_additional_info),
                                      'fp_return_page' => $this->get_option('fp_return_page', CP_APPBOOK_DEFAULT_fp_return_page),
                                      'fp_message' => $this->get_option('fp_message', CP_APPBOOK_DEFAULT_fp_message),
                                      'fp_emailformat' => $this->get_option('fp_emailformat', CP_APPBOOK_DEFAULT_email_format),

                                      'cu_enable_copy_to_user' => $this->get_option('cu_enable_copy_to_user', CP_APPBOOK_DEFAULT_cu_enable_copy_to_user),
                                      'cu_user_email_field' => $this->get_option('cu_user_email_field', CP_APPBOOK_DEFAULT_cu_user_email_field),
                                      'cu_subject' => $this->get_option('cu_subject', CP_APPBOOK_DEFAULT_cu_subject),
                                      'cu_message' => $this->get_option('cu_message', CP_APPBOOK_DEFAULT_cu_message),
                                      'cu_emailformat' => $this->get_option('cu_emailformat', CP_APPBOOK_DEFAULT_email_format),

                                      'vs_text_is_required' => $this->get_option('vs_text_is_required', CP_APPBOOK_DEFAULT_vs_text_is_required),
                                      'vs_text_maxapp' => $this->get_option('vs_text_maxapp', CP_APPBOOK_DEFAULT_vs_text_maxapp),
                                      'vs_text_is_email' => $this->get_option('vs_text_is_email', CP_APPBOOK_DEFAULT_vs_text_is_email),
                                      'vs_text_datemmddyyyy' => $this->get_option('vs_text_datemmddyyyy', CP_APPBOOK_DEFAULT_vs_text_datemmddyyyy),
                                      'vs_text_dateddmmyyyy' => $this->get_option('vs_text_dateddmmyyyy', CP_APPBOOK_DEFAULT_vs_text_dateddmmyyyy),
                                      'vs_text_number' => $this->get_option('vs_text_number', CP_APPBOOK_DEFAULT_vs_text_number),
                                      'vs_text_digits' => $this->get_option('vs_text_digits', CP_APPBOOK_DEFAULT_vs_text_digits),
                                      'vs_text_max' => $this->get_option('vs_text_max', CP_APPBOOK_DEFAULT_vs_text_max),
                                      'vs_text_min' => $this->get_option('vs_text_min', CP_APPBOOK_DEFAULT_vs_text_min),

                                      'cv_enable_captcha' => $this->get_option('cv_enable_captcha', CP_APPBOOK_DEFAULT_cv_enable_captcha),
                                      'cv_width' => $this->get_option('cv_width', CP_APPBOOK_DEFAULT_cv_width),
                                      'cv_height' => $this->get_option('cv_height', CP_APPBOOK_DEFAULT_cv_height),
                                      'cv_chars' => $this->get_option('cv_chars', CP_APPBOOK_DEFAULT_cv_chars),
                                      'cv_font' => $this->get_option('cv_font', CP_APPBOOK_DEFAULT_cv_font),
                                      'cv_min_font_size' => $this->get_option('cv_min_font_size', CP_APPBOOK_DEFAULT_cv_min_font_size),
                                      'cv_max_font_size' => $this->get_option('cv_max_font_size', CP_APPBOOK_DEFAULT_cv_max_font_size),
                                      'cv_noise' => $this->get_option('cv_noise', CP_APPBOOK_DEFAULT_cv_noise),
                                      'cv_noise_length' => $this->get_option('cv_noise_length', CP_APPBOOK_DEFAULT_cv_noise_length),
                                      'cv_background' => $this->get_option('cv_background', CP_APPBOOK_DEFAULT_cv_background),
                                      'cv_border' => $this->get_option('cv_border', CP_APPBOOK_DEFAULT_cv_border),
                                      'cv_text_enter_valid_captcha' => $this->get_option('cv_text_enter_valid_captcha', CP_APPBOOK_DEFAULT_cv_text_enter_valid_captcha)
                                     )
                      );

    echo "<script>document.location='?page=cp_apphourbooking&cal=".intval($wpdb->insert_id)."';</script>";
}
else if (isset($_GET['u']) && $_GET['u'] != '' && $current_user_access)
{
    $this->verify_nonce (sanitize_text_field($_GET["anonce"]), 'cpappb_actions_list');
    $wpdb->query( $wpdb->prepare('UPDATE `'.$wpdb->prefix.'cpappbk_forms` SET form_name=%s WHERE id=%d', sanitize_text_field($_GET["name"]), sanitize_text_field($_GET['u'])) ); 
    $message = "Item updated";
}
else if (isset($_GET['d']) && $_GET['d'] != '' && $current_user_access)
{
    $this->verify_nonce (sanitize_text_field($_GET["anonce"]), 'cpappb_actions_list');
    $wpdb->query( $wpdb->prepare('DELETE FROM `'.$wpdb->prefix.'cpappbk_forms` WHERE id=%d', sanitize_text_field($_GET['d'])) ); 
    $message = "Item deleted";
} else if (isset($_GET['c']) && $_GET['c'] != '' && $current_user_access)
{
    $this->verify_nonce (sanitize_text_field($_GET["anonce"]), 'cpappb_actions_list');
    $myrows = $wpdb->get_row( $wpdb->prepare("SELECT * FROM ".$wpdb->prefix."cpappbk_forms WHERE id=%d", sanitize_text_field($_GET['c']) ) , ARRAY_A); 
    unset($myrows["id"]);
    $myrows["form_name"] = 'Cloned: '.$myrows["form_name"];
    $wpdb->insert( $wpdb->prefix.'cpappbk_forms', $myrows);
    $message = "Item duplicated/cloned";
}

if (isset($_GET["confirm"]))
    $message = 'Settings updated';

$nonce = wp_create_nonce( 'cpappb_actions_list' );

?>
<div class="wrap ahb-admin-wrap">
<div class="ahb-header">
	<div class="ahb-header-main">
		<h1><?php echo esc_html($this->plugin_name); ?></h1>
		<p class="ahb-header-subtitle"><?php esc_html_e('Manage your booking calendars, schedules, orders, and shortcodes.','appointment-hour-booking'); ?></p>
	</div>
	<div class="ahb-header-actions">
		<a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter.'_settings')); ?>" class="button"><?php esc_html_e('General Settings','appointment-hour-booking'); ?></a>
		<a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter.'_support')); ?>" class="button"><?php esc_html_e('Help','appointment-hour-booking'); ?></a>
	</div>
</div>
<hr class="wp-header-end">

<?php if ($message) echo "<div id='setting-error-settings_updated' class='updated'><h2>".esc_html($message)."</h2></div>"; ?>

<script type="text/javascript">

 function cp_addItem()
 {
    var calname = document.getElementById("cp_itemname").value;
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&anonce=<?php echo esc_js($nonce); ?>&a=1&r='+Math.random()+'&name='+encodeURIComponent(calname);
    return false;
 }

 function cp_updateItem(id)
 {
    var inp   = document.getElementById("calname_" + id);
    var disp  = document.getElementById("caldisp_" + id);
    var edit  = document.getElementById("caledit_" + id);
    var errEl = document.getElementById("calerr_" + id);
    if (!inp) return;

    var calname = (inp.value || '').trim();
    if (errEl) { errEl.textContent = ''; errEl.style.display = 'none'; }

    if (calname === '') {
        if (errEl) {
            errEl.textContent = '<?php echo esc_js(__('Name cannot be empty.','appointment-hour-booking')); ?>';
            errEl.style.display = 'block';
        }
        inp.focus();
        return;
    }

    if (calname === (inp.defaultValue || '').trim()) {
        ahbCancelRename(id);
        return;
    }

    var saveBtn   = edit ? edit.querySelector('.ahb-rename-save') : null;
    var cancelBtn = edit ? edit.querySelector('.ahb-rename-cancel') : null;
    var origSave  = saveBtn ? saveBtn.textContent : '';

    inp.disabled = true;
    if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = '<?php echo esc_js(__('Saving...','appointment-hour-booking')); ?>'; }
    if (cancelBtn) { cancelBtn.disabled = true; }

    jQuery.post(ajaxurl, {
        action: 'cpappb_rename_form',
        nonce: '<?php echo esc_js($nonce); ?>',
        form_id: id,
        form_name: calname
    }, function(response) {
        inp.disabled = false;
        if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = origSave; }
        if (cancelBtn) { cancelBtn.disabled = false; }

        if (response && response.success && response.data) {
            var updatedName = response.data.form_name;
            inp.value = updatedName;
            inp.defaultValue = updatedName;
            if (disp) {
                var linkEl = disp.querySelector('.ahb-cal-name-link');
                if (linkEl) linkEl.textContent = updatedName;
                if (edit) edit.classList.remove('is-editing');
                disp.classList.remove('is-hidden');

                var oldBadge = disp.querySelector('.ahb-inline-saved-check');
                if (oldBadge) oldBadge.remove();
                var chk = document.createElement('span');
                chk.className = 'ahb-inline-saved-check';
                chk.textContent = '\u2713 <?php echo esc_js(__('Saved','appointment-hour-booking')); ?>';
                disp.appendChild(chk);
                setTimeout(function() { if (chk.parentNode) chk.parentNode.removeChild(chk); }, 2000);
            }
        } else {
            var msg = (response && response.data) ? response.data : '<?php echo esc_js(__('Could not rename calendar.','appointment-hour-booking')); ?>';
            if (errEl) { errEl.textContent = msg; errEl.style.display = 'block'; }
            inp.focus();
        }
    }).fail(function() {
        inp.disabled = false;
        if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = origSave; }
        if (cancelBtn) { cancelBtn.disabled = false; }
        if (errEl) {
            errEl.textContent = '<?php echo esc_js(__('Network error while renaming.','appointment-hour-booking')); ?>';
            errEl.style.display = 'block';
        }
    });
 }

 function cp_cloneItem(id)
 {
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&anonce=<?php echo esc_js($nonce); ?>&c='+id+'&r='+Math.random();
 }

 function cp_manageSettings(id)
 {
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal='+id+'&r='+Math.random();
 }

 function cp_publish(id)
 {
     document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&pwizard=1&cal='+id+'&r='+Math.random();
 }

 function cp_addbk(id)
 {
     document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&addbk=1&cal='+id+'&r='+Math.random();
 }

 function cp_blocktimes(id)
 {
     document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&blocktimes=1&cal='+id+'&r='+Math.random();
 }

 function cp_viewMessages(id)
 {
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal='+id+'&list=1&r='+Math.random();
 }

 function cp_viewSchedule(id)
 {
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal='+id+'&schedule=1&calendarview=1&r='+Math.random();
 }

 function cp_viewReport(id)
 {
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal='+id+'&report=1&r='+Math.random();
 }

 function cp_deleteItem(id)
 {
    if (confirm('<?php echo esc_js(__('Are you sure that you want to delete this item?','appointment-hour-booking')); ?>'))
    {
        document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&anonce=<?php echo esc_js($nonce); ?>&d='+id+'&r='+Math.random();
    }
 }

 function ahbStartRename(id)
 {
    ahbCloseAllDropdowns();
    var disp = document.getElementById('caldisp_' + id);
    var edit = document.getElementById('caledit_' + id);
    var inp  = document.getElementById('calname_' + id);
    if (disp) disp.classList.add('is-hidden');
    if (edit) edit.classList.add('is-editing');
    if (inp) { inp.focus(); inp.select(); }
 }

 function ahbCancelRename(id)
 {
    var disp  = document.getElementById('caldisp_' + id);
    var edit  = document.getElementById('caledit_' + id);
    var inp   = document.getElementById('calname_' + id);
    var errEl = document.getElementById('calerr_' + id);
    if (inp && inp.defaultValue !== undefined) inp.value = inp.defaultValue;
    if (errEl) { errEl.textContent = ''; errEl.style.display = 'none'; }
    if (edit) edit.classList.remove('is-editing');
    if (disp) disp.classList.remove('is-hidden');
 }

 function ahbRenameKeydown(event, id)
 {
    if (event.key === 'Enter') {
        event.preventDefault();
        cp_updateItem(id);
    } else if (event.key === 'Escape') {
        event.preventDefault();
        ahbCancelRename(id);
    }
 }

 function ahbCloseAllDropdowns(exceptId)
 {
    var drops = document.querySelectorAll('.ahb-dropdown.is-open');
    for (var i = 0; i < drops.length; i++) {
        if (!exceptId || drops[i].id !== exceptId) {
            drops[i].classList.remove('is-open');
            var btn = drops[i].querySelector('.ahb-dropdown-toggle');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
    }
 }

 function ahbToggleDropdown(event, id)
 {
    event.stopPropagation();
    var wrap = document.getElementById('ahb_drop_' + id);
    if (!wrap) return;
    var willOpen = !wrap.classList.contains('is-open');
    ahbCloseAllDropdowns('ahb_drop_' + id);
    wrap.classList.toggle('is-open', willOpen);
    var btn = wrap.querySelector('.ahb-dropdown-toggle');
    if (btn) btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
 }

 function ahbCopyListShortcode(btn)
 {
    var text = btn.getAttribute('data-shortcode') || '';
    if (!text) return;
    var labelEl = btn.querySelector('.ahb-sc-text');
    var origText = labelEl ? labelEl.textContent : text;

    function showCopied() {
        btn.classList.add('is-copied');
        if (labelEl) labelEl.textContent = '<?php echo esc_js(__('Copied!','appointment-hour-booking')); ?>';
        setTimeout(function() {
            btn.classList.remove('is-copied');
            if (labelEl) labelEl.textContent = origText;
        }, 1600);
    }

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(showCopied).catch(fallback);
    } else {
        fallback();
    }

    function fallback() {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); showCopied(); } catch (e) {}
        document.body.removeChild(ta);
    }
 }

 document.addEventListener('click', function() { ahbCloseAllDropdowns(); });
 document.addEventListener('keydown', function(e) { if (e.key === 'Escape') ahbCloseAllDropdowns(); });

</script>

<?php if ($current_user_access) { ?>
<div class="ahb-section-container">
	<form class="ahb-section ahb-new-calendar-bar" onsubmit="return cp_addItem();">
		<label for="cp_itemname"><?php esc_html_e('New Calendar','appointment-hour-booking'); ?></label>
		<input type="text" name="cp_itemname" id="cp_itemname" placeholder="<?php esc_attr_e('Enter calendar name...','appointment-hour-booking'); ?>" class="ahb-new-calendar" />
		<input type="submit" class="button button-primary" value="<?php esc_attr_e('Add New','appointment-hour-booking'); ?>" />
	</form>
</div>
<?php } ?>

<div class="ahb-card ahb-card--overflow-visible">
	<div class="ahb-card-header">
		<h2><?php esc_html_e('Calendars List','appointment-hour-booking'); ?></h2>
	</div>

	<table class="ahb-calendars-list">
	<thead>
	<tr>
		<th><?php esc_html_e('ID','appointment-hour-booking'); ?></th>
		<th><?php esc_html_e('Form Name','appointment-hour-booking'); ?></th>
		<th><?php esc_html_e('Actions','appointment-hour-booking'); ?></th>
		<th><?php esc_html_e('Shortcode','appointment-hour-booking'); ?></th>
	</tr>
	</thead>
	<tbody>
<?php

  $current_user = wp_get_current_user();
  $myrows = $wpdb->get_results( "SELECT * FROM ".$wpdb->prefix."cpappbk_forms" );
  $booking_counts = array();
  $count_rows = $wpdb->get_results(
      $wpdb->prepare(
          "SELECT formid, COUNT(id) AS cnt FROM {$wpdb->prefix}cpappbk_messages WHERE notifyto <> %s GROUP BY formid",
          $this->blocked_by_admin_indicator
      )
  );
  if ( is_array( $count_rows ) ) {
      foreach ( $count_rows as $cr ) {
          $booking_counts[ intval( $cr->formid ) ] = intval( $cr->cnt );
      }
  }

  foreach ($myrows as $item)
  {
   $options = !empty($item->cp_user_access) ? unserialize($item->cp_user_access) : array();
   if (!is_array($options))
       $options = array();

   if ($current_user_access || @in_array($current_user->ID, $options))
   {
       $cal_id = intval($item->id);
       $can_edit_settings = ($current_user_access || @$item->cp_user_access_settings == 'true');
       $cal_bookings = isset($booking_counts[$cal_id]) ? $booking_counts[$cal_id] : 0;
       $sc_text = '[' . $this->shorttag . ' id="' . $cal_id . '"]';
?>
	<tr>
		<td class="firstcol"><?php echo $cal_id; ?></td>
		<td>
			<div class="ahb-cal-name-display" id="caldisp_<?php echo $cal_id; ?>">
				<?php if ($can_edit_settings) { ?>
					<a href="javascript:void(0);" class="ahb-cal-name-link" onclick="cp_manageSettings(<?php echo $cal_id; ?>);"><?php echo esc_html($item->form_name); ?></a>
				<?php } else { ?>
					<span class="ahb-cal-name-link"><?php echo esc_html($item->form_name); ?></span>
				<?php } ?>
				<?php if ($current_user_access) { ?>
					<button type="button" class="ahb-inline-edit-trigger" onclick="ahbStartRename(<?php echo $cal_id; ?>);" title="<?php esc_attr_e('Rename calendar','appointment-hour-booking'); ?>" aria-label="<?php esc_attr_e('Rename calendar','appointment-hour-booking'); ?>"><span class="dashicons dashicons-edit" aria-hidden="true"></span></button>
				<?php } ?>
			</div>
			<?php if ($current_user_access) { ?>
			<div class="ahb-cal-name-edit" id="caledit_<?php echo $cal_id; ?>">
				<div class="ahb-cal-name-edit-row">
					<input type="text" class="ahb-cal-name-input" name="calname_<?php echo $cal_id; ?>" id="calname_<?php echo $cal_id; ?>" value="<?php echo esc_attr($item->form_name); ?>" onkeydown="ahbRenameKeydown(event, <?php echo $cal_id; ?>);" />
					<button type="button" class="button button-primary ahb-rename-save" name="calupdate_<?php echo $cal_id; ?>" onclick="cp_updateItem(<?php echo $cal_id; ?>);"><?php esc_html_e('Save','appointment-hour-booking'); ?></button>
					<button type="button" class="button ahb-rename-cancel" onclick="ahbCancelRename(<?php echo $cal_id; ?>);"><?php esc_html_e('Cancel','appointment-hour-booking'); ?></button>
				</div>
				<div class="ahb-inline-error" id="calerr_<?php echo $cal_id; ?>" role="alert"></div>
			</div>
			<?php } ?>
		</td>
		<td>
			<div class="ahb-cal-actions">
<?php if ($can_edit_settings) { ?>
				<button class="button button-primary" type="button" name="calmanage_<?php echo $cal_id; ?>" onclick="cp_manageSettings(<?php echo $cal_id; ?>);"><?php esc_html_e('Edit','appointment-hour-booking'); ?></button>
<?php } ?>
				<button class="button button-primary2" type="button" name="calmessages_<?php echo $cal_id; ?>" onclick="cp_viewMessages(<?php echo $cal_id; ?>);">
					<span><?php esc_html_e('Booking Orders','appointment-hour-booking'); ?></span>
					<span class="ahb-count-badge"><?php echo intval($cal_bookings); ?></span>
				</button>
				<button class="button button-primary2" type="button" name="calschedule_<?php echo $cal_id; ?>" onclick="cp_viewSchedule(<?php echo $cal_id; ?>);"><?php esc_html_e('Schedule','appointment-hour-booking'); ?></button>
<?php if ($current_user_access) { ?>
				<button class="button" type="button" name="calpublish_<?php echo $cal_id; ?>" onclick="cp_publish(<?php echo $cal_id; ?>);"><?php esc_html_e('Publish','appointment-hour-booking'); ?></button>
<?php } ?>
				<div class="ahb-dropdown" id="ahb_drop_<?php echo $cal_id; ?>">
					<button type="button" class="button ahb-dropdown-toggle" aria-expanded="false" onclick="ahbToggleDropdown(event, <?php echo $cal_id; ?>);">
						<span><?php esc_html_e('More','appointment-hour-booking'); ?></span>
						<svg class="ahb-chevron-icon" width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="2.5 4.25 6 7.75 9.5 4.25"/></svg>
					</button>
					<div class="ahb-dropdown-menu" role="menu">
						<button type="button" class="ahb-dropdown-item" name="caladdbk_<?php echo $cal_id; ?>" onclick="cp_addbk(<?php echo $cal_id; ?>);">
							<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
							<span><?php esc_html_e('Add Booking','appointment-hour-booking'); ?></span>
						</button>
						<button type="button" class="ahb-dropdown-item" name="calblocktimes_<?php echo $cal_id; ?>" onclick="cp_blocktimes(<?php echo $cal_id; ?>);">
							<span class="dashicons dashicons-clock" aria-hidden="true"></span>
							<span><?php esc_html_e('Block Times','appointment-hour-booking'); ?></span>
						</button>
						<button type="button" class="ahb-dropdown-item" name="calreport_<?php echo $cal_id; ?>" onclick="cp_viewReport(<?php echo $cal_id; ?>);">
							<span class="dashicons dashicons-chart-bar" aria-hidden="true"></span>
							<span><?php esc_html_e('Stats','appointment-hour-booking'); ?></span>
						</button>
<?php if ($current_user_access) { ?>
						<div class="ahb-dropdown-divider"></div>
						<button type="button" class="ahb-dropdown-item" onclick="ahbStartRename(<?php echo $cal_id; ?>);">
							<span class="dashicons dashicons-edit" aria-hidden="true"></span>
							<span><?php esc_html_e('Rename','appointment-hour-booking'); ?></span>
						</button>
						<button type="button" class="ahb-dropdown-item" name="calclone_<?php echo $cal_id; ?>" onclick="cp_cloneItem(<?php echo $cal_id; ?>);">
							<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
							<span><?php esc_html_e('Clone','appointment-hour-booking'); ?></span>
						</button>
						<div class="ahb-dropdown-divider"></div>
						<button type="button" class="ahb-dropdown-item is-danger" name="caldelete_<?php echo $cal_id; ?>" onclick="cp_deleteItem(<?php echo $cal_id; ?>);">
							<span class="dashicons dashicons-trash" aria-hidden="true"></span>
							<span><?php esc_html_e('Delete','appointment-hour-booking'); ?></span>
						</button>
<?php } ?>
					</div>
				</div>
			</div>
		</td>
		<td class="lastcol">
			<button type="button" class="ahb-shortcode-copy" data-shortcode="<?php echo esc_attr($sc_text); ?>" onclick="ahbCopyListShortcode(this);" title="<?php esc_attr_e('Click to copy shortcode','appointment-hour-booking'); ?>">
				<span class="ahb-sc-text"><?php echo esc_html($sc_text); ?></span>
				<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
			</button>
		</td>
	</tr>
<?php
    }
   }
?>
	</tbody>
	</table>
</div>

<div id="normal-sortables" class="meta-box-sortables">
<?php if ($current_user_access) { ?>
<?php
	if( count( $cpappb_addons_active_list ) )
	{
		foreach( $cpappb_addons_active_list as $addon_id ) if( isset( $cpappb_addons_objs_list[ $addon_id ] ) ) 
        {
            $settingsblock_safe = $cpappb_addons_objs_list[ $addon_id ]->get_addon_settings();
            echo $settingsblock_safe; // phpcs:ignore WordPress.Security.EscapeOutput
        }
	}
?>
<?php } ?>
</div>

<div class="ahb-footer-links">
	<a href="https://apphourbooking.dwbooster.com/contact-us" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Request Custom Modifications','appointment-hour-booking'); ?></a>
	<span class="ahb-footer-sep">&middot;</span>
	<a href="https://wordpress.org/support/plugin/appointment-hour-booking#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Free Support','appointment-hour-booking'); ?></a>
	<span class="ahb-footer-sep">&middot;</span>
	<a href="<?php echo esc_attr($this->plugin_URL); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Help','appointment-hour-booking'); ?></a>
</div>
</div>