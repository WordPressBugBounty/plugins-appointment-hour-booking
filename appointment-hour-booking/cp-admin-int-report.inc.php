<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly


global $wpdb;

$this->item = intval($_GET["cal"]);

$current_user = wp_get_current_user();
$current_user_access = current_user_can('manage_options');

if ( !is_admin() || (!$current_user_access && !@in_array($current_user->ID, unserialize($this->get_option("cp_user_access","")))))
{
    echo 'Direct access not allowed.';
    exit;
}

if ( !is_admin() )
{
    echo 'Direct access not allowed.';
    exit;
}

global $numberofdates;
$numberofdates = [];


if ($this->item != 0)
    $myform = $wpdb->get_results( $wpdb->prepare('SELECT * FROM '.$wpdb->prefix.'cpappbk_forms WHERE id=%d', $this->item) );  


$current_page = intval( (empty($_GET["p"])?0:$_GET["p"]));
if (!$current_page) $current_page = 1;
$records_per_page = 100;

$date_start = '';
$date_end = '';

$rawfrom = (isset($_GET["dfrom"]) ? sanitize_text_field($_GET["dfrom"]) : '');
$rawto = (isset($_GET["dto"]) ? sanitize_text_field($_GET["dto"]) : '');
if ($this->get_option('date_format', 'mm/dd/yy') == 'dd/mm/yy')
{
    $rawfrom = str_replace('/','.',$rawfrom);
    $rawto = str_replace('/','.',$rawto);
}

$cond = '';

if ( ! empty( $_GET['search'] ) ) {
    $search = sanitize_text_field( wp_unslash( $_GET['search'] ) );
    $like = '%' . $wpdb->esc_like( $search ) . '%';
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

$events_query = "SELECT ipaddr, time, notifyto, posted_data FROM {$table_name} WHERE 1=1 {$cond} ORDER BY `time` DESC";

// Ignore the sniffer warning since $cond contains properly prepared SQL snippets
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$events = $wpdb->get_results( $events_query );

// general initialization
$fields = array();
$fields["date"] = array();
$fields["ip"] = array();
$fields["notifyto"] = array();

// --- MODIFICATION START: Init revenue variables ---
$revenue_daily = array();
$total_revenue = 0;
// --- MODIFICATION END ---

foreach ($events as $item)
{
    if (empty($fields["date"]["k".substr($item->time,0,10)])) $fields["date"]["k".substr($item->time,0,10)] = 0;
    if (empty($fields["time"]["k".substr($item->time,11,2)])) $fields["time"]["k".substr($item->time,11,2)] = 0;
    if (empty($fields["notifyto"]["k".$item->notifyto])) $fields["notifyto"]["k".$item->notifyto] = 0;
    if (empty($fields["ip"]["k".$item->ipaddr])) $fields["ip"]["k".$item->ipaddr] = 0;    
    
    $fields["date"]["k".substr($item->time,0,10)]++;
    $fields["time"]["k".substr($item->time,11,2)]++;
    $fields["notifyto"]["k".$item->notifyto]++;
    $fields["ip"]["k".$item->ipaddr]++;
    $params = unserialize($item->posted_data);
    
    // --- MODIFICATION START: Calculate Revenue ---
    $price = 0;
    if (isset($params["final_price"])) 
        $price = floatval($params["final_price"]);
    
    $date_key = "k".substr($item->time,0,10);
    if (empty($revenue_daily[$date_key])) $revenue_daily[$date_key] = 0;
    $revenue_daily[$date_key] += $price;
    $total_revenue += $price;
    // --- MODIFICATION END ---

    foreach ($params as $param => $value)
        if (!is_array($value) && strlen($value) < 100)
        {
            if (empty($fields[$param]["k".$value])) $fields[$param]["k".$value] = 0;
            $fields[$param]["k".$value]++;
        }
}


// line graphs
$hourly_messages = '';
$max_hourly_messages = 200;
for ($i=0;$i<=23;$i++)
    if (isset($fields['time']['k'.($i<10?'0':'').$i]))
    {
        $hourly_messages .= $fields['time']['k'.($i<10?'0':'').$i].($i<23?',':'');
        if ($max_hourly_messages < intval($fields['time']['k'.($i<10?'0':'').$i]))
            $max_hourly_messages = intval($fields['time']['k'.($i<10?'0':'').$i]);
    }        
    else
        $hourly_messages .='0'.($i<23?',':'');

if ($date_start == '')
{
    $kkeys = array_keys($fields["date"]);
    if (count($kkeys))
        $date_start = substr(min($kkeys),1);
    else
        $date_start = gmdate("Y-m-d");
}

if ($date_end == '')
{
    $kkeys = array_keys($fields["date"]);    
    if (count($kkeys))
        $date_end = substr(max($kkeys),1);
    else
        $date_end = gmdate("Y-m-d");    
}

$daily_messages = '';
$daily_revenue_str = ''; // --- MODIFICATION: Init revenue string
$max_daily_messages = 200;
$date = $date_start;
while ($date <= $date_end)
{
    // Messages Logic
    if (isset($fields['date']['k'.$date]))
    {
        $daily_messages .= ','.$fields['date']['k'.$date];
        if ($max_daily_messages < intval($fields['date']['k'.$date]))
            $max_daily_messages = intval($fields['date']['k'.$date]);        
    }        
    else
        $daily_messages .=',0';

    // --- MODIFICATION START: Revenue Logic ---
    if (isset($revenue_daily['k'.$date]))
        $daily_revenue_str .= ','.$revenue_daily['k'.$date];
    else
        $daily_revenue_str .= ',0';
    // --- MODIFICATION END ---

    $date = gmdate("Y-m-d",strtotime($date." +1 day"));
}
$daily_messages = substr($daily_messages,1);
$daily_revenue_str = substr($daily_revenue_str,1); // --- MODIFICATION: Trim string

if (!isset($_GET["field"]))
    $field_filter = 'time';
else
    $field_filter = sanitize_key($_GET["field"]);

$color_array = array('ffb3ba','ffdfba','ffffba', 'baffc9', 'bae1ff', 'a8e6cf', 'dcedc1', 'ffd3b6', 'ffaaa5', 'ff8b94', 'eea990', 'adcbe3', 'e2f4c7');


if ($this->item)
{
    $form = json_decode($this->cleanJSON($this->get_option('form_structure', CP_APPBOOK_DEFAULT_form_structure)));
    $form = $form[0];
}
else
    $form = array();

?>

<div class="wrap ahb-admin-wrap">
<div class="ahb-header">
	<div class="ahb-header-main">
		<h1><?php esc_html_e('Stats','appointment-hour-booking'); ?> &mdash; <?php echo esc_html($this->get_option("form_name")); ?></h1>
	</div>
	<div class="ahb-header-actions">
		<a href="<?php print esc_attr(admin_url('admin.php?page='.$this->menu_parameter));?>" class="ahb-return-link">&larr; <?php esc_html_e('Return to the calendars list','appointment-hour-booking'); ?></a>
	</div>
</div>

<?php
$ahb_kpi_submissions = count( $events );
$ahb_kpi_avg_revenue = $ahb_kpi_submissions > 0 ? ( $total_revenue / $ahb_kpi_submissions ) : 0;
$ahb_kpi_unique_emails = 0;
foreach ( $fields['notifyto'] as $k_email => $cnt_email ) {
    $clean_em = substr( $k_email, 1 );
    if ( '' !== $clean_em && $clean_em !== $this->blocked_by_admin_indicator ) {
        $ahb_kpi_unique_emails++;
    }
}
?>
<div class="ahb-kpi-grid">
    <div class="ahb-kpi-card">
        <span class="ahb-kpi-label"><?php esc_html_e('Total Submissions','appointment-hour-booking'); ?></span>
        <span class="ahb-kpi-value is-primary"><?php echo esc_html( number_format_i18n( $ahb_kpi_submissions ) ); ?></span>
        <span class="ahb-kpi-sub"><?php echo esc_html( $date_start ); ?> &rarr; <?php echo esc_html( $date_end ); ?></span>
    </div>
    <div class="ahb-kpi-card">
        <span class="ahb-kpi-label"><?php esc_html_e('Total Revenue','appointment-hour-booking'); ?></span>
        <span class="ahb-kpi-value is-success"><?php echo esc_html( number_format( $total_revenue, 2 ) ); ?></span>
        <span class="ahb-kpi-sub"><?php esc_html_e('Selected date range','appointment-hour-booking'); ?></span>
    </div>
    <div class="ahb-kpi-card">
        <span class="ahb-kpi-label"><?php esc_html_e('Average / Booking','appointment-hour-booking'); ?></span>
        <span class="ahb-kpi-value"><?php echo esc_html( number_format( $ahb_kpi_avg_revenue, 2 ) ); ?></span>
        <span class="ahb-kpi-sub"><?php esc_html_e('Mean order value','appointment-hour-booking'); ?></span>
    </div>
    <div class="ahb-kpi-card">
        <span class="ahb-kpi-label"><?php esc_html_e('Unique Customers','appointment-hour-booking'); ?></span>
        <span class="ahb-kpi-value"><?php echo esc_html( number_format_i18n( $ahb_kpi_unique_emails ) ); ?></span>
        <span class="ahb-kpi-sub"><?php esc_html_e('Distinct email addresses','appointment-hour-booking'); ?></span>
    </div>
</div>

<?php do_action("cp_apphourbooking_do_action_reportstats"); ?>

<?php require_once dirname( __FILE__ ).'/cp-full-stats.inc.php'; ?>


<div class="ahb-section-container">
	<div class="ahb-section">
       <form action="admin.php" method="get" class="ahb-toolbar-form">
        <input type="hidden" name="page" value="<?php echo esc_attr($this->menu_parameter); ?>" />
        <input type="hidden" name="cal" value="<?php echo intval($this->item); ?>" />
        <input type="hidden" name="report" value="1" />
        <input type="hidden" name="field" value="<?php echo esc_attr($field_filter); ?>" />
        <span class="ahb-toolbar-field">
            <label><?php esc_html_e('Search for','appointment-hour-booking'); ?>:</label>
            <input type="text" name="search" value="<?php echo esc_attr( (!empty($_GET["search"])?sanitize_text_field($_GET["search"]):'')); ?>" />
        </span>
        <span class="ahb-toolbar-field">
            <label for="dfrom"><?php esc_html_e('From','appointment-hour-booking'); ?>:</label>
            <input autocomplete="off" type="text" id="dfrom" name="dfrom" value="<?php echo esc_attr((!empty($_GET["dfrom"])?sanitize_text_field($_GET["dfrom"]):'')); ?>" size="12" />
        </span>
        <span class="ahb-toolbar-field">
            <label for="dto"><?php esc_html_e('To','appointment-hour-booking'); ?>:</label>
            <input autocomplete="off" type="text" id="dto" name="dto" value="<?php echo esc_attr((!empty($_GET["dto"])?sanitize_text_field($_GET["dto"]):'')); ?>" size="12" />
        </span>
        <span class="ahb-toolbar-field">
            <label for="cal"><?php esc_html_e('Item','appointment-hour-booking'); ?>:</label>
            <select id="cal" name="cal">
              <?php if ($current_user_access) { ?> <option value="0">[<?php esc_html_e('All Items','appointment-hour-booking'); ?>]</option><?php } ?>
              <?php
                $myrows = $wpdb->get_results( "SELECT * FROM ".$wpdb->prefix."cpappbk_forms" );
                $saveditem = $this->item;
                foreach ($myrows as $item)
                {
                    $this->setId($item->id);
                    $options = unserialize($this->get_option('cp_user_access', serialize(array()))); 
                    $this->setId($saveditem);
                    if (!is_array($options))
                         $options = array();        
                    if ($current_user_access || @in_array($current_user->ID, $options))
                        echo '<option value="'.intval($item->id).'"'.(intval($item->id)==intval($this->item)?" selected":"").'>'.esc_html($item->form_name).'</option>';
                }
              ?>
            </select>
        </span>
        <div class="ahb-toolbar-actions">
            <input type="submit" name="ds" value="<?php esc_html_e('Filter','appointment-hour-booking'); ?>" class="button button-primary" />
            <input type="submit" name="<?php echo esc_attr($this->prefix); ?>_csv3" value="<?php esc_html_e('Export to CSV','appointment-hour-booking'); ?>" class="button" />
        </div>
       </form>
	</div>
</div>

<div class="ahb-stats-grid ahb-stats-grid--2">
  <div class="ahb-graphs">
    <div class="ahb-statssection-header">
      <h3><?php esc_html_e('Submissions per day in the selected date range','appointment-hour-booking'); ?></h3>
      <span><?php esc_html_e('Days from','appointment-hour-booking'); ?> <?php echo esc_html($date_start); ?> to <?php echo esc_html($date_end); ?></span>
    </div>
    <div class="ahb-statssection">
      <canvas id="chartperday" st="<?php echo esc_attr($date_start); ?>" et="<?php echo esc_attr($date_end); ?>" label="<?php esc_html_e('Submissions','appointment-hour-booking'); ?>" questions='[{"color":"#2271b1","values":[<?php echo esc_html($daily_messages); ?>]}]'></canvas>
    </div>
  </div>
  <div class="ahb-graphs">
    <div class="ahb-statssection-header">
      <h3><?php esc_html_e('Total submissions per hour in the selected date range','appointment-hour-booking'); ?></h3>
      <span><?php esc_html_e('Days from','appointment-hour-booking'); ?> <?php echo esc_html($date_start); ?> to <?php echo esc_html($date_end); ?></span>
    </div>
    <div class="ahb-statssection">
      <canvas id="chartperhour" st="<?php echo esc_attr($date_start); ?>" et="<?php echo esc_attr($date_end); ?>" label="<?php esc_html_e('Submissions','appointment-hour-booking'); ?>" questions='[{"color":"#2271b1","values":[<?php echo esc_html($hourly_messages); ?>]}]'></canvas>
    </div>
  </div>
</div>

<div class="ahb-stats-grid ahb-stats-grid--1">
  <div class="ahb-graphs">
    <div class="ahb-statssection-header">
      <h3><?php esc_html_e('Revenue per day','appointment-hour-booking'); ?> <span class="ahb-pill is-paid" style="margin-left:8px;"><?php esc_html_e('Total','appointment-hour-booking'); ?>: <?php echo esc_html(number_format($total_revenue, 2)); ?></span></h3>
      <span><?php esc_html_e('Days from','appointment-hour-booking'); ?> <?php echo esc_html($date_start); ?> to <?php echo esc_html($date_end); ?></span>
    </div>
    <div class="ahb-statssection">
      <canvas id="chartrevenue" st="<?php echo esc_attr($date_start); ?>" et="<?php echo esc_attr($date_end); ?>" label="<?php esc_html_e('Revenue','appointment-hour-booking'); ?>" questions='[{"color":"#16a34a","values":[<?php echo esc_html($daily_revenue_str); ?>]}]'></canvas>
    </div>
  </div>
</div>

<div class="ahb-statssection-container">
	<div class="ahb-statssection-header">
        <form action="admin.php" name="cfm_formrep" method="get" class="ahb-toolbar-form">
         <input type="hidden" name="page" value="<?php echo esc_attr($this->menu_parameter); ?>" />
         <input type="hidden" name="cal" value="<?php echo intval($this->item); ?>" />
         <input type="hidden" name="report" value="1" />
         <input type="hidden" name="search" value="<?php echo esc_attr((!empty($_GET["search"])?sanitize_text_field($_GET["search"]):'')); ?>" />
         <input type="hidden" name="dfrom" value="<?php echo esc_attr((!empty($_GET["dfrom"])?sanitize_text_field($_GET["dfrom"]):'')); ?>" />
         <input type="hidden" name="dto" value="<?php echo esc_attr((!empty($_GET["dto"])?sanitize_text_field($_GET["dto"]):'')); ?>" />
         <h3><?php esc_html_e('Select field for the report','appointment-hour-booking'); ?>:</h3>
         <select name="field" onchange="document.cfm_formrep.submit();">
              <?php
                   foreach ($fields as $item => $value)
                       echo '<option value="'.esc_attr($item).'"'.($field_filter==$item?' selected':'').'>'.esc_html($this->get_form_field_label($item,$form)).'</option>';
              ?>
         </select>
        </form>
	</div>
	<div class="ahb-statssection">
        <div id="dex_printable_contents">
            <h4 style="margin:0 0 14px 0;font-size:14px;color:var(--ahb-text);">
              <?php esc_html_e('Report of values for','appointment-hour-booking'); ?>: <em><?php echo esc_html($this->get_form_field_label(sanitize_text_field($field_filter),$form)); ?></em>
            </h4>

            <div class="ahb-report-bars">
            <?php
              $arr = isset($fields[$field_filter]) && is_array($fields[$field_filter]) ? $fields[$field_filter] : array();
              arsort($arr, SORT_NUMERIC);
              $total = 0;
              foreach ($arr as $item => $value)
                  $total += $value;
              $bar_colors = array('#2271b1','#0ea5e9','#14b8a6','#16a34a','#eab308','#f97316','#ef4444','#8b5cf6','#ec4899','#64748b');
              $count = 0;
              foreach ($arr as $item => $value)
              {
                  $pct = $total > 0 ? round($value / $total * 100, 2) : 0;
                  $pct_width = $total > 0 ? round($value / $total * 100) : 0;
                  $label_text = (strlen($item) > 50 ? substr($item, 1, 50) . '...' : substr($item, 1));
                  $bar_color = $bar_colors[$count % count($bar_colors)];
                  echo '<div class="ahb-report-bar-item">';
                  echo '<div class="ahb-report-bar-meta">';
                  echo '<span class="ahb-report-bar-label">' . esc_html($label_text) . '</span>';
                  echo '<span class="ahb-report-bar-count">' . esc_html($value) . ' (' . esc_html($pct) . '%)</span>';
                  echo '</div>';
                  echo '<div class="ahb-report-bar-track"><div class="ahb-report-bar-fill" style="width:' . intval($pct_width) . '%;background-color:' . esc_attr($bar_color) . ';"></div></div>';
                  echo '</div>';
                  $count++;
              }
            ?>
            </div>

            <p class="ahb-help-text" style="margin-top:14px;">
              * <?php esc_html_e('Number of times that appears each value. Percent in relation to the total of submissions.','appointment-hour-booking'); ?>
              <?php esc_html_e('Date range from','appointment-hour-booking'); ?> <?php echo esc_html($date_start); ?> <?php esc_html_e('to','appointment-hour-booking'); ?> <?php echo esc_html($date_end); ?>.
            </p>
        </div>
	</div>
</div>

<div class="ahb-buttons-container">
	<input type="button" value="<?php esc_html_e('Print Stats','appointment-hour-booking'); ?>" onclick="do_dexapp_print();" class="button button-primary" />
	<a href="<?php print esc_attr(admin_url('admin.php?page='.$this->menu_parameter));?>" class="ahb-return-link">&larr; <?php esc_html_e('Return to the calendars list','appointment-hour-booking'); ?></a>
</div>
</div>

<script type="text/javascript">

 function do_dexapp_print()
 {
      w=window.open();
      w.document.write("<style>.cpnopr{display:none;};table{border:2px solid black;width:100%;}th{border-bottom:2px solid black;text-align:left}td{padding-left:10px;border-bottom:1px solid black;}</style>"+document.getElementById('dex_printable_contents').innerHTML);
      w.print();
      w.close();
 }

 var $j = jQuery.noConflict();
 $j(function() {
 	$j("#dfrom").datepicker({
                    dateFormat: 'yy-mm-dd'
                 });
 	$j("#dto").datepicker({
                    dateFormat: 'yy-mm-dd'
                 });
 });

</script>


<script type="text/javascript">
var $ = jQuery.noConflict();
$j(document).ready(function(){
Chart.defaults.set({
            elements: {
                line: {
                    borderWidth: 2.5,
                    tension: 0.35,
                    borderColor: '#2271b1',
                    backgroundColor: 'rgba(34, 113, 177, 0.12)',
                    fill: true
                },
                point: {
                    radius: 2.5,
                    hoverRadius: 5,
                    backgroundColor: '#2271b1'
                }
            }
        });
Chart.defaults.set({
    responsive: true,
    maintainAspectRatio: false,
    scales: {
        x: {
            grid: { display: false },
            ticks: { color: '#646970', font: { size: 11 } }
        },
        y: {
            beginAtZero: true,
            grid: { color: '#f1f5f9' },
            ticks: { precision: 0, color: '#646970', font: { size: 11 } }
        }
    },
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: '#1d2327',
            padding: 10,
            cornerRadius: 6
        }
    }
});
drawChartDaily($("#chartDailyIncoming"));
drawChartDaily($("#chartDaily"));
drawChartWeekly($("#chartWeeklyIncoming"));
drawChartWeekly($("#chartWeekly"));
drawChartMonthly($("#chartMonthlyIncoming"));
drawChartMonthly($("#chartMonthly"));
function drawChartMonthly(obj)
{
    function getLabels(obj)
    {       
        for (var i = 0; i < obj.length; i++)
            obj[i] = $.datepicker.formatDate( ((i==0 || (i==obj.length - 1))?"M yy":"M"),$.datepicker.parseDate("yymmdd", obj[i]+"01"));
        return obj;
    }
    new Chart(obj, {
        type: 'line',
        data: {
          labels: getLabels(obj.attr("x").split(',')),
          datasets: [{
            label: obj.attr("label"),
            data: obj.attr("y").split(','),
            startdate: obj.attr("x").split(',')
          }]
        },         
        options: { 
            plugins: {
                tooltip: {
                    callbacks: {
                        title: function(context) {
                            return $.datepicker.formatDate( "M yy",$.datepicker.parseDate("yymmdd", context[0].dataset.startdate[context[0].parsed.x]+"01"));;
                        }
                    }
                }
            }
        }   
      });    
}
function drawChartWeekly(obj)
{
    function getLabels(obj)
    {       
        for (var i = 0; i < obj.length; i++)
            obj[i] =((i==0 || (i==obj.length - 1))?obj[i].substring(0, 4)+ " Week ":"") + obj[i].substring(4, 6);
        return obj;
    }
    new Chart(obj, {
        type: 'line',
        data: {
          labels: getLabels(obj.attr("x").split(',')),
          datasets: [{
            label: obj.attr("label"),
            data: obj.attr("y").split(','),
            startdate: obj.attr("x").split(',')
          }]
        },         
        options: { 
            plugins: {
                tooltip: {
                    callbacks: {
                        title: function(context) {
                            var s = context[0].dataset.startdate[context[0].parsed.x];
                            return s.substring(0, 4)+ " Week #" + s.substring(4, 6);
                        }
                    }
                }
            }
        }   
      });    
}
function drawChartDaily(obj)
{
    function getLabels(obj)
    {       
        for (var i = 0; i < obj.length; i++)
            obj[i] = $.datepicker.formatDate( ((i==0 || (i==obj.length - 1))?"M dd":"dd"),$.datepicker.parseDate("yymmdd", obj[i]));
        return obj;
    }
    new Chart(obj, {
        type: 'line',
        data: {
          labels: getLabels(obj.attr("x").split(',')),
          datasets: [{
            label: obj.attr("label"),
            data: obj.attr("y").split(','),
            startdate: obj.attr("x").split(',')
          }]
        },         
        options: { 
            plugins: {
                tooltip: {
                    callbacks: {
                        title: function(context) {
                            return $.datepicker.formatDate( "M d, yy",$.datepicker.parseDate("yymmdd", context[0].dataset.startdate[context[0].parsed.x]));;
                        }
                    }
                }
            }
        }   
      });    
}           
            
chartperday($("#chartperday")); 
chartperday($("#chartrevenue")); // --- MODIFICATION: Initialize Revenue Chart

function chartperday(obj)
{           
    var data = jQuery.parseJSON(obj.attr("questions"));
    var st = $.datepicker.parseDate("yy-mm-dd", obj.attr("st"));
    var et = $.datepicker.parseDate("yy-mm-dd", obj.attr("et"));
    var l = [];
    while (st < et)
    {
        l[l.length] = $.datepicker.formatDate("yy-mm-dd", st);
        st.setDate(st.getDate() + 1);
    }        
    new Chart(obj, {
        type: 'line',
        data: {
          labels: l,
          datasets: [{
            label: obj.attr("label"),
            data: data[0].values,
            borderColor: data[0].color, // --- MODIFICATION: Allow custom color from data
            backgroundColor: data[0].color // --- MODIFICATION: Allow custom color from data
          }]
        },
      });    
}    
chartperhour($("#chartperhour"));
function chartperhour(obj)
{           
    var data = jQuery.parseJSON(obj.attr("questions"));
    var l = [];
        for (var i = 0; i < 24; i++)
            l[l.length] = i;
    new Chart(obj, {
        type: 'line',
        data: {
          labels: l,
          datasets: [{
            label: obj.attr("label"),
            data: data[0].values
          }]
        },
      });    
}
});
</script>