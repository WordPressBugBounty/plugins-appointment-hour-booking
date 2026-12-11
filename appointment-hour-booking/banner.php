<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

global $codepeople_promote_banner_plugins;
if(empty($codepeople_promote_banner_plugins)) $codepeople_promote_banner_plugins = array();
if(!function_exists( 'codepeople_add_promote_banner' ))
{
	function codepeople_add_promote_banner($wp_admin_bar)
	{
		global $codepeople_promote_banner_plugins;

		if( empty($codepeople_promote_banner_plugins) || !is_admin() ) return;

        $screen = get_current_screen();
        if ( ($screen->post_type == 'page' || $screen->post_type == 'post') && $screen->base == 'post') return;

		// Take action over the banner
		if(isset($_POST['codepeople_promote_banner_nonce']) && wp_verify_nonce(sanitize_text_field($_POST['codepeople_promote_banner_nonce']), __FILE__))
		{
			if(
				!empty($_POST['codepeople_promote_banner_plugin']) &&
				!empty($codepeople_promote_banner_plugins[$_POST['codepeople_promote_banner_plugin']])
			)
			{
				set_transient( 'codepeople_promote_banner_'.sanitize_text_field($_POST['codepeople_promote_banner_plugin']), -1, 0);
				if(
					!empty($_POST['codepeople_promote_banner_action']) &&
					$_POST['codepeople_promote_banner_action'] == 'set-review' &&
					!empty($codepeople_promote_banner_plugins[$_POST['codepeople_promote_banner_plugin']]['plugin_url'])
				)
				{
					print '<script>document.location.href="'.esc_js($codepeople_promote_banner_plugins[sanitize_key($_POST['codepeople_promote_banner_plugin'])]['plugin_url']).'";</script>';
				}
			}
		}

		$minimum_days = 86400*7;
		$now = time();

		foreach($codepeople_promote_banner_plugins as $plugin_slug => $plugin_data )
		{
			$value = get_transient( 'codepeople_promote_banner_'.$plugin_slug );
			if( $value === false )
			{
				$value = $now;
				set_transient( 'codepeople_promote_banner_'.$plugin_slug, $value, 0 );
			}

			if($minimum_days <= abs($now-$value) && 0<$value)
			{
				?>
				<style>
					#codepeople-review-banner{display:flex;align-items:flex-start;gap:16px;width:calc(100% - 20px);margin:14px 20px 10px 0;padding:16px 20px;background:#fff;border:1px solid #dcdcde;border-left:4px solid #2271b1;border-radius:8px;box-shadow:0 1px 2px rgba(15,23,42,.05);box-sizing:border-box;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif;}
					#codepeople-review-banner .codepeople-review-banner-picture img{width:64px;height:64px;border-radius:50%;border:1px solid #dcdcde;display:block;}
					#codepeople-review-banner .codepeople-review-banner-content{flex:1;min-width:0;}
					#codepeople-review-banner .codepeople-review-banner-text p{margin:0 0 12px 0;font-size:13.5px;line-height:1.5;color:#1d2327;}
					#codepeople-review-banner .codepeople-review-banner-buttons{display:flex;flex-wrap:wrap;align-items:center;gap:8px 10px;}
					#codepeople-review-banner .codepeople-review-banner-buttons form{margin:0;}
					#codepeople-review-banner .codepeople-review-banner-support{margin:10px 0 0 0;font-size:12.5px;color:#50575e;}
					@media screen and (max-width:760px){#codepeople-review-banner{flex-direction:column;}#codepeople-review-banner .codepeople-review-banner-picture{display:none;}}
				</style>
				<div id="codepeople-review-banner">
					<div class="codepeople-review-banner-picture">
						<img alt="" src="https://secure.gravatar.com/avatar/c0662edcefb5a4e2ab12803856ba2358?s=150&amp;d=mm&amp;r=g" />
					</div>
					<div class="codepeople-review-banner-content">
						<div class="codepeople-review-banner-text">
							<p>Hey, I noticed you are using the "<?php print esc_html($plugin_data[ 'plugin_name' ]); ?>" plugin &ndash; <strong>that&rsquo;s awesome!</strong> Could you please do me a <strong>BIG</strong> favor and <a href="https://wordpress.org/support/plugin/appointment-hour-booking/reviews/#new-post" style="color:#2271b1;font-weight:600;text-decoration:underline;">give it a 5-star rating on WordPress</a>? Just to help us spread the word and boost our motivation. <strong>Thank you!</strong></p>
						</div>
						<div class="codepeople-review-banner-buttons">
							<form method="post" target="_blank">
								<button class="button button-primary" onclick="jQuery(this).closest('[id='codepeople-review-banner']').hide();">Ok, you deserve it</button>
								<input type="hidden" name="codepeople_promote_banner_plugin" value="<?php echo esc_attr($plugin_slug); ?>" />
								<input type="hidden" name="codepeople_promote_banner_action" value="set-review" />
								<input type="hidden" name="codepeople_promote_banner_nonce" value="<?php echo esc_attr(wp_create_nonce(__FILE__)); ?>" />
							</form>
							<form method="post">
								<button class="button button-secondary">No Thanks</button>
								<input type="hidden" name="codepeople_promote_banner_plugin" value="<?php echo esc_attr($plugin_slug); ?>" />
								<input type="hidden" name="codepeople_promote_banner_action" value="not-thanks" />
								<input type="hidden" name="codepeople_promote_banner_nonce" value="<?php echo esc_attr(wp_create_nonce(__FILE__)); ?>" />
							</form>
						</div>
						<p class="codepeople-review-banner-support">Need help using the plugin? Feel free to <a href="https://wordpress.org/support/plugin/appointment-hour-booking">open a support ticket</a> and I will be happy to help you!</p>
					</div>
				</div>
				<?php
				return;
			}
		}
	}
	add_action( 'admin_bar_menu', 'codepeople_add_promote_banner' );
} // End codepeople_promote_banner block

