<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

add_action( 'admin_enqueue_scripts', 'cpapphb_feedback_insert_adminScripts', 1);
add_action( 'wp_ajax_cpapphb_feedback', 'cpapphb_feedback' );
$cpapphb_plugfile =  'app-booking-plugin.php';
$cpapphb_plugslug = 'appointment-hour-booking';
$cpapphb_supportlink = 'https://apphourbooking.dwbooster.com/contact-us';
$cpapphb_supportlink_full = $cpapphb_supportlink . '?priority-support=yes';

if (!get_option('installed_'.$cpapphb_plugslug, ''))
    update_option('installed_'.$cpapphb_plugslug, time() );

function cpapphb_feedback_insert_adminScripts($hook) {
    if( 'plugins.php' == $hook  )
    {
        wp_enqueue_style('wp-jquery-ui-dialog');
        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-dialog');
        add_action( 'admin_footer', 'cpapphb_feedback_javascript' );
    }
}



// This function is used only if explicitly accepted (opt-in) by the user
function cpapphb_feedback() {
    global $cpapphb_plugfile, $cpapphb_plugslug;
	if (
		isset( $_POST['_wpnonce'] ) &&
		wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'appointment-hour-booking-feedback' )
	) {
        $cpapphb_plugin_data = get_plugin_data( __DIR__.'/'.$cpapphb_plugfile );
        $cpapphb_plugin_version = $cpapphb_plugin_data['Version'];
        $time = time() - get_option('installed_'.$cpapphb_plugslug, '');
        $data = array(
                     'answer' => sanitize_textarea_field(@$_POST["answer"]),
                     'otherplugin' => sanitize_textarea_field(@$_POST["opinfo"]),
                     'otherinfo' => sanitize_textarea_field(@$_POST["oinfo"]),
                     'plugin' => ($cpapphb_plugin_data['Name']),
                     'pluginv' => ($cpapphb_plugin_version),
                     'wordpress' => (get_bloginfo( 'version' )),
                     'itime' => ($time),
                     'phpversion' => (phpversion ())
                     );
        if (@$_POST["onymous"] == 'false') // send this data only if explicitly accepted
        {
            $current_user = wp_get_current_user();
            $data['email'] = ($current_user->user_email);
            $data['website'] = sanitize_text_field($_SERVER['HTTP_HOST']);
            $data['url'] = (get_site_url());
        }

        //extract data from the post
        //set POST variables
        $url = 'https://wordpress.dwbooster.com/licensesystem/debug-data.php';
        $fields = $data;

        wp_remote_post(
                         $url,
                         array ( 'body' => $fields )
                      );

	    wp_die(); // this is required to terminate immediately and return a proper response
    }
}


function cpapphb_feedback_javascript() {
    global $cpapphb_plugslug, $cpapphb_supportlink, $cpapphb_supportlink_full;
      ?>
	<script type="text/javascript">

$ = jQuery.noConflict()
$(window).on('load',function() {
        document.querySelector('[data-slug="<?php echo esc_js($cpapphb_plugslug); ?>"] .deactivate a').addEventListener('click', function(event){
            event.preventDefault()
            var urlRedirect = document.querySelector('[data-slug="<?php echo esc_js($cpapphb_plugslug); ?>"] .deactivate a').getAttribute('href');

            $('<div title="Quick Feedback"><div class="cpapphb-fb-body">'+
               '<style>.cpapphb-fb-body{padding:12px 6px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#1d2327;}.cpapphb-fb-body h3{margin:0 0 12px;font-size:14.5px;font-weight:600;}.abcreasonblock{margin-bottom:8px;padding:9px 12px;border:1px solid #e2e8f0;border-radius:6px;background:#fff;}.abcreasonblock label{display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;}.abcreasonblock input[type="text"]{width:100%;margin-top:8px;padding:6px 10px;border:1px solid #8c8f94;border-radius:5px;box-sizing:border-box;}.cpapphb-fb-support{margin-top:8px;padding:10px 12px;border-radius:6px;background:#f0f6fc;border:1px solid #c5d9ed;border-left:4px solid #2271b1;font-size:12.5px;line-height:1.5;}</style>'+
               '<h3>If you have a moment, please let us know why you are deactivating:</h3>'+
               '<form id="cpfeedbackform">'+

               '<div class="abcreasonblock"><label><input type="radio" name="abcm_reason" onclick="cpapphb_update_reason(this);" value="no-work"> The plugin didn\'t work</label>'+
                '<div id="abcm_nowork" class="cpapphb-fb-support" style="display:none;"><strong>We can help!</strong> We offer <strong>free support</strong> for this plugin. Feel free to open a support ticket at <a href="<?php echo esc_attr($cpapphb_supportlink_full); ?>" target="_blank"><strong><?php echo esc_attr($cpapphb_supportlink); ?></strong></a> and we will be happy to help.</div></div>'+

               '<div class="abcreasonblock"><label><input type="radio" name="abcm_reason" onclick="cpapphb_update_reason(this);" value="-"> I don\'t like to share my information with you</label></div>'+

               '<div class="abcreasonblock"><label><input type="radio" name="abcm_reason" onclick="cpapphb_update_reason(this);" value="temporary-deactivation"> It\'s a temporary deactivation. I\'m just debugging an issue.</label></div>'+

               '<div class="abcreasonblock"><label><input type="radio" name="abcm_reason" onclick="cpapphb_update_reason(this);" value="better-plugin"> I found a better plugin</label>'+
               '<div id="abcm_otherplugin" style="display:none;"><input type="text" name="abcm_otherpinfo" placeholder="What\'s the plugin name?" /></div></div>'+

               '<div class="abcreasonblock"><label><input type="radio" name="abcm_reason" onclick="cpapphb_update_reason(this);" value="other"> Other</label>'+
               '<div id="abcm_other" style="display:none;margin-top:6px;font-size:12.5px;color:#50575e;">Kindly tell us the reason so we can improve.<input type="text" name="abcm_otherinfo" /></div></div>'+

               '<div id="abcnofeedback" style="display:none;margin-top:14px;text-align:right;font-size:12.5px;color:#50575e;"><label style="cursor:pointer;"><input type="checkbox" name="cpabcanonymous" value="yes"> Anonymous feedback</label></div>'+

               '</form>'+
               '</div></div>'
      		  ).dialog({
                  width:'600',
      			dialogClass: 'wp-dialog',
                  modal: true,
                  close: function(event, ui)
                  {
                      $(this).dialog("close");
                      $(this).remove();
                  },
                  closeOnEscape: true,
                  buttons: [
                      {
                        id: 'abcdeactivatebtn',
                        text: "Skip & Deactivate",
                        click: function() {
                                   var answer = $("input[name='abcm_reason']:checked").val();
                                   if (answer == undefined || answer == '' || answer == '-')
                                       window.location.href = urlRedirect;
                                   else
                                   {
                                       var opinfo = $("input[name='abcm_otherpinfo']").val();
                                       var oinfo = $("input[name='abcm_otherinfo']").val();
                                       var isAnonymous = $("input[name='cpabcanonymous']:checked").length > 0;
                                       var data = {
		                                   	'action': 'cpapphb_feedback',
                                            '_wpnonce' : '<?php echo esc_js(wp_create_nonce( 'appointment-hour-booking-feedback' )); ?>',
		                                   	'answer': $("input[name='abcm_reason']:checked").val(),
                                            'opinfo': $("input[name='abcm_otherpinfo']").val(),
                                            'oinfo': $("input[name='abcm_otherinfo']").val(),
                                            'onymous': $("input[name='cpabcanonymous']:checked").length > 0
		                                   };
                                       $.post(ajaxurl, data, function(response) {
			                               window.location.href = urlRedirect;
		                               });
                                   }
      				           }
                      },
                      {
                        text: "We can help: Support Service",
                        click: function() {
                                   window.open('<?php echo esc_js($cpapphb_supportlink_full); ?>');
      						       $(this).dialog("close");
      				           }
                      },
                      {
                        text: "Cancel",
                        "class": 'button button-primary button-close',
                        click: function() {
      						       $(this).dialog("close");
      				           }
                      }
                  ]
              });
        })
});

function cpapphb_update_reason(field)
{
    document.getElementById("abcdeactivatebtn").value = 'Submit & Deactivate';
    document.getElementById("abcdeactivatebtn").innerHTML = '<span class="ui-button-text">Submit &amp; Deactivate</span>';
    document.getElementById("abcnofeedback").style.display = '';
    document.getElementById("abcm_other").style.display = 'none';
    document.getElementById("abcm_otherplugin").style.display = 'none';
    document.getElementById("abcm_nowork").style.display = 'none';
    if (field.value == '-')
    {
        document.getElementById("abcdeactivatebtn").value = 'Skip & Deactivate';
        document.getElementById("abcdeactivatebtn").innerHTML = '<span class="ui-button-text">Skip &amp; Deactivate</span>';
        document.getElementById("abcnofeedback").style.display = 'none';
    }
    else if (field.value == 'other')
        document.getElementById("abcm_other").style.display = '';
    else if (field.value == 'better-plugin')
        document.getElementById("abcm_otherplugin").style.display = '';
    else if (field.value == 'no-work')
        document.getElementById("abcm_nowork").style.display = '';
}

	</script><?php
}

