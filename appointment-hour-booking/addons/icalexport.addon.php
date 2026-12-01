<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

require_once __DIR__.'/base.addon.php';

if( !class_exists( 'CPAPPB_iCalExport' ) )
{
    class CPAPPB_iCalExport extends CPAPPB_BaseAddon
    {

        /************* ADDON SYSTEM - ATTRIBUTES AND METHODS *************/
		protected $addonID = "addon-iCalExport-20170903";
		protected $name = "iCal Export Addon";
		protected $description;
        public $category = ' Add-ons included in this plugin version';
        public $help = 'https://apphourbooking.dwbooster.com/blog/2018/12/19/adding-google-iphone-outlook/';

        private $timezones = array('Africa/Abidjan','Africa/Accra','Africa/Addis_Ababa','Africa/Algiers','Africa/Asmara','Africa/Bamako','Africa/Bangui','Africa/Banjul','Africa/Bissau','Africa/Blantyre','Africa/Brazzaville','Africa/Bujumbura','Africa/Cairo','Africa/Casablanca','Africa/Ceuta','Africa/Conakry','Africa/Dakar','Africa/Dar_es_Salaam','Africa/Djibouti','Africa/Douala','Africa/El_Aaiun','Africa/Freetown','Africa/Gaborone','Africa/Harare','Africa/Johannesburg','Africa/Juba','Africa/Kampala','Africa/Khartoum','Africa/Kigali','Africa/Kinshasa','Africa/Lagos','Africa/Libreville','Africa/Lome','Africa/Luanda','Africa/Lubumbashi','Africa/Lusaka','Africa/Malabo','Africa/Maputo','Africa/Maseru','Africa/Mbabane','Africa/Mogadishu','Africa/Monrovia','Africa/Nairobi','Africa/Ndjamena','Africa/Niamey','Africa/Nouakchott','Africa/Ouagadougou','Africa/Porto-Novo','Africa/Sao_Tome','Africa/Tripoli','Africa/Tunis','Africa/Windhoek','America/Adak','America/Anchorage','America/Anguilla','America/Antigua','America/Araguaina','America/Argentina/Buenos_Aires','America/Argentina/Catamarca','America/Argentina/Cordoba','America/Argentina/Jujuy','America/Argentina/La_Rioja','America/Argentina/Mendoza','America/Argentina/Rio_Gallegos','America/Argentina/Salta','America/Argentina/San_Juan','America/Argentina/San_Luis','America/Argentina/Tucuman','America/Argentina/Ushuaia','America/Aruba','America/Asuncion','America/Atikokan','America/Bahia','America/Bahia_Banderas','America/Barbados','America/Belem','America/Belize','America/Blanc-Sablon','America/Boa_Vista','America/Bogota','America/Boise','America/Cambridge_Bay','America/Campo_Grande','America/Cancun','America/Caracas','America/Cayenne','America/Cayman','America/Chicago','America/Chihuahua','America/Costa_Rica','America/Creston','America/Cuiaba','America/Curacao','America/Danmarkshavn','America/Dawson','America/Dawson_Creek','America/Denver','America/Detroit','America/Dominica','America/Edmonton','America/Eirunepe','America/El_Salvador','America/Fort_Nelson','America/Fortaleza','America/Glace_Bay','America/Goose_Bay','America/Grand_Turk','America/Grenada','America/Guadeloupe','America/Guatemala','America/Guayaquil','America/Guyana','America/Halifax','America/Havana','America/Hermosillo','America/Indiana/Indianapolis','America/Indiana/Knox','America/Indiana/Marengo','America/Indiana/Petersburg','America/Indiana/Tell_City','America/Indiana/Vevay','America/Indiana/Vincennes','America/Indiana/Winamac','America/Inuvik','America/Iqaluit','America/Jamaica','America/Juneau','America/Kentucky/Louisville','America/Kentucky/Monticello','America/Kralendijk','America/La_Paz','America/Lima','America/Los_Angeles','America/Lower_Princes','America/Maceio','America/Managua','America/Manaus','America/Marigot','America/Martinique','America/Matamoros','America/Mazatlan','America/Menominee','America/Merida','America/Metlakatla','America/Mexico_City','America/Miquelon','America/Moncton','America/Monterrey','America/Montevideo','America/Montserrat','America/Nassau','America/New_York','America/Nipigon','America/Nome','America/Noronha','America/North_Dakota/Beulah','America/North_Dakota/Center','America/North_Dakota/New_Salem','America/Nuuk','America/Ojinaga','America/Panama','America/Pangnirtung','America/Paramaribo','America/Phoenix','America/Port_of_Spain','America/Port-au-Prince','America/Porto_Velho','America/Puerto_Rico','America/Punta_Arenas','America/Rainy_River','America/Rankin_Inlet','America/Recife','America/Regina','America/Resolute','America/Rio_Branco','America/Santarem','America/Santiago','America/Santo_Domingo','America/Sao_Paulo','America/Scoresbysund','America/Sitka','America/St_Barthelemy','America/St_Johns','America/St_Kitts','America/St_Lucia','America/St_Thomas','America/St_Vincent','America/Swift_Current','America/Tegucigalpa','America/Thule','America/Thunder_Bay','America/Tijuana','America/Toronto','America/Tortola','America/Vancouver','America/Whitehorse','America/Winnipeg','America/Yakutat','America/Yellowknife','Antarctica/Casey','Antarctica/Davis','Antarctica/DumontDUrville','Antarctica/Macquarie','Antarctica/Mawson','Antarctica/McMurdo','Antarctica/Palmer','Antarctica/Rothera','Antarctica/Syowa','Antarctica/Troll','Antarctica/Vostok','Arctic/Longyearbyen','Asia/Aden','Asia/Almaty','Asia/Amman','Asia/Anadyr','Asia/Aqtau','Asia/Aqtobe','Asia/Ashgabat','Asia/Atyrau','Asia/Baghdad','Asia/Bahrain','Asia/Baku','Asia/Bangkok','Asia/Barnaul','Asia/Beirut','Asia/Bishkek','Asia/Brunei','Asia/Chita','Asia/Choibalsan','Asia/Colombo','Asia/Damascus','Asia/Dhaka','Asia/Dili','Asia/Dubai','Asia/Dushanbe','Asia/Famagusta','Asia/Gaza','Asia/Hebron','Asia/Ho_Chi_Minh','Asia/Hong_Kong','Asia/Hovd','Asia/Irkutsk','Asia/Jakarta','Asia/Jayapura','Asia/Jerusalem','Asia/Kabul','Asia/Kamchatka','Asia/Karachi','Asia/Kathmandu','Asia/Khandyga','Asia/Kolkata','Asia/Krasnoyarsk','Asia/Kuala_Lumpur','Asia/Kuching','Asia/Kuwait','Asia/Macau','Asia/Magadan','Asia/Makassar','Asia/Manila','Asia/Muscat','Asia/Nicosia','Asia/Novokuznetsk','Asia/Novosibirsk','Asia/Omsk','Asia/Oral','Asia/Phnom_Penh','Asia/Pontianak','Asia/Pyongyang','Asia/Qatar','Asia/Qostanay','Asia/Qyzylorda','Asia/Riyadh','Asia/Sakhalin','Asia/Samarkand','Asia/Seoul','Asia/Shanghai','Asia/Singapore','Asia/Srednekolymsk','Asia/Taipei','Asia/Tashkent','Asia/Tbilisi','Asia/Tehran','Asia/Thimphu','Asia/Tokyo','Asia/Tomsk','Asia/Ulaanbaatar','Asia/Urumqi','Asia/Ust-Nera','Asia/Vientiane','Asia/Vladivostok','Asia/Yakutsk','Asia/Yangon','Asia/Yekaterinburg','Asia/Yerevan','Atlantic/Azores','Atlantic/Bermuda','Atlantic/Canary','Atlantic/Cape_Verde','Atlantic/Faroe','Atlantic/Madeira','Atlantic/Reykjavik','Atlantic/South_Georgia','Atlantic/St_Helena','Atlantic/Stanley','Australia/Adelaide','Australia/Brisbane','Australia/Broken_Hill','Australia/Darwin','Australia/Eucla','Australia/Hobart','Australia/Lindeman','Australia/Lord_Howe','Australia/Melbourne','Australia/Perth','Australia/Sydney','Europe/Amsterdam','Europe/Andorra','Europe/Astrakhan','Europe/Athens','Europe/Belgrade','Europe/Berlin','Europe/Bratislava','Europe/Brussels','Europe/Bucharest','Europe/Budapest','Europe/Busingen','Europe/Chisinau','Europe/Copenhagen','Europe/Dublin','Europe/Gibraltar','Europe/Guernsey','Europe/Helsinki','Europe/Isle_of_Man','Europe/Istanbul','Europe/Jersey','Europe/Kaliningrad','Europe/Kiev','Europe/Kirov','Europe/Lisbon','Europe/Ljubljana','Europe/London','Europe/Luxembourg','Europe/Madrid','Europe/Malta','Europe/Mariehamn','Europe/Minsk','Europe/Monaco','Europe/Moscow','Europe/Oslo','Europe/Paris','Europe/Podgorica','Europe/Prague','Europe/Riga','Europe/Rome','Europe/Samara','Europe/San_Marino','Europe/Sarajevo','Europe/Saratov','Europe/Simferopol','Europe/Skopje','Europe/Sofia','Europe/Stockholm','Europe/Tallinn','Europe/Tirane','Europe/Ulyanovsk','Europe/Uzhgorod','Europe/Vaduz','Europe/Vatican','Europe/Vienna','Europe/Vilnius','Europe/Volgograd','Europe/Warsaw','Europe/Zagreb','Europe/Zaporozhye','Europe/Zurich','Indian/Antananarivo','Indian/Chagos','Indian/Christmas','Indian/Cocos','Indian/Comoro','Indian/Kerguelen','Indian/Mahe','Indian/Maldives','Indian/Mauritius','Indian/Mayotte','Indian/Reunion','Pacific/Apia','Pacific/Auckland','Pacific/Bougainville','Pacific/Chatham','Pacific/Chuuk','Pacific/Easter','Pacific/Efate','Pacific/Fakaofo','Pacific/Fiji','Pacific/Funafuti','Pacific/Galapagos','Pacific/Gambier','Pacific/Guadalcanal','Pacific/Guam','Pacific/Honolulu','Pacific/Kanton','Pacific/Kiritimati','Pacific/Kosrae','Pacific/Kwajalein','Pacific/Majuro','Pacific/Marquesas','Pacific/Midway','Pacific/Nauru','Pacific/Niue','Pacific/Norfolk','Pacific/Noumea','Pacific/Pago_Pago','Pacific/Palau','Pacific/Pitcairn','Pacific/Pohnpei','Pacific/Port_Moresby','Pacific/Rarotonga','Pacific/Saipan','Pacific/Tahiti','Pacific/Tarawa','Pacific/Tongatapu','Pacific/Wake','Pacific/Wallis');

		public function get_addon_form_settings( $form_id )
		{
			global $wpdb, $cp_appb_plugin;

            $cp_appb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'attachical');
            $cp_appb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'base_summary');
            $cp_appb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'base_description');
            $cp_appb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'cal_tzid');
            $cp_appb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'ical_uselocal');

            $cp_appb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'ical_organizer');
            $cp_appb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'ical_organizername');
            $cp_appb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'ical_organizeremail');

			// Insertion in database
            if (
                isset( $_POST['CPAPPB_icalexport_id'], $_POST['anonce'] ) &&
                $cp_appb_plugin->check_current_user_access_settings( $form_id )
            ) {
                $anonce = sanitize_text_field( wp_unslash( $_POST['anonce'] ) );
                if (
                    wp_verify_nonce( $anonce, 'cpappb_actions_admin_form_' . intval( $form_id ) ) ||
                    wp_verify_nonce( $anonce, 'cpappb_actions_admin' )
                ) {
                    $wpdb->delete( $wpdb->prefix.$this->form_table, array( 'formid' => $form_id ), array( '%d' ) );
                    $wpdb->insert(
                                    $wpdb->prefix.$this->form_table,
                                    array(
                                        'formid' => $form_id,

                                        'observe_day_light'	 => sanitize_text_field(stripslashes_deep($_POST["observe_day_light"])),
                                        'ical_daylight_zone'	 => sanitize_text_field(stripslashes_deep($_POST["ical_daylight_zone"])),
                                        'cal_time_zone_modify'	 => sanitize_text_field(stripslashes_deep($_POST["cal_time_zone_modify"])),
                                        'attachical'	 => sanitize_text_field(stripslashes_deep($_POST["attachical"])),
                                        'base_summary'	 => stripslashes_deep($cp_appb_plugin->sanitize($_POST["base_summary"])), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
                                        'base_description'	 => stripslashes_deep($cp_appb_plugin->sanitize($_POST["base_description"])), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
                                        'cal_tzid'	 => sanitize_text_field(stripslashes_deep($_POST["cal_tzid"])),
                                        'ical_uselocal'	 => sanitize_text_field(stripslashes_deep($_POST["ical_uselocal"])),
                                        'ical_organizer'	 => sanitize_text_field(stripslashes_deep($_POST["ical_organizer"])),
                                        'ical_organizername'	 => sanitize_text_field(stripslashes_deep($_POST["ical_organizername"])),
                                        'ical_organizeremail'	 => sanitize_text_field(stripslashes_deep($_POST["ical_organizeremail"]))

                                    ),
                                    array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
                                );
                }
            }

			$rows = $wpdb->get_results(
						$wpdb->prepare( "SELECT * FROM ".$wpdb->prefix."cpappbk_icalexport WHERE formid=%d", $form_id )
					);
			if (!count($rows))
			{
			    $row["observe_day_light"] = "true";
			    $row["ical_daylight_zone"] = "EUROPE";
                $row["cal_time_zone_modify"] = '';
                $row["attachical"] = '';
                $row["cal_tzid"] = '';
                $row["base_summary"] = 'Booking for %email%';
                $row["base_description"] = 'Booking for %email%';
                $row["ical_uselocal"] = '0';
                $row["ical_organizer"] = '0';
                $row["ical_organizername"] = isset($_SERVER["HTTP_HOST"]) ? sanitize_text_field(wp_unslash($_SERVER["HTTP_HOST"])) : '';
                $row["ical_organizeremail"] = sanitize_email($cp_appb_plugin->get_option('fp_from_email'));
			} else {
			    $row["observe_day_light"] = $rows[0]->observe_day_light;
			    $row["ical_daylight_zone"] = $rows[0]->ical_daylight_zone;
                $row["cal_time_zone_modify"] = $rows[0]->cal_time_zone_modify;
                $row["attachical"] = $rows[0]->attachical;
                $row["cal_tzid"] = $rows[0]->cal_tzid;
                $row["base_summary"] = $rows[0]->base_summary;
                $row["base_description"] = $rows[0]->base_description;
                $row["ical_uselocal"] = $rows[0]->ical_uselocal;
                $row["ical_organizer"] = $rows[0]->ical_organizer;
                $row["ical_organizername"] = $rows[0]->ical_organizername;
                $row["ical_organizeremail"] = $rows[0]->ical_organizeremail;
			}
			?>
			<div id="metabox_basic_settings" class="postbox" >
				<h3 class='hndle' style="padding:5px;"><span><?php print esc_html($this->name); ?></span></h3>
				<div class="inside">
				   <input type="hidden" name="CPAPPB_icalexport_id" value="1" />
                   iCal link:
                   <div style="border:1px dotted black;padding:5px;">
                    <a href="<?php echo esc_attr($this->getiCalLink($form_id)); ?>"><?php echo esc_html($this->getiCalLink($form_id)); ?></a>
                   </div>
                   <p>To export the iCal link with Google Calendar on a regular basis, please read the instructions on this Google page:</p>
                   <p><a href="https://support.google.com/calendar/answer/37100?hl=en">https://support.google.com/calendar/answer/37100?hl=en</a></p>
                   <p>This will automatically export the bookings stored in the plugin to the Google Calendar (one way sync).</p>
                   <hr />
                   <table class="form-table">
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('iCal timezone difference', 'appointment-hour-booking');  ?></th>
                    <td><select name="cal_time_zone_modify">
                          <option value="">- none (use WordPress / selected timezone) -</option>
                          <?php
                            for ($i=-23;$i<24; $i++)
                            {
                                $orgi = $i;
                                if ($orgi > 0) $orgi--;
                                $text = " ".($i<=0?"":"+").$i.":30 hours"; $text2 = " ".($i<=0?"+".(-1*$orgi):"-".$orgi).":30 hours";
                                echo '<option value="'.esc_attr($text).'" '.(trim($row["cal_time_zone_modify"]) == trim($text)?' selected':'').'>'.esc_html($text2).'</option>';
                                $text_a = " ".($i<=0?"":"+").$i." hours"; $text_a2 = " ".($i<=0?"+".(-1*$i):"-".$i).":00 hours";
                                echo '<option value="'.esc_attr($text_a).'" '.(trim($row["cal_time_zone_modify"]) == trim($text_a)?' selected':'').'>'.esc_html($text_a2).'</option>';
                            }
                          ?>
                         </select>
                         <br /><em>Note: Only used if no timezone is selected below. Based on your computer timezone, your current UTC offset is <strong><span id="ahbrectime"></span> hours</strong>.</em>
                    </td>
                    </tr>


                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('Include timezone ID in iCal file?', 'appointment-hour-booking'); ?></th>
                    <td><select name="cal_tzid">
                          <option value="" <?php if ($row["cal_tzid"] == '') echo ' selected'; ?>>- Auto (use WordPress site timezone) -</option>
                          <?php foreach ($this->timezones as $value) { ?>
                          <option value="<?php echo esc_attr($value); ?>"  <?php if ($row["cal_tzid"] == $value) echo ' selected'; ?>><?php echo esc_html($value); ?></option>
                          <?php } ?>
                         </select>
                         <br /><em>Note: Recommended. Selecting your timezone automatically converts bookings to UTC and handles winter/summer daylight saving time (DST) accurately. When a timezone is selected here, the manual offset and DST options are ignored.</em>
                    </td>
                    </tr>


                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('Observe daylight saving time?', 'appointment-hour-booking'); ?></th>
                    <td><select name="observe_day_light">
                          <option value="true" <?php if ($row["observe_day_light"] == '' || $row["observe_day_light"] == 'true') echo ' selected'; ?>>Yes</option>
                          <option value="false" <?php if ($row["observe_day_light"] == 'false') echo ' selected'; ?>>No</option>
                         </select>
                         <br /><em>Note: Applies only when using a manual timezone offset without a named timezone.</em>
                    </td>
                    </tr>
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('Daylight saving time zone', 'appointment-hour-booking'); ?></th>
                    <td><select name="ical_daylight_zone">
                          <option value="EUROPE" <?php if ($row["ical_daylight_zone"] == '' || $row["ical_daylight_zone"] == 'EUROPE') echo ' selected'; ?>>Europe</option>
                          <option value="USA" <?php if ($row["ical_daylight_zone"] == 'USA') echo ' selected'; ?>>USA</option>
                          <option value="AU" <?php if ($row["ical_daylight_zone"] == 'AU') echo ' selected'; ?>>AUSTRALIA</option>
                          <option value="NZ" <?php if ($row["ical_daylight_zone"] == 'NZ') echo ' selected'; ?>>NEW ZEALAND</option>
                         </select>
                    </td>
                    </tr>
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('Time conversion type', 'appointment-hour-booking'); ?></th>
                    <td><select name="ical_uselocal">
                          <option value="0" <?php if ($row["ical_uselocal"] == '' || $row["ical_uselocal"] == '0') echo ' selected'; ?>>Automatic timezone conversion</option>
                          <option value="1" <?php if ($row["ical_uselocal"] == '1') echo ' selected'; ?>>No timezone conversion (fixed to local time)</option>
                         </select>
                    </td>
                    </tr>
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('Attach iCal file to notification emails?', 'appointment-hour-booking'); ?></th>
                    <td><select name="attachical">
                          <option value="0" <?php if ($row["attachical"] == '' || $row["attachical"] == '0') echo ' selected'; ?>>No</option>
                          <option value="1" <?php if ($row["attachical"] == '1') echo ' selected'; ?>>Yes - for all emails (excluding cancelled and rejected items)</option>
                          <option value="2" <?php if ($row["attachical"] == '2') echo ' selected'; ?>>Yes - for approved items only</option>
                         </select>
                         <br />
                    </td>
                    </tr>
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('iCal entry summary', 'appointment-hour-booking'); ?></th>
                    <td><textarea name="base_summary"><?php echo esc_textarea($row["base_summary"]); ?></textarea>
                         <br />
                         <em>* Note: You can get the field IDs/tags from the form builder.</em>
                    </td>
                    </tr>
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('iCal entry description', 'appointment-hour-booking'); ?></th>
                    <td><textarea name="base_description"><?php echo esc_textarea($row["base_description"]); ?></textarea>
                         <br />
                         <em>* Note: You can get the field IDs/tags from the form builder.</em>
                    </td>
                    </tr>

                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('Include Organizer info?', 'appointment-hour-booking'); ?></th>
                    <td><select name="ical_organizer" id="ical_organizer" onchange="javascript:ahb_icalexp_checkorg();">
                          <option value="0" <?php if ($row["ical_organizer"] == '' || $row["ical_organizer"] == '0') echo ' selected'; ?>>No</option>
                          <option value="1" <?php if ($row["ical_organizer"] == '1') echo ' selected'; ?>>Yes</option>
                         </select>
                         <div id="ahb_ical_organizerdata" style="margin-top:10px;">
                           <strong><?php esc_html_e('Organizer name', 'appointment-hour-booking'); ?>:</strong><br />
                           <input name="ical_organizername" type="text" size="40" value="<?php echo esc_attr($row["ical_organizername"]); ?>" /><br /><br />
                           <strong><?php esc_html_e('Organizer email', 'appointment-hour-booking'); ?>:</strong><br />
                           <input name="ical_organizeremail" type="text" size="40" value="<?php echo esc_attr($row["ical_organizeremail"]); ?>" />


                         </div>
                    </td>
                    </tr>

                  </table>
				</div>
			</div>
            <script>
function ahb_icalexp_checkorg() {
    document.getElementById("ahb_ical_organizerdata").style.display = (document.getElementById("ical_organizer").options.selectedIndex == 0 ? 'none' : '');
}
function ahbstartTime() {
  var today = new Date();
  var diff = -1*parseInt(today.getTimezoneOffset()/60);
  if (diff >0) diff = "+"+diff;
  document.getElementById("ahbrectime").innerHTML = diff;
}
ahbstartTime();
ahb_icalexp_checkorg();
            </script>
			<?php
		} // end get_addon_form_settings



		/************************ ADDON CODE *****************************/

        /************************ ATTRIBUTES *****************************/

        private $form_table = 'cpappbk_icalexport';
        private $_inserted = false;
        private $temp_files = array();

        /************************ CONSTRUCT *****************************/

        function __construct()
        {
            $this->description = $this->tr_apply("The add-on adds support for exporting iCal files.", 'appointment-hour-booking' );
            if( !$this->addon_is_active() ) return;

            add_action( 'init', array( &$this, 'pp_iCalExport_update_status' ), 10, 1 );
            add_filter( 'cpappb_email_attachments', array( &$this, 'attach_ical_file' ), 10, 3 );
            add_action( 'shutdown', array( &$this, 'cleanup_temp_files' ) );

            $this->update_database();

            $passcode = get_option('CPAHB_PASSCODE',"");
            if ($passcode == '')
            {
                $passcode = wp_generate_uuid4();
                update_option( 'CPAHB_PASSCODE', $passcode);
            }
        }

        public function cleanup_temp_files()
        {
            foreach ( $this->temp_files as $file_path ) {
                if ( file_exists( $file_path ) ) {
                    wp_delete_file( $file_path );
                }
            }
            $this->temp_files = array();
        }


        		/**
         * Create the database tables
         */
        protected function update_database() {
            global $wpdb;

            $charset_collate = $wpdb->get_charset_collate();

            $table_name = $wpdb->prefix . sanitize_key( $this->form_table );

            $sql = "CREATE TABLE {$table_name} (
                id mediumint(9) NOT NULL AUTO_INCREMENT,
                formid int NOT NULL,
                cal_time_zone_modify varchar(255) DEFAULT '' NOT NULL,
                observe_day_light varchar(255) DEFAULT '' NOT NULL,
                ical_daylight_zone varchar(255) DEFAULT '' NOT NULL,
                attachical varchar(10) DEFAULT '' NOT NULL,
                base_summary text,
                base_description text,
                cal_tzid text,
                ical_uselocal text,
                UNIQUE KEY id (id)
            ) $charset_collate;";

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta( $sql );
        } // end update_database

        /************************ PRIVATE METHODS *****************************/

        private function getiCalLink($form_id)
        {
            global $cp_appb_plugin;
            return $cp_appb_plugin->get_site_url()."?cpappb_app=calfeed&id=".$form_id."&verify=".substr(md5($form_id.get_option('CPAHB_PASSCODE',"")),0,10);
        }

        /**
         * Return default iCal settings object when a form has not saved custom iCal settings yet.
         */
        private function get_default_settings_object()
        {
            $obj                       = new stdClass();
            $obj->observe_day_light    = 'true';
            $obj->ical_daylight_zone   = 'EUROPE';
            $obj->cal_time_zone_modify = '';
            $obj->attachical           = '0';
            $obj->cal_tzid             = '';
            $obj->base_summary         = 'Booking for %email%';
            $obj->base_description     = 'Booking for %email%';
            $obj->ical_uselocal        = '0';
            $obj->ical_organizer       = '0';
            $obj->ical_organizername   = '';
            $obj->ical_organizeremail  = '';
            return $obj;
        }

        /**
         * Parse legacy cal_time_zone_modify values such as "-1 hours", "+2 hours", "-1:30 hours"
         * into signed minutes to add when converting local time to UTC.
         */
        private function parse_offset_minutes( $modify_str )
        {
            $modify_str = trim( (string) $modify_str );
            if ( '' === $modify_str ) {
                return 0;
            }

            if ( preg_match( '/^([+-])?\s*(\d+)(?::(\d{2}))?\s*hours?$/i', $modify_str, $matches ) ) {
                $sign  = ( isset( $matches[1] ) && '-' === $matches[1] ) ? -1 : 1;
                $hours = intval( $matches[2] );
                $mins  = isset( $matches[3] ) && '' !== $matches[3] ? intval( $matches[3] ) : 0;
                return $sign * ( ( $hours * 60 ) + $mins );
            }

            return 0;
        }

        /**
         * Determine whether a YYYY-MM-DD booking date falls inside DST for manual legacy zones.
         */
        private function is_date_in_dst( $date_ymd, $zone )
        {
            if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date_ymd, $m ) ) {
                return false;
            }

            $year = intval( $m[1] );
            $zone = strtoupper( trim( (string) $zone ) );

            try {
                $utc      = new DateTimeZone( 'UTC' );
                $date_obj = new DateTime( $date_ymd . ' 00:00:00', $utc );

                if ( 'AU' === $zone ) {
                    // Southern Hemisphere: First Sunday of October -> First Sunday of April
                    $dst_start = new DateTime( "first Sunday of October {$year}", $utc );
                    $dst_stop  = new DateTime( "first Sunday of April {$year}", $utc );
                    return ( $date_obj >= $dst_start || $date_obj < $dst_stop );
                }

                if ( 'NZ' === $zone ) {
                    // Southern Hemisphere: Last Sunday of September -> First Sunday of April
                    $dst_start = new DateTime( "last Sunday of September {$year}", $utc );
                    $dst_stop  = new DateTime( "first Sunday of April {$year}", $utc );
                    return ( $date_obj >= $dst_start || $date_obj < $dst_stop );
                }

                if ( 'EUROPE' === $zone ) {
                    // Northern Hemisphere: Last Sunday of March -> Last Sunday of October
                    $dst_start = new DateTime( "last Sunday of March {$year}", $utc );
                    $dst_stop  = new DateTime( "last Sunday of October {$year}", $utc );
                    return ( $date_obj >= $dst_start && $date_obj < $dst_stop );
                }

                // USA: Second Sunday of March -> First Sunday of November
                $dst_start = new DateTime( "second Sunday of March {$year}", $utc );
                $dst_stop  = new DateTime( "first Sunday of November {$year}", $utc );
                return ( $date_obj >= $dst_start && $date_obj < $dst_stop );
            } catch ( Exception $e ) {
                return false;
            }
        }

        /**
         * Build RFC 5545 DTSTART and DTEND property values consistently for both the iCal feed and email attachments.
         *
         * @param string   $date             Booking date (YYYY-MM-DD).
         * @param string   $slot             Booking slot ("HH:MM/HH:MM").
         * @param int      $duration_minutes Duration in minutes.
         * @param stdClass $settings         iCal add-on settings row.
         * @return array                     Array with 'dtstart' and 'dtend' strings (starting with ':').
         */
        private function build_ical_event_times( $date, $slot, $duration_minutes, $settings )
        {
            $time_parts = explode( '/', (string) $slot );
            $start_time = isset( $time_parts[0] ) ? trim( $time_parts[0] ) : '00:00';
            $start_raw  = trim( (string) $date ) . ' ' . $start_time;
            $duration   = max( 0, intval( $duration_minutes ) );
            $utc        = new DateTimeZone( 'UTC' );

            // 1. Fixed to local time (floating time): never apply timezone offsets or DST shifts.
            if ( isset( $settings->ical_uselocal ) && '1' === (string) $settings->ical_uselocal ) {
                try {
                    $dt_start = new DateTime( $start_raw, $utc );
                    $dt_end   = clone $dt_start;
                    $dt_end->modify( '+' . $duration . ' minutes' );

                    return array(
                        'dtstart' => ':' . $dt_start->format( 'Ymd\THis' ),
                        'dtend'   => ':' . $dt_end->format( 'Ymd\THis' ),
                    );
                } catch ( Exception $e ) {
                    $start_ts = strtotime( $start_raw . ' UTC' );
                    $end_ts   = $start_ts + ( $duration * 60 );
                    return array(
                        'dtstart' => ':' . gmdate( 'Ymd\THis', $start_ts ),
                        'dtend'   => ':' . gmdate( 'Ymd\THis', $end_ts ),
                    );
                }
            }

            // 2. Explicit IANA timezone selected: convert accurately to UTC (handles winter/summer DST automatically).
            $tzid = isset( $settings->cal_tzid ) ? trim( (string) $settings->cal_tzid ) : '';
            if ( '' !== $tzid ) {
                try {
                    $tz       = new DateTimeZone( $tzid );
                    $dt_start = new DateTime( $start_raw, $tz );
                    $dt_start->setTimezone( $utc );
                    $dt_end   = clone $dt_start;
                    $dt_end->modify( '+' . $duration . ' minutes' );

                    return array(
                        'dtstart' => ':' . $dt_start->format( 'Ymd\THis\Z' ),
                        'dtend'   => ':' . $dt_end->format( 'Ymd\THis\Z' ),
                    );
                } catch ( Exception $e ) {
                    // Fall through if an invalid timezone string was stored.
                }
            }

            // 3. No explicit TZID and no manual offset: use WordPress site timezone automatically.
            $manual_modify = isset( $settings->cal_time_zone_modify ) ? trim( (string) $settings->cal_time_zone_modify ) : '';
            if ( '' === $manual_modify ) {
                $wp_tz_string = (string) get_option( 'timezone_string', '' );
                if ( '' !== $wp_tz_string ) {
                    try {
                        $tz       = new DateTimeZone( $wp_tz_string );
                        $dt_start = new DateTime( $start_raw, $tz );
                        $dt_start->setTimezone( $utc );
                        $dt_end   = clone $dt_start;
                        $dt_end->modify( '+' . $duration . ' minutes' );

                        return array(
                            'dtstart' => ':' . $dt_start->format( 'Ymd\THis\Z' ),
                            'dtend'   => ':' . $dt_end->format( 'Ymd\THis\Z' ),
                        );
                    } catch ( Exception $e ) {
                        // Fall through to GMT offset handling.
                    }
                }

                // WordPress configured with a manual GMT offset (e.g. UTC+1).
                $gmt_offset     = floatval( get_option( 'gmt_offset', 0 ) );
                $offset_minutes = intval( round( -1 * $gmt_offset * 60 ) );
            } else {
                // 4. Legacy manual offset (e.g. "-1 hours", "+5:30 hours").
                $offset_minutes = $this->parse_offset_minutes( $manual_modify );
            }

            // Apply manual DST adjustment only when no named IANA timezone was used.
            if ( isset( $settings->observe_day_light ) && 'true' === (string) $settings->observe_day_light ) {
                $dst_zone = isset( $settings->ical_daylight_zone ) ? $settings->ical_daylight_zone : 'EUROPE';
                if ( $this->is_date_in_dst( trim( (string) $date ), $dst_zone ) ) {
                    $offset_minutes -= 60;
                }
            }

            try {
                $dt_start = new DateTime( $start_raw, $utc );
                if ( 0 !== $offset_minutes ) {
                    $dt_start->modify( ( $offset_minutes > 0 ? '+' : '' ) . $offset_minutes . ' minutes' );
                }
                $dt_end = clone $dt_start;
                $dt_end->modify( '+' . $duration . ' minutes' );

                return array(
                    'dtstart' => ':' . $dt_start->format( 'Ymd\THis\Z' ),
                    'dtend'   => ':' . $dt_end->format( 'Ymd\THis\Z' ),
                );
            } catch ( Exception $e ) {
                $start_ts = strtotime( $start_raw . ' UTC' ) + ( $offset_minutes * 60 );
                $end_ts   = $start_ts + ( $duration * 60 );

                return array(
                    'dtstart' => ':' . gmdate( 'Ymd\THis\Z', $start_ts ),
                    'dtend'   => ':' . gmdate( 'Ymd\THis\Z', $end_ts ),
                );
            }
        }

        /**
         * Convert a stored WordPress local MySQL timestamp (or Unix timestamp) to RFC 5545 UTC format.
         */
        private function format_utc_stamp( $timestamp_or_mysql )
        {
            if ( is_int( $timestamp_or_mysql ) || ctype_digit( (string) $timestamp_or_mysql ) ) {
                return gmdate( 'Ymd\THis\Z', intval( $timestamp_or_mysql ) );
            }

            try {
                $tz = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
                $dt = new DateTime( (string) $timestamp_or_mysql, $tz );
                $dt->setTimezone( new DateTimeZone( 'UTC' ) );
                return $dt->format( 'Ymd\THis\Z' );
            } catch ( Exception $e ) {
                $ts = strtotime( (string) $timestamp_or_mysql );
                return gmdate( 'Ymd\THis\Z', $ts ? $ts : time() );
            }
        }

		public function pp_iCalExport_update_status( )
		{
            global $wpdb, $cp_appb_plugin;

            if (!isset($_GET["cpappb_app"]) || $_GET["cpappb_app"] != 'calfeed')
                return;

            if (isset($_GET["id"]) && isset($_GET["verify"]) && substr(md5(intval($_GET["id"]).get_option('CPAHB_PASSCODE',"")),0,10) == $_GET["verify"])
                $this->export_iCal(intval($_GET["id"]));
            else
                echo 'Access denied - verify value is not correct.';
            exit ();
		}

       	private function export_iCal( $form_id, $date_from = 'today -1 month', $date_to = 'today +10 years')
		{
            global $wpdb, $cp_appb_plugin;

            header("Content-Type: text/calendar; charset=utf-8");
            header("Content-Disposition: attachment; filename=\"events_".gmdate("Y-m-d_H-i-s").".ics\"");

            $updatefeaturetime = strtotime('2019-03-05');

            echo "BEGIN:VCALENDAR\r\n";
            echo "PRODID:-//CodePeople//Appointment Hour Booking for WordPress//EN\r\n";
            echo "VERSION:2.0\r\n";

            $icalSettings = $wpdb->get_results(
						$wpdb->prepare( "SELECT * FROM ".$wpdb->prefix."cpappbk_icalexport WHERE formid=%d", $form_id )
					);
            $settings = ! empty( $icalSettings ) ? $icalSettings[0] : $this->get_default_settings_object();

            $from = gmdate("Y-m-d",strtotime($date_from));
            $to = gmdate("Y-m-d",strtotime($date_to));

            $table_name = $wpdb->prefix . 'cpappbk_messages';
            $sql  = "SELECT id, time, notifyto, posted_data, data, ipaddr FROM {$table_name} WHERE notifyto <> %s ";
            $args = array( $cp_appb_plugin->blocked_by_admin_indicator );
            if ( $form_id ) {
                $sql   .= "AND formid = %d ";
                $args[] = $form_id;
            }
            $sql   .= "AND time <= %s ORDER BY time DESC LIMIT 0, 1000";
            $args[] = $to;

            // Ignore the sniffer warning since $sql contains properly prepared SQL
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );

            $blockedstatuses = explode(",", get_option('cp_cpappb_statuses_block',''));
            $blockedstatuses[] = '';

            $server_name = isset($_SERVER["SERVER_NAME"]) ? sanitize_text_field(wp_unslash($_SERVER["SERVER_NAME"])) : 'localhost';

            foreach($rows as $item)
                if ($item->ipaddr != 'remote-ical-file')
                {
                    $data = unserialize($item->posted_data);
					if (!is_array($data)) $data = array();
					if (!isset($data["apps"]) || !is_array($data["apps"])) $data["apps"] = array();
                    $ct = 0;
                    foreach($data["apps"] as $app)
                        if (
                            $app["date"] >= $from && $app["date"] <= $to
                            && (!isset($app["cancelled"]) || in_array($app["cancelled"],$blockedstatuses))
                           )
                        {
                            $ct++;
                            $submissiontime = strtotime($item->time);
                            $utc_stamp      = $this->format_utc_stamp($item->time);
                            $event_times    = $this->build_ical_event_times($app["date"], $app["slot"], $app["duration"], $settings);

                            $base_summary = $settings->base_summary;
                            $base_description = $settings->base_description;

                            $base_summary = str_replace ('<%', '%', $base_summary);
                            $base_description = str_replace ('<%', '%', $base_description);
                            $base_summary = str_replace ('%>', '%', $base_summary);
                            $base_description = str_replace ('%>', '%', $base_description);

                            $base_summary = str_replace('%apps%', $cp_appb_plugin->get_appointments_text($data["apps"]), $base_summary);
                            $base_description = str_replace('%apps%', $cp_appb_plugin->get_appointments_text($data["apps"]), $base_description);
                            foreach ($data as $itemgt => $value)
                            {
                                $base_summary = str_replace('%'.$itemgt.'%',(is_array($value)?($cp_appb_plugin->recursive_implode(", ",$value)):($value)),$base_summary);
                                $base_description = str_replace('%'.$itemgt.'%',(is_array($value)?($cp_appb_plugin->recursive_implode(", ",$value)):($value)),$base_description);
                            }

                            $base_summary = $cp_appb_plugin->replace_tags($base_summary, $data, false, $ct-1);
                            $base_description = $cp_appb_plugin->replace_tags($base_description, $data, false, $ct-1);

                            $base_summary = str_replace("<br>",'\n',str_replace("<br />",'\n',str_replace("\r",'',str_replace("\n",'\n',$base_summary)) ));
                            $base_description = str_replace("<br>",'\n',str_replace("<br />",'\n',str_replace("\r",'',str_replace("\n",'\n',$base_description)) ));

                            echo "BEGIN:VEVENT\r\n";
                            echo "DTSTART".esc_html($event_times['dtstart'])."\r\n";
                            echo "DTEND".esc_html($event_times['dtend'])."\r\n";
                            echo "DTSTAMP:".esc_html($utc_stamp)."\r\n";
                            echo "UID:uid".esc_html($item->id.'_'.$ct."@".$server_name.($submissiontime > $updatefeaturetime?$form_id:''))."\r\n";
                            echo "DESCRIPTION:".esc_html(wp_strip_all_tags($base_description))."\r\n";
                            echo "LAST-MODIFIED:".esc_html($utc_stamp)."\r\n";
                            echo "LOCATION:\r\n";
                            echo "SEQUENCE:0\r\n";
                            echo "STATUS:CONFIRMED\r\n";
                            if ($settings->ical_organizer == '1')
                                echo "ORGANIZER;CN=\"".esc_html($cp_appb_plugin->replace_tags($settings->ical_organizername, $data, false, $ct-1))."\":MAILTO:".esc_html(sanitize_email($cp_appb_plugin->replace_tags($settings->ical_organizeremail, $data, false, $ct-1)))."\r\n";
                            echo "SUMMARY:".esc_html(wp_strip_all_tags($base_summary))."\r\n";
                            echo "TRANSP:OPAQUE\r\n";
                            echo "END:VEVENT\r\n";
                        }
                }

            echo "END:VCALENDAR\r\n";
            exit ();
		}


        function attach_ical_file( $attachments, $params, $form_id)
        {
            global $wpdb, $cp_appb_plugin, $wp_filesystem;

            $updatefeaturetime = strtotime('2019-03-05');

            $icalSettings = $wpdb->get_results(
						$wpdb->prepare( "SELECT * FROM ".$wpdb->prefix."cpappbk_icalexport WHERE formid=%d", $form_id )
					);

            if ( empty( $icalSettings ) || ( $icalSettings[0]->attachical != '1' && $icalSettings[0]->attachical != '2' ) )
                return $attachments;

            $settings    = $icalSettings[0];
            $server_name = isset($_SERVER["SERVER_NAME"]) ? sanitize_text_field(wp_unslash($_SERVER["SERVER_NAME"])) : 'localhost';

            $data = $params;
            $ct = 0;
            foreach($data["apps"] as $app)
            {
                $status_lower = isset($app["cancelled"]) ? strtolower(trim((string) $app["cancelled"])) : '';
                if
                  (
                   $status_lower !== 'cancelled' &&
                   $status_lower !== 'cancelled by customer' &&
                   $status_lower !== 'rejected' &&
                   ($settings->attachical != '2' || $status_lower === '' || $status_lower === 'approved')
                  )
                {
                    $ct++;
                    $submissiontime = time();
                    $utc_stamp      = $this->format_utc_stamp($submissiontime);
                    $event_times    = $this->build_ical_event_times($app["date"], $app["slot"], $app["duration"], $settings);

                    $base_summary = $settings->base_summary;
                    $base_description = $settings->base_description;

                    $base_summary = str_replace ('<%', '%', $base_summary);
                    $base_description = str_replace ('<%', '%', $base_description);
                    $base_summary = str_replace ('%>', '%', $base_summary);
                    $base_description = str_replace ('%>', '%', $base_description);

                    $base_summary = str_replace('%apps%', $cp_appb_plugin->get_appointments_text($data["apps"]), $base_summary);
                    $base_description = str_replace('%apps%', $cp_appb_plugin->get_appointments_text($data["apps"]), $base_description);
                    foreach ($data as $itemgt => $value)
                    {
                        $base_summary = str_replace('%'.$itemgt.'%',@(is_array($value)?($cp_appb_plugin->recursive_implode(", ",$value)):($value)),$base_summary);
                        $base_description = str_replace('%'.$itemgt.'%',@(is_array($value)?($cp_appb_plugin->recursive_implode(", ",$value)):($value)),$base_description);
                    }

                    $base_summary = $cp_appb_plugin->replace_tags($base_summary, $data, false, $ct-1);
                    $base_description = $cp_appb_plugin->replace_tags($base_description, $data, false, $ct-1);

                    $base_summary = str_replace("<br>",'\n',str_replace("<br />",'\n',str_replace("\r",'',str_replace("\n",'\n',$base_summary)) ));
                    $base_description = str_replace("<br>",'\n',str_replace("<br />",'\n',str_replace("\r",'',str_replace("\n",'\n',$base_description)) ));

                    $buffer  = "BEGIN:VCALENDAR\r\n";
                    $buffer .= "PRODID:-//CodePeople//Appointment Hour Booking for WordPress//EN\r\n";
                    $buffer .= "VERSION:2.0\r\n";
                    $buffer .= "X-MS-OLK-FORCEINSPECTOROPEN:TRUE\r\n";

                    $buffer .= "BEGIN:VEVENT\r\n";
                    $buffer .= "DTSTART".esc_html($event_times['dtstart'])."\r\n";
                    $buffer .= "DTEND".esc_html($event_times['dtend'])."\r\n";
                    $buffer .= "DTSTAMP:".esc_html($utc_stamp)."\r\n";
                    $buffer .= "UID:uid".esc_html($params["itemnumber"].'_'.$ct."@".$server_name.($submissiontime > $updatefeaturetime?$form_id:''))."\r\n";
                    $buffer .= "DESCRIPTION:".wp_strip_all_tags($base_description)."\r\n";
                    $buffer .= "LAST-MODIFIED:".esc_html($utc_stamp)."\r\n";
                    $buffer .= "LOCATION:\r\n";
                    $buffer .= "SEQUENCE:0\r\n";
                    $buffer .= "STATUS:CONFIRMED\r\n";

                    if ($settings->ical_organizer == '1')
                        $buffer .= "ORGANIZER;CN=\"".esc_html($cp_appb_plugin->replace_tags($settings->ical_organizername, $data, false, $ct-1))."\":MAILTO:".sanitize_email($cp_appb_plugin->replace_tags($settings->ical_organizeremail, $data, false, $ct-1))."\r\n";
                    $buffer .= "SUMMARY:".wp_strip_all_tags($base_summary)."\r\n";
                    $buffer .= "TRANSP:OPAQUE\r\n";
                    $buffer .= "END:VEVENT\r\n";

                    $buffer .= "END:VCALENDAR\r\n";

                    if ( empty( $wp_filesystem ) ) {
                        require_once ABSPATH . 'wp-admin/includes/file.php';
                        WP_Filesystem();
                    }

                    $tmp_dir   = trailingslashit( get_temp_dir() );
                    $filename1 = sanitize_file_name( 'Appointment_' . intval( $params["itemnumber"] ) . '_' . $ct . '.ics' );
                    $file_path = $tmp_dir . wp_unique_filename( $tmp_dir, $filename1 );

                    if ( ! empty( $wp_filesystem ) && $wp_filesystem->put_contents( $file_path, $buffer, FS_CHMOD_FILE ) ) {
                        $this->temp_files[] = $file_path;
                        $attachments[]      = $file_path;
                    }
                }
            }

            return $attachments;
        }



    } // End Class

    // Main add-on code
    $cpappb_iCalExport_obj = new CPAPPB_iCalExport();

	// Add addon object to the objects list
	global $cpappb_addons_objs_list;
	$cpappb_addons_objs_list[ $cpappb_iCalExport_obj->get_addon_id() ] = $cpappb_iCalExport_obj;
}
