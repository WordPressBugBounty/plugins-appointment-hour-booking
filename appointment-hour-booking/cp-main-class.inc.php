<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class CP_AppBookingPlugin extends CP_APPBOOK_BaseClass {

    private $menu_parameter = 'cp_apphourbooking';
    private $prefix = 'cp_appbooking';
    private $plugin_name = 'Appointment Hour Booking';
    private $plugin_URL = 'https://apphourbooking.dwbooster.com/';
    private $plugin_download_URL = 'https://apphourbooking.dwbooster.com/download';
    public $table_items = "cpappbk_forms";
    public $table_messages = "cpappbk_messages";
    public $print_counter = 1;
    private $include_user_data_csv = false;
    private $booking_form_nonce = false;
    public $CP_CFPP_global_templates;
    public $gdpr = null;
    public $mcp_abilities = null;
    protected $postURL = '';
    protected $wizard_result = array();

    protected $paid_statuses = array('Pending','Cancelled','Cancelled by customer','Rejected','Attended');
    public $shorttag = 'CP_APP_HOUR_BOOKING';
    public $blocked_by_admin_indicator = 'BLOCKED@BY.ADMIN';

    protected $tags_allowed = array(
                                  'a' => array(
                                      'href' => array(),
                                      'title' => array(),
                                      'target' => array(),
                                      'style' => array(),
                                      'class' => array(),
                                  ),
                                  'br' => array(),
                                  'em' => array(),
                                  'b' => array(),
                                  'strong' => array(),
                                  'img' => array(
                                            'src' => array(),
                                            'width' => array(),
                                            'height' => array(),
                                            'border' => array(),
                                            'style' => array(),
                                            'class' => array(),
                                            ),
                              );

    public function _install() {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $table_messages = $wpdb->prefix . 'cpappbk_messages';
        $sql_messages   = "CREATE TABLE {$table_messages} (
            id int(10) NOT NULL AUTO_INCREMENT,
            formid INT NOT NULL,
            time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
            ipaddr VARCHAR(250) DEFAULT '' NOT NULL,
            notifyto VARCHAR(250) DEFAULT '' NOT NULL,
            data mediumtext,
            posted_data mediumtext,
            whoadded VARCHAR(250) DEFAULT '' NOT NULL,
            UNIQUE KEY id (id)
        ) {$charset_collate};";

        dbDelta( $sql_messages );

        $table_forms = $wpdb->prefix . 'cpappbk_forms';
        $sql_forms   = "CREATE TABLE {$table_forms} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            form_name VARCHAR(250) DEFAULT '' NOT NULL,
            form_structure mediumtext,
            calendar_language VARCHAR(250) DEFAULT '' NOT NULL,
            date_format VARCHAR(250) DEFAULT '' NOT NULL,
            product_name VARCHAR(250) DEFAULT '' NOT NULL,
            pay_later_label VARCHAR(250) DEFAULT '' NOT NULL,
            defaultstatus VARCHAR(250) DEFAULT '' NOT NULL,
            defaultpaidstatus VARCHAR(250) DEFAULT '' NOT NULL,
            fp_from_email VARCHAR(250) DEFAULT '' NOT NULL,
            fp_from_name text,
            fp_destination_emails text,
            fp_subject text,
            fp_inc_additional_info VARCHAR(10) DEFAULT '' NOT NULL,
            fp_return_page VARCHAR(250) DEFAULT '' NOT NULL,
            fp_message text,
            fp_emailformat VARCHAR(10) DEFAULT '' NOT NULL,
            fp_emailtomethod VARCHAR(10) DEFAULT '' NOT NULL,
            fp_destination_emails_field VARCHAR(200) DEFAULT '' NOT NULL,
            cu_enable_copy_to_user VARCHAR(10) DEFAULT '' NOT NULL,
            cu_user_email_field VARCHAR(250) DEFAULT '' NOT NULL,
            cu_subject VARCHAR(250) DEFAULT '' NOT NULL,
            cu_message text,
            cu_emailformat VARCHAR(10) DEFAULT '' NOT NULL,
            fp_emailfrommethod VARCHAR(10) DEFAULT '' NOT NULL,
            vs_text_maxapp TEXT,
            vs_text_is_required TEXT,
            vs_text_is_email TEXT,
            vs_text_datemmddyyyy TEXT,
            vs_text_dateddmmyyyy TEXT,
            vs_text_number TEXT,
            vs_text_digits TEXT,
            vs_text_max TEXT,
            vs_text_min TEXT,
            vs_text_pageof TEXT,
            vs_text_submitbtn TEXT,
            vs_text_previousbtn TEXT,
            vs_text_nextbtn TEXT,
            vs_text_quantity TEXT,
            vs_text_cancel TEXT,
            vs_text_cost TEXT,
            vs_text_nomore TEXT,
            vs_text_nmore TEXT,
            cp_user_access text,
            cp_user_access_settings VARCHAR(10) DEFAULT '' NOT NULL,
            display_emails_endtime VARCHAR(10) DEFAULT '' NOT NULL,
            rep_enable VARCHAR(10) DEFAULT '' NOT NULL,
            rep_days VARCHAR(10) DEFAULT '' NOT NULL,
            rep_hour VARCHAR(10) DEFAULT '' NOT NULL,
            rep_emails text,
            rep_subject text,
            rep_emailformat VARCHAR(10) DEFAULT '' NOT NULL,
            rep_message text,
            cv_enable_captcha VARCHAR(20) DEFAULT '' NOT NULL,
            cv_width VARCHAR(20) DEFAULT '' NOT NULL,
            cv_height VARCHAR(20) DEFAULT '' NOT NULL,
            cv_chars VARCHAR(20) DEFAULT '' NOT NULL,
            cv_font VARCHAR(20) DEFAULT '' NOT NULL,
            cv_min_font_size VARCHAR(20) DEFAULT '' NOT NULL,
            cv_max_font_size VARCHAR(20) DEFAULT '' NOT NULL,
            cv_noise VARCHAR(20) DEFAULT '' NOT NULL,
            cv_noise_length VARCHAR(20) DEFAULT '' NOT NULL,
            cv_background VARCHAR(20) DEFAULT '' NOT NULL,
            cv_border VARCHAR(20) DEFAULT '' NOT NULL,
            cv_text_enter_valid_captcha VARCHAR(200) DEFAULT '' NOT NULL,
            UNIQUE KEY id (id)
        ) {$charset_collate};";

        dbDelta( $sql_forms );


        // insert initial data
        $count = $wpdb->get_var(  "SELECT COUNT(id) FROM ".$wpdb->prefix."cpappbk_forms"  ); 
        if ( !$count )
        {
            define('CP_APPBOOK_DEFAULT_fp_from_email', get_the_author_meta('user_email', get_current_user_id()) );
            define('CP_APPBOOK_DEFAULT_fp_destination_emails', CP_APPBOOK_DEFAULT_fp_from_email);
            $wpdb->insert( $wpdb->prefix."cpappbk_forms", array( 'id' => 1,
                                      'form_name' => 'Form 1',

                                      'form_structure' => $this->get_option('form_structure', CP_APPBOOK_DEFAULT_form_structure),

                                      'calendar_language' => $this->get_option('calendar_language', ''),
                                      'date_format' => $this->get_option('date_format', 'mm/dd/yy'),
                                      'product_name' => $this->get_option('fp_from_email', 'Booking'),
                                      'pay_later_label' => $this->get_option('fp_from_email', 'Pay later'),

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

                                      'vs_text_maxapp' => $this->get_option('vs_text_maxapp', CP_APPBOOK_DEFAULT_vs_text_maxapp),
                                      'vs_text_is_required' => $this->get_option('vs_text_is_required', CP_APPBOOK_DEFAULT_vs_text_is_required),
                                      'vs_text_is_email' => $this->get_option('vs_text_is_email', CP_APPBOOK_DEFAULT_vs_text_is_email),
                                      'vs_text_datemmddyyyy' => $this->get_option('vs_text_datemmddyyyy', CP_APPBOOK_DEFAULT_vs_text_datemmddyyyy),
                                      'vs_text_dateddmmyyyy' => $this->get_option('vs_text_dateddmmyyyy', CP_APPBOOK_DEFAULT_vs_text_dateddmmyyyy),
                                      'vs_text_number' => $this->get_option('vs_text_number', CP_APPBOOK_DEFAULT_vs_text_number),
                                      'vs_text_digits' => $this->get_option('vs_text_digits', CP_APPBOOK_DEFAULT_vs_text_digits),
                                      'vs_text_max' => $this->get_option('vs_text_max', CP_APPBOOK_DEFAULT_vs_text_max),
                                      'vs_text_min' => $this->get_option('vs_text_min', CP_APPBOOK_DEFAULT_vs_text_min),
                                      'vs_text_pageof' => $this->get_option('vs_text_pageof', 'Page {0} of {0}'),
                                      'vs_text_submitbtn' => $this->get_option('vs_text_submitbtn', 'Submit'),
                                      'vs_text_previousbtn' => $this->get_option('vs_text_previousbtn', 'Previous'),
                                      'vs_text_nextbtn' => $this->get_option('vs_text_nextbtn', 'Next'),

                                      'vs_text_quantity' => $this->get_option_not_empty('vs_text_quantity', 'Quantity'),
                                      'vs_text_cancel' => $this->get_option_not_empty('vs_text_cancel', 'Cancel'),
                                      'vs_text_cost' => $this->get_option_not_empty('vs_text_cost', 'Cost'),
									  'vs_text_nomore' => $this->get_option_not_empty('vs_text_nomore', 'No more slots available.'),
                                      'vs_text_nmore' => $this->get_option_not_empty('vs_text_nmore', 'Selected time is no longer available. Please select a different time.'),

                                      'rep_enable' => $this->get_option('rep_enable', 'no'),
                                      'rep_days' => $this->get_option('rep_days', '1'),
                                      'rep_hour' => $this->get_option('rep_hour', '0'),
                                      'rep_emails' => $this->get_option('rep_emails', ''),
                                      'rep_subject' => $this->get_option('rep_subject', 'Submissions report...'),
                                      'rep_emailformat' => $this->get_option('rep_emailformat', 'text'),
                                      'rep_message' => $this->get_option('rep_message', 'Attached you will find the data from the form submissions.'),

                                      'cv_enable_captcha' => 'false',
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
            update_option( 'cp_cpappb_quickstart_pending', '1' );
            set_transient( 'cp_cpappb_activation_redirect', '1', 60 );
        }
    }


    public function get_status_list() {
        $statuses = array('Approved');
        foreach ($this->paid_statuses as $item)
            $statuses[] = $item;
        return $statuses;
    }


    public function render_status_box( $name, $selected, $displayall = false ) {
        echo '<select name="'.esc_attr($name).'" id="'.esc_attr($name).'">';
        if ($displayall)
            echo '<option value="all"'.($selected == 'all'?' selected':'').'>'.esc_html(__('[All]','appointment-hour-booking')).'</option>';
        echo '<option value=""'.($selected == ''?' selected':'').'>'.esc_html(__('Approved','appointment-hour-booking')).'</option>';
        foreach ($this->paid_statuses as $item)
            echo '<option value="'.esc_attr($item).'"'.($selected == $item?' selected':'').'>'.esc_html(__($item,'appointment-hour-booking')).'</option>';
        echo '</select>';
    }


    public function update_status($id, $status, $indexonly = '-1')
    {
        global $wpdb;
        $events = $wpdb->get_results( $wpdb->prepare('SELECT * FROM `'.$wpdb->prefix.'cpappbk_messages` WHERE id=%d', $id) ); 
        $posted_data = unserialize($events[0]->posted_data);  
        if (!is_array($posted_data)) // no data to change status
            return;
        $countapps = count($posted_data["apps"]);
        $something_changed = false;
        for($k=0; $k<$countapps; $k++)
            if (($indexonly == '-1' || $indexonly == $k) && (!isset($posted_data["apps"][$k]["cancelled"]) || $posted_data["apps"][$k]["cancelled"] != $status || (!empty($_REQUEST["rs"]) && $_REQUEST["rs"] != '')))
            {
                 $posted_data["apps"][$k]["cancelled"] = $status;         
                 $posted_data["app_status_".($k+1)] = $status;     
                 if (isset($_REQUEST["rs"]))    
                 {                     
                     $posted_data["apps"][$k]["cancelreason"] = sanitize_text_field($_REQUEST["rs"]);         
                     $posted_data["app_cancelreason_".($k+1)] = $posted_data["apps"][$k]["cancelreason"];  
                 }
                 $something_changed = true;            
            }
        if ($something_changed)    
        {
            $posted_data = serialize($posted_data);
            $wpdb->update ( $wpdb->prefix."cpappbk_messages", array( 'posted_data' => $posted_data ), array( 'id' => $id ));        
            do_action( 'cpappb_update_status', $id, $status ); 
        }
    }


    /* Using timezone from WordPress settings */
    public function localtimezone_strtotime( $datestring ) {
        $timezone_string = get_option('timezone_string');
        $gmt_offset = get_option('gmt_offset', 0);
        if (empty($timezone_string))
        {
            if ($gmt_offset == 0)
                $timezone_string = 'UTC';
            else
            {
                $timezone_string = $gmt_offset;
                if(substr($gmt_offset, 0, 1) != "-" && substr($gmt_offset, 0, 1) != "+" && substr($gmt_offset, 0, 1) != "U")
                    $timezone_string = "+" . $gmt_offset;
            }
        }
        try
        {
            $result = new DateTime($datestring, new DateTimeZone($timezone_string));
            return strtotime($result->format('Y-m-d H:i:s'));
        }
        catch (Exception $e)
        {
            return strtotime($datestring);
        }
    }


    /* Filter for placing the item into the contents */
    public function filter_list( $atts ) {
        global $wpdb;
        extract( shortcode_atts( array(
	    	'calendar' => '',  // accepts comma separated IDs
	    	'fields' => 'DATE,TIME,email',
	    	'from' => "today",
	    	'to' => "today +30 days",
            'paidonly' => "",
            'status' => "notcancelled",   // "all" means all statuses
            'service' => "",
            'email' => "",
            'onlycurrentuser' => "",
            'maxitems' => "",
            'limit' => "10000"
	    ), $atts ) );

        if ( !is_admin() )
        {
            wp_enqueue_style('cpapp-publicstyle', plugins_url('css/stylepublic.css', __FILE__));
            wp_enqueue_style('cpapp-custompublicstyle', $this->fixurl($this->get_site_url( false ),'cp_cpappb_resources=css'));
        }

        if (strtolower($status) == 'approved')
            $status = '';

        ob_start();

        if ($this->get_option('date_format', 'mm/dd/yy') == 'dd/mm/yy')
        {
            $from = str_replace('/','.',$from);
            $to = str_replace('/','.',$to);
        }

        // calculate dates
        $from = gmdate("Y-m-d",$this->localtimezone_strtotime($from));
        $to = gmdate("Y-m-d",$this->localtimezone_strtotime($to));
        $to_query = gmdate("Y-m-d",$this->localtimezone_strtotime($to." +1 day"));




        $table_name = $wpdb->prefix . 'cpappbk_messages';

        $sql  = "SELECT notifyto, posted_data, data, formid, id, time FROM {$table_name} WHERE notifyto <> %s AND ";
        $args = array( $this->blocked_by_admin_indicator );

        if ( strtolower( $onlycurrentuser ) === 'yes' || strtolower( $onlycurrentuser ) === 'true' ) {
            $current_user = wp_get_current_user();
            if ( $current_user->ID ) {
                $sql   .= "whoadded = %d AND ";
                $args[] = $current_user->ID;
            } else {
                $sql   .= "(1=0) AND "; // if no logged in user then no current user bookings
            }
        }

        if ( $email !== '' ) {
            $sql   .= "(notifyto = %s) AND ";
            $args[] = $email;
        }

        $cal_ids      = array();
        $calendar_arr = explode( ',', $calendar );

        foreach ( $calendar_arr as $cal ) {
            $cal_clean = trim( $cal );
            if ( $cal_clean ) {
                $cal_int   = intval( $cal_clean );
                $cal_ids[] = $cal_int;               
                $this->setId( $cal_int ); 
            }
        }

        if ( ! empty( $cal_ids ) ) {            
            $placeholders = implode( ', ', array_fill( 0, count( $cal_ids ), '%d' ) );
            $sql .= "(formid IN ({$placeholders})) AND ";
            $args = array_merge( $args, $cal_ids );
        }

        $sql   .= "time <= %s ORDER BY time DESC LIMIT 0, %d";
        $args[] = $to_query;
        $args[] = intval( $limit );

        $selection = array();

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );

        foreach($rows as $item)
        {
            $data = unserialize($item->posted_data);
            if (!$paidonly || (!empty($data['paid']) && $data['paid']))
            {
                $appindex = 0;
                if (is_array($data["apps"]))
                    foreach($data["apps"] as $app)
                    {
                        $appindex++;
                        if ($app["date"] >= $from && $app["date"] <= $to &&
                           ($status == 'notcancelled' || $status == 'all' || $status == $app["cancelled"]) &&
                           ($status != 'notcancelled' || ('Cancelled by customer' != $app["cancelled"] && 'Cancelled' != $app["cancelled"]) )
                           )
                        {
                            if ($service == '' || $service == $app["service"])
                                $selection[] = array(
                                                     $app["date"]." ".$app["slot"],
                                                     $app["date"],
                                                     str_replace("/","-",$app["slot"]),
                                                     $data,
                                                     sanitize_email($item->notifyto),
                                                     $item->data,
                                                     $app["cancelled"],
                                                     $app["service"],
                                                     $appindex,                       // 8
                                                     $item->formid,                   // 9
                                                     $app["quant"],              // 10
                                                     $item->time,                   // 11
                                                     $item->id                   // 12                                                     
                                                    );
                        }
                    }
            }
        }

        // order time-slots
        if ( !function_exists( 'appbkfastsortfn' ) )
        {
            function appbkfastsortfn( $a, $b ) { return ( $a[0] > $b[0] ? 1 : -1 ); }
        }
        usort( $selection, "appbkfastsortfn" );

        // clean fields IDs
        $fields = explode(",",trim($fields));
        for($j=0; $j<count($fields); $j++)
            $fields[$j] = strtolower(trim($fields[$j]));

        // print table
        if (!count($selection))
            echo '<div class="cpappb_noapps">'.esc_html(__('No appointments found with the selected filters','appointment-hour-booking')).'</div>';
        else for($i=0; $i<count($selection) && ($maxitems == '' || $i < $maxitems); $i++)
        {
            echo '<div class="cpapp_no_wrap">';
            for($j=0; $j<count($fields); $j++)
            {
                echo '<div class="cpappb_field_'.intval($j).($selection[$i][6]!=''?' cpappb_cancelled':'').'">';
                switch ($fields[$j]) {
                    case 'rownumber':
                        echo intval($i)+1;
                        break;
                    case 'weekday':
                        echo esc_html(ucfirst(__(gmdate('l',strtotime($selection[$i][1])),'appointment-hour-booking')));
                        break;
                    case 'date':
                        echo esc_html($this->format_date($selection[$i][1]));
                        break;
                    case 'time':
                        echo esc_html($selection[$i][2]);
                        break;
                    case 'email':
                        echo "<a href=\"mailto:".esc_attr($selection[$i][4])."\">".esc_html($selection[$i][4])."</a>&nbsp;";
                        break;
                    case 'service':
                        echo esc_html($selection[$i][7])."&nbsp;";
                        break;
                    case 'quantity':
                        echo esc_html($selection[$i][10])."&nbsp;";
                        break;
                    case 'cancelled':
                        if ($selection[$i][6] == '')
                            echo esc_html(__('Approved','appointment-hour-booking'));
                        else
                            echo esc_html(__($selection[$i][6],'appointment-hour-booking'));
                        echo '&nbsp;';
                        break;
                    case 'data':
                        echo esc_html(substr($selection[$i][5],strpos($selection[$i][5],"\n\n")+2));
                        break;
                    case 'paid':
                        echo esc_html(( (!empty($selection[$i][3]['paid']) && $selection[$i][3]['paid'])?__('Yes','appointment-hour-booking'):'&nbsp;'));
                        break;
                    case 'options':
                        if ( is_admin() && $this->check_current_user_access( intval( $selection[$i][9] ) ) )
                        {
                            $sb_id = 'sb'.intval($selection[$i][12]).'_'.intval($selection[$i][8]);
                            echo '<div class="ahb-schedule-row-options" data-msg-id="'.intval($selection[$i][12]).'" data-app-idx="'.intval($selection[$i][8]).'">';
                            $this->render_status_box($sb_id, $selection[$i][6]);
                            echo '</div>';
                        }
                        else
                            echo "&nbsp;";
                        break;                         
                    default:
                        if (is_array($selection[$i][3][$fields[$j]]))
                            echo esc_html(implode(",",$selection[$i][3][$fields[$j]]));
                        else
                            echo esc_html(($selection[$i][3][$fields[$j]]==''?'&nbsp;':$selection[$i][3][$fields[$j]])."&nbsp;");
                }
                echo '</div>';
            }
            echo '</div>';
            echo '<div class="cpapp_break"></div>';
        }
        $current_cal = isset( $_GET['cal'] ) ? intval( $_GET['cal'] ) : 0;
        $nonce = wp_create_nonce( 'cpappb_actions_booking_' . $current_cal );
?>
<?php if ( is_admin() && $this->check_current_user_access( $current_cal ) ) { ?>
<script>
 function ahbScheduleStatusKey(val)
 {
     var v = (val || '').toLowerCase();
     if (v === '') return 'approved';
     if (v === 'pending') return 'pending';
     if (v === 'attended') return 'attended';
     if (v === 'rejected') return 'rejected';
     if (v.indexOf('cancel') !== -1) return 'cancelled';
     return '';
 }
 function cp_UpsItem(id,item)
 {
     var sel = document.getElementById("sb"+id+"_"+item);
     if (!sel) return;
     var status = sel.options[sel.selectedIndex].value;
     sel.setAttribute('data-status', ahbScheduleStatusKey(status));
     sel.disabled = true;
     var url = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&anonce=<?php echo esc_js($nonce); ?>&cal=<?php echo intval($current_cal); ?>&list=1&ud='+id+'&status='+encodeURIComponent(status)+'&udidx='+(item-1)+'&r='+Math.random();
     jQuery.get(url, function() {
         sel.disabled = false;
         var $row = jQuery(sel).closest('.cpapp_no_wrap');
         var statusLabel = status === '' ? '<?php echo esc_js(__('Approved','appointment-hour-booking')); ?>' : status;
         $row.find('.cpappb_field_7').text(statusLabel);
         if (status !== '' && status.toLowerCase() !== 'attended') {
             $row.children('div').addClass('cpappb_cancelled');
         } else {
             $row.children('div').removeClass('cpappb_cancelled');
         }
         var $wrap = jQuery(sel).closest('.ahb-schedule-row-options');
         $wrap.find('.ahb-inline-saved-check').remove();
         var $chk = jQuery('<span class="ahb-inline-saved-check" aria-live="polite">&#10003;</span>');
         $wrap.append($chk);
         $chk.delay(1400).fadeOut(400, function(){ jQuery(this).remove(); });
     }).fail(function() {
         sel.disabled = false;
     });
 }
 jQuery(function($){
     $('.ahb-schedule-row-options').each(function(){
         var $wrap = $(this);
         var msgId = $wrap.data('msg-id');
         var appIdx = $wrap.data('app-idx');
         var $sel = $wrap.find('select');
         if ($sel.length) {
             $sel.attr('data-status', ahbScheduleStatusKey($sel.val()));
             $sel.on('change', function(){ cp_UpsItem(msgId, appIdx); });
         }
     });
 });
 </script>
<?php } 
        $buffered_contents = ob_get_contents();
        ob_end_clean();
        return $buffered_contents;
    }
    


    /* output of the booking form */
    public function output_filter_content( $atts ) {
        echo $this->filter_content($atts); // phpcs:ignore WordPress.Security.EscapeOutput
    }
    
    
    /* Filter for placing the item into the contents */
    public function filter_content( $atts ) {
        global $wpdb;
        extract( shortcode_atts( array(
    		                           'id' => '',
    	                        ), $atts ) );
        if ($id != '')
            $this->item = intval($id);

    	/**
    	 * Filters applied before generate the form,
    	 * is passed as parameter an array with the forms attributes, and return the list of attributes
    	 */
        $atts = apply_filters( 'cpappb_pre_form',  $atts );

        ob_start();
        $this->insert_public_item();
        $buffered_contents = ob_get_contents();
        ob_end_clean();
        
        if ( isset( $_GET['ahb_err'] ) ) {
            $err_form = isset( $_GET['ahb_form'] ) ? intval( $_GET['ahb_form'] ) : 0;
            if ( 0 === $err_form || $err_form === intval( $this->item ) ) {
                $err_msg = $this->get_booking_error_message( sanitize_key( wp_unslash( $_GET['ahb_err'] ) ) );
                if ( '' !== $err_msg ) {
                    $notice_html = '<div class="ahb-booking-error" role="alert" style="margin:0 0 16px;padding:12px 16px;border:1px solid #d63638;border-left-width:4px;background:#fcf0f1;color:#1d2327;">'
                        . esc_html( $err_msg )
                        . '</div>';
                    $buffered_contents = $notice_html . $buffered_contents;
                }
            }
        }

	    /**
	     * Filters applied after generate the form,
	     * is passed as parameter the HTML code of the form with the corresponding <LINK> and <SCRIPT> tags,
	     * and returns the HTML code to includes in the webpage
	     */
	    $buffered_contents = apply_filters( 'cpappb_the_form', $buffered_contents,  $this->item );

        return $buffered_contents;
    }


    function insert_public_item() {
        global $wpdb;

        // Initializing the $form_counter
        if(!isset($GLOBALS['codepeople_form_sequence_number'])) $GLOBALS['codepeople_form_sequence_number'] = 0;
        $GLOBALS['codepeople_form_sequence_number']++;
        $this->print_counter = $GLOBALS['codepeople_form_sequence_number']; // Current form

        $pageof_label = $this->get_option('vs_text_pageof', 'Page {0} of {0}');
        $pageof_label = ($pageof_label==''?'Page {0} of {0}':$pageof_label);
        $previous_label = $this->get_option('vs_text_previousbtn', 'Previous');
        $previous_label = ($previous_label==''?'Previous':$previous_label);
        $next_label = $this->get_option('vs_text_nextbtn', 'Next');
        $next_label = ($next_label==''?'Next':$next_label);

        $calendar_language = $this->get_option('calendar_language','');
        if ($calendar_language == '') $calendar_language = $this->autodetect_language();

        if (CP_APPBOOK_DEFER_SCRIPTS_LOADING)
        {
            wp_enqueue_style('cpapp-calendarstyle', plugins_url('css/cupertino/calendar.css', __FILE__));
            wp_enqueue_style('cpapp-publicstyle', plugins_url('css/stylepublic.css', __FILE__));
            wp_enqueue_style('cpapp-custompublicstyle', $this->fixurl($this->get_site_url( false ),'cp_cpappb_resources=css'));
            if ( !defined('ELEMENTOR_PRO_VERSION'))
                wp_enqueue_style('wp-jquery-ui-dialog');

            $has_lang_file = false;
            if ($calendar_language != '' && file_exists(dirname( __FILE__ ).'/js/languages/jquery.ui.datepicker-'.$calendar_language.'.js'))
            {
                $has_lang_file = true;
                wp_enqueue_script($this->prefix.'_language_file', plugins_url('js/languages/jquery.ui.datepicker-'.$calendar_language.'.js', __FILE__),array("jquery","jquery-ui-core","jquery-ui-sortable","jquery-ui-tabs","jquery-ui-droppable","jquery-ui-button","jquery-ui-datepicker"));
            }

            $js_dependencies = array("jquery","jquery-ui-core","jquery-ui-datepicker","jquery-ui-widget","jquery-ui-position","jquery-ui-tooltip","jquery-ui-dialog");
            if ($has_lang_file)
                $js_dependencies[] = $this->prefix.'_language_file';
            
            $validatejs_url = $this->is_authorized_admin_booking()
                ? add_query_arg(
                    array(
                        'cp_cpappb_resources' => 'validatejs',
                        'cal'                 => intval( $this->item ),
                        'counter'             => intval( $this->print_counter ),
                    ),
                    admin_url( 'admin.php' )
                )
                : $this->fixurl(
                    $this->get_site_url( false ),
                    'cp_cpappb_resources=validatejs&cal=' . intval( $this->item ) . '&counter=' . intval( $this->print_counter )
                );

            wp_enqueue_script(
                $this->prefix . '_validatejs' . $this->print_counter,
                $validatejs_url,
                array( 'jquery' )
            );
            $js_dependencies[] = $this->prefix . '_validatejs' . $this->print_counter;
                        
            
            if (defined("CP_AHB_DYNAMIC_LOADING"))
            {
                wp_enqueue_script( $this->prefix.'_builder_script',
                     $this->fixurl($this->get_site_url( false ), 'cp_cpappb_resources=public'), $js_dependencies, false, true );
            }
            else                
            {
                wp_enqueue_script( $this->prefix.'_builder_script',
                     plugins_url('js/fbuilder-public.js', __FILE__), $js_dependencies, false, true );
            }
            
            

            wp_enqueue_script( $this->prefix.'_customjs', $this->fixurl($this->get_site_url( false ),'cp_cpappb_resources=customjs&cal='.$this->item.'&nc=1'),array($this->prefix.'_builder_script'));

            wp_localize_script($this->prefix.'_builder_script', $this->prefix.'_fbuilder_config'.('_'.$this->print_counter), array('obj' =>
            '{"pub":true,"identifier":"'.('_'.$this->print_counter).'","messages": {
            	                	"required": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_is_required', CP_APPBOOK_DEFAULT_vs_text_is_required),'appointment-hour-booking')).'",
                                    "maxapp": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_maxapp', CP_APPBOOK_DEFAULT_vs_text_maxapp),'appointment-hour-booking')).'",
                                    "language": "'.str_replace(array('"'),array('\\"'),$calendar_language).'",
                                    "date_format": "'.str_replace(array('"'),array('\\"'),$this->get_option('date_format', 'mm/dd/yy')).'",
            	                	"email": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_is_email', CP_APPBOOK_DEFAULT_vs_text_is_email),'appointment-hour-booking')).'",
            	                	"datemmddyyyy": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_datemmddyyyy', CP_APPBOOK_DEFAULT_vs_text_datemmddyyyy),'appointment-hour-booking')).'",
            	                	"dateddmmyyyy": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_dateddmmyyyy', CP_APPBOOK_DEFAULT_vs_text_dateddmmyyyy),'appointment-hour-booking')).'",
            	                	"number": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_number', CP_APPBOOK_DEFAULT_vs_text_number),'appointment-hour-booking')).'",
            	                	"digits": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_digits', CP_APPBOOK_DEFAULT_vs_text_digits),'appointment-hour-booking')).'",
            	                	"max": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_max', CP_APPBOOK_DEFAULT_vs_text_max),'appointment-hour-booking')).'",
            	                	"min": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_min', CP_APPBOOK_DEFAULT_vs_text_min),'appointment-hour-booking')).'",
                                    "maxlength": "'.str_replace(array('"'),array('\\"'),__('Please enter no more than {0} characters.','appointment-hour-booking')).'",
                                    "minlength": "'.str_replace(array('"'),array('\\"'),__('Please enter at least {0} characters.','appointment-hour-booking')).'",
    	                    	    "previous": "'.str_replace(array('"'),array('\\"'),$previous_label).'",
    	                    	    "next": "'.str_replace(array('"'),array('\\"'),$next_label).'",
    	                    	    "pageof": "'.str_replace(array('"'),array('\\"'),$pageof_label).'"
            	                }}'
            ));
        }
        else
        {
            wp_enqueue_script( "jquery" );
            wp_enqueue_script( "jquery-ui-core" );
            wp_enqueue_script( "jquery-ui-datepicker" );
            
            echo '<!--noptimize--><script type="text/javascript">' . $this->clean_sanitize($this->getValidateScript()) . '</script><!--/noptimize-->'; // phpcs:ignore WordPress.Security.EscapeOutput
        }

        $button_label = $this->get_option('vs_text_submitbtn', 'Submit');
        $button_label = ($button_label==''?'Submit':$button_label);


        // START:: code to load form settings
        $raw_form_str = str_replace("\r"," ",str_replace("\n"," ",$this->cleanJSON($this->translate_json($this->get_option('form_structure', CP_APPBOOK_DEFAULT_form_structure)))));

        $form_data = json_decode( $raw_form_str );
        if( is_null( $form_data ) ){
        	$json = new JSON;
        	$form_data = $json->unserialize( $raw_form_str );
        }

        if( !is_null( $form_data ) )
        {
        	if( !empty( $form_data[ 0 ] ) )
        	{
        		foreach( $form_data[ 0 ] as $key => $object )
        		{
        			if ($object->ftype == 'fcheck' || $object->ftype == 'fradio' || $object->ftype == 'fdropdown')
        			{
        			    for($ki=0; $ki<count($object->choicesVal); $ki++)
        			        $object->choicesVal[$ki] = str_replace('@', CP_APPBOOK_REP_ARR, $object->choicesVal[$ki]);
        			    $form_data[ 0 ][ $key ] = $object;
        				$raw_form_str = json_encode( $form_data );
        			}
                    else if ($object->ftype == 'fapp')
                    {
                        $object->csslayout = apply_filters ('ahb_csslayout', $object->csslayout, $this->item);
                    }

                    if (defined('CPAPPHOURBK_BLOCK_TIMES'))
                    {
                        if ($object->ftype != 'fapp')
                        {
                            $object->csslayout = 'donotdisplayfield';
                            if (property_exists($object, 'required') && $object->required)
                                $object->required = false;
                            if (!empty($object->minlength))
                                $object->minlength = '';
                            if (!empty($object->maxlength))
                                $object->maxlength = '';
                            if (property_exists($object, 'equalTo') && $object->equalTo)
                                $object->equalTo = '';
                            $object->ftype = 'ftext';
                        }
                        else
                        {
                            $object->maxNumberOfApp = 9999;
                            $object->showQuantity = 1;
                        }
                        $form_data[ 0 ][ $key ] = $object;
                        //$raw_form_str = json_encode( $form_data );
                    }
                    $raw_form_str = json_encode( $form_data );
        		}
        	}
            $form_template = '';
        	if( isset( $form_data[ 1 ] ) && isset( $form_data[ 1 ][ 0 ] ) && isset( $form_data[ 1 ][ 0 ]->formtemplate ) )
        	{
        		$templatelist = $this->available_templates();
                $form_template = substr(md5($form_data[ 1 ][ 0 ]->formtemplate),0,10);
        		if(  isset( $templatelist[ $form_data[ 1 ][ 0 ]->formtemplate ] ) )
        		print '<link rel=\'stylesheet\' media="all" href="'.esc_attr( esc_url( $templatelist[ $form_data[ 1 ][ 0 ]->formtemplate ][ 'file' ] ) ).'" type="text/css" />'; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet
        	}
            
            if (get_option('AHB_CUSTOM_CSS_'.$this->getId().$form_template) != '') {
                echo '<style class="ahb_inlinecss_'.$this->getId().'">'.$this->clean_sanitize(get_option('AHB_CUSTOM_CSS_'.$this->getId().$form_template)).'</style>'; // phpcs:ignore WordPress.Security.EscapeOutput
            }             
        }

        $raw_form_str = str_replace('"','&quot;',esc_attr($raw_form_str));
        // END:: code to load form settings

        if (!defined('CP_AUTH_INCLUDE')) define('CP_AUTH_INCLUDE',true);
        @include dirname( __FILE__ ) . '/cp-public-int.inc.php';
        if (!CP_APPBOOK_DEFER_SCRIPTS_LOADING)
        {
            $prefix_ui = '';
            if (@file_exists(dirname( __FILE__ ).'/../../../wp-includes/js/jquery/ui/jquery.ui.core.min.js'))
                $prefix_ui = 'jquery.ui.';
            // This code won't be used in most cases. This code is for preventing problems in wrong WP themes and conflicts with third party plugins.
            ?>
                 <?php $plugin_url = plugins_url('', __FILE__); ?>
                 <!--noptimize-->
                 <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><link href="<?php echo esc_attr(plugins_url('css/stylepublic.css', __FILE__)); ?>" type="text/css" rel="stylesheet" />
                 <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><link href="<?php echo esc_attr($this->fixurl($this->get_site_url( false ),'cp_cpappb_resources=css')); ?>" type="text/css" rel="stylesheet" />
                 <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><link href="<?php echo esc_attr(plugins_url('css/cupertino/calendar.css', __FILE__)); ?>" type="text/css" rel="stylesheet" />
                 <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><script type='text/javascript' src='<?php echo esc_attr($plugin_url.'/../../../wp-includes/js/jquery/jquery.js'); ?>'></script>
                 <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><script type='text/javascript' src='<?php echo esc_attr($plugin_url.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'core.min.js'); ?>'></script>
                 <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><script type='text/javascript' src='<?php echo esc_attr($plugin_url.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'datepicker.min.js'); ?>'></script>
<?php if (@file_exists(dirname( __FILE__ ).'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'widget.min.js')) { ?><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><script type='text/javascript' src='<?php echo esc_attr($plugin_url.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'widget.min.js'); ?>'></script><?php } ?>
<?php if (@file_exists(dirname( __FILE__ ).'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'position.min.js')) { ?><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><script type='text/javascript' src='<?php echo esc_attr($plugin_url.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'position.min.js'); ?>'></script><?php } ?>
                 <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><script type='text/javascript' src='<?php echo esc_attr($plugin_url.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'tooltip.min.js'); ?>'></script>
                 <?php if ($calendar_language != '' && file_exists(dirname( __FILE__ ).'/js/languages/jquery.ui.datepicker-'.$calendar_language.'.js')) { ?><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><script type='text/javascript' src='<?php echo esc_attr(plugins_url('js/languages/jquery.ui.datepicker-'.$calendar_language.'.js', __FILE__)); ?>'></script><?php } ?>
                 <script type='text/javascript'>
                 /* <![CDATA[ */
                 var <?php echo esc_html($this->prefix); ?>_fbuilder_config<?php echo esc_html('_'.$this->print_counter); ?> = {"obj":"{\"pub\":true,\"identifier\":\"<?php echo esc_html('_'.$this->print_counter); ?>\",\"messages\": {\n    \t                \t\"required\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_is_required', CP_APPBOOK_DEFAULT_vs_text_is_required));?>\",\"maxapp\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_maxapp', CP_APPBOOK_DEFAULT_vs_text_maxapp));?>\",\"language\": \"<?php echo str_replace(array('"'),array('\\"'),$calendar_language);?>\",\"date_format\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('date_format', 'mm/dd/yy'));?>\",\n    \t                \t\"email\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_is_email', CP_APPBOOK_DEFAULT_vs_text_is_email));?>\",\n    \t                \t\"datemmddyyyy\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_datemmddyyyy', CP_APPBOOK_DEFAULT_vs_text_datemmddyyyy));?>\",\n    \t                \t\"dateddmmyyyy\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_dateddmmyyyy', CP_APPBOOK_DEFAULT_vs_text_dateddmmyyyy));?>\",\n    \t                \t\"number\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_number', CP_APPBOOK_DEFAULT_vs_text_number));?>\",\n    \t                \t\"digits\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_digits', CP_APPBOOK_DEFAULT_vs_text_digits));?>\",\n    \t                \t\"max\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_max', CP_APPBOOK_DEFAULT_vs_text_max));?>\",\n    \t                \t\"min\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_min', CP_APPBOOK_DEFAULT_vs_text_min));?>\",\"previous\": \"<?php echo str_replace(array('"'),array('\\"'),$previous_label); ?>\",\"next\": \"<?php echo str_replace(array('"'),array('\\"'),$next_label); // phpcs:ignore WordPress.Security.EscapeOutput
                 ?>\"\n    \t                }}"};
                 /* ]]> */
                 </script>
                 <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><script type='text/javascript' src='<?php echo esc_attr($this->fixurl($this->get_site_url( false ) ,'cp_cpappb_resources=public')); ?>'></script>
                 <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Fallback alternative if wp_head() or wp_footer() are missing from the theme. ?><script type='text/javascript' src='<?php echo esc_attr($this->fixurl($this->get_site_url( false ) ,'cp_cpappb_resources=customjs')); ?>'></script>
                 <!--/noptimize-->
            <?php
        }
        // $this->print_counter++;
    }


    public function getValidateScript() {
        
        ob_start();        
        
        ?>
         var cp_hourbk_cancel_label = '<?php echo esc_js( __( $this->get_option_not_empty('vs_text_cancel', 'Cancel') ,'appointment-hour-booking')); ?>';
         var cp_hourbk_quantity_label = '<?php echo esc_js( __( $this->get_option_not_empty('vs_text_quantity', 'Quantity') ,'appointment-hour-booking')); ?>';
         var cp_hourbk_cost_label = '<?php echo esc_js( __( $this->get_option_not_empty('vs_text_cost', 'Cost') ,'appointment-hour-booking')); ?>';
         var cp_hourbk_overlapping_label = '<?php echo esc_js( __( $this->get_option_not_empty('vs_text_nmore', 'Selected time is no longer available. Please select a different time.') ,'appointment-hour-booking')); ?>';         
		 var cp_hourbk_nomore_label = '<?php echo esc_js( __( $this->get_option_not_empty('vs_text_nomore', 'No more slots available.'),'appointment-hour-booking')); ?>';
         var cp_hourbk_avoid_overlapping = 0;
         var apphboverbooking_handler<?php echo esc_html($this->print_counter-1); ?> = false;
         function cp_appbooking_pform_doValidate<?php echo '_'.esc_html($this->print_counter); ?>(form)
         {   
            var counteridn = <?php echo esc_html($this->print_counter); ?>;         
            var counterid = "_"+counteridn;
            try { if (form.cp_appbooking_pform_status.value == '1') return false; } catch (e) {}
            $dexQuery = jQuery.noConflict();
            try { form.cp_ref_page.value = document.location; } catch (e) {}
            $dexQuery = jQuery.noConflict();<?php if (!$this->is_authorized_admin_booking() && $this->get_option('cv_enable_captcha', CP_APPBOOK_DEFAULT_cv_enable_captcha) != 'false' && $this->get_option('cv_enable_captcha', CP_APPBOOK_DEFAULT_cv_enable_captcha) != false && function_exists('imagecreatetruecolor')) { ?>
            var result = '';
            try {
                if (!apphboverbooking_handler<?php echo esc_html($this->print_counter-1); ?>) {
                    var $captchaInput = $dexQuery("#" + form.id + " input[name='hdcaptcha_cp_appbooking_post']:visible");
                    var captchaVal = $captchaInput.length ? $captchaInput.val() : (form.hdcaptcha_cp_appbooking_post ? form.hdcaptcha_cp_appbooking_post.value : '');
                    if (captchaVal == '') { setTimeout( "cp_appbooking_cerror"+counterid+"()", 100); return false; }
                    var ctokenParam = "";
                    var ctokenEl = document.getElementById("cpappb_ctoken" + counterid);
                    if (ctokenEl && ctokenEl.value) {
                        ctokenParam = "&cpappb_ctoken=" + encodeURIComponent(ctokenEl.value);
                    }
                    result = $dexQuery.ajax({
                        type: "GET",
                        url: "<?php echo esc_js( esc_url_raw( $this->fixurl( $this->get_site_url(), 'cp_appbooking_pform_process=2&cp_appbooking_id=' . intval($this->item) . '&inAdmin=1' ) ) ); ?>&ps=" + encodeURIComponent(counterid) + "&hdcaptcha_cp_appbooking_post=" + encodeURIComponent(captchaVal) + ctokenParam,
                        async: false
                    }).responseText;
                }
            } catch (e) { result = ''; console.log('AHB: Captcha not detected.'); }
            if (!apphboverbooking_handler<?php echo esc_html($this->print_counter-1); ?> && result.indexOf("captchafailed") != -1) {
                if (typeof window["ahbRefreshCaptcha" + counterid] === "function") {
                    window["ahbRefreshCaptcha" + counterid]();
                } else {
                    $dexQuery("img[id='captchaimg" + counterid + "'], img.ahb-captcha-img" + counterid).each(function(){
                        var s = $dexQuery(this).attr('src') || '';
                        $dexQuery(this).attr('src', s.replace(/&t=\d+$/, '') + '&t=' + Date.now());
                    });
                }
                setTimeout( "cp_appbooking_cerror"+counterid+"()", 100);
                return false;
            } else <?php } ?>
            {
                $dexQuery("#" + form.id).find("[id='hdcaptcha_error" + counterid + "']").hide();
                var cpefb_error = 0; 
                $dexQuery("#"+form.id).find(".cpefb_error").each(function(index){
                if ($dexQuery(this).css("display")!="none")
                    cpefb_error++;
                });
                if (cpefb_error==0)
                {
                    if (!apphboverbooking_handler<?php echo esc_html($this->print_counter-1); ?>)
                    {
                        try { form.cp_appbooking_pform_status.value = '1';	 } catch (e) {}
                        apphbblink<?php echo esc_html('_'.$this->print_counter); ?>(".pbSubmit:visible", form);
                        $dexQuery("#"+form.id).find(".avoid_overlapping_before").not(".ignore,.ignorepb").removeClass("avoid_overlapping_before").removeClass("valid").addClass("avoid_overlapping");
                        cp_hourbk_avoid_overlapping = 1;
                        try {
                            $dexQuery("#"+form.id).find(".avoid_overlapping").valid();
                        } catch (e) { cp_hourbk_avoid_overlapping = 0; }
                        function check_cp_hourbk_avoid_overlapping(){
		                    if (cp_hourbk_avoid_overlapping>0)
		                        setTimeout(check_cp_hourbk_avoid_overlapping,100);
		                    else
		                    {
                                var cpefb_error = 0;
                                $dexQuery("#"+form.id).find(".cpefb_error").each(function(index){
                                    if ($dexQuery(this).css("display")!="none")
                                        cpefb_error++;
                                    });
                                try { form.cp_appbooking_pform_status.value = '0';	 } catch (e) {}
                                if (cpefb_error==0)
                                {
                                    apphboverbooking_handler<?php echo esc_html($this->print_counter-1); ?> = true;
                                    if (cp_appbooking_pform_doValidate<?php echo esc_html('_'.$this->print_counter); ?>(form))
                                    {
                                        $dexQuery( ".pbSubmit" ).unbind();
                                        if ($dexQuery( ".pbSubmit" ).hasClass("nofirst"))
                                            return false;
                                        $dexQuery( ".pbSubmit" ).addClass("nofirst");
                                        form.submit();
                                    }
                                }
		                    }
		                }
		                check_cp_hourbk_avoid_overlapping();
                        return false;
                    }
                    <?php
                    /**
				     * Action called before insert the data into database.
				     * To the function are passed two parameters: the array with submitted data, and the number of form in the page.
				     */

				    do_action( 'cpappb_script_after_validation', $this->print_counter, $this->item );

	                ?>
	        		$dexQuery("#"+form.id).find( '.ignore' ).closest( '.fields' ).remove();
	        	}
	        	document.getElementById("form_structure"+counterid).value = '';
	        	document.getElementById("refpage"+counterid).value = document.location;
                try {
                    if (cpefb_error==0)
                    {
                        form.cp_appbooking_pform_status.value = '1';
                        apphbblink<?php echo esc_html('_'.$this->print_counter); ?>(".pbSubmit", form);
                    }
                } catch (e) {}
                return true;
            }
         }
         function apphbblink<?php echo esc_html('_'.$this->print_counter); ?>(selector, form){
             try {
                 $dexQuery = jQuery.noConflict();
                 $dexQuery(selector).fadeOut(1000, function(){
                     $dexQuery(this).fadeIn(1000, function(){
                             try {
                                 if (form.cp_appbooking_pform_status.value != '0')
                                     apphbblink<?php echo esc_html('_'.$this->print_counter); ?>(this, form);
                             } catch (e) { console.log(e)}
                     });
                 });
             } catch (e) {}
         }
         function cp_appbooking_cerror<?php echo esc_html('_'.$this->print_counter); ?>(){$dexQuery = jQuery.noConflict();$dexQuery("#hdcaptcha_error<?php echo esc_html('_'.$this->print_counter); ?>").css('top',$dexQuery("#hdcaptcha_cp_appbooking_post<?php echo esc_html('_'.$this->print_counter); ?>").outerHeight());$dexQuery("#hdcaptcha_error<?php echo esc_html('_'.$this->print_counter); ?>").css("display","inline");}
        <?php
        
        $buffered_contents = ob_get_contents();
        ob_end_clean();
        
        return $buffered_contents;
    }

    /* Code for the admin area */

    public function plugin_page_links( $links ) {
        $customAdjustments_link = '<a href="https://apphourbooking.dwbooster.com/customization">'.__('Request custom changes','appointment-hour-booking').'</a>';
    	array_unshift($links, $customAdjustments_link);
        $settings_link = '<a href="admin.php?page='.$this->menu_parameter.'">'.__('Settings','appointment-hour-booking').'</a>';
    	array_unshift($links, $settings_link);
    	$help_link = '<a href="'.$this->plugin_URL.'">'.__('Help','appointment-hour-booking').'</a>';
    	array_unshift($links, $help_link);
    	return $links;
    }


    public function admin_menu() {
        add_options_page($this->plugin_name.' '.__( 'Options' ,'appointment-hour-booking'), $this->plugin_name, 'manage_options', $this->menu_parameter, array($this, 'settings_page') );
        add_menu_page( $this->plugin_name.' '.__( 'Options' ,'appointment-hour-booking'), $this->plugin_name, 'read', $this->menu_parameter, array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __('General Settings' ,'appointment-hour-booking'), __('General Settings' ,'appointment-hour-booking'), 'edit_pages', $this->menu_parameter."_settings", array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __('Add Ons' ,'appointment-hour-booking'), __('Add Ons' ,'appointment-hour-booking'), 'edit_pages', $this->menu_parameter."_addons", array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __('AI & MCP Abilities' ,'appointment-hour-booking'), __('AI & MCP' ,'appointment-hour-booking').
         ' <span class="apphourbk-new-feature-label">'.
         __('New' ,'appointment-hour-booking').'</span>'
        , 'manage_options', $this->menu_parameter."_mcp", array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __('Styles Editor' ,'appointment-hour-booking'), __('Styles Editor' ,'appointment-hour-booking').
         ' <span class="apphourbk-new-feature-label">'.
         __('New' ,'appointment-hour-booking').'</span>'
        , 'edit_pages', $this->menu_parameter."_csseditor_page", array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __( 'Online Demo','appointment-hour-booking'), __('Online Demo' ,'appointment-hour-booking'), 'edit_pages', $this->menu_parameter."_odemo", array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __( 'Help','appointment-hour-booking'), __('Help' ,'appointment-hour-booking'), 'edit_pages', $this->menu_parameter."_support", array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __('Upgrade Plugin' ,'appointment-hour-booking'), __('Upgrade Plugin' ,'appointment-hour-booking'), 'edit_pages', $this->menu_parameter."_upgrade", array($this, 'settings_page') );
    }


    function insert_button() {
        global $wpdb;
        $options = '';
        $calendars = $wpdb->get_results( 'SELECT * FROM '.$wpdb->prefix."cpappbk_forms"); 
        foreach($calendars as $item)
            $options .= '<option value="'.intval($item->id).'">'.esc_html($item->form_name).'</option>';

        if ( (!defined('ELEMENTOR_MENUS_VERSION') && !defined('ELEMENTOR_PRO_VERSION')) || @$_GET["action"] != 'elementor')
            wp_enqueue_style('wp-jquery-ui-dialog');
        wp_enqueue_script('jquery-ui-dialog');
        wp_enqueue_script( 'cpapphourbk_classic_editor', plugins_url('/js/insertpanel.js', __FILE__));

        $forms = $this->getThisUserForms();

        wp_localize_script( 'cpapphourbk_classic_editor', 'apphourbk_formsclassic', array(
                            'forms' => $forms,
                            'siteUrl' => get_site_url()
                          ) );

        print '<a href="javascript:cpappbk_appointments_fpanel.open()" class="cpapphbinsertb" title="'.esc_attr(__('Insert Appointment Hour Booking','appointment-hour-booking')).'"><img hspace="5" src="'.esc_attr(plugins_url('/images/cp_form.gif', __FILE__)).'" alt="'.esc_attr(__('Insert  Appointment Hour Booking','appointment-hour-booking')).'" /></a>';
    }


    function getThisUserForms() {
        global $wpdb;
        $current_user = wp_get_current_user();
        $current_user_access = current_user_can('manage_options');
        $rows = $wpdb->get_results("SELECT id,form_name,cp_user_access FROM ".$wpdb->prefix."cpappbk_forms ORDER BY form_name"); 
        $forms = array();

        $forms[] = array (
                                'value' => 0,
                                'label' =>__('- Please select a booking form -','appointment-hour-booking'),
                                );
        $counter = 0;
        if (!$current_user_access)  // if isn't admin and has some form assigned then return only assigned forms
        {
            foreach ($rows as $item)
            {
               $useraccess = unserialize($item->cp_user_access);
               if (!is_array($useraccess)) $useraccess = array();
               if (@in_array($current_user->ID, $useraccess))
               {
                   $counter++;
                   $forms[] = array (
                                    'value' => $item->id,
                                    'label' => $item->form_name,
                                    );
               }
            }
        }


        if ($counter == 0)
            foreach ($rows as $item)
               $forms[] = array (
                                'value' => $item->id,
                                'label' => $item->form_name,
                                );

        return $forms;
    }


    public function settings_page() {
        global $wpdb;
        
        if ($this->get_param("page") == $this->menu_parameter.'_csseditor_page')
            @include_once dirname( __FILE__ ) . '/csseditor.inc.php';           
        else if ($this->get_param("page") == $this->menu_parameter.'_upgrade')
        {
            echo("Redirecting to upgrade page...<script type='text/javascript'>document.location='".esc_js($this->plugin_download_URL)."';</script>");
            exit;
        }
        else if ($this->get_param("page") == $this->menu_parameter.'_odemo')
        {
            echo("Redirecting to demo page...<script type='text/javascript'>document.location='https://apphourbooking.dwbooster.com/home#demos';</script>");
            exit;
        }
        else if ($this->get_param("page") == $this->menu_parameter.'_support')
        {
            @include_once dirname( __FILE__ ) . '/cp-help.inc.php';
        }
        else if ($this->get_param("page") == $this->menu_parameter.'_settings')
        {
            @include_once dirname( __FILE__ ) . '/cp-settings.inc.php';
        }
        else if ($this->get_param("page") == $this->menu_parameter.'_addons')
        {
            @include_once dirname( __FILE__ ) . '/cp-addons.inc.php';
        }
        else if ($this->get_param("page") == $this->menu_parameter.'_mcp')
        {
            @include_once dirname( __FILE__ ) . '/cp-admin-int-mcp.inc.php';
        }
        else if ($this->get_param("cal") || $this->get_param("cal") == '0' || $this->get_param("pwizard") == '1')
        {
            $this->item = intval($this->get_param("cal"));
            if (isset($_GET["edit"]) && $_GET["edit"] == '1')
                @include_once dirname( __FILE__ ) . '/cp_admin_int_edition.inc.php';
            else if ($this->get_param("schedule") == '1')
                @include_once dirname( __FILE__ ) . '/cp-admin-int-schedule.inc.php';
            else if ($this->get_param("list") == '1')
                @include_once dirname( __FILE__ ) . '/cp-admin-int-message-list.inc.php';
            else if ($this->get_param("report") == '1')
                @include_once dirname( __FILE__ ) . '/cp-admin-int-report.inc.php';
            else if ($this->get_param("addbk") == '1')
                @include_once dirname( __FILE__ ) . '/cp-admin-int-add-booking.inc.php';
            else if ($this->get_param("blocktimes") == '1')
                @include_once dirname( __FILE__ ) . '/cp-admin-int-block-times.inc.php';
            else if ($this->get_param("pwizard") == '1')
            {
                if ($this->get_param("cal"))
                    $this->item = intval($this->get_param("cal"));
                @include_once dirname( __FILE__ ) . '/cp-publish-wizzard.inc.php';
            }
            else
                @include_once dirname( __FILE__ ) . '/cp-admin-int.inc.php';
        }
        else if ( $this->get_param("quickstart") == '1' && current_user_can( 'manage_options' ) )
        {
            @include_once dirname( __FILE__ ) . '/cp-quickstart-wizard.inc.php';
        }
        else
        {
            $ahb_qs_auto_open = (
                current_user_can( 'manage_options' ) &&
                get_option( 'cp_cpappb_quickstart_pending', '' ) === '1' &&
                ! isset( $_GET['a'] ) &&
                ! isset( $_GET['d'] ) &&
                ! isset( $_GET['c'] ) &&
                ! isset( $_GET['u'] ) &&
                ! isset( $_GET['confirm'] ) &&
                ! isset( $_GET['skip_quickstart'] )
            );

            if ( $ahb_qs_auto_open )
            {
                @include_once dirname( __FILE__ ) . '/cp-quickstart-wizard.inc.php';
            }
            else
            {
                if ( current_user_can( 'manage_options' ) )
                {
                    ob_start();
                    @include_once dirname( __FILE__ ) . '/cp-admin-int-list.inc.php';
                    $ahb_list_output = ob_get_clean();
                    $ahb_qs_url      = admin_url( 'admin.php?page=' . $this->menu_parameter . '&quickstart=1' );
                    $ahb_qs_btn      = '<a href="' . esc_url( $ahb_qs_url ) . '" class="button button-primary ahb-qs-launch-btn"><span class="dashicons dashicons-lightbulb" aria-hidden="true"></span><span>' . esc_html__( 'Quick Start Wizard', 'appointment-hour-booking' ) . '</span></a>';
                    if ( strpos( $ahb_list_output, '<div class="ahb-header-actions">' ) !== false ) {
                        $ahb_list_output = preg_replace(
                            '/<div class="ahb-header-actions">/',
                            '<div class="ahb-header-actions">' . "
		" . $ahb_qs_btn,
                            $ahb_list_output,
                            1
                        );
                    } else {
                        $ahb_list_output = '<div class="ahb-qs-top-bar">' . $ahb_qs_btn . '</div>' . $ahb_list_output;
                    }
                    echo $ahb_list_output; // phpcs:ignore WordPress.Security.EscapeOutput
                }
                else
                {
                    @include_once dirname( __FILE__ ) . '/cp-admin-int-list.inc.php';
                }
            }
        }
    }


    private function build_gutenberg_form_preview( $row ) {
        $raw_structure = ! empty( $row->form_structure ) ? $row->form_structure : CP_APPBOOK_DEFAULT_form_structure;
        $form_data     = json_decode( $this->cleanJSON( $raw_structure ) );
        if ( ! is_array( $form_data ) || empty( $form_data ) ) {
            $form_data = json_decode( $this->cleanJSON( CP_APPBOOK_DEFAULT_form_structure ) );
        }

        $clean_text = function( $val ) {
            if ( ! is_scalar( $val ) ) {
                return '';
            }
            $decoded = html_entity_decode( (string) $val, ENT_QUOTES, 'UTF-8' );
            return trim( wp_strip_all_tags( $decoded ) );
        };

        $meta = ( isset( $form_data[1] ) && is_array( $form_data[1] ) && isset( $form_data[1][0] ) && is_object( $form_data[1][0] ) )
            ? $form_data[1][0]
            : new stdClass();

        $cv_enable       = isset( $row->cv_enable_captcha ) ? $row->cv_enable_captcha : CP_APPBOOK_DEFAULT_cv_enable_captcha;
        $captcha_enabled = (
            $cv_enable != 'false' &&
            $cv_enable != false &&
            function_exists( 'imagecreatetruecolor' )
        );

        $submit_label   = ( ! empty( $row->vs_text_submitbtn ) ) ? $clean_text( $row->vs_text_submitbtn ) : __( 'Submit', 'appointment-hour-booking' );
        $quantity_label = ( ! empty( $row->vs_text_quantity ) ) ? $clean_text( $row->vs_text_quantity ) : __( 'Quantity', 'appointment-hour-booking' );

        $preview_fields = array();
        if ( isset( $form_data[0] ) && is_array( $form_data[0] ) ) {
            foreach ( $form_data[0] as $field ) {
                if ( ! is_object( $field ) ) {
                    continue;
                }
                $ftype = isset( $field->ftype ) ? preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $field->ftype ) : '';
                if ( '' === $ftype || 'fhidden' === $ftype ) {
                    continue;
                }

                $item = array(
                    'ftype'    => $ftype,
                    'title'    => isset( $field->title ) ? $clean_text( $field->title ) : '',
                    'userhelp' => isset( $field->userhelp ) ? $clean_text( $field->userhelp ) : '',
                    'required' => ! empty( $field->required ),
                    'size'     => isset( $field->size ) ? preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $field->size ) : 'medium',
                );

                if ( 'fapp' === $ftype ) {
                    $services = array();
                    if ( isset( $field->services ) && is_array( $field->services ) ) {
                        $max_services = min( count( $field->services ), 25 );
                        for ( $s = 0; $s < $max_services; $s++ ) {
                            if ( ! is_object( $field->services[ $s ] ) ) {
                                continue;
                            }
                            $svc        = $field->services[ $s ];
                            $services[] = array(
                                'name'     => isset( $svc->name ) ? $clean_text( $svc->name ) : ( 'Service ' . ( $s + 1 ) ),
                                'duration' => isset( $svc->duration ) ? max( 5, intval( $svc->duration ) ) : 60,
                                'price'    => isset( $svc->price ) ? floatval( $svc->price ) : 0,
                                'capacity' => isset( $svc->capacity ) ? max( 1, intval( $svc->capacity ) ) : 1,
                            );
                        }
                    }

                    $working_dates = array( true, true, true, true, true, true, true );
                    if ( isset( $field->working_dates ) && is_array( $field->working_dates ) && count( $field->working_dates ) === 7 ) {
                        for ( $w = 0; $w < 7; $w++ ) {
                            $working_dates[ $w ] = ! empty( $field->working_dates[ $w ] );
                        }
                    }

                    $sample_hours = array( 'h1' => 9, 'm1' => 0, 'h2' => 17, 'm2' => 0 );
                    $oh_source    = array();
                    if ( isset( $field->allOH ) && is_array( $field->allOH ) && isset( $field->allOH[0]->openhours ) && is_array( $field->allOH[0]->openhours ) ) {
                        $oh_source = $field->allOH[0]->openhours;
                    } elseif ( isset( $field->openhours ) && is_array( $field->openhours ) ) {
                        if ( isset( $field->openhours[0]->openhours ) && is_array( $field->openhours[0]->openhours ) ) {
                            $oh_source = $field->openhours[0]->openhours;
                        } else {
                            $oh_source = $field->openhours;
                        }
                    }
                    foreach ( $oh_source as $oh ) {
                        if ( is_object( $oh ) && isset( $oh->h1, $oh->h2 ) ) {
                            $h1 = max( 0, min( 23, intval( $oh->h1 ) ) );
                            $m1 = isset( $oh->m1 ) ? max( 0, min( 59, intval( $oh->m1 ) ) ) : 0;
                            $h2 = max( 0, min( 24, intval( $oh->h2 ) ) );
                            $m2 = isset( $oh->m2 ) ? max( 0, min( 59, intval( $oh->m2 ) ) ) : 0;
                            if ( ( $h2 * 60 + $m2 ) > ( $h1 * 60 + $m1 ) ) {
                                $sample_hours = array( 'h1' => $h1, 'm1' => $m1, 'h2' => $h2, 'm2' => $m2 );
                                break;
                            }
                        }
                    }

                    $item['services']            = $services;
                    $item['working_dates']       = $working_dates;
                    $item['firstDay']            = isset( $field->firstDay ) ? max( 0, min( 6, intval( $field->firstDay ) ) ) : 0;
                    $item['showQuantity']        = ! empty( $field->showQuantity );
                    $item['showTotalCost']       = ! empty( $field->showTotalCost );
                    $item['showTotalCostFormat'] = isset( $field->showTotalCostFormat ) ? $clean_text( $field->showTotalCostFormat ) : '$ {0}';
                    $item['militaryTime']        = isset( $field->militaryTime ) ? intval( $field->militaryTime ) : 1;
                    $item['showEndTime']         = ! empty( $field->showEndTime );
                    $item['emptySelectCheckbox'] = ! empty( $field->emptySelectCheckbox );
                    $item['emptySelect']         = isset( $field->emptySelect ) ? $clean_text( $field->emptySelect ) : __( '-- Please select service --', 'appointment-hour-booking' );
                    $item['sampleHours']         = $sample_hours;
                } elseif ( in_array( $ftype, array( 'fcheck', 'fradio', 'fdropdown' ), true ) ) {
                    $choices = array();
                    $total   = 0;
                    if ( isset( $field->choices ) && is_array( $field->choices ) ) {
                        $total = count( $field->choices );
                        $cap   = min( $total, 10 );
                        for ( $c = 0; $c < $cap; $c++ ) {
                            $choices[] = $clean_text( $field->choices[ $c ] );
                        }
                    }
                    $item['choices']      = $choices;
                    $item['totalChoices'] = $total;
                    $item['layout']       = isset( $field->layout ) ? preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $field->layout ) : 'one_column';
                } elseif ( 'fdate' === $ftype ) {
                    $item['dformat']        = isset( $field->dformat ) ? $clean_text( $field->dformat ) : 'mm/dd/yyyy';
                    $item['showDatepicker'] = ! isset( $field->showDatepicker ) || ! empty( $field->showDatepicker );
                    $item['showTimepicker'] = ! empty( $field->showTimepicker );
                    $item['predefined']     = isset( $field->predefined ) ? $clean_text( $field->predefined ) : '';
                } elseif ( 'fPhone' === $ftype ) {
                    $item['dformat']    = isset( $field->dformat ) ? $clean_text( $field->dformat ) : '### ### ####';
                    $item['predefined'] = isset( $field->predefined ) ? $clean_text( $field->predefined ) : '';
                } elseif ( 'ftextarea' === $ftype ) {
                    $item['rows']       = isset( $field->rows ) ? max( 2, min( 6, intval( $field->rows ) ) ) : 3;
                    $item['predefined'] = isset( $field->predefined ) ? $clean_text( $field->predefined ) : '';
                } elseif ( 'facceptance' === $ftype ) {
                    $item['hasUrl']     = ! empty( $field->url );
                    $item['hasMessage'] = ! empty( $field->message );
                } else {
                    if ( isset( $field->predefined ) ) {
                        $item['predefined'] = $clean_text( $field->predefined );
                    }
                }

                $preview_fields[] = $item;
            }
        }

        return array(
            'id'             => (string) $row->id,
            'name'           => $clean_text( $row->form_name ),
            'title'          => isset( $meta->title ) ? $clean_text( $meta->title ) : '',
            'description'    => isset( $meta->description ) ? $clean_text( $meta->description ) : '',
            'formlayout'     => isset( $meta->formlayout ) ? preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $meta->formlayout ) : 'top_aligned',
            'captchaEnabled' => $captcha_enabled,
            'submitLabel'    => $submit_label,
            'quantityLabel'  => $quantity_label,
            'fields'         => $preview_fields,
        );
    }


    private function get_gutenberg_editor_data() {
        global $wpdb;

        $current_user        = wp_get_current_user();
        $current_user_access = current_user_can( 'manage_options' );
        $rows                = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}cpappbk_forms ORDER BY form_name" );

        $allowed_rows = array();
        if ( ! $current_user_access ) {
            foreach ( $rows as $row ) {
                $useraccess = @unserialize( $row->cp_user_access );
                if ( is_array( $useraccess ) && in_array( $current_user->ID, $useraccess ) ) {
                    $allowed_rows[] = $row;
                }
            }
        }
        if ( empty( $allowed_rows ) ) {
            $allowed_rows = is_array( $rows ) ? $rows : array();
        }

        $forms    = array();
        $previews = array();
        foreach ( $allowed_rows as $row ) {
            $fid              = (string) $row->id;
            $forms[]          = array(
                'value' => $fid,
                'label' => wp_strip_all_tags( (string) $row->form_name ),
            );
            $previews[ $fid ] = $this->build_gutenberg_form_preview( $row );
        }

        return array(
            'forms'    => $forms,
            'previews' => $previews,
            'siteUrl'  => get_site_url(),
            'adminUrl' => admin_url( 'admin.php' ),
        );
    }


    function gutenberg_block() {
        if ( isset( $_GET['page'] ) && substr( sanitize_text_field( wp_unslash( $_GET['page'] ) ), 0, 3 ) === 'cp_' ) {
            return;
        }

        $block_js_path = dirname( __FILE__ ) . '/js/block.js';
        $block_js_ver  = file_exists( $block_js_path ) ? filemtime( $block_js_path ) : false;

        wp_enqueue_script(
            'cpapphourbk_gutenberg_editor',
            plugins_url( '/js/block.js', __FILE__ ),
            array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
            $block_js_ver,
            true
        );

        wp_localize_script(
            'cpapphourbk_gutenberg_editor',
            'apphourbk_forms',
            $this->get_gutenberg_editor_data()
        );
    }


    public function render_form_admin( $atts ) {
        global $wpdb;

        if ( empty( $atts['formId'] ) ) {
            return '';
        }

        $form_id    = intval( $atts['formId'] );
        $table_name = $wpdb->prefix . 'cpappbk_forms';
        $form_row   = $wpdb->get_row(
            $wpdb->prepare( "SELECT id, form_name FROM {$table_name} WHERE id = %d", $form_id )
        );

        if ( empty( $form_row ) ) {
            return '';
        }

        $is_gutenberg_editor = defined( 'REST_REQUEST' ) && REST_REQUEST && ! empty( $_REQUEST['context'] ) && 'edit' === $_REQUEST['context'];

        if ( ! $is_gutenberg_editor ) {
            return $this->filter_content( array( 'id' => $form_id ) );
        }

        return sprintf(
            '<div style="padding:20px;border:1px dashed #c3c4c7;background:#f6f7f7;border-radius:6px;text-align:center;">
                <strong style="display:block;margin-bottom:6px;color:#1d2327;">%1$s</strong>
                <span style="font-size:13px;color:#50575e;">%2$s</span>
            </div>',
            esc_html( $form_row->form_name ),
            esc_html__( 'The appointment booking form will appear here on the live website.', 'appointment-hour-booking' )
        );
    }

    function insert_adminScripts( $hook ) {
        
        $genstyle_path = dirname( __FILE__ ) . '/css/genstyle.css';
        $genstyle_ver  = file_exists( $genstyle_path ) ? filemtime( $genstyle_path ) : '2.0';
        wp_enqueue_style('cpapp-genstyle', plugins_url('/css/genstyle.css', __FILE__), array(), $genstyle_ver);

        $current_admin_page = (string) $this->get_param("page");
        $is_plugin_page     = ( $current_admin_page === $this->menu_parameter || strpos( $current_admin_page, $this->menu_parameter . '_' ) === 0 );
        
        if ($current_admin_page == $this->menu_parameter && $this->get_param("blocktimes") != '1' && $this->get_param("addbk") != '1' && $this->get_param("quickstart") != '1')
        {
            wp_deregister_script( 'bootstrap-datepicker-js' );
            wp_register_script('bootstrap-datepicker-js', plugins_url('/js/nope.js', __FILE__));
            wp_deregister_script( 'wpsp_wp_admin_jquery7' );
            wp_register_script('wpsp_wp_admin_jquery7', plugins_url('/js/nope.js', __FILE__));

            wp_deregister_script( 'tribe-events-bootstrap-datepicker' );
            wp_register_script('tribe-events-bootstrap-datepicker', plugins_url('/js/nope.js', __FILE__));

            $builder_deps = array("jquery","jquery-ui-core","jquery-ui-sortable","jquery-ui-draggable","jquery-ui-tabs","jquery-ui-droppable","jquery-ui-button","jquery-ui-datepicker");
            if (defined("CP_AHB_DYNAMIC_LOADING"))
            {
                wp_enqueue_script( $this->prefix.'_builder_script', $this->get_site_url( true ).'?cp_cpappb_resources=admin', $builder_deps );
            }
            else
            {
                wp_enqueue_script( $this->prefix.'_builder_script', plugins_url('js/fbuilder-admin.js', __FILE__), $builder_deps );
            }
                
            if (isset($_GET["report"]) && $_GET["report"] == '1') 
            {
                wp_enqueue_script('ahbstatschart', plugins_url('js/chart.js', __FILE__), array('jquery'), null, true);
            }

            if (isset($_GET["calendarview"]) && $_GET["calendarview"] == '1')
            {
                wp_enqueue_script( 'jquery-ui-dialog' );
                
                wp_enqueue_style('cpahb-jquery-schedcalstyle', plugins_url('/mv/css/cupertino/calendar.css', __FILE__));
                wp_enqueue_style('cpahb-jquery-schedcalstylemv', plugins_url('/mv/css/main.css', __FILE__));
                
                wp_enqueue_script('underscore', includes_url('/js/underscore.min.js'), array('jquery'), null, true);
                //wp_enqueue_script('cpahb-schedcal-rrule', plugins_url('/mv/js/rrule.js', __FILE__));  
                wp_enqueue_script('cpahb-schedcal-common', plugins_url('/mv/js/Common.js', __FILE__));  
                
                if (file_exists(dirname( __FILE__ ).'/mv/language/multiview_lang_'.$this->mv_autodetect_language().'.js'))
                    $langscript = plugins_url('/mv/language/multiview_lang_'.$this->mv_autodetect_language().'.js', __FILE__);
                else
                    $langscript = plugins_url('/mv/language/multiview_lang_en_GB.js', __FILE__);
       
                wp_enqueue_script('cptslots-schedcal-lang', $langscript );  
                wp_enqueue_script('cptslots-schedcal-calendar', plugins_url('/mv/js/jquery.calendar.js', __FILE__));  
                wp_enqueue_script('cptslots-schedcal-alert', plugins_url('/mv/js/jquery.alert.js', __FILE__));              
                wp_enqueue_script('cptslots-schedcal-multiview', plugins_url('/mv/js/multiview.js', __FILE__));                 
            }

            $style_path = dirname( __FILE__ ) . '/css/style.css';
            $style_ver  = file_exists( $style_path ) ? filemtime( $style_path ) : '2.0';
            wp_enqueue_style('jquery-style', plugins_url('/css/cupertino/jquery-ui-1.8.20.custom.css', __FILE__));            
            wp_enqueue_style('cpapp-style', plugins_url('/css/style.css', __FILE__), array(), $style_ver);
            $calendar_language = $this->get_option('calendar_language','');
            if ($calendar_language == '') $calendar_language = $this->autodetect_language();
            if ($calendar_language != '')
                wp_enqueue_script($this->prefix.'_language_file', plugins_url('js/languages/jquery.ui.datepicker-'.$calendar_language.'.js', __FILE__), array("jquery","jquery-ui-core","jquery-ui-sortable","jquery-ui-tabs","jquery-ui-droppable","jquery-ui-button","jquery-ui-datepicker"));
        }  else if ($this->get_param("blocktimes") == '1') {                        
            wp_enqueue_script( 'bootstrap-datepicker-js', plugins_url('/js/nope.js', __FILE__),array("jquery","jquery-ui-core","jquery-ui-sortable","jquery-ui-tabs","jquery-ui-droppable","jquery-ui-button","jquery-ui-datepicker") );
            
            wp_deregister_script( 'tribe-events-bootstrap-datepicker' );
            wp_register_script('tribe-events-bootstrap-datepicker', plugins_url('/js/nope.js', __FILE__)); 
        }

        // Load unified modern admin stylesheet across ALL plugin admin pages (last in cascade)
        if ( $is_plugin_page ) {
            $admin_css_path = dirname( __FILE__ ) . '/css/newadminlayout.css';
            $admin_css_ver  = file_exists( $admin_css_path ) ? filemtime( $admin_css_path ) : '2.0';
            wp_enqueue_style('cpapp-newadminstyle', plugins_url('/css/newadminlayout.css', __FILE__), array(), $admin_css_ver);
        }
        if( 'post.php' != $hook  && 'post-new.php' != $hook )
            return;
        // space to include some script in the post or page areas if needed
    }


    function mv_autodetect_language()
    {
            $basename = '/mv/language/multiview_lang_';
    
            $binfo = str_replace('-','_',get_bloginfo('language'));
    
            $options = array ($binfo,
                              strtolower($binfo),
                              substr(strtolower($binfo),0,2)."_".substr(strtoupper($binfo),strlen(strtoupper($binfo))-2,2),
                              substr(strtolower($binfo),0,2)."_".substr(strtoupper($binfo),0,2),
                              substr(strtolower($binfo),0,2),
                              substr(strtolower($binfo),strlen(strtolower($binfo))-2,2)
                              );
            foreach ($options as $option)
            {
                if (file_exists(dirname( __FILE__ ).$basename.$option.'.js'))
                    return $option;
                $option = str_replace ("-","_", $option);
                if (file_exists(dirname( __FILE__ ).$basename.$option.'.js'))
                    return $option;
            }
            return '';
    }

    function autodetect_language() {
        $basename = '/js/languages/jquery.ui.datepicker-';

        $options = array (get_bloginfo('language'),
                          strtolower(get_bloginfo('language')),
                          substr(strtolower(get_bloginfo('language')),0,2)."-".substr(strtoupper(get_bloginfo('language')),strlen(strtoupper(get_bloginfo('language')))-2,2),
                          substr(strtolower(get_bloginfo('language')),0,2),
                          substr(strtolower(get_bloginfo('language')),strlen(strtolower(get_bloginfo('language')))-2,2)
                          );
        foreach ($options as $option)
        {
            if (file_exists(dirname( __FILE__ ).$basename.$option.'.js'))
                return $option;
            $option = str_replace ("-","_", $option);
            if (file_exists(dirname( __FILE__ ).$basename.$option.'.js'))
                return $option;
        }
        return '';
    }


   public function data_management_pluginsloaded() {
       
       cpappb_loading_add_ons();     

       add_action( 'wp_ajax_cpappb_toggle_addon', array( $this, 'handle_toggle_addon_ajax' ) );
       add_action( 'wp_ajax_cpappb_rename_form', array( $this, 'handle_rename_form_ajax' ) );
       add_action( 'wp_ajax_cpappb_create_thankyou_page', array( $this, 'handle_create_thankyou_page_ajax' ) );
       add_action( 'wp_ajax_cpappb_quickstart_dismiss', array( $this, 'handle_quickstart_dismiss_ajax' ) );
       add_action( 'wp_ajax_cpappb_quickstart_save', array( $this, 'handle_quickstart_save_ajax' ) );
       add_action( 'wp_ajax_cpappb_quickstart_publish', array( $this, 'handle_quickstart_publish_ajax' ) );
       add_action( 'admin_init', array( $this, 'handle_quickstart_activation_redirect' ) );

       if ( file_exists( dirname( __FILE__ ) . '/cp-mcp-abilities.inc.php' ) ) {
           require_once dirname( __FILE__ ) . '/cp-mcp-abilities.inc.php';
           if ( class_exists( 'CP_AppBooking_MCP_Abilities' ) ) {
               $this->mcp_abilities = new CP_AppBooking_MCP_Abilities( $this );
           }
       }
       add_action( 'wp_ajax_cpappb_toggle_ai_reply', array( $this, 'handle_toggle_ai_reply_ajax' ) );
       add_action( 'wp_ajax_cpappb_generate_ai_reply', array( $this, 'handle_generate_ai_reply_ajax' ) );
       add_action( 'wp_ajax_cpappb_send_reply', array( $this, 'handle_send_reply_ajax' ) );
            
       if (isset($_GET["cp_cpappb_resources"]))
       {
           add_filter( 'trp_allow_tp_to_run', 'apphourbk_tp_disable_filter' );
       }
   }


   function data_management_loaded() {
        $action = $this->get_param('cp_apphourbooking_do_action_loaded');
        if (!$action) return; // go out if the call isn't for this one

        if (!is_admin() || !current_user_can('manage_options')) {
            status_header(403);
            echo esc_html__('Unauthorized access.', 'appointment-hour-booking');
            exit();
        }

        if ($this->get_param('cpapphourbk_id')) $this->item = intval($this->get_param('cpapphourbk_id'));

        if ($action === 'wizard')
        {
            $anonce = isset($_POST['anonce']) ? sanitize_text_field(wp_unslash($_POST['anonce'])) : '';
            $this->verify_nonce($anonce, 'cpappb_actions_pwizard');

            if ($this->item > 0) {
                $shortcode      = '[' . $this->shorttag . ' id="' . intval($this->item) . '"]';
                $whereto        = isset($_POST['whereto']) ? sanitize_text_field(wp_unslash($_POST['whereto'])) : '0';
                $publishpage    = isset($_POST['publishpage']) ? intval($_POST['publishpage']) : 0;
                $publishpost    = isset($_POST['publishpost']) ? intval($_POST['publishpost']) : 0;
                $posttitle      = isset($_POST['posttitle']) ? sanitize_text_field(wp_unslash($_POST['posttitle'])) : '';
                $publishstatus  = (isset($_POST['publishstatus']) && 'publish' === sanitize_text_field(wp_unslash($_POST['publishstatus']))) ? 'publish' : 'draft';
                $insertposition = (isset($_POST['insertposition']) && 'bottom' === sanitize_text_field(wp_unslash($_POST['insertposition']))) ? 'bottom' : 'top';

                $this->postURL = $this->publish_on($whereto, $publishpage, $publishpost, $shortcode, $posttitle, $publishstatus, $insertposition);
                return;
            }
        }

        // ...
        echo 'Some unexpected error happened. If you see this error contact the support service at https://apphourbooking.dwbooster.com/contact-us';

        exit();
    }


    private function is_gutenberg_block_registered() {
        if ( ! function_exists( 'register_block_type' ) ) {
            return false;
        }
        if ( class_exists( 'WP_Block_Type_Registry' ) ) {
            return WP_Block_Type_Registry::get_instance()->is_registered( 'cpapphourbk/form-rendering' );
        }
        return true;
    }


    private function build_gutenberg_block_markup( $form_id ) {
        $attrs = wp_json_encode( array( 'formId' => (string) intval( $form_id ) ) );
        return '<!-- wp:cpapphourbk/form-rendering ' . $attrs . ' /-->';
    }


    private function should_use_block_for_new_post( $post_type ) {
        if ( ! $this->is_gutenberg_block_registered() ) {
            return false;
        }
        if ( function_exists( 'use_block_editor_for_post_type' ) ) {
            return (bool) use_block_editor_for_post_type( $post_type );
        }
        return false;
    }


    private function should_use_block_for_existing_post( $post ) {
        if ( ! $post || ! $this->is_gutenberg_block_registered() ) {
            return false;
        }
        if ( function_exists( 'has_blocks' ) && has_blocks( $post->post_content ) ) {
            return true;
        }
        if ( '' === trim( (string) $post->post_content ) ) {
            if ( function_exists( 'use_block_editor_for_post' ) ) {
                return (bool) use_block_editor_for_post( $post );
            }
            if ( function_exists( 'use_block_editor_for_post_type' ) ) {
                return (bool) use_block_editor_for_post_type( $post->post_type );
            }
        }
        return false;
    }


    private function blocks_contain_form( $blocks, $form_id ) {
        if ( ! is_array( $blocks ) ) {
            return false;
        }
        foreach ( $blocks as $block ) {
            if (
                isset( $block['blockName'] ) &&
                'cpapphourbk/form-rendering' === $block['blockName'] &&
                isset( $block['attrs']['formId'] ) &&
                intval( $block['attrs']['formId'] ) === intval( $form_id )
            ) {
                return true;
            }
            if ( ! empty( $block['innerBlocks'] ) && $this->blocks_contain_form( $block['innerBlocks'], $form_id ) ) {
                return true;
            }
        }
        return false;
    }


    private function post_has_booking_form( $post_content, $form_id, $shortcode ) {
        $post_content = (string) $post_content;
        $form_id      = intval( $form_id );

        if ( '' !== $shortcode && strpos( $post_content, $shortcode ) !== false ) {
            return true;
        }
        if ( preg_match( '/\[' . preg_quote( $this->shorttag, '/' ) . '\s+[^\]]*\bid\s*=\s*["\']?' . $form_id . '["\']?(?:\s|\])/i', $post_content ) ) {
            return true;
        }
        if ( function_exists( 'parse_blocks' ) && function_exists( 'has_block' ) && has_block( 'cpapphourbk/form-rendering', $post_content ) ) {
            if ( $this->blocks_contain_form( parse_blocks( $post_content ), $form_id ) ) {
                return true;
            }
        }
        if ( preg_match( '/<!--\s*wp:cpapphourbk\/form-rendering\s+\{[^}]*"formId"\s*:\s*"?' . $form_id . '"?[^}]*\}\s*\/?-->/i', $post_content ) ) {
            return true;
        }
        return false;
    }


    private function publish_on( $whereto, $publishpage = '', $publishpost = '', $content = '', $posttitle = 'Booking Form', $publishstatus = 'draft', $insertposition = 'top' ) {
        $id      = 0;
        $form_id = intval( $this->item );

        $this->wizard_result = array(
            'success'     => false,
            'action'      => '',
            'embed_type'  => 'shortcode',
            'post_id'     => 0,
            'post_title'  => '',
            'post_type'   => '',
            'post_status' => '',
            'position'    => $insertposition,
            'url'         => '',
            'edit_url'    => '',
            'error'       => '',
        );

        if ( '0' === (string) $whereto || '1' === (string) $whereto ) {
            $post_type = ( '0' === (string) $whereto ) ? 'page' : 'post';
            $edit_cap  = ( 'page' === $post_type ) ? 'edit_pages' : 'edit_posts';
            $pub_cap   = ( 'page' === $post_type ) ? 'publish_pages' : 'publish_posts';

            if ( ! current_user_can( $edit_cap ) ) {
                $this->wizard_result['error'] = __( 'You do not have permission to create this content.', 'appointment-hour-booking' );
                return '';
            }

            $post_status = ( 'publish' === $publishstatus && current_user_can( $pub_cap ) ) ? 'publish' : 'draft';
            $clean_title = trim( (string) $posttitle );
            if ( '' === $clean_title ) {
                $clean_title = __( 'Booking Form', 'appointment-hour-booking' );
            }

            $use_block     = $this->should_use_block_for_new_post( $post_type );
            $embed_content = $use_block ? $this->build_gutenberg_block_markup( $form_id ) : $content;

            if ( 'publish' === $post_status ) {
                $post_content = $embed_content;
            } elseif ( $use_block ) {
                $draft_note   = esc_html__( 'This is a preview draft. Publish this page when you are ready to make it public.', 'appointment-hour-booking' );
                $post_content = "<!-- wp:paragraph -->\n<p>" . $draft_note . "</p>\n<!-- /wp:paragraph -->\n\n" . $embed_content;
            } else {
                $post_content = __( 'This is a preview draft. Publish this page when you are ready to make it public.', 'appointment-hour-booking' ) . "\n\n" . $embed_content;
            }

            $my_post = array(
                'post_title'   => $clean_title,
                'post_type'    => $post_type,
                'post_content' => wp_slash( $post_content ),
                'post_status'  => $post_status,
            );

            $inserted = wp_insert_post( $my_post, true );
            if ( is_wp_error( $inserted ) || ! $inserted ) {
                $this->wizard_result['error'] = is_wp_error( $inserted )
                    ? $inserted->get_error_message()
                    : __( 'Could not create the page/post. Please try again.', 'appointment-hour-booking' );
                return '';
            }

            $id                                 = intval( $inserted );
            $this->wizard_result['success']     = true;
            $this->wizard_result['action']      = 'created';
            $this->wizard_result['embed_type']  = $use_block ? 'block' : 'shortcode';
            $this->wizard_result['post_id']     = $id;
            $this->wizard_result['post_title']  = $clean_title;
            $this->wizard_result['post_type']   = $post_type;
            $this->wizard_result['post_status'] = $post_status;
            $this->wizard_result['url']         = ( 'draft' === $post_status ) ? get_preview_post_link( $id ) : get_permalink( $id );
            $this->wizard_result['edit_url']    = get_edit_post_link( $id, 'raw' );
        } elseif ( '2' === (string) $whereto || '3' === (string) $whereto ) {
            $expected_type = ( '2' === (string) $whereto ) ? 'page' : 'post';
            $id            = intval( '2' === (string) $whereto ? $publishpage : $publishpost );

            if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
                $this->wizard_result['error'] = __( 'Please select a valid page or post that you have permission to edit.', 'appointment-hour-booking' );
                return '';
            }

            $post = get_post( $id );
            if ( ! $post || $post->post_type !== $expected_type ) {
                $this->wizard_result['error'] = __( 'The selected page or post could not be found.', 'appointment-hour-booking' );
                return '';
            }

            $use_block        = $this->should_use_block_for_existing_post( $post );
            $embed_content    = $use_block ? $this->build_gutenberg_block_markup( $form_id ) : $content;
            $already_has_form = $this->post_has_booking_form( $post->post_content, $form_id, $content );

            if ( ! $already_has_form ) {
                $existing_content = (string) $post->post_content;
                if ( 'bottom' === $insertposition ) {
                    $new_content = ( '' !== trim( $existing_content ) )
                        ? rtrim( $existing_content ) . "\n\n" . $embed_content
                        : $embed_content;
                } else {
                    $new_content = ( '' !== trim( $existing_content ) )
                        ? $embed_content . "\n\n" . ltrim( $existing_content )
                        : $embed_content;
                }

                $updated = wp_update_post(
                    array(
                        'ID'           => $id,
                        'post_content' => wp_slash( $new_content ),
                    ),
                    true
                );

                if ( is_wp_error( $updated ) ) {
                    $this->wizard_result['error'] = $updated->get_error_message();
                    return '';
                }
                $this->wizard_result['action'] = 'updated';
            } else {
                $this->wizard_result['action'] = 'already_exists';
            }

            $this->wizard_result['success']     = true;
            $this->wizard_result['embed_type']  = $use_block ? 'block' : 'shortcode';
            $this->wizard_result['post_id']     = $id;
            $this->wizard_result['post_title']  = get_the_title( $id );
            $this->wizard_result['post_type']   = $post->post_type;
            $this->wizard_result['post_status'] = $post->post_status;
            $this->wizard_result['position']    = ( 'bottom' === $insertposition ) ? 'bottom' : 'top';
            $this->wizard_result['url']         = ( 'publish' === $post->post_status ) ? get_permalink( $id ) : get_preview_post_link( $id );
            $this->wizard_result['edit_url']    = get_edit_post_link( $id, 'raw' );
        }

        return ! empty( $this->wizard_result['url'] ) ? $this->wizard_result['url'] : ( $id ? get_permalink( $id ) : '' );
    }

    function print_multiview_format( $data ) {
        // $data[$k]["d"] - date
        // $data[$k]["h1"] - hour
        // $data[$k]["m1"] - minute
        // $data[$k]["h2"] - hour end
        // $data[$k]["m2"] - minute end
        // $data[$k]["info"] - description

        function _js2PhpTime( $jsdate ) {
          if(preg_match('@(\d+)/(\d+)/(\d+)\s+(\d+):(\d+)((am|pm)*)@', $jsdate, $matches)==1){
            if ($matches[6]=="pm")
                if ($matches[4]<12)
                    $matches[4] += 12;
            $ret = mktime($matches[4], $matches[5], 0, $matches[1], $matches[2], $matches[3]);
          }else if(preg_match('@(\d+)/(\d+)/(\d+)@', $jsdate, $matches)==1){
            $ret = mktime(0, 0, 0, $matches[1], $matches[2], $matches[3]);
          }
          return $ret;
        }


        function _php2MySqlTime( $phpDate ) {
            return gmdate("Y-m-d H:i:s", $phpDate);
        }


        function _php2JsTime( $phpDate ) {
            return @gmdate("m/d/Y H:i", $phpDate);
        }


        function _mySql2PhpTime( $sqlDate ) {
            $a1 = explode (" ",$sqlDate);
            $a2 = explode ("-",$a1[0]);
            $a3 = explode (":",$a1[1]);
            $a3[0] = isset($a3[0]) ? intval($a3[0]) : 0;
            $a3[1] = isset($a3[1]) ? intval($a3[1]) : 0;
            $a3[2] = isset($a3[2]) ? intval($a3[2]) : 0;
            $a2[0] = isset($a2[0]) ? intval($a2[0]) : 0;
            $a2[1] = isset($a2[1]) ? intval($a2[1]) : 0;
            $a2[2] = isset($a2[2]) ? intval($a2[2]) : 0;
            $t = mktime( $a3[0], $a3[1], $a3[2], $a2[1], $a2[2], $a2[0] );
            return $t;
        }

        usort($data, array($this, 'wptsbk_custom_sort') );

        $ret = array();
        $ret['events'] = array();
        $ret["issort"] = true;
        $ret['error'] = null;
        $d1 = _js2PhpTime(sanitize_text_field($_POST["startdate"]));
        $d2 = _js2PhpTime(sanitize_text_field($_POST["enddate"]));
        $d1 = mktime(0, 0, 0,  gmdate("m", $d1), gmdate("d", $d1), gmdate("Y", $d1));
        $d2 = mktime(0, 0, 0, gmdate("m", $d2), gmdate("d", $d2), gmdate("Y", $d2))+24*60*60-1;
        $ret["start"] = _php2JsTime($d1);
        $ret["end"] = _php2JsTime($d2);

        $aid = 1;
        foreach ($data as $item)
        {
            $datetime = $item["d"]." ".$item["h1"].":".($item["m1"]<10?"0":"").$item["m1"];
            $datetime2 = $item["d"]." ".$item["h2"].":".($item["m2"]<10?"0":"").$item["m2"];
            $ev = array(
                $aid++,//mt_rand(1,9999999), //$row["id"],
                $item["e"],
                _php2JsTime(_mySql2PhpTime($datetime)),
                _php2JsTime(_mySql2PhpTime($datetime2)),
                0, // is  all day event?
                0, // more than one day event
                '',//Recurring event rule,
                '#3CF',
                0,//editable
                '',
                '',//$attends
                $item["info"],
                '',
                1
            );
            $ret['events'][] = $ev;
        }
        $dataoutput = json_encode($ret);
        //do_action( 'cpappb_cache_store', $formid, $dataquery, $dataoutput );
        echo $dataoutput; // phpcs:ignore WordPress.Security.EscapeOutput
        exit;
    }


    public function wptsbk_custom_sort( $a, $b ) {
          return ((($a['d']>$b['d']) ||
                   ($a['d']==$b['d'] && $a['h1']>$b['h1']) ||
                   ($a['d']==$b['d'] && $a['h1']==$b['h1'] && $a['m1']>$b['m1'])) ? 1 : -1);
    }


    function check_current_user_access( $calid = '' )
    {
        $current_user = wp_get_current_user();
        $current_user_access = current_user_can('manage_options');
        $saved_id = $this->item;
        $this->setID($calid);
        $access_list = unserialize($this->get_option("cp_user_access",""));
        $result = (
            $current_user_access ||
            ($current_user->ID > 0 && is_array($access_list) && in_array($current_user->ID, $access_list))
        );
        $this->setID($saved_id);
        return $result;
    }
    

    function check_current_user_access_settings( $calid = '' )
    {
        $current_user = wp_get_current_user();
        if ( current_user_can( 'manage_options' ) || current_user_can( 'edit_pages' ) ) {
            return true;
        }
        $cal_id = intval( $calid );
        if ( $cal_id <= 0 || $current_user->ID <= 0 ) {
            return false;
        }
        $saved_id = $this->item;
        $this->setId( $cal_id );
        $access_list      = @unserialize( $this->get_option( 'cp_user_access', '' ) );
        $settings_allowed = ( $this->get_option( 'cp_user_access_settings', '' ) === 'true' );
        $result = (
            $settings_allowed &&
            is_array( $access_list ) &&
            in_array( $current_user->ID, $access_list )
        );
        $this->setId( $saved_id );
        return $result;
    }


    public function is_authorized_admin_booking( $form_id = null )
    {
        if ( ! is_admin() || wp_doing_ajax() || ! is_user_logged_in() ) {
            return false;
        }

        $target_id = ( null !== $form_id ) ? intval( $form_id ) : intval( $this->item );
        if ( $target_id <= 0 ) {
            return false;
        }

        return $this->check_current_user_access( $target_id );
    }


    function data_management() {
        global $wpdb;
            
        if (!is_admin() || 
           (get_option('cp_cpappb_admin_language', '') != 'english' && empty($_POST["cp_cpappb_admin_language"])) || 
           (isset($_POST["cp_cpappb_admin_language"]) && $_POST["cp_cpappb_admin_language"] != 'english'))
            load_plugin_textdomain( 'appointment-hour-booking', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );            

        if(!empty($_REQUEST['cp_app_action']) && ($_REQUEST['cp_app_action'] == 'get_slots' || $_REQUEST['cp_app_action'] == 'mv') && isset($_SERVER['REQUEST_METHOD']) && 'POST' == $_SERVER['REQUEST_METHOD'])
        {
            $formid = intval($_REQUEST['formid']);
            $field = (isset($_REQUEST['formfield']) ? sanitize_key($_REQUEST['formfield']) : '');

            if ('mv' == $_REQUEST['cp_app_action'])
            {
                if (!is_admin() || !$this->check_current_user_access($formid))
                {
                    echo 'Authentication required';
                    exit;
                }
                $t_content_admin = get_option('cp_cpappb_schcalcontent_admin',CP_CPAPPB_SCHCALCONTENT_ADMIN);
                $t_title_admin = get_option('cp_cpappb_schcaltitle_admin',CP_CPAPPB_SCHCALTITLE_ADMIN);
                $t_content_public = get_option('cp_cpappb_schcalcontent_public',CP_CPAPPB_SCHCALCONTENT_PUBLIC);
                $t_title_public = get_option('cp_cpappb_schcaltitle_public',CP_CPAPPB_SCHCALTITLE_PUBLIC);
                $t_content_admin = apply_filters( 'cpappb_mv_content_admin_filter', $t_content_admin,  intval($formid) );
                $t_title_admin = apply_filters( 'cpappb_mv_title_admin_filter', $t_title_admin,  intval($formid) );
                $t_content_public = apply_filters( 'cpappb_mv_content_public_filter', $t_content_public,  intval($formid) );
                $t_title_public = apply_filters( 'cpappb_mv_title_public_filter', $t_title_public,  intval($formid) );
            }

            if ($_REQUEST['cp_app_action'] != 'mv' || get_option('cp_cpappb_sch_admin_blockedt','') == 'Yes')
                $dataquery = $wpdb->prepare("SELECT data,notifyto,posted_data FROM ".$wpdb->prefix."cpappbk_messages where formid=%d", $formid); 
            else
                $dataquery = $wpdb->prepare("SELECT data,notifyto,posted_data FROM ".$wpdb->prefix."cpappbk_messages where formid=%d AND notifyto<>%s", $formid, $this->blocked_by_admin_indicator);
            
            $cache_key = 'public|slots|' . $field . '|' . $dataquery;
            if ('get_slots' == $_REQUEST['cp_app_action'])
            {
                do_action( 'cpappb_cache_check', $formid, $cache_key );
            }
            
            // Ignore the sniffer, the query is properly prepared, but it has to be passed to the cache action 
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $myrows = $wpdb->get_results( $dataquery ); 
            
            $tmp2 = array();

            $excluded_multiview = ',,'.get_option('cp_cpappb_schcalcontent_exclude','').','; // fields excluded form multi view calendar

            for ($i=0; $i < count($myrows); $i++)
            {
                $data = unserialize($myrows[$i]->posted_data);
                if (is_array($data) && is_array($data["apps"]))
                {
                    for($k=0; $k<count($data["apps"]); $k++)
                        if ( (!isset($data["apps"][$k]["cancelled"]) || $data["apps"][$k]["cancelled"] == '' || $data["apps"][$k]["cancelled"] == 'Attended') &&
                            ( !isset($data["apps"][$k]["field"]) || @$data["apps"][$k]["field"] == $field || $field == '' || $data["apps"][$k]["field"] == '') &&
                            (($_REQUEST['cp_app_action'] != 'mv') || !strpos($excluded_multiview, ','.$data["apps"][$k]["field"].','))
                           )
                        {
                            $allow_full_day = ( isset( $data["apps"][$k]["duration"] ) && intval( $data["apps"][$k]["duration"] ) === 1440 );
                            $parsed_slot    = $this->parse_and_normalize_slot( isset( $data["apps"][$k]["slot"] ) ? $data["apps"][$k]["slot"] : '', $allow_full_day );
                            if ( false === $parsed_slot ) {
                                continue;
                            }
                            $quantity = intval(@$data["apps"][$k]["quant"]);
                            if (!$quantity) $quantity = 1;

                            $availitem = array("d"=>$data["apps"][$k]["date"] ,"h1"=>$parsed_slot["h1"],"m1"=>$parsed_slot["m1"],"h2"=>$parsed_slot["h2"],"m2"=>$parsed_slot["m2"],"serviceindex"=>intval(@$data["apps"][$k]["serviceindex"]),"quantity"=>$quantity);

                            if (isset($data["apps"][$k]["sid"]) && $data["apps"][$k]["sid"] != '')
                                $availitem["sid"] = intval(@$data["apps"][$k]["sid"]);

                            $tmp2[] = $availitem;

                            if ($_REQUEST['cp_app_action'] == 'mv' && $this->check_current_user_access($formid))
                            {
                                $data["INFO"] = $this->sanitize($myrows[$i]->data);
                                $tmp2[count($tmp2)-1]["info"] = $this->replace_tags( $this->sanitize($t_content_admin), $data, false, $k, true);  //   $myrows[$i]->data;
                                $tmp2[count($tmp2)-1]["e"] = $this->replace_tags( $this->sanitize($t_title_admin), $data, false, $k, true);  // sanitize_email($myrows[$i]->notifyto);
                            }
                        }
                }
            }
            if ($_REQUEST['cp_app_action'] == 'mv')
            {
                if (is_admin() && $this->check_current_user_access(intval($formid)))
                    $this->print_multiview_format($tmp2);
                else 
                    echo 'Authentication required';
            }
            else {
                $dataoutput = json_encode($tmp2);
                do_action( 'cpappb_cache_store', $formid, $cache_key, $dataoutput );
                echo $dataoutput; // phpcs:ignore WordPress.Security.EscapeOutput
                //{type:"all",d:"",h1:8,m1:0,h2:17,m2:0}                
            }
		    exit;
        }

    	if( isset( $_REQUEST[ 'cp_cpappb_resources' ] ) )
    	{
    		if( $_REQUEST[ 'cp_cpappb_resources' ] == 'admin' )
    		{
    			require_once dirname( __FILE__ ).'/js/fbuilder-loader-admin.php';
    		}
            else if( $_REQUEST[ 'cp_cpappb_resources' ] == 'css' )
    		{
                header("Content-type: text/css");
    			$custom_styles = base64_decode(get_option('CP_AHB_CSS', ''));
                echo $this->clean_sanitize($custom_styles);  // phpcs:ignore WordPress.Security.EscapeOutput
    		}
            else if( $_REQUEST[ 'cp_cpappb_resources' ] == 'customjs' )
    		{
                header("Content-type: application/javascript");
    			$custom_scripts = base64_decode(get_option('CP_AHB_JS', ''));
                $custom_scripts = apply_filters( 'cpappb_the_customjs', $custom_scripts,  intval($_GET["cal"]) );
                echo $this->clean_sanitize($custom_scripts);  // phpcs:ignore WordPress.Security.EscapeOutput
    		}
            else if( $_REQUEST[ 'cp_cpappb_resources' ] == 'validatejs' )
    		{
                header("Content-type: application/javascript");  
                $this->print_counter = intval($_GET["counter"]);
                $this->item = intval($_GET["cal"]);                
                echo $this->clean_sanitize($this->getValidateScript());  // phpcs:ignore WordPress.Security.EscapeOutput
    		}            
    		else
    		{
    			require_once dirname( __FILE__ ).'/js/fbuilder-loader-public.php';
    		}
    		exit;
    	}

        $this->check_reports();

        if ($this->get_param($this->prefix.'_captcha') == 'captcha' )
        {
            @include_once dirname( __FILE__ ) . '/captcha/captcha.php';
            exit;
        }
		
        if (
            isset( $_SERVER['REQUEST_METHOD'] ) &&
            'POST' === $_SERVER['REQUEST_METHOD'] &&
            ! empty( $_POST[ $this->prefix . '_blockmultiple' ] ) &&
            is_admin() &&
            ! wp_doing_ajax() &&
            is_user_logged_in()
        ) {
            $this->verify_nonce(
                isset( $_POST['anonce'] ) ? sanitize_text_field( wp_unslash( $_POST['anonce'] ) ) : '',
                'cpappb_actions_admin_block_times'
            );
            $this->block_multiple();
            return;
        }

        if ($this->get_param($this->prefix.'_csv1') && is_admin() && $this->check_current_user_access(intval($this->get_param("cal"))))
        {
            $this->export_csv();
            return;
        }

        if ($this->get_param($this->prefix.'_csv2') && is_admin() && $this->check_current_user_access(intval($this->get_param("cal"))))
        {
            $this->export_csv_schedule(array());
            return;
        }

        if (
            isset( $_SERVER['REQUEST_METHOD'] ) &&
            'POST' === $_SERVER['REQUEST_METHOD'] &&
            ! empty( $_POST[ $this->prefix . '_post_options' ] ) &&
            is_admin()
        ) {
            $target_form_id = isset( $_POST[ $this->prefix . '_id' ] ) ? intval( $_POST[ $this->prefix . '_id' ] ) : 0;

            // Reject if GET parameters attempt to specify a different form ID
            if ( isset( $_GET[ $this->prefix . '_id' ] ) && intval( $_GET[ $this->prefix . '_id' ] ) !== $target_form_id ) {
                wp_die( esc_html__( 'Invalid form target.', 'appointment-hour-booking' ), 400 );
            }
            if ( isset( $_GET['cal'] ) && $_GET['cal'] !== '' && intval( $_GET['cal'] ) !== $target_form_id ) {
                wp_die( esc_html__( 'Invalid form target.', 'appointment-hour-booking' ), 400 );
            }

            if ( $target_form_id > 0 && $this->check_current_user_access_settings( $target_form_id ) ) {
                $this->save_options();
                return;
            }

            wp_die( esc_html__( 'Direct access not allowed.', 'appointment-hour-booking' ), 403 );
        }

        if (!isset($_SERVER['REQUEST_METHOD']))
            return;

        if ( 'POST' == $_SERVER['REQUEST_METHOD'] && isset( $_POST['CP_AHB_post_edition'] ) && current_user_can('edit_pages') && is_admin() )
        {
            $this->save_edition();
            return;
        }

    	if ( 'POST' != $_SERVER['REQUEST_METHOD'] || ! isset( $_POST[$this->prefix.'_pform_process'] ) )
    	    if ( 'GET' != $_SERVER['REQUEST_METHOD'] || !isset( $_GET['hdcaptcha_'.$this->prefix.'_post'] ) )
    		    return;

        if ($this->get_param($this->prefix.'_id')) $this->item = intval($this->get_param($this->prefix.'_id'));

        $is_post_submission = ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST[$this->prefix.'_pform_process'] ) );
        $is_admin_booking   = false;

        if ( $is_post_submission )
        {
            if ( $this->item <= 0 ) {
                wp_die( esc_html__( 'Invalid booking form.', 'appointment-hour-booking' ), 400 );
            }

            if ( wp_doing_ajax() ) {
                wp_die( esc_html__( 'Direct access not allowed.', 'appointment-hour-booking' ), 403 );
            }

            if ( is_admin() ) {
                if ( ! $this->is_authorized_admin_booking( $this->item ) ) {
                    wp_die( esc_html__( 'Direct access not allowed.', 'appointment-hour-booking' ), 403 );
                }
                $admin_nonce = isset( $_POST['anonce_admin'] ) ? sanitize_text_field( wp_unslash( $_POST['anonce_admin'] ) ) : '';
                if ( ! wp_verify_nonce( $admin_nonce, 'cpappb_actions_admin_booking_' . intval( $this->item ) ) ) {
                    wp_die( esc_html__( 'Security check failed.', 'appointment-hour-booking' ), 403 );
                }
                $is_admin_booking = true;
            }
        }

        $sequence = '';
        if ( isset( $_GET['ps'] ) ) {
            $sequence = sanitize_key( $_GET['ps'] );
        } elseif ( isset( $_POST['cp_pform_psequence'] ) ) {
            $sequence = sanitize_key( $_POST['cp_pform_psequence'] );
        }

        $captcha_enabled    = ( ! $is_admin_booking && $this->get_option('cv_enable_captcha', CP_APPBOOK_DEFAULT_cv_enable_captcha) != 'false' && $this->get_option('cv_enable_captcha', CP_APPBOOK_DEFAULT_cv_enable_captcha) != false && function_exists('imagecreatetruecolor') );
        $cookieless_captcha = ( class_exists( 'CP_AppBooking_GDPR' ) && CP_AppBooking_GDPR::get_setting( 'captcha_cookieless', '1' ) === '1' );
        $use_cookieless     = ( $cookieless_captcha && isset( $_REQUEST['cpappb_ctoken'] ) );

        $captcha_valid = true;
        if ( $captcha_enabled ) {
            $submitted_code = strtolower( trim( (string) $this->get_param( 'hdcaptcha_' . $this->prefix . '_post' ) ) );

            if ( $use_cookieless ) {
                $ctoken        = isset( $_REQUEST['cpappb_ctoken'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['cpappb_ctoken'] ) ) : '';
                $captcha_valid = false;

                if ( $submitted_code !== '' && preg_match( '/^[a-f0-9]{16,32}$/', $ctoken ) ) {
                    $stored_hash = get_transient( 'ahb_cap_' . $ctoken );
                    if ( is_string( $stored_hash ) && $stored_hash !== '' && hash_equals( $stored_hash, wp_hash( $submitted_code ) ) ) {
                        $captcha_valid = true;
                    } else {
                        // Invalidate token immediately on failed guess to block brute-force attempts
                        delete_transient( 'ahb_cap_' . $ctoken );
                    }
                }
            } else {
                if ( function_exists( 'session_start' ) && session_status() === PHP_SESSION_NONE ) {
                    @session_start();
                }
                $session_code    = isset( $_SESSION['rand_code' . $sequence] ) ? strtolower( sanitize_text_field( (string) $_SESSION['rand_code' . $sequence] ) ) : '';
                $cookie_val      = isset( $_COOKIE['rand_code' . $sequence] ) ? sanitize_text_field( wp_unslash( $_COOKIE['rand_code' . $sequence] ) ) : '';
                $transient_code  = ( $cookie_val !== '' ) ? strtolower( (string) get_transient( 'ahb-captcha-' . sanitize_key( $cookie_val ) ) ) : '';

                $session_match   = ( $submitted_code !== '' && $session_code !== '' && hash_equals( $session_code, $submitted_code ) );
                $transient_match = ( $submitted_code !== '' && $transient_code !== '' && hash_equals( $transient_code, $submitted_code ) );

                $captcha_valid = ( $session_match || $transient_match );

                if ( ! $captcha_valid ) {
                    if ( isset( $_SESSION['rand_code' . $sequence] ) ) {
                        $_SESSION['rand_code' . $sequence] = '';
                    }
                    if ( $cookie_val !== '' ) {
                        delete_transient( 'ahb-captcha-' . sanitize_key( $cookie_val ) );
                    }
                }
            }
        }

        if ( ! apply_filters( 'cpappb_valid_submission', true ) || ! $captcha_valid ) {
            echo 'captchafailed';
            exit;
        }

    	// if this isn't the real post (it was the captcha verification) then echo ok and exit
        if ( ! $is_post_submission )
    	{
    	    echo 'ok';
            exit;
    	}

        $posted_items = array();
        foreach ($_POST as $item => $value)
            $posted_items[sanitize_key($item)] = $this->sanitize( is_array($value) ? $value : stripcslashes($value) );

        if (isset($_GET["blocktimes"]) && $is_admin_booking && current_user_can('edit_posts'))
            define('CPAPPHOURBK_BLOCK_TIMES_PROCESS', true);

        // get form info
        //---------------------------
        //require_once(ABSPATH . "wp-admin" . '/includes/file.php');
        $form_data = json_decode($this->cleanJSON($this->get_option('form_structure', CP_APPBOOK_DEFAULT_form_structure)));
        $fields = array();

        $validation_error = '';
        $apps = $this->extract_appointments( $form_data[0], $posted_items, $sequence, $is_admin_booking, $validation_error );
        if ( '' !== $validation_error ) {
            $error_code = 'slot_unavailable';
            if ( false !== stripos( $validation_error, 'Maximum number' ) ) {
                $error_code = 'max_apps';
            } elseif ( false !== stripos( $validation_error, 'Please select' ) ) {
                $error_code = 'slot_required';
            } elseif ( false !== stripos( $validation_error, 'Invalid' ) ) {
                $error_code = 'invalid_request';
            }

            $this->redirect_with_booking_error( $error_code, $validation_error, $posted_items, $sequence );
        }

        $honeypotcheck = sanitize_key(get_option('cp_cpappb_honeypot',''));
        if ($honeypotcheck != '' && (isset($_POST[$honeypotcheck]) && $_POST[$honeypotcheck] != ''))
    	{
    	    echo 'Blocked by anti-spam rule. Please contact our support service if you this this is an error.';
            exit;
    	}

        $price = $this->extract_total_price ($apps);
        $apptext = $this->get_appointments_text ($apps);
        $excluded_items = array();

        foreach ($form_data[0] as $item)
            if ($item->ftype != 'fapp' && !defined('CPAPPHOURBK_BLOCK_TIMES_PROCESS'))
            {
                if ($item->ftype == 'femail' && isset($posted_items[$item->name.$sequence]))
                    $posted_items[$item->name.$sequence] = sanitize_email($posted_items[$item->name.$sequence]);
                $fields[$item->name] = $item->title;
                if ($item->ftype == 'fPhone') // join fields for phone fields
                {
                    $posted_items[$item->name.$sequence] = '';
                    for($i=0; $i<=substr_count($item->dformat," "); $i++)
                    {
                        $posted_items[$item->name.$sequence] .= ($posted_items[$item->name.$sequence."_".$i]!=''?($i==0?'':'-').$posted_items[$item->name.$sequence."_".$i]:'');
                        unset($posted_items[$item->name.$sequence."_".$i]);
                    }
                }
            }
            else
            {
                $fields[$item->name] = $item->title;
                $posted_items[$item->name.$sequence] = $apptext;
                $excluded_items[] = $item->name;
            }



        // grab posted data
        //---------------------------
        $buffer = __('Appointments','appointment-hour-booking').":\n".$apptext."\n";

        $founddata = false;
        $params = array();
        $params["final_price"] = $price;
        $params["final_price_short"] = number_format($price,0);
        $params["request_timestamp"] = $this->format_date(gmdate("Y-m-d", current_time('timestamp'))). " ". (gmdate("H:i:s", current_time('timestamp')));
        $params["apps"] = $apps;
        foreach ($apps as $appitem)
        {
           $is_military_t = (!isset($appitem["military"]) || $appitem["military"] == 0 || $appitem["military"] == '');
           $params["app_service_".$appitem["id"]] = $appitem["service"];
           $params["app_status_".$appitem["id"]] = $appitem["cancelled"];
           $params["app_duration_".$appitem["id"]] = $appitem["duration"];
           $params["app_price_".$appitem["id"]] = $appitem["price"];
           $params["app_date_".$appitem["id"]] = $this->format_date($appitem["date"]);
           $params["app_slot_".$appitem["id"]] = $appitem["slot"];
           $slotpieces = explode("/",$appitem["slot"]);
           $params["app_starttime_".$appitem["id"]] = $this->format12hours(trim(@$slotpieces[0]), $is_military_t);
           $params["app_endtime_".$appitem["id"]] = $this->format12hours(trim(@$slotpieces[1]), $is_military_t);
           $params["app_quantity_".$appitem["id"]] = $appitem["quant"];
           $founddata = true;
        }

        $params["formid"] = $this->item;
        $params["formname"] = $this->get_option('form_name');
        $params["referrer"] = $posted_items["refpage".$sequence];
        foreach ($posted_items as $item => $value)
            if (isset($fields[str_replace($sequence,'',$item)]))
            {
                if (is_array($value))
                {
                    for ($iv=0; $iv<count($value); $iv++)
                        $value[$iv] = str_replace(CP_APPBOOK_REP_ARR, "@", $value[$iv]);
                }
                else
                    $value = str_replace(CP_APPBOOK_REP_ARR, "@", $value);
                if (!in_array(str_replace($sequence,'',$item), $excluded_items))
                    $buffer .= ($fields[str_replace($sequence,'',$item)]?$fields[str_replace($sequence,'',$item)] . ": ":""). (is_array($value)?($this->recursive_implode(", ",$value)):($value)) . "\n\n";
                $params[str_replace($sequence,'',$item)] = $value;
                $founddata = true;
            }

        $buffer_A = (defined('CPAPPHOURBK_BLOCK_TIMES_PROCESS')?__('BLOCKED BY ADMIN','appointment-hour-booking')."\n\n":'') . $buffer;

        if ($this->booking_form_nonce)
            $this->verify_nonce (isset($posted_items["anonce"]) ? $posted_items["anonce"] : '', 'cpappb_actions_bookingform');

        if ( $use_cookieless ) {
            $ctoken = isset( $_POST['cpappb_ctoken'] ) ? sanitize_text_field( wp_unslash( $_POST['cpappb_ctoken'] ) ) : '';
            if ( preg_match( '/^[a-f0-9]{16,32}$/', $ctoken ) ) {
                delete_transient( 'ahb_cap_' . $ctoken );
            }
        } else {
            if ( isset( $_SESSION['rand_code' . $sequence] ) ) {
                $_SESSION['rand_code' . $sequence] = '';
            }
            if ( ! empty( $_COOKIE['rand_code' . $sequence] ) ) {
                delete_transient( 'ahb-captcha-' . sanitize_key( wp_unslash( $_COOKIE['rand_code' . $sequence] ) ) );
                setCookie( 'rand_code' . $sequence, '', time() - 3600, "/" );
            }
        }
        
	    /**
	     * Action called before insert the data into database.
	     * To the function is passed an array with submitted data.
	     */
        do_action_ref_array( 'cpappb_process_data_before_insert', array( &$params ) );

        if (!$founddata)
        {
            echo 'Empty post! No data received.';
            exit;
        }

        // insert into database
        //---------------------------
        $current_user = wp_get_current_user();
        $params["username"] = $current_user->user_login;
        $this->add_field_verify($wpdb->prefix."cpappbk_messages", "whoadded");

        $to = $this->get_option('cu_user_email_field', CP_APPBOOK_DEFAULT_cu_user_email_field);
        $sanitized_email = sanitize_email( ( !empty($posted_items[$to.$sequence]) ? $posted_items[$to.$sequence] : '' ) );
        if (defined('CPAPPHOURBK_BLOCK_TIMES_PROCESS'))
            $sanitized_email = $this->blocked_by_admin_indicator;

        if ( ! $this->performAdvancedDoubleBookingVerification( $params, $sequence ) ) {
            $this->redirect_with_booking_error(
                'slot_taken',
                __( 'Selected time is no longer available. Please select another time.', 'appointment-hour-booking' ),
                $posted_items,
                $sequence
            );
        }

        $rows_affected = $wpdb->insert( $wpdb->prefix."cpappbk_messages", array( 'formid' => $this->item,
                                                                                    'time' => current_time('mysql'),
                                                                                    'ipaddr' => ( class_exists( 'CP_AppBooking_GDPR' )
                                                                                        ? CP_AppBooking_GDPR::get_processed_ip()
                                                                                        : ( get_option('cp_cpappb_storeip', CP_APPBOOK_DEFAULT_track_IP) ? sanitize_text_field($_SERVER['REMOTE_ADDR']) : '' ) ),
                                                                                    'notifyto' => $sanitized_email,
                                                                                    'posted_data' => serialize($params),
                                                                                    'data' =>$buffer_A,
                                                                                    'whoadded' => "".$current_user->ID
                                                                                   ) );
        if ( !$rows_affected )
        {
            echo 'Error saving data! Please try again.';
            exit;
        }

        // $myrows = $wpdb->get_results( "SELECT MAX(id) as max_id FROM ".$wpdb->prefix."cpappbk_messages" );
        $item_number = $wpdb->insert_id; // $myrows[0]->max_id;

	    // Call action for data processing
	    //---------------------------------
	    $params[ 'itemnumber' ] = $item_number;

	    /**
	     * Action called after inserted the data into database.
	     * To the function is passed an array with submitted data.
	     */
	    do_action_ref_array( 'cpappb_process_data', array(&$params) );

        $wpdb->update( $wpdb->prefix."cpappbk_messages",
                       array( 'posted_data' => serialize($params) ),
                       array ( 'id' => $item_number),
                       array( '%s' ),
	                   array( '%d' )
                       );

        $this->ready_to_go_reservation( $item_number, "" );
        $_SESSION[ 'cp_cff_form_data' ] = $item_number;

        if ($is_admin_booking)
            return;

        /**
		 * Filters applied to decide if the website should be redirected to the thank you page after submit the form,
		 * pass a boolean as parameter and returns a boolean
		 */
		$redirect = true;
        $redirect = apply_filters( 'cpappb_redirect', $redirect );

        if( $redirect )
        {
            header("Location: ". $this->replace_tags($this->translate_permalink($this->get_option('fp_return_page', CP_APPBOOK_DEFAULT_fp_return_page)), $params, true));
            exit();
        }
    }


    public function endSubmission() {
        echo 'Selected time is no longer available <a href="javascript:window.history.back();">please go back and select another time</a>.';
        exit;
    }


    public function performAdvancedDoubleBookingVerification( $params, $sequence = "_1", $is_double_check = false ) {
        global $wpdb;

        // If there are no appointments in the cart, it's valid
        if ( ! isset( $params["apps"] ) || ! is_array( $params["apps"] ) || empty( $params["apps"] ) ) {
            return true;
        }

        // 1. Parse and group submitted appointments using normalized HH:MM/HH:MM slots
        $requested_slots = array();
        $requested_dates = array();

        foreach ( $params["apps"] as $current_app ) {
            if ( ! isset( $current_app["date"], $current_app["slot"], $current_app["service"] ) ) {
                continue;
            }

            $allow_full_day = ( isset( $current_app["duration"] ) && intval( $current_app["duration"] ) === 1440 );
            $parsed         = $this->parse_and_normalize_slot( $current_app["slot"], $allow_full_day );
            if ( false === $parsed ) {
                return false;
            }

            $date  = $current_app["date"];
            $key   = $date . '|' . $parsed['slot'] . '|' . $current_app["service"];
            $quant = isset( $current_app["quant"] ) ? max( 1, intval( $current_app["quant"] ) ) : 1;

            $requested_dates[ $date ] = true;

            if ( ! isset( $requested_slots[ $key ] ) ) {
                $requested_slots[ $key ] = array(
                    'date'            => $date,
                    'slot'            => $parsed['slot'],
                    'start_min'       => $parsed['start_min'],
                    'end_min'         => $parsed['end_min'],
                    'service'         => $current_app["service"],
                    'field'           => isset( $current_app["field"] ) ? $current_app["field"] : '',
                    'serviceindex'    => isset( $current_app["serviceindex"] ) ? intval( $current_app["serviceindex"] ) : -1,
                    'requested_quant' => 0,
                );
            }
            $requested_slots[ $key ]['requested_quant'] += $quant;
        }

        if ( empty( $requested_slots ) ) {
            return true;
        }

        // 2. Fetch recent bookings exactly ONCE to prevent N+1 queries
        $latestitems = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, posted_data FROM " . $wpdb->prefix . "cpappbk_messages WHERE formid=%d ORDER BY ID DESC LIMIT 2000",
                $this->item
            )
        );

        // 3. Tally overlapping existing bookings (normalized) and admin blocks in memory
        $already_booked = array();
        $admin_blocked  = array();

        foreach ( $latestitems as $item ) {
            // If verifying post-insert, skip the row we just inserted so we don't double-count it
            if ( $is_double_check && intval( $item->id ) === intval( $is_double_check ) ) {
                continue;
            }

            $latestdata = unserialize( $item->posted_data );
            if ( ! isset( $latestdata["apps"] ) || ! is_array( $latestdata["apps"] ) ) {
                continue;
            }

            // Check if the overall submission is locked (e.g., pending payment checkout)
            $has_lock = isset( $latestdata["lock"] );

            foreach ( $latestdata["apps"] as $app ) {
                $status      = isset( $app["cancelled"] ) ? $app["cancelled"] : '';
                $is_occupied = $has_lock || $status === '' || $status === 'Pending' || $status === 'Attended';

                if ( ! $is_occupied || ! isset( $app["date"], $app["slot"] ) || ! isset( $requested_dates[ $app["date"] ] ) ) {
                    continue;
                }

                $allow_full_day = ( isset( $app["duration"] ) && intval( $app["duration"] ) === 1440 );
                $existing       = $this->parse_and_normalize_slot( $app["slot"], $allow_full_day );
                if ( false === $existing ) {
                    continue;
                }

                $is_all_services_block = ( isset( $app["serviceindex"] ) && intval( $app["serviceindex"] ) === -1 );
                $existing_quant        = isset( $app["quant"] ) ? max( 1, intval( $app["quant"] ) ) : 1;

                foreach ( $requested_slots as $req_key => $req ) {
                    if ( $app["date"] !== $req['date'] ) {
                        continue;
                    }
                    if ( ! ( $existing['start_min'] < $req['end_min'] && $existing['end_min'] > $req['start_min'] ) ) {
                        continue;
                    }

                    if ( $is_all_services_block ) {
                        $admin_blocked[ $req_key ] = true;
                        continue;
                    }

                    if ( isset( $app["service"] ) && $app["service"] === $req['service'] ) {
                        if ( ! isset( $already_booked[ $req_key ] ) ) {
                            $already_booked[ $req_key ] = 0;
                        }
                        $already_booked[ $req_key ] += $existing_quant;
                    }
                }
            }
        }

        // 4. Get form configuration for capacities
        $form_data = json_decode( $this->cleanJSON( $this->get_option( 'form_structure', CP_APPBOOK_DEFAULT_form_structure ) ) );

        // 5. Verify every requested slot against admin blocks and its capacity
        foreach ( $requested_slots as $key => $slot_data ) {
            if ( ! empty( $admin_blocked[ $key ] ) ) {
                if ( $is_double_check ) {
                    $wpdb->query( $wpdb->prepare( "DELETE FROM " . $wpdb->prefix . "cpappbk_messages WHERE id=%d", $is_double_check ) );
                }
                return false;
            }

            $capacity = 0;

            if ( is_array( $form_data ) && isset( $form_data[0] ) ) {
                foreach ( $form_data[0] as $field ) {
                    if ( isset( $field->name ) && $field->name === $slot_data['field'] && isset( $field->services[ $slot_data['serviceindex'] ] ) ) {
                        $capacity = intval( $field->services[ $slot_data['serviceindex'] ]->capacity ?? 1 );
                        break;
                    }
                }
            }
            if ( $capacity <= 0 ) {
                $capacity = 1;
            }

            $current_booked = isset( $already_booked[ $key ] ) ? $already_booked[ $key ] : 0;

            if ( ( $current_booked + $slot_data['requested_quant'] ) > $capacity ) {
                if ( $is_double_check ) {
                    $wpdb->query( $wpdb->prepare( "DELETE FROM " . $wpdb->prefix . "cpappbk_messages WHERE id=%d", $is_double_check ) );
                }
                return false;
            }
        }

        return true;
    }


    private function countBookingsFor( $date, $slot, $service ) {
        global $wpdb;
        $count = 0;

        $target_parsed = $this->parse_and_normalize_slot( $slot, true );
        $target_slot   = ( false !== $target_parsed ) ? $target_parsed['slot'] : trim( (string) $slot );

        // verification for the latest 1000 submissions
        $like_date = '%' . $wpdb->esc_like( $date ) . '%';

        $latestitems = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}cpappbk_messages WHERE formid = %d AND posted_data LIKE %s ORDER BY ID DESC LIMIT 0, 1000",
                $this->item,
                $like_date
            )
        );

        foreach ( $latestitems as $item ) {
            $latestdata = unserialize( $item->posted_data );
            if ( ! isset( $latestdata["apps"] ) || ! is_array( $latestdata["apps"] ) ) {
                continue;
            }

            foreach ( $latestdata["apps"] as $app ) {
                $allow_full_day = ( isset( $app["duration"] ) && intval( $app["duration"] ) === 1440 );
                $app_parsed     = isset( $app["slot"] ) ? $this->parse_and_normalize_slot( $app["slot"], $allow_full_day ) : false;
                $app_slot       = ( false !== $app_parsed ) ? $app_parsed['slot'] : ( isset( $app["slot"] ) ? $app["slot"] : '' );

                if ( isset( $app["date"], $app["service"] ) &&
                    $app["date"] == $date &&
                    $app_slot == $target_slot &&
                    $app["service"] == $service &&
                    ( ! isset( $app["cancelled"] ) || $app["cancelled"] == '' || $app["cancelled"] == 'Pending' || $app["cancelled"] == 'Attended' )
                ) {
                    $quant  = isset( $app["quant"] ) ? max( 1, intval( $app["quant"] ) ) : 1;
                    $count += $quant;
                }
            }
        }
        return $count;
    }


    public function replace_tags ( $message, $params, $urlencode = false, $slotindex = '', $strongs = false ) {
        if ($slotindex !== '' && isset($params["apps"][$slotindex]))
        {
            $slotindex++;
            $params["app_service"] = $params["app_service_".$slotindex];
            $params["app_status"] = $params["app_status_".$slotindex];
            $params["app_duration"] = $params["app_duration_".$slotindex];
            $params["app_date"] = $params["app_date_".$slotindex];
            $params["app_slot"] = $params["app_slot_".$slotindex];
            $params["app_starttime"] = $params["app_starttime_".$slotindex];
            $params["app_endtime"] = $params["app_endtime_".$slotindex];
            $params["app_quantity"] = $params["app_quantity_".$slotindex];
        }

        foreach ($params as $item => $value)
        {
            if ($urlencode)
                $value = urlencode( (is_array($value)?'':$value) );
            $value = (is_array($value)?($this->recursive_implode(", ",$value)):($value));
            if ($strongs) $value = esc_html($value);
            $message = @str_replace('<'.'%'.$item.'%'.'>', $value, $message);
            $message = @str_replace('%'.$item.'%', $value, $message);
        }

        for ($i=0;$i<500;$i++)
        {
            $message = str_replace('<'.'%fieldname'.$i.'%'.'>',"",$message);
            $message = str_replace('%fieldname'.$i.'%',"",$message);
            $message = str_replace('<'.'%fieldname'.$i.'_block%'.'>',"",$message);
            $message = str_replace('%fieldname'.$i.'_endblock%',"",$message);
            $message = str_replace('%app_date_'.$i.'%',"",$message);
            $message = str_replace('%app_slot_'.$i.'%',"",$message);
            $message = str_replace('%app_starttime_'.$i.'%',"",$message);
            $message = str_replace('%app_endtime_'.$i.'%',"",$message);
            $message = str_replace('%app_service_'.$i.'%',"",$message);
            $message = str_replace('%app_status_'.$i.'%',"",$message);
            $message = str_replace('%app_duration_'.$i.'%',"",$message);
            $message = str_replace('%app_price_'.$i.'%',"",$message);
            $message = str_replace('%app_quantity_'.$i.'%',"",$message);
        }

        // Remove empty blocks
	    while( preg_match( "/%\s*(.+)_block\s*%/", $message, $matches ) )
	    {
	    	if( empty( $params[ ''.$matches[ 1 ] ] ) )
	    	{
	    		$from = strpos( $message, $matches[ 0 ] );
	    		if( preg_match( "/%\s*(".$matches[ 1 ].")_endblock\s*%/", $message, $matches_end ) )
	    		{
	    			$lenght = strpos( $message, $matches_end[ 0 ] ) + strlen( $matches_end[ 0 ] ) - $from;
	    		}
	    		else
	    		{
	    			$lenght = strlen( $matches[ 0 ] );
	    		}
	    		$message = substr_replace( $message, '', $from, $lenght );
	    	}
	    	else
	    	{
	    		$message = preg_replace( array( "/%\s*".$matches[ 1 ]."_block\s*%/", "/%\s*".$matches[ 1 ]."_endblock\s*%/"), "", $message );
	    	}
	    }

        $message = str_replace('<'.'%email'.'%'.'>',"",$message);
        $message = str_replace('%email'.'%',"",$message);
        $message = str_replace('%username'.'%',"",$message);
        return $message;
    }


    private function parse_and_normalize_slot( $raw_slot, $allow_full_day = false ) {
        $raw_slot = trim( (string) $raw_slot );
        if ( ! preg_match( '/^(\d{1,2}):(\d{2})\/(\d{1,2}):(\d{2})$/', $raw_slot, $m ) ) {
            return false;
        }

        $h1 = intval( $m[1] );
        $m1 = intval( $m[2] );
        $h2 = intval( $m[3] );
        $m2 = intval( $m[4] );

        if ( $h1 < 0 || $h1 > 23 || $m1 < 0 || $m1 > 59 ) {
            return false;
        }
        if ( $h2 < 0 || $h2 > 24 || $m2 < 0 || $m2 > 59 || ( 24 === $h2 && $m2 > 0 ) ) {
            return false;
        }

        $start_min = ( $h1 * 60 ) + $m1;
        $end_min   = ( $h2 * 60 ) + $m2;

        if ( 0 === $end_min && $start_min > 0 ) {
            $h2      = 24;
            $end_min = 1440;
        } elseif ( $end_min === $start_min ) {
            if ( ! $allow_full_day ) {
                return false;
            }
            $end_min = $start_min + 1440;
        } elseif ( $end_min < $start_min ) {
            return false;
        }

        return array(
            'h1'        => $h1,
            'm1'        => $m1,
            'h2'        => $h2,
            'm2'        => $m2,
            'start_min' => $start_min,
            'end_min'   => $end_min,
            'slot'      => sprintf( '%02d:%02d/%02d:%02d', $h1, $m1, $h2, $m2 ),
        );
    }


    private function parse_datepicker_date_string( $date_str, $date_format ) {
        $date_str = trim( (string) $date_str );
        if ( '' === $date_str ) {
            return false;
        }

        if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date_str, $m ) ) {
            return checkdate( intval( $m[2] ), intval( $m[3] ), intval( $m[1] ) ) ? $date_str : false;
        }

        $php_format = str_replace(
            array( 'dd', 'mm', 'yy', 'd', 'm', 'y' ),
            array( 'd', 'm', 'Y', 'j', 'n', 'y' ),
            (string) $date_format
        );
        $dt = DateTime::createFromFormat( '!' . $php_format, $date_str, new DateTimeZone( 'UTC' ) );
        if ( $dt && $dt->format( $php_format ) === $date_str ) {
            return $dt->format( 'Y-m-d' );
        }

        return false;
    }


    private function parse_datepicker_bound( $spec, $date_format, $now_ts ) {
        $spec = trim( (string) $spec );
        if ( '' === $spec ) {
            return null;
        }

        $today_ts = strtotime( gmdate( 'Y-m-d', $now_ts ) . ' 00:00:00 UTC' );

        if ( preg_match( '/^[+-]?\d+$/', $spec ) ) {
            $days = intval( $spec );
            return array(
                'type' => 'date',
                'date' => gmdate( 'Y-m-d', $today_ts + ( $days * 86400 ) ),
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
                $unit_map = array(
                    'd' => 'days',
                    'w' => 'weeks',
                    'm' => 'months',
                    'y' => 'years',
                );
                foreach ( $matches as $part ) {
                    $val  = intval( $part[1] );
                    $unit = $unit_map[ strtolower( $part[2] ) ];
                    $dt->modify( ( $val >= 0 ? '+' : '' ) . $val . ' ' . $unit );
                }
                return array(
                    'type' => 'date',
                    'date' => $dt->format( 'Y-m-d' ),
                );
            }
        }

        $fixed = $this->parse_datepicker_date_string( $spec, $date_format );
        if ( false !== $fixed ) {
            return array(
                'type' => 'date',
                'date' => $fixed,
            );
        }

        return null;
    }


    private function is_date_in_invalid_dates( $date, $invalid_dates_str, $date_format ) {
        $invalid_dates_str = trim( (string) $invalid_dates_str );
        if ( '' === $invalid_dates_str ) {
            return false;
        }

        $entries = explode( ',', $invalid_dates_str );
        foreach ( $entries as $entry ) {
            $entry = trim( $entry );
            if ( '' === $entry ) {
                continue;
            }
            if ( strpos( $entry, '-' ) !== false && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $entry ) ) {
                $parts = explode( '-', $entry, 2 );
                $d1    = $this->parse_datepicker_date_string( $parts[0], $date_format );
                $d2    = $this->parse_datepicker_date_string( $parts[1], $date_format );
                if ( $d1 && $d2 && $date >= $d1 && $date <= $d2 ) {
                    return true;
                }
            } else {
                $d = $this->parse_datepicker_date_string( $entry, $date_format );
                if ( $d && $date === $d ) {
                    return true;
                }
            }
        }

        return false;
    }


    private function validate_appointment_against_field( $field, $service_index, $date, $parsed_slot ) {
        if ( ! isset( $field->services[ $service_index ] ) ) {
            return false;
        }

        $service  = $field->services[ $service_index ];
        $duration = isset( $service->duration ) ? intval( $service->duration ) : 0;
        if ( $duration <= 0 ) {
            return false;
        }

        // 1. Verify exact service duration
        if ( ( $parsed_slot['end_min'] - $parsed_slot['start_min'] ) !== $duration ) {
            return false;
        }

        // 2. Verify minDate / maxDate in WordPress local timezone
        $now_ts        = current_time( 'timestamp' );
        $date_format   = ! empty( $field->dateFormat ) ? $field->dateFormat : $this->get_option( 'date_format', 'mm/dd/yy' );
        $slot_start_ts = strtotime( $date . ' ' . sprintf( '%02d:%02d:00', $parsed_slot['h1'], $parsed_slot['m1'] ) . ' UTC' );

        $min_bound = $this->parse_datepicker_bound( isset( $field->minDate ) ? $field->minDate : '', $date_format, $now_ts );
        if ( is_array( $min_bound ) ) {
            if ( 'date' === $min_bound['type'] && $date < $min_bound['date'] ) {
                return false;
            }
            if ( 'timestamp' === $min_bound['type'] && $slot_start_ts < $min_bound['ts'] ) {
                return false;
            }
        }

        $max_bound = $this->parse_datepicker_bound( isset( $field->maxDate ) ? $field->maxDate : '', $date_format, $now_ts );
        if ( is_array( $max_bound ) ) {
            if ( 'date' === $max_bound['type'] && $date > $max_bound['date'] ) {
                return false;
            }
            if ( 'timestamp' === $max_bound['type'] && $slot_start_ts > $max_bound['ts'] ) {
                return false;
            }
        }

        // 3. Verify invalidDates
        if ( ! empty( $field->invalidDates ) && $this->is_date_in_invalid_dates( $date, $field->invalidDates, $date_format ) ) {
            return false;
        }

        // 4. Resolve open hours rules (special date > weekday > all)
        $dow      = intval( gmdate( 'w', strtotime( $date . ' 00:00:00 UTC' ) ) );
        $oh_index = isset( $service->ohindex ) ? intval( $service->ohindex ) : 0;
        $oh_rules = array();

        if ( isset( $field->allOH[ $oh_index ]->openhours ) && is_array( $field->allOH[ $oh_index ]->openhours ) ) {
            $oh_rules = $field->allOH[ $oh_index ]->openhours;
        } elseif ( isset( $field->openhours[0]->openhours ) && is_array( $field->openhours[0]->openhours ) ) {
            $oh_rules = $field->openhours[0]->openhours;
        } elseif ( isset( $field->openhours ) && is_array( $field->openhours ) ) {
            $oh_rules = $field->openhours;
        }

        $special_rules = array();
        $weekday_rules = array();
        $all_rules     = array();

        foreach ( $oh_rules as $rule ) {
            $type = isset( $rule->type ) ? (string) $rule->type : '';
            if ( 'special' === $type && isset( $rule->d ) && $rule->d === $date ) {
                $special_rules[] = $rule;
            } elseif ( $type === 'd' . $dow ) {
                $weekday_rules[] = $rule;
            } elseif ( 'all' === $type ) {
                $all_rules[] = $rule;
            }
        }

        if ( ! empty( $special_rules ) ) {
            $active_rules = $special_rules;
        } else {
            if ( isset( $field->working_dates ) && is_array( $field->working_dates ) && empty( $field->working_dates[ $dow ] ) ) {
                return false;
            }
            $active_rules = ! empty( $weekday_rules ) ? $weekday_rules : $all_rules;
        }

        if ( empty( $active_rules ) ) {
            return false;
        }

        // 5. Resolve slot step:
        // bSlotsCheckbox === true means "use service duration as step";
        // bSlotsCheckbox === false means "use custom bSlots interval".
        $pb = isset( $service->pb ) ? max( 0, intval( $service->pb ) ) : 0;
        $pa = isset( $service->pa ) ? max( 0, intval( $service->pa ) ) : 0;

        $use_duration_step = true;
        $custom_step       = 0;

        if ( isset( $service->bSlotsCheckbox ) ) {
            $use_duration_step = filter_var( $service->bSlotsCheckbox, FILTER_VALIDATE_BOOLEAN );
            if ( ! empty( $service->bSlots ) && intval( $service->bSlots ) > 0 ) {
                $custom_step = intval( $service->bSlots );
            }
        } elseif ( isset( $field->bSlotsCheckbox ) ) {
            $use_duration_step = filter_var( $field->bSlotsCheckbox, FILTER_VALIDATE_BOOLEAN );
            if ( ! empty( $field->bSlots ) && intval( $field->bSlots ) > 0 ) {
                $custom_step = intval( $field->bSlots );
            }
        }

        if ( ! $use_duration_step && $custom_step > 0 ) {
            $step = $custom_step;
        } else {
            $step = $duration + $pb + $pa;
        }

        // 6. Build and sort open windows for the day (handles multiple/unordered ranges per weekday)
        $windows = array();
        foreach ( $active_rules as $rule ) {
            $oh_start = ( intval( $rule->h1 ?? 0 ) * 60 ) + intval( $rule->m1 ?? 0 );
            $oh_end   = ( intval( $rule->h2 ?? 0 ) * 60 ) + intval( $rule->m2 ?? 0 );

            if ( 0 === $oh_end ) {
                $oh_end = 1440;
            }

            if ( $oh_end <= $oh_start ) {
                continue;
            }

            $windows[] = array(
                'start' => $oh_start,
                'end'   => $oh_end,
            );
        }

        if ( empty( $windows ) ) {
            return false;
        }

        usort(
            $windows,
            function ( $a, $b ) {
                if ( $a['start'] === $b['start'] ) {
                    return $a['end'] - $b['end'];
                }
                return $a['start'] - $b['start'];
            }
        );

        // Also include merged adjacent/overlapping windows for the same day
        $candidate_windows = $windows;
        $merged_windows    = array();
        foreach ( $windows as $win ) {
            if ( empty( $merged_windows ) ) {
                $merged_windows[] = $win;
            } else {
                $last_idx = count( $merged_windows ) - 1;
                if ( $win['start'] <= $merged_windows[ $last_idx ]['end'] ) {
                    if ( $win['end'] > $merged_windows[ $last_idx ]['end'] ) {
                        $merged_windows[ $last_idx ]['end'] = $win['end'];
                    }
                } else {
                    $merged_windows[] = $win;
                }
            }
        }
        foreach ( $merged_windows as $mwin ) {
            $candidate_windows[] = $mwin;
        }

        // 7. Check slot falls inside an open window and aligns to the configured slot step
        foreach ( $candidate_windows as $win ) {
            $oh_start = $win['start'];
            $oh_end   = $win['end'];

            if ( $parsed_slot['start_min'] >= $oh_start && $parsed_slot['end_min'] <= $oh_end ) {
                $aligned_padded = ( $parsed_slot['start_min'] >= ( $oh_start + $pb ) &&
                                    ( $parsed_slot['end_min'] + $pa ) <= $oh_end &&
                                    $step > 0 &&
                                    ( ( $parsed_slot['start_min'] - ( $oh_start + $pb ) ) % $step ) === 0 );
                $aligned_raw    = ( $pb > 0 &&
                                    $step > 0 &&
                                    ( ( $parsed_slot['start_min'] - $oh_start ) % $step ) === 0 );

                if ( $aligned_padded || $aligned_raw ) {
                    return true;
                }
            }
        }

        return false;
    }
    
    private function redirect_with_booking_error( $error_code, $fallback_message, $posted_items = array(), $sequence = '' ) {
        $raw_ref = '';
        if ( '' !== $sequence && ! empty( $posted_items[ 'refpage' . $sequence ] ) ) {
            $raw_ref = $posted_items[ 'refpage' . $sequence ];
        } elseif ( wp_get_referer() ) {
            $raw_ref = wp_get_referer();
        }

        // Only allow redirects back to the same site (prevents open redirects)
        $safe_url = wp_validate_redirect( esc_url_raw( $raw_ref ), '' );

        if ( '' !== $safe_url ) {
            $safe_url = remove_query_arg( array( 'ahb_err', 'ahb_form' ), $safe_url );
            $safe_url = add_query_arg(
                array(
                    'ahb_err'  => sanitize_key( $error_code ),
                    'ahb_form' => intval( $this->item ),
                ),
                $safe_url
            );
            wp_safe_redirect( $safe_url );
            exit;
        }

        // Fallback for direct/non-browser POSTs without a valid local referer
        wp_die(
            esc_html( $fallback_message ),
            esc_html__( 'Invalid Booking Request', 'appointment-hour-booking' ),
            array(
                'response'  => 400,
                'back_link' => true,
            )
        );
    }

    private function get_booking_error_message( $error_code ) {
        $messages = array(
            'slot_unavailable' => __( 'Selected date or time slot is not available. Please select a different slot.', 'appointment-hour-booking' ),
            'slot_taken'       => __( 'Selected time is no longer available. Please select another time.', 'appointment-hour-booking' ),
            'slot_required'    => __( 'Please select a valid appointment date and time slot.', 'appointment-hour-booking' ),
            'max_apps'         => __( 'Maximum number of appointments exceeded.', 'appointment-hour-booking' ),
            'invalid_request'  => __( 'Invalid booking selection. Please select your date and time slot again.', 'appointment-hour-booking' ),
        );

        return isset( $messages[ $error_code ] ) ? $messages[ $error_code ] : '';
    }   

    public function extract_appointments( $form, $data, $sequence, $is_admin_booking = false, &$validation_error = '' ) {
        $apps  = array();
        $subid = 0;

        if ( $is_admin_booking || defined( 'CPAPPHOURBK_BLOCK_TIMES_PROCESS' ) ) {
            $allowed_statuses = array_merge( array( '' ), $this->paid_statuses );
            if ( $is_admin_booking && isset( $_POST["statusbox"] ) ) {
                $requested_status = sanitize_text_field( wp_unslash( $_POST["statusbox"] ) );
                $status           = in_array( $requested_status, $allowed_statuses, true )
                    ? $requested_status
                    : $this->get_option( 'defaultpaidstatus', '' );
            } else {
                $status = $this->get_option( 'defaultpaidstatus', '' );
            }
        } else {
            $status = $this->get_option( 'defaultstatus', '' );
        }

        if ( defined( 'CPAPPHOURBK_BLOCK_TIMES_PROCESS' ) ) {
            $status = '';
        }

        foreach ( $form as $field ) {
            if ( 'fapp' !== $field->ftype ) {
                continue;
            }

            $raw_field_value = isset( $data[ $field->name . $sequence ] ) ? trim( (string) $data[ $field->name . $sequence ] ) : '';
            if ( '' === $raw_field_value ) {
                if ( ! $is_admin_booking && ! empty( $field->required ) ) {
                    $validation_error = __( 'Please select a valid appointment date and time slot.', 'appointment-hour-booking' );
                    return array();
                }
                continue;
            }

            $apps_text   = array_filter( array_map( 'trim', explode( ';', $raw_field_value ) ), 'strlen' );
            $field_count = 0;
            $max_apps    = isset( $field->maxNumberOfApp ) ? intval( $field->maxNumberOfApp ) : 0;

            foreach ( $apps_text as $app_item_text ) {
                $item_split = preg_split( '/\s+/', $app_item_text );
                if ( count( $item_split ) < 3 ) {
                    $validation_error = __( 'Invalid appointment format.', 'appointment-hour-booking' );
                    return array();
                }

                $raw_date      = $item_split[0];
                $raw_slot      = $item_split[1];
                $service_index = intval( $item_split[2] );

                if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $raw_date, $dm ) ||
                     ! checkdate( intval( $dm[2] ), intval( $dm[3] ), intval( $dm[1] ) ) ) {
                    $validation_error = __( 'Invalid appointment date.', 'appointment-hour-booking' );
                    return array();
                }
                $normalized_date = sprintf( '%04d-%02d-%02d', intval( $dm[1] ), intval( $dm[2] ), intval( $dm[3] ) );

                if ( ! isset( $field->services[ $service_index ] ) ) {
                    $validation_error = __( 'Invalid appointment service.', 'appointment-hour-booking' );
                    return array();
                }

                $service        = $field->services[ $service_index ];
                $allow_full_day = ( isset( $service->duration ) && intval( $service->duration ) === 1440 );
                $parsed_slot    = $this->parse_and_normalize_slot( $raw_slot, $allow_full_day );
                if ( false === $parsed_slot ) {
                    $validation_error = __( 'Invalid appointment time slot.', 'appointment-hour-booking' );
                    return array();
                }

                if ( ! $is_admin_booking && ! defined( 'CPAPPHOURBK_BLOCK_TIMES_PROCESS' ) ) {
                    if ( ! $this->validate_appointment_against_field( $field, $service_index, $normalized_date, $parsed_slot ) ) {
                        $validation_error = __( 'Selected date or time slot is not available.', 'appointment-hour-booking' );
                        return array();
                    }
                }

                $service_capacity = max( 1, intval( $service->capacity ?? 1 ) );
                $quant            = min( intval( $item_split[3] ?? 1 ), $service_capacity );
                if ( $quant <= 0 ) {
                    $quant = 1;
                }

                $field_count++;
                if ( ! $is_admin_booking && $max_apps > 0 && $field_count > $max_apps ) {
                    $validation_error = __( 'Maximum number of appointments exceeded.', 'appointment-hour-booking' );
                    return array();
                }

                $subid++;
                $apps[] = array(
                    'id'           => $subid,
                    'cancelled'    => $status,
                    'serviceindex' => $service_index,
                    'service'      => $service->name,
                    'duration'     => $service->duration,
                    'price'        => floatval( $service->price ) * $quant,
                    'date'         => $normalized_date,
                    'slot'         => $parsed_slot['slot'],
                    'military'     => ( ! empty( $field->militaryTime ) ? $field->militaryTime : 0 ),
                    'field'        => $field->name,
                    'quant'        => $quant,
                    'sid'          => ( isset( $service->idx ) ? $service->idx : '' ),  // service ID
                );
            }
        }

        return $apps;
    }


    function extract_total_price( $apps ) {
        $price = 0;
        foreach( $apps as $app )
            $price += floatval( $app["price"] );
        return number_format( $price, 2, '.', '' );
    }

    function get_appointments_text( $apps ) {
        $option = $this->get_option('display_emails_endtime', '');
        $text = '';
        foreach($apps as $app)
        {
            $slot = $app["slot"];
            if ($option != '')
                $slot = substr ($slot, 0, strpos($slot,"/"));
            $slot = str_replace("/","-",$app["slot"]);
            if (!isset($app["military"]) || $app["military"] == 0 || $app["military"] == '')
            {
                $times = explode("-",$slot);
                $times[0] = explode(":",$times[0]);
                $times[1] = explode(":",$times[1]);
                if ($option != '')
                    $slot = ($times[0][0]>12?$times[0][0]-12:$times[0][0]).":".$times[0][1].' '.($times[0][0]>=12?'PM':'AM');
                else
                    $slot = ($times[0][0]>12?$times[0][0]-12:$times[0][0]).":".$times[0][1].' '.($times[0][0]>=12?'PM':'AM') ." - ".
                            ($times[1][0]>12?$times[1][0]-12:$times[1][0]).":".$times[1][1].' '.($times[1][0]>=12?'PM':'AM');

            }
            $text .= " - ".$this->format_date($app["date"])." ".$slot.(isset($app["quant"]) && $app["quant"]>1?' ('.$app["quant"].')':'')." (".$app["service"].")\n";
        }
        return $text;
    }


    function format12hours( $time, $is_non_military ) {
        if ($is_non_military)
        {
            $times = explode(":",$time);
            $time = ($times[0]>12?$times[0]-12:$times[0]).":".$times[1].' '.($times[0]>=12?'PM':'AM');
        }
        return $time;
    }


    function format_date( $date ) {
        $format = $this->get_option( 'date_format', 'mm/dd/yy' );
        if (!$format) $format = 'mm/dd/yy';
        $format = str_replace( 'mm', 'm', $format );
        $format = str_replace( 'dd', 'd', $format );
        $format = str_replace( 'yy', 'Y', $format );
        $format = str_replace( 'DD', 'K', $format );
        $format = str_replace( 'MM', 'Q', $format );

        $dconv = gmdate( $format, strtotime($date) );

        $dconv = str_replace( 'K', ucfirst ( __( gmdate( 'l', strtotime( $date ) ) ,'appointment-hour-booking') ), $dconv );
        $dconv = str_replace( 'Q', ucfirst ( __( gmdate( 'F', strtotime( $date ) ) ,'appointment-hour-booking') ), $dconv );

        return $dconv;
    }

    function ready_to_go_reservation( $itemnumber, $payer_email = "", $resendonly = false ) {

        global $wpdb;

        $myrows = $wpdb->get_results( $wpdb->prepare("SELECT * FROM ".$wpdb->prefix."cpappbk_messages WHERE id=%d", $itemnumber) ); 
        $params = unserialize($myrows[0]->posted_data);
        $mycalendarrows = $wpdb->get_results( $wpdb->prepare('SELECT * FROM '.$wpdb->prefix.'cpappbk_forms WHERE `id`=%d', $myrows[0]->formid) ); 

        $this->item = intval($myrows[0]->formid);

        $buffer_A = $myrows[0]->data;
        $buffer = $buffer_A;

        if ('true' == $this->get_option('fp_inc_additional_info', CP_APPBOOK_DEFAULT_fp_inc_additional_info))
        {
            $buffer .="ADDITIONAL INFORMATION\n"
                  ."*********************************\n";

            $basic_data = '';
            if ( ! empty( $myrows[0]->ipaddr ) ) {
                $basic_data .= "IP: " . $myrows[0]->ipaddr . "\n";
            }
            $basic_data .= "Server Time: " . gmdate("Y-m-d H:i:s", current_time('timestamp')) . "\n";

		    /**
		     *	Includes additional information to the email's message,
		     *  are passed two parameters: the basic information, and the IP address
		     */
		    $basic_data = apply_filters( 'cpappb_additional_information',  $basic_data, $myrows[0]->ipaddr );
		    $params["additional"] = $basic_data;
            $params["server_time"] = gmdate("Y-m-d H:i:s", current_time('timestamp'));
		    $buffer .= $basic_data;
        }

        // 1- Send email
        //---------------------------
        $attachments = array();

        $message = str_replace('<'.'%', '%', __($this->get_option('fp_message', CP_APPBOOK_DEFAULT_fp_message) , 'appointment-hour-booking'));
        $message = str_replace('%'.'>', '%', $message);
        $subject = str_replace('<'.'%', '%', __($this->get_option('fp_subject', CP_APPBOOK_DEFAULT_fp_subject) , 'appointment-hour-booking'));
        $subject = str_replace('%'.'>', '%', $subject);

        if ('html' == $this->get_option('fp_emailformat', CP_APPBOOK_DEFAULT_email_format))
            $message = str_replace('%INFO%',str_replace("\n","<br />",str_replace('<','&lt;',$buffer)),$message);
        else
            $message = str_replace('%INFO%',$buffer,$message);
        $subject = $this->get_option('fp_subject', CP_APPBOOK_DEFAULT_fp_subject);


        // if authorized admin booking and not required emails end function here
        if ($this->is_authorized_admin_booking($this->item) && !isset($_POST["sendemails_admin"]) && !$resendonly)
            return;
        
        /**
		 *	Attach or modify attached files,
		 *  Example for adding ical or PDF attachments
		 */
		$attachments = apply_filters( 'cpappb_email_attachments',  $attachments, $params, $this->item);

        $params["apps"] = $this->get_appointments_text($params["apps"]);
        foreach ($params as $item => $value)
        {
            $message = str_replace('%'.$item.'%',(is_array($value)?($this->recursive_implode(", ",$value)):($value)),$message);
            $subject = str_replace('%'.$item.'%',(is_array($value)?($this->recursive_implode(", ",$value)):($value)),$subject);
            if (strpos($item,"_link"))
            {
                foreach ($value as $filevalue)
                    $attachments[] = $filevalue;
            }
        }

        $message = str_replace('%itemnumber%',$itemnumber,$message);
        $subject = str_replace('%itemnumber%',$itemnumber,$subject);

        $from = $this->get_option('fp_from_email', (defined('CP_APPBOOK_DEFAULT_fp_from_email')?CP_APPBOOK_DEFAULT_fp_from_email:''));
        $from_name = $this->get_option('fp_from_name', '');
        $to = explode(",",$this->get_option('fp_destination_emails', (defined('CP_APPBOOK_DEFAULT_fp_destination_emails')?CP_APPBOOK_DEFAULT_fp_destination_emails:'')));
        
        
        $is_html_admin = ('html' == $this->get_option('fp_emailformat', (defined('CP_APPBOOK_DEFAULT_email_format')?CP_APPBOOK_DEFAULT_email_format:'text')));
        $html_filter = function() { return 'text/html'; };
        if ( $is_html_admin ) { add_filter( 'wp_mail_content_type', $html_filter ); }

        $replyto = sanitize_email($myrows[0]->notifyto);
        if ($this->get_option('fp_emailfrommethod', "fixed") == "customer")
            $from_1 = $replyto;
        else
            $from_1 = $from;

        if ($this->get_option('fp_emailtomethod', "fixed") == 'customer')
        {
            $text_addr = $params[$this->get_option('fp_destination_emails_field', "fixed")];
            if (is_array($text_addr))
                $text_addr = implode(", ",$text_addr);
            $pattern = '/[a-zA-Z0-9_\.\+-]+@[A-Za-z0-9_-]+\.([A-Za-z0-9_-][A-Za-z0-9_]+)/'; //regex for pattern of e-mail address
            preg_match_all($pattern, $text_addr, $matches);
            if (count($matches[0]) > 0)
                $to = $matches[0];
        }
        $to = array_unique ($to);

        $message = $this->replace_tags($message, $params);
        $subject = $this->replace_tags($subject, $params);


        foreach ($to as $item)
            if (trim($item) != '')
            {
                if (!strpos($from_1,">"))
                    $from_1 = '"'.($from_name!=''?$from_name:$from_1).'" <'.$from_1.'>';
                
                $headers = array();
                $headers[] = "From: " . $from;
                if ($replyto!='')
                    $headers[] = "Reply-To: " . $replyto;
                $headers[] = "X-Mailer: PHP/" . phpversion();
            
                //wp_mail(trim($item), $subject, $message,
                //    "From: ".$from_1."\r\n".
                //    ($replyto!=''?"Reply-To: ".$replyto."\r\n":'').
                //    $content_type.
                //    "X-Mailer: PHP/" . phpversion(), $attachments);                   

                wp_mail(trim($item), $subject, $message, $headers, $attachments);
            }

        if ( $is_html_admin ) { remove_filter( 'wp_mail_content_type', $html_filter ); }
        
        if (!$resendonly && $mycalendarrows[0]->rep_days == 0 && $mycalendarrows[0]->rep_enable == 'yes')
        {
            $this->check_reports(true);
        }

        // 2- Send copy to user
        //---------------------------
        $to = $this->get_option('cu_user_email_field', CP_APPBOOK_DEFAULT_cu_user_email_field);
        $destination_to = sanitize_email($myrows[0]->notifyto);
        if (($destination_to != '' || $payer_email != '') && 'true' == $this->get_option('cu_enable_copy_to_user', CP_APPBOOK_DEFAULT_cu_enable_copy_to_user))
        {
            $message = str_replace('<'.'%', '%', __($this->get_option('cu_message', CP_APPBOOK_DEFAULT_cu_message) , 'appointment-hour-booking'));
            $message = str_replace('%'.'>', '%', $message);

            $subject = str_replace('<'.'%', '%', __($this->get_option('cu_subject', CP_APPBOOK_DEFAULT_cu_subject) , 'appointment-hour-booking'));
            $subject = str_replace('%'.'>', '%', $subject);
            if ('html' == $this->get_option('cu_emailformat', CP_APPBOOK_DEFAULT_email_format))
                $message = str_replace('%INFO%',str_replace("\n","<br />",str_replace('<','&lt;',$buffer_A)).'</pre>',$message);
            else
                $message = str_replace('%INFO%',$buffer_A,$message);

            $message = str_replace('%itemnumber%',$itemnumber,$message);
            $subject = str_replace('%itemnumber%',$itemnumber,$subject);

            $message = $this->replace_tags($message, $params);
            $subject = $this->replace_tags($subject, $params);

            if (!strpos($from,">"))
                $from = '"'.($from_name!=''?$from_name:$from).'" <'.$from.'>';            
                        
            $is_html_cu = ('html' == $this->get_option('cu_emailformat', CP_APPBOOK_DEFAULT_email_format));
            if ( $is_html_cu ) { add_filter( 'wp_mail_content_type', $html_filter ); }
            
            $headers_cu = array();
            $headers_cu[] = "From: " . $from;
            $headers_cu[] = "X-Mailer: PHP/" . phpversion();

            if ($destination_to != '')
                wp_mail($destination_to, $subject, $message, $headers_cu, $attachments);
            if ($destination_to != $payer_email && $payer_email != '')
                wp_mail(trim($payer_email), $subject, $message, $headers_cu, $attachments);
                
            if ( $is_html_cu ) { remove_filter( 'wp_mail_content_type', $html_filter ); }            
        }
        
        $tmp_dir = trailingslashit( wp_normalize_path( get_temp_dir() ) );

        foreach ( $attachments as $item ) {
            if ( is_string( $item ) &&
                 strtolower( pathinfo( $item, PATHINFO_EXTENSION ) ) === 'ics' &&
                 strpos( wp_normalize_path( $item ), $tmp_dir ) === 0 ) {
                wp_delete_file( $item );
            }
        }

    }


    function recursive_implode( $glue, array $array, $include_keys = false, $trim_all = true ) {
    	$glued_string = '';

    	// Recursively iterates array and adds key/value to glued string
    	array_walk_recursive($array, function($value, $key) use ($glue, $include_keys, &$glued_string)
    	{
    		$include_keys and $glued_string .= $key.$glue;
    		$glued_string .= $value.$glue;
    	});

    	// Removes last $glue from string
    	strlen($glue) > 0 and $glued_string = substr($glued_string, 0, -strlen($glue));

    	// Trim ALL whitespace
    	// $trim_all and $glued_string = preg_replace("/(\s)/ixsm", '', $glued_string);

    	return (string) $glued_string;
    }


    function available_templates() {

    	if( empty( $this->CP_CFPP_global_templates ) )
    	{
    		// Get available designs
    		$tpls_dir = dir( plugin_dir_path( __FILE__ ).'templates' );
    		$this->CP_CFPP_global_templates = array();
    		while( false !== ( $entry = $tpls_dir->read() ) )
    		{
    			if ( $entry != '.' && $entry != '..' && is_dir( $tpls_dir->path.'/'.$entry ) && file_exists( $tpls_dir->path.'/'.$entry.'/config.ini' ) && function_exists('parse_ini_file'))
    			{
    				if( function_exists('parse_ini_file') && ( $ini_array = parse_ini_file( $tpls_dir->path.'/'.$entry.'/config.ini' ) ) !== false )
    				{
    					if( !empty( $ini_array[ 'file' ] ) ) $ini_array[ 'file' ] = plugins_url( 'templates/'.$entry.'/'.$ini_array[ 'file' ], __FILE__ );
    					if( !empty( $ini_array[ 'thumbnail' ] ) ) $ini_array[ 'thumbnail' ] = plugins_url( 'templates/'.$entry.'/'.$ini_array[ 'thumbnail' ], __FILE__ );
    					$this->CP_CFPP_global_templates[ $ini_array[ 'prefix' ] ] = $ini_array;
    				}
    			}
    		}
    	}

    	return $this->CP_CFPP_global_templates;
    }


    function block_multiple()
    {
        global $wpdb;
        if ( ! is_admin() || wp_doing_ajax() || ! is_user_logged_in() ) {
            return;
        }

        $rawfromfield = isset( $_POST['bdate'] ) ? sanitize_text_field( wp_unslash( $_POST['bdate'] ) ) : '';
        if ( '' === $rawfromfield ) {
            return;
        }
        $rawfromfield = explode( ',', $rawfromfield );

        $h1 = isset( $_POST['h1'] ) ? intval( $_POST['h1'] ) : -1;
        $m1 = isset( $_POST['m1'] ) ? intval( $_POST['m1'] ) : -1;
        $h2 = isset( $_POST['h2'] ) ? intval( $_POST['h2'] ) : -1;
        $m2 = isset( $_POST['m2'] ) ? intval( $_POST['m2'] ) : -1;

        $start_min = ( $h1 * 60 ) + $m1;
        $end_min   = ( $h2 * 60 ) + $m2;
        if (
            $h1 < 0 || $h1 > 23 || $m1 < 0 || $m1 > 59 ||
            $h2 < 0 || $h2 > 24 || $m2 < 0 || $m2 > 59 || ( 24 === $h2 && $m2 > 0 ) ||
            $end_min <= $start_min
        ) {
            return;
        }

        $duration        = $end_min - $start_min;
        $normalized_slot = sprintf( '%02d:%02d/%02d:%02d', $h1, $m1, $h2, $m2 );

        $calendars = array();
        if ( isset( $_POST['selectedcalendar'] ) && is_array( $_POST['selectedcalendar'] ) ) {
            foreach ( $_POST['selectedcalendar'] as $item ) {
                $calendars[] = intval( $item );
            }
        }
        if ( empty( $calendars ) ) {
            return;
        }

        $current_user = wp_get_current_user();

        foreach ( $rawfromfield as $rawfrom ) {
            $rawfrom = trim( $rawfrom );
            if ( '' === $rawfrom ) {
                continue;
            }

            foreach ( $calendars as $calendar ) {
                if ( $calendar > 0 ) {
                    $this->setId( $calendar );
                } else {
                    $myrows = $wpdb->get_results( "SELECT id FROM " . $wpdb->prefix . "cpappbk_forms ORDER BY id ASC LIMIT 1" );
                    if ( empty( $myrows ) ) {
                        continue;
                    }
                    $this->setId( intval( $myrows[0]->id ) );
                }

                $target_form_id = $this->getId();
                if ( ! $this->check_current_user_access( $target_form_id ) ) {
                    continue;
                }

                $date_format = $this->get_option( 'date_format', 'mm/dd/yy' );
                $parsed_date = $this->parse_datepicker_date_string( $rawfrom, $date_format );
                if ( false === $parsed_date ) {
                    $fallback_raw = ( 'dd/mm/yy' === $date_format ) ? str_replace( '/', '.', $rawfrom ) : $rawfrom;
                    $ts           = strtotime( $fallback_raw );
                    if ( false === $ts || $ts <= 0 ) {
                        continue;
                    }
                    $parsed_date = gmdate( 'Y-m-d', $ts );
                }

                $apps   = array();
                $apps[] = array(
                    'id'           => 1,
                    'cancelled'    => '',
                    'serviceindex' => -1,
                    'service'      => __( '[all services]', 'appointment-hour-booking' ),
                    'duration'     => $duration,
                    'price'        => 0,
                    'date'         => $parsed_date,
                    'slot'         => $normalized_slot,
                    'military'     => 0,
                    'field'        => '',
                    'quant'        => 0,
                );

                $apptext = __( 'BLOCKED BY ADMIN', 'appointment-hour-booking' ) . "\n\n" . $this->get_appointments_text( $apps );
                $params         = array();
                $params['apps'] = $apps;
                $ipaddr         = class_exists( 'CP_AppBooking_GDPR' )
                    ? CP_AppBooking_GDPR::get_processed_ip()
                    : ( ( get_option( 'cp_cpappb_storeip', CP_APPBOOK_DEFAULT_track_IP ) && isset( $_SERVER['REMOTE_ADDR'] ) )
                        ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
                        : '' );

                $wpdb->insert(
                    $wpdb->prefix . 'cpappbk_messages',
                    array(
                        'formid'      => $target_form_id,
                        'time'        => current_time( 'mysql' ),
                        'ipaddr'      => $ipaddr,
                        'notifyto'    => $this->blocked_by_admin_indicator,
                        'posted_data' => serialize( $params ),
                        'data'        => $apptext,
                        'whoadded'    => '' . $current_user->ID,
                    )
                );
            }
        }
        do_action( 'cpappb_cache_clean', 0 );
    }


    function save_edition() {
        global $wpdb;

        $this->verify_nonce ( sanitize_text_field($_POST["nonce"]), 'cpappb_actions_admin');

        $posted_items = array();
        foreach ($_POST as $item => $value)
            $posted_items[sanitize_key($item)] = ($item == 'editionarea'? $this->clean_sanitize( is_array($value) ? $value : stripcslashes($value) ) : $this->sanitize( is_array($value) ? $value : stripcslashes($value) ));
        if (isset($_POST["gotab"]) && $_POST["gotab"] == '')
        {
            update_option( 'cp_cpappb_rep_enable', sanitize_text_field($posted_items["cp_cpappb_rep_enable"]));
            update_option( 'cp_cpappb_rep_days', sanitize_text_field($posted_items["cp_cpappb_rep_days"]));
            update_option( 'cp_cpappb_rep_hour', sanitize_text_field($posted_items["cp_cpappb_rep_hour"]));
            update_option( 'cp_cpappb_rep_mode', (isset($posted_items["cp_cpappb_rep_mode"]) && $posted_items["cp_cpappb_rep_mode"] === 'active') ? 'active' : 'new');
            update_option( 'cp_cpappb_rep_emails', sanitize_text_field($posted_items["cp_cpappb_rep_emails"]));
            update_option( 'cp_cpappb_fp_from_email', sanitize_text_field($posted_items["cp_cpappb_fp_from_email"]));
            update_option( 'cp_cpappb_rep_subject', $this->clean_sanitize($posted_items["cp_cpappb_rep_subject"]));
            update_option( 'cp_cpappb_rep_emailformat', sanitize_text_field($posted_items["cp_cpappb_rep_emailformat"]));
            update_option( 'cp_cpappb_rep_message', $this->clean_sanitize($posted_items["cp_cpappb_rep_message"]));
        }
        else if (isset($_POST["gotab"]) && $_POST["gotab"] == 'csvarea')
        {
            update_option( 'cp_cpappb_bocsvexclude', sanitize_text_field($posted_items["bocsvexclude"]));
            update_option( 'cp_cpappb_schcsvexclude', sanitize_text_field($posted_items["schcsvexclude"]));
        }
        else if (isset($_POST["gotab"]) && $_POST["gotab"] == 'miscsettings')
        {
            $honeypot = sanitize_text_field($posted_items["cp_cpappb_honeypot"]);
            if ($honeypot == 'Yes')
                $honeypot = 'cpapphb'.substr(sanitize_key(md5(wp_generate_uuid4())),0,5);
            update_option( 'cp_cpappb_honeypot', $honeypot);
            $legacy_storeip = sanitize_text_field($posted_items["cp_cpappb_storeip"]);
            update_option( 'cp_cpappb_storeip', $legacy_storeip );
            $gdpr_saved = get_option( 'cp_cpappb_gdpr_settings', array() );
            if ( is_array( $gdpr_saved ) && ! empty( $gdpr_saved ) ) {
                if ( $legacy_storeip === '' ) {
                    $gdpr_saved['ip_mode'] = 'none';
                    update_option( 'cp_cpappb_gdpr_settings', $gdpr_saved );
                } elseif ( isset( $gdpr_saved['ip_mode'] ) && $gdpr_saved['ip_mode'] === 'none' ) {
                    $gdpr_saved['ip_mode'] = 'anonymize';
                    update_option( 'cp_cpappb_gdpr_settings', $gdpr_saved );
                }
            }
			update_option( 'cp_cpappb_admin_language', sanitize_text_field($_POST["cp_cpappb_admin_language"]));
        }
        else if (current_user_can('manage_options') && isset($_POST["gotab"]) && $_POST["gotab"] == 'schedulecalarea')
        {
            update_option( 'cp_cpappb_schcaltitle_admin', $this->clean_sanitize($posted_items["schcaltitle_admin"]));
            update_option( 'cp_cpappb_schcalcontent_admin', $this->clean_sanitize($posted_items["schcalcontent_admin"]));
            update_option( 'cp_cpappb_schcaltitle_public', $this->clean_sanitize($posted_items["schcaltitle_public"]));
            update_option( 'cp_cpappb_schcalcontent_public', $this->clean_sanitize($posted_items["schcalcontent_public"]));
            update_option( 'cp_cpappb_sch_admin_blockedt', sanitize_text_field($posted_items["cp_cpappb_sch_admin_blockedt"]));
            update_option( 'cp_cpappb_schcalcontent_exclude', trim(str_replace(' ','',str_replace('>','',str_replace('<','',str_replace('%','',sanitize_text_field($_POST["cp_cpappb_schcalcontent_exclude"])))))));
            update_option( 'cp_cpappb_schcalcontent_otherparams', $this->clean_sanitize($posted_items["cp_cpappb_schcalcontent_otherparams"]));

        }
        else if (isset($_POST["gotab"]) && $_POST["gotab"] == 'fixarea')
        {
            update_option( 'CP_APPB_LOAD_SCRIPTS', ($posted_items["ccscriptload"]=="1"?"0":"1") );
            update_option( 'CP_APPB_CSV_CHARFIX', ($posted_items["csvcharautofix"]==""?"":"1") );
            update_option( 'CP_APPB_CSV_SEPARATOR', ($posted_items["csvseparator"]==";"?";":",") );
            if ($posted_items["cccharsets"] != '')
            {
                $target_charset = str_replace('`','``',sanitize_text_field($posted_items["cccharsets"]));
                $tables = array( $wpdb->prefix."cpappbk_messages", $wpdb->prefix."cpappbk_forms" );
                foreach ($tables as $tab)
                {
                    $myrows = $wpdb->get_results( "DESCRIBE `".$this->sanitizeTableName($tab)."`" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                    foreach ($myrows as $item)
	                {
	                    $name = $item->Field;
	        	        $type = $item->Type;
	        	        if (preg_match("/^varchar\((\d+)\)$/i", $type, $mat) || !strcasecmp($type, "CHAR") || !strcasecmp($type, "TEXT") || !strcasecmp($type, "MEDIUMTEXT"))
	        	        {
	                        $wpdb->query("ALTER TABLE `".$this->sanitizeTableName($tab)."` CHANGE `".$this->sanitizeTableName($name)."` `".$this->sanitizeTableName($name)."` ".$this->sanitizeTableName($type)." COLLATE `".$this->sanitizeTableName($target_charset)."`"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	                    }
	                }
                }
            }
        }
        else if ( isset( $_POST["gotab"] ) && $_POST["gotab"] == 'gdprarea' )
        {
            if ( ! current_user_can( 'manage_options' ) ) {
                wp_die( esc_html__( 'You do not have permission to change privacy settings.', 'appointment-hour-booking' ) );
            }

            // Handle one-click utility actions
            if ( ! empty( $_POST['ahb_gdpr_action'] ) && $this->gdpr ) {
                $util_action = sanitize_text_field( wp_unslash( $_POST['ahb_gdpr_action'] ) );
                if ( $util_action === 'purge_ips_anonymize' ) {
                    $this->gdpr->purge_existing_ips( 'anonymize' );
                } elseif ( $util_action === 'purge_ips_clear' ) {
                    $this->gdpr->purge_existing_ips( 'none' );
                } elseif ( $util_action === 'run_retention_now' ) {
                    $this->gdpr->run_retention_cleanup();
                }
                return;
            }

            $allowed_ip_modes = array( 'full', 'anonymize', 'none' );
            $allowed_actions  = array( 'anonymize', 'delete' );
            $allowed_ai_modes = array( 'redact', 'block', 'allow' );

            $ip_mode          = isset( $_POST['gdpr_ip_mode'] ) && in_array( $_POST['gdpr_ip_mode'], $allowed_ip_modes, true ) ? sanitize_text_field( wp_unslash( $_POST['gdpr_ip_mode'] ) ) : 'anonymize';
            $retention_action = isset( $_POST['gdpr_retention_action'] ) && in_array( $_POST['gdpr_retention_action'], $allowed_actions, true ) ? sanitize_text_field( wp_unslash( $_POST['gdpr_retention_action'] ) ) : 'anonymize';
            $erasure_action   = isset( $_POST['gdpr_erasure_action'] ) && in_array( $_POST['gdpr_erasure_action'], $allowed_actions, true ) ? sanitize_text_field( wp_unslash( $_POST['gdpr_erasure_action'] ) ) : 'anonymize';
            $ai_gdpr_mode     = isset( $_POST['gdpr_ai_mode'] ) && in_array( $_POST['gdpr_ai_mode'], $allowed_ai_modes, true ) ? sanitize_text_field( wp_unslash( $_POST['gdpr_ai_mode'] ) ) : 'redact';

            $gdpr_settings = array(
                'ip_mode'            => $ip_mode,
                'retention_days'     => max( 0, intval( isset( $_POST['gdpr_retention_days'] ) ? $_POST['gdpr_retention_days'] : 0 ) ),
                'retention_action'   => $retention_action,
                'erasure_action'     => $erasure_action,
                'delete_uploads'     => ! empty( $_POST['gdpr_delete_uploads'] ) ? '1' : '0',
                'ai_gdpr_mode'       => $ai_gdpr_mode,
                'captcha_cookieless' => ! empty( $_POST['gdpr_captcha_cookieless'] ) ? '1' : '0',
            );

            update_option( 'cp_cpappb_gdpr_settings', $gdpr_settings );
            update_option( 'cp_cpappb_storeip', ( $ip_mode === 'none' ? '' : 'Yes' ) );

            if ( $this->gdpr ) {
                $this->gdpr->sync_cron_schedule();
            }
        }
        else if (!empty($posted_items['editionarea']))
        {
            if (substr_count($posted_items['editionarea'],"\\\""))
                $_POST["editionarea"] = stripcslashes($posted_items["editionarea"]);
            if (current_user_can('manage_options') && !empty($posted_items["cfwpp_edit"]) && $posted_items["cfwpp_edit"] == 'js')
                update_option('CP_AHB_JS', base64_encode($this->clean_sanitize(@$posted_items["editionarea"])));
            else if (!empty($posted_items["cfwpp_edit"]) && $posted_items["cfwpp_edit"] == 'css')
                update_option('CP_AHB_CSS', base64_encode($this->clean_sanitize(@$posted_items["editionarea"])));
        }
    }


    function save_options() {
        global $wpdb;
        $this->item = isset( $_POST[ $this->prefix . '_id' ] ) ? intval( $_POST[ $this->prefix . '_id' ] ) : 0;

        if ( $this->item <= 0 || ! $this->check_current_user_access_settings( $this->item ) ) {
            wp_die( esc_html__( 'Direct access not allowed.', 'appointment-hour-booking' ), 403 );
        }

        $this->verify_nonce(
            isset( $_POST['anonce'] ) ? sanitize_text_field( wp_unslash( $_POST['anonce'] ) ) : '',
            'cpappb_actions_admin_form_' . $this->item
        );

        if (false == get_option('AHB_ONE_TIME_3UPDATE',false))
        {
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'fp_from_name');
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'vs_text_nmore');
			$this->add_field_verify($wpdb->prefix."cpappbk_forms", 'vs_text_nomore');
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'vs_text_cost');
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'vs_text_cancel');
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'vs_text_quantity');
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'calendar_language');
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'date_format');
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'vs_text_maxapp');
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'defaultstatus');
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'defaultpaidstatus');
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'cp_user_access_settings');
            $this->add_field_verify($wpdb->prefix."cpappbk_forms", 'display_emails_endtime');
            update_option('AHB_ONE_TIME_3UPDATE',true);
        }
        $_pdata = $_POST;
        while ((substr_count($_pdata['form_structure'],"\\") > 30) || substr_count($_pdata['form_structure'],"\\\"title\\\":"))
            foreach ($_pdata as $item => $value)
                if (!is_array($value))
                    $_pdata[$item] = stripcslashes($value);

        $data = array(
                      'form_structure' => $this->clean_sanitize($this->admin_process_json($_pdata['form_structure'])),

                      'vs_text_maxapp' => sanitize_text_field($_pdata['vs_text_maxapp']),
                      'calendar_language' => sanitize_text_field($_pdata['calendar_language']),
                      'date_format' => sanitize_text_field($_pdata['date_format']),
                      'product_name' => sanitize_text_field($_pdata['product_name']),
                      'pay_later_label' => sanitize_text_field($_pdata['pay_later_label']),
                      'fp_from_email' => sanitize_text_field($_pdata['fp_from_email']),
                     // 'fp_from_name' => sanitize_text_field($_pdata['fp_from_name']),
                      'fp_destination_emails' => sanitize_text_field(@$_pdata['fp_destination_emails']),
                      'fp_subject' => $this->clean_sanitize($_pdata['fp_subject']),
                      'fp_inc_additional_info' => sanitize_text_field($_pdata['fp_inc_additional_info']),
                      'fp_return_page' => sanitize_text_field($_pdata['fp_return_page']),
                      'fp_message' => $this->clean_sanitize($_pdata['fp_message']),
                      'fp_emailformat' => sanitize_text_field($_pdata['fp_emailformat']),

                      'defaultstatus' => sanitize_text_field($_pdata['defaultstatus']),
                      'defaultpaidstatus' => sanitize_text_field($_pdata['defaultpaidstatus']),

                      'fp_emailtomethod' => sanitize_text_field($_pdata['fp_emailtomethod']),
                      'fp_destination_emails_field' => sanitize_text_field(@$_pdata['fp_destination_emails_field']),

                      'cu_enable_copy_to_user' => sanitize_text_field($_pdata['cu_enable_copy_to_user']),
                      'cu_user_email_field' => sanitize_text_field(@$_pdata['cu_user_email_field']),
                      'cu_subject' => $this->clean_sanitize($_pdata['cu_subject']),
                      'cu_message' => $this->clean_sanitize($_pdata['cu_message']),
                      'cu_emailformat' => sanitize_text_field($_pdata['cu_emailformat']),
                      'fp_emailfrommethod' => sanitize_text_field($_pdata['fp_emailfrommethod']),

                      'vs_text_is_required' => sanitize_text_field($_pdata['vs_text_is_required']),
                      'vs_text_is_email' => sanitize_text_field($_pdata['vs_text_is_email']),
                      'vs_text_datemmddyyyy' => sanitize_text_field($_pdata['vs_text_datemmddyyyy']),
                      'vs_text_dateddmmyyyy' => sanitize_text_field($_pdata['vs_text_dateddmmyyyy']),
                      'vs_text_number' => sanitize_text_field($_pdata['vs_text_number']),
                      'vs_text_digits' => sanitize_text_field($_pdata['vs_text_digits']),
                      'vs_text_max' => sanitize_text_field($_pdata['vs_text_max']),
                      'vs_text_min' => sanitize_text_field($_pdata['vs_text_min']),
                      'vs_text_pageof' => sanitize_text_field($_pdata['vs_text_pageof']),
                      'vs_text_submitbtn' => sanitize_text_field($_pdata['vs_text_submitbtn']),
                      'vs_text_previousbtn' => sanitize_text_field($_pdata['vs_text_previousbtn']),
                      'vs_text_nextbtn' => sanitize_text_field($_pdata['vs_text_nextbtn']),

                      'vs_text_quantity' => sanitize_text_field($_pdata['vs_text_quantity']),
                      'vs_text_cancel' => sanitize_text_field($_pdata['vs_text_cancel']),
                      'vs_text_cost' => sanitize_text_field($_pdata['vs_text_cost']),
					  'vs_text_nomore' => sanitize_text_field($_pdata['vs_text_nomore']),   
                      'vs_text_nmore' => sanitize_text_field($_pdata['vs_text_nmore']),

                      'display_emails_endtime' => sanitize_text_field($_pdata['display_emails_endtime']),
                      'rep_enable' => sanitize_text_field($_pdata['rep_enable']),
                      'rep_days' => sanitize_text_field($_pdata['rep_days']),
                      'rep_hour' => sanitize_text_field($_pdata['rep_hour']),
                      'rep_emails' => sanitize_text_field($_pdata['rep_emails']),
                      'rep_subject' => $this->clean_sanitize($_pdata['rep_subject']),
                      'rep_emailformat' => sanitize_text_field($_pdata['rep_emailformat']),
                      'rep_message' => $this->clean_sanitize($_pdata['rep_message']),

                      'cv_enable_captcha' => sanitize_text_field($_pdata['cv_enable_captcha']),
                      'cv_width' => sanitize_text_field($_pdata['cv_width']),
                      'cv_height' => sanitize_text_field($_pdata['cv_height']),
                      'cv_chars' => sanitize_text_field($_pdata['cv_chars']),
                      'cv_font' => sanitize_text_field($_pdata['cv_font']),
                      'cv_min_font_size' => sanitize_text_field($_pdata['cv_min_font_size']),
                      'cv_max_font_size' => sanitize_text_field($_pdata['cv_max_font_size']),
                      'cv_noise' => sanitize_text_field($_pdata['cv_noise']),
                      'cv_noise_length' => sanitize_text_field($_pdata['cv_noise_length']),
                      'cv_background' => sanitize_text_field(str_replace('#','',$_pdata['cv_background'])),
                      'cv_border' => sanitize_text_field(str_replace('#','',$_pdata['cv_border'])),
                      'cv_text_enter_valid_captcha' => sanitize_text_field($_pdata['cv_text_enter_valid_captcha'])
    	);
        
        if ( current_user_can( 'edit_pages' ) ) {
            $raw_access = isset( $_pdata['cp_user_access'] ) && is_array( $_pdata['cp_user_access'] )
                ? array_map( 'intval', $_pdata['cp_user_access'] )
                : array();
            $data['cp_user_access']          = serialize( $raw_access );
            $data['cp_user_access_settings'] = sanitize_text_field( $_pdata['cp_user_access_settings'] ?? '' );
        }

        $wpdb->update( $wpdb->prefix."cpappbk_forms", $data, array( 'id' => $this->item ));

        $data = array( 'fp_from_name' => sanitize_text_field($_pdata['fp_from_name']) );
        $wpdb->update( $wpdb->prefix."cpappbk_forms", $data, array( 'id' => $this->item ));

        if (isset($_pdata["savepublish"]))
        {
            echo '<script type="text/javascript">document.location="?page=cp_apphourbooking&pwizard=1&cal='.intval($this->item).'";</script>';
        } else if (isset($_pdata["savereturn"]))
        {
            echo '<script type="text/javascript">document.location="?page=cp_apphourbooking&confirm=1";</script>';
        }
    }


    function get_form_field_label( $fieldid, $form ) {
            foreach($form as $item)
                if ($item->name == $fieldid)
                {
                    if (isset($item->shortlabel) && $item->shortlabel != '')
                        return $item->shortlabel;
                    else
                        return $item->title;
                }
        return $fieldid;
    }


    function generateSafeFileName( $filename ) {
        $filename = strtolower( wp_strip_all_tags( $filename ) );
        $filename = str_replace( ';', '_', $filename );
        $filename = str_replace( '#', '_', $filename );
        $filename = str_replace( ' ', '_', $filename );
        $filename = str_replace( "'", '', $filename );
        $filename = str_replace( '"', '', $filename );
        $filename = str_replace( '__' ,'_', $filename );
        $filename = str_replace( '&', 'and', $filename );
        $filename = str_replace( '/', '_', $filename );
        $filename = str_replace( '\\' ,'_', $filename );
        $filename = str_replace( '?', '', $filename );
        return sanitize_file_name( $filename );
    }

    function clean_csv_value( $value ) {
        $value = trim($value);
        while (strlen($value) > 1 && in_array($value[0],array('=','@')))
            $value = trim(substr($value, 1));
        return $value;
    }


    function export_csv() {
        if ( !is_admin() )
            return;
        global $wpdb;

        $this->item = intval( $this->get_param("cal") );

        if ( $this->item )
        {
            $form = json_decode( $this->cleanJSON( $this->get_option( 'form_structure', CP_APPBOOK_DEFAULT_form_structure ) ) );
            $form = $form[0];
        }
        else
            $form = array();

        $cond = '';

        if ( $this->get_param( 'search' ) ) {
            $search = $this->get_param( 'search' );
            $like   = '%' . $wpdb->esc_like( $search ) . '%';           
            $cond .= $wpdb->prepare( ' AND (data LIKE %s OR posted_data LIKE %s)', $like, $like );
        }

        $rawfrom = isset( $_GET['dfrom'] ) ? sanitize_text_field( wp_unslash( $_GET['dfrom'] ) ) : '';
        $rawto   = isset( $_GET['dto'] )   ? sanitize_text_field( wp_unslash( $_GET['dto'] ) ) : '';

        if ( $this->get_option( 'date_format', 'mm/dd/yy' ) === 'dd/mm/yy' ) {
            $rawfrom = str_replace( '/', '.', $rawfrom );
            $rawto   = str_replace( '/', '.', $rawto );
        }

        if ( $this->get_param( 'dfrom' ) ) {
            $date_start = gmdate( 'Y-m-d', strtotime( $rawfrom ) );
            $cond      .= $wpdb->prepare( ' AND (`time` >= %s)', $date_start );
        }

        if ( $this->get_param( 'dto' ) ) {
            $date_end = gmdate( 'Y-m-d', strtotime( $rawto ) );
            $cond    .= $wpdb->prepare( ' AND (`time` <= %s)', $date_end . ' 23:59:59' );
        }

        if ( $this->item != 0 ) {
            $cond .= $wpdb->prepare( ' AND formid = %d', $this->item );
        }

        $table_name = $wpdb->prefix . 'cpappbk_messages';
        $events_query = "SELECT * FROM {$table_name} WHERE 1=1 {$cond} ORDER BY `time` DESC";

        /**
         * Allows modify the query of messages, passing the query as parameter
         * returns the new query
         */
        $events_query = apply_filters( 'cpappb_csv_query', $events_query );

        // Ignore the sniffer warning since $cond contains properly prepared SQL snippets and is filtered
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $events = $wpdb->get_results( $events_query );

        if ($this->include_user_data_csv)
            $fields = array("ID", "Form", "Time", "IP Address", "email");
        else
            $fields = array("ID", "Form", "Time", "email");

        $fields_exclude = explode(",",trim(get_option('cp_cpappb_bocsvexclude',"")));
        $fields_exclude_org = array();
        for($j=0; $j<count($fields_exclude); $j++)
        {
           $fields_exclude_org[] = (trim($fields_exclude[$j]));
           $fields_exclude[$j] = strtolower(trim($fields_exclude[$j]));
        }

        $fields = array_values(array_diff($fields, $fields_exclude_org));

        $newfields = array();
        for($j=0; $j<count($fields); $j++)
           if (!in_array($fields[$j],$fields_exclude))
               $newfields[] = $fields[$j];
        $fields = $newfields;

        $saved_formid = $this->item;

        $values = array();
        foreach ($events as $item)
        {
            $value = array();
            if (in_array('ID',$fields)) $value[] = $item->id;
            $this->item = $item->formid;
            if (in_array('Form',$fields)) $value[] = $this->get_option('form_name','');
            $this->item = $saved_formid;
            if (in_array('Time',$fields)) $value[] = $item->time;
            if ($this->include_user_data_csv)
                if (in_array('IP Address',$fields)) $value[] = $item->ipaddr;
            if (in_array('email',$fields)) $value[] = sanitize_email($item->notifyto);

            if ($item->posted_data)
                $data = unserialize($item->posted_data);
            else
                $data = array();

            $end = count($fields);
            for ($i=0; $i<$end; $i++)
                {  //  if (isset($data[$fields[$i]]) )
                    if (isset($data[$fields[$i]]))
                        $d = $data[$fields[$i]];
                    else if (!isset($value[$i]))
                        $d = "";
                    else
                        $d = $value[$i];
                    if (substr($fields[$i],0,strlen('app_status_')) == 'app_status_')
                    {
                       $d = $data["apps"][ intval( substr($fields[$i],strlen('app_status_'))-1) ]["cancelled"];
                       if ($d == '')
                           $d = __('Approved','appointment-hour-booking');
                    }
                    $value[$i] = $d;
                    unset($data[$fields[$i]]);
                }

            if (is_array($data)) foreach ($data as $k => $d)
                if ($k != 'apps' && $k != 'itemnumber' && !in_array(strtolower($k),$fields_exclude))
                {
                   $fields[] = $k;
                   if (substr($k,0,strlen('app_status_')) == 'app_status_')
                   {
                       $d = $data["apps"][ intval( substr($k,strlen('app_status_'))-1) ]["cancelled"];
                       if ($d == '')
                           $d = __('Approved','appointment-hour-booking');
                   }
                   $value[] = $d;
                }
            $values[] = $value;
        }

        $separator = get_option('CP_APPB_CSV_SEPARATOR',",");
        if ($separator == '') $separator = ',';

        $filename = $this->generateSafeFileName(strtolower($this->get_option('form_name','export'))).'_'.gmdate("m_d_y");

        header("Content-type: application/octet-stream");
        header("Content-Disposition: attachment; filename=".$filename.".csv");
        $end = count($fields);
        for ($i=0; $i<$end; $i++)
        {
            $hlabel = $this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $this->get_form_field_label($fields[$i],$form));
            echo '"'.str_replace('"','""', $this->clean_csv_value($hlabel)).'"'.$separator; // phpcs:ignore WordPress.Security.EscapeOutput
        }

        echo "\n";
        foreach ( $values as $item )
        {
            for ( $i=0; $i<$end; $i++ )
            {
                if ( !isset( $item[$i] ) )
                    $item[$i] = '';
                if (is_array($item[$i]))
                    $item[$i] = implode(',',$item[$i]);
                $item[$i] = $this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $item[$i]);
                echo '"'.str_replace('"','""', $this->clean_csv_value($item[$i])).'"'.$separator; // phpcs:ignore WordPress.Security.EscapeOutput
            }
            echo "\n";
        }

        exit;
    }


    function export_csv_schedule( $atts ) {
        if ( !is_admin() )
            return;
        global $wpdb;
        extract( shortcode_atts( array(
	    	'calendar' => '',
	    	'fields' => 'DATE,TIME,SERVICE,final_price,paid,email,data,cancelled',
	    	'from' => "today",
	    	'to' => "today +30 days",
            'paidonly' => "",
            'status' => "-1"
	    ), $atts ) );

        if (isset($_REQUEST["dfrom"])) $from = sanitize_text_field($_REQUEST["dfrom"]);
        if (isset($_REQUEST["dto"])) $to = sanitize_text_field($_REQUEST["dto"]);
        if (isset($_REQUEST["status"])) $status = sanitize_text_field($_REQUEST["status"]);
        if (isset($_REQUEST["paid"])) $paidonly = sanitize_text_field($_REQUEST["paid"]);
        if ($this->get_param("cal")) $calendar = intval($this->get_param("cal"));

        ob_start();

        // calculate dates
        $this->item = intval($this->get_param("cal"));
        if ($this->get_option('date_format', 'mm/dd/yy') == 'dd/mm/yy' || $this->get_option('date_format', 'mm/dd/yy') == 'd M, y')
        {
            $from = str_replace('/','.',$from);
            $to = str_replace('/','.',$to);
        }

        $from = str_replace(',',' ',$from);
        $to = str_replace(',',' ',$to);
        
        $from = gmdate("Y-m-d",strtotime($from));
        $to = gmdate("Y-m-d",strtotime($to));

        // pre-select time-slots
        $selection = array();

        $table_name = $wpdb->prefix . 'cpappbk_messages';
        if ( $calendar ) {
            $rows = $wpdb->get_results( 
                $wpdb->prepare( 
                    "SELECT notifyto, posted_data, data FROM {$table_name} WHERE formid = %d AND time <= %s ORDER BY time DESC LIMIT 0, 10000", 
                    $calendar, 
                    $to 
                ) 
            );
        } else {
            $rows = $wpdb->get_results( 
                $wpdb->prepare( 
                    "SELECT notifyto, posted_data, data FROM {$table_name} WHERE time <= %s ORDER BY time DESC LIMIT 0, 10000", 
                    $to 
                ) 
            );
        }
 
        foreach($rows as $item)
        {
            $data = unserialize($item->posted_data);
            if (!$paidonly || $data['paid'])
            {
                foreach($data["apps"] as $app)
                    if ($app["date"] >= $from && $app["date"] <= $to && ($status == 'all' || $status == '-1' || $status == $app["cancelled"]) )
                    {
                        $selection[] = array($app["date"]." ".$app["slot"], $app["date"], $app["slot"], $data, sanitize_email($item->notifyto), $item->data, $app["cancelled"], $app["service"], $app["quant"]);
                    }
            }
        }

        // order time-slots
        if (!function_exists('appbkfastsortfn'))
        {
            function appbkfastsortfn( $a, $b ) { return ( $a[0] > $b[0] ? 1 : -1 ); }
        }
        usort($selection, "appbkfastsortfn" );

        // clean fields IDs
        $fields = explode(",",trim($fields));
        for($j=0; $j<count($fields); $j++)
           $fields[$j] = strtolower(trim($fields[$j]));

        $fields_exclude = explode(",",trim(get_option('cp_cpappb_schcsvexclude',"")));
        for($j=0; $j<count($fields_exclude); $j++)
           $fields_exclude[$j] = strtolower(trim($fields_exclude[$j]));

        $fields = array_values(array_diff ($fields, $fields_exclude));

        $separator = get_option('CP_APPB_CSV_SEPARATOR',",");
        if ($separator == '') $separator = ',';

		
        if ($this->item)
        {
            $form = json_decode($this->cleanJSON($this->get_option('form_structure', CP_APPBOOK_DEFAULT_form_structure)));
            $form = $form[0];
        }
        else
            $form = array();

        $filename = $this->generateSafeFileName(strtolower($this->get_option('form_name','export'))).'_'.gmdate("m_d_y");

        header("Content-type: application/octet-stream");
        header("Content-Disposition: attachment; filename=".$filename.".csv");
		
        $end = count($fields);
        for ($i=0; $i<$end; $i++)
        {
            $hlabel = $this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $this->get_form_field_label($fields[$i],$form));
			if ($hlabel == 'cancelled') $hlabel = 'status';
            echo '"'.str_replace('"','""', $this->clean_csv_value($hlabel)).'"'.$separator; // phpcs:ignore WordPress.Security.EscapeOutput
        }
        echo "\n";		
		
        // print table
        for($i=0; $i<count($selection); $i++)
        {
            for($j=0; $j<count($fields); $j++)
            {
                if ($j>0) echo esc_html($separator);
                echo '"';
                switch ($fields[$j]) {
                    case 'date':
                        $value = $selection[$i][1];
                        break;
                    case 'time':
                        $value = $selection[$i][2];
                        break;
                    case 'email':
                        $value = $selection[$i][4];
                        break;
                    case 'service':
                        $value = $selection[$i][7];
                        break;
                    case 'quantity':
                        $value = $selection[$i][8];
                        break;
                    case 'cancelled':
                        if ($selection[$i][6] == '')
                            $value = __('Approved','appointment-hour-booking');
                        else
                            $value = $selection[$i][6];
                        break;
                    case 'data':
                        $value = substr($selection[$i][5],strpos($selection[$i][5],"\n\n")+2);
                        break;
                    case 'paid':
                        $value = (@$selection[$i][3]['paid']?__('Yes','appointment-hour-booking'):'');
                        break;
                    default:
                        $value = ($selection[$i][3][$fields[$j]]==''?'':$selection[$i][3][$fields[$j]])."";
                }
                $value = str_replace('"','""', $value);
                echo $this->clean_csv_value($value); // phpcs:ignore WordPress.Security.EscapeOutput
                echo '"';
            }
            echo "\n";
        }

        exit;
    }


    public function fixurl( $base, $param ) {
        if (strpos($base,'?'))
            return $base."&".$param;
        else
		{
			$base = rtrim($base,"/")."/";
            return $base."?".$param;
		}
    }


    public function setId( $id ) {
        $this->item = intval( $id );
    }

    public function getId() {
        return intval( $this->item );
    }    

    public function translate_permalink( $url )
    {
        $postid = url_to_postid( $url );
        if ($postid)
        {
            $newpostid = apply_filters( 'wpml_object_id', $postid, 'post', TRUE );
            if ( $newpostid != $postid )
                $url = get_permalink( $newpostid );
        }
        return $url;
    }


    public function filter_allowed_tags( $content ) {
        return  wp_kses( $content, $this->tags_allowed );
    }


    public function admin_process_json( $str ) {
        $form_data = json_decode( $this->cleanJSON( $str ) );
        if ( is_array( $form_data ) && isset( $form_data[0] ) && is_array( $form_data[0] ) ) {
            if ( isset( $form_data[1][0] ) && is_object( $form_data[1][0] ) ) {
                $form_data[1][0]->title        = $this->filter_allowed_tags( $form_data[1][0]->title ?? '' );
                $form_data[1][0]->description  = $this->filter_allowed_tags( $form_data[1][0]->description ?? '' );
                if ( isset( $form_data[1][0]->formtemplate ) ) {
                    $form_data[1][0]->formtemplate = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $form_data[1][0]->formtemplate );
                }
                if ( isset( $form_data[1][0]->formlayout ) ) {
                    $form_data[1][0]->formlayout = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $form_data[1][0]->formlayout );
                }
            }

            for ( $i = 0; $i < count( $form_data[0] ); $i++ ) {
                if ( ! is_object( $form_data[0][ $i ] ) ) {
                    continue;
                }

                // Strictly enforce safe identifier format on field name and ftype
                $clean_name = isset( $form_data[0][ $i ]->name )
                    ? preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $form_data[0][ $i ]->name )
                    : '';
                $form_data[0][ $i ]->name = ( $clean_name !== '' ) ? $clean_name : 'fieldname' . $i;

                if ( isset( $form_data[0][ $i ]->ftype ) ) {
                    $form_data[0][ $i ]->ftype = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $form_data[0][ $i ]->ftype );
                }
                if ( isset( $form_data[0][ $i ]->csslayout ) ) {
                    $form_data[0][ $i ]->csslayout = preg_replace( '/[^a-zA-Z0-9_\-\s]/', '', (string) $form_data[0][ $i ]->csslayout );
                }
                if ( isset( $form_data[0][ $i ]->size ) ) {
                    $form_data[0][ $i ]->size = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $form_data[0][ $i ]->size );
                }
                if ( isset( $form_data[0][ $i ]->equalTo ) ) {
                    $form_data[0][ $i ]->equalTo = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $form_data[0][ $i ]->equalTo );
                }

                if ( isset( $form_data[0][ $i ]->title ) ) {
                    $form_data[0][ $i ]->title = $this->filter_allowed_tags( $form_data[0][ $i ]->title );
                }
                $form_data[0][ $i ]->userhelpTooltip = $this->filter_allowed_tags( $form_data[0][ $i ]->userhelpTooltip ?? '' );
                $form_data[0][ $i ]->userhelp        = $this->filter_allowed_tags( $form_data[0][ $i ]->userhelp ?? '' );

                if ( $form_data[0][ $i ]->ftype == 'fCommentArea' ) {
                    $form_data[0][ $i ]->userhelp = $this->filter_allowed_tags( $form_data[0][ $i ]->userhelp );
                } else if ( in_array( $form_data[0][ $i ]->ftype, array( 'fradio', 'fcheck', 'fdropdown' ), true ) && isset( $form_data[0][ $i ]->choices ) && is_array( $form_data[0][ $i ]->choices ) ) {
                    for ( $j = 0; $j < count( $form_data[0][ $i ]->choices ); $j++ ) {
                        $form_data[0][ $i ]->choices[ $j ] = $this->filter_allowed_tags( $form_data[0][ $i ]->choices[ $j ] );
                    }
                } else if ( $form_data[0][ $i ]->ftype == 'fapp' && isset( $form_data[0][ $i ]->services ) && is_array( $form_data[0][ $i ]->services ) ) {
                    for ( $j = 0; $j < count( $form_data[0][ $i ]->services ); $j++ ) {
                        $form_data[0][ $i ]->services[ $j ]->name = $this->filter_allowed_tags( $form_data[0][ $i ]->services[ $j ]->name );
                    }
                    if ( isset( $form_data[0][ $i ]->emptySelect ) ) {
                        $form_data[0][ $i ]->emptySelect = $this->filter_allowed_tags( $form_data[0][ $i ]->emptySelect );
                    }
                }
            }
            $str = wp_json_encode( $form_data );
        }
        return $str;
    }


    public function translate_json( $str ) {
        $form_data = json_decode( $this->cleanJSON( $str ) );
        if (is_array($form_data))
        {
            $form_data[1][0]->title = $this->filter_allowed_tags(__($form_data[1][0]->title,'appointment-hour-booking'));
            $form_data[1][0]->description = $this->filter_allowed_tags(__($form_data[1][0]->description,'appointment-hour-booking'));

            for ($i=0; $i < count($form_data[0]); $i++)
            {
                $clean_name = isset( $form_data[0][ $i ]->name )
                    ? preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $form_data[0][ $i ]->name )
                    : '';
                $form_data[0][ $i ]->name = ( $clean_name !== '' ) ? $clean_name : 'fieldname' . $i;
                
                if (property_exists($form_data[0][$i], 'title'))
                    $form_data[0][$i]->title = $this->filter_allowed_tags(__($form_data[0][$i]->title,'appointment-hour-booking'));
                $form_data[0][$i]->userhelpTooltip = $this->filter_allowed_tags(__($form_data[0][$i]->userhelpTooltip,'appointment-hour-booking'));
                $form_data[0][$i]->userhelp = $this->filter_allowed_tags(__($form_data[0][$i]->userhelp,'appointment-hour-booking'));

                $form_data[0][$i]->csslayout = esc_attr(str_replace('"', ' ', sanitize_text_field(__($form_data[0][$i]->csslayout,'appointment-hour-booking'))));

                if (property_exists($form_data[0][$i], 'predefined') && $form_data[0][$i]->predefined != '' && $form_data[0][$i]->ftype != 'fapp')
                    $form_data[0][$i]->predefined = __($form_data[0][$i]->predefined,'appointment-hour-booking');

                if ($form_data[0][$i]->ftype == 'fCommentArea')
                    $form_data[0][$i]->userhelp = $this->filter_allowed_tags(__($form_data[0][$i]->userhelp,'appointment-hour-booking'));
                else if ($form_data[0][$i]->ftype == 'fradio' || $form_data[0][$i]->ftype == 'fcheck' || $form_data[0][$i]->ftype == 'fdropdown')
                {
                        for ($j=0; $j < count($form_data[0][$i]->choices); $j++)
                            $form_data[0][$i]->choices[$j] = $this->filter_allowed_tags(__($form_data[0][$i]->choices[$j],'appointment-hour-booking'));
                }
                else if ($form_data[0][$i]->ftype == 'fapp')
                {
                    for ($j=0; $j < count($form_data[0][$i]->services); $j++)
                        $form_data[0][$i]->services[$j]->name = $this->filter_allowed_tags(__($form_data[0][$i]->services[$j]->name,'appointment-hour-booking'));
                    if (isset($form_data[0][$i]->emptySelect))
                        $form_data[0][$i]->emptySelect= $this->filter_allowed_tags(__($form_data[0][$i]->emptySelect,'appointment-hour-booking'));
                }
            }
            $str = json_encode($form_data);
        }
        return $str;
    }


    private function get_records_csv( $formid, $form_name = "" ) {
        global $wpdb;

        $saved_item = $this->item;
        $this->item = $formid;

        $rep_mode = get_option('cp_cpappb_rep_mode', 'new');
        $last_sent_id = get_option('cp_cpappb_last_sent_id_'.$formid, '0');

        if ($rep_mode === 'active') {
            $events = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM ".$wpdb->prefix."cpappbk_messages WHERE formid=%d AND notifyto<>%s ORDER BY id ASC",
                    $formid,
                    $this->blocked_by_admin_indicator
                )
            );
        } else {
            $events = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM ".$wpdb->prefix."cpappbk_messages WHERE formid=%d AND id>%d ORDER BY id ASC",
                    $formid,
                    $last_sent_id
                )
            );
        }

        if ($wpdb->num_rows <= 0) // if no rows, return empty
        {
            $this->item = $saved_item;
            return '';
        }

        if ($this->item)
        {
            $form = json_decode($this->cleanJSON($this->get_option('form_structure', CP_APPBOOK_DEFAULT_form_structure)));
            $form = $form[0];
        }
        else
            $form = array();

        $buffer = '';
        if ($this->include_user_data_csv)
            $fields = array("Submission ID", "Form", "Time", "IP Address", "email");
        else
            $fields = array("Submission ID", "Form", "Time", "email");

        $fields_exclude = explode(",",trim(get_option('cp_cpappb_bocsvexclude',"")));
        $fields_exclude_org = array();
        for($j=0; $j<count($fields_exclude); $j++)
        {
           $fields_exclude_org[] = (trim($fields_exclude[$j]));
           $fields_exclude[$j] = strtolower(trim($fields_exclude[$j]));
        }

        $fields = array_values(array_diff($fields, $fields_exclude_org));

        $newfields = array();
        for($j=0; $j<count($fields); $j++)
           if (!in_array($fields[$j],$fields_exclude))
               $newfields[] = $fields[$j];
        $fields = $newfields;

        $today = gmdate("Y-m-d", current_time('timestamp'));
        $values = array();

        foreach ($events as $item)
        {
            if ($item->posted_data)
                $data = unserialize($item->posted_data);
            else
                $data = array();

            // In 'active' mode, include only submissions with at least one active, upcoming booking
            if ($rep_mode === 'active') {
                $has_active_booking = false;
                if (isset($data["apps"]) && is_array($data["apps"])) {
                    foreach ($data["apps"] as $app) {
                        $app_status = isset($app["cancelled"]) ? $app["cancelled"] : '';
                        $is_cancelled = in_array($app_status, array('Cancelled', 'Cancelled by customer', 'Rejected'), true);
                        $is_upcoming = !empty($app["date"]) && $app["date"] >= $today;

                        if (!$is_cancelled && $is_upcoming) {
                            $has_active_booking = true;
                            break;
                        }
                    }
                }
                if (!$has_active_booking) {
                    continue;
                }
            }

            $value = array();
            if (in_array('Submission ID',$fields)) $value[] = $item->id;
            if (in_array('Form',$fields)) $value[] = $this->get_option('form_name','');
            if (in_array('Time',$fields)) $value[] = $item->time;
            if ($this->include_user_data_csv)
                if (in_array('IP Address',$fields)) $value[] = $item->ipaddr;
            if (in_array('email',$fields)) $value[] = sanitize_email($item->notifyto);

            $last_sent_id = $item->id;

            $end = count($fields);
            for ($i=0; $i<$end; $i++)
            {
                if (isset($data[$fields[$i]]))
                    $d = $data[$fields[$i]];
                else if (!isset($value[$i]))
                    $d = "";
                else
                    $d = $value[$i];
                if (substr($fields[$i],0,strlen('app_status_')) == 'app_status_')
                {
                   $d = $data["apps"][ intval( substr($fields[$i],strlen('app_status_'))-1) ]["cancelled"];
                   if ($d == '')
                       $d = __('Approved','appointment-hour-booking');
                }
                $value[$i] = $d;
                unset($data[$fields[$i]]);
            }

            if (is_array($data)) foreach ($data as $k => $d)
                if ($k != 'apps' && $k != 'itemnumber' && !in_array(strtolower($k),$fields_exclude))
                {
                   $fields[] = $k;
                   if (substr($k,0,strlen('app_status_')) == 'app_status_')
                   {
                       $d = $data["apps"][ intval( substr($k,strlen('app_status_'))-1) ]["cancelled"];
                       if ($d == '')
                           $d = __('Approved','appointment-hour-booking');
                   }
                   $value[] = $d;
                }
            $values[] = $value;
        }

        // If no matching bookings remain after filtering, return empty so no blank CSV is sent
        if (empty($values)) {
            $this->item = $saved_item;
            return '';
        }

        if ($rep_mode !== 'active') {
            update_option('cp_cpappb_last_sent_id_'.$formid, $last_sent_id);
        }


        $separator = get_option('CP_APPB_CSV_SEPARATOR',",");
        if ($separator == '') $separator = ',';

        $end = count($fields);
        for ($i=0; $i<$end; $i++)
        {
            $hlabel = $this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $this->get_form_field_label($fields[$i],$form));
            $buffer .= '"'.str_replace('"','""', $hlabel).'"'.$separator;
        }
        $buffer .= "\n";
        foreach ($values as $item)
        {
            for ($i=0; $i<$end; $i++)
            {
                if (!isset($item[$i]))
                    $item[$i] = '';
                if (is_array($item[$i]))
                    $item[$i] = implode(',',$item[$i]);
                $item[$i] = $this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $item[$i]);
                $buffer .= '"'.str_replace('"','""', $item[$i]).'"'.$separator;
            }
            $buffer .= "\n";
        }

        $this->item = $saved_item;

        return $buffer;

    }

    private function check_reports( $skip_verification = false ) {
        global $wpdb;

        $last_verified = get_option( 'cp_cpappb_last_verified', '' );
        if ( $skip_verification || $last_verified == '' || $last_verified < gmdate("Y-m-d H:i:s", strtotime("-1 minutes")) )  // verification to don't check too fast to avoid overloading the site
        {
            update_option('cp_cpappb_last_verified',gmdate("Y-m-d H:i:s"));
            
            $tmp_dir = ini_get('upload_tmp_dir') ? ini_get('upload_tmp_dir') : sys_get_temp_dir();

            // global reports for all forms
            if (get_option('cp_cpappb_rep_enable', 'no') == 'yes' && get_option('cp_cpappb_rep_days', '') != '' && get_option('cp_cpappb_rep_emails', '') != '' )
            {
                $formid = 0;
                $verify_after = gmdate("Y-m-d H:i:s", strtotime("-".get_option('cp_cpappb_rep_days', '')." days"));
                $last_sent = get_option('cp_cpappb_last_sent'.$formid, '');
                if ($last_sent == '' || $last_sent < $verify_after)  // check if this form needs to check for a new report
                {
                    update_option('cp_cpappb_last_sent'.$formid, gmdate("Y-m-d ".(get_option('cp_cpappb_rep_hour', '')<'10'?'0':'').get_option('cp_cpappb_rep_hour', '').":00:00"));
                    $text = '';
                    $forms = $wpdb->get_results("SELECT id,fp_from_email,form_name,rep_days,rep_hour,rep_emails,rep_subject,rep_emailformat,rep_message,rep_enable FROM ".$wpdb->prefix."cpappbk_forms");  
                    // " WHERE rep_emails<>'' AND rep_enable='yes'"
                    $attachments = array();
                    foreach ($forms as $form)  // for each form with the reports enabled
                    {
                        $csv = $this->get_records_csv($form->id, $form->form_name);
                        if ($csv != '')
                        {
                            $text = "- ".substr_count($csv,",\n\"").' submissions from '.$form->form_name."\n";
                            $filename = $this->generateSafeFileName(strtolower($form->form_name)).'_'.gmdate("m_d_y");
                            $filename = $tmp_dir . '/' . $filename . '.csv';
                            require_once ABSPATH . 'wp-admin/includes/file.php';
                            WP_Filesystem();
                            global $wp_filesystem;
                            $wp_filesystem->put_contents( $filename, $csv, FS_CHMOD_FILE );
                            $attachments[] = $filename;
                        }
                    }
                                    
                    $is_html_rep = ('html' == get_option('cp_cpappb_rep_emailformat',''));
                    $html_filter = function() { return 'text/html'; };
                    if ( $is_html_rep ) { add_filter( 'wp_mail_content_type', $html_filter ); }
                    
                    $headers_rep = array();
                    $headers_rep[] = "From: \"" . get_option('cp_cpappb_fp_from_email','') . "\" <" . get_option('cp_cpappb_fp_from_email','') . ">";
                    $headers_rep[] = "X-Mailer: PHP/" . phpversion();

                    if (count($attachments))
                        wp_mail( str_replace(" ","",str_replace(";",",",get_option('cp_cpappb_rep_emails',''))), get_option('cp_cpappb_rep_subject',''), get_option('cp_cpappb_rep_message','')."\n".$text, $headers_rep, @$attachments);
                        
                    if ( $is_html_rep ) { remove_filter( 'wp_mail_content_type', $html_filter ); }                                    
                                    
                                    
                    foreach ($attachments as $file)
                        wp_delete_file($file);                                      
                }
            }

            // reports for specific forms
            $forms = $wpdb->get_results("SELECT id,form_name,fp_from_email,rep_days,rep_hour,rep_emails,rep_subject,rep_emailformat,rep_message,rep_enable FROM ".$wpdb->prefix."cpappbk_forms WHERE rep_emails<>'' AND rep_enable='yes'"); 
            foreach ($forms as $form)  // for each form with the reports enabled
            {
                $formid = $form->id;
                $verify_after = gmdate("Y-m-d H:i:s", strtotime("-".$form->rep_days." days"));
                $last_sent = get_option('cp_cpappb_last_sent'.$formid, '');
                if ($skip_verification || $last_sent == '' || $last_sent < $verify_after)  // check if this form needs to check for a new report
                {
                    update_option('cp_cpappb_last_sent'.$formid, gmdate("Y-m-d ".($form->rep_hour<'10'?'0':'').$form->rep_hour.":00:00"));
                    $csv = $this->get_records_csv($formid, $form->form_name);
                    if ($csv != '')
                    {
                        $filename = $this->generateSafeFileName(strtolower($form->form_name)).'_'.gmdate("m_d_y");
                        $filename = $tmp_dir . '/'.$filename .'.csv';
                        require_once ABSPATH . 'wp-admin/includes/file.php';
                        WP_Filesystem();
                        global $wp_filesystem;
                        $wp_filesystem->put_contents( $filename, $csv, FS_CHMOD_FILE );
                        $attachments = array( $filename );
                        
                        $is_html_frep = ('html' == $form->rep_emailformat);
                        $html_filter = function() { return 'text/html'; };
                        if ( $is_html_frep ) { add_filter( 'wp_mail_content_type', $html_filter ); }
                        
                        $headers_frep = array();
                        $headers_frep[] = "From: \"" . $form->fp_from_email . "\" <" . $form->fp_from_email . ">";
                        $headers_frep[] = "X-Mailer: PHP/" . phpversion();

                        wp_mail( str_replace(" ","",str_replace(";",",",$form->rep_emails)), $form->rep_subject, $form->rep_message, $headers_frep, $attachments);
                                
                        if ( $is_html_frep ) { remove_filter( 'wp_mail_content_type', $html_filter ); }
                        
                        foreach ( $attachments as $file )
                            wp_delete_file( $file );                                  
                    }
                }
            } // end foreach
        } // end if
    }  // end check_reports function


    protected function iconv( $from, $to, $text ) {
        $text = trim( $text );
        if ( strlen( $text ) > 1 && ( in_array( substr( $text, 0, 1 ), array( '=', '@', '+' )) ) )
        {
                $text = chr( 9 ).$text;
        }
        if ( get_option( 'CP_APPB_CSV_CHARFIX', "" ) == "" && function_exists( 'iconv' ) )
            return iconv( $from, $to, $text );
        else
            return $text;
    }


    /**
     * Redirects once to the Quick Start Wizard immediately after first plugin activation.
     */
    public function handle_quickstart_activation_redirect() {
        if ( get_transient( 'cp_cpappb_activation_redirect' ) !== '1' ) {
            return;
        }
        delete_transient( 'cp_cpappb_activation_redirect' );

        if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash( $_GET['page'] ) ) === $this->menu_parameter ) {
            return;
        }

        wp_safe_redirect( admin_url( 'admin.php?page=' . $this->menu_parameter . '&quickstart=1' ) );
        exit;
    }

    /**
     * AJAX Handler: Dismiss the Quick Start Wizard so it will not auto-open again.
     */
    public function handle_quickstart_dismiss_ajax() {
        check_ajax_referer( 'cpappb_quickstart_wizard', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized access.', 'appointment-hour-booking' ) );
        }

        update_option( 'cp_cpappb_quickstart_pending', 'dismissed' );
        delete_transient( 'cp_cpappb_activation_redirect' );

        wp_send_json_success(
            array(
                'redirect' => admin_url( 'admin.php?page=' . $this->menu_parameter ),
            )
        );
    }

    /**
     * Helper: Create a Confirmation / Thank You Page and return its metadata array or WP_Error.
     */
    private function create_thankyou_page_internal( $page_title, $page_message, $requested_status = 'publish', $include_home_btn = true ) {
        $page_title = trim( (string) $page_title );
        if ( '' === $page_title ) {
            $page_title = __( 'Booking Confirmed — Thank You', 'appointment-hour-booking' );
        }

        $page_message = trim( (string) $page_message );
        if ( '' === $page_message ) {
            $page_message = __( 'Thank you for your booking! Your appointment request has been received and a confirmation email has been sent to your inbox.', 'appointment-hour-booking' );
        }

        $post_status = ( 'publish' === $requested_status && current_user_can( 'publish_pages' ) ) ? 'publish' : 'draft';
        $use_blocks  = ( function_exists( 'use_block_editor_for_post_type' ) && use_block_editor_for_post_type( 'page' ) );
        $paragraphs  = preg_split( '/\r\n|\r|\n/', $page_message );
        $blocks      = array();

        foreach ( $paragraphs as $para ) {
            $para = trim( (string) $para );
            if ( '' === $para ) {
                continue;
            }
            if ( $use_blocks ) {
                $blocks[] = "<!-- wp:paragraph -->\n<p>" . esc_html( $para ) . "</p>\n<!-- /wp:paragraph -->";
            } else {
                $blocks[] = '<p>' . esc_html( $para ) . '</p>';
            }
        }

        if ( $include_home_btn ) {
            $home_link  = esc_url( home_url( '/' ) );
            $home_label = esc_html__( 'Return to Home', 'appointment-hour-booking' );
            if ( $use_blocks ) {
                $blocks[] = "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"" . $home_link . "\">" . $home_label . "</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->";
            } else {
                $blocks[] = '<p><a class="button" href="' . $home_link . '">' . $home_label . '</a></p>';
            }
        }

        $inserted = wp_insert_post(
            array(
                'post_title'   => $page_title,
                'post_type'    => 'page',
                'post_content' => wp_slash( implode( "\n\n", $blocks ) ),
                'post_status'  => $post_status,
            ),
            true
        );

        if ( is_wp_error( $inserted ) || ! $inserted ) {
            return is_wp_error( $inserted )
                ? $inserted
                : new WP_Error( 'ahb_ty_create_failed', __( 'Could not create the Thank You page. Please try again.', 'appointment-hour-booking' ) );
        }

        $post_id   = intval( $inserted );
        $permalink = get_permalink( $post_id );

        return array(
            'post_id'     => $post_id,
            'post_title'  => $page_title,
            'post_status' => $post_status,
            'permalink'   => $permalink,
            'view_url'    => ( 'publish' === $post_status ) ? $permalink : get_preview_post_link( $post_id ),
            'edit_url'    => get_edit_post_link( $post_id, 'raw' ),
        );
    }

    /**
     * AJAX Handler: Save Quick Start Wizard Calendar, Services, Schedule, Notifications & Thank You Page.
     */
    public function handle_quickstart_save_ajax() {
        global $wpdb;
        check_ajax_referer( 'cpappb_quickstart_wizard', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized access.', 'appointment-hour-booking' ) );
        }

        $cal_name      = isset( $_POST['calendar_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['calendar_name'] ) ) ) : '';
        $form_title    = isset( $_POST['form_title'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['form_title'] ) ) ) : '';
        $form_desc     = isset( $_POST['form_desc'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['form_desc'] ) ) ) : '';
        $target_mode   = isset( $_POST['target_mode'] ) ? sanitize_key( wp_unslash( $_POST['target_mode'] ) ) : 'new';
        $target_cal_id = isset( $_POST['target_cal_id'] ) ? intval( $_POST['target_cal_id'] ) : 0;

        if ( '' === $cal_name ) {
            $cal_name = __( 'Booking Calendar', 'appointment-hour-booking' );
        }
        if ( '' === $form_title ) {
            $form_title = $cal_name;
        }

        // Parse services JSON
        $raw_services = isset( $_POST['services_json'] ) ? wp_unslash( $_POST['services_json'] ) : '[]';
        $decoded_svcs = json_decode( $raw_services, true );
        $services     = array();
        $max_capacity = 1;
        if ( is_array( $decoded_svcs ) ) {
            $idx = 1;
            foreach ( $decoded_svcs as $svc ) {
                if ( ! is_array( $svc ) ) {
                    continue;
                }
                $s_name = isset( $svc['name'] ) ? trim( sanitize_text_field( $svc['name'] ) ) : '';
                if ( '' === $s_name ) {
                    continue;
                }
                $s_dur   = isset( $svc['duration'] ) ? max( 5, min( 1440, intval( $svc['duration'] ) ) ) : 60;
                $s_price = isset( $svc['price'] ) ? max( 0, floatval( $svc['price'] ) ) : 0;
                $s_cap   = isset( $svc['capacity'] ) ? max( 1, min( 500, intval( $svc['capacity'] ) ) ) : 1;
                if ( $s_cap > $max_capacity ) {
                    $max_capacity = $s_cap;
                }
                $services[] = array(
                    'name'     => $s_name,
                    'price'    => $s_price,
                    'capacity' => $s_cap,
                    'duration' => $s_dur,
                    'pb'       => 0,
                    'pa'       => 0,
                    'ohindex'  => 0,
                    'idx'      => $idx++,
                );
            }
        }
        if ( empty( $services ) ) {
            $services[] = array(
                'name'     => __( 'Standard Appointment', 'appointment-hour-booking' ),
                'price'    => 25,
                'capacity' => 1,
                'duration' => 60,
                'pb'       => 0,
                'pa'       => 0,
                'ohindex'  => 0,
                'idx'      => 1,
            );
        }

        // Working days (7 booleans, Sun..Sat)
        $raw_wd        = isset( $_POST['working_days'] ) ? wp_unslash( $_POST['working_days'] ) : '';
        $decoded_wd    = json_decode( $raw_wd, true );
        $working_dates = array( false, true, true, true, true, true, false );
        if ( is_array( $decoded_wd ) && count( $decoded_wd ) === 7 ) {
            $any_day = false;
            for ( $w = 0; $w < 7; $w++ ) {
                $working_dates[ $w ] = ! empty( $decoded_wd[ $w ] );
                if ( $working_dates[ $w ] ) {
                    $any_day = true;
                }
            }
            if ( ! $any_day ) {
                $working_dates[1] = true;
            }
        }

        $open_h1       = isset( $_POST['open_h1'] ) ? max( 0, min( 23, intval( $_POST['open_h1'] ) ) ) : 9;
        $open_h2       = isset( $_POST['open_h2'] ) ? max( 1, min( 23, intval( $_POST['open_h2'] ) ) ) : 17;
        if ( $open_h2 <= $open_h1 ) {
            $open_h2 = min( 23, $open_h1 + 1 );
        }
        $military_time = ( isset( $_POST['military_time'] ) && intval( $_POST['military_time'] ) === 0 ) ? 0 : 1;
        $show_cost     = ! empty( $_POST['show_total_cost'] ) && intval( $_POST['show_total_cost'] ) === 1;
        $show_end_time = ! empty( $_POST['show_end_time'] ) && intval( $_POST['show_end_time'] ) === 1;
        $currency_sym  = isset( $_POST['currency_symbol'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['currency_symbol'] ) ) ) : '$';
        if ( '' === $currency_sym ) {
            $currency_sym = '$';
        }
        $cost_format   = ( '€' === $currency_sym ) ? '{0} €' : ( $currency_sym . ' {0}' );
        $show_quantity = ( $max_capacity > 1 );

        // Optional fields
        $inc_name  = ! empty( $_POST['include_name'] ) && intval( $_POST['include_name'] ) === 1;
        $inc_phone = ! empty( $_POST['include_phone'] ) && intval( $_POST['include_phone'] ) === 1;
        $inc_gdpr  = ! empty( $_POST['include_gdpr'] ) && intval( $_POST['include_gdpr'] ) === 1;

        // Build schema-valid form_structure array
        $fields   = array();
        $field_no = 1;
        $idx_pos  = 0;

        $fields[] = array(
            'form_identifier'     => '',
            'name'                => 'fieldname' . $field_no++,
            'shortlabel'          => '',
            'index'               => $idx_pos++,
            'ftype'               => 'fapp',
            'userhelp'            => '',
            'userhelpTooltip'     => false,
            'csslayout'           => '',
            'title'               => __( 'Select Service, Date & Time', 'appointment-hour-booking' ),
            'services'            => $services,
            'openhours'           => array(),
            'allOH'               => array(
                array(
                    'name'      => 'Default',
                    'openhours' => array(
                        array(
                            'type' => 'all',
                            'd'    => '',
                            'h1'   => $open_h1,
                            'm1'   => 0,
                            'h2'   => $open_h2,
                            'm2'   => 0,
                        ),
                    ),
                ),
            ),
            'dateFormat'          => 'mm/dd/yy',
            'showDropdown'        => false,
            'showTotalCost'       => $show_cost,
            'showTotalCostFormat' => $cost_format,
            'showEndTime'         => $show_end_time,
            'showQuantity'        => $show_quantity,
            'usedSlotsCheckbox'   => false,
            'avoidOverlaping'     => true,
            'emptySelectCheckbox' => false,
            'emptySelect'         => __( '-- Please select service --', 'appointment-hour-booking' ),
            'dropdownRange'       => '-10:+10',
            'working_dates'       => $working_dates,
            'numberOfMonths'      => 1,
            'maxNumberOfApp'      => 0,
            'firstDay'            => intval( get_option( 'start_of_week', 0 ) ),
            'minDate'             => '0',
            'maxDate'             => '',
            'defaultDate'         => '',
            'invalidDates'        => '',
            'tmpinvalidDates'     => array(),
            'required'            => true,
            'bSlotsCheckbox'      => true,
            'bSlots'              => 30,
            'militaryTime'        => $military_time,
            'autonum'             => count( $services ),
            'autonumStaff'        => 0,
            'quantityMin'         => 1,
        );

        if ( $inc_name ) {
            $fields[] = array(
                'form_identifier' => '',
                'name'            => 'fieldname' . $field_no++,
                'shortlabel'      => __( 'Name', 'appointment-hour-booking' ),
                'index'           => $idx_pos++,
                'ftype'           => 'ftext',
                'userhelp'        => '',
                'userhelpTooltip' => false,
                'csslayout'       => '',
                'title'           => __( 'Full Name', 'appointment-hour-booking' ),
                'predefined'      => '',
                'predefinedClick' => false,
                'required'        => true,
                'size'            => 'large',
                'minlength'       => '',
                'maxlength'       => '',
                'equalTo'         => '',
            );
        }

        $email_field_name = 'fieldname' . $field_no++;
        $fields[]         = array(
            'form_identifier' => '',
            'name'            => $email_field_name,
            'shortlabel'      => __( 'Email', 'appointment-hour-booking' ),
            'index'           => $idx_pos++,
            'ftype'           => 'femail',
            'userhelp'        => '',
            'userhelpTooltip' => false,
            'csslayout'       => '',
            'title'           => __( 'Email', 'appointment-hour-booking' ),
            'predefined'      => '',
            'predefinedClick' => false,
            'required'        => true,
            'size'            => 'large',
            'equalTo'         => '',
        );

        if ( $inc_phone ) {
            $fields[] = array(
                'form_identifier' => '',
                'name'            => 'fieldname' . $field_no++,
                'shortlabel'      => __( 'Phone', 'appointment-hour-booking' ),
                'index'           => $idx_pos++,
                'ftype'           => 'ftext',
                'userhelp'        => '',
                'userhelpTooltip' => false,
                'csslayout'       => '',
                'title'           => __( 'Phone Number', 'appointment-hour-booking' ),
                'predefined'      => '',
                'predefinedClick' => false,
                'required'        => false,
                'size'            => 'large',
                'minlength'       => '',
                'maxlength'       => '',
                'equalTo'         => '',
            );
        }

        if ( $inc_gdpr ) {
            $fields[] = array(
                'form_identifier' => '',
                'name'            => 'fieldname' . $field_no++,
                'shortlabel'      => __( 'Consent', 'appointment-hour-booking' ),
                'index'           => $idx_pos++,
                'ftype'           => 'facceptance',
                'userhelp'        => '',
                'userhelpTooltip' => false,
                'csslayout'       => '',
                'title'           => __( 'I agree to the terms and privacy policy', 'appointment-hour-booking' ),
                'value'           => __( 'I accept', 'appointment-hour-booking' ),
                'url'             => function_exists( 'get_privacy_policy_url' ) ? (string) get_privacy_policy_url() : '',
                'message'         => '',
                'required'        => true,
            );
        }

        $form_meta = array(
            'title'        => $form_title,
            'description'  => $form_desc,
            'formlayout'   => 'top_aligned',
            'formtemplate' => 'ahb_m5',
            'evalequations'=> 1,
            'autocomplete' => 1,
            'autofocus'    => false,
        );

        $form_structure_json = wp_json_encode( array( $fields, array( $form_meta ) ) );

        // Notifications
        $default_admin_email = get_option( 'admin_email' );
        if ( ! is_email( $default_admin_email ) ) {
            $default_admin_email = get_the_author_meta( 'user_email', get_current_user_id() );
        }
        $admin_email    = isset( $_POST['admin_email'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['admin_email'] ) ) ) : $default_admin_email;
        $from_email     = isset( $_POST['from_email'] ) ? trim( sanitize_email( wp_unslash( $_POST['from_email'] ) ) ) : $default_admin_email;
        $from_name      = isset( $_POST['from_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['from_name'] ) ) ) : get_bloginfo( 'name' );
        $send_user_copy = ( ! empty( $_POST['send_user_copy'] ) && intval( $_POST['send_user_copy'] ) === 1 ) ? 'true' : 'false';

        if ( '' === $admin_email ) {
            $admin_email = $default_admin_email;
        }
        if ( '' === $from_email ) {
            $from_email = $default_admin_email;
        }

        // Confirmation / Thank You Page resolution
        $ty_mode       = isset( $_POST['ty_mode'] ) ? sanitize_key( wp_unslash( $_POST['ty_mode'] ) ) : 'create';
        $return_url    = home_url( '/' );
        $ty_page_info  = null;

        if ( 'create' === $ty_mode ) {
            if ( ! current_user_can( 'edit_pages' ) ) {
                wp_send_json_error( __( 'You do not have permission to create a Thank You page.', 'appointment-hour-booking' ) );
            }
            $ty_title   = isset( $_POST['ty_title'] ) ? sanitize_text_field( wp_unslash( $_POST['ty_title'] ) ) : '';
            $ty_message = isset( $_POST['ty_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ty_message'] ) ) : '';
            $ty_status  = isset( $_POST['ty_status'] ) ? sanitize_key( wp_unslash( $_POST['ty_status'] ) ) : 'publish';
            $ty_home    = ! empty( $_POST['ty_home_btn'] ) && intval( $_POST['ty_home_btn'] ) === 1;

            $ty_res = $this->create_thankyou_page_internal( $ty_title, $ty_message, $ty_status, $ty_home );
            if ( is_wp_error( $ty_res ) ) {
                wp_send_json_error( $ty_res->get_error_message() );
            }
            $ty_page_info = $ty_res;
            $return_url   = $ty_res['permalink'];
        } elseif ( 'existing' === $ty_mode ) {
            $ty_page_id = isset( $_POST['ty_page_id'] ) ? intval( $_POST['ty_page_id'] ) : 0;
            if ( $ty_page_id > 0 && get_post( $ty_page_id ) ) {
                $return_url = get_permalink( $ty_page_id );
            }
        } elseif ( 'custom' === $ty_mode ) {
            $custom_url = isset( $_POST['ty_custom_url'] ) ? trim( esc_url_raw( wp_unslash( $_POST['ty_custom_url'] ) ) ) : '';
            if ( '' !== $custom_url ) {
                $return_url = $custom_url;
            }
        }

        // Prepare database payload for cpappbk_forms
        $table_forms = $wpdb->prefix . $this->table_items;
        $form_row_data = array(
            'form_name'               => $cal_name,
            'form_structure'          => $form_structure_json,
            'calendar_language'       => '',
            'date_format'             => 'mm/dd/yy',
            'product_name'            => $cal_name,
            'pay_later_label'         => __( 'Pay later', 'appointment-hour-booking' ),
            'defaultstatus'           => '',
            'defaultpaidstatus'       => '',
            'fp_from_email'           => $from_email,
            'fp_from_name'            => $from_name,
            'fp_destination_emails'   => $admin_email,
            'fp_subject'              => sprintf( __( 'New booking: %s', 'appointment-hour-booking' ), $cal_name ),
            'fp_inc_additional_info'  => defined( 'CP_APPBOOK_DEFAULT_fp_inc_additional_info' ) ? CP_APPBOOK_DEFAULT_fp_inc_additional_info : 'true',
            'fp_return_page'          => sanitize_text_field( $return_url ),
            'fp_message'              => defined( 'CP_APPBOOK_DEFAULT_fp_message' ) ? CP_APPBOOK_DEFAULT_fp_message : "The following booking has been received:\n\n%INFO%",
            'fp_emailformat'          => defined( 'CP_APPBOOK_DEFAULT_email_format' ) ? CP_APPBOOK_DEFAULT_email_format : 'text',
            'fp_emailfrommethod'      => 'fixed',
            'fp_emailtomethod'        => 'fixed',
            'cu_enable_copy_to_user'  => $send_user_copy,
            'cu_user_email_field'     => $email_field_name,
            'cu_subject'              => sprintf( __( 'Booking confirmation — %s', 'appointment-hour-booking' ), $cal_name ),
            'cu_message'              => defined( 'CP_APPBOOK_DEFAULT_cu_message' ) ? CP_APPBOOK_DEFAULT_cu_message : "Thank you for your booking. Here are your appointment details:\n\n%INFO%",
            'cu_emailformat'          => defined( 'CP_APPBOOK_DEFAULT_email_format' ) ? CP_APPBOOK_DEFAULT_email_format : 'text',
            'vs_text_maxapp'          => defined( 'CP_APPBOOK_DEFAULT_vs_text_maxapp' ) ? CP_APPBOOK_DEFAULT_vs_text_maxapp : 'The maximum number of appointments allowed is {0}.',
            'vs_text_is_required'     => defined( 'CP_APPBOOK_DEFAULT_vs_text_is_required' ) ? CP_APPBOOK_DEFAULT_vs_text_is_required : 'This field is required.',
            'vs_text_is_email'        => defined( 'CP_APPBOOK_DEFAULT_vs_text_is_email' ) ? CP_APPBOOK_DEFAULT_vs_text_is_email : 'Please enter a valid email address.',
            'vs_text_datemmddyyyy'    => defined( 'CP_APPBOOK_DEFAULT_vs_text_datemmddyyyy' ) ? CP_APPBOOK_DEFAULT_vs_text_datemmddyyyy : 'Please enter a valid date with this format(mm/dd/yyyy)',
            'vs_text_dateddmmyyyy'    => defined( 'CP_APPBOOK_DEFAULT_vs_text_dateddmmyyyy' ) ? CP_APPBOOK_DEFAULT_vs_text_dateddmmyyyy : 'Please enter a valid date with this format(dd/mm/yyyy)',
            'vs_text_number'          => defined( 'CP_APPBOOK_DEFAULT_vs_text_number' ) ? CP_APPBOOK_DEFAULT_vs_text_number : 'Please enter a valid number.',
            'vs_text_digits'          => defined( 'CP_APPBOOK_DEFAULT_vs_text_digits' ) ? CP_APPBOOK_DEFAULT_vs_text_digits : 'Please enter only digits.',
            'vs_text_max'             => defined( 'CP_APPBOOK_DEFAULT_vs_text_max' ) ? CP_APPBOOK_DEFAULT_vs_text_max : 'Please enter a value less than or equal to {0}.',
            'vs_text_min'             => defined( 'CP_APPBOOK_DEFAULT_vs_text_min' ) ? CP_APPBOOK_DEFAULT_vs_text_min : 'Please enter a value greater than or equal to {0}.',
            'vs_text_pageof'          => 'Page {0} of {0}',
            'vs_text_submitbtn'       => __( 'Book Now', 'appointment-hour-booking' ),
            'vs_text_previousbtn'     => __( 'Previous', 'appointment-hour-booking' ),
            'vs_text_nextbtn'         => __( 'Next', 'appointment-hour-booking' ),
            'vs_text_quantity'        => __( 'Quantity', 'appointment-hour-booking' ),
            'vs_text_cancel'          => __( 'Cancel', 'appointment-hour-booking' ),
            'vs_text_cost'            => __( 'Cost', 'appointment-hour-booking' ),
            'vs_text_nomore'          => __( 'No more slots available.', 'appointment-hour-booking' ),
            'vs_text_nmore'           => __( 'Selected time is no longer available. Please select a different time.', 'appointment-hour-booking' ),
            'rep_enable'              => 'no',
            'rep_days'                => '1',
            'rep_hour'                => '0',
            'rep_emails'              => '',
            'rep_subject'             => 'Submissions report...',
            'rep_emailformat'         => 'text',
            'rep_message'             => 'Attached you will find the data from the form submissions.',
            'cv_enable_captcha'       => 'false',
            'cv_width'                => defined( 'CP_APPBOOK_DEFAULT_cv_width' ) ? CP_APPBOOK_DEFAULT_cv_width : '180',
            'cv_height'               => defined( 'CP_APPBOOK_DEFAULT_cv_height' ) ? CP_APPBOOK_DEFAULT_cv_height : '60',
            'cv_chars'                => defined( 'CP_APPBOOK_DEFAULT_cv_chars' ) ? CP_APPBOOK_DEFAULT_cv_chars : '5',
            'cv_font'                 => defined( 'CP_APPBOOK_DEFAULT_cv_font' ) ? CP_APPBOOK_DEFAULT_cv_font : 'font-1.ttf',
            'cv_min_font_size'        => defined( 'CP_APPBOOK_DEFAULT_cv_min_font_size' ) ? CP_APPBOOK_DEFAULT_cv_min_font_size : '25',
            'cv_max_font_size'        => defined( 'CP_APPBOOK_DEFAULT_cv_max_font_size' ) ? CP_APPBOOK_DEFAULT_cv_max_font_size : '35',
            'cv_noise'                => defined( 'CP_APPBOOK_DEFAULT_cv_noise' ) ? CP_APPBOOK_DEFAULT_cv_noise : '200',
            'cv_noise_length'         => defined( 'CP_APPBOOK_DEFAULT_cv_noise_length' ) ? CP_APPBOOK_DEFAULT_cv_noise_length : '4',
            'cv_background'           => defined( 'CP_APPBOOK_DEFAULT_cv_background' ) ? CP_APPBOOK_DEFAULT_cv_background : 'ffffff',
            'cv_border'               => defined( 'CP_APPBOOK_DEFAULT_cv_border' ) ? CP_APPBOOK_DEFAULT_cv_border : '000000',
            'cv_text_enter_valid_captcha' => defined( 'CP_APPBOOK_DEFAULT_cv_text_enter_valid_captcha' ) ? CP_APPBOOK_DEFAULT_cv_text_enter_valid_captcha : 'Please enter a valid captcha code.',
        );

        $saved_cal_id = 0;
        if ( 'update' === $target_mode && $target_cal_id > 0 ) {
            $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table_forms} WHERE id = %d", $target_cal_id ) );
            if ( $exists ) {
                $ok = $wpdb->update( $table_forms, $form_row_data, array( 'id' => $target_cal_id ) );
                if ( false === $ok ) {
                    wp_send_json_error( __( 'Database error while updating the booking calendar.', 'appointment-hour-booking' ) );
                }
                $saved_cal_id = $target_cal_id;
            }
        }

        if ( $saved_cal_id <= 0 ) {
            $inserted_ok = $wpdb->insert( $table_forms, $form_row_data );
            if ( false === $inserted_ok ) {
                wp_send_json_error( __( 'Database error while creating the booking calendar.', 'appointment-hour-booking' ) );
            }
            $saved_cal_id = intval( $wpdb->insert_id );
        }

        update_option( 'cp_cpappb_quickstart_pending', 'done' );
        delete_transient( 'cp_cpappb_activation_redirect' );

        wp_send_json_success(
            array(
                'cal_id'        => $saved_cal_id,
                'calendar_name' => $cal_name,
                'shortcode'     => '[' . $this->shorttag . ' id="' . $saved_cal_id . '"]',
                'edit_cal_url'  => admin_url( 'admin.php?page=' . $this->menu_parameter . '&cal=' . $saved_cal_id ),
                'return_url'    => $return_url,
                'thankyou_page' => $ty_page_info,
            )
        );
    }

    /**
     * AJAX Handler: Publish the Quick Start Calendar using the built-in publish_on() workflow.
     */
    public function handle_quickstart_publish_ajax() {
        check_ajax_referer( 'cpappb_quickstart_wizard', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized access.', 'appointment-hour-booking' ) );
        }

        $cal_id = isset( $_POST['cal_id'] ) ? intval( $_POST['cal_id'] ) : 0;
        if ( $cal_id <= 0 ) {
            wp_send_json_error( __( 'Invalid calendar ID.', 'appointment-hour-booking' ) );
        }

        $this->item     = $cal_id;
        $shortcode      = '[' . $this->shorttag . ' id="' . $cal_id . '"]';
        $whereto        = isset( $_POST['whereto'] ) ? sanitize_text_field( wp_unslash( $_POST['whereto'] ) ) : '0';
        $publishpage    = isset( $_POST['publishpage'] ) ? intval( $_POST['publishpage'] ) : 0;
        $publishpost    = isset( $_POST['publishpost'] ) ? intval( $_POST['publishpost'] ) : 0;
        $posttitle      = isset( $_POST['posttitle'] ) ? sanitize_text_field( wp_unslash( $_POST['posttitle'] ) ) : __( 'Book an Appointment', 'appointment-hour-booking' );
        $publishstatus  = ( isset( $_POST['publishstatus'] ) && 'draft' === sanitize_key( wp_unslash( $_POST['publishstatus'] ) ) ) ? 'draft' : 'publish';
        $insertposition = ( isset( $_POST['insertposition'] ) && 'bottom' === sanitize_key( wp_unslash( $_POST['insertposition'] ) ) ) ? 'bottom' : 'top';

        $this->publish_on( $whereto, $publishpage, $publishpost, $shortcode, $posttitle, $publishstatus, $insertposition );

        if ( empty( $this->wizard_result['success'] ) ) {
            $err = ! empty( $this->wizard_result['error'] )
                ? $this->wizard_result['error']
                : __( 'Could not publish the booking form. Please try again.', 'appointment-hour-booking' );
            wp_send_json_error( $err );
        }

        wp_send_json_success( $this->wizard_result );
    }

    /**
     * AJAX Handler: Create a Confirmation / Thank You Page and Optionally Save Its URL to the Calendar
     */
    public function handle_create_thankyou_page_ajax() {
        global $wpdb;

        $form_id = isset( $_POST['cal_id'] ) ? intval( $_POST['cal_id'] ) : 0;
        check_ajax_referer( 'cpappb_actions_admin_form_' . $form_id, 'nonce' );

        if ( ! current_user_can( 'edit_pages' ) || ! $this->check_current_user_access_settings( $form_id ) ) {
            wp_send_json_error( __( 'You do not have permission to create pages.', 'appointment-hour-booking' ) );
        }

        $page_title = isset( $_POST['page_title'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['page_title'] ) ) ) : '';
        if ( '' === $page_title ) {
            $page_title = __( 'Booking Confirmed — Thank You', 'appointment-hour-booking' );
        }

        $page_message = isset( $_POST['page_message'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['page_message'] ) ) ) : '';
        if ( '' === $page_message ) {
            $page_message = __( 'Thank you for your booking! Your appointment request has been received and a confirmation email has been sent to your inbox.', 'appointment-hour-booking' );
        }

        $requested_status = isset( $_POST['page_status'] ) ? sanitize_key( wp_unslash( $_POST['page_status'] ) ) : 'publish';
        $post_status      = ( 'publish' === $requested_status && current_user_can( 'publish_pages' ) ) ? 'publish' : 'draft';
        $include_home_btn = ! empty( $_POST['include_home_btn'] ) && intval( $_POST['include_home_btn'] ) === 1;
        $save_to_form     = ! empty( $_POST['save_to_form'] ) && intval( $_POST['save_to_form'] ) === 1;

        $use_blocks = ( function_exists( 'use_block_editor_for_post_type' ) && use_block_editor_for_post_type( 'page' ) );
        $paragraphs = preg_split( '/\r\n|\r|\n/', $page_message );
        $blocks     = array();

        foreach ( $paragraphs as $para ) {
            $para = trim( (string) $para );
            if ( '' === $para ) {
                continue;
            }
            if ( $use_blocks ) {
                $blocks[] = "<!-- wp:paragraph -->\n<p>" . esc_html( $para ) . "</p>\n<!-- /wp:paragraph -->";
            } else {
                $blocks[] = '<p>' . esc_html( $para ) . '</p>';
            }
        }

        if ( $include_home_btn ) {
            $home_link  = esc_url( home_url( '/' ) );
            $home_label = esc_html__( 'Return to Home', 'appointment-hour-booking' );
            if ( $use_blocks ) {
                $blocks[] = "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"" . $home_link . "\">" . $home_label . "</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->";
            } else {
                $blocks[] = '<p><a class="button" href="' . $home_link . '">' . $home_label . '</a></p>';
            }
        }

        $post_content = implode( "\n\n", $blocks );

        $inserted = wp_insert_post(
            array(
                'post_title'   => $page_title,
                'post_type'    => 'page',
                'post_content' => wp_slash( $post_content ),
                'post_status'  => $post_status,
            ),
            true
        );

        if ( is_wp_error( $inserted ) || ! $inserted ) {
            wp_send_json_error(
                is_wp_error( $inserted )
                    ? $inserted->get_error_message()
                    : __( 'Could not create the Thank You page. Please try again.', 'appointment-hour-booking' )
            );
        }

        $post_id   = intval( $inserted );
        $permalink = get_permalink( $post_id );
        $view_url  = ( 'publish' === $post_status ) ? $permalink : get_preview_post_link( $post_id );
        $edit_url  = get_edit_post_link( $post_id, 'raw' );

        $saved_to_form = false;
        if ( $save_to_form && $form_id > 0 && ! empty( $permalink ) ) {
            $updated = $wpdb->update(
                $wpdb->prefix . $this->table_items,
                array( 'fp_return_page' => sanitize_text_field( $permalink ) ),
                array( 'id' => $form_id ),
                array( '%s' ),
                array( '%d' )
            );
            $saved_to_form = ( false !== $updated );
        }

        wp_send_json_success(
            array(
                'post_id'       => $post_id,
                'post_title'    => $page_title,
                'post_status'   => $post_status,
                'permalink'     => $permalink,
                'view_url'      => $view_url,
                'edit_url'      => $edit_url,
                'saved_to_form' => $saved_to_form,
            )
        );
    }

    /**
     * AJAX Handler: Rename a Booking Calendar Form Inline
     */
    public function handle_rename_form_ajax() {
        global $wpdb;
        check_ajax_referer( 'cpappb_actions_list', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized access.', 'appointment-hour-booking' ) );
        }

        $form_id   = isset( $_POST['form_id'] ) ? intval( $_POST['form_id'] ) : 0;
        $form_name = isset( $_POST['form_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['form_name'] ) ) ) : '';

        if ( $form_id <= 0 ) {
            wp_send_json_error( __( 'Invalid calendar ID.', 'appointment-hour-booking' ) );
        }
        if ( '' === $form_name ) {
            wp_send_json_error( __( 'Calendar name cannot be empty.', 'appointment-hour-booking' ) );
        }

        $updated = $wpdb->update(
            $wpdb->prefix . 'cpappbk_forms',
            array( 'form_name' => $form_name ),
            array( 'id' => $form_id ),
            array( '%s' ),
            array( '%d' )
        );

        if ( false === $updated ) {
            wp_send_json_error( __( 'Database error while renaming calendar.', 'appointment-hour-booking' ) );
        }

        wp_send_json_success(
            array(
                'id'        => $form_id,
                'form_name' => $form_name,
            )
        );
    }

    /**
     * AJAX Handler: Immediately Activate or Deactivate an Add-On
     */
    public function handle_toggle_addon_ajax() {
        check_ajax_referer( 'cpappb_actions_list', 'nonce' );

        if ( ! current_user_can( 'edit_pages' ) && ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized access.', 'appointment-hour-booking' ) );
        }

        $addon_id = isset( $_POST['addon_id'] ) ? sanitize_text_field( wp_unslash( $_POST['addon_id'] ) ) : '';
        if ( '' === $addon_id ) {
            wp_send_json_error( __( 'Invalid add-on identifier.', 'appointment-hour-booking' ) );
        }

        $enabled = ( isset( $_POST['enabled'] ) && intval( $_POST['enabled'] ) === 1 );

        $active_list = get_option( 'cpappb_addons_active_list', array() );
        if ( ! is_array( $active_list ) ) {
            $active_list = array();
        }

        if ( $enabled ) {
            if ( ! in_array( $addon_id, $active_list, true ) ) {
                $active_list[] = $addon_id;
            }
        } else {
            $active_list = array_values( array_diff( $active_list, array( $addon_id ) ) );
        }

        update_option( 'cpappb_addons_active_list', $active_list );

        wp_send_json_success(
            array(
                'addon_id' => $addon_id,
                'enabled'  => $enabled,
                'message'  => $enabled
                    ? __( 'Add-on enabled.', 'appointment-hour-booking' )
                    : __( 'Add-on disabled.', 'appointment-hour-booking' ),
            )
        );
    }

    /**
     * AJAX Handler: Persist AI Reply Assistant Opt-In State (Off / On)
     * Site-wide option: restricted strictly to Administrators (manage_options).
     */
    public function handle_toggle_ai_reply_ajax() {
        check_ajax_referer( 'cpappb_reply_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized access. Only site administrators can change this setting.', 'appointment-hour-booking' ), 403 );
        }

        $enabled = ( isset( $_POST['enabled'] ) && intval( $_POST['enabled'] ) === 1 ) ? '1' : '0';
        update_option( 'cpappb_ai_reply_enabled', $enabled );

        wp_send_json_success( array( 'enabled' => ( $enabled === '1' ) ) );
    }

    /**
     * AJAX Handler: Generate Reply with Free Keyless AI (Pollinations.ai)
     * Requires full calendar write/settings authorization (excludes read-only cp_user_access members).
     */
    public function handle_generate_ai_reply_ajax() {
        check_ajax_referer( 'cpappb_reply_nonce', 'nonce' );

        $cal_id = isset( $_POST['cal_id'] ) ? intval( $_POST['cal_id'] ) : 0;
        if ( ! $this->check_current_user_access_settings( $cal_id ) ) {
            wp_send_json_error( __( 'Unauthorized access.', 'appointment-hour-booking' ), 403 );
        }

        if ( get_option( 'cpappb_ai_reply_enabled', '0' ) !== '1' ) {
            wp_send_json_error( __( 'AI Reply Assistant is disabled. Please turn it on first.', 'appointment-hour-booking' ) );
        }

        if ( class_exists( 'CP_AppBooking_GDPR' ) ) {
            $ai_gdpr_mode = CP_AppBooking_GDPR::get_setting( 'ai_gdpr_mode', 'redact' );
            if ( $ai_gdpr_mode === 'block' ) {
                wp_send_json_error( __( 'External AI transmission is disabled in GDPR & Privacy Settings.', 'appointment-hour-booking' ) );
            }
        }

        $original_message = isset( $_POST['original_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['original_message'] ) ) : '';
        $instructions     = isset( $_POST['instructions'] ) && trim( $_POST['instructions'] ) !== ''
            ? sanitize_text_field( wp_unslash( $_POST['instructions'] ) )
            : 'Write a polite, helpful, and professional reply regarding their appointment booking.';

        if ( empty( $original_message ) ) {
            wp_send_json_error( __( 'Original booking message is empty.', 'appointment-hour-booking' ) );
        }

        $site_name     = get_bloginfo( 'name' );
        $system_prompt = "You are a helpful customer support and booking assistant for '{$site_name}'. "
                       . "Draft a direct email reply to the customer's booking submission below. "
                       . "Follow the same language used by the customer unless instructed otherwise. "
                       . "Output ONLY the email body text without a 'Subject:' line.";

        $prompt_message = $original_message;
        if ( class_exists( 'CP_AppBooking_GDPR' ) && CP_AppBooking_GDPR::get_setting( 'ai_gdpr_mode', 'redact' ) === 'redact' ) {
            $prompt_message = CP_AppBooking_GDPR::sanitize_for_ai( $original_message );
        }
        $user_prompt = "Customer Booking Submission:\n{$prompt_message}\n\nAdmin Instructions for Reply:\n{$instructions}";

        $url = 'https://text.pollinations.ai/' . rawurlencode( $system_prompt . "\n\n" . $user_prompt );

        $response = wp_remote_get( $url, array(
            'timeout' => 30,
            'headers' => array(
                'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . get_site_url(),
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            wp_send_json_error( 'Error connecting to AI service: ' . $response->get_error_message() );
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body        = wp_remote_retrieve_body( $response );

        if ( $status_code !== 200 || empty( trim( $body ) ) ) {
            wp_send_json_error( 'AI service is temporarily busy (HTTP ' . $status_code . '). Please try again.' );
        }

        wp_send_json_success( array( 'reply' => trim( $body ) ) );
    }


    /**
     * AJAX Handler: Send Email Reply & Log it in the Database
     * Enforces strict calendar write/settings authorization and locks recipient to the booking's stored customer email.
     */
    public function handle_send_reply_ajax() {
        global $wpdb;
        check_ajax_referer( 'cpappb_reply_nonce', 'nonce' );

        $message_id   = isset( $_POST['message_id'] ) ? intval( $_POST['message_id'] ) : 0;
        $requested_to = isset( $_POST['to_email'] ) ? sanitize_email( wp_unslash( $_POST['to_email'] ) ) : '';
        $subject      = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
        $reply_body   = isset( $_POST['reply_body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reply_body'] ) ) : '';

        if ( $message_id <= 0 ) {
            wp_send_json_error( __( 'Invalid booking record.', 'appointment-hour-booking' ), 400 );
        }

        $msg_row = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}cpappbk_messages WHERE id = %d",
            $message_id
        ) );

        if ( ! $msg_row ) {
            wp_send_json_error( __( 'Booking record not found.', 'appointment-hour-booking' ), 404 );
        }

        $form_id = intval( $msg_row->formid );
        if ( $form_id <= 0 || ! $this->check_current_user_access_settings( $form_id ) ) {
            wp_send_json_error( __( 'Unauthorized access.', 'appointment-hour-booking' ), 403 );
        }

        // Prevent open mail relay: recipient must come from the booking's stored notifyto email
        if ( $msg_row->notifyto === $this->blocked_by_admin_indicator ) {
            wp_send_json_error( __( 'Cannot send a reply to an admin-blocked slot.', 'appointment-hour-booking' ), 400 );
        }

        $allowed_emails = array();
        foreach ( explode( ',', (string) $msg_row->notifyto ) as $raw_addr ) {
            $clean_addr = sanitize_email( trim( $raw_addr ) );
            if ( is_email( $clean_addr ) ) {
                $allowed_emails[ strtolower( $clean_addr ) ] = $clean_addr;
            }
        }
        // Fallback for legacy bookings where notifyto was empty and customer email appears in the stored submission body
        if ( empty( $allowed_emails ) && preg_match( '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', (string) $msg_row->data, $em_match ) ) {
            $fallback_addr = sanitize_email( $em_match[0] );
            if ( is_email( $fallback_addr ) ) {
                $allowed_emails[ strtolower( $fallback_addr ) ] = $fallback_addr;
            }
        }

        if ( empty( $allowed_emails ) ) {
            wp_send_json_error( __( 'This booking does not have a valid customer email address.', 'appointment-hour-booking' ), 400 );
        }

        if ( '' !== $requested_to ) {
            $req_key = strtolower( $requested_to );
            if ( ! isset( $allowed_emails[ $req_key ] ) ) {
                wp_send_json_error( __( 'Recipient email must match the customer email stored on this booking.', 'appointment-hour-booking' ), 403 );
            }
            $to_email = $allowed_emails[ $req_key ];
        } else {
            $to_email = reset( $allowed_emails );
        }

        if ( empty( $subject ) || empty( $reply_body ) ) {
            wp_send_json_error( __( 'Subject and message body are required.', 'appointment-hour-booking' ), 400 );
        }

        $from_email = get_option( 'admin_email' );
        $from_name  = get_bloginfo( 'name' );

        $this->setId( $form_id );
        $configured_from = trim( $this->get_option( 'fp_from_email', '' ) );
        if ( is_email( $configured_from ) ) {
            $from_email = $configured_from;
        }
        $configured_name = trim( $this->get_option( 'fp_from_name', '' ) );
        if ( ! empty( $configured_name ) ) {
            $from_name = $configured_name;
        }

        $safe_from_name = trim( str_replace( array( "\r", "\n", '"' ), '', (string) $from_name ) );
        $headers        = array(
            'Content-Type: text/plain; charset=UTF-8',
            'From: "' . $safe_from_name . '" <' . $from_email . '>',
        );

        $sent = wp_mail( $to_email, $subject, $reply_body, $headers );

        if ( ! $sent ) {
            wp_send_json_error( __( 'wp_mail() failed to send the email. Please check your SMTP settings.', 'appointment-hour-booking' ) );
        }

        // Append reply log to the booking record
        $updated_data = $msg_row->data . "\n--- Replied on " . current_time( 'Y-m-d H:i' ) . " ---\n" . $reply_body . "\n";
        $wpdb->update(
            $wpdb->prefix . 'cpappbk_messages',
            array( 'data' => $updated_data ),
            array( 'id' => $message_id ),
            array( '%s' ),
            array( '%d' )
        );

        wp_send_json_success( __( 'Reply sent successfully!', 'appointment-hour-booking' ) );
    }

} // end class


