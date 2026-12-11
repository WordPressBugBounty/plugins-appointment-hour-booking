<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( !is_admin() )
{
    echo 'Direct access not allowed.';
    exit;
}

global $wpdb, $cpappb_addons_active_list, $cpappb_addons_objs_list;

$message = "";

if( isset( $_GET[ 'b' ] ) && $_GET[ 'b' ] == 1 )
{
    $this->verify_nonce (sanitize_text_field($_GET["anonce"]), 'cpappb_actions_list');
	// Save the option for active addons
	delete_option( 'cpappb_addons_active_list' );
	if( !empty( $_GET[ 'cpappb_addons_active_list' ] ) && is_array( $_GET[ 'cpappb_addons_active_list' ] ) )
	{
		update_option( 'cpappb_addons_active_list', array_map('sanitize_text_field', $_GET[ 'cpappb_addons_active_list' ] ));
	}

	// Get the list of active addons
	$cpappb_addons_active_list = get_option( 'cpappb_addons_active_list', array() );
    $message = "Add Ons settings updated";
}

$nonce = wp_create_nonce( 'cpappb_actions_list' );

?>


<div class="wrap ahb-admin-wrap">
<a id="top"></a>

<div class="ahb-header">
	<div class="ahb-header-main">
		<h1><?php esc_html_e('Appointment Hour Booking - Add Ons','appointment-hour-booking'); ?></h1>
		<p class="ahb-header-subtitle"><?php esc_html_e('Enable or disable add-ons to extend your booking forms with integrations, payments, and workflows.','appointment-hour-booking'); ?></p>
	</div>
	<div class="ahb-header-actions">
		<a href="<?php print esc_attr(admin_url('admin.php?page='.$this->menu_parameter));?>" class="ahb-return-link">&larr; <?php esc_html_e('Return to the calendars list','appointment-hour-booking'); ?></a>
	</div>
</div>
<hr class="wp-header-end">

<?php if ($message) echo "<div id='setting-error-settings_updated' class='updated'><h2>".esc_html($message)."</h2></div>"; ?>

<div class="ahb-addons-toolbar">
	<div class="ahb-addons-search-group">
		<input type="search" id="ahb_addon_search" placeholder="<?php esc_attr_e('Search add-ons...','appointment-hour-booking'); ?>" oninput="ahbFilterAddons();" />
		<div class="ahb-filter-pills" style="margin-bottom:0;" id="ahb_addon_filters">
			<button type="button" class="ahb-filter-pill is-active" data-filter="all" onclick="ahbSetAddonFilter('all', this);"><?php esc_html_e('All','appointment-hour-booking'); ?></button>
			<button type="button" class="ahb-filter-pill" data-filter="included" onclick="ahbSetAddonFilter('included', this);"><?php esc_html_e('Included','appointment-hour-booking'); ?></button>
			<button type="button" class="ahb-filter-pill" data-filter="active" onclick="ahbSetAddonFilter('active', this);"><?php esc_html_e('Active','appointment-hour-booking'); ?></button>
			<button type="button" class="ahb-filter-pill" data-filter="pro" onclick="ahbSetAddonFilter('pro', this);"><?php esc_html_e('Pro','appointment-hour-booking'); ?></button>
		</div>
	</div>
	<div class="ahb-buttons-group">
		<span id="ahb_addons_status" class="ahb-addon-toast" role="status" aria-live="polite"></span>
		<input type="button" value="<?php esc_attr_e('Get The Full List of Add Ons','appointment-hour-booking'); ?>" onclick="document.location='?page=cp_apphourbooking_upgrade';" class="button" />
	</div>
</div>
<div id="ahb_addons_empty" class="ahb-empty-state ahb-hidden"><?php esc_html_e('No add-ons match your search or filter.','appointment-hour-booking'); ?></div>

<?php
$printedmsg = false;
$newlist = array();
foreach( $cpappb_addons_objs_list as $key => $obj )
{
    if (!isset($newlist[$obj->category]))
        $newlist[$obj->category] = array();
    $newlist[$obj->category][] = array ($key, $obj);
}

ksort($newlist);

foreach ($newlist as $category => $cpappb_addons_objs_list_sublist)
{

  for ($i=0; $i<count($cpappb_addons_objs_list_sublist)-1; $i++)
      for ($j=$i+1; $j<count($cpappb_addons_objs_list_sublist); $j++)
          if ($cpappb_addons_objs_list_sublist[$i][1]->get_addon_name() > $cpappb_addons_objs_list_sublist[$j][1]->get_addon_name())
          {
              $tmp = $cpappb_addons_objs_list_sublist[$i];
              $cpappb_addons_objs_list_sublist[$i] = $cpappb_addons_objs_list_sublist[$j];
              $cpappb_addons_objs_list_sublist[$j] = $tmp;
          }

 $is_commercial = ($category[0] != ' ');
?>


<?php if (!$printedmsg && $is_commercial) { $printedmsg = true; ?><h2 class="ahb-section-heading ahb-addons-commercial-heading"><?php esc_html_e('The following Add Ons are included in the commercial versions of the plugin:','appointment-hour-booking'); ?></h2><?php } ?>

<div class="ahb-addons-container" data-commercial="<?php echo $is_commercial ? '1' : '0'; ?>">
	<div class="ahb-addons-cat-header<?php if ($is_commercial) echo ' is-commercial'; ?>">
		<h2><?php echo esc_html(trim($category)); ?></h2>
		<?php if ($is_commercial) { ?><span class="ahb-pill is-pro"><?php esc_html_e('Pro','appointment-hour-booking'); ?></span><?php } ?>
	</div>
	<div class="ahb-addons-grid">
	<?php
	for ($i=0; $i<count($cpappb_addons_objs_list_sublist); $i++)
	{
        $obj = $cpappb_addons_objs_list_sublist[$i];
        $is_active = $obj[1]->addon_is_active();
        $addon_name = $obj[1]->get_addon_name();
        $addon_desc = $obj[1]->get_addon_description();
        $search_blob = strtolower( $addon_name . ' ' . $addon_desc . ' ' . trim($category) );
        $help_url = !empty($obj[1]->help) ? $obj[1]->help : 'https://apphourbooking.dwbooster.com/download';
        echo '<div class="ahb-addon-card'.($is_commercial ? ' is-commercial' : '').($is_active ? ' is-active' : '').'" data-commercial="'.($is_commercial ? '1' : '0').'" data-active="'.($is_active ? '1' : '0').'" data-search="'.esc_attr($search_blob).'">';
        echo '<div class="ahb-addon-card-head">';
        echo '<div class="ahb-addon-card-title-row">';
        if ($is_commercial) {
            echo '<a class="ahb-addon-card-name" target="_blank" rel="noopener noreferrer" href="'.esc_url($help_url).'">'.esc_html($addon_name).'</a>';
        } else {
            echo '<label class="ahb-switch" title="'.esc_attr__('Toggle add-on','appointment-hour-booking').'">';
            echo '<input type="checkbox" id="'.esc_attr($obj[0]).'" name="cpappb_addons" value="'.esc_attr($obj[0]).'"'.($is_active ? ' checked="checked"' : '').' onchange="ahbOnAddonToggle(this);" />';
            echo '<span class="ahb-slider"></span>';
            echo '</label>';
            echo '<label class="ahb-addon-card-name" for="'.esc_attr($obj[0]).'" style="cursor:pointer;">'.esc_html($addon_name).'</label>';
        }
        echo '</div>';
        if (!empty($obj[1]->help)) {
            echo '<a class="addonshelp" target="_blank" rel="noopener noreferrer" href="'.esc_url($obj[1]->help).'" title="'.esc_attr__('Documentation','appointment-hour-booking').'">?</a>';
        }
        echo '</div>';
        echo '<p class="ahb-addon-desc-flush">'.esc_html($addon_desc).'</p>';
        echo '</div>';
	}
	?>
	</div>
</div>

<?php } ?>

<div class="ahb-buttons-container">
	<div class="ahb-buttons-group">
		<input type="button" value="<?php esc_attr_e('Get The Full List of Add Ons','appointment-hour-booking'); ?>" onclick="document.location='?page=cp_apphourbooking_upgrade';" class="button" />
	</div>
	<a href="#top" class="ahb-return-link">&uarr; <?php esc_html_e('Top','appointment-hour-booking'); ?></a>
</div>

<script type="text/javascript">
var ahbAddonFilterMode = 'all';
function ahbSetAddonFilter(mode, btn) {
    ahbAddonFilterMode = mode;
    var pills = document.querySelectorAll('#ahb_addon_filters .ahb-filter-pill');
    for (var i = 0; i < pills.length; i++) {
        pills[i].classList.remove('is-active');
    }
    if (btn) btn.classList.add('is-active');
    ahbFilterAddons();
}
var ahbAddonToastTimer = null;
function ahbShowAddonToast(text, type) {
    var el = document.getElementById('ahb_addons_status');
    if (!el) return;
    if (ahbAddonToastTimer) clearTimeout(ahbAddonToastTimer);
    el.textContent = text;
    el.className = 'ahb-addon-toast is-visible' + (type ? ' is-' + type : '');
    if (type !== 'saving') {
        ahbAddonToastTimer = setTimeout(function() {
            el.classList.remove('is-visible');
        }, 2600);
    }
}
var ahbAddonQueue = [];
var ahbAddonInFlight = false;

function ahbOnAddonToggle(checkbox) {
    var enabled = checkbox.checked;
    var addonId = checkbox.value;
    var card = checkbox.closest('.ahb-addon-card');

    if (card) {
        card.classList.add('is-saving');
        card.setAttribute('data-active', enabled ? '1' : '0');
        card.classList.toggle('is-active', enabled);
    }

    // Coalesce rapid repeated clicks on the same add-on while queued
    var found = false;
    for (var i = 0; i < ahbAddonQueue.length; i++) {
        if (ahbAddonQueue[i].addonId === addonId) {
            ahbAddonQueue[i].enabled = enabled;
            found = true;
            break;
        }
    }
    if (!found) {
        ahbAddonQueue.push({
            addonId: addonId,
            enabled: enabled,
            checkbox: checkbox,
            card: card
        });
    }

    ahbProcessAddonQueue();
}

function ahbProcessAddonQueue() {
    if (ahbAddonInFlight) {
        if (ahbAddonQueue.length > 0) {
            ahbShowAddonToast('<?php echo esc_js(__('Saving changes...','appointment-hour-booking')); ?>', 'saving');
        }
        return;
    }
    if (ahbAddonQueue.length === 0) {
        return;
    }

    var item = ahbAddonQueue.shift();
    ahbAddonInFlight = true;
    ahbShowAddonToast('<?php echo esc_js(__('Saving...','appointment-hour-booking')); ?>', 'saving');

    jQuery.post(ajaxurl, {
        action: 'cpappb_toggle_addon',
        nonce: '<?php echo esc_js($nonce); ?>',
        addon_id: item.addonId,
        enabled: item.enabled ? 1 : 0
    }).done(function(response) {
        // Check if user queued another toggle for this exact same add-on while in flight
        var hasNewerQueued = false;
        for (var i = 0; i < ahbAddonQueue.length; i++) {
            if (ahbAddonQueue[i].addonId === item.addonId) {
                hasNewerQueued = true;
                break;
            }
        }
        if (!hasNewerQueued && item.card) {
            item.card.classList.remove('is-saving');
        }

        if (response && response.success) {
            if (ahbAddonQueue.length === 0) {
                ahbShowAddonToast(
                    item.enabled
                        ? '<?php echo esc_js(__('Add-on enabled','appointment-hour-booking')); ?>'
                        : '<?php echo esc_js(__('Add-on disabled','appointment-hour-booking')); ?>',
                    'success'
                );
            }
            if (ahbAddonFilterMode === 'active') {
                ahbFilterAddons();
            }
        } else {
            if (!hasNewerQueued) {
                item.checkbox.checked = !item.enabled;
                if (item.card) {
                    item.card.setAttribute('data-active', !item.enabled ? '1' : '0');
                    item.card.classList.toggle('is-active', !item.enabled);
                }
            }
            var errMsg = (response && response.data) ? response.data : '<?php echo esc_js(__('Could not update add-on.','appointment-hour-booking')); ?>';
            ahbShowAddonToast(errMsg, 'error');
        }
    }).fail(function() {
        var hasNewerQueued = false;
        for (var i = 0; i < ahbAddonQueue.length; i++) {
            if (ahbAddonQueue[i].addonId === item.addonId) {
                hasNewerQueued = true;
                break;
            }
        }
        if (!hasNewerQueued) {
            item.checkbox.checked = !item.enabled;
            if (item.card) {
                item.card.classList.remove('is-saving');
                item.card.setAttribute('data-active', !item.enabled ? '1' : '0');
                item.card.classList.toggle('is-active', !item.enabled);
            }
        }
        ahbShowAddonToast('<?php echo esc_js(__('Network error while saving add-on.','appointment-hour-booking')); ?>', 'error');
    }).always(function() {
        ahbAddonInFlight = false;
        if (ahbAddonQueue.length > 0) {
            ahbProcessAddonQueue();
        }
    });
}
function ahbFilterAddons() {
    var q = (document.getElementById('ahb_addon_search').value || '').trim().toLowerCase();
    var containers = document.querySelectorAll('.ahb-addons-container');
    var totalVisible = 0;
    var commercialVisible = 0;
    for (var c = 0; c < containers.length; c++) {
        var cards = containers[c].querySelectorAll('.ahb-addon-card');
        var visibleInCat = 0;
        for (var i = 0; i < cards.length; i++) {
            var card = cards[i];
            var isCom = card.getAttribute('data-commercial') === '1';
            var isAct = card.getAttribute('data-active') === '1';
            var blob  = card.getAttribute('data-search') || '';
            var matchMode = (ahbAddonFilterMode === 'all') ||
                            (ahbAddonFilterMode === 'included' && !isCom) ||
                            (ahbAddonFilterMode === 'active' && isAct) ||
                            (ahbAddonFilterMode === 'pro' && isCom);
            var matchText = (q === '' || blob.indexOf(q) !== -1);
            var show = matchMode && matchText;
            card.style.display = show ? '' : 'none';
            if (show) {
                visibleInCat++;
                totalVisible++;
                if (isCom) commercialVisible++;
            }
        }
        containers[c].style.display = visibleInCat > 0 ? '' : 'none';
    }
    var comHeading = document.querySelector('.ahb-addons-commercial-heading');
    if (comHeading) comHeading.style.display = commercialVisible > 0 ? '' : 'none';
    var emptyEl = document.getElementById('ahb_addons_empty');
    if (emptyEl) emptyEl.classList.toggle('ahb-hidden', totalVisible > 0);
}
</script>
</div>