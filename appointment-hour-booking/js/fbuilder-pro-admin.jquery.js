	$.fbuilder[ 'typeList' ] = [];
	$.fbuilder[ 'categoryList' ] = [];
	$.fbuilder[ 'controls' ] = {};
	
	$.fbuilder[ 'preview' ] = function( e )
	{
		var f  = $( e.form );
		f.attr( 'target', 'formpopup' ).attr( 
			'onsubmit', 
			function( f )
			{
				var w = screen.width*0.8,
					h = screen.height*0.7,
					l = screen.width/2 - w/2,
					t = screen.height/2 - h/2,
					new_window = window.open('', 'formpopup', 'resizeable,scrollbars,width='+w+',height='+h+',left='+l+',top='+t);
					
				$( f ).removeAttr( 'onsubmit' );
				new_window.focus();
			} 
		);
		$( '<input type="hidden" name="preview" value="1" />' ).appendTo( f );
		
		f[ 0 ].submit();
		f.attr( 'target', '_self' ).find( 'input[name="preview"]').remove();
	};
	
	$.fbuilder[ 'htmlEncode' ] = function(value)
	{
		return $('<div/>').text( value == null ? '' : String(value) ).html().replace(/"/g, "&quot;").replace(/'/g, "&#39;");
	};
	
	$.fbuilder[ 'escape_symbol' ] = function( value ) // Escape the symbols used in regulars expressions
	{
		return value.replace(/([\^\$\-\.\,\[\]\(\)\/\\\*\?\+\!\{\}])/g, "\\$1");
	};
				
	$.fbuilder[ 'parseVal' ] = function( value, thousandSeparator, decimalSymbol )
	{
		if( value == '' ) return 0;
		value += '';
		
		thousandSeparator = new RegExp( $.fbuilder.escape_symbol( ( typeof thousandSeparator == 'undefined' ) ? ',' : thousandSeparator ), 'g' );
		decimalSymbol = new RegExp( $.fbuilder.escape_symbol( ( typeof decimalSymbol == 'undefined' ) ? '.' : decimalSymbol ), 'g' );
		
		var t = value.replace( thousandSeparator, '' ).replace( decimalSymbol, '.' ).replace( /\s/g, '' ),
			p = /[+-]?((\d+(\.\d+)?)|(\.\d+))/.exec( t );
			
		return ( p ) ? p[0]*1 : '"' + value.replace(/'/g, "\\'").replace( /\$/g, '') + '"';
	};
	
    $.fbuilder[ 'showErrorMssg' ] = function( str ) // Display an error message
    {
        $( '.form-builder-error-messages' ).html( '<div class="error-text">' + str + '</div>' );
    };

    $.fbuilder[ 'showHelpPopover' ] = function( triggerEl, rawText )
    {
        var $pop = $( '#ahb-fb-help-popover' );
        if ( !$pop.length )
        {
            $pop = $( '<div id="ahb-fb-help-popover" class="ahb-fb-help-popover" role="dialog" aria-live="polite"><div class="ahb-fb-help-popover-head"><span>Field Guide</span><button type="button" class="ahb-fb-help-close" aria-label="Close">&times;</button></div><div class="ahb-fb-help-popover-body"></div></div>' ).appendTo( 'body' );
            $pop.on( 'click', '.ahb-fb-help-close', function( e ) {
                e.stopPropagation();
                $pop.hide();
            });
            $( document ).on( 'click.ahbHelpPop', function( e ) {
                if ( !$( e.target ).closest( '#ahb-fb-help-popover, .helpfbuilder' ).length )
                {
                    $pop.hide();
                }
            });
            $( document ).on( 'keydown.ahbHelpPop', function( e ) {
                if ( e.key === 'Escape' ) $pop.hide();
            });
        }

        var lines = String( rawText || '' ).split( /\n+/ );
        var html = '';
        for ( var i = 0; i < lines.length; i++ )
        {
            var line = $.trim( lines[ i ] );
            if ( line !== '' )
            {
                html += '<p>' + $.fbuilder.htmlEncode( line ) + '</p>';
            }
        }
        $pop.find( '.ahb-fb-help-popover-body' ).html( html );
        $pop.show();

        var $trg = $( triggerEl );
        var off  = $trg.offset();
        var popW = $pop.outerWidth();
        var popH = $pop.outerHeight();
        var left = off.left + 12;
        var top  = off.top + $trg.outerHeight() + 6;
        if ( left + popW > $( window ).width() - 16 )
        {
            left = Math.max( 16, $( window ).width() - popW - 16 );
        }
        if ( top + popH > $( window ).scrollTop() + $( window ).height() - 16 )
        {
            top = Math.max( 16, off.top - popH - 8 );
        }
        $pop.css( { left: left + 'px', top: top + 'px' } );
    };

    var ahbFieldMeta = {
        'fapp':         { icon: 'dashicons-calendar-alt',     desc: 'Calendar & time slots' },
        'ftext':        { icon: 'dashicons-edit',             desc: 'Single line text' },
        'femail':       { icon: 'dashicons-email-alt',        desc: 'Customer email' },
        'facceptance':  { icon: 'dashicons-yes-alt',          desc: 'GDPR / Terms check' },
        'fcurrency':    { icon: 'dashicons-money-alt',        desc: 'Currency amount' },
        'fnumber':      { icon: 'dashicons-calculator',       desc: 'Numeric input' },
        'fdate':        { icon: 'dashicons-clock',            desc: 'Date & time picker' },
        'ftextarea':    { icon: 'dashicons-text',             desc: 'Multi-line notes' },
        'fcheck':       { icon: 'dashicons-forms',            desc: 'Multiple choice' },
        'fradio':       { icon: 'dashicons-marker',           desc: 'Single choice' },
        'fdropdown':    { icon: 'dashicons-arrow-down-alt2',  desc: 'Select menu' },
        'ffile':        { icon: 'dashicons-paperclip',        desc: 'File attachment' },
        'fpassword':    { icon: 'dashicons-lock',             desc: 'Password input' },
        'fPhone':       { icon: 'dashicons-phone',            desc: 'Formatted phone' },
        'fCommentArea': { icon: 'dashicons-info-outline',     desc: 'Static instructions' },
        'fhidden':      { icon: 'dashicons-hidden',           desc: 'Hidden value' },
        'fSectionBreak':{ icon: 'dashicons-minus',            desc: 'Section divider' },
        'fPageBreak':   { icon: 'dashicons-admin-page',       desc: 'Multi-page step' },
        'fsummary':     { icon: 'dashicons-list-view',        desc: 'Booking summary' }
    };
    
	// fbuilder plugin
	$.fn.fbuilder = function(options){
		var opt = $.extend({},
				{
	   				pub:false,
					identifier:"",
					title:""
				},
				options, true),
			typeList = 	$.fbuilder.typeList,
			categoryList = $.fbuilder.categoryList;
			
		$.fbuilder[ 'getNameByIdFromType' ] = function( id )
			{
				for ( var i = 0, h = typeList.length; i < h; i++ )
				{
					if ( typeList[i].id == id )
					{
						return  typeList[i].name;
					}	
				}		
				return "";
			};
		
		for ( var i=0, h = typeList.length; i < h; i++ )
		{
			var category_id = typeList[ i ].control_category;
			
			if( typeof categoryList[ category_id ]  == 'undefined' )
			{
				categoryList[ category_id ] = { title : '', description : '', typeList : [] };
			}
			else if( typeof categoryList[ category_id ][ 'typeList' ]  == 'undefined' )
			{
				categoryList[ category_id ][ 'typeList' ] = [];
			}
			
			categoryList[ category_id ].typeList.push( i );
		}

		$("#cptabs-1").html('<div class="ahb-fb-palette-intro">Click a field to add it, or drag it directly into the form preview on the right.</div>');

		var isProVersion   = ( typeof apphourbk_cmadmin !== 'undefined' );
		var freeAllowedIds = [ 'fapp', 'ftext', 'femail', 'facceptance' ];

		function renderPaletteTile( fId, fName, isEnabled )
		{
			var meta = ahbFieldMeta[ fId ] || { icon: 'dashicons-admin-generic', desc: '' };
			if ( isEnabled )
			{
				return '<div class="ahb-fb-palette-item itemForm" id="' + fId + '" role="button" tabindex="0" title="Click or drag to add ' + $.fbuilder.htmlEncode(fName) + '">' +
					'<span class="ahb-fb-palette-icon"><span class="dashicons ' + meta.icon + '"></span></span>' +
					'<span class="ahb-fb-palette-info">' +
						'<span class="ahb-fb-palette-title">' + $.fbuilder.htmlEncode(fName) + '</span>' +
						( meta.desc ? '<span class="ahb-fb-palette-desc">' + $.fbuilder.htmlEncode(meta.desc) + '</span>' : '' ) +
					'</span>' +
					'<span class="ahb-fb-palette-grip" aria-hidden="true">&#8942;&#8942;</span>' +
				'</div>';
			}
			return '<div class="ahb-fb-palette-item is-locked button n" id="' + fId + '" title="Available in Commercial Versions">' +
				'<span class="ahb-fb-palette-icon"><span class="dashicons ' + meta.icon + '"></span></span>' +
				'<span class="ahb-fb-palette-info">' +
					'<span class="ahb-fb-palette-title">' + $.fbuilder.htmlEncode(fName) + '</span>' +
				'</span>' +
				'<span class="ahb-fb-pro-pill">Pro</span>' +
			'</div>';
		}

		if ( !isProVersion )
		{
			var mainItems = [];
			var proItems  = [];
			var seenIds   = {};
			for ( var i in categoryList )
			{
				if ( typeof categoryList[ i ][ 'typeList' ] == 'undefined' ) continue;
				for ( var j = 0, k = categoryList[ i ].typeList.length; j < k; j++ )
				{
					var idx = categoryList[ i ].typeList[ j ];
					var fObj = typeList[ idx ];
					if ( !fObj || seenIds[ fObj.id ] ) continue;
					seenIds[ fObj.id ] = true;
					if ( $.inArray( fObj.id, freeAllowedIds ) !== -1 )
					{
						mainItems.push( fObj );
					}
					else
					{
						proItems.push( fObj );
					}
				}
			}

			// Sort Main Controls in intuitive order: Appointment, Single Line, Email, Accept/GDPR
			mainItems.sort( function( a, b ) {
				return $.inArray( a.id, freeAllowedIds ) - $.inArray( b.id, freeAllowedIds );
			});

			if ( mainItems.length > 0 )
			{
				var $mainWrap = $('<div class="ahb-fb-palette-section"></div>');
				$mainWrap.append('<div class="ahb-fb-palette-heading">Main Controls</div>');
				var $mainGrid = $('<div class="ahb-fb-palette-grid"></div>');
				for ( var m = 0; m < mainItems.length; m++ )
				{
					$mainGrid.append( renderPaletteTile( mainItems[ m ].id, mainItems[ m ].name, true ) );
				}
				$mainWrap.append( $mainGrid );
				$("#cptabs-1").append( $mainWrap );
			}

			if ( proItems.length > 0 )
			{
				var $proWrap = $('<div class="ahb-fb-palette-section is-pro-section"></div>');
				$proWrap.append('<div class="ahb-fb-palette-heading">Pro Fields <span class="ahb-fb-pro-pill" style="margin-left:4px;">Pro</span></div>');
				var $proGrid = $('<div class="ahb-fb-palette-grid"></div>');
				for ( var p = 0; p < proItems.length; p++ )
				{
					$proGrid.append( renderPaletteTile( proItems[ p ].id, proItems[ p ].name, false ) );
				}
				$proWrap.append( $proGrid );
				$("#cptabs-1").append( $proWrap );
			}
		}
		else
		{
			for ( var i in categoryList )
			{
				var catTitle = categoryList[ i ].title || '';
				var $catWrap = $('<div class="ahb-fb-palette-section"></div>');
				if ( catTitle !== '' )
				{
					$catWrap.append('<div class="ahb-fb-palette-heading">' + catTitle + '</div>');
				}
				if( typeof categoryList[ i ][ 'description' ] != 'undefined' && !/^\s*$/.test( categoryList[ i ][ 'description' ] ) )
				{
					$catWrap.append('<div class="category-description">' + categoryList[ i ].description + '</div>');
				}
				var $grid = $('<div class="ahb-fb-palette-grid"></div>');
				if( typeof categoryList[ i ][ 'typeList' ]  != 'undefined' )
				{
					for( var j = 0, k = categoryList[ i ].typeList.length; j < k; j++ )
					{
						var index = categoryList[ i ].typeList[ j ];
						$grid.append( renderPaletteTile( typeList[ index ].id, typeList[ index ].name, true ) );
					}
				}
				$catWrap.append($grid);
				$("#cptabs-1").append($catWrap);
			}
		}
		
		// Create a items object
		var items = [],
            fieldsIndex = {},
            calculatedFields = {},
			selected = -3;
			
		$.fbuilder[ 'editItem' ] = function( id ) 
			{		    
				selected = id;
                try 
                { 
                    $('#cptabs-2').html( items[id].showAllSettings() ); 
                } catch (e) {}
				items[id].editItemEvents();
			};
			
		$.fbuilder[ 'removeItem' ] = function( index ) 
			{
				index = parseInt( index, 10 );
				if( typeof items[ index ][ 'remove' ] != 'undefined' ) items[ index ][ 'remove' ]();
				items.splice(index,1);
				for ( var i=0, h = items.length; i<h; i++ )
				{
					items[i].index = i;
				}
				if ( items.length > 0 )
				{
					var nextIdx = Math.min( index, items.length - 1 );
					selected = nextIdx;
					$.fbuilder.reloadItems();
					$('#tabs').tabs("option", "active", 1);
					$.fbuilder[ 'editItem' ]( nextIdx );
				}
				else
				{
					selected = -2;
					$('#tabs').tabs("option", "active", 0);
					$.fbuilder.reloadItems();
				}
			};
			
		$.fbuilder[ 'duplicateItem' ] = function( index ) 
			{
				index = parseInt( index, 10 );
				var n = 0;
				for ( var i=0, h = items.length; i<h; i++ )
				{
				   n1 = parseInt( items[i].name.replace( /fieldname/g,"" ) );
				   if (n1>n)
					   n = n1;
				}
				
				if( $( '#field-' + items[ index ].index ).parents( '.fields' ).length )
				{
					var i = $( '#field-' + items[ index ].index ).parents( '.fields' ).attr( 'id' ).replace( 'field-', '' );
					if( typeof items[ i ][ 'duplicateItem' ] != 'undefined' ) items[ i ][ 'duplicateItem' ]( items[ index ].name, 'fieldname'+( n + 1 ) );
				}
				
				var newIndex = index + 1;
				items.splice( newIndex, 0, $.extend( true, {}, items[index], { name:"fieldname"+(n+1) } ) );
				for ( var i=newIndex, h = items.length; i<h; i++ )
				{
					items[i].index = i;
				}
				
				selected = newIndex;
				$.fbuilder.reloadItems();
				$('#tabs').tabs("option", "active", 1);
				$.fbuilder[ 'editItem' ]( newIndex );
			};

		$.fbuilder[ 'moveItem' ] = function( index, direction )
			{
				index = parseInt( index, 10 );
				var target = index + direction;
				if ( target < 0 || target >= items.length ) return;
				var moved = items.splice( index, 1 )[ 0 ];
				items.splice( target, 0, moved );
				for ( var i = 0, h = items.length; i < h; i++ )
				{
					items[ i ].index = i;
				}
				selected = target;
				$.fbuilder.reloadItems();
			};
		
		$.fbuilder[ 'editForm' ] = function() 
			{
				$('#cptabs-3').html(theForm.showAllSettings());
				selected = -1;

				$("#fTitle").keyup(function()
				{
					theForm.title = $(this).val();
					$.fbuilder.reloadItems();
				});
				
				$("#fEvalEquations").click(function()
				{
					theForm.evalequations = ($(this).is( ':checked' )) ? 1 : 0;
					$.fbuilder.reloadItems();
				});
				
				$("#fAutofocus").click(function()
				{
					theForm.autofocus = $(this).is( ':checked' );
					$.fbuilder.reloadItems();
				});
				$("#fAutocomplete").click(function()
				{
					theForm.autocomplete = ($(this).is( ':checked' )) ? 1 : 0;
					$.fbuilder.reloadItems();
				});
				
				$("#fDescription").keyup(function()
				{
					theForm.description = $(this).val();
					$.fbuilder.reloadItems();
				});
				
				$("#fLayout").change(function()
				{
					theForm.formlayout = $(this).val();
					$.fbuilder.reloadItems();
				});
				
				$("#fTemplate").change(function()
				{
					theForm.formtemplate = $(this).val();
					var template 	= $.fbuilder.showSettings.formTemplateDic[ theForm.formtemplate ],
						thumbnail	= '',
						description = '';

					if( typeof template != 'undefined' )
					{
						if( typeof template[ 'thumbnail' ] != 'undefined' )
						{
							thumbnail = '<img src="' + template[ 'thumbnail' ] + '">';
						}
						if( typeof template[ 'description' ] != 'undefined' )
						{
							description = template[ 'description' ];
						}
					}
					$( '#fTemplateThumbnail' ).html( thumbnail );
					$( '#fTemplateDescription' ).html( description );
					$.fbuilder.reloadItems();
				});
			};
		
		$.fbuilder[ 'reloadItems' ] = function() 
			{
                var prevWinScroll    = $(window).scrollTop();
                var prevCanvasScroll = $("#fbuilder").scrollTop();
                var prevPanelScroll  = $("#cptabs-2").scrollTop();
                
				for ( var i=0, h = $.fbuilder.showSettings.formlayoutList.length; i < h; i++ )
				{
					$("#fieldlist"+opt.identifier).removeClass( $.fbuilder.showSettings.formlayoutList[i].id );
				}	
				$("#fieldlist"+opt.identifier).addClass(theForm.formlayout);
				$("#formheader"+opt.identifier).html(theForm.display());
				$("#fieldlist"+opt.identifier).html("");
				if ( parseInt( selected ) == -1 )
				{
					$(".fform").addClass("ui-selected");
				}
				else
				{
					$(".fform").removeClass("ui-selected");
				}
				
                fieldsIndex = {};
                calculatedFields = {};
				if ( items.length === 0 )
				{
					$("#fieldlist"+opt.identifier).html(
						'<div class="ahb-fb-empty-canvas">' +
							'<span class="dashicons dashicons-calendar-alt"></span>' +
							'<strong>Your form has no fields yet</strong>' +
							'<span>Click or drag a field from the "Add a Field" panel to get started.</span>' +
						'</div>'
					);
				}

				for ( var i=0, h = items.length; i < h; i++ )
				{
					items[i].index = i;
                    fieldsIndex[ items[i].name ] = i;
                    if( items[i].ftype == 'fCalculated')
                    {
                        calculatedFields[ items[i].name ] = i;
                    }
					$("#fieldlist"+opt.identifier).append(items[i].display());
					var $fieldEl = $("#field"+opt.identifier+"-"+i);
					if ( i == selected )
					{
						$fieldEl.addClass("ui-selected");
                        if( $('#tabs').tabs("option", "active") != 1 )
                        {
                            $.fbuilder[ 'editItem' ]( i );
                        }    
					}	
					else
					{
						$fieldEl.removeClass("ui-selected");
					}

					if ( i === 0 ) $fieldEl.find(".ahb-fb-move-up").prop("disabled", true);
					if ( i === h - 1 ) $fieldEl.find(".ahb-fb-move-down").prop("disabled", true);

					$fieldEl.find(".ahb-fb-move-up").click(function( evt )
						{
							evt.stopPropagation();
							var idx = $(this).closest(".fields").attr("id").replace("field"+opt.identifier+"-","");
							$.fbuilder[ 'moveItem' ]( idx, -1 );
						});

					$fieldEl.find(".ahb-fb-move-down").click(function( evt )
						{
							evt.stopPropagation();
							var idx = $(this).closest(".fields").attr("id").replace("field"+opt.identifier+"-","");
							$.fbuilder[ 'moveItem' ]( idx, 1 );
						});

					$fieldEl.find(".remove").click(function( evt )
						{
							evt.stopPropagation();
							var idx = $(this).closest(".fields").attr("id").replace("field"+opt.identifier+"-","");
							$.fbuilder[ 'removeItem' ]( idx );
						});
						
					$fieldEl.find(".copy").click(function( evt )
						{
							evt.stopPropagation();
							var idx = $(this).closest(".fields").attr("id").replace("field"+opt.identifier+"-","");
							$.fbuilder[ 'duplicateItem' ]( idx );
						});
						
				}
				for ( var i=0, h = items.length; i < h; i++ )
				{
					if( typeof items[ i ].after_show != 'undefined' ) items[ i ].after_show();
				}
				if (items.length>0)
				{
				    $(".fields").mouseover(function( evt ) 
						{
							$(this).addClass("ui-over");
							evt.stopPropagation();
						})
						.mouseout(function( evt )
						{
							$(this).removeClass("ui-over");
							evt.stopPropagation();
						})
						.click(function( evt )
						{
							evt.stopPropagation();
							var idx = parseInt( $(this).attr("id").replace("field"+opt.identifier+"-",""), 10 );
                            $.fbuilder[ 'editItem' ]( idx );
							$( '#fieldlist .ui-selected' ).removeClass("ui-selected");
							$(this).addClass("ui-selected");
							$('#tabs').tabs("option", "active", 1);
                        });
					$(".field").focus(function()
						{
							$(this).blur();
						});	
				}
				
				$(".fform").mouseover(function() 
					{
						$(this).addClass("ui-over");
					})
					.mouseout(function()
					{
						$(this).removeClass("ui-over");
					})
					.click(function( evt ){
                        evt.stopPropagation();
						$('#tabs').tabs("option", "active", 2);
						$.fbuilder.editForm();
						$('#fieldlist .ui-selected').removeClass("ui-selected");
						$(this).addClass("ui-selected");
					});
					
				ffunct.saveData("form_structure");
				
				//email list
				var str = "",
					cu_user_email_field = $('#cu_user_email_field').attr("def").split( ',' );
					
				for ( var i=0, h = items.length; i < h; i++ )
				{
					var item = items[ i ];
					if (item.ftype=="femail" || item.ftype=="femailds")
					{
						str += '<option value="'+item.name+'" '+( ( $.inArray( item.name, cu_user_email_field ) != -1 ) ? "selected" : "" )+'>'+item.name+' ('+$.fbuilder.htmlEncode(item.title)+')'+'</option>';
					}
				}
				$('#cu_user_email_field').html(str);
				
				// recurrent payments
				var str = "",
					paypal_recurrent_field = $('[name="paypal_recurrent_field"]').attr("def");
					
				for ( var i=0, h = items.length; i < h; i++ )
				{
					var item = items[ i ];
					if (item.ftype=="fradio" || item.ftype=="fdropdown")
					{
						str += '<option value="'+item.name+'" '+( ( item.name == paypal_recurrent_field ) ? "selected" : "" )+'>'+item.name+' ('+$.fbuilder.htmlEncode(item.title)+')'+'</option>';
					}
				}
				$('[name="paypal_recurrent_field"]').html(str);
				
				//destination items list
				if (($('#fp_destination_emails_field').length > 0) && ($('#fp_destination_emails_field').is('select')))
				{
					var str = "";
					for (var i=0, h = items.length; i<h; i++)
					{
						var item = items[ i ];
						str += '<option value="'+item.name+'" '+((item.name == $('#fp_destination_emails_field').attr("def"))?"selected":"")+'>'+item.name+'('+$.fbuilder.htmlEncode(item.title)+')</option>';
					}	
					$('#fp_destination_emails_field').html(str);
				}					
				
				//field list for paypal request
				if (($('#request_cost').length > 0) && ($('#request_cost').is('select')))
				{
					var str = "",
						request_cost = $('#request_cost').attr("def");
						
					for (var i=0, h = items.length; i<h; i++)
					{
						var item = items[ i ];
						str += '<option value="'+item.name+'" '+( ( item.name == request_cost ) ? "selected" : "" )+'>'+item.name+'('+$.fbuilder.htmlEncode(item.title)+')</option>';
					}	
					$('#request_cost').html(str);
				}
				
				//request amount list
				if ($('#paypal_price_field').length > 0)
				{
					var paypal_price_field = $('#paypal_price_field').attr("def"),
						str = '<option value="" '+( ('' == paypal_price_field ) ? "selected" : "" )+'> ---- No ---- </option>';
						
					for (var i=0, h = items.length; i < h; i++)
					{
						var item = items[ i ];
						str += '<option value="'+item.name+'" '+( ( item.name == paypal_price_field ) ? "selected" : "" )+'>'+$.fbuilder.htmlEncode(item.title)+'</option>';
					}		
					$('#paypal_price_field').html(str);
				}

				$("#fbuilder").scrollTop( prevCanvasScroll );
				$("#cptabs-2").scrollTop( prevPanelScroll );
				$("#tabs").scrollTop( 0 );
				if ( $(window).scrollTop() !== prevWinScroll )
				{
					$(window).scrollTop( prevWinScroll );
				}
			};
		
		var fform=function(){};
		$.extend(fform.prototype,
			{
				title:"Untitled Form",
				description:"This is my form. Please fill it out. It's awesome!",
				formlayout:"top_aligned",
				formtemplate:"",
                evalequations:1,
                autocomplete:1,
                autofocus:false,
				display:function()
				{
					return '<div class="fform" id="field" title="Click to edit form title, description, layout & template">' +
						'<div class="ahb-fb-formheader-badge"><span class="dashicons dashicons-edit"></span> Form Header</div>' +
						'<h1>' + $.fbuilder.htmlEncode(this.title) + '</h1>' +
						'<span>' + $.fbuilder.htmlEncode(this.description) + '</span>' +
					'</div>';
				},
				
				showAllSettings:function()
				{
					var layout 	    = '',
						template    = '<option value="">Use default template</option>',
						thumbnail   = '',
						description = '',
						selected    = '';
						
					for ( var i = 0; i< $.fbuilder.showSettings.formlayoutList.length; i++ )
					{
						layout += '<option value="'+$.fbuilder.showSettings.formlayoutList[i].id+'" '+(($.fbuilder.showSettings.formlayoutList[i].id==this.formlayout)?"selected":"")+'>'+$.fbuilder.showSettings.formlayoutList[i].name+'</option>';
					}	

					for ( var i in $.fbuilder.showSettings.formTemplateDic )
					{
						if( /^\s*$/.test( i ) ) break;
						selected = '';
						if( $.fbuilder.showSettings.formTemplateDic[i].prefix==this.formtemplate )
						{
							selected = 'SELECTED';
							if( typeof $.fbuilder.showSettings.formTemplateDic[i].thumbnail != 'undefined' )
							{
								thumbnail = '<img src="'+$.fbuilder.showSettings.formTemplateDic[i].thumbnail+'">'; 
							}
							
							if( typeof $.fbuilder.showSettings.formTemplateDic[i].description != 'undefined' )
							{
								description = $.fbuilder.showSettings.formTemplateDic[i].description; 
							}
						}
						
						template += '<option value="'+$.fbuilder.showSettings.formTemplateDic[i].prefix+'" ' + selected + '>'+$.fbuilder.htmlEncode($.fbuilder.showSettings.formTemplateDic[i].title)+'</option>';
					}	
					return '<div class="ahb-fb-card-group">' +
						'<div class="ahb-fb-group-header"><span class="ahb-fb-group-title">Form Header &amp; Layout</span></div>' +
						'<div class="ahb-fb-setting-row"><label for="fTitle">Form Name</label><input type="text" class="large" name="fTitle" id="fTitle" value="'+$.fbuilder.htmlEncode(this.title)+'" /></div>' +
						'<div class="ahb-fb-setting-row"><label for="fDescription">Description</label><textarea class="large" name="fDescription" id="fDescription" rows="3">'+$.fbuilder.htmlEncode(this.description)+'</textarea></div>' +
						'<div class="ahb-fb-setting-row"><label for="fLayout">Label Placement</label><select name="fLayout" id="fLayout" class="large">'+layout+'</select></div>' +
						'<div class="ahb-fb-setting-row"><label class="ahb-fb-check-row"><input type="checkbox" name="fAutofocus" id="fAutofocus" '+( ( this.autofocus ) ? 'CHECKED' : '' )+' /> <span>Auto-focus booking form when the page is loaded</span></label></div>' +
						'<div class="ahb-fb-setting-row"><label class="ahb-fb-check-row"><input type="checkbox" name="fAutocomplete" id="fAutocomplete" '+( ( this.autocomplete ) ? 'CHECKED' : '' )+' /> <span>Enable browser autocompletion</span></label></div>' +
						( ( typeof $.fbuilder.controls[ 'fCalculated' ] != 'undefined' ) ? '<div class="ahb-fb-setting-row"><label class="ahb-fb-check-row"><input type="checkbox" name="fEvalEquations" id="fEvalEquations" '+( ( this.evalequations ) ? 'CHECKED' : '' )+' /> <span>Eval dynamically the equations associated to the calculated fields</span></label></div>' : '' ) +
					'</div>' +
					'<div class="ahb-fb-card-group">' +
						'<div class="ahb-fb-group-header"><span class="ahb-fb-group-title">Visual Style Template</span></div>' +
						'<div class="ahb-fb-setting-row"><label for="fTemplate">Form Template</label><select name="fTemplate" id="fTemplate" class="large">'+template+'</select></div>' +
						'<div class="ahb-fb-template-preview"><span id="fTemplateThumbnail">'+thumbnail+'</span><span id="fTemplateDescription" class="ahb-help-text">'+description+'</span></div>' +
					'</div>';
				}
			}
		);
		
		var theForm = new fform();

		$("#fbuilder").click( function( evt )
            { 
                if ( $( evt.target ).closest( '.fields, .fform' ).length ) return;
                selected = -2;
                $(".fform").removeClass("ui-selected");
                $( '#fieldlist .ui-selected' ).removeClass("ui-selected");
                $('#tabs').tabs("option", "active", 0);
            } 
        );

		var paletteDragType = null;
		var paletteDropIndex = -1;
		var paletteHandledBySortable = false;

		function computeDropIndexFromPageY( pageY )
		{
			var insertAt = 0;
			var $fields = $("#fieldlist" + opt.identifier).children(".fields");
			$fields.each(function( idx ) {
				var midY = $(this).offset().top + ($(this).outerHeight() / 2);
				if ( pageY > midY ) {
					insertAt = idx + 1;
				}
			});
			return insertAt;
		}

		function commitPaletteDrop( insertAt )
		{
			if ( !paletteDragType ) return false;
			var fieldType = paletteDragType;
			paletteDragType = null;
			paletteHandledBySortable = true;
			var idx = ( typeof insertAt === 'number' && insertAt >= 0 ) ? insertAt : items.length;
			paletteDropIndex = -1;
			$("#fieldlist" + opt.identifier).children(".ahb-fb-drag-helper, .itemForm").remove();
			ffunct.addItemAt( fieldType, idx );
			return true;
		}

        $("#fieldlist"+opt.identifier).sortable(
			{
				'connectWith': '.ui-sortable',
				'items': '.fields',
				'placeholder': 'ahb-fb-sort-placeholder',
				'forcePlaceholderSize': true,
				'tolerance': 'pointer',
				'cursor': 'grabbing',
				'opacity': 0.88,
				'start': function( event, ui )
				{
					var h = ( paletteDragType || ui.item.hasClass('ahb-fb-drag-helper') || ui.item.hasClass('itemForm') )
						? 64
						: Math.max(58, ui.item.outerHeight());
					ui.placeholder.height( h );
				},
				'over': function( event, ui )
				{
					if ( paletteDragType && ui.placeholder )
					{
						ui.placeholder.height( 64 );
					}
				},
				'beforeStop': function( event, ui )
				{
					// Capture exact 0-based drop slot while placeholder is still in the DOM
					if ( paletteDragType && ui.placeholder && ui.placeholder.length )
					{
						paletteDropIndex = ui.placeholder.prevAll('.fields').length;
					}
				},
				'update': function( event, ui )
				{
					if ( paletteDragType || ui.item.hasClass('ahb-fb-drag-helper') || ui.item.hasClass('itemForm') )
					{
						var dropIdx = ( paletteDropIndex >= 0 )
							? paletteDropIndex
							: ui.item.prevAll('.fields').length;
						commitPaletteDrop( dropIdx );
						return;
					}

					var i, h = items.length;
					for( i = 0; i < h; i++ )
					{
						if( ui.item.hasClass( items[ i ].name ) ) break;
					}
					if ( i >= h ) return;

					if( ui.item.parent().attr( 'id' ) == 'fieldlist' + opt.identifier )
					{
						var end_pos = parseInt( $(this).children('.fields').index( ui.item ), 10 );
						if ( end_pos >= 0 && end_pos !== i )
						{
							items.splice( end_pos, 0,  items.splice( i, 1 )[ 0 ] );
							selected = end_pos;
							$.fbuilder.reloadItems();
						}
					}
				},
				'receive': function( event, ui )
				{
					if ( paletteDragType )
					{
						var $inserted = $(this).children('.ahb-fb-drag-helper, .itemForm').first();
						var dropIdx = ( paletteDropIndex >= 0 )
							? paletteDropIndex
							: ( $inserted.length ? $inserted.prevAll('.fields').length : items.length );
						commitPaletteDrop( dropIdx );
					}
				}
			}   
		);

		$("#cptabs-1").on("click", ".itemForm", function() {
			ffunct.addItem( $(this).attr("id") );
		}).on("keydown", ".itemForm", function( e ) {
			if ( e.key === "Enter" || e.key === " " ) {
				e.preventDefault();
				ffunct.addItem( $(this).attr("id") );
			}
		});

		if ( $.fn.draggable ) {
			$("#cptabs-1 .itemForm").draggable({
				connectToSortable: "#fieldlist" + opt.identifier,
				helper: function() {
					var id   = $(this).attr("id");
					var name = $.fbuilder.getNameByIdFromType(id) || $(this).find(".ahb-fb-palette-title").text();
					var meta = ahbFieldMeta[id] || { icon: "dashicons-plus-alt2" };
					return $('<div class="ahb-fb-drag-helper" data-ahb-drag-type="' + $.fbuilder.htmlEncode(id) + '"><span class="dashicons ' + meta.icon + '"></span><span>' + $.fbuilder.htmlEncode(name) + '</span></div>');
				},
				cursorAt: { left: 24, top: 18 },
				revert: "invalid",
				cursor: "grabbing",
				zIndex: 10000,
				appendTo: "body",
				start: function() {
					paletteDragType = $(this).attr("id");
					paletteDropIndex = -1;
					paletteHandledBySortable = false;
					try { $("#fieldlist" + opt.identifier).sortable("refreshPositions"); } catch (e) {}
				},
				stop: function() {
					setTimeout(function() {
						paletteDragType = null;
						paletteDropIndex = -1;
						paletteHandledBySortable = false;
						$("#fieldlist" + opt.identifier).children(".ahb-fb-drag-helper, .itemForm").remove();
					}, 60);
				}
			});
		}

		if ( $.fn.droppable ) {
			$("#fbuilder").droppable({
				accept: ".itemForm",
				hoverClass: "is-drop-target",
				drop: function( event, ui ) {
					if ( paletteHandledBySortable || !paletteDragType ) return;
					var computedIdx = computeDropIndexFromPageY( event.pageY );
					commitPaletteDrop( computedIdx );
				}
			});
		}
		
		$('#tabs').tabs(
			{
				activate: function(event, ui) 
					{
						switch( $(this).tabs( "option", "active" ) )
						{
							case 0:
								$(".fform").removeClass("ui-selected");
							break;
							case 1:
								$(".fform").removeClass("ui-selected");
								if (selected < 0)
								{
								   $('#cptabs-2').html('<div class="ahb-fb-empty-settings"><strong>No Field Selected</strong><p>Click any field in the form preview on the right to configure its settings.</p></div>');
								}
							break;
							case 2:
								$("#fieldlist .fields").removeClass("ui-selected");
								$(".fform").addClass("ui-selected");
								$.fbuilder.editForm();
							break;
						}
					}	   
			}		
		);
		
	    var ffunct = {
	        getFieldsIndex: function() 
			{
			   return fieldsIndex;
		    },
		    getCalculatedFields: function() 
			{
			   return calculatedFields;
		    },
		    getItems: function() 
			{
			   return items;
		    },
			createFieldObject: function( id )
			{
				var obj = eval("new $.fbuilder.controls['"+id+"']();"),
					fBuild = this,
					n = 0;

				obj.init();
			    for (var i=0, h = items.length; i < h; i++)
			    {
		 		    n1 = parseInt(items[i].name.replace(/fieldname/g,""));
	 			    if (n1>n)
					{
					   n = n1;
					}   
 			    }
				n++;
				obj.fBuild = fBuild;
			    $.extend(obj,{name:"fieldname"+n});
				return obj;
			},
			addItemAt: function( id, insertIndex )
			{
				var obj = this.createFieldObject( id );
				insertIndex = Math.max( 0, Math.min( parseInt( insertIndex, 10 ), items.length ) );
				items.splice( insertIndex, 0, obj );
				selected = insertIndex;
				$.fbuilder.reloadItems();
				$('#tabs').tabs("option", "active", 1);
				$.fbuilder[ 'editItem' ]( selected );
				var $el = $("#field" + opt.identifier + "-" + selected);
				if ( $el.length && $el[0].scrollIntoView ) {
					$el[0].scrollIntoView({ behavior: "smooth", block: "nearest" });
				}
				return obj;
			},
		    addItem: function(id) 
			{
			    var obj = this.createFieldObject( id );
                
                if( selected >= 0 && selected < items.length )
                {
                    items.splice( (selected)*1+1, 0, obj );
                    if( typeof items[ selected ][ 'addItem' ] != 'undefined' )
                    {
                        items[ selected ][ 'addItem' ]( obj.name );
                    }
                    else
                    {
                        selected++;
                    }
                }
                else
                {
                    selected = items.length;
                    items[selected] = obj;
                }    
				$.fbuilder.reloadItems();
				$('#tabs').tabs("option", "active", 1);
				$.fbuilder[ 'editItem' ]( selected );
				var $el = $("#field" + opt.identifier + "-" + selected);
				if ( $el.length && $el[0].scrollIntoView ) {
					$el[0].scrollIntoView({ behavior: "smooth", block: "nearest" });
				}
				return obj;
		    },
		    saveData:function(f)
			{
                var itemsStringified   = $.stringifyXX( items ),
                    theFormStringified = $.stringifyXX( theForm ),
                    errorTxt = 'The entered data includes invalid characters. Please, if you are copying and pasting from another platform, be sure the data not include invalid characters.',
                    str;
                
                if( typeof global_varible_save_data != 'undefined' )
                {
                    $( '.form-builder-error-messages' ).html( '' );
                }
                
                try{
                    if( $.parseJSON( itemsStringified ) != null && $.parseJSON( theFormStringified ) != null )
                    {
                        str = "["+ itemsStringified +",["+ theFormStringified +"]]";
                        $( "#"+f ).val( str );
                        $( "#form_structure_crc" ).val( str.length );
                    }
                    else
                    {
                        $.fbuilder[ 'showErrorMssg' ]( errorTxt );
                    }    
                }
                catch( err )
                {
                    $.fbuilder[ 'showErrorMssg' ]( errorTxt );
                }
                
                global_varible_save_data = true;
		    },
		    loadData:function(form_structure, available_templates)
			{
		        var structure = $.parseJSON( $("#"+form_structure).val() ),
					templates = ( typeof available_templates == 'undefined' ) ? null : $.parseJSON( $("#"+available_templates).val() ),
					fBuild = this;

				if( templates )
				{
					$.fbuilder.showSettings.formTemplateDic = templates;
				}

			    if ( structure )
				{
					if (structure.length==2)
					{
						items = [];
						for (var i=0;i<structure[0].length;i++)
						{
						   var obj = eval("new $.fbuilder.controls['"+structure[0][i].ftype+"']();");
						   obj = $.extend( true, {}, obj, structure[0][i] );
						   obj.name = obj.name+opt.identifier;
						   obj.form_identifier = opt.identifier;
						   obj.fBuild = fBuild;
						   items[items.length] = obj;
						}
						theForm = new fform();
						theForm = $.extend(theForm,structure[1][0]);

						// Auto-select the Appointment/Calendar field (`fapp`) on load so availability & time-slots open immediately
						if ( items.length > 0 )
						{
							var defaultIdx = 0;
							for ( var k = 0; k < items.length; k++ )
							{
								if ( items[k].ftype === 'fapp' )
								{
									defaultIdx = k;
									break;
								}
							}
							selected = defaultIdx;
							$.fbuilder.reloadItems();
							$('#tabs').tabs( "option", "active", 1 );
							$.fbuilder[ 'editItem' ]( defaultIdx );
						}
						else
						{
							$.fbuilder.reloadItems();
						}
					}
				}
		    },
		    removeItem: $.fbuilder[ 'removeItem' ],
		    editItem:   $.fbuilder[ 'editItem' ]
	    }
	   
	    this.fBuild = ffunct;
	    return this;
	};

    $.fbuilder[ 'showSettings' ] = {
		sizeList:new Array({id:"small",name:"Small"},{id:"medium",name:"Medium"},{id:"large",name:"Large"}),
		layoutList:new Array({id:"one_column",name:"One Column"},{id:"two_column",name:"Two Column"},{id:"three_column",name:"Three Column"},{id:"side_by_side",name:"Side by Side"}),
		formlayoutList:new Array({id:"top_aligned",name:"Top Aligned"},{id:"left_aligned",name:"Left Aligned"},{id:"right_aligned",name:"Right Aligned"},{id:"center_aligned",name:"Center Aligned"}),
		formTemplateDic: {}, // Form Template dictionary
        showFieldType: function( v )
        {
            var meta = ahbFieldMeta[ v ] || { icon: 'dashicons-admin-generic' };
            return '<div class="ahb-fb-inspector-header">' +
                '<span class="ahb-fb-inspector-badge"><span class="dashicons ' + meta.icon + '"></span> ' + $.fbuilder.htmlEncode( $.fbuilder[ 'getNameByIdFromType' ]( v ) ) + '</span>' +
            '</div>';
        },
		showTitle: function(v) 
		{
			return '<div class="ahb-fb-setting-row"><label for="sTitle">Field Label</label><input type="text" class="large" name="sTitle" id="sTitle" value="'+$.fbuilder.htmlEncode(v)+'" /></div>';
		},
		showShortLabel: function( v )
		{
			return '<div class="ahb-fb-setting-row"><label for="sShortlabel">Short label (optional) <a class="helpfbuilder" text="The short label is used at title for the column when exporting the form data to CSV files.\n\nIf the short label is empty then, the field label will be used for the CSV file.">?</a></label><input type="text" class="large" name="sShortlabel" id="sShortlabel" value="'+$.fbuilder.htmlEncode(v)+'" /></div>';
		},
		showName: function( v ) 
		{
			return '<div class="ahb-fb-setting-row"><label for="sNametag">Field tag for emails &amp; messages</label><input type="text" readonly="readonly" class="large ahb-fb-tag-input" name="sNametag" id="sNametag" value="&lt;%'+v+'%&gt;" />'+
				   '<input style="display:none" readonly="readonly" class="large" name="sName" id="sName" value="'+v+'" /></div>';
		},
		showPredefined: function(v,c) 
		{
			return '<div class="ahb-fb-setting-row"><label for="sPredefined">Predefined Value</label><textarea class="large" name="sPredefined" id="sPredefined" rows="2">'+$.fbuilder.htmlEncode(v)+'</textarea><label class="ahb-fb-check-row" style="margin-top:6px;"><input type="checkbox" name="sPredefinedClick" id="sPredefinedClick" '+((c)?"checked":"")+' value="1" /> <span>Use predefined value as placeholder</span></label></div>';
		},
		showEqualTo: function(v,name) 
		{
			return '<div class="ahb-fb-setting-row"><label for="sEqualTo">Equal to <a class="helpfbuilder" text="Use this field to create password confirmation field or email confirmation fields.\n\nSpecify this setting ONLY into the confirmation field, not in the original field.">?</a></label><select class="equalTo large" name="sEqualTo" id="sEqualTo" dvalue="'+v+'" dname="'+name+'"></select></div>';
		},
		showRequired: function(v) 
		{
			return '<div class="ahb-fb-setting-row"><label class="ahb-fb-check-row"><input type="checkbox" name="sRequired" id="sRequired" '+((v)?"checked":"")+' /> <span>Required field</span></label></div>';
		},
		showSize: function(v) 
		{
			var str = "";
			for (var i=0;i<this.sizeList.length;i++)
			{
				str += '<option value="'+this.sizeList[i].id+'" '+((this.sizeList[i].id==v)?"selected":"")+'>'+this.sizeList[i].name+'</option>';
			}	
			return '<div class="ahb-fb-setting-row"><label for="sSize">Field Size</label><select class="large" name="sSize" id="sSize">'+str+'</select></div>';
		},
		showLayout: function(v) 
		{
			var str = "";
			for (var i=0;i<this.layoutList.length;i++)
			{
				str += '<option value="'+this.layoutList[i].id+'" '+((this.layoutList[i].id==v)?"selected":"")+'>'+this.layoutList[i].name+'</option>';
			}	
			return '<div class="ahb-fb-setting-row"><label for="sLayout">Field Layout</label><select class="large" name="sLayout" id="sLayout">'+str+'</select></div>';
		},
		showUserhelp: function(v,c) 
		{
			return '<div class="ahb-fb-setting-row"><label for="sUserhelp">Instructions for User</label><textarea class="large" name="sUserhelp" id="sUserhelp" rows="2">'+$.fbuilder.htmlEncode(v)+'</textarea><label class="ahb-fb-check-row" style="margin-top:6px;"><input type="checkbox" name="sUserhelpTooltip" id="sUserhelpTooltip" '+((c)?"checked":"")+' value="1" /> <span>Show as floating tooltip</span></label></div>';
		},
		showCsslayout: function(v) 
		{
			return '<div class="ahb-fb-setting-row"><label for="sCsslayout">Additional CSS Class</label><input type="text" class="large" name="sCsslayout" id="sCsslayout" value="'+$.fbuilder.htmlEncode(v)+'" /></div>';
		}
	};
	
	$.fbuilder.controls[ 'ffields' ] = function(){};
	$.extend( $.fbuilder.controls[ 'ffields' ].prototype, 
		{
			form_identifier:"",
			name:"",
			shortlabel:"",
			index:-1,
			ftype:"",
			userhelp:"",
			userhelpTooltip:false,
			csslayout:"",
			init:function(){},
			editItemEvents:function( e )
			{
				if( typeof e != 'undefined' && typeof e.length != 'undefined' )
				{
					for( var i = 0, h = e.length; i<h; i++ )
					{
						$(e[i].s).bind(e[i].e, {obj:this, i:e[i]}, function(e){
							var v = $(this).val();
							if(typeof e.data.i['f'] != 'undefined') v = e.data.i.f($(this));
							e.data.obj[e.data.i.l] = v;
							$.fbuilder.reloadItems( {'field': e.data.obj} );
						});
					}
				}
				$("#sTitle").bind("keyup change", {obj: this}, function(e) 
					{
						var str = $(this).val();
						e.data.obj.title = str.replace(/\n/g,"<br />");
						$.fbuilder.reloadItems();
					});
					
				$("#sShortlabel").bind("keyup change", {obj: this}, function(e) 
					{
						e.data.obj.shortlabel = $(this).val();
						$.fbuilder.reloadItems();
					});
					
				$("#sPredefined").bind("keyup change", {obj: this}, function(e) 
					{
						e.data.obj.predefined = $(this).val();
						$.fbuilder.reloadItems();
					});
					
				$("#sPredefinedClick").bind("click", {obj: this}, function(e) 
					{
						e.data.obj.predefinedClick = $(this).is(':checked');
						$.fbuilder.reloadItems();
					});
					
				$("#sRequired").bind("click", {obj: this}, function(e) 
					{
						e.data.obj.required = $(this).is(':checked');
						$.fbuilder.reloadItems();
					});
					
				$("#sUserhelp").bind("keyup change", {obj: this}, function(e) 
					{
						e.data.obj.userhelp = $(this).val();
						$.fbuilder.reloadItems();
					});
					
				$("#sUserhelpTooltip").bind("click", {obj: this}, function(e) 
					{
						e.data.obj.userhelpTooltip = $(this).is(':checked');
						$.fbuilder.reloadItems();
					});
					
				$("#sCsslayout").bind("keyup change", {obj: this}, function(e) 
					{
						e.data.obj.csslayout = $(this).val();
						$.fbuilder.reloadItems();
					});
					
				$(".helpfbuilder").off("click.ahbHelp").on("click.ahbHelp", function( evt )
					{
						evt.preventDefault();
						evt.stopPropagation();
						$.fbuilder.showHelpPopover( this, $(this).attr("text") );
					});
			},
			
			showSpecialData:function()
			{
				if(typeof this.showSpecialDataInstance != 'undefined')
				{
					return this.showSpecialDataInstance();
				}	
				else
				{
					return "";
				}	
			},
			
			showEqualTo:function()
			{
				if(typeof this.equalTo != 'undefined')
				{
					return $.fbuilder.showSettings.showEqualTo(this.equalTo,this.name);
				}	
				else
				{
					return "";
				}	
			},
			
			showPredefined:function()
			{
				if(typeof this.predefined != 'undefined')
				{
					return $.fbuilder.showSettings.showPredefined(this.predefined,this.predefinedClick);
				}	
				else
				{
					return "";
				}	
			},
			
			showRequired:function()
			{
				if(typeof this.required != 'undefined')
				{
					return $.fbuilder.showSettings.showRequired(this.required);
				}	
				else
				{
					return "";
				}	
			},
			
			showSize:function()
			{
				if(typeof this.size != 'undefined')
				{
					return $.fbuilder.showSettings.showSize(this.size);
				}	
				else
				{
					return "";
				}	
			},
			
			showLayout:function()
			{
				if(typeof this.layout != 'undefined')
				{
					return $.fbuilder.showSettings.showLayout(this.layout);
				}	
				else
				{
					return "";
				}	
			},
			
			showRange:function()
			{
				if(typeof this.min != 'undefined')
				{
					return this.showRangeIntance();
				}	
				else
				{
					return "";
				}	
			},
			
			showFormat:function()
			{
				if(typeof this.dformat != 'undefined')
				{
					try 
					{
						return this.showFormatIntance();
					} catch(e) {return "";}
				}	
				else
				{
					return "";
				}	
			},
			
			showChoice:function()
			{
				if(typeof this.choices != 'undefined')
				{
					return this.showChoiceIntance();
				}	
				else
				{
					return "";
				}	
			},
			
			showUserhelp:function()
			{
				return $.fbuilder.showSettings.showUserhelp(this.userhelp,this.userhelpTooltip);
			},
			
			showCsslayout:function()
			{
				return $.fbuilder.showSettings.showCsslayout(this.csslayout);
			},
			
			showAllSettings:function()
			{
				return this.showFieldType()+this.showTitle()+this.showShortLabel()+this.showName()+this.showSize()+this.showLayout()+this.showFormat()+this.showRange()+this.showRequired()+this.showSpecialData()+this.showEqualTo()+this.showPredefined()+this.showChoice()+this.showUserhelp()+this.showCsslayout();
			},
			
			showFieldType:function()
			{
				return $.fbuilder.showSettings.showFieldType(this.ftype);
			},
			
			showTitle:function()
			{
				return $.fbuilder.showSettings.showTitle(this.title);
			},
			
			showName:function()
			{
				return $.fbuilder.showSettings.showName(this.name);
			},
			
			showShortLabel:function()
			{
				return $.fbuilder.showSettings.showShortLabel(this.shortlabel);
			},
			
			display:function()
			{
				return 'Not available yet';
			},
			
			show:function()
			{
				return 'Not available yet';
			}
		}
	);
