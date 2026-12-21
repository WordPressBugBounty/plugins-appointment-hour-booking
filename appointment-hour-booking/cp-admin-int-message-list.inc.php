<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

$this->item = ( isset( $_GET['cal'] ) ? intval( $_GET['cal'] ) : 0 );

$current_user        = wp_get_current_user();
$current_user_access = current_user_can( 'manage_options' );

if (
    ! is_admin() ||
    ( ! $current_user_access && ( $this->item <= 0 || ! $this->check_current_user_access( $this->item ) ) )
) {
    echo 'Direct access not allowed.';
    exit;
}

$booking_nonce_action = 'cpappb_actions_booking_' . intval( $this->item );

// Helper closure to verify booking belongs to the current form (or an authorized form if cal=0 for admins)
$can_manage_booking = function( $booking_id ) use ( $wpdb, $current_user_access ) {
    $booking_id = intval( $booking_id );
    if ( $booking_id <= 0 ) {
        return false;
    }
    $form_id = $wpdb->get_var(
        $wpdb->prepare( "SELECT formid FROM `{$wpdb->prefix}cpappbk_messages` WHERE id = %d", $booking_id )
    );
    if ( null === $form_id ) {
        return false;
    }
    $form_id = intval( $form_id );
    if ( $this->item > 0 && $form_id !== $this->item ) {
        return false;
    }
    return $current_user_access || $this->check_current_user_access( $form_id );
};

$current_page = intval( (empty($_GET["p"])?0:$_GET["p"]) );
if (!$current_page) $current_page = 1;
$records_per_page = 50;

$message = "";

if ( isset( $_GET['statusmark'] ) && $_GET['statusmark'] != '' ) {
    $this->verify_nonce( sanitize_text_field( $_GET['anonce'] ), $booking_nonce_action );
    for ( $i = 0; $i <= $records_per_page; $i++ ) {
        if ( isset( $_GET[ 'c' . $i ] ) && $_GET[ 'c' . $i ] != '' ) {
            $target_id = intval( $_GET[ 'c' . $i ] );
            if ( $can_manage_booking( $target_id ) ) {
                $this->update_status( $target_id, sanitize_text_field( $_GET['sbmi'] ) );
            }
        }
    }
    $message = __( 'Marked items status updated', 'appointment-hour-booking' );
} else if ( isset( $_GET['resend'] ) && $_GET['resend'] != '' ) {
    $this->verify_nonce( sanitize_text_field( $_GET['anonce'] ), $booking_nonce_action );
    $resend_id = intval( $_GET['resend'] );
    if ( $can_manage_booking( $resend_id ) ) {
        $this->ready_to_go_reservation( $resend_id, '', true );
        $message = __( 'Notification emails resent for the booking', 'appointment-hour-booking' );
    }
} else if ( isset( $_GET['delmark'] ) && $_GET['delmark'] != '' ) {
    $this->verify_nonce( sanitize_text_field( $_GET['anonce'] ), $booking_nonce_action );
    for ( $i = 0; $i <= $records_per_page; $i++ ) {
        if ( isset( $_GET[ 'c' . $i ] ) && $_GET[ 'c' . $i ] != '' ) {
            $del_id = intval( $_GET[ 'c' . $i ] );
            if ( $can_manage_booking( $del_id ) ) {
                do_action( 'cpappb_item_deleted', $del_id );
                $wpdb->query( $wpdb->prepare( 'DELETE FROM `' . $wpdb->prefix . 'cpappbk_messages` WHERE id=%d', $del_id ) );
            }
        }
    }
    do_action( 'cpappb_cache_clean', $this->item );
    $message = __( 'Marked items deleted', 'appointment-hour-booking' );
} else if ( isset( $_GET['del'] ) && $_GET['del'] == 'all' ) {
    $this->verify_nonce( sanitize_text_field( $_GET['anonce'] ), $booking_nonce_action );
    if ( $this->item == '' || $this->item == '0' ) {
        if ( $current_user_access ) {
            $wpdb->query( 'DELETE FROM `' . $wpdb->prefix . 'cpappbk_messages`' );
        }
    } else if ( $this->check_current_user_access( $this->item ) ) {
        $wpdb->query( $wpdb->prepare( 'DELETE FROM `' . $wpdb->prefix . 'cpappbk_messages` WHERE formid=%d', $this->item ) );
    }
    do_action( 'cpappb_cache_clean', $this->item );
    $message = __( 'All items deleted', 'appointment-hour-booking' );
} else if ( isset( $_GET['lu'] ) && $_GET['lu'] != '' ) {
    $this->verify_nonce( sanitize_text_field( $_GET['anonce'] ), $booking_nonce_action );
    $lu_id = intval( $_GET['lu'] );
    if ( $can_manage_booking( $lu_id ) ) {
        $myrows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . $wpdb->prefix . "cpappbk_messages WHERE id=%d", $lu_id ) );
        $params = unserialize( $myrows[0]->posted_data );
        $params['paid'] = sanitize_text_field( $_GET['status'] );
        $params['payment_type'] = __( 'Manually updated', 'appointment-hour-booking' );
        $wpdb->query( $wpdb->prepare( 'UPDATE `' . $wpdb->prefix . 'cpappbk_messages` SET posted_data=%s WHERE id=%d', serialize( $params ), $lu_id ) );
        $message = __( 'Item updated', 'appointment-hour-booking' );
    }
} else if ( isset( $_GET['ld'] ) && $_GET['ld'] != '' ) {
    $this->verify_nonce( sanitize_text_field( $_GET['anonce'] ), $booking_nonce_action );
    $ld_id = intval( $_GET['ld'] );
    if ( $can_manage_booking( $ld_id ) ) {
        do_action( 'cpappb_item_deleted', $ld_id );
        $wpdb->query( $wpdb->prepare( 'DELETE FROM `' . $wpdb->prefix . 'cpappbk_messages` WHERE id=%d', $ld_id ) );
        $message = __( 'Item deleted', 'appointment-hour-booking' );
    }
} else if ( isset( $_GET['an'] ) && $_GET['an'] != '' ) {
    $this->verify_nonce( sanitize_text_field( $_GET['anonce'] ), $booking_nonce_action );
    $an_id = intval( $_GET['an'] );
    if ( $can_manage_booking( $an_id ) ) {
        if ( isset( $this->gdpr ) && method_exists( $this->gdpr, 'anonymize_booking_by_id' ) ) {
            $this->gdpr->anonymize_booking_by_id( $an_id );
        }
        $message = __( 'Booking personal data anonymized', 'appointment-hour-booking' );
    }
} else if ( isset( $_GET['ud'] ) && $_GET['ud'] != '' ) {
    $this->verify_nonce( sanitize_text_field( $_GET['anonce'] ), $booking_nonce_action );
    $ud_id = intval( $_GET['ud'] );
    if ( $can_manage_booking( $ud_id ) ) {
        if ( isset( $_GET['udidx'] ) ) {
            $this->update_status( $ud_id, sanitize_text_field( $_GET['status'] ), intval( $_GET['udidx'] ) );
        } else {
            $this->update_status( $ud_id, sanitize_text_field( $_GET['status'] ) );
        }
        if ( ! empty( $_GET['or'] ) && $_GET['or'] == 'shlist' ) {
            ?><script type="text/javascript">
            document.location = 'admin.php?page=<?php echo esc_js( $this->menu_parameter ); ?>&schedule=1&cal=<?php echo intval( $_GET['cal'] ); ?>#sb<?php echo intval( $_GET['ud'] ) . '_' . intval( $_GET['udidx'] ); ?>';
            </script><?php
            exit;
        }
        $message = __( 'Status updated', 'appointment-hour-booking' );
    }
}

if ($this->item != 0)
    $myform = $wpdb->get_results( $wpdb->prepare('SELECT * FROM '.$wpdb->prefix.'cpappbk_forms WHERE id=%d' ,$this->item) ); 

$rawfrom = (isset($_GET["dfrom"]) ? sanitize_text_field($_GET["dfrom"]) : '');
$rawto = (isset($_GET["dto"]) ? sanitize_text_field(@$_GET["dto"]) : '');
if ($this->get_option('date_format', 'mm/dd/yy') == 'dd/mm/yy')
{
    $rawfrom = str_replace('/','.',$rawfrom);
    $rawto = str_replace('/','.',$rawto);
}

$cond = '';

if ( ! empty( $_GET['search'] ) ) {
    $search = sanitize_text_field( wp_unslash( $_GET['search'] ) );
    $like   = '%' . $wpdb->esc_like( $search ) . '%';    
    $cond .= $wpdb->prepare( ' AND (data LIKE %s OR posted_data LIKE %s)', $like, $like );
}

if ( $rawfrom != '' ) {
    $date_start = gmdate( 'Y-m-d', strtotime( $rawfrom ) );
    $cond      .= $wpdb->prepare( ' AND (`time` >= %s)', $date_start );
}

if ( $rawto != '' ) {
    $date_end = gmdate( 'Y-m-d', strtotime( $rawto ) );
    $cond    .= $wpdb->prepare( ' AND (`time` <= %s)', $date_end . ' 23:59:59' );
}

if ( $this->item != 0 ) {
    $cond .= $wpdb->prepare( ' AND formid = %d', $this->item );
}

$table_name = $wpdb->prefix . 'cpappbk_messages';

// Quick status tab filter (preserves base search/date/form filters)
$base_cond = $cond;
$ostatus   = isset( $_GET['ostatus'] ) ? sanitize_key( wp_unslash( $_GET['ostatus'] ) ) : 'all';
$allowed_ostatus = array( 'all', 'approved', 'pending', 'cancelled', 'attended' );
if ( ! in_array( $ostatus, $allowed_ostatus, true ) ) {
    $ostatus = 'all';
}

$status_sql_map = array(
    'approved'  => $wpdb->prepare( ' AND posted_data LIKE %s', '%"cancelled";s:0:""%' ),
    'pending'   => $wpdb->prepare( ' AND posted_data LIKE %s', '%"cancelled";s:7:"Pending"%' ),
    'cancelled' => $wpdb->prepare( ' AND (posted_data LIKE %s OR posted_data LIKE %s OR posted_data LIKE %s)', '%"cancelled";s:9:"Cancelled"%', '%"cancelled";s:21:"Cancelled by customer"%', '%"cancelled";s:8:"Rejected"%' ),
    'attended'  => $wpdb->prepare( ' AND posted_data LIKE %s', '%"cancelled";s:8:"Attended"%' ),
);

// Compute quick tab counts in a single fast aggregate query
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$tab_counts_sql = $wpdb->prepare(
    "SELECT
        COUNT(id) AS total_all,
        SUM(CASE WHEN posted_data LIKE %s THEN 1 ELSE 0 END) AS total_approved,
        SUM(CASE WHEN posted_data LIKE %s THEN 1 ELSE 0 END) AS total_pending,
        SUM(CASE WHEN posted_data LIKE %s OR posted_data LIKE %s OR posted_data LIKE %s THEN 1 ELSE 0 END) AS total_cancelled,
        SUM(CASE WHEN posted_data LIKE %s THEN 1 ELSE 0 END) AS total_attended
     FROM {$table_name} WHERE 1=1 {$base_cond}",
    '%"cancelled";s:0:""%',
    '%"cancelled";s:7:"Pending"%',
    '%"cancelled";s:9:"Cancelled"%',
    '%"cancelled";s:21:"Cancelled by customer"%',
    '%"cancelled";s:8:"Rejected"%',
    '%"cancelled";s:8:"Attended"%'
);
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$tab_counts_row = $wpdb->get_row( $tab_counts_sql );

$ostatus_counts = array(
    'all'       => $tab_counts_row ? intval( $tab_counts_row->total_all ) : 0,
    'approved'  => $tab_counts_row ? intval( $tab_counts_row->total_approved ) : 0,
    'pending'   => $tab_counts_row ? intval( $tab_counts_row->total_pending ) : 0,
    'cancelled' => $tab_counts_row ? intval( $tab_counts_row->total_cancelled ) : 0,
    'attended'  => $tab_counts_row ? intval( $tab_counts_row->total_attended ) : 0,
);

if ( $ostatus !== 'all' && isset( $status_sql_map[ $ostatus ] ) ) {
    $cond .= $status_sql_map[ $ostatus ];
}

// First Query: Pagination Count
$count_query = "SELECT count(id) as ck FROM {$table_name} WHERE 1=1 {$cond} ORDER BY `time` DESC";
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$eventscount = $wpdb->get_results( $count_query );

$total_pages = ceil( $eventscount[0]->ck / $records_per_page );

$offset       = ( $current_page - 1 ) * $records_per_page;
$limit_clause = $wpdb->prepare( " LIMIT %d, %d", $offset, $records_per_page );

$events_query = "SELECT * FROM {$table_name} WHERE 1=1 {$cond} ORDER BY `time` DESC {$limit_clause}";

$events_query = apply_filters( 'cpappb_messages_query', $events_query );

// Second Query: Items
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$events = $wpdb->get_results( $events_query );

$nonce            = wp_create_nonce( $booking_nonce_action );
$can_reply        = $this->check_current_user_access_settings( $this->item );
$can_toggle_ai    = current_user_can( 'manage_options' );
$reply_nonce      = $can_reply ? wp_create_nonce( 'cpappb_reply_nonce' ) : '';
$ai_reply_enabled = ( get_option( 'cpappb_ai_reply_enabled', '0' ) === '1' );

?>
<div class="wrap ahb-admin-wrap">
    <div class="ahb-header">
        <div class="ahb-header-main">
            <h1><?php esc_html_e('Booking Orders','appointment-hour-booking'); ?> &mdash; <?php if ($this->item != 0) echo esc_html($myform[0]->form_name); else echo 'All forms'; ?></h1>
        </div>
        <div class="ahb-header-actions">
            <a href="<?php print esc_attr(admin_url('admin.php?page='.$this->menu_parameter));?>" class="ahb-return-link">&larr; <?php esc_html_e('Return to the calendars list','appointment-hour-booking'); ?></a>
        </div>
    </div>
<hr class="wp-header-end">

    <?php if ($message && !isset($_GET['ud'])) echo "<div id='setting-error-settings_updated' class='updated notice is-dismissible'><p><strong>".esc_html($message)."</strong></p></div>"; ?>

<script type="text/javascript">
     // AJAX Status Update
     function cp_UpsItem(id) {
         var selectBox = document.getElementById("sb" + id);
         var status = selectBox.options[selectBox.selectedIndex].value;
         var url = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&anonce=<?php echo esc_js($nonce); ?>&cal=<?php echo intval($_GET["cal"]); ?>&list=1&ud=' + id + '&status=' + encodeURIComponent(status) + '&r=' + Math.random();
         
         selectBox.disabled = true;
         
         jQuery.get(url, function() {
             selectBox.disabled = false;
             var tr = jQuery(selectBox).closest('tr');
             var lowerStatus = status.toLowerCase();
             
             // Toggle cancelled class based on status
             if (lowerStatus === 'cancelled' || lowerStatus === 'cancelled by customer') {
                 tr.addClass('cpappb_cancelled');
             } else {
                 tr.removeClass('cpappb_cancelled');
             }
             
             // Visual feedback
             var check = jQuery('<span style="color:green; margin-left:5px; font-weight:bold;">&#10003;</span>');
             jQuery(selectBox).after(check);
             check.fadeOut(2000, function() { jQuery(this).remove(); });
         });
     }

     // AJAX Toggle Payment (works from either the Paid/Unpaid pill or the Toggle Payment row action)
     function cp_updateMessageItem(id, status, triggerElement) {
         var $trigger = jQuery(triggerElement);
         var $tr      = $trigger.closest('tr');
         if ($tr.data('ahbPaySaving')) return;
         $tr.data('ahbPaySaving', true);

         var url      = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&anonce=<?php echo esc_js($nonce); ?>&cal=<?php echo intval($_GET["cal"]); ?>&list=1&status=' + status + '&lu=' + id + '&r=' + Math.random();
         var $cell    = $tr.find('td.ahb-col-paid');
         if (!$cell.length) $cell = $tr.find('td').eq(4);
         var $rowLink = $tr.find('.ahb-toggle-payment-link');
         var $pillBtn = $cell.find('.ahb-pill-toggle');

         $rowLink.css({'opacity': '0.5', 'pointer-events': 'none'});
         $pillBtn.prop('disabled', true).css('opacity', '0.55');

         jQuery.get(url).done(function() {
             var isNowPaid  = (String(status) === '1');
             var nextStatus = isNowPaid ? '0' : '1';

             $rowLink.attr('onclick', 'cp_updateMessageItem(' + id + ',' + nextStatus + ', this);');

             if (isNowPaid) {
                 $cell.html(
                     '<button type="button" class="ahb-pill ahb-pill-toggle is-paid" onclick="cp_updateMessageItem(' + id + ',0,this);" title="<?php echo esc_js(__('Click to mark as Unpaid','appointment-hour-booking')); ?>"><?php echo esc_js(__('Paid','appointment-hour-booking')); ?></button>' +
                     '<div class="ahb-help-text" style="margin-top:4px;font-size:11px;"><?php echo esc_js(__('Manually updated','appointment-hour-booking')); ?></div>'
                 );
             } else {
                 $cell.html(
                     '<button type="button" class="ahb-pill ahb-pill-toggle is-unpaid" onclick="cp_updateMessageItem(' + id + ',1,this);" title="<?php echo esc_js(__('Click to mark as Paid','appointment-hour-booking')); ?>"><?php echo esc_js(__('Unpaid','appointment-hour-booking')); ?></button>'
                 );
             }
         }).always(function() {
             $tr.data('ahbPaySaving', false);
             $rowLink.css({'opacity': '1', 'pointer-events': ''});
             $cell.find('.ahb-pill-toggle').prop('disabled', false).css('opacity', '1');
         });
     }

    function cp_resendMessageItem(id, element) {
        if (confirm('<?php echo esc_js(__('Are you sure that you want to resend the notification emails for this item?','appointment-hour-booking')); ?>')) {
            var url = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&anonce=<?php echo esc_js($nonce); ?>&cal=<?php echo intval($_GET["cal"]); ?>&list=1&resend='+id+'&r='+Math.random();
            var $link = jQuery(element);
            var originalText = $link.text();
            
            // Visual feedback while processing
            $link.text('<?php echo esc_js(__('Sending...','appointment-hour-booking')); ?>').css({'pointer-events': 'none', 'opacity': '0.5'});
            
            jQuery.get(url, function() {
                // Success state
                $link.text('<?php echo esc_js(__('Sent!','appointment-hour-booking')); ?>').css('color', 'green');
                
                // Revert to original state after 2 seconds
                setTimeout(function() {
                    $link.text(originalText).css({'pointer-events': 'auto', 'opacity': '1', 'color': ''});
                }, 2000);
            });
        }
     } 
     
     function cp_anonymizeMessageItem(id, element) {
        if (confirm('<?php echo esc_js(__('Anonymize all personal data (name, email, phone, IP, and uploaded files) for this booking while keeping the appointment slot intact? This cannot be undone.', 'appointment-hour-booking')); ?>')) {
            var url = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&anonce=<?php echo esc_js($nonce); ?>&cal=<?php echo intval($_GET["cal"]); ?>&list=1&an=' + id + '&r=' + Math.random();
            var $link = jQuery(element);
            $link.text('<?php echo esc_js(__('Anonymizing...', 'appointment-hour-booking')); ?>').css({'pointer-events': 'none', 'opacity': '0.5'});
            jQuery.get(url, function() {
                location.reload();
            });
        }
     }

     function cp_deleteMessageItem(id, element) {
        if (confirm('<?php echo esc_js(__('Are you sure that you want to delete this item?','appointment-hour-booking')); ?>')) {
            var url = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&anonce=<?php echo esc_js($nonce); ?>&cal=<?php echo intval($_GET["cal"]); ?>&list=1&ld='+id+'&r='+Math.random();
            var $tr = jQuery(element).closest('tr');
            
            // Visual feedback while processing
            $tr.css('opacity', '0.5');
            
            jQuery.get(url, function() {
                // Smoothly fade out and remove the row
                $tr.fadeOut(400, function() {
                    jQuery(this).remove();
                });
            });
        }
     }
     function cp_deletemarked() {
        if (confirm('Are you sure that you want to delete the marked items?'))
            document.dex_table_form.submit();
     }
     function cp_statusmarked() {
        if (confirm('Are you sure that you want to change the status of the marked items?')) {                
            document.dex_table_form.delmark.value = '';
            document.dex_table_form.statusmark.value = '1';
            var status = document.getElementById("statusbox_markeditems").options[document.getElementById("statusbox_markeditems").selectedIndex].value;
            document.dex_table_form.sbmi.value = status;        
            document.dex_table_form.submit();
        }
     }  
     function cp_deleteall() {
        if (confirm('Are you sure that you want to delete ALL bookings for this form?')) {
            if (confirm('Please note that this action cannot be undone. ALL THE BOOKINGS of this form will be DELETED. Are you sure that you want to delete ALL bookings for this form?'))
                document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal=<?php echo intval($_GET["cal"]); ?>&list=1&del=all&anonce=<?php echo esc_js($nonce); ?>&r='+Math.random();
        }
     }
     function cp_markall() {
         var ischecked = document.getElementById("cpcontrolck").checked;
         <?php for ($i=0; $i<$records_per_page; $i++) if (isset($events[$i])) { ?>
         if(document.forms.dex_table_form.c<?php echo intval($i); ?>) {
             document.forms.dex_table_form.c<?php echo intval($i); ?>.checked = ischecked;
         }
         <?php } ?>
         if (typeof ahbRefreshSelectedBadge === 'function') ahbRefreshSelectedBadge();
     }
     function do_dexapp_print() {
          w=window.open();
          w.document.write("<style>.ahbnoprint, .check-column, .cpnopr{display:none;} table{border-collapse:collapse;width:100%;font-family:sans-serif;} th, td{border:1px solid #ddd;padding:8px;text-align:left;} th{background-color:#f4f4f4;}</style>"+document.getElementById('dex_printable_contents').innerHTML);
          w.print();
          w.close();
     }
    </script>

    <?php
    $pill_base_url = 'admin.php?page=' . urlencode( $this->menu_parameter )
        . '&cal=' . intval( $this->item )
        . '&list=1'
        . '&dfrom=' . urlencode( ! empty( $_GET['dfrom'] ) ? sanitize_text_field( wp_unslash( $_GET['dfrom'] ) ) : '' )
        . '&dto=' . urlencode( ! empty( $_GET['dto'] ) ? sanitize_text_field( wp_unslash( $_GET['dto'] ) ) : '' )
        . '&search=' . urlencode( ! empty( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '' );
    $ostatus_tabs = array(
        'all'       => __( 'All', 'appointment-hour-booking' ),
        'approved'  => __( 'Approved', 'appointment-hour-booking' ),
        'pending'   => __( 'Pending', 'appointment-hour-booking' ),
        'cancelled' => __( 'Cancelled / Rejected', 'appointment-hour-booking' ),
        'attended'  => __( 'Attended', 'appointment-hour-booking' ),
    );
    ?>
    <div class="ahb-filter-pills" role="navigation" aria-label="<?php esc_attr_e('Filter bookings by status','appointment-hour-booking'); ?>">
        <?php foreach ( $ostatus_tabs as $tab_key => $tab_label ) : ?>
            <a href="<?php echo esc_url( $pill_base_url . '&ostatus=' . $tab_key ); ?>" class="ahb-filter-pill<?php echo ( $ostatus === $tab_key ) ? ' is-active' : ''; ?>">
                <span><?php echo esc_html( $tab_label ); ?></span>
                <span class="ahb-filter-pill-count"><?php echo intval( $ostatus_counts[ $tab_key ] ); ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="tablenav top ahb-orders-toolbar">
        <form action="admin.php" method="get">
            <input type="hidden" name="page" value="<?php echo esc_attr($this->menu_parameter); ?>" />
            <input type="hidden" name="cal" value="<?php echo esc_attr($this->item); ?>" />
            <input type="hidden" name="list" value="1" />
            <input type="hidden" name="ostatus" value="<?php echo esc_attr($ostatus); ?>" />
            <input type="hidden" name="anonce" value="<?php echo esc_attr($nonce); ?>" />
            
            <div class="actions ahbno-wrap-div">
                <select id="cal" name="cal" class="selectmh">
                    <?php if ($current_user_access) { ?> <option value="0">[<?php esc_html_e('All Items','appointment-hour-booking'); ?>]</option><?php } ?>
                    <?php
                    $myrows = $wpdb->get_results( "SELECT * FROM ".$wpdb->prefix."cpappbk_forms" ); 
                    $saved_id = $this->item;
                    foreach ($myrows as $item) {
                        $this->setId($item->id);
                        if ($current_user_access || @in_array($current_user->ID, unserialize($this->get_option("cp_user_access",serialize(array())))))
                            echo '<option value="'.esc_attr($item->id).'"'.(intval($item->id)==intval($saved_id)?" selected":"").'>'.esc_html($item->form_name).'</option>';
                    }
                    $this->setId($saved_id);
                    ?>
                </select>
                
                <input type="search" name="search" placeholder="<?php esc_attr_e('Search...','appointment-hour-booking'); ?>" value="<?php echo esc_attr((!empty($_GET["search"])?sanitize_text_field($_GET["search"]):'')); ?>">
                <input autocomplete="off" type="date" id="dfrom" name="dfrom" placeholder="<?php esc_attr_e('From','appointment-hour-booking'); ?>" value="<?php echo esc_attr((!empty($_GET["dfrom"])?sanitize_text_field($_GET["dfrom"]):'')); ?>" size="10">
                <input autocomplete="off" type="date" id="dto" name="dto" placeholder="<?php esc_attr_e('To','appointment-hour-booking'); ?>" value="<?php echo esc_attr((!empty($_GET["dto"])?sanitize_text_field($_GET["dto"]):'')); ?>" size="10">
                
                <input type="submit" name="ds" value="<?php esc_html_e('Filter','appointment-hour-booking'); ?>" class="button button-primary buttonnf">
                <input type="submit" name="<?php echo esc_attr($this->prefix); ?>_csv1" value="<?php esc_html_e('Export CSV','appointment-hour-booking'); ?>" class="button buttonnf">
            </div>
        </form>

        <div class="tablenav-pages ahb-wp-pagination<?php if($total_pages <= 1) echo ' one-page'; ?>">
            <?php if ( $total_pages > 0 ) : ?>
                <span class="displaying-num"><?php
	/* translators: %s: Number of items. */
	echo esc_html( sprintf( _n( '%s item', '%s items', $eventscount[0]->ck, 'appointment-hour-booking' ), number_format_i18n( $eventscount[0]->ck ) ) );
	?></span>
                
                <?php 
                // Build the base URL for the pagination links
                $base_url = 'admin.php?page='.esc_attr($this->menu_parameter).'&cal='.intval($this->item).'&list=1&ostatus='.urlencode($ostatus).'&dfrom='.urlencode(sanitize_text_field((!empty($_GET["dfrom"])?sanitize_text_field($_GET["dfrom"]):''))).'&dto='.urlencode(sanitize_text_field((!empty($_GET["dto"])?sanitize_text_field($_GET["dto"]):''))).'&search='.urlencode($this->clean_sanitize((!empty($_GET["search"])?sanitize_text_field(wp_unslash($_GET["search"])):'')));
                ?>
                <span class="pagination-links">
                    <?php if ( $current_page == 1 ) : ?>
                        <span class="tablenav-pages-navspan button disabled" aria-hidden="true">&laquo;</span>
                        <span class="tablenav-pages-navspan button disabled" aria-hidden="true">&lsaquo;</span>
                    <?php else : ?>
                        <a class="first-page button" href="<?php echo esc_url($base_url . '&p=1'); ?>"><span class="screen-reader-text"><?php esc_html_e( 'First page', 'appointment-hour-booking' ); ?></span><span aria-hidden="true">&laquo;</span></a>
                        <a class="prev-page button" href="<?php echo esc_url($base_url . '&p=' . ($current_page - 1)); ?>"><span class="screen-reader-text"><?php esc_html_e( 'Previous page', 'appointment-hour-booking' ); ?></span><span aria-hidden="true">&lsaquo;</span></a>
                    <?php endif; ?>

                    <span class="paging-input">
                        <label for="current-page-selector" class="screen-reader-text"><?php esc_html_e( 'Current Page', 'appointment-hour-booking' ); ?></label>
                        <input class="current-page" id="current-page-selector" type="text" name="p" value="<?php echo esc_attr( $current_page ); ?>" size="<?php echo intval(strlen( (string) $total_pages )); ?>" aria-describedby="table-paging" onkeydown="if(event.keyCode==13) { window.location.href='<?php echo esc_url_raw($base_url); ?>&p='+this.value; return false; }">
                        <span class="tablenav-paging-text"> <?php esc_html_e( 'of', 'appointment-hour-booking' ); ?> <span class="total-pages"><?php echo esc_html( number_format_i18n( $total_pages ) ); ?></span></span>
                    </span>

                    <?php if ( $current_page == $total_pages ) : ?>
                        <span class="tablenav-pages-navspan button disabled" aria-hidden="true">&rsaquo;</span>
                        <span class="tablenav-pages-navspan button disabled" aria-hidden="true">&raquo;</span>
                    <?php else : ?>
                        <a class="next-page button" href="<?php echo esc_url($base_url . '&p=' . ($current_page + 1)); ?>"><span class="screen-reader-text"><?php esc_html_e( 'Next page', 'appointment-hour-booking' ); ?></span><span aria-hidden="true">&rsaquo;</span></a>
                        <a class="last-page button" href="<?php echo esc_url($base_url . '&p=' . $total_pages); ?>"><span class="screen-reader-text"><?php esc_html_e( 'Last page', 'appointment-hour-booking' ); ?></span><span aria-hidden="true">&raquo;</span></a>
                    <?php endif; ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
    <div class="clear"></div>
    <div id="dex_printable_contents">
        <form name="dex_table_form" id="dex_table_form" action="admin.php" method="get">
            <input type="hidden" name="page" value="<?php echo esc_attr($this->menu_parameter); ?>" />
            <input type="hidden" name="cal" value="<?php echo intval($_GET["cal"]); ?>" />
            <input type="hidden" name="list" value="1" />
            <input type="hidden" name="delmark" value="1" />
            <input type="hidden" name="statusmark" value="" />
            <input type="hidden" name="sbmi" value="" /> 
            <input type="hidden" name="anonce" value="<?php echo esc_attr($nonce); ?>" />
            <div class="ahb-orderssection-container">
            <table class="wp-list-table widefat fixed striped ahb-orders-list">
                <thead>
                <tr>
                    <td id="cb" class="manage-column column-cb check-column"><input type="checkbox" name="cpcontrolck" id="cpcontrolck" value="" onclick="cp_markall();"></td>
                    <th scope="col" class="manage-column column-id" ><?php esc_html_e('ID','appointment-hour-booking'); ?></th>
                    <th scope="col" class="manage-column column-date" ><?php esc_html_e('Submission Date','appointment-hour-booking'); ?></th>
                    <th scope="col" class="manage-column column-email" ><?php esc_html_e('Email','appointment-hour-booking'); ?></th>
                    <th scope="col" class="manage-column column-message" ><?php esc_html_e('Message','appointment-hour-booking'); ?></th>
                    <th scope="col" class="manage-column column-status" ><?php esc_html_e('Paid Status','appointment-hour-booking'); ?></th>
                    <th scope="col" class="manage-column column-options cpnopr"><?php esc_html_e('Actions','appointment-hour-booking'); ?></th>
                </tr>
                </thead>
                <tbody id="the-list">
                 <?php for ($i=0; $i<$records_per_page; $i++) if (isset($events[$i])) {
                          $posted_data = unserialize($events[$i]->posted_data);
                          $cancelled = 0;
                          $status = '';
                          if (!is_array($posted_data)) $posted_data = array();
                          if (!is_array($posted_data["apps"])) $posted_data["apps"] = array();			  
                          for($k=0; $k<count($posted_data["apps"]); $k++)
                              if ($posted_data["apps"][$k]["cancelled"] != '') {
                                  $cancelled++;
                                  $status = $posted_data["apps"][$k]["cancelled"];
                              }
                          if ($cancelled && $cancelled != count($posted_data["apps"])) 
                             $status = '';

                          $raw_data = $events[$i]->data;
                          $display_email = sanitize_email($events[$i]->notifyto);
                          if (empty($display_email) && $events[$i]->notifyto != $this->blocked_by_admin_indicator && preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $raw_data, $matches)) {
                              $display_email = sanitize_email($matches[0]);
                          }
                          $is_anonymized = ( is_array( $posted_data ) && ! empty( $posted_data['gdpr_anonymized'] ) );
                 ?>
                  <tr class="<?php if ( $cancelled && $cancelled == count( $posted_data["apps"] ) && $status != 'Attended') { echo 'cpappb_cancelled'; } ?>" valign="top">
                    <th scope="row" class="check-column"><input type="checkbox" name="c<?php echo intval($i); ?>" value="<?php echo intval($events[$i]->id); ?>" /></th>
                    <td><?php echo intval($events[$i]->id); ?></td>
                    <td><?php echo esc_html($this->format_date(substr($events[$i]->time,0,16)).gmdate(" H:i",strtotime($events[$i]->time))); ?></td>
                    <td><?php if ( $is_anonymized ) : ?><span class="ahb-pill is-anonymized" title="<?php echo esc_attr( $posted_data['gdpr_anonymized'] ); ?>"><span class="dashicons dashicons-lock" aria-hidden="true" style="font-size:13px;width:13px;height:13px;line-height:1;"></span><?php esc_html_e('Anonymized', 'appointment-hour-booking'); ?></span><?php elseif ( ! empty( $display_email ) ) : ?><a href="mailto:<?php echo esc_attr( $display_email ); ?>"><?php echo esc_html( $display_email ); ?></a><?php endif; ?></td>
                    <td class="ahbmessage">
                      <div class="ahbmessagemw">
                        <?php
                        if ( $cancelled && $cancelled != count( $posted_data['apps'] ) ) {
                            echo '<div class="notice notice-warning inline"><p><strong>* ' . esc_html__( 'Contains', 'appointment-hour-booking' ) . ' ' . esc_html( $cancelled ) . ' ' . esc_html__( 'non-approved or cancelled dates', 'appointment-hour-booking' ) . '. <a href="?page=' . esc_attr( $this->menu_parameter ) . '&cal=' . intval( $this->item ) . '&schedule=1">' . esc_html__( 'See details in schedule', 'appointment-hour-booking' ) . '</a>.</strong></p></div>';
                        }

                        $appts = '';
                        for ( $k = 0; $k < count( $posted_data['apps'] ); $k++ ) {
                            $app    = $posted_data['apps'][ $k ];
                            $appts .= '<div class="ahb-appointment-badge">'
                                    . '<span class="dashicons dashicons-clock"></span>'
                                    . '<span class="ahb-time">' . esc_html( $this->format_date( $app['date'] ) ) . ' ' . esc_html( $app['slot'] ) . ( isset( $app['quant'] ) && $app['quant'] > 1 ? ' (' . intval( $app['quant'] ) . ')' : '' ) . '</span>'
                                    . '<span class="ahb-service">' . esc_html( $app['service'] ) . '</span>'
                                    . '</div>';
                        }

                        // Normalize line endings and strip the duplicate "Appointments:\n - ..." block already rendered as badges
                        $raw_text = str_replace( array( "\r\n", "\r" ), "\n", (string) $events[ $i ]->data );
                        if ( '' !== $appts ) {
                            $raw_text = preg_replace( '/(?:^|\n)[^\n:]+:\n(?: - [^\n]*(?:\n|$))+/u', "\n", $raw_text, 1 );
                        }
                        $raw_text = trim( $raw_text );

                        $data = str_replace( "\n", '<br />', str_replace( '<', '&lt;', $raw_text ) );
                        foreach ( $posted_data as $item => $value ) {
                            if ( strpos( $item, '_url' ) && $value != '' ) {
                                $field_key = str_replace( '_url', '', $item );
                                if ( ! empty( $posted_data[ $field_key ] ) && is_string( $posted_data[ $field_key ] ) && is_array( $value ) && ! empty( $value[0] ) ) {
                                    $search_label = str_replace( '<', '&lt;', $posted_data[ $field_key ] );
                                    $data         = str_replace(
                                        $search_label,
                                        '<a href="' . esc_url( $value[0] ) . '" target="_blank">' . esc_html( $posted_data[ $field_key ] ) . '</a><br />',
                                        $data
                                    );
                                }
                            }
                        }
                        $data = str_replace( '&lt;img ', '<img ', $data );
                        $data = $this->filter_allowed_tags( apply_filters( 'cpappb_booking_orders_item', $data, $posted_data ) );

                        if ( '' !== $appts ) {
                            echo '<div class="ahb-appointment-header">' . $appts . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
                        }

                        if ( '' !== trim( $data ) ) {
                            $chunks        = preg_split( '/(?:<br\s*\/?>\s*){2,}/i', $data );
                            $fields_html   = '';
                            $extras_html   = '';
                            $blocked_html  = '';

                            foreach ( $chunks as $chunk ) {
                                $chunk = trim( $chunk );
                                $chunk = preg_replace( '/^(?:<br\s*\/?>\s*)+|(?:<br\s*\/?>\s*)+$/i', '', $chunk );
                                if ( '' === $chunk ) {
                                    continue;
                                }

                                // Highlight "BLOCKED BY ADMIN" notice
                                if ( 0 === strcasecmp( wp_strip_all_tags( $chunk ), __( 'BLOCKED BY ADMIN', 'appointment-hour-booking' ) ) || 0 === strcasecmp( wp_strip_all_tags( $chunk ), 'BLOCKED BY ADMIN' ) ) {
                                    $blocked_html .= '<div class="ahb-order-blocked-badge">' . esc_html( wp_strip_all_tags( $chunk ) ) . '</div>';
                                    continue;
                                }

                                // Style admin reply logs distinctly
                                if ( preg_match( '/^---\s*Replied on\s+(.+?)\s*---\s*(?:<br\s*\/?>\s*)?(.*)$/is', $chunk, $reply_match ) ) {
                                    $extras_html .= '<div class="ahb-order-reply-log">'
                                                  . '<div class="ahb-order-reply-meta">' . esc_html( sprintf( __( 'Replied on %s', 'appointment-hour-booking' ), trim( wp_strip_all_tags( $reply_match[1] ) ) ) ) . '</div>'
                                                  . '<div>' . trim( $reply_match[2] ) . '</div>'
                                                  . '</div>';
                                    continue;
                                }

                                // Split standard "Field Label: Value" lines into a clean 2-column grid
                                if ( preg_match( '/^([^:<]{1,80}):+\s*(.+)$/s', $chunk, $kv_match ) ) {
                                    $field_label = rtrim( trim( $kv_match[1] ), ':' );
                                    $field_val   = ltrim( trim( $kv_match[2] ), ': ' );
                                    $fields_html .= '<div class="ahb-order-field-label">' . $field_label . '</div>'
                                                  . '<div class="ahb-order-field-value">' . $field_val . '</div>';
                                } else {
                                    $fields_html .= '<div class="ahb-order-field-full">' . $chunk . '</div>';
                                }
                            }

                            if ( '' !== $blocked_html || '' !== $fields_html || '' !== $extras_html ) {
                                echo '<div class="ahb-order-details">'; // phpcs:ignore WordPress.Security.EscapeOutput
                                if ( '' !== $blocked_html ) {
                                    echo $blocked_html; // phpcs:ignore WordPress.Security.EscapeOutput
                                }
                                if ( '' !== $fields_html ) {
                                    echo '<div class="ahb-order-fields">' . $fields_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
                                }
                                if ( '' !== $extras_html ) {
                                    echo $extras_html; // phpcs:ignore WordPress.Security.EscapeOutput
                                }
                                echo '</div>';
                            }
                        }
                        ?>
                      </div>
                    </td>
                    <td align="center" class="ahb-col-paid">
                        <?php 
                        $is_paid = (!empty($posted_data["paid"]) && $posted_data["paid"]=='1');
                        $pay_next_status = $is_paid ? 0 : 1;
                        if ($is_paid) {
                            echo '<button type="button" class="ahb-pill ahb-pill-toggle is-paid" onclick="cp_updateMessageItem('.intval($events[$i]->id).','.$pay_next_status.',this);" title="'.esc_attr__('Click to mark as Unpaid','appointment-hour-booking').'">'.esc_html__('Paid','appointment-hour-booking').'</button>';
                            if (!empty($posted_data["payment_type"])) {
                                echo '<div class="ahb-help-text" style="margin-top:4px;font-size:11px;">'.esc_html($posted_data["payment_type"]).'</div>';
                            }
                        } else {
                            echo '<button type="button" class="ahb-pill ahb-pill-toggle is-unpaid" onclick="cp_updateMessageItem('.intval($events[$i]->id).','.$pay_next_status.',this);" title="'.esc_attr__('Click to mark as Paid','appointment-hour-booking').'">'.esc_html__('Unpaid','appointment-hour-booking').'</button>';
                        }
                        ?>
                    </td>
                    <td class="cpnopr">
                      <div style="margin-bottom: 5px;">
                          <?php $this->render_status_box('sb'.intval($events[$i]->id), $status); ?>
                      </div>
                      <div class="row-actions visible">
                          <?php if ( $can_reply && ! $is_anonymized && ! empty( $display_email ) && $events[$i]->notifyto != $this->blocked_by_admin_indicator ) { ?>
                          <span class="reply"><a href="javascript:void(0);"
                              data-id="<?php echo intval($events[$i]->id); ?>"
                              data-email="<?php echo esc_attr($display_email); ?>"
                              data-message="<?php echo esc_attr(trim($raw_data)); ?>"
                              onclick="cp_openReplyModal(this);"><?php esc_html_e('Reply','appointment-hour-booking'); ?></a> | </span>
                          <?php } ?>
                          <span class="edit"><a href="javascript:void(0);" class="ahb-toggle-payment-link" onclick="cp_updateMessageItem(<?php echo intval($events[$i]->id); ?>,<?php echo ($is_paid ? '0' : '1'); ?>, this);"><?php esc_html_e('Toggle Payment','appointment-hour-booking'); ?></a> | </span>
                          <?php if ( ! $is_anonymized ) { ?>
                          <span class="inline"><a href="javascript:void(0);" onclick="cp_resendMessageItem(<?php echo intval($events[$i]->id); ?>, this);"><?php esc_html_e('Resend Email','appointment-hour-booking'); ?></a> | </span>
                          <?php if ( $events[$i]->notifyto != $this->blocked_by_admin_indicator ) { ?>
                          <span class="anonymize"><a href="javascript:void(0);" onclick="cp_anonymizeMessageItem(<?php echo intval($events[$i]->id); ?>, this);"><?php esc_html_e('Anonymize','appointment-hour-booking'); ?></a> | </span>
                          <?php } ?>
                          <?php } ?>
                          <span class="trash"><a href="javascript:void(0);" onclick="cp_deleteMessageItem(<?php echo intval($events[$i]->id); ?>, this);" class="submitdelete"><?php esc_html_e('Delete','appointment-hour-booking'); ?></a></span>
                      </div>                      
                    </td>
                  </tr>
                 <?php } ?>
                </tbody>
            </table>
            </div>
            
            <div class="ahbnoprint tablenav bottom ahb-orders-bottom-bar">
                <div class="alignleft actions">
                    <span id="ahb_selected_count" class="ahb-selection-badge" aria-live="polite"></span>
                    <?php $this->render_status_box('statusbox_markeditems', ''); ?>
                    <input class="button" type="button" name="pbutton" value="<?php esc_html_e('Apply Status','appointment-hour-booking'); ?>" onclick="cp_statusmarked();" />
                    <input class="button" type="button" name="pbutton" value="<?php esc_html_e('Delete Selected','appointment-hour-booking'); ?>" onclick="cp_deletemarked();" />
                </div>
                <div class="alignright actions">
                    <input class="button" type="button" value="<?php esc_html_e('Print List','appointment-hour-booking'); ?>" onclick="do_dexapp_print();" />
                    <input class="button button-link-delete" type="button" name="pbutton" value="<?php esc_html_e('Delete ALL Bookings','appointment-hour-booking'); ?>" onclick="cp_deleteall();" />
                </div>
            </div>
        </form>
    </div>
</div>

<script type="text/javascript">
<?php
    $dformatc = $this->get_option('date_format', 'mm/dd/yy');
    if ($dformatc == 'd M, y') $dformatc = 'dd/mm/yy';
?>
 var $j = jQuery.noConflict();
 function ahbOrderStatusKey(val) {
    var v = (val || '').toLowerCase();
    if (v === '') return 'approved';
    if (v === 'pending') return 'pending';
    if (v === 'attended') return 'attended';
    if (v === 'rejected') return 'rejected';
    if (v.indexOf('cancel') !== -1) return 'cancelled';
    return '';
 }
 function ahbRefreshSelectedBadge() {
    var count = $j('#the-list input[type="checkbox"]:checked').length;
    var $badge = $j('#ahb_selected_count');
    if (count > 0) {
        $badge.text(count + ' <?php echo esc_js(__('selected','appointment-hour-booking')); ?>').addClass('is-visible');
    } else {
        $badge.removeClass('is-visible').text('');
    }
 }
 $j(function() {
    // Bind AJAX onchange listener & color coding for status dropdowns
    $j("select[id^='sb']").each(function() {
        var idAttr = $j(this).attr('id');
        if (/^sb\d+$/.test(idAttr)) {
            $j(this).attr('data-status', ahbOrderStatusKey($j(this).val()));
            $j(this).on('change', function() {
                $j(this).attr('data-status', ahbOrderStatusKey($j(this).val()));
                var id = idAttr.replace('sb', '');
                cp_UpsItem(id);
            });
        }
    });
    // Track checked rows for bulk selection counter
    $j('#the-list, #cb').on('change', 'input[type="checkbox"]', ahbRefreshSelectedBadge);
    // Allow closing AI Reply modal on backdrop click or Escape key
    $j('#cpappb-reply-modal').on('click', function(e) {
        if (e.target === this) {
            this.style.display = 'none';
        }
    });
    $j(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            var modal = document.getElementById('cpappb-reply-modal');
            if (modal && modal.style.display === 'block') {
                modal.style.display = 'none';
            }
        }
    });
 });
</script>

<?php if ( $can_reply ) : ?>
<!-- AI-Assisted Reply Modal -->
<div id="cpappb-reply-modal">
    <div class="cpappb-modal-content">
        <div class="cpappb-modal-header">
            <h2><?php esc_html_e('Reply to Booking','appointment-hour-booking'); ?></h2>
            <button type="button" class="cpappb-modal-close" onclick="document.getElementById('cpappb-reply-modal').style.display='none';">&times;</button>
        </div>

        <input type="hidden" id="cpappb-reply-msg-id" value="" />
        
        <div class="cpappb-modal-field">
            <label for="cpappb-reply-to"><?php esc_html_e('To:','appointment-hour-booking'); ?></label>
            <input type="email" id="cpappb-reply-to" style="background:#f6f7f7;" readonly />
        </div>

        <div class="cpappb-modal-field">
            <label for="cpappb-reply-original"><?php esc_html_e('Original Booking Details:','appointment-hour-booking'); ?></label>
            <textarea id="cpappb-reply-original" rows="4" style="background:#f6f7f7;" readonly></textarea>
        </div>

        <?php
        $ai_gdpr_mode = class_exists( 'CP_AppBooking_GDPR' ) ? CP_AppBooking_GDPR::get_setting( 'ai_gdpr_mode', 'redact' ) : 'redact';
        if ( $ai_gdpr_mode !== 'block' && ( $can_toggle_ai || $ai_reply_enabled ) ) :
        ?>
        <div class="cpappb-ai-box">
            <div class="cpappb-ai-header">
                <strong style="color:#1d2327;">✨ <?php esc_html_e('AI Reply Assistant','appointment-hour-booking'); ?></strong>
                <?php if ( $can_toggle_ai ) : ?>
                <label class="cpappb-ai-toggle-wrap" for="cpappb-ai-toggle">
                    <span id="cpappb-ai-toggle-label"><?php echo $ai_reply_enabled ? esc_html__('On','appointment-hour-booking') : esc_html__('Off','appointment-hour-booking'); ?></span>
                    <span class="cpappb-switch">
                        <input type="checkbox" id="cpappb-ai-toggle" <?php checked( $ai_reply_enabled ); ?> onchange="cp_toggleAiAssistant(this);" />
                        <span class="cpappb-slider"></span>
                    </span>
                </label>
                <?php else : ?>
                <span class="ahb-pill is-approved"><?php esc_html_e('Enabled by Admin','appointment-hour-booking'); ?></span>
                <?php endif; ?>
            </div>

            <p class="cpappb-ai-notice">
                <?php if ( $ai_gdpr_mode === 'redact' ) : ?>
                    <?php esc_html_e('Privacy Notice: When enabled, clicking "Generate with AI" sends your site name, the Original Booking Details (with email addresses, phone numbers, and IPs automatically redacted), and your instructions to text.pollinations.ai to generate a draft reply.','appointment-hour-booking'); ?>
                <?php else : ?>
                    <?php esc_html_e('Privacy Notice: When enabled, clicking "Generate with AI" sends your site name, the Original Booking Details shown above, and your instructions to the external AI service text.pollinations.ai to generate a draft reply.','appointment-hour-booking'); ?>
                <?php endif; ?>
            </p>

            <div id="cpappb-ai-controls" class="cpappb-ai-controls" style="<?php echo $ai_reply_enabled ? '' : 'display:none;'; ?>">
                <label for="cpappb-ai-instructions" style="font-weight:600; color:#1d2327; display:block;"><?php esc_html_e('AI Assistant Instructions (optional):','appointment-hour-booking'); ?></label>
                <div class="cpappb-ai-row">
                    <input type="text" id="cpappb-ai-instructions" placeholder="<?php esc_attr_e('e.g., Confirm the booking for Tuesday at 10 AM and thank them','appointment-hour-booking'); ?>" <?php disabled( ! $ai_reply_enabled ); ?> />
                    <button type="button" class="button" id="cpappb-btn-ai" onclick="cp_generateAiReply();" <?php disabled( ! $ai_reply_enabled ); ?>>✨ <?php esc_html_e('Generate with AI','appointment-hour-booking'); ?></button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="cpappb-modal-field">
            <label for="cpappb-reply-subject"><?php esc_html_e('Subject:','appointment-hour-booking'); ?></label>
            <input type="text" id="cpappb-reply-subject" value="Re: <?php echo esc_attr($this->get_option('fp_subject', (defined('CP_APPBOOK_DEFAULT_fp_subject') ? CP_APPBOOK_DEFAULT_fp_subject : 'Booking'))); ?>" />
        </div>

        <div class="cpappb-modal-field">
            <label for="cpappb-reply-body"><?php esc_html_e('Your Reply:','appointment-hour-booking'); ?></label>
            <textarea id="cpappb-reply-body" rows="6"></textarea>
        </div>

        <div class="cpappb-modal-footer">
            <span id="cpappb-reply-status"></span>
            <button type="button" class="button" onclick="document.getElementById('cpappb-reply-modal').style.display='none';"><?php esc_html_e('Cancel','appointment-hour-booking'); ?></button>
            <button type="button" class="button button-primary" id="cpappb-btn-send" onclick="cp_sendReplyEmail();"><?php esc_html_e('Send Reply','appointment-hour-booking'); ?></button>
        </div>
    </div>
</div>

<script type="text/javascript">
function cp_openReplyModal(link) {
    document.getElementById('cpappb-reply-msg-id').value = link.getAttribute('data-id');
    document.getElementById('cpappb-reply-to').value = link.getAttribute('data-email');
    document.getElementById('cpappb-reply-original').value = link.getAttribute('data-message');
    document.getElementById('cpappb-reply-body').value = '';
    document.getElementById('cpappb-reply-status').innerText = '';
    document.getElementById('cpappb-reply-modal').style.display = 'block';
}

<?php if ( $can_toggle_ai ) : ?>
function cp_toggleAiAssistant(checkbox) {
    var enabled = checkbox.checked;
    var controls = document.getElementById('cpappb-ai-controls');
    var label = document.getElementById('cpappb-ai-toggle-label');
    var input = document.getElementById('cpappb-ai-instructions');
    var btn = document.getElementById('cpappb-btn-ai');
    var status = document.getElementById('cpappb-reply-status');

    controls.style.display = enabled ? 'block' : 'none';
    input.disabled = !enabled;
    btn.disabled = !enabled;
    label.innerText = enabled
        ? '<?php echo esc_js(__('On','appointment-hour-booking')); ?>'
        : '<?php echo esc_js(__('Off','appointment-hour-booking')); ?>';

    $j.post(ajaxurl, {
        action: 'cpappb_toggle_ai_reply',
        nonce: '<?php echo esc_js($reply_nonce); ?>',
        cal_id: '<?php echo intval($this->item); ?>',
        enabled: enabled ? 1 : 0
    }, function(response) {
        if (!response || !response.success) {
            checkbox.checked = !enabled;
            controls.style.display = !enabled ? 'block' : 'none';
            input.disabled = enabled;
            btn.disabled = enabled;
            label.innerText = !enabled
                ? '<?php echo esc_js(__('On','appointment-hour-booking')); ?>'
                : '<?php echo esc_js(__('Off','appointment-hour-booking')); ?>';
            status.style.color = '#d63638';
            status.innerText = (response && response.data) ? response.data : '<?php echo esc_js(__('Could not save setting.','appointment-hour-booking')); ?>';
        }
    }).fail(function() {
        checkbox.checked = !enabled;
        controls.style.display = !enabled ? 'block' : 'none';
        input.disabled = enabled;
        btn.disabled = enabled;
        label.innerText = !enabled
            ? '<?php echo esc_js(__('On','appointment-hour-booking')); ?>'
            : '<?php echo esc_js(__('Off','appointment-hour-booking')); ?>';
        status.style.color = '#d63638';
        status.innerText = '<?php echo esc_js(__('Request failed while saving AI preference.','appointment-hour-booking')); ?>';
    });
}
<?php endif; ?>

function cp_generateAiReply() {
    var toggle = document.getElementById('cpappb-ai-toggle');
    var status = document.getElementById('cpappb-reply-status');
    var aiEnabled = toggle ? toggle.checked : <?php echo $ai_reply_enabled ? 'true' : 'false'; ?>;

    if (!aiEnabled) {
        status.style.color = '#d63638';
        status.innerText = '<?php echo esc_js(__('Please enable the AI Reply Assistant first.','appointment-hour-booking')); ?>';
        return;
    }

    var original = document.getElementById('cpappb-reply-original').value;
    var instructions = document.getElementById('cpappb-ai-instructions').value;
    var btn = document.getElementById('cpappb-btn-ai');

    btn.disabled = true;
    btn.innerText = '<?php echo esc_js(__('Generating...','appointment-hour-booking')); ?>';
    status.style.color = '#2271b1';
    status.innerText = '<?php echo esc_js(__('Contacting AI...','appointment-hour-booking')); ?>';

    $j.post(ajaxurl, {
        action: 'cpappb_generate_ai_reply',
        nonce: '<?php echo esc_js($reply_nonce); ?>',
        cal_id: '<?php echo intval($this->item); ?>',
        original_message: original,
        instructions: instructions
    }, function(response) {
        btn.disabled = false;
        btn.innerText = '✨ <?php echo esc_js(__('Generate with AI','appointment-hour-booking')); ?>';
        if (response.success) {
            document.getElementById('cpappb-reply-body').value = response.data.reply;
            status.style.color = '#00a32a';
            status.innerText = '<?php echo esc_js(__('Draft generated!','appointment-hour-booking')); ?>';
        } else {
            status.style.color = '#d63638';
            status.innerText = response.data || '<?php echo esc_js(__('Failed to generate reply.','appointment-hour-booking')); ?>';
        }
    }).fail(function() {
        btn.disabled = false;
        btn.innerText = '✨ <?php echo esc_js(__('Generate with AI','appointment-hour-booking')); ?>';
        status.style.color = '#d63638';
        status.innerText = '<?php echo esc_js(__('Request failed.','appointment-hour-booking')); ?>';
    });
}

function cp_sendReplyEmail() {
    var btn = document.getElementById('cpappb-btn-send');
    var status = document.getElementById('cpappb-reply-status');

    btn.disabled = true;
    status.style.color = '#2271b1';
    status.innerText = '<?php echo esc_js(__('Sending...','appointment-hour-booking')); ?>';

    $j.post(ajaxurl, {
        action: 'cpappb_send_reply',
        nonce: '<?php echo esc_js($reply_nonce); ?>',
        message_id: document.getElementById('cpappb-reply-msg-id').value,
        to_email: document.getElementById('cpappb-reply-to').value,
        subject: document.getElementById('cpappb-reply-subject').value,
        reply_body: document.getElementById('cpappb-reply-body').value
    }, function(response) {
        btn.disabled = false;
        if (response.success) {
            status.style.color = '#00a32a';
            status.innerText = response.data;
            setTimeout(function() {
                location.reload();
            }, 1000);
        } else {
            status.style.color = '#d63638';
            status.innerText = response.data || '<?php echo esc_js(__('Error sending email.','appointment-hour-booking')); ?>';
        }
    }).fail(function() {
        btn.disabled = false;
        status.style.color = '#d63638';
        status.innerText = '<?php echo esc_js(__('Server error while sending.','appointment-hour-booking')); ?>';
    });
}
</script>
<?php endif; ?>