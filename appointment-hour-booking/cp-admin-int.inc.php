<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

$this->item = isset( $_GET['cal'] ) ? intval( $_GET['cal'] ) : 0;

$current_user = wp_get_current_user();
$current_user_access = current_user_can( 'edit_pages' );

if ( ! is_admin() || ! $this->check_current_user_access_settings( $this->item ) ) {
    echo 'Direct access not allowed.';
    exit;
}

$this->option_buffered_item = false;
$this->option_buffered_id = -1;

define('CP_APPBOOK_DEFAULT_fp_from_email', get_the_author_meta('user_email', get_current_user_id()) );
define('CP_APPBOOK_DEFAULT_fp_destination_emails', CP_APPBOOK_DEFAULT_fp_from_email);

if ( 'POST' == $_SERVER['REQUEST_METHOD'] && isset( $_POST[$this->prefix.'_post_options'] ) )
    echo "<div id='setting-error-settings_updated' class='updated'> <h2>Settings saved.</h2></div>";

$nonce = wp_create_nonce( 'cpappb_actions_admin_form_' . intval( $this->item ) );

?>
<script type="text/javascript">
    function update_cpappb_option()
    {
        var seloption = document.cpformconf.fp_emailtomethod.selectedIndex;
        if (seloption == 0)
        {
            document.getElementById("cpappb_destemails").style.display = '';
            document.getElementById("cpappb_dropemails").style.display = 'none';
        }
        else
        {
            document.getElementById("cpappb_destemails").style.display = 'none';
            document.getElementById("cpappb_dropemails").style.display = '';
        }
    }

	jQuery(function(){
		var $ = jQuery;
		$(document).on('click', '.ahb-step', function(){
			var s = $(this).data('step');
			ahbGoToStep(s);
		});

		window['ahbGoToStep'] = function(s){
			$('.ahb-step.ahb-step-active').removeClass('ahb-step-active');
			$('.ahb-step[data-step="'+s+'"]').addClass('ahb-step-active');
			$('.ahb-adintsection.ahb-adintsection-active').removeClass('ahb-adintsection-active');
			$('.ahb-adintsection[data-step="'+s+'"]').addClass('ahb-adintsection-active');
			var $container = $('.ahb-adintsection-container').first();
			if ($container.length) {
				var adminBarH = $('#wpadminbar').length ? $('#wpadminbar').outerHeight() : 0;
				var $sticky   = $('#topadminsection');
				var stickyH   = ($sticky.length && $sticky.css('position') === 'sticky') ? $sticky.outerHeight() : 0;
				var targetTop = Math.max(0, Math.floor($container.offset().top - adminBarH - stickyH - 12));
				if ($(window).scrollTop() > targetTop) {
					$(window).scrollTop(targetTop);
				}
			}
		};
	});

</script>
<div class="wrap ahb-admin-wrap">
<form method="post" action="" name="cpformconf">
<input name="anonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
<input name="<?php echo esc_attr($this->prefix); ?>_post_options" type="hidden" value="1" />
<input name="<?php echo esc_attr($this->prefix); ?>_id" type="hidden" value="<?php echo intval($this->item); ?>" />
<input type="hidden" name="templates" id="templates" value="<?php echo esc_attr( json_encode( $this->available_templates() ) ); ?>" />

<div id="topadminsection" class="ahb-header ahb-sticky-header">
	<div class="ahb-header-main">
		<h1><?php esc_html_e('Edit','appointment-hour-booking'); ?> &mdash; <?php echo esc_html($this->get_option('form_name','Calendar')); ?></h1>
	</div>
	<div class="ahb-header-actions">
		<span id="ahb_unsaved_badge" class="ahb-unsaved-badge" role="status" aria-live="polite">
			<span class="ahb-unsaved-dot" aria-hidden="true"></span>
			<?php esc_html_e('Unsaved changes','appointment-hour-booking'); ?>
		</span>
		<input type="submit" class="button" value="<?php esc_attr_e('Save & Continue','appointment-hour-booking'); ?>" />
		<?php if ($current_user_access) { ?>
			<input type="submit" class="button button-primary" name="savepublish" value="<?php esc_attr_e('Save & Publish','appointment-hour-booking'); ?>" />
		<?php } ?>
		<input type="submit" class="button button-primary ahb-save-btn" name="savereturn" value="<?php esc_attr_e('Save & Return','appointment-hour-booking'); ?>" />
		<a href="<?php print esc_attr(admin_url('admin.php?page='.$this->menu_parameter));?>" class="ahb-return-link">&larr; <?php esc_html_e('Return to list','appointment-hour-booking'); ?></a>
	</div>
</div>

<div class="ahb-adintsection-container">
	<div class="ahb-breadcrumb">
		<div class="ahb-step ahb-step-active" data-step="1">
			<i>1</i>
			<label><?php esc_html_e('Editor','appointment-hour-booking'); ?></label>
		</div>
		<div class="ahb-step" data-step="2">
			<i>2</i>
			<label><?php esc_html_e('General Settings','appointment-hour-booking'); ?></label>
		</div>
		<div class="ahb-step" data-step="3">
			<i>3</i>
			<label><?php esc_html_e('Notification Emails','appointment-hour-booking'); ?></label>
		</div>
		<div class="ahb-step" data-step="4">
			<i>4</i>
			<label><?php esc_html_e('Antispam','appointment-hour-booking'); ?></label>
		</div>
		<div class="ahb-step" data-step="5">
			<i>5</i>
			<label><?php esc_html_e('Reports','appointment-hour-booking'); ?></label>
		</div>
        <div class="ahb-step" data-step="6">
			<i>6</i>
			<label><?php esc_html_e('Add Ons','appointment-hour-booking'); ?></label>
		</div>
	</div>



    <div class="ahb-adintsection ahb-adintsection-active" data-step="1">
       <div class="inside">

         <input type="hidden" name="form_structure" id="form_structure" size="180" value="<?php echo str_replace('"','&quot;',str_replace("\r","",str_replace("\n","",esc_attr($this->cleanJSON($this->admin_process_json($this->get_option('form_structure', CP_APPBOOK_DEFAULT_form_structure))))))); // phpcs:ignore WordPress.Security.EscapeOutput
         ?>" />

         <script type="text/javascript">
           if (typeof jQuery === "undefined") {
               // This code won't be used in most cases. This code is for preventing problems in wrong WP themes and conflicts with third party plugins.
              document.write ("<"+"script type='text/javascript' src='https://ajax.googleapis.com/ajax/libs/jquery/1.7.2/jquery.min.js'></"+"script>");
              document.write ("<"+"script type='text/javascript' src='https://ajax.googleapis.com/ajax/libs/jqueryui/1.8.20/jquery-ui.min.js'></"+"script>");
           }
           $easyFormQuery = jQuery.noConflict();
           if (typeof $easyFormQuery == 'undefined' || typeof $fbuilderloadedflag == 'undefined')
           {
              // This code won't be used in most cases. This code is for preventing problems in wrong WP themes and conflicts with third party plugins.
              document.write ("<"+"script type='text/javascript' src='https://ajax.googleapis.com/ajax/libs/jqueryui/1.8.20/jquery-ui.min.js'></"+"script>");
              document.write ("<"+"script type='text/javascript' src='<?php echo esc_js($this->get_site_url( true ).'/?cp_cpappb_resources=admin'); ?>'></"+"script>");
           }
         </script>

         <script>

             $easyFormQuery(document).ready(function() {
                var f = $easyFormQuery("#fbuilder").fbuilder();
    		    window['cff_form'] = f;
                f.fBuild.loadData("form_structure", "templates");
                window['ahb_builder_ready'] = true;

                $easyFormQuery("#saveForm").click(function() {
                    f.fBuild.saveData("form_structure");
                });
             });
            var randcaptcha = 1;
            function generateCaptcha()
            {
               try
               {
                   var d=new Date();
                   var f = document.cpformconf;
                   var qs = "&width="+f.cv_width.value;
                   qs += "&height="+f.cv_height.value;
                   qs += "&letter_count="+f.cv_chars.value;
                   qs += "&min_size="+f.cv_min_font_size.value;
                   qs += "&max_size="+f.cv_max_font_size.value;
                   qs += "&noise="+f.cv_noise.value;
                   qs += "&noiselength="+f.cv_noise_length.value;
                   qs += "&bcolor="+f.cv_background.value.replace('#','');
                   qs += "&border="+f.cv_border.value.replace('#','');
                   qs += "&font="+f.cv_font.options[f.cv_font.selectedIndex].value;
                   qs += "&r="+(randcaptcha++);
                   
                   document.getElementById("captchaimg").src = "<?php echo esc_js( esc_url_raw( $this->fixurl( $this->get_site_url(true), $this->prefix.'_captcha=captcha&inAdmin=1&preview=1' ) ) ); ?>" + qs;
               } catch (e) {}
            }
            

         </script>

         <div class="form-builder">

             <div class="column width50 ctrlsColumn">
                 <div id="tabs">
         			<ul>
         				<li><a href="#cptabs-1"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e('Add a Field','appointment-hour-booking'); ?></a></li>
         				<li><a href="#cptabs-2"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span> <?php esc_html_e('Field Settings','appointment-hour-booking'); ?></a></li>
         				<li><a href="#cptabs-3"><span class="dashicons dashicons-feedback" aria-hidden="true"></span> <?php esc_html_e('Form Settings','appointment-hour-booking'); ?></a></li>
         			</ul>
         			<div id="cptabs-1"></div>
         			<div id="cptabs-2"></div>
         			<div id="cptabs-3"></div>
         		</div>
             </div>
             <div class="columnr width50 padding10" id="fbuilder">
                 <div class="ahb-fb-canvas-inner">
                     <div id="formheader"></div>
                     <div id="fieldlist"></div>
                 </div>
             </div>
             <div class="clearer"></div>

         </div>
      </div>
      <div class="ahb-buttons-container">
          <input type="submit" value="<?php esc_html_e('Save Changes and Continue Editing','appointment-hour-booking'); ?>" class="button button-primary" />
      </div>

      <div class="ahb-callout is-warning">
          <div>
              <p><?php echo wp_kses( 
                          __( '<strong>In this version</strong> the form builder supports <strong>calendar, text, email and acceptance checkbox fields</strong>.', 'appointment-hour-booking' ), 
                          array(
                              'strong' => array(),
                          ) 
                      ); ?></p>
              <p><button type="button" class="button button-primary" onclick="window.open('<?php echo esc_js($this->plugin_download_URL); ?>?src=activatebtn');"><?php esc_html_e('Activate the FULL form builder','appointment-hour-booking'); ?></button></p>
              <p><strong><?php esc_html_e('The full set of fields also supports:','appointment-hour-booking'); ?></strong></p>
              <ul>
                  <li><strong>Conditional Logic</strong>: Hide/show fields based in previous selections.</li>
                  <li>File <strong>uploads</strong>, <strong>Multi-page</strong> forms.</li>
                  <li><strong>Payments integration</strong> with PayPal Standard, PayPal Pro, Stripe, Authorize.net, Skrill, Mollie / iDeal, TargetPay / iDeal, SagePay, RedSys TPV and Sage Payments.</li>
                  <li><strong><a href="?page=cp_apphourbooking_addons">Full set of addons</a></strong> (iCal sync, SMS, reminders, cancellation opts, reCaptcha, MailChimp, ...), <strong>fields</strong> and <strong>validations</strong>.</li>
              </ul>
          </div>
      </div>
      
      <!-- TEXT DEFINITIONS -->
      <div class="ahb-section-intro">
          <h2><?php esc_html_e('Labels and Texts','appointment-hour-booking'); ?></h2>
          <p class="ahb-help-text"><?php esc_html_e('Customize button labels, validation error messages, and front-end calendar phrases for this booking form.','appointment-hour-booking'); ?></p>
      </div>

      <div class="ahb-settings-group">
         <h3 class='hndle'><span><?php esc_html_e('Button Labels','appointment-hour-booking'); ?></span></h3>
         <div class="ahb-edit-grid-2">
            <div class="ahb-edit-field">
               <label for="vs_text_submitbtn"><?php esc_html_e('Submit button label','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_submitbtn" name="vs_text_submitbtn" value="<?php $label = ($this->get_option('vs_text_submitbtn', 'Submit')); echo esc_attr($label==''?'Submit':$label); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_pageof"><?php esc_html_e('Page {0} of {0} text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_pageof" name="vs_text_pageof" value="<?php $label = ($this->get_option('vs_text_pageof', 'Page {0} of {0}')); echo esc_attr($label==''?'Page {0} of {0}':$label); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_previousbtn"><?php esc_html_e('Previous page button label','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_previousbtn" name="vs_text_previousbtn" value="<?php $label = ($this->get_option('vs_text_previousbtn', 'Previous')); echo esc_attr($label==''?'Previous':$label); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_nextbtn"><?php esc_html_e('Next page button label','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_nextbtn" name="vs_text_nextbtn" value="<?php $label = $this->get_option('vs_text_nextbtn', 'Next'); echo esc_attr($label==''?'Next':$label); ?>" />
            </div>
         </div>
         <p class="ahb-help-text ahb-texts-tip">
            <?php esc_html_e('Tip: Use','appointment-hour-booking'); ?> <code>.pbSubmit</code> <?php esc_html_e('in the','appointment-hour-booking'); ?> <a href="?page=cp_apphourbooking_settings&amp;gotab=css"><?php esc_html_e('CSS customization area','appointment-hour-booking'); ?></a> <?php esc_html_e('to style the submit button, or check the','appointment-hour-booking'); ?> <a href="https://apphourbooking.dwbooster.com/faq/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('FAQ','appointment-hour-booking'); ?></a> <?php esc_html_e('for styling samples.','appointment-hour-booking'); ?>
         </p>
      </div>

      <div class="ahb-settings-group">
         <h3 class='hndle'><span><?php esc_html_e('Error messages for validation rules','appointment-hour-booking'); ?></span></h3>
         <div class="ahb-edit-grid-2">
            <div class="ahb-edit-field">
               <label for="vs_text_is_required"><?php esc_html_e('"is required" text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_is_required" name="vs_text_is_required" value="<?php echo esc_attr($this->get_option('vs_text_is_required', CP_APPBOOK_DEFAULT_vs_text_is_required)); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_is_email"><?php esc_html_e('"is email" text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_is_email" name="vs_text_is_email" value="<?php echo esc_attr($this->get_option('vs_text_is_email', CP_APPBOOK_DEFAULT_vs_text_is_email)); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="cv_text_enter_valid_captcha"><?php esc_html_e('"is valid captcha" text','appointment-hour-booking'); ?></label>
               <input type="text" id="cv_text_enter_valid_captcha" name="cv_text_enter_valid_captcha" value="<?php echo esc_attr($this->get_option('cv_text_enter_valid_captcha', CP_APPBOOK_DEFAULT_cv_text_enter_valid_captcha)); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_datemmddyyyy"><?php esc_html_e('"is valid date (mm/dd/yyyy)" text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_datemmddyyyy" name="vs_text_datemmddyyyy" value="<?php echo esc_attr($this->get_option('vs_text_datemmddyyyy', CP_APPBOOK_DEFAULT_vs_text_datemmddyyyy)); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_dateddmmyyyy"><?php esc_html_e('"is valid date (dd/mm/yyyy)" text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_dateddmmyyyy" name="vs_text_dateddmmyyyy" value="<?php echo esc_attr($this->get_option('vs_text_dateddmmyyyy', CP_APPBOOK_DEFAULT_vs_text_dateddmmyyyy)); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_number"><?php esc_html_e('"is number" text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_number" name="vs_text_number" value="<?php echo esc_attr($this->get_option('vs_text_number', CP_APPBOOK_DEFAULT_vs_text_number)); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_digits"><?php esc_html_e('"only digits" text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_digits" name="vs_text_digits" value="<?php echo esc_attr($this->get_option('vs_text_digits', CP_APPBOOK_DEFAULT_vs_text_digits)); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_max"><?php esc_html_e('"under maximum" text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_max" name="vs_text_max" value="<?php echo esc_attr($this->get_option('vs_text_max', CP_APPBOOK_DEFAULT_vs_text_max)); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_min"><?php esc_html_e('"over minimum" text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_min" name="vs_text_min" value="<?php echo esc_attr($this->get_option('vs_text_min', CP_APPBOOK_DEFAULT_vs_text_min)); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_maxapp"><?php esc_html_e('"Max appointments allowed message" text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_maxapp" name="vs_text_maxapp" value="<?php echo esc_attr($this->get_option('vs_text_maxapp', CP_APPBOOK_DEFAULT_vs_text_maxapp)); ?>" />
            </div>
         </div>
      </div>

      <div class="ahb-settings-group">
         <h3 class='hndle'><span><?php esc_html_e('Other Texts','appointment-hour-booking'); ?></span></h3>
         <div class="ahb-edit-grid-2">
            <div class="ahb-edit-field">
               <label for="vs_text_quantity"><?php esc_html_e('"Quantity" field label','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_quantity" name="vs_text_quantity" value="<?php echo esc_attr($this->get_option_not_empty('vs_text_quantity', 'Quantity')); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_cancel"><?php esc_html_e('"Cancel" link label','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_cancel" name="vs_text_cancel" value="<?php echo esc_attr($this->get_option_not_empty('vs_text_cancel', 'Cancel')); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_cost"><?php esc_html_e('"Cost" label','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_cost" name="vs_text_cost" value="<?php echo esc_attr($this->get_option_not_empty('vs_text_cost', 'Cost')); ?>" />
            </div>
            <div class="ahb-edit-field">
               <label for="vs_text_nomore"><?php esc_html_e('"No more slots available." text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_nomore" name="vs_text_nomore" value="<?php echo esc_attr($this->get_option_not_empty('vs_text_nomore', 'No more slots available.')); ?>" />
            </div>
            <div class="ahb-edit-field ahb-edit-field--full">
               <label for="vs_text_nmore"><?php esc_html_e('"Selected time is no longer available..." text','appointment-hour-booking'); ?></label>
               <input type="text" id="vs_text_nmore" name="vs_text_nmore" value="<?php echo esc_attr($this->get_option_not_empty('vs_text_nmore', 'Selected time is no longer available. Please select a different time.')); ?>" />
            </div>
         </div>
      </div>

      <div class="ahb-step-footer">
         <div class="ahb-buttons-group">
            <input type="submit" name="savereturn" value="<?php esc_attr_e('Save and Return','appointment-hour-booking'); ?>" class="button button-primary" />
            <?php if ($current_user_access) { ?><input type="submit" name="savepublish" value="<?php esc_attr_e('Save and Publish','appointment-hour-booking'); ?>" class="button button-primary" /><?php } ?>
            <input type="button" value="<?php esc_attr_e('Next Step - General Settings >','appointment-hour-booking'); ?>" class="button" onclick="ahbGoToStep(2);" />
         </div>
      </div>
     </div>


     <div class="ahb-adintsection" data-step="2">
      
      <div class="inside">


         <?php
            $ahb_return_url        = (string) $this->get_option('fp_return_page', CP_APPBOOK_DEFAULT_fp_return_page);
            $ahb_can_create_pages  = current_user_can( 'edit_pages' );
            $ahb_can_publish_pages = current_user_can( 'publish_pages' );
            $ahb_existing_pages    = get_pages( array(
                'post_status' => array( 'publish', 'draft', 'private' ),
                'sort_column' => 'post_title',
                'sort_order'  => 'ASC',
            ) );
            $ahb_norm_return_url   = untrailingslashit( strtolower( trim( $ahb_return_url ) ) );
            $ahb_home_url_norm     = untrailingslashit( strtolower( trim( (string) home_url() ) ) );
            $ahb_site_url_norm     = untrailingslashit( strtolower( trim( (string) get_site_url() ) ) );
            $ahb_is_home_redirect  = ( '' !== $ahb_norm_return_url && ( $ahb_norm_return_url === $ahb_home_url_norm || $ahb_norm_return_url === $ahb_site_url_norm ) );
            $ahb_front_page_id     = intval( get_option( 'page_on_front', 0 ) );
            $ahb_matched_page_id   = 0;
            $ahb_matched_view_url  = '';
            $ahb_matched_edit_url  = '';
            $ahb_matched_status    = '';

            if ( ! empty( $ahb_existing_pages ) && '' !== $ahb_norm_return_url ) {
                foreach ( $ahb_existing_pages as $ahb_pg ) {
                    $pg_link_norm = untrailingslashit( strtolower( trim( (string) get_permalink( $ahb_pg->ID ) ) ) );
                    if ( $pg_link_norm === $ahb_norm_return_url ) {
                        $ahb_matched_page_id  = intval( $ahb_pg->ID );
                        $ahb_matched_status   = (string) $ahb_pg->post_status;
                        $ahb_matched_view_url = ( 'publish' === $ahb_pg->post_status ) ? get_permalink( $ahb_pg->ID ) : get_preview_post_link( $ahb_pg->ID );
                        $ahb_matched_edit_url = get_edit_post_link( $ahb_pg->ID, 'raw' );
                        break;
                    }
                }
            }
         ?>
         <div class="ahb-settings-group" id="ahb_thankyou_settings_card">
         <h3 class='hndle'><span><?php esc_html_e('Confirmation / Thank you page','appointment-hour-booking'); ?></span></h3>
         <table class="form-table">
            <tr valign="top">
            <th scope="row"><label for="ahb_return_page_select"><?php esc_html_e('Select Existing Page','appointment-hour-booking'); ?></label></th>
            <td>
                <div class="ahb-ty-picker-row">
                    <select id="ahb_return_page_select" class="ahb-ty-select">
                        <option value=""><?php esc_html_e('-- Custom / External URL --','appointment-hour-booking'); ?></option>
                        <?php foreach ( $ahb_existing_pages as $ahb_pg ) :
                            $pg_title  = '' !== trim( $ahb_pg->post_title ) ? $ahb_pg->post_title : sprintf( __( '(no title) #%d', 'appointment-hour-booking' ), $ahb_pg->ID );
                            $pg_suffix = ( 'publish' !== $ahb_pg->post_status ) ? ' [' . ucfirst( $ahb_pg->post_status ) . ']' : '';
                            $pg_link   = get_permalink( $ahb_pg->ID );
                            $pg_view   = ( 'publish' === $ahb_pg->post_status ) ? $pg_link : get_preview_post_link( $ahb_pg->ID );
                            $pg_edit   = get_edit_post_link( $ahb_pg->ID, 'raw' );
                        ?>
                            <option
                                value="<?php echo intval( $ahb_pg->ID ); ?>"
                                data-url="<?php echo esc_attr( $pg_link ); ?>"
                                data-view-url="<?php echo esc_attr( $pg_view ); ?>"
                                data-edit-url="<?php echo esc_attr( $pg_edit ); ?>"
                                data-status="<?php echo esc_attr( $ahb_pg->post_status ); ?>"
                                <?php selected( intval( $ahb_pg->ID ), $ahb_matched_page_id ); ?>
                            ><?php echo esc_html( $pg_title . $pg_suffix ); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <?php if ( $ahb_can_create_pages ) : ?>
                        <button type="button" id="ahb_ty_open_btn" class="button">
                            <span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
                            <span><?php esc_html_e('Create Thank You Page','appointment-hour-booking'); ?></span>
                        </button>
                    <?php endif; ?>

                    <a id="ahb_ty_view_link" href="<?php echo esc_url( $ahb_matched_view_url ? $ahb_matched_view_url : $ahb_return_url ); ?>" target="_blank" rel="noopener noreferrer" class="button<?php echo ( '' === trim( $ahb_return_url ) ) ? ' ahb-hidden' : ''; ?>"><?php esc_html_e('View','appointment-hour-booking'); ?></a>
                    <a id="ahb_ty_edit_link" href="<?php echo esc_url( $ahb_matched_edit_url ); ?>" target="_blank" rel="noopener noreferrer" class="button<?php echo ( ! $ahb_matched_page_id || ! $ahb_matched_edit_url ) ? ' ahb-hidden' : ''; ?>"><?php esc_html_e('Edit Page','appointment-hour-booking'); ?></a>
                </div>

                <div id="ahb_ty_homepage_hint" class="ahb-callout is-warning ahb-ty-inline-hint<?php echo ( ! $ahb_is_home_redirect || ( $ahb_matched_page_id > 0 && $ahb_matched_page_id !== $ahb_front_page_id ) ) ? ' ahb-hidden' : ''; ?>">
                    <p><?php esc_html_e('Currently redirecting customers to your site homepage. Pick a dedicated confirmation page above or click "Create Thank You Page" to build one in seconds.','appointment-hour-booking'); ?></p>
                </div>

                <div id="ahb_ty_draft_hint" class="ahb-callout is-warning ahb-ty-inline-hint<?php echo ( 'draft' !== $ahb_matched_status ) ? ' ahb-hidden' : ''; ?>">
                    <p><?php esc_html_e('The selected page is currently a Draft. Remember to publish it in WordPress so customers can view it after booking.','appointment-hour-booking'); ?></p>
                </div>

                <div id="ahb_ty_feedback" class="ahb-callout is-success ahb-ty-inline-hint ahb-hidden" role="status" aria-live="polite"></div>

                <?php if ( $ahb_can_create_pages ) : ?>
                <div id="ahb_ty_creator_panel" class="ahb-subpanel ahb-ty-creator-panel ahb-hidden" aria-hidden="true">
                    <div class="ahb-ty-creator-head">
                        <strong><?php esc_html_e('Create a New Confirmation / Thank You Page','appointment-hour-booking'); ?></strong>
                        <span class="ahb-help-text"><?php esc_html_e('Creates a WordPress page and automatically links its URL below.','appointment-hour-booking'); ?></span>
                    </div>

                    <div class="ahb-ty-creator-field">
                        <label for="ahb_ty_title"><?php esc_html_e('Page Title','appointment-hour-booking'); ?></label>
                        <input type="text" id="ahb_ty_title" class="large-text ahb-ty-creator-input" value="<?php echo esc_attr__( 'Booking Confirmed — Thank You', 'appointment-hour-booking' ); ?>" placeholder="<?php esc_attr_e('e.g. Booking Confirmed — Thank You','appointment-hour-booking'); ?>" />
                    </div>

                    <div class="ahb-ty-creator-field">
                        <label for="ahb_ty_message"><?php esc_html_e('Confirmation Message','appointment-hour-booking'); ?></label>
                        <textarea id="ahb_ty_message" class="large-text ahb-ty-creator-input" rows="3"><?php echo esc_textarea( __( "Thank you for your booking! Your appointment request has been received and a confirmation email has been sent to your inbox.\n\nIf you need to make any changes, please contact us.", 'appointment-hour-booking' ) ); ?></textarea>
                    </div>

                    <div class="ahb-ty-creator-options">
                        <div class="ahb-ty-creator-status">
                            <label for="ahb_ty_status"><?php esc_html_e('Status','appointment-hour-booking'); ?></label>
                            <select id="ahb_ty_status" class="ahb-ty-creator-input">
                                <?php if ( $ahb_can_publish_pages ) : ?>
                                    <option value="publish" selected="selected"><?php esc_html_e('Publish Immediately (Recommended)','appointment-hour-booking'); ?></option>
                                <?php endif; ?>
                                <option value="draft" <?php selected( ! $ahb_can_publish_pages ); ?>><?php esc_html_e('Save as Draft','appointment-hour-booking'); ?></option>
                            </select>
                        </div>
                        <div class="ahb-ty-creator-checks">
                            <label class="ahb-fb-check-row">
                                <input type="checkbox" id="ahb_ty_home_btn" class="ahb-ty-creator-input" value="1" checked="checked" />
                                <span><?php esc_html_e('Include a "Return to Home" button','appointment-hour-booking'); ?></span>
                            </label>
                            <label class="ahb-fb-check-row">
                                <input type="checkbox" id="ahb_ty_autosave" class="ahb-ty-creator-input" value="1" checked="checked" />
                                <span><?php esc_html_e('Save this URL to calendar settings immediately','appointment-hour-booking'); ?></span>
                            </label>
                        </div>
                    </div>

                    <div id="ahb_ty_error" class="ahb-callout is-danger ahb-ty-inline-hint ahb-hidden" role="alert"></div>

                    <div class="ahb-ty-creator-actions">
                        <button type="button" id="ahb_ty_create_submit" class="button button-primary"><?php esc_html_e('Create & Select Page','appointment-hour-booking'); ?></button>
                        <button type="button" id="ahb_ty_cancel_btn" class="button"><?php esc_html_e('Cancel','appointment-hour-booking'); ?></button>
                    </div>
                </div>
                <?php endif; ?>
            </td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="fp_return_page"><?php esc_html_e('Destination URL','appointment-hour-booking'); ?></label></th>
            <td>
                <input type="text" id="fp_return_page" name="fp_return_page" size="70" value="<?php echo esc_attr( $ahb_return_url ); ?>" />
                <br /><em><?php esc_html_e('Auto-filled when you pick or create a WordPress page above, or paste any custom / external URL where visitors are redirected after booking.','appointment-hour-booking'); ?></em>
            </td>
            </tr>
         </table>
         </div>

         <div class="ahb-settings-group">
         <h3 class='hndle'><span><?php esc_html_e('Booking Status','appointment-hour-booking'); ?></span></h3>
         <table class="form-table">
            <tr valign="top">
            <th scope="row"><?php esc_html_e('Default status of new bookings','appointment-hour-booking'); ?></th>
            <td><?php $this->render_status_box('defaultstatus',$this->get_option('defaultstatus', ''));  ?>
            <br /><em><?php esc_html_e('Only "Approved" items are taken in account for the availability verification.','appointment-hour-booking'); ?></em></td>
            </tr>
            <tr valign="top">
            <th scope="row"><?php esc_html_e('Default status of paid bookings','appointment-hour-booking'); ?></th>
            <td><?php $this->render_status_box('defaultpaidstatus',$this->get_option('defaultpaidstatus', ''));  ?>
            <br /><em><?php esc_html_e('If a payment add-on is enabled the booking will be changed to this status after the payment.','appointment-hour-booking'); ?></em></td>
            </tr>
         </table>
         </div> 
         <div class="ahb-settings-group">
         <h3 class='hndle'><span><?php esc_html_e('Global Calendar Settings','appointment-hour-booking'); ?></span></h3>
         <table class="form-table">
            <tr valign="top">
            <th scope="row"><label for="date_format"><?php esc_html_e('Date Format','appointment-hour-booking'); ?></label></th>
            <td><?php $v = $this->get_option('date_format','mm/dd/yy'); ?>
               <select name="date_format" id="date_format">
    		   <option <?php if ($v == '' || $v == 'mm/dd/yy') echo 'selected'; ?> value="mm/dd/yy">Default - mm/dd/yyyy</option>
               <option <?php if ($v == 'dd/mm/yy') echo 'selected'; ?> value="dd/mm/yy">dd/mm/yyyy</option>
               <option <?php if ($v == 'mm.dd.yy') echo 'selected'; ?> value="mm.dd.yy">mm.dd.yyyy</option>
               <option <?php if ($v == 'dd.mm.yy') echo 'selected'; ?> value="dd.mm.yy">dd.mm.yyyy</option>
    		   <option <?php if ($v == 'yy-mm-dd') echo 'selected'; ?> value="yy-mm-dd">ISO 8601 - yyyy-mm-dd</option>
    		   <option <?php if ($v == 'd M, y') echo 'selected'; ?> value="d M, y">Short (UK) - d M, yy</option>
               <option <?php if ($v == 'M d, yy') echo 'selected'; ?> value="M d, yy">Short - M d, yy</option>
    		   <option <?php if ($v == 'd MM, y') echo 'selected'; ?> value="d MM, y">Medium (UK) - d MM, yy</option>
               <option <?php if ($v == 'MM d, yy') echo 'selected'; ?> value="MM d, yy">Medium - MM d, yy</option>
    		   <option <?php if ($v == 'DD, d MM, yy') echo 'selected'; ?> value="DD, d MM, yy">Full (UK) - DD, d MM, yyyy</option>
               <option <?php if ($v == 'DD, MM d, yy') echo 'selected'; ?> value="DD, MM d, yy">Full - DD, MM d, yyyy</option>
        	   </select>
            </td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="calendar_language"><?php esc_html_e('Calendar Language','appointment-hour-booking'); ?></label></th>
            <td><?php $v = $this->get_option('calendar_language',''); ?>
               <select name="calendar_language" id="calendar_language">
    <option <?php if ($v == '') echo 'selected'; ?> value=""> - auto-detect - </option>
    <option <?php if ($v == 'af') echo 'selected'; ?> value="af">Afrikaans</option>
    <option <?php if ($v == 'sq') echo 'selected'; ?> value="sq">Albanian</option>
    <option <?php if ($v == 'ar') echo 'selected'; ?> value="ar">Arabic</option>
    <option <?php if ($v == 'ar_DZ') echo 'selected'; ?> value="ar_DZ">Arabic (Algeria)</option>
    <option <?php if ($v == 'hy_AM') echo 'selected'; ?> value="hy_AM">Armenian</option>
    <option <?php if ($v == 'az') echo 'selected'; ?> value="az">Azerbaijani</option>
    <option <?php if ($v == 'eu') echo 'selected'; ?> value="eu">Basque</option>
    <option <?php if ($v == 'bs_BA') echo 'selected'; ?> value="bs_BA">Bosnian</option>
    <option <?php if ($v == 'bg_BG') echo 'selected'; ?> value="bg_BG">Bulgarian</option>
    <option <?php if ($v == 'be_BY') echo 'selected'; ?> value="be_BY">Byelorussian (Belarusian)</option>
    <option <?php if ($v == 'km') echo 'selected'; ?> value="km">Cambodian</option>
    <option <?php if ($v == 'ca') echo 'selected'; ?> value="ca">Catalan</option>
    <option <?php if ($v == 'zh_HK') echo 'selected'; ?> value="zh_HK">Chinese (Hong Kong SAR)</option>
    <option <?php if ($v == 'zh_CN') echo 'selected'; ?> value="zh_CN">Chinese (PRC)</option>
    <option <?php if ($v == 'zh_TW') echo 'selected'; ?> value="zh_TW">Chinese (Taiwan)</option>
    <option <?php if ($v == 'hr') echo 'selected'; ?> value="hr">Croatian</option>
    <option <?php if ($v == 'cs_CZ') echo 'selected'; ?> value="cs_CZ">Czech</option>
    <option <?php if ($v == 'da_DK') echo 'selected'; ?> value="da_DK">Danish</option>
    <option <?php if ($v == 'nl_NL') echo 'selected'; ?> value="nl_NL">Dutch</option>
    <option <?php if ($v == 'nl_BE') echo 'selected'; ?> value="nl_BE">Dutch - Belgium</option>
    <option <?php if ($v == 'en_AU') echo 'selected'; ?> value="en_AU">English (Australia)</option>
    <option <?php if ($v == 'en_NZ') echo 'selected'; ?> value="en_NZ">English (New Zealand)</option>
    <option <?php if ($v == 'en_GB') echo 'selected'; ?> value="en_GB">English (United Kingdom)</option>
    <option <?php if ($v == 'eo_EO') echo 'selected'; ?> value="eo">Esperanto</option>
    <option <?php if ($v == 'et') echo 'selected'; ?> value="et">Estonian</option>
    <option <?php if ($v == 'fo') echo 'selected'; ?> value="fo">Faeroese</option>
    <option <?php if ($v == 'fa_IR') echo 'selected'; ?> value="fa_IR">Farsi</option>
    <option <?php if ($v == 'fi') echo 'selected'; ?> value="fi">Finnish</option>
    <option <?php if ($v == 'fr_FR') echo 'selected'; ?> value="fr_FR">French</option>
    <option <?php if ($v == 'fr_CA') echo 'selected'; ?> value="fr_CA">French (Canada)</option>
    <option <?php if ($v == 'fr_CH') echo 'selected'; ?> value="fr_CH">French (Switzerland)</option>
    <option <?php if ($v == 'gl_ES') echo 'selected'; ?> value="gl_ES">Galician</option>
    <option <?php if ($v == 'ka_GE') echo 'selected'; ?> value="ka_GE">Georgian</option>
    <option <?php if ($v == 'de_DE') echo 'selected'; ?> value="de_DE">German</option>
    <option <?php if ($v == 'el') echo 'selected'; ?> value="el">Greek</option>
    <option <?php if ($v == 'he_IL') echo 'selected'; ?> value="he_IL">Hebrew</option>
    <option <?php if ($v == 'hi_IN') echo 'selected'; ?> value="hi_IN">Hindi</option>
    <option <?php if ($v == 'hu_HU') echo 'selected'; ?> value="hu_HU">Hungarian</option>
    <option <?php if ($v == 'is') echo 'selected'; ?> value="is">Icelandic</option>
    <option <?php if ($v == 'id_ID') echo 'selected'; ?> value="id_ID">Indonesian</option>
    <option <?php if ($v == 'it_IT') echo 'selected'; ?> value="it_IT">Italian</option>
    <option <?php if ($v == 'it_CH') echo 'selected'; ?> value="it_CH">Italian (Switzerland)</option>
    <option <?php if ($v == 'ja') echo 'selected'; ?> value="ja">Japanese</option>
    <option <?php if ($v == 'kk') echo 'selected'; ?> value="kk">Kazakh</option>
    <option <?php if ($v == 'ky') echo 'selected'; ?> value="ky">Kirghiz</option>
    <option <?php if ($v == 'ko_KR') echo 'selected'; ?> value="ko_KR">Korean</option>
    <option <?php if ($v == 'lv') echo 'selected'; ?> value="lv">Latvian (Lettish)</option>
    <option <?php if ($v == 'lt_LT') echo 'selected'; ?> value="lt_LT">Lithuanian</option>
    <option <?php if ($v == 'lb') echo 'selected'; ?> value="lb">Luxembourgish</option>
    <option <?php if ($v == 'mk_MK') echo 'selected'; ?> value="mk_MK">Macedonian</option>
    <option <?php if ($v == 'ms_MY') echo 'selected'; ?> value="ms_MY">Malay</option>
    <option <?php if ($v == 'ml_IN') echo 'selected'; ?> value="ml_IN">Malayalam</option>
    <option <?php if ($v == 'no') echo 'selected'; ?> value="no">Norwegian</option>
    <option <?php if ($v == 'nb_NO') echo 'selected'; ?> value="nb_NO">Norwegian (Bokm&aring;l)</option>
    <option <?php if ($v == 'nn') echo 'selected'; ?> value="nn">Norwegian Nynorsk</option>
    <option <?php if ($v == 'pl_PL') echo 'selected'; ?> value="pl_PL">Polish</option>
    <option <?php if ($v == 'pt_PT') echo 'selected'; ?> value="pt_PT">Portuguese</option>
    <option <?php if ($v == 'pt_BR') echo 'selected'; ?> value="pt_BR">Portuguese (Brazil)</option>
    <option <?php if ($v == 'rm') echo 'selected'; ?> value="rm">Rhaeto-Romance</option>
    <option <?php if ($v == 'ro_RO') echo 'selected'; ?> value="ro_RO">Romanian</option>
    <option <?php if ($v == 'ru_RU') echo 'selected'; ?> value="ru_RU">Russian</option>
    <option <?php if ($v == 'sr_SR') echo 'selected'; ?> value="sr_SR">Serbian</option>
    <option <?php if ($v == 'sk_SK') echo 'selected'; ?> value="sk_SK">Slovak</option>
    <option <?php if ($v == 'sl_SI') echo 'selected'; ?> value="sl_SI">Slovenian</option>
    <option <?php if ($v == 'es_ES') echo 'selected'; ?> value="es_ES">Spanish</option>
    <option <?php if ($v == 'sv_SE') echo 'selected'; ?> value="sv_SE">Swedish</option>
    <option <?php if ($v == 'tj') echo 'selected'; ?> value="tj">Tajikistan</option>
    <option <?php if ($v == 'ta') echo 'selected'; ?> value="ta">Tamil</option>
    <option <?php if ($v == 'th') echo 'selected'; ?> value="th">Thai</option>
    <option <?php if ($v == 'tr_TR') echo 'selected'; ?> value="tr_TR">Turkish</option>
    <option <?php if ($v == 'uk') echo 'selected'; ?> value="uk">Ukrainian</option>
    <option <?php if ($v == 'vi') echo 'selected'; ?> value="vi">Vietnamese</option>
    <option <?php if ($v == 'cy_GB') echo 'selected'; ?> value="cy_GB">Welsh/UK</option>
    </select>
            </td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="display_emails_endtime"><?php esc_html_e('Include appointment end-time in the confirmation emails?','appointment-hour-booking'); ?></label></th>
            <td>
              <?php $option = $this->get_option('display_emails_endtime', ''); ?>
              <select name="display_emails_endtime" id="display_emails_endtime">
               <option value=""<?php if ($option == '') echo ' selected'; ?>><?php esc_html_e('Yes','appointment-hour-booking'); ?></option>
               <option value="false"<?php if ($option == 'false') echo ' selected'; ?>><?php esc_html_e('No','appointment-hour-booking'); ?></option>
              </select>
            </td>
            </tr>
         </table>
         </div>

         <?php
            global $cpappb_addons_objs_list, $cpappb_addons_active_list;
            $ahb_active_payment_addons = array();
            if ( ! empty( $cpappb_addons_active_list ) && is_array( $cpappb_addons_active_list ) && ! empty( $cpappb_addons_objs_list ) && is_array( $cpappb_addons_objs_list ) ) {
                foreach ( $cpappb_addons_active_list as $ahb_addon_id ) {
                    if ( isset( $cpappb_addons_objs_list[ $ahb_addon_id ] ) ) {
                        $ahb_addon_obj = $cpappb_addons_objs_list[ $ahb_addon_id ];
                        $ahb_addon_cat = isset( $ahb_addon_obj->category ) ? trim( (string) $ahb_addon_obj->category ) : '';
                        if ( '' !== $ahb_addon_cat && stripos( $ahb_addon_cat, 'payment' ) !== false ) {
                            $ahb_active_payment_addons[] = is_callable( array( $ahb_addon_obj, 'get_addon_name' ) )
                                ? $ahb_addon_obj->get_addon_name()
                                : $ahb_addon_id;
                        }
                    }
                }
            }
            $ahb_has_payment_addon = ! empty( $ahb_active_payment_addons );
            $ahb_payment_count     = count( $ahb_active_payment_addons );
         ?>
         <div class="ahb-settings-group ahb-collapsible-card<?php echo $ahb_has_payment_addon ? ' is-open' : ''; ?>" id="ahb_payment_integration_card">
            <button type="button" class="ahb-collapsible-toggle" aria-expanded="<?php echo $ahb_has_payment_addon ? 'true' : 'false'; ?>" aria-controls="ahb_payment_integration_body">
               <span class="ahb-collapsible-title-wrap">
                  <span class="ahb-collapsible-title"><?php esc_html_e('Payment Integration Settings','appointment-hour-booking'); ?></span>
                  <?php if ( $ahb_has_payment_addon ) : ?>
                     <span class="ahb-pill is-approved" title="<?php echo esc_attr( implode( ', ', $ahb_active_payment_addons ) ); ?>"><?php echo esc_html( sprintf( _n( '%d payment add-on active', '%d payment add-ons active', $ahb_payment_count, 'appointment-hour-booking' ), $ahb_payment_count ) ); ?></span>
                  <?php else : ?>
                     <span class="ahb-pill"><?php esc_html_e('Optional','appointment-hour-booking'); ?></span>
                  <?php endif; ?>
               </span>
               <span class="ahb-collapsible-meta">
                  <span class="ahb-collapsible-hint"><?php echo $ahb_has_payment_addon ? esc_html__('Click to collapse','appointment-hour-booking') : esc_html__('Click to configure','appointment-hour-booking'); ?></span>
                  <span class="dashicons dashicons-arrow-down-alt2 ahb-collapsible-chevron" aria-hidden="true"></span>
               </span>
            </button>
            <div class="ahb-collapsible-body" id="ahb_payment_integration_body">
               <table class="form-table">
                  <tr valign="top">
                  <th scope="row"><label for="product_name"><?php esc_html_e('Product name at payment page','appointment-hour-booking'); ?></label></th>
                  <td><input type="text" id="product_name" name="product_name" size="40" value="<?php echo esc_attr($this->get_option('product_name', 'Booking')); ?>" /></td>
                  </tr>
                  <tr valign="top">
                  <th scope="row"><label for="pay_later_label"><?php esc_html_e('Label of "Pay Later" option (if enabled)','appointment-hour-booking'); ?></label></th>
                  <td><input type="text" id="pay_later_label" name="pay_later_label" size="40" value="<?php echo esc_attr($this->get_option('pay_later_label', 'Pay later')); ?>" /></td>
                  </tr>
               </table>
               <?php if ( $ahb_has_payment_addon ) : ?>
                  <p class="ahb-help-text" style="margin:6px 0 0 0;"><?php echo esc_html( sprintf( __( 'Active payment add-on(s): %s.', 'appointment-hour-booking' ), implode( ', ', $ahb_active_payment_addons ) ) ); ?> <a href="javascript:void(0);" onclick="ahbGoToStep(6);"><?php esc_html_e('Configure gateway settings in Step 6 (Add Ons) &rarr;','appointment-hour-booking'); ?></a></p>
               <?php else : ?>
                  <p class="ahb-help-text" style="margin:6px 0 0 0;">* <?php esc_html_e('Note: To enable a payment method, activate the related add-on first.','appointment-hour-booking'); ?></p>
               <?php endif; ?>
            </div>
         </div>

         <?php if ( $current_user_access ) :
             $users = $wpdb->get_results( "SELECT user_login,ID FROM ".$wpdb->users." ORDER BY user_login ASC LIMIT 0,500" );
             $options = unserialize($this->get_option('cp_user_access', serialize(array())));
             if (!is_array($options))
                 $options = array();
             $ahb_assigned_users_count = count( array_filter( $options ) );
         ?>
         <div class="ahb-settings-group ahb-collapsible-card" id="ahb_user_access_card">
            <button type="button" class="ahb-collapsible-toggle" aria-expanded="false" aria-controls="ahb_user_access_body">
               <span class="ahb-collapsible-title-wrap">
                  <span class="ahb-collapsible-title"><?php esc_html_e('Users with access to the messages list','appointment-hour-booking'); ?></span>
                  <?php if ( $ahb_assigned_users_count > 0 ) : ?>
                     <span class="ahb-pill is-approved"><?php echo esc_html( sprintf( _n( '%d user assigned', '%d users assigned', $ahb_assigned_users_count, 'appointment-hour-booking' ), $ahb_assigned_users_count ) ); ?></span>
                  <?php else : ?>
                     <span class="ahb-pill"><?php esc_html_e('Optional','appointment-hour-booking'); ?></span>
                  <?php endif; ?>
               </span>
               <span class="ahb-collapsible-meta">
                  <span class="ahb-collapsible-hint"><?php esc_html_e('Click to configure','appointment-hour-booking'); ?></span>
                  <span class="dashicons dashicons-arrow-down-alt2 ahb-collapsible-chevron" aria-hidden="true"></span>
               </span>
            </button>
            <div class="ahb-collapsible-body" id="ahb_user_access_body">
               <table class="form-table">
                  <tr valign="top">
                  <th scope="row"><label for="cp_user_access"><?php esc_html_e('Select users with access','appointment-hour-booking'); ?></label></th>
                  <td>
                    <select id="cp_user_access" name="cp_user_access[]" multiple="multiple" size="5" class="ahb-multi-user-select">
                      <?php foreach ($users as $user) { ?>
                       <option value="<?php echo esc_attr($user->ID); ?>"<?php if ( in_array ($user->ID, $options) ) echo ' selected'; ?>><?php echo esc_html($user->user_login); ?></option>
                      <?php  } ?>
                    </select>
                    <p class="ahb-help-text" style="margin:6px 0 0 0;"><?php esc_html_e('Hold CTRL (or Cmd on Mac) + click to select multiple non-admin users who can view this calendar\'s bookings.','appointment-hour-booking'); ?></p>
                  </td>
                  </tr>
                  <tr valign="top">
                  <th scope="row"><label for="cp_user_access_settings"><?php esc_html_e('Allow selected users access also to the calendar settings?','appointment-hour-booking'); ?></label></th>
                  <td>
                    <?php $option = $this->get_option('cp_user_access_settings', ''); ?>
                    <select id="cp_user_access_settings" name="cp_user_access_settings">
                     <option value="true"<?php if ($option == 'true') echo ' selected'; ?>><?php esc_html_e('Yes','appointment-hour-booking'); ?></option>
                     <option value=""<?php if ($option == '') echo ' selected'; ?>><?php esc_html_e('No','appointment-hour-booking'); ?></option>
                    </select>
                  </td>
                  </tr>
               </table>
            </div>
         </div>
         <?php endif; ?>

      </div>
      <div class="ahb-step-footer">
         <div class="ahb-buttons-group">
            <input type="submit" name="savereturn" value="<?php esc_attr_e('Save and Return','appointment-hour-booking'); ?>" class="button button-primary" />
            <?php if ($current_user_access) { ?><input type="submit" name="savepublish" value="<?php esc_attr_e('Save and Publish','appointment-hour-booking'); ?>" class="button button-primary" /><?php } ?>
            <input type="button" value="<?php esc_attr_e('Next Step - Notification Emails >','appointment-hour-booking'); ?>" class="button" onclick="ahbGoToStep(3);" />
         </div>
      </div>
     </div>

     <div class="ahb-adintsection" data-step="3">
      <div class="inside">
         <div class="ahb-settings-group">
         <h3 class='hndle'><span><?php esc_html_e('From / To Email Addresses','appointment-hour-booking'); ?></span></h3>
         <table class="form-table">
            <tr valign="top">
            <th scope="row"><label for="fp_emailfrommethod"><?php esc_html_e('Send email "From"','appointment-hour-booking'); ?></label></th>
            <td>
              <?php $option = $this->get_option('fp_emailfrommethod', "fixed"); ?>
               <select id="fp_emailfrommethod" name="fp_emailfrommethod">
                 <option value="fixed"<?php if ($option == 'fixed') echo ' selected'; ?>><?php esc_html_e('From fixed email address indicated below - Recommended option','appointment-hour-booking'); ?></option>
                 <option value="customer"<?php if ($option == 'customer') echo ' selected'; ?>><?php esc_html_e('From the email address indicated by the customer','appointment-hour-booking'); ?></option>
                </select>
                <p class="ahb-help-text" style="margin:6px 0 0 0;">
                * <?php esc_html_e('If you select "from fixed..." the customer email address will appear in the "to" address when you hit "reply", this is the recommended setting to avoid mail server restrictions.','appointment-hour-booking'); ?>
                <br />
                * <?php esc_html_e('If you select "from customer email" then the customer email will appear also visually when you receive the email, but this isn\'t supported by all hosting services, so this option isn\'t recommended in most cases.','appointment-hour-booking'); ?>
                </p>
            </td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="fp_from_email"><?php esc_html_e('"From" email (for fixed "from" addresses)','appointment-hour-booking'); ?></label></th>
            <td><input type="text" name="fp_from_email" id="fp_from_email" onkeyup="ahb_checkfromemail();" size="40" value="<?php echo esc_attr($this->get_option('fp_from_email', CP_APPBOOK_DEFAULT_fp_from_email)); ?>" /><div id="ahb_email_warning" style="margin-top:4px;"></div></td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="fp_from_name"><?php esc_html_e('"From" name (ex: company name)','appointment-hour-booking'); ?></label></th>
            <td><input type="text" name="fp_from_name" id="fp_from_name" size="40" value="<?php echo esc_attr($this->get_option('fp_from_name', '')); ?>" /></td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="fp_emailtomethod"><?php esc_html_e('Send email "To"','appointment-hour-booking'); ?></label></th>
            <td>
              <?php $option = $this->get_option('fp_emailtomethod', "fixed"); ?>
               <select id="fp_emailtomethod" name="fp_emailtomethod" onchange="update_cpappb_option();">
                 <option value="fixed"<?php if ($option == 'fixed') echo ' selected'; ?>><?php esc_html_e('To the fixed email(s) address(es) indicated below - Recommended option','appointment-hour-booking'); ?></option>
                 <option value="customer"<?php if ($option == 'customer') echo ' selected'; ?>><?php esc_html_e('To the email address selected in a form field (ex: captcha image enabled is recommended in this case)','appointment-hour-booking'); ?></option>
                </select>
                <p class="ahb-help-text" style="margin:6px 0 0 0;">
                * <?php esc_html_e('If you select "To fixed..." enter the destination emails in the next field.','appointment-hour-booking'); ?>
                <br />
                * <?php esc_html_e('If you select "To email ...in form field" then add a field like a drop-down, radio-button or checkbox that contains the email address in the field value (not needed in the field text but in the internal value).','appointment-hour-booking'); ?>
                </p>
            </td>
            </tr>
            <tr valign="top" id="cpappb_destemails" <?php if ($option == 'customer') echo ' style="display:none;"'; ?>>
            <th scope="row"><label for="fp_destination_emails"><?php esc_html_e('Destination emails (comma separated)','appointment-hour-booking'); ?></label></th>
            <td><input type="text" id="fp_destination_emails" name="fp_destination_emails" size="40" value="<?php echo esc_attr($this->get_option('fp_destination_emails', CP_APPBOOK_DEFAULT_fp_destination_emails)); ?>" /></td>
            </tr>
            <tr valign="top" id="cpappb_dropemails" <?php if ($option != 'customer') echo ' style="display:none;"'; ?>>
            <th scope="row"><label for="fp_destination_emails_field"><?php esc_html_e('Field that contains the destination email(s)','appointment-hour-booking'); ?></label></th>
            <td>
                <select id="fp_destination_emails_field" name="fp_destination_emails_field" def="<?php echo esc_attr($this->get_option('fp_destination_emails_field', '')); ?>"></select>
            </td>
            </tr>
         </table>
         </div>

         <div class="ahb-settings-group">
         <h3 class='hndle'><span><?php esc_html_e('Email Notification to Website Administrator','appointment-hour-booking'); ?></span></h3>
         <table class="form-table">
            <tr valign="top">
            <th scope="row"><label for="fp_subject"><?php esc_html_e('Email subject','appointment-hour-booking'); ?></label></th>
            <td><input type="text" id="fp_subject" name="fp_subject" size="70" value="<?php echo esc_attr($this->get_option('fp_subject', CP_APPBOOK_DEFAULT_fp_subject)); ?>" /></td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="fp_inc_additional_info"><?php esc_html_e('Include additional information?','appointment-hour-booking'); ?></label></th>
            <td>
              <?php $option = $this->get_option('fp_inc_additional_info', CP_APPBOOK_DEFAULT_fp_inc_additional_info); ?>
              <select id="fp_inc_additional_info" name="fp_inc_additional_info">
               <option value="true"<?php if ($option == 'true') echo ' selected'; ?>><?php esc_html_e('Yes','appointment-hour-booking'); ?></option>
               <option value="false"<?php if ($option == 'false') echo ' selected'; ?>><?php esc_html_e('No','appointment-hour-booking'); ?></option>
              </select>
            </td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="fp_emailformat"><?php esc_html_e('Email format?','appointment-hour-booking'); ?></label></th>
            <td>
              <?php $option = $this->get_option('fp_emailformat', CP_APPBOOK_DEFAULT_email_format); ?>
              <select id="fp_emailformat" name="fp_emailformat">
               <option value="text"<?php if ($option != 'html') echo ' selected'; ?>><?php esc_html_e('Plain Text (default)','appointment-hour-booking'); ?></option>
               <option value="html"<?php if ($option == 'html') echo ' selected'; ?>><?php esc_html_e('HTML (use html in the textarea below)','appointment-hour-booking'); ?></option>
              </select>
            </td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="fp_message"><?php esc_html_e('Message','appointment-hour-booking'); ?></label></th>
            <td><textarea id="fp_message" name="fp_message" rows="6" cols="80"><?php echo esc_textarea($this->get_option('fp_message', CP_APPBOOK_DEFAULT_fp_message)); ?></textarea></td>
            </tr>
         </table>
         </div>

         <div class="ahb-settings-group">
         <h3 class='hndle'><span><?php esc_html_e('Email Copy to the User / Customer','appointment-hour-booking'); ?></span></h3>
         <table class="form-table">
            <tr valign="top">
            <th scope="row"><label for="cu_enable_copy_to_user"><?php esc_html_e('Send confirmation/thank you message to user?','appointment-hour-booking'); ?></label></th>
            <td>
              <?php $option = $this->get_option('cu_enable_copy_to_user', CP_APPBOOK_DEFAULT_cu_enable_copy_to_user); ?>
              <select id="cu_enable_copy_to_user" name="cu_enable_copy_to_user">
               <option value="true"<?php if ($option == 'true') echo ' selected'; ?>><?php esc_html_e('Yes','appointment-hour-booking'); ?></option>
               <option value="false"<?php if ($option == 'false') echo ' selected'; ?>><?php esc_html_e('No','appointment-hour-booking'); ?></option>
              </select>
            </td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="cu_user_email_field"><?php esc_html_e('Email field on the form','appointment-hour-booking'); ?></label></th>
            <td><select id="cu_user_email_field" name="cu_user_email_field" def="<?php echo esc_attr($this->get_option('cu_user_email_field', CP_APPBOOK_DEFAULT_cu_user_email_field)); ?>"></select></td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="cu_subject"><?php esc_html_e('Email subject','appointment-hour-booking'); ?></label></th>
            <td><input type="text" id="cu_subject" name="cu_subject" size="70" value="<?php echo esc_attr($this->get_option('cu_subject', CP_APPBOOK_DEFAULT_cu_subject)); ?>" /></td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="cu_emailformat"><?php esc_html_e('Email format?','appointment-hour-booking'); ?></label></th>
            <td>
              <?php $option = $this->get_option('cu_emailformat', CP_APPBOOK_DEFAULT_email_format); ?>
              <select id="cu_emailformat" name="cu_emailformat">
               <option value="text"<?php if ($option != 'html') echo ' selected'; ?>><?php esc_html_e('Plain Text (default)','appointment-hour-booking'); ?></option>
               <option value="html"<?php if ($option == 'html') echo ' selected'; ?>><?php esc_html_e('HTML (use html in the textarea below)','appointment-hour-booking'); ?></option>
              </select>
            </td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="cu_message"><?php esc_html_e('Message','appointment-hour-booking'); ?></label></th>
            <td><textarea id="cu_message" name="cu_message" rows="6" cols="80"><?php echo esc_textarea($this->get_option('cu_message', CP_APPBOOK_DEFAULT_cu_message)); ?></textarea></td>
            </tr>
         </table>
         </div>
      </div>
      <div class="ahb-step-footer">
         <div class="ahb-buttons-group">
            <input type="submit" name="savereturn" value="<?php esc_attr_e('Save and Return','appointment-hour-booking'); ?>" class="button button-primary" />
            <?php if ($current_user_access) { ?><input type="submit" name="savepublish" value="<?php esc_attr_e('Save and Publish','appointment-hour-booking'); ?>" class="button button-primary" /><?php } ?>
            <input type="button" value="<?php esc_attr_e('Next Step - Antispam >','appointment-hour-booking'); ?>" class="button" onclick="ahbGoToStep(4);" />
         </div>
      </div>
     </div>


     <div class="ahb-adintsection" data-step="4">
      <div class="inside">
         <?php
            $cv_enabled = $this->get_option('cv_enable_captcha', CP_APPBOOK_DEFAULT_cv_enable_captcha);
            $cv_is_on   = ( $cv_enabled === 'true' || $cv_enabled === true || $cv_enabled === '1' );
            $cv_bg_hex  = '#' . ltrim( (string) $this->get_option('cv_background', CP_APPBOOK_DEFAULT_cv_background), '#' );
            $cv_bd_hex  = '#' . ltrim( (string) $this->get_option('cv_border', CP_APPBOOK_DEFAULT_cv_border), '#' );
            $cv_font    = $this->get_option('cv_font', CP_APPBOOK_DEFAULT_cv_font);
         ?>
         <div class="ahb-settings-group ahb-captcha-card">
            <h3 class='hndle'><span><?php esc_html_e('Captcha Verification','appointment-hour-booking'); ?></span></h3>

            <div id="ahb_captcha_banner" class="ahb-captcha-toggle-banner<?php echo $cv_is_on ? ' is-enabled' : ' is-disabled-state'; ?>">
               <div class="ahb-captcha-banner-info">
                  <div class="ahb-captcha-shield-icon" aria-hidden="true">
                     <span class="dashicons dashicons-shield-alt"></span>
                  </div>
                  <div class="ahb-captcha-banner-text">
                     <div class="ahb-captcha-banner-title-row">
                        <span class="ahb-captcha-banner-title"><?php esc_html_e('Use Captcha Verification?','appointment-hour-booking'); ?></span>
                        <span id="ahb_captcha_status_pill" class="ahb-pill <?php echo $cv_is_on ? 'is-approved' : 'is-draft'; ?>"><?php echo $cv_is_on ? esc_html__('Enabled','appointment-hour-booking') : esc_html__('Disabled','appointment-hour-booking'); ?></span>
                     </div>
                     <p id="ahb_captcha_banner_desc" class="ahb-captcha-banner-desc">
                        <?php echo $cv_is_on
                           ? esc_html__('Active — visitors must enter the security code image below before submitting a booking.','appointment-hour-booking')
                           : esc_html__('Currently disabled for faster, friction-free bookings. Turn on to require a security code image before submission.','appointment-hour-booking'); ?>
                     </p>
                  </div>
               </div>

               <div class="ahb-captcha-banner-control">
                  <input type="hidden" id="cv_enable_captcha" name="cv_enable_captcha" value="<?php echo $cv_is_on ? 'true' : 'false'; ?>" />
                  <div class="ahb-captcha-segmented" role="radiogroup" aria-label="<?php esc_attr_e('Use Captcha Verification?','appointment-hour-booking'); ?>">
                     <button type="button" class="ahb-captcha-seg-btn<?php echo !$cv_is_on ? ' is-active is-off' : ''; ?>" data-value="false" role="radio" aria-checked="<?php echo !$cv_is_on ? 'true' : 'false'; ?>">
                        <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
                        <span><?php esc_html_e('No (Disabled)','appointment-hour-booking'); ?></span>
                     </button>
                     <button type="button" class="ahb-captcha-seg-btn<?php echo $cv_is_on ? ' is-active is-on' : ''; ?>" data-value="true" role="radio" aria-checked="<?php echo $cv_is_on ? 'true' : 'false'; ?>">
                        <span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
                        <span><?php esc_html_e('Yes (Enabled)','appointment-hour-booking'); ?></span>
                     </button>
                  </div>
               </div>
            </div>

            <div id="ahb_captcha_options_panel" class="ahb-captcha-layout<?php echo $cv_is_on ? '' : ' is-disabled'; ?>">
               <div class="ahb-captcha-controls">
                  <div class="ahb-captcha-subblock">
                     <div class="ahb-captcha-subhead"><?php esc_html_e('Image Size & Characters','appointment-hour-booking'); ?></div>
                     <div class="ahb-edit-grid-3">
                        <div class="ahb-edit-field">
                           <label for="cv_width"><?php esc_html_e('Width (px)','appointment-hour-booking'); ?></label>
                           <input type="number" min="60" max="600" id="cv_width" name="cv_width" value="<?php echo esc_attr($this->get_option('cv_width', CP_APPBOOK_DEFAULT_cv_width)); ?>" onchange="generateCaptcha();" />
                        </div>
                        <div class="ahb-edit-field">
                           <label for="cv_height"><?php esc_html_e('Height (px)','appointment-hour-booking'); ?></label>
                           <input type="number" min="30" max="240" id="cv_height" name="cv_height" value="<?php echo esc_attr($this->get_option('cv_height', CP_APPBOOK_DEFAULT_cv_height)); ?>" onchange="generateCaptcha();" />
                        </div>
                        <div class="ahb-edit-field">
                           <label for="cv_chars"><?php esc_html_e('Characters','appointment-hour-booking'); ?></label>
                           <input type="number" min="3" max="12" id="cv_chars" name="cv_chars" value="<?php echo esc_attr($this->get_option('cv_chars', CP_APPBOOK_DEFAULT_cv_chars)); ?>" onchange="generateCaptcha();" />
                        </div>
                     </div>
                  </div>

                  <div class="ahb-captcha-subblock">
                     <div class="ahb-captcha-subhead"><?php esc_html_e('Typography','appointment-hour-booking'); ?></div>
                     <div class="ahb-edit-grid-3">
                        <div class="ahb-edit-field">
                           <label for="cv_font"><?php esc_html_e('Font Style','appointment-hour-booking'); ?></label>
                           <select id="cv_font" name="cv_font" onchange="generateCaptcha();">
                              <option value="font1"<?php if ("font1" == $cv_font) echo " selected"; ?>><?php esc_html_e('Font 1','appointment-hour-booking'); ?></option>
                              <option value="font2"<?php if ("font2" == $cv_font) echo " selected"; ?>><?php esc_html_e('Font 2','appointment-hour-booking'); ?></option>
                              <option value="font3"<?php if ("font3" == $cv_font) echo " selected"; ?>><?php esc_html_e('Font 3','appointment-hour-booking'); ?></option>
                              <option value="font4"<?php if ("font4" == $cv_font) echo " selected"; ?>><?php esc_html_e('Font 4','appointment-hour-booking'); ?></option>
                           </select>
                        </div>
                        <div class="ahb-edit-field">
                           <label for="cv_min_font_size"><?php esc_html_e('Min Font Size','appointment-hour-booking'); ?></label>
                           <input type="number" min="10" max="80" id="cv_min_font_size" name="cv_min_font_size" value="<?php echo esc_attr($this->get_option('cv_min_font_size', CP_APPBOOK_DEFAULT_cv_min_font_size)); ?>" onchange="generateCaptcha();" />
                        </div>
                        <div class="ahb-edit-field">
                           <label for="cv_max_font_size"><?php esc_html_e('Max Font Size','appointment-hour-booking'); ?></label>
                           <input type="number" min="10" max="90" id="cv_max_font_size" name="cv_max_font_size" value="<?php echo esc_attr($this->get_option('cv_max_font_size', CP_APPBOOK_DEFAULT_cv_max_font_size)); ?>" onchange="generateCaptcha();" />
                        </div>
                     </div>
                  </div>

                  <div class="ahb-captcha-subblock">
                     <div class="ahb-captcha-subhead"><?php esc_html_e('Distortion & Colors','appointment-hour-booking'); ?></div>
                     <div class="ahb-edit-grid-2">
                        <div class="ahb-edit-field">
                           <label for="cv_noise"><?php esc_html_e('Noise Density','appointment-hour-booking'); ?></label>
                           <input type="number" min="0" max="1000" id="cv_noise" name="cv_noise" value="<?php echo esc_attr($this->get_option('cv_noise', CP_APPBOOK_DEFAULT_cv_noise)); ?>" onchange="generateCaptcha();" />
                        </div>
                        <div class="ahb-edit-field">
                           <label for="cv_noise_length"><?php esc_html_e('Noise Line Length','appointment-hour-booking'); ?></label>
                           <input type="number" min="0" max="50" id="cv_noise_length" name="cv_noise_length" value="<?php echo esc_attr($this->get_option('cv_noise_length', CP_APPBOOK_DEFAULT_cv_noise_length)); ?>" onchange="generateCaptcha();" />
                        </div>
                        <div class="ahb-edit-field">
                           <label for="cv_background"><?php esc_html_e('Background Color','appointment-hour-booking'); ?></label>
                           <div class="ahb-color-picker-wrap">
                              <input type="color" id="cv_background" name="cv_background" value="<?php echo esc_attr($cv_bg_hex); ?>" oninput="document.getElementById('cv_background_hex').textContent=this.value.toUpperCase();" onchange="generateCaptcha();" />
                              <span id="cv_background_hex" class="ahb-color-hex"><?php echo esc_html(strtoupper($cv_bg_hex)); ?></span>
                           </div>
                        </div>
                        <div class="ahb-edit-field">
                           <label for="cv_border"><?php esc_html_e('Border Color','appointment-hour-booking'); ?></label>
                           <div class="ahb-color-picker-wrap">
                              <input type="color" id="cv_border" name="cv_border" value="<?php echo esc_attr($cv_bd_hex); ?>" oninput="document.getElementById('cv_border_hex').textContent=this.value.toUpperCase();" onchange="generateCaptcha();" />
                              <span id="cv_border_hex" class="ahb-color-hex"><?php echo esc_html(strtoupper($cv_bd_hex)); ?></span>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>

               <div class="ahb-captcha-preview-card">
                  <div class="ahb-captcha-preview-head">
                     <strong><?php esc_html_e('Live Preview','appointment-hour-booking'); ?></strong>
                     <?php if (function_exists('imagecreatetruecolor')) : ?>
                        <button type="button" class="button button-small" onclick="generateCaptcha();">
                           <span class="dashicons dashicons-update" aria-hidden="true"></span>
                           <span><?php esc_html_e('Refresh','appointment-hour-booking'); ?></span>
                        </button>
                     <?php endif; ?>
                  </div>
                  <div class="ahb-captcha-preview-stage">
                     <?php if (!function_exists('imagecreatetruecolor')) { ?>
                        <div class="ahb-callout is-warning" style="margin:0;text-align:left;">
                           <p><strong><?php esc_html_e('PHP GD Image Library is not enabled on this server.','appointment-hour-booking'); ?></strong><br />
                           <?php esc_html_e('This library is required to display the captcha image. Please contact your hosting support to enable PHP GD.','appointment-hour-booking'); ?></p>
                        </div>
                     <?php } else { ?>
                        <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" id="captchaimg" alt="security code" />
                     <?php } ?>
                  </div>
                  <p class="ahb-help-text" style="margin:10px 0 0 0;text-align:center;"><?php esc_html_e('Updates automatically when you adjust any setting on the left.','appointment-hour-booking'); ?></p>
               </div>
            </div>
         </div>
      </div>
      <div class="ahb-step-footer">
         <div class="ahb-buttons-group">
            <input type="submit" name="savereturn" value="<?php esc_attr_e('Save and Return','appointment-hour-booking'); ?>" class="button button-primary" />
            <?php if ($current_user_access) { ?><input type="submit" name="savepublish" value="<?php esc_attr_e('Save and Publish','appointment-hour-booking'); ?>" class="button button-primary" /><?php } ?>
            <input type="button" value="<?php esc_attr_e('Next Step - Reports >','appointment-hour-booking'); ?>" class="button" onclick="ahbGoToStep(5);" />
         </div>
      </div>
     </div>

     <div class="ahb-adintsection" data-step="5">
      <div class="inside">
         <div class="ahb-settings-group">
         <h3 class='hndle'><span><?php esc_html_e('Automatic Reports: Send submissions in CSV format via email','appointment-hour-booking'); ?></span></h3>
         <table class="form-table">
            <tr valign="top">
            <th scope="row"><label for="rep_enable"><?php esc_html_e('Enable Reports?','appointment-hour-booking'); ?></label></th>
            <td>
              <?php $option = $this->get_option('rep_enable', 'no'); ?>
              <select id="rep_enable" name="rep_enable">
               <option value="no"<?php if ($option == 'no' || $option == '') echo ' selected'; ?>><?php esc_html_e('No','appointment-hour-booking'); ?></option>
               <option value="yes"<?php if ($option == 'yes') echo ' selected'; ?>><?php esc_html_e('Yes','appointment-hour-booking'); ?></option>
              </select>
            </td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="rep_days"><?php esc_html_e('Send report every','appointment-hour-booking'); ?></label></th>
            <td><input type="text" id="rep_days" name="rep_days" size="4" value="<?php echo esc_attr($this->get_option('rep_days', '1')); ?>" /> <span class="ahb-help-text"><?php esc_html_e('days (Put a 0 to send the report immediately after each submission)','appointment-hour-booking'); ?></span></td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="rep_hour"><?php esc_html_e('Send report after this hour (server time)','appointment-hour-booking'); ?></label></th>
            <td>
              <select id="rep_hour" name="rep_hour">
               <?php
                 $hour = $this->get_option('rep_hour', '0');
                 for ($k=0;$k<24;$k++)
                     echo '<option value="'.intval($k).'"'.($hour==$k?' selected':'').'>'.($k<10?'0':'').intval($k).'</option>';
               ?>
              </select>
            </td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="rep_emails"><?php esc_html_e('Send the report to the following email addresses (comma separated)','appointment-hour-booking'); ?></label></th>
            <td><input type="text" id="rep_emails" name="rep_emails" size="70" value="<?php echo esc_attr($this->get_option('rep_emails', '')); ?>" /></td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="rep_subject"><?php esc_html_e('Email subject','appointment-hour-booking'); ?></label></th>
            <td><input type="text" id="rep_subject" name="rep_subject" size="70" value="<?php echo esc_attr($this->get_option('rep_subject', 'Submissions report...')); ?>" /></td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="rep_emailformat"><?php esc_html_e('Email format?','appointment-hour-booking'); ?></label></th>
            <td>
              <?php $option = $this->get_option('rep_emailformat', 'text'); ?>
              <select id="rep_emailformat" name="rep_emailformat">
               <option value="text"<?php if ($option != 'html') echo ' selected'; ?>><?php esc_html_e('Plain Text (default)','appointment-hour-booking'); ?></option>
               <option value="html"<?php if ($option == 'html') echo ' selected'; ?>><?php esc_html_e('HTML (use html in the textarea below)','appointment-hour-booking'); ?></option>
              </select>
            </td>
            </tr>
            <tr valign="top">
            <th scope="row"><label for="rep_message"><?php esc_html_e('Email Text (CSV file will be attached with the submissions)','appointment-hour-booking'); ?></label></th>
            <td><textarea id="rep_message" name="rep_message" rows="3" cols="80"><?php echo esc_textarea($this->get_option('rep_message', 'Attached you will find the data from the form submissions.')); ?></textarea></td>
            </tr>
         </table>
         </div>
      </div>
      <div class="ahb-step-footer">
         <div class="ahb-buttons-group">
            <input type="submit" name="savereturn" value="<?php esc_attr_e('Save and Return','appointment-hour-booking'); ?>" class="button button-primary" />
            <?php if ($current_user_access) { ?><input type="submit" name="savepublish" value="<?php esc_attr_e('Save and Publish','appointment-hour-booking'); ?>" class="button button-primary" /><?php } ?>
            <input type="button" value="<?php esc_attr_e('Next Step - Add Ons >','appointment-hour-booking'); ?>" class="button" onclick="ahbGoToStep(6);" />
         </div>
      </div>
     </div>


    <div class="ahb-adintsection" data-step="6">
     <?php
    	global $cpappb_addons_objs_list, $cpappb_addons_active_list;
        $printed = false;
    	if( count( $cpappb_addons_active_list ) )
    	{
    		echo wp_kses( 
                            __( '<h2>Add-Ons Settings:</h2><hr />', 'appointment-hour-booking' ), 
                            array(
                                'h2' => array(),
                                'hr' => array(),
                            ) 
                        );
            ob_start();
    		foreach( $cpappb_addons_active_list as $addon_id ) if( isset( $cpappb_addons_objs_list[ $addon_id ] ) ) print $cpappb_addons_objs_list[ $addon_id ]->get_addon_form_settings( $this->item ); // phpcs:ignore WordPress.Security.EscapeOutput
            $printed = ob_get_contents() != '';
            ob_end_flush();
    	}
        
        if (!$printed)
        {
            ?>
            <div class="ahb-settings-group">
               <p style="margin-top:0;"><?php esc_html_e('You can optionally','appointment-hour-booking'); ?> <a target="_blank" href="?page=cp_apphourbooking_addons"><?php esc_html_e('activate add-ons in the Add Ons section','appointment-hour-booking'); ?></a> <?php esc_html_e('to enable additional features for this calendar.','appointment-hour-booking'); ?></p>
               <p style="margin-bottom:0;"><?php echo wp_kses( 
                                    __( 'If you don\'t want to enable add ons now then <strong>continue saving these settings and publishing the booking form</strong>.', 'appointment-hour-booking' ), 
                                    array(
                                        'strong' => array(),
                                    ) 
                                ); ?></p>
            </div>
            <?php
        }
     ?>
      <div class="ahb-step-footer">
         <div class="ahb-buttons-group">
            <input type="submit" name="savereturn" value="<?php esc_attr_e('Save and Return','appointment-hour-booking'); ?>" class="button button-primary" />
            <?php if ($current_user_access) { ?><input type="submit" name="savepublish" value="<?php esc_attr_e('Save and Publish','appointment-hour-booking'); ?>" class="button button-primary" /><?php } ?>
         </div>
      </div>
    </div>

 </div>

 <div class="ahb-buttons-container">
	<span></span>
	<a href="<?php print esc_attr(admin_url('admin.php?page='.$this->menu_parameter));?>" class="ahb-return-link">&larr; <?php esc_html_e('Return to the calendars list','appointment-hour-booking'); ?></a>
 </div>
</form>

<div class="ahb-footer-links">
	<a href="https://apphourbooking.dwbooster.com/contact-us" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Request Custom Modifications','appointment-hour-booking'); ?></a>
	<span class="ahb-footer-sep">&middot;</span>
	<a href="https://wordpress.org/support/plugin/appointment-hour-booking#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Free Support','appointment-hour-booking'); ?></a>
	<span class="ahb-footer-sep">&middot;</span>
	<a href="<?php echo esc_attr($this->plugin_URL); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Help','appointment-hour-booking'); ?></a>
</div>
</div>

<script type="text/javascript">generateCaptcha();</script>
 <script>
  jQuery( function() {
    jQuery( "#admin-tabs" ).tabs();
  } );
  
  function ahb_checkfromemail ()
  {
      var em = document.getElementById("fp_from_email").value;
      var emtr = em.trim();
      if (em != emtr)
          document.getElementById("fp_from_email").value = emtr;
      if (em == '')
      {
          document.getElementById("ahb_email_warning").innerHTML = '<span style="color:red;font-weight:bold;">Warning! This field is required and must contain a valid email address.</span>';
      }
      else
      {
          emtr = emtr.toLowerCase();
          var idvalid = emtr.match(
            /^(([^<>()[\]\\.,;:\s@"]+(\.[^<>()[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/
          );
          if (!idvalid)
              document.getElementById("ahb_email_warning").innerHTML = '<span style="color:red">Please be sure that this field contains a valid email address.</span>';
          else
          {
              
              if (emtr.match(
                        /^(.*?(\bgmail\.com\b))$/ 
              ) || emtr.match(/^(.*?(\baol\.com\b))$/) || emtr.match(/^(.*?(\bhotmail\.com\b))$/) || emtr.match(/^(.*?(\byahoo\.com\b))$/) || emtr.match(/^(.*?(\boutlook\.com\b))$/))
              {
                  document.getElementById("ahb_email_warning").innerHTML = '<div class="ahb-callout is-warning" style="margin-top:8px;max-width:540px;"><p>Note that if you use a "from" email from a public email service like "@hotmail.com", "@aol.com", "@outlook.com", "@gmail.com", ... it will be filtered by most antispam systems since the email will be identified as "not originated at the expected server". It is strongly recommended to use a "from" address that belongs to the website domain.</p></div>';
              }
              else
                  document.getElementById("ahb_email_warning").innerHTML = "";
          }
      }
      
  }
  ahb_checkfromemail ();
  jQuery(function($){
      var $form = $('form[name="cpformconf"]');
      var $badge = $('#ahb_unsaved_badge');
      var isDirty = false;
      function markDirty() {
          if (!window['ahb_builder_ready']) return;
          if (!isDirty) {
              isDirty = true;
              $badge.addClass('is-visible');
          }
      }
      $form.on('input change', 'input:not(.ahb-ty-creator-input), select:not(.ahb-ty-creator-input), textarea:not(.ahb-ty-creator-input)', markDirty);
      $('#fbuilder, #tabs').on('sortupdate click', '.remove, .copy, .ahb-fb-move-up, .ahb-fb-move-down, .itemForm, .choice_add, .choice_remove, .addOpenHours, .deleteopenhours', function() {
          setTimeout(markDirty, 120);
      });
      $form.on('submit', function() {
          isDirty = false;
          $badge.removeClass('is-visible');
      });
      // Confirmation / Thank You Page Picker & Creator Assistant
      (function() {
          var $select     = $('#ahb_return_page_select');
          var $urlInput   = $('#fp_return_page');
          var $openBtn    = $('#ahb_ty_open_btn');
          var $panel      = $('#ahb_ty_creator_panel');
          var $cancelBtn  = $('#ahb_ty_cancel_btn');
          var $createBtn  = $('#ahb_ty_create_submit');
          var $viewLink   = $('#ahb_ty_view_link');
          var $editLink   = $('#ahb_ty_edit_link');
          var $homeHint   = $('#ahb_ty_homepage_hint');
          var $draftHint  = $('#ahb_ty_draft_hint');
          var $feedback   = $('#ahb_ty_feedback');
          var $errBox     = $('#ahb_ty_error');
          var homeNorm1   = <?php echo wp_json_encode( untrailingslashit( strtolower( trim( (string) home_url() ) ) ) ); ?>;
          var homeNorm2   = <?php echo wp_json_encode( untrailingslashit( strtolower( trim( (string) get_site_url() ) ) ) ); ?>;
          var frontPageId = <?php echo intval( get_option( 'page_on_front', 0 ) ); ?>;
          var tyNonce     = <?php echo wp_json_encode( $nonce ); ?>;
          var tyCalId     = <?php echo intval( $this->item ); ?>;

          if (!$select.length || !$urlInput.length) return;

          function normUrl(u) {
              return String(u || '').trim().toLowerCase().replace(/\/+$/, '');
          }

          function syncUiFromSelection() {
              var $opt    = $select.find('option:selected');
              var pageId  = parseInt($select.val(), 10) || 0;
              var curUrl  = $.trim($urlInput.val() || '');
              var curNorm = normUrl(curUrl);
              var status  = $opt.attr('data-status') || '';
              var viewUrl = $opt.attr('data-view-url') || curUrl;
              var editUrl = $opt.attr('data-edit-url') || '';

              if (viewUrl) {
                  $viewLink.attr('href', viewUrl).removeClass('ahb-hidden');
              } else {
                  $viewLink.addClass('ahb-hidden');
              }

              if (pageId > 0 && editUrl) {
                  $editLink.attr('href', editUrl).removeClass('ahb-hidden');
              } else {
                  $editLink.addClass('ahb-hidden');
              }

              var isHome = (curNorm !== '' && (curNorm === homeNorm1 || curNorm === homeNorm2));
              $homeHint.toggleClass('ahb-hidden', !isHome || (pageId > 0 && pageId !== frontPageId));
              $draftHint.toggleClass('ahb-hidden', status !== 'draft');
          }

          $select.on('change', function() {
              var $opt = $(this).find('option:selected');
              var pageUrl = $opt.attr('data-url');
              if (pageUrl) {
                  $urlInput.val(pageUrl);
                  markDirty();
              }
              $feedback.addClass('ahb-hidden');
              syncUiFromSelection();
          });

          $urlInput.on('input change', function() {
              var curNorm = normUrl($(this).val());
              var matchedVal = '';
              $select.find('option').each(function() {
                  var optUrl = normUrl($(this).attr('data-url') || '');
                  if (optUrl && optUrl === curNorm) {
                      matchedVal = $(this).val();
                      return false;
                  }
              });
              $select.val(matchedVal);
              syncUiFromSelection();
          });

          function closeCreator() {
              $panel.addClass('ahb-hidden').attr('aria-hidden', 'true');
              $errBox.addClass('ahb-hidden').empty();
          }

          $openBtn.on('click', function() {
              var opening = $panel.hasClass('ahb-hidden');
              if (opening) {
                  $panel.removeClass('ahb-hidden').attr('aria-hidden', 'false');
                  $errBox.addClass('ahb-hidden').empty();
                  $('#ahb_ty_title').focus().select();
              } else {
                  closeCreator();
              }
          });

          $cancelBtn.on('click', closeCreator);

          $('#ahb_ty_title').on('keydown', function(e) {
              if (e.key === 'Enter') {
                  e.preventDefault();
                  $createBtn.trigger('click');
              }
          });

          $createBtn.on('click', function() {
              var title = $.trim($('#ahb_ty_title').val() || '');
              var message = $.trim($('#ahb_ty_message').val() || '');
              var status = $('#ahb_ty_status').val() || 'publish';
              var includeHome = $('#ahb_ty_home_btn').is(':checked') ? 1 : 0;
              var saveToForm = $('#ahb_ty_autosave').is(':checked') ? 1 : 0;

              $errBox.addClass('ahb-hidden').empty();
              if (!title) {
                  $errBox.html('<p><?php echo esc_js( __( 'Please enter a page title.', 'appointment-hour-booking' ) ); ?></p>').removeClass('ahb-hidden');
                  $('#ahb_ty_title').focus();
                  return;
              }

              var origLabel = $createBtn.text();
              $createBtn.prop('disabled', true).text('<?php echo esc_js( __( 'Creating page...', 'appointment-hour-booking' ) ); ?>');
              $cancelBtn.prop('disabled', true);

              $.post(ajaxurl, {
                  action: 'cpappb_create_thankyou_page',
                  nonce: tyNonce,
                  cal_id: tyCalId,
                  page_title: title,
                  page_message: message,
                  page_status: status,
                  include_home_btn: includeHome,
                  save_to_form: saveToForm
              }).done(function(res) {
                  if (res && res.success && res.data) {
                      var d = res.data;
                      var optLabel = d.post_title + (d.post_status !== 'publish' ? ' [' + d.post_status.charAt(0).toUpperCase() + d.post_status.slice(1) + ']' : '');
                      var $newOpt = $('<option></option>')
                          .val(d.post_id)
                          .attr('data-url', d.permalink)
                          .attr('data-view-url', d.view_url)
                          .attr('data-edit-url', d.edit_url || '')
                          .attr('data-status', d.post_status)
                          .text(optLabel);

                      $select.find('option:first').after($newOpt);
                      $select.val(String(d.post_id));
                      $urlInput.val(d.permalink);

                      closeCreator();
                      syncUiFromSelection();

                      if (!d.saved_to_form) {
                          markDirty();
                      }

                      var msgText = d.saved_to_form
                          ? '<?php echo esc_js( __( 'Thank You page created, selected, and saved to this calendar!', 'appointment-hour-booking' ) ); ?>'
                          : '<?php echo esc_js( __( 'Thank You page created and selected! Remember to save your calendar settings.', 'appointment-hour-booking' ) ); ?>';

                      var $p = $('<p></p>').text(msgText + ' ');
                      if (d.view_url) {
                          $p.append($('<a target="_blank" rel="noopener noreferrer"></a>').attr('href', d.view_url).text('<?php echo esc_js( __( 'View Page', 'appointment-hour-booking' ) ); ?>'));
                      }
                      if (d.edit_url) {
                          $p.append(document.createTextNode(' · '));
                          $p.append($('<a target="_blank" rel="noopener noreferrer"></a>').attr('href', d.edit_url).text('<?php echo esc_js( __( 'Edit in WordPress', 'appointment-hour-booking' ) ); ?>'));
                      }
                      $feedback.empty().append($p).removeClass('ahb-hidden');
                  } else {
                      var errMsg = (res && res.data) ? res.data : '<?php echo esc_js( __( 'Could not create the page. Please try again.', 'appointment-hour-booking' ) ); ?>';
                      $errBox.html($('<p></p>').text(errMsg)).removeClass('ahb-hidden');
                  }
              }).fail(function() {
                  $errBox.html('<p><?php echo esc_js( __( 'Network error while creating the page. Please try again.', 'appointment-hour-booking' ) ); ?></p>').removeClass('ahb-hidden');
              }).always(function() {
                  $createBtn.prop('disabled', false).text(origLabel);
                  $cancelBtn.prop('disabled', false);
              });
          });

          syncUiFromSelection();
      })();

      // Collapsible Settings Cards (e.g. Users with access to the messages list)
      $(document).on('click', '.ahb-collapsible-toggle', function() {
          var $card = $(this).closest('.ahb-collapsible-card');
          var isOpen = $card.toggleClass('is-open').hasClass('is-open');
          $(this).attr('aria-expanded', isOpen ? 'true' : 'false');
          var $hint = $(this).find('.ahb-collapsible-hint');
          if ($hint.length) {
              $hint.text(isOpen
                  ? '<?php echo esc_js( __( 'Click to collapse', 'appointment-hour-booking' ) ); ?>'
                  : '<?php echo esc_js( __( 'Click to configure', 'appointment-hour-booking' ) ); ?>'
              );
          }
      });

      // Captcha Enable/Disable high-visibility toggle banner
      function syncCaptchaToggleUi(isEnabled) {
          var $banner = $('#ahb_captcha_banner');
          var $pill   = $('#ahb_captcha_status_pill');
          var $desc   = $('#ahb_captcha_banner_desc');
          var $panel  = $('#ahb_captcha_options_panel');

          $banner.toggleClass('is-enabled', isEnabled).toggleClass('is-disabled-state', !isEnabled);
          $panel.toggleClass('is-disabled', !isEnabled);

          $pill
              .toggleClass('is-approved', isEnabled)
              .toggleClass('is-draft', !isEnabled)
              .text(isEnabled
                  ? '<?php echo esc_js( __( 'Enabled', 'appointment-hour-booking' ) ); ?>'
                  : '<?php echo esc_js( __( 'Disabled', 'appointment-hour-booking' ) ); ?>'
              );

          $desc.text(isEnabled
              ? '<?php echo esc_js( __( 'Active — visitors must enter the security code image below before submitting a booking.', 'appointment-hour-booking' ) ); ?>'
              : '<?php echo esc_js( __( 'Currently disabled for faster, friction-free bookings. Turn on to require a security code image before submission.', 'appointment-hour-booking' ) ); ?>'
          );

          $('.ahb-captcha-seg-btn').each(function() {
              var btnIsOn = ($(this).attr('data-value') === 'true');
              var selected = (btnIsOn === isEnabled);
              $(this)
                  .toggleClass('is-active', selected)
                  .toggleClass('is-on', selected && btnIsOn)
                  .toggleClass('is-off', selected && !btnIsOn)
                  .attr('aria-checked', selected ? 'true' : 'false');
          });
      }

      $(document).on('click', '.ahb-captcha-seg-btn', function() {
          var nextVal = $(this).attr('data-value');
          var $hidden = $('#cv_enable_captcha');
          if ($hidden.val() === nextVal) return;
          $hidden.val(nextVal).trigger('change');
      });

      $('#cv_enable_captcha').on('change', function() {
          var isEnabled = ($(this).val() === 'true');
          syncCaptchaToggleUi(isEnabled);
          if (isEnabled && typeof generateCaptcha === 'function') {
              generateCaptcha();
          }
      });
  });
  </script>