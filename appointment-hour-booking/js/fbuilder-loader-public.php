<?php 

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

header('Content-Type: application/x-javascript; charset=UTF-8'); 

require 'jQuery.stringify.js';
require 'jquery.validate.js';


?>
fbuilderjQuery = (typeof fbuilderjQuery != 'undefined' ) ? fbuilderjQuery : jQuery;
fbuilderjQuery(function(){
(function($) {
	// Namespace of fbuilder
	$.fbuilder = $.fbuilder || {};
	$.fbuilder[ 'objName' ] = 'fbuilderjQuery';	
	
<?php
	// Load Module files
	try 
	{
        $md = dir( dirname( __FILE__ )."/modules" );
		$modules_files = array();
        while( false !== ( $entry = $md->read() ) ) 
		{    
            if ( strlen( $entry ) > 3 && is_dir( $md->path.'/'.$entry ) )
			{
				if ( file_exists( $md->path.'/'.$entry.'/public' ) )
				{
					$m = dir( $md->path.'/'.$entry.'/public' );
					while( false !== ( $mentry = $m->read() ) )
					{	
						if( strlen( $mentry ) > 3 && strtolower( substr( $mentry, strlen( $mentry ) - 3 ) ) == '.js' )
						{
							$modules_files[] = $m->path.'/'.$mentry;
						}
					}
				}	
						
			}			
        }
		sort( $modules_files );
		foreach( $modules_files as $file )
		{
			require $file;
		}
	} 
	catch (Exception $e) 
	{
        // ignore the error
    }

	// Load Control files
    require 'fbuilder-pro-public.jquery.js';
    try {
        $d = dir( dirname( __FILE__ )."/fields-public" );
		$controls_files = array();
        while (false !== ($entry = $d->read())) {            
            if (strlen($entry) > 3 && strtolower(substr($entry,strlen($entry)-3)) == '.js')
                if ( file_exists( $d->path.'/'.$entry ) )
                    $controls_files[] = $d->path.'/'.$entry;
        }
		sort( $controls_files );
		foreach( $controls_files as $file )
		{
			require $file;
		}
    } catch (Exception $e) {
        // ignore the error
    }
?>
        var fcount = 1;
        var fnum = "_" + fcount;
        var cp_avoid_hidden = false;
        while (20 > fcount || typeof window["cp_appbooking_fbuilder_config" + fnum] !== 'undefined')
        {
            try {
                var raw_config = window["cp_appbooking_fbuilder_config" + fnum];
                if (typeof raw_config !== 'undefined')
                {
                    var cp_appbooking_fbuilder_config = $.parseJSON(raw_config.obj);
                    if (typeof raw_config.form_structure === 'string' && raw_config.form_structure !== '')
                        cp_appbooking_fbuilder_config.form_structure = raw_config.form_structure;

                    var $form = $.fbuilder.findTrustedForm(cp_appbooking_fbuilder_config.token);
                    var formIdStr = $form.length ? String($form.attr('id') || '') : '';
                    var idMatch = formIdStr.match(/_(\d+)$/);
                    var fcount_tags = idMatch ? parseInt(idMatch[1], 10) : parseInt(String(cp_appbooking_fbuilder_config.identifier || fnum).replace(/[^0-9]/g, ''), 10);

                    if ($form.length && fcount_tags > 0 && $form.find('#fbuilder_' + fcount_tags).length)
                    {
                        cp_appbooking_fbuilder_config.identifier = "_" + fcount_tags;

                        var opt_identifier = $form.find("#fieldlist_" + fcount_tags).first();
                        opt_identifier.attr("fcount_tags", fcount_tags);
                        opt_identifier.attr("fnum", fnum);
                        opt_identifier.addClass("cp_avoid_hidden");
                        var f = $form.find("#fbuilder_" + fcount_tags).first().fbuilder(cp_appbooking_fbuilder_config);
                        f.fBuild.loadData("form_structure_" + fcount_tags);
                        $.fbuilder.configValidate($form);
                        if ((typeof opt_identifier.attr("fnum") !== 'undefined') && !opt_identifier.is(':hidden'))
                            opt_identifier.addClass("cp_v_v");
                        else
                            cp_avoid_hidden = true;
                    }
                }
            } catch (e) {}
            fcount++;
            fnum = "_" + fcount;
        }

        if (cp_avoid_hidden)
            $( document ).each(
                function()
                {
                    (new MutationObserver(
                        function(mutationsList, observer)
                        {
                            for (let k in mutationsList)
                            {
                                var mutation = mutationsList[k];
                                if (mutation.type === 'childList')
                                {
                                    if (mutation.addedNodes.length)
                                    {
                                        try {
                                            $(".cp_avoid_hidden").each(function(){
                                                var opt_identifier = $(this);
                                                var $form = opt_identifier.closest("form[data-ahb-token]");
                                                if ($form.length && (typeof opt_identifier.attr("fnum") !== 'undefined') && !opt_identifier.is(':hidden') && !opt_identifier.hasClass("cp_v_v"))
                                                {
                                                    var fnum = opt_identifier.attr("fnum");
                                                    var fcount_tags = opt_identifier.attr("fcount_tags");
                                                    var raw_config = window["cp_appbooking_fbuilder_config" + fnum];
                                                    if (typeof raw_config !== 'undefined')
                                                    {
                                                        var cp_appbooking_fbuilder_config = $.parseJSON(raw_config.obj);
                                                        if (typeof raw_config.form_structure === 'string' && raw_config.form_structure !== '')
                                                            cp_appbooking_fbuilder_config.form_structure = raw_config.form_structure;
                                                        if ($.fbuilder.isTrustedForm($form, cp_appbooking_fbuilder_config.token))
                                                        {
                                                            opt_identifier.addClass("cp_v_v");
                                                            cp_appbooking_fbuilder_config.identifier = "_" + fcount_tags;
                                                            var f = $form.find("#fbuilder_" + fcount_tags).first().fbuilder(cp_appbooking_fbuilder_config);
                                                            f.fBuild.loadData("form_structure_" + fcount_tags);
                                                            $.fbuilder.configValidate($form);
                                                        }
                                                    }
                                                }
                                            });
                                        } catch (err) {}
                                    }
                                }
                            }
                        }
                    )).observe(this, { childList: true, subtree: true });
                }
            );
})(fbuilderjQuery);
});