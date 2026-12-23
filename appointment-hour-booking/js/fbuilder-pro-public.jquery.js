	$.fbuilder[ 'controls' ] = ( typeof $.fbuilder[ 'controls' ] != 'undefined' ) ? $.fbuilder[ 'controls' ]: {};
	$.fbuilder[ 'forms' ] = ( typeof $.fbuilder[ 'forms' ] != 'undefined' ) ? $.fbuilder[ 'forms' ]: {};
	
	$.fbuilder[ 'htmlEncode' ] = function(value)
	{
		if (value === null || typeof value === 'undefined') return '';
		return String(value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	};
	$.fbuilder[ 'configValidate' ] = function(elem)
	{
		elem.validate({
                    ignore:".ignore,.ignorepb",
			        errorElement: "div",
			        errorClass:"cpefb_error",
			        errorPlacement: function(e, element) 
	    	        {
	    	        	if (element.parents(".dfield").find(".cpefb_error.message").not("[style]").length>0)
	    	        	   return;
	    	        	e.insertAfter(element.parents(".dfield").children().last());
	    	        	e.addClass("message");
	    	        }
     		    });
	};

    $.fbuilder['htmlDecode'] = function(value)
    {
    	if (typeof value !== 'string') return '';
    	if (/&(?:#x[a-f0-9]+|#[0-9]+|[a-z0-9]+);?/ig.test(value))
    	{
    		var doc = new DOMParser().parseFromString(value, 'text/html');
    		return doc.body ? (doc.body.textContent || '') : '';
    	}
    	return value;
    };

    $.fbuilder['sanitizeUrl'] = function(url)
    {
    	url = $.trim(String(url || ''));
    	if (!url || /[\u0000-\u001F\u007F]/.test(url)) return '';
    	return /^(https?:\/\/|\/(?!\/)|#|mailto:)/i.test(url) ? url : '';
    };

    $.fbuilder['sanitizeHtml'] = function(html)
    {
    	if (typeof html !== 'string' || html === '') return '';
    	var allowedTags = {
    		A: ['href', 'title', 'target', 'style', 'class'],
    		BR: [],
    		EM: [],
    		B: [],
    		STRONG: [],
    		IMG: ['src', 'width', 'height', 'border', 'style', 'class', 'alt']
    	};
    	var dropSubtreeTags = {
    		SCRIPT: true, STYLE: true, IFRAME: true, OBJECT: true, EMBED: true,
    		NOSCRIPT: true, TEMPLATE: true, SVG: true, MATH: true
    	};
    	var doc = new DOMParser().parseFromString(html, 'text/html');

    	function cleanNode(node) {
    		var out = document.createDocumentFragment();
    		var children = node.childNodes;
    		for (var c = 0; c < children.length; c++) {
    			var child = children[c];
    			if (child.nodeType === 3) {
    				out.appendChild(document.createTextNode(child.nodeValue));
    			} else if (child.nodeType === 1) {
    				var tag = child.tagName.toUpperCase();
    				if (dropSubtreeTags[tag]) {
    					continue;
    				}
    				if (Object.prototype.hasOwnProperty.call(allowedTags, tag)) {
    					var el = document.createElement(tag.toLowerCase());
    					var attrs = allowedTags[tag];
    					for (var a = 0; a < attrs.length; a++) {
    						var attr = attrs[a];
    						if (!child.hasAttribute(attr)) continue;
    						var val = $.trim(child.getAttribute(attr) || '');
    						if (attr === 'href' || attr === 'src') {
    							val = $.fbuilder.sanitizeUrl(val);
    							if (!val) continue;
    						} else if (attr === 'target') {
    							if (!/^(_blank|_self|_parent|_top)$/i.test(val)) continue;
    						} else if (attr === 'width' || attr === 'height' || attr === 'border') {
    							if (!/^[0-9]+(%|px|em|rem)?$/i.test(val)) continue;
    						} else if (attr === 'class') {
    							val = val.replace(/[^a-zA-Z0-9_\-\s]/g, '');
    							if (!val) continue;
    						} else if (attr === 'style') {
    							if (/expression\s*\(|javascript\s*:|vbscript\s*:|url\s*\(|@import|-moz-binding|behavior\s*:/i.test(val)) continue;
    						}
    						el.setAttribute(attr, val);
    					}
    					el.appendChild(cleanNode(child));
    					out.appendChild(el);
    				} else {
    					out.appendChild(cleanNode(child));
    				}
    			}
    		}
    		return out;
    	}

    	var wrapper = document.createElement('div');
    	wrapper.appendChild(cleanNode(doc.body));
    	return wrapper.innerHTML;
    };

	$.fbuilder[ 'escape_symbol' ] = function( value ) // Escape the symbols used in regulars expressions
	{
		return value.replace(/([\^\$\-\.\,\[\]\(\)\/\\\*\?\+\!\{\}])/g, "\\$1");
	};
	
	$.fbuilder[ 'parseValStr' ] = function( value )
	{
		return '"' + value.replace(/'/g, "\\'").replace( /\$/g, '') + '"';
	};
	
	$.fbuilder[ 'parseVal' ] = function( value, thousandSeparator, decimalSymbol )
	{
		if( value == '' ) return 0;
		value += '';
		
		thousandSeparator = new RegExp( $.fbuilder.escape_symbol( ( typeof thousandSeparator == 'undefined' ) ? ',' : thousandSeparator ), 'g' );
		decimalSymbol = new RegExp( $.fbuilder.escape_symbol( ( typeof decimalSymbol == 'undefined' ) ? '.' : decimalSymbol ), 'g' );
		
		var t = value.replace( thousandSeparator, '' ).replace( decimalSymbol, '.' ).replace( /\s/g, '' ),
			p = /[+-]?((\d+(\.\d+)?)|(\.\d+))/.exec( t );
			
		return ( p ) ? p[0]*1 : $.fbuilder[ 'parseValStr' ]( value );
	};
				
	
	$.fbuilder['isTrustedForm'] = function($el, token)
	{
		if (!$el || !$el.length || typeof token !== 'string' || token === '') return false;
		var el = $el[0];
		if (!el || el.nodeName !== 'FORM') return false;
		if ($el.hasClass('wp-block-search') || String($el.attr('role') || '').toLowerCase() === 'search') return false;
		if (String($el.attr('method') || '').toLowerCase() !== 'post') return false;
		return $el.attr('data-ahb-token') === token;
	};

	$.fbuilder['findTrustedForm'] = function(token, $context)
	{
		if (typeof token !== 'string' || token === '') return $();
		var $ctx = $context || $(document);
		return $('form[data-ahb-token]', $ctx).filter(function() {
			return $.fbuilder.isTrustedForm($(this), token);
		}).first();
	};

	$.fn.fbuilder = function(options){
		var opt = $.extend({},
					{
						pub:false,
						identifier:"",
						title:"",
						token:"",
						form_structure:""
					},options, true);
				
		var $container = $(this);
		var $form = $container.closest('form[data-ahb-token]');
		if (!$form.length || !$.fbuilder.isTrustedForm($form, opt.token))
			$form = $.fbuilder.findTrustedForm(opt.token);

		opt.messages = $.extend({
					previous: "Previous",
					next: "Next",
					pageof: "Page {0} of {0}",
					required: "This field is required.",
					email: "Please enter a valid email address.",
					datemmddyyyy: "Please enter a valid date with this format(mm/dd/yyyy)",
					dateddmmyyyy: "Please enter a valid date with this format(dd/mm/yyyy)",
					number: "Please enter a valid number.",
					digits: "Please enter only digits.",
					maxlength: $.validator.format("Please enter no more than {0} characters"),
                    minlength: $.validator.format("Please enter at least {0} characters."),
                    equalTo: "Please enter the same value again.",
					max: $.validator.format("Please enter a value less than or equal to {0}."),
					min: $.validator.format("Please enter a value greater than or equal to {0}.")
			},opt.messages);
			
		opt.messages.max = $.validator.format(opt.messages.max);
		opt.messages.min = $.validator.format(opt.messages.min);
		
		$.extend($.validator.messages, opt.messages);
		
		var items = [];
		var reloadItemsPublic = function() 
			{
				var $scope = $form.length ? $form : $container;
				var $fieldlist = $scope.find("#fieldlist" + opt.identifier).first();
				var $formheader = $scope.find("#formheader" + opt.identifier).first();
				var $cpcaptchalayer = $scope.find("#cpcaptchalayer" + opt.identifier).first();
				var $cp_subbtn = $scope.find("#cp_subbtn" + opt.identifier).first();
				var $fbuilderBox = $scope.find("#fbuilder" + opt.identifier).first();
				if (!$fbuilderBox.length) $fbuilderBox = $container;

				$fieldlist.closest( 'form' ).addClass( theForm.formtemplate );
                $fieldlist.html("").addClass(theForm.formlayout);
				$formheader.html(theForm.show());

				var page = 0;
				$fieldlist.append('<div class="pb'+page+' pbreak" page="'+page+'"></div>');
				for (var i=0;i<items.length;i++)
				{
					items[i].index = i;
					if (items[i].ftype=="fPageBreak")
					{
						page++;
						$fieldlist.append('<div class="pb'+page+' pbreak" page="'+page+'"></div>');
					}
					else
					{
						var $curPage = $fieldlist.find(".pb" + page);
						$curPage.append(items[i].show());
						if (items[i].predefinedClick)
						{
                            $curPage.find('[id="' + items[i].name + '"]').attr("placeholder",items[i].predefined);
                            $curPage.find('[id="' + items[i].name + '"]').attr("value","");
                        }
						if (items[i].userhelpTooltip)
						{
							var uh = $curPage.find('[id="' + items[i].name + '"]').closest(".fields");
							uh.find(".uh").css("display","none");
							if (uh.find(".uh").text()!="")
							{
								uh.attr("uh",uh.find(".uh").text());
							}	
						}
					}
				}
                
				if (page>0)
				{
                
					$fieldlist.find(".pb" + page).addClass("pbEnd");
					$fieldlist.find(".pbreak").each(function(index) {
						var code = $(this).html();
						var bSubmit = '';
						
						if (index == page)
						{

							if ( $cpcaptchalayer.length && !/^\s*$/.test( $cpcaptchalayer.html() ) )
							{
								code += '<div class="captcha">'+$cpcaptchalayer.html()+'</div><div class="clearer"></div>';
								$cpcaptchalayer.html("");
							}
							if ($cp_subbtn.html())
							{
								bSubmit = '<button type="button" class="pbSubmit">'+$cp_subbtn.html()+'</button>';
							}	
						}
						$(this).html('<fieldset><legend>'+$.fbuilder.htmlEncode(opt.messages.pageof.replace( /\{\s*\d+\s*\}/, (index+1) ).replace( /\{\s*\d+\s*\}/, (page+1) ))+'</legend>'+code+'<div class="pbPrevious">'+$.fbuilder.htmlEncode(opt.messages.previous)+'</div><div class="pbNext">'+$.fbuilder.htmlEncode(opt.messages.next)+'</div>'+bSubmit+'<div class="clearer"></div></fieldset>');
					});
					$fieldlist.find(".pbPrevious,.pbNext").bind("click", { 'identifier' : opt.identifier }, function( evt ) {
					    var page = parseInt($(this).parents(".pbreak").attr("page"));
					    function focusTop(){try {$('html, body').animate({scrollTop: $fieldlist.find(".pb"+page).find("fieldset").offset().top}, 100);}catch(e){}}
						if (  ($(this).hasClass("pbPrevious")) || (($(this).hasClass("pbNext")) && $(this).parents("form").valid())  )
						{
							(($(this).hasClass("pbPrevious"))?page--:page++);
							$fieldlist.find(".pbreak").css("display","none");
							$fieldlist.find(".pbreak").find(".field").addClass("ignorepb");

							$fieldlist.find(".pb"+page).css("display","block");
							$fieldlist.find(".pb"+page).find(".field").removeClass("ignorepb");
							if ($fieldlist.find(".pb"+page).find(".field").length>0)
							{
								try 
								{
								    if ($fieldlist.find(".pb"+page).find(".field").is(":visible"))
									    $fieldlist.find(".pb"+page).find(".field")[0].focus();
									else
									    focusTop();    
									
								} 
								catch(e){focusTop()}
							}
							else
							    focusTop();	
						}
						else
						{
							$(this).parents("form").validate().focusInvalid();
						}	
						return false;
					});
                }
				else
				{
					if ( $cpcaptchalayer.length && !/^\s*$/.test( $cpcaptchalayer.html() ) )
					{
						$fieldlist.find(".pb" + page).append('<div class="captcha">'+$cpcaptchalayer.html()+'</div>');
						$cpcaptchalayer.html("");
					}
					if ($cp_subbtn.html())
					{
						$fieldlist.find(".pb" + page).append('<button type="button" class="pbSubmit">'+$cp_subbtn.html()+'</button>');
					}	
				}
							
                // Set Captcha Event
				$scope.off( 'click.ahbCaptcha' ).on( 'click.ahbCaptcha', '.captcha img', function(){ var e = $( this ); e.attr( 'src', e.attr( 'src' ).replace( /&\d+$/, '' ) + '&' + Math.floor( Math.random()*1000 ) ); } );
                
				$scope.off( 'click.ahbSubmit' ).on( 'click.ahbSubmit', '.pbSubmit', function( evt ) 
				{
				    $(this).closest("form").submit();
				});

				if (i>0)
				{
                    theForm.after_show( opt.identifier );
					for (var i=0;i<items.length;i++)
					{
						items[i].after_show();
					}	
					
					$.fbuilder.showHideDep(
						{
							'formIdentifier' : opt.identifier, 
							'throwEvent'	 : true
						}	
					);
					
					$fieldlist.find(".depItemSel,.depItem").bind("change", { 'identifier' : opt.identifier }, function( evt ) 
						{
							$.fbuilder.showHideDep(
								{
									'formIdentifier' : evt.data.identifier, 
									'throwEvent'	 : true
								}	
							);
						});
					try 
					{
						$fbuilderBox.tooltip({show: false,hide:false,tooltipClass:"uh-tooltip",position: { my: "left top", at: "left bottom+5", collision: "none"  },items: "[uh]",content: function (){return $.fbuilder.htmlEncode($(this).attr("uh"));} });
					} catch(e){}
                }
                $fieldlist.find(".pbreak:not(.pb0)").find(".field").addClass("ignorepb");
                if ( theForm.autofocus)
                {
                    var ff  = $fieldlist.find(".pbreak.pb0").find(":focusable:first");
				    if( ff &&
				    	ff.attr('type') != 'radio' &&
				    	ff.attr('type') != 'checkbox' &&
				    	ff.closest('[uh]').length == 0 /* FIXES AUTO-OPEN TOOLTIPS */
				    ) ff.focus();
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
				show:function(){
                     return '<div class="fform" id="field">'+(this.title!=''?'<h1>'+$.fbuilder.sanitizeHtml(this.title)+'</h1>':'')+(this.description!=''?'<span>'+$.fbuilder.sanitizeHtml(this.description)+'</span>':'')+'</div>';
				},
                after_show:function( id ){
                    $( '#cp_calculatedfieldsf_pform'+id ).attr( 'data-evalequations', this.evalequations ).attr( 'autocomplete', ( ( this.autocomplete ) ? 'on' : 'off' ) );
                }
			});
		
		//var theForm = new fform(),
		var theForm,
			ffunct = {
				getItem: function( name )
					{
						for( var i in items )
						{
							if( items[ i ].name == name )
							{
								return items[ i ];
							}
						}
						return false;
					},
				getItems: function() 
					{
					   return items;
					},
				loadData:function(f) {
                    var d;
                    
                    // 1. Identify if we are inside the Gutenberg iframe or the main document
                    var $iframe = jQuery('iframe[name="editor-canvas"]');
                    var $context = $iframe.length ? $iframe.contents() : jQuery(document);
                    
                    // 2. Accept ONLY a plugin-rendered <form> carrying the exact per-request token
                    var $targetForm = ($form.length && $.fbuilder.isTrustedForm($form, opt.token))
                        ? $form
                        : $.fbuilder.findTrustedForm(opt.token, $context);
                    if (!$targetForm.length) {
                        return;
                    }
                    
                    // 3. Read form_structure strictly from the server-localized config object (never from DOM hidden inputs)
                    var formVal = (typeof opt.form_structure === 'string' && opt.form_structure !== '') ? opt.form_structure : '';
                    if (!formVal) {
                        return;
                    }

                    // Strict whitelist of configurable field properties (internal runtime state is never copied)
                    var commonAllowedKeys = [
                        'name', 'shortlabel', 'index', 'ftype', 'title', 'userhelp', 'userhelpTooltip',
                        'csslayout', 'required', 'size', 'predefined', 'predefinedClick', 'readonly'
                    ];
                    var typeAllowedKeys = {
                        ftext: ['minlength', 'maxlength', 'equalTo'],
                        fnumber: ['dformat', 'thousandSeparator', 'decimalSymbol', 'min', 'max', 'formatDynamically'],
                        femail: ['equalTo'],
                        fdate: ['dformat', 'showDropdown', 'dropdownRange', 'minDate', 'maxDate', 'invalidDates', 'tmpinvalidDates', 'working_dates', 'defaultDate', 'defaultTime', 'showDatepicker', 'showTimepicker', 'minHour', 'maxHour', 'minMinute', 'maxMinute', 'stepHour', 'stepMinute', 'dateFormat'],
                        ftextarea: ['rows', 'minlength', 'maxlength'],
                        fcheck: ['choices', 'choicesVal', 'choicesDep', 'choiceSelected', 'showDep', 'layout', 'merge', 'max'],
                        fradio: ['choices', 'choicesVal', 'choicesDep', 'choiceSelected', 'showDep', 'layout'],
                        fdropdown: ['choices', 'choicesVal', 'choicesDep', 'choiceSelected', 'showDep', 'merge', 'multiple'],
                        ffile: ['accept', 'upload_size', 'multiple'],
                        fpassword: ['minlength', 'maxlength', 'equalTo'],
                        fPhone: ['dformat'],
                        fCommentArea: [],
                        fSectionBreak: [],
                        fPageBreak: [],
                        facceptance: ['value', 'url', 'message', 'vt'],
                        fapp: [
                            'services', 'openhours', 'allOH', 'dateFormat', 'showDropdown',
                            'showTotalCost', 'showTotalCostFormat', 'showEndTime', 'usedSlotsCheckbox',
                            'avoidOverlaping', 'emptySelectCheckbox', 'emptySelect', 'dropdownRange',
                            'working_dates', 'numberOfMonths', 'maxNumberOfApp', 'showAllServices',
                            'allowDifferentQuantities', 'allowSelectSameSlot', 'firstDay', 'minDate',
                            'maxDate', 'defaultDate', 'invalidDates', 'tmpinvalidDates', 'bSlotsCheckbox',
                            'bSlots', 'militaryTime', 'quantityMin', 'tz', 'initialapp', 'initialID',
                            'notShowBookedDate', 'showWeek', 'autonum', 'autonumStaff', 'showQuantity',
                            'allowTZCache'
                        ]
                    };
                    var allowedFormKeys = {
                        title: true, description: true, formlayout: true,
                        formtemplate: true, evalequations: true, autocomplete: true, autofocus: true
                    };
                    function filterFieldProps(baseObj, rawField) {
                        var clean = {};
                        if (!rawField || typeof rawField !== 'object') return clean;
                        var keys = commonAllowedKeys.concat(typeAllowedKeys[rawField.ftype] || []);
                        for (var idx = 0; idx < keys.length; idx++) {
                            var k = keys[idx];
                            if (!Object.prototype.hasOwnProperty.call(rawField, k)) continue;
                            if (typeof baseObj[k] === 'function') continue;
                            clean[k] = rawField[k];
                        }
                        return clean;
                    }
                    
                    try {
                        if (formVal) {
                            this.formId = $targetForm.attr("id");
                            d = jQuery.parseJSON(formVal);
                            
                            if (d && 2 == d.length && Array.isArray(d[0])) {
                                items = [];
                                const allowedTypes = ["ftext", "fnumber", "femail", "fdate", "ftextarea", "fcheck","fradio", "fdropdown", "ffile", "fpassword", "fPhone","fCommentArea", "fSectionBreak", "fPageBreak","fapp","facceptance"]; 
                                
                                for(var i = 0; i < d[0].length; i++) {
                                    if (d[0][i] && allowedTypes.includes(d[0][i].ftype) && typeof jQuery.fbuilder.controls[d[0][i].ftype] === 'function') {
                                        var obj = new jQuery.fbuilder.controls[d[0][i].ftype]();
                                        obj = jQuery.extend(!0, {}, obj, filterFieldProps(obj, d[0][i]));
                                        obj.name = String(obj.name || ('fieldname' + i)).replace(/[^a-zA-Z0-9_-]/g, '') + opt.identifier;
                                        obj.form_identifier = opt.identifier;
                                        obj.init();
                                        items[items.length] = obj;
                                    }
                                }
                                
                                theForm = new fform();
                                if (Array.isArray(d[1]) && d[1][0] && typeof d[1][0] === 'object') {
                                    var cleanFormMeta = {};
                                    for (var fk in d[1][0]) {
                                        if (Object.prototype.hasOwnProperty.call(d[1][0], fk) && allowedFormKeys[fk]) {
                                            cleanFormMeta[fk] = d[1][0][fk];
                                        }
                                    }
                                    if (typeof cleanFormMeta.formlayout === 'string') {
                                        cleanFormMeta.formlayout = cleanFormMeta.formlayout.replace(/[^a-zA-Z0-9_-]/g, '');
                                    }
                                    if (typeof cleanFormMeta.formtemplate === 'string') {
                                        cleanFormMeta.formtemplate = cleanFormMeta.formtemplate.replace(/[^a-zA-Z0-9_-]/g, '');
                                    }
                                    theForm = jQuery.extend(theForm, cleanFormMeta);
                                }
                                reloadItemsPublic();
                            }
                        }
                    } catch(err) {
                        console.log("JSON Parse Error:", err);
                    }
                    
                    void 0 !== window.cpcff_load_defaults && window.cpcff_load_defaults();
                }
			};

		$.fbuilder[ 'forms' ][ opt.identifier ] = ffunct;
	    this.fBuild = ffunct;
	    return this;
	}; 

	$.fbuilder[ 'showSettings' ] = {
		formlayoutList : [{id:"top_aligned",name:"Top Aligned"},{id:"left_aligned",name:"Left Aligned"},{id:"right_aligned",name:"Right Aligned"},{id:"center_aligned",name:"Center Aligned"}]
	};
	
	$.fbuilder.controls[ 'ffields' ] = function(){};
	$.extend($.fbuilder.controls[ 'ffields' ].prototype, 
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
				show:function()
					{
						return 'Not available yet';
					},
				after_show:function(){},
				val:function(){
					var e = $( "[id='" + this.name + "']:not(.ignore)" );
					if( e.length )
					{
                        return $.fbuilder.parseVal( $.trim( e.val() ) );
					}
					return 0;
				}
		});
	
	$.fbuilder[ 'showHideDep' ] = function( configObj )
		{
			if( typeof configObj[ 'formIdentifier' ] !== 'undefined' )
			{
				var identifier = configObj[ 'formIdentifier' ];
				
				if( typeof  $.fbuilder[ 'forms' ][ identifier ] != 'undefined' )
				{
					var toShow = [],
						toHide = [],
						items = $.fbuilder[ 'forms' ][ identifier ].getItems();
						
					for( var i = 0, h = items.length; i < h; i++ )
					{
						if( typeof items[ i ][ 'showHideDep' ] != 'undefined' )
						{
							items[ i ][ 'showHideDep' ]( toShow, toHide );
						}
					}
					
					if( typeof configObj[ 'throwEvent' ] == 'undefined' || configObj[ 'throwEvent' ] )
					{
						$( document ).trigger( 'showHideDepEvent', $.fbuilder[ 'forms' ][ identifier ][ 'formId' ] );
					}	
				}
			}	
		};
		