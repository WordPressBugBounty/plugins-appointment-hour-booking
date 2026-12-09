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
				
	
	$.fn.fbuilder = function(options){
		var opt = $.extend({},
					{
						pub:false,
						identifier:"",
						title:""
					},options, true);
				
		var $container = $(this);
		var $form = $container.closest('form.cpp_form');
		if (!$form.length)
			$form = $container.closest('form');
		if (!$form.length)
			$form = $('form.cpp_form[id="cp_appbooking_pform' + opt.identifier + '"]').first();
		if (!$form.length)
			$form = $('form[id="cp_appbooking_pform' + opt.identifier + '"]').first();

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
                    var d, e;
                    
                    // 1. Identify if we are inside the Gutenberg iframe or the main document
                    var $iframe = jQuery('iframe[name="editor-canvas"]');
                    var $context = $iframe.length ? $iframe.contents() : jQuery(document);
                    
                    // 2. Scope lookup strictly to the plugin's own rendered <form> and its hidden <input>
                    var $targetForm = $form.length
                        ? $form
                        : jQuery('form.cpp_form[id="cp_appbooking_pform' + opt.identifier + '"]', $context).first();
                    if (!$targetForm.length) {
                        $targetForm = jQuery('form[id="cp_appbooking_pform' + opt.identifier + '"]', $context).first();
                    }
                    if ($targetForm.length) {
                        e = $targetForm.children('input[type="hidden"]').filter(function() {
                            return this.name === f;
                        }).first();
                        if (!e.length) {
                            e = $targetForm.find('input[type="hidden"]').filter(function() {
                                return this.name === f;
                            }).first();
                        }
                    } else {
                        e = jQuery();
                    }
                    
                    try {
                        // 3. Extract the value and ensure it is not undefined/empty before parsing
                        var formVal = e.val();
                        
                        if (formVal) {
                            this.formId = $targetForm.attr("id");
                            d = jQuery.parseJSON(formVal);
                            
                            if (d && 2 == d.length) {
                                items = [];
                                const allowedTypes = ["ftext", "fnumber", "femail", "fdate", "ftextarea", "fcheck","fradio", "fdropdown", "ffile", "fpassword", "fPhone","fCommentArea", "fSectionBreak", "fPageBreak","fapp","facceptance"]; 
                                
                                for(var i = 0; i < d[0].length; i++) {
                                    if (allowedTypes.includes(d[0][i].ftype) && typeof jQuery.fbuilder.controls[d[0][i].ftype] === 'function') {
                                        var obj = new jQuery.fbuilder.controls[d[0][i].ftype]();
                                        obj = jQuery.extend(!0, {}, obj, d[0][i]);
                                        obj.name = obj.name + opt.identifier;
                                        obj.form_identifier = opt.identifier;
                                        obj.init();
                                        items[items.length] = obj;
                                    }
                                }
                                
                                theForm = new fform();
                                theForm = jQuery.extend(theForm, d[1][0]);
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
		