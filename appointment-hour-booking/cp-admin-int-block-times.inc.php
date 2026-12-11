<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

$this->item = isset( $_GET['cal'] ) ? intval( $_GET['cal'] ) : 0;

$current_user        = wp_get_current_user();
$current_user_access = current_user_can( 'manage_options' );

if ( ! $this->is_authorized_admin_booking( $this->item ) ) {
    wp_die( 
        esc_html__( 'Direct access not allowed.', 'appointment-hour-booking' ), 
        '', 
        array( 'response' => 403 ) 
    );
}

define('CPAPPHOURBK_BLOCK_TIMES', true);

$message = '';
$opensecond = false;



if ( 'POST' == $_SERVER['REQUEST_METHOD'] && isset( $_POST[$this->prefix.'_pform_process'] ) ) 
{
    echo '<div id="setting-error-settings_updated" class="updated settings-error"><p><strong>';
    esc_html_e('Booking added. It appears now in the','appointment-hour-booking');
    echo ' <a href="?page='.esc_attr($this->menu_parameter).'&cal='.intval($this->item).'&list=1">';
    esc_html_e('bookings list','appointment-hour-booking');
    echo '</a>. </strong></p></div>';
} else if ( 'POST' === $_SERVER['REQUEST_METHOD'] && ! empty( $_POST[ $this->prefix . '_blockmultiple' ] ) && $this->is_authorized_admin_booking( $this->item ) )
{
    $opensecond = true;
    echo '<div id="setting-error-settings_updated" class="updated settings-error"><p><strong>';
    esc_html_e('Blocked time added. It appears listed in the','appointment-hour-booking');
    echo ' <a href="?page='.esc_attr($this->menu_parameter).'&cal='.intval($this->item).'&list=1">';
    esc_html_e('bookings list','appointment-hour-booking');
    echo '</a>. ';
    esc_html_e('You can un-block it from the ','appointment-hour-booking');
    echo '<a href="?page='.esc_attr($this->menu_parameter).'&cal='.intval($this->item).'&list=1">';
    esc_html_e('bookings list','appointment-hour-booking');
    echo '</a>.</strong></p></div>';
}


$selected = array();
if (
    ! empty( $_POST['selectedcalendar'] ) &&
    is_array( $_POST['selectedcalendar'] ) &&
    ! empty( $_POST['anonce'] ) &&
    wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['anonce'] ) ), 'cpappb_actions_admin_block_times' )
)
{
    $sanitized_array = array_map( 'sanitize_text_field', wp_unslash( $_POST['selectedcalendar'] ) );    
    foreach ($sanitized_array as $item)
        $selected[] = intval($item);    
}
else
    $selected = array($this->item);


$nonce = wp_create_nonce( 'cpappb_actions_admin_block_times' );


?>
<div class="wrap ahb-admin-wrap ahb-blocktimes-page">

<div class="ahb-header">
	<div class="ahb-header-main">
		<h1><?php esc_html_e('Block Times','appointment-hour-booking'); ?></h1>
		<p class="ahb-header-subtitle"><?php echo esc_html($this->get_option('form_name','')); ?></p>
	</div>
	<div class="ahb-header-actions">
		<a href="<?php print esc_attr(admin_url('admin.php?page='.$this->menu_parameter));?>" class="ahb-return-link">&larr; <?php esc_html_e('Return to the calendars list','appointment-hour-booking'); ?></a>
	</div>
</div>


<div class="ahb-adintsection-container">
	<div class="ahb-breadcrumb">
		<div class="ahb-step<?php if (!$opensecond) { ?> ahb-step-active<?php } ?>" data-step="1">
			<i>A</i>
			<label><?php esc_html_e('Single - Block Existing Time-slot','appointment-hour-booking'); ?></label>
		</div>
		<div class="ahb-step<?php if ($opensecond) { ?> ahb-step-active<?php } ?>" data-step="2">
			<i>B</i>
			<label><?php esc_html_e('Multiple - Block time range','appointment-hour-booking'); ?></label>
		</div>
	</div>
    
    <div class="ahb-adintsection<?php if (!$opensecond) { ?> ahb-adintsection-active<?php } ?>" data-step="1">
       <div class="inside">
            <div class="ahb-callout">
                <div>
                    <p><?php echo wp_kses( 
                                __( 'This page is for <strong>blocking some of the available times</strong>. For services with multiple capacity be sure to select the "quantity" to be blocked.', 'appointment-hour-booking' ), 
                                array(
                                    'strong' => array(),
                                ) 
                            ); ?> 
                       <?php esc_html_e('To un-block times, delete the "blocked" entry from the','appointment-hour-booking'); ?> <a href="?page=<?php echo esc_attr($this->menu_parameter.'&cal='.$this->item); ?>&list=1"><?php esc_html_e('booking orders list','appointment-hour-booking'); ?></a>.</p>
                    <p><?php echo wp_kses( 
                                    __( 'If you want to block complete dates please use instead the <a href="https://apphourbooking.dwbooster.com/customdownloads/invalid-dates.png" target="_blank">invalid dates feature</a>.', 'appointment-hour-booking' ), 
                                    array(
                                        'a' => array(
                                            'href'   => array(),
                                            'target' => array(),
                                        ),
                                    ) 
                                ); ?></p>
                </div>
            </div>
            <div class="ahb-settings-group ahb-public-form-host">
                <script>var cpapphourbk_in_admin=true;</script>
                <?php $this->output_filter_content(array('id' => intval($this->item) ));  ?>
            </div>
       </div>
     </div>
     

    <div class="ahb-adintsection<?php if ($opensecond) { ?> ahb-adintsection-active<?php } ?>" data-step="2">
      <div class="inside ahb-bt-range-panel">   

        <div class="ahb-callout">
            <div>
                <p>
                    <?php 
                    echo wp_kses( 
                        __( 'This page is for <strong>blocking a range of time</strong> for ALL services and optionally for all booking forms.', 'appointment-hour-booking' ),
                        array(
                            'strong' => array(),
                        )
                    ); 
                    ?>
                </p>
                <p>
                    <?php 
                    echo wp_kses( 
                        __( 'If you want to block complete dates please use instead the <a href="https://apphourbooking.dwbooster.com/customdownloads/invalid-dates.png" target="_blank">invalid dates feature</a>.', 'appointment-hour-booking' ),
                        array(
                            'a' => array(
                                'href'   => array(),
                                'target' => array(),
                            ),
                        )
                    ); 
                    ?>
                </p>
            </div>
        </div>
         
        <div id="ahb_bt_error" class="ahb-callout is-danger ahb-hidden" role="alert"><p id="ahb_bt_error_text"></p></div>
        <div class="ahb-settings-group">
        <form class="cpp_form" name="cp_appbooking_pform_2" id="cp_appbooking_pform_2" action="" method="post" enctype="multipart/form-data" onsubmit="return validateblockedmultiple();">
        <input type="hidden" name="anonce" value="<?php echo esc_attr($nonce); ?>" />
        <input type="hidden" name="<?php echo esc_attr($this->prefix); ?>_blockmultiple" value="1" />

        <div class="ahb-block-grid">
            <div>
                <div class="ahb-block-field">
                    <label for="selectedcalendar"><?php esc_html_e('Booking Form','appointment-hour-booking'); ?></label>
                    <select name="selectedcalendar[]" id="selectedcalendar" multiple required>
                          <?php
                            $myrows     = $wpdb->get_results( "SELECT * FROM ".$wpdb->prefix."cpappbk_forms" );
                            foreach ( $myrows as $item ) {
                                $allowed_users = maybe_unserialize( $item->cp_user_access );
                                $has_user_access = is_array( $allowed_users ) && in_array( $current_user->ID, $allowed_users, true );

                                if ( $current_user_access || $has_user_access ) {
                                   $is_selected = ( ! empty( $selected ) && is_array( $selected ) && in_array( $item->id, $selected  ) ) ? ' selected' : '';
                                    echo '<option value="' . intval( $item->id ) . '"' . esc_html($is_selected) . '>';
                                    echo esc_html( $item->form_name );
                                    echo '</option>';
                                }
                            }
                          ?>
                    </select>
                    <p class="ahb-help-text"><?php esc_html_e('CTRL+click to mark multiple','appointment-hour-booking'); ?></p>
                </div>

                <div class="ahb-block-field">
                    <strong><?php esc_html_e('Start time','appointment-hour-booking'); ?></strong>
                    <div class="ahb-time-select-row">
                        <select name="h1"><?php
                            for ($i=0;$i<24;$i++)
                            {
                                echo '<option value="'.intval($i).'" '.(($i==8)?"selected":"").'>'.intval($i).'</option>';
                            }
                            ?></select>
                        <span>:</span>
                        <select name="m1"><?php
                            for ($i=0;$i<60;$i=$i+5)
                            {
                                echo '<option value="'.intval($i).'" '.(($i==0)?"selected":"").'>'.($i<10?"0":"").intval($i).'</option>';
                            }
                            ?></select>
                    </div>
                </div>

                <div class="ahb-block-field">
                    <strong><?php esc_html_e('End time','appointment-hour-booking'); ?></strong>
                    <div class="ahb-time-select-row">
                        <select name="h2"><?php
                            for ($i=0;$i<24;$i++)
                            {
                                echo '<option value="'.intval($i).'" '.(($i==17)?"selected":"").'>'.intval($i).'</option>';
                            }
                            ?></select>
                        <span>:</span>
                        <select name="m2"><?php
                            for ($i=0;$i<60;$i=$i+5)
                            {
                                echo '<option value="'.intval($i).'" '.(($i==0)?"selected":"").'>'.($i<10?"0":"").intval($i).'</option>';
                            }
                            ?></select>
                    </div>
                </div>
            </div>

            <div>
                <div class="ahb-block-field">
                    <strong><?php esc_html_e('Date','appointment-hour-booking'); ?></strong>
                    <div id="ahb_bt_datepicker"></div>
                    <p class="ahb-help-text"><?php esc_html_e('Click dates on the calendar to toggle selection.','appointment-hour-booking'); ?></p>
                    <div id="ahb_bt_chips_wrap" class="ahb-date-chips-wrap ahb-hidden">
                        <div class="ahb-date-chips-header">
                            <span id="ahb_bt_chips_count"></span>
                            <button type="button" class="ahb-date-chips-clear" onclick="ahbClearBlockedDates();"><?php esc_html_e('Clear all','appointment-hour-booking'); ?></button>
                        </div>
                        <div id="ahb_bt_chips" class="ahb-date-chips"></div>
                    </div>
                    <input autocomplete="off" type="hidden" id="bdate" name="bdate" required value="" />
                </div>
            </div>
        </div>

        <div class="ahb-buttons-container" style="margin-bottom:0;">
            <input type="submit" class="button button-primary" value="<?php esc_attr_e('Block time','appointment-hour-booking'); ?>" />
        </div>
        </form>
        </div>
       </div>	
    </div>     


</div>	

</div>


<script>
   function ahbShowBtError(msg) {
       var box = document.getElementById('ahb_bt_error');
       var txt = document.getElementById('ahb_bt_error_text');
       if (!box || !txt) return;
       if (!msg) {
           box.classList.add('ahb-hidden');
           txt.textContent = '';
       } else {
           txt.textContent = msg;
           box.classList.remove('ahb-hidden');
           box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
       }
   }

   function validateblockedmultiple() {
       ahbShowBtError('');
       if (document.getElementById("bdate").value == '')
       {
           ahbShowBtError('<?php echo esc_js(__('Please select at least one date in the calendar.','appointment-hour-booking')); ?>');
           return false;
       }
       var f = document.forms['cp_appbooking_pform_2'];
       if (f && f.h1 && f.m1 && f.h2 && f.m2)
       {
           var startMin = (parseInt(f.h1.value, 10) * 60) + parseInt(f.m1.value, 10);
           var endMin   = (parseInt(f.h2.value, 10) * 60) + parseInt(f.m2.value, 10);
           if (isNaN(startMin) || isNaN(endMin) || endMin <= startMin)
           {
               ahbShowBtError('<?php echo esc_js(__('End time must be after start time.','appointment-hour-booking')); ?>');
               return false;
           }
       }
       return true;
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
				var targetTop = Math.max(0, Math.floor($container.offset().top - adminBarH - 12));
				if ($(window).scrollTop() > targetTop) {
					$(window).scrollTop(targetTop);
				}
			}
		};

    var dates = [];

    function renderDateChips() {
        dates.sort();
        $("#bdate").val(dates.join(","));
        var $wrap = $("#ahb_bt_chips_wrap");
        var $list = $("#ahb_bt_chips");
        var $cnt  = $("#ahb_bt_chips_count");
        $list.empty();
        if (dates.length === 0) {
            $wrap.addClass('ahb-hidden');
            return;
        }
        $wrap.removeClass('ahb-hidden');
        $cnt.text(dates.length + ' ' + (dates.length === 1 ? '<?php echo esc_js(__('date selected','appointment-hour-booking')); ?>' : '<?php echo esc_js(__('dates selected','appointment-hour-booking')); ?>'));
        for (var i = 0; i < dates.length; i++) {
            (function(dStr) {
                var $chip = $('<span class="ahb-date-chip"></span>').text(dStr);
                var $rm = $('<button type="button" aria-label="<?php echo esc_js(__('Remove date','appointment-hour-booking')); ?>">&times;</button>').on('click', function() {
                    var idx = $.inArray(dStr, dates);
                    if (idx > -1) dates.splice(idx, 1);
                    renderDateChips();
                    $("#ahb_bt_datepicker").datepicker("refresh");
                });
                $chip.append($rm);
                $list.append($chip);
            })(dates[i]);
        }
        ahbShowBtError('');
    }

    window['ahbClearBlockedDates'] = function() {
        dates = [];
        renderDateChips();
        $("#ahb_bt_datepicker").datepicker("refresh");
    };

 	$("#ahb_bt_datepicker").datepicker({
                    dateFormat: '<?php echo 'yy-mm-dd'; ?>',
                    firstDay: 0,
                    beforeShowDay: function(d) {
                        var dd = $.datepicker.formatDate("yy-mm-dd", d);
                        for (var i = 0; i < dates.length; i++) 
                        {
                            if (dates[i] == dd) {
                                return [true, 'ahb_bt_selected'];
                            }
                        }
                        setTimeout(function () {
                            $(".ui-state-active").removeClass("ui-state-active");
                        },20);
                        return [true, ''];
                    },
                    onSelect: function(selectedDate) {
                        var idx = $.inArray(selectedDate, dates);
                        if (idx > -1)
                            dates.splice(idx, 1);
                        else
                            dates.push(selectedDate);
                        renderDateChips();
                        $(".ui-state-active").removeClass("ui-state-active");
                    }
                 });
 
	}); 
  jQuery( function() {
    jQuery( "#admin-tabs" ).tabs();
  } );
  </script>