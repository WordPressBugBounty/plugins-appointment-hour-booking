	$.fbuilder.typeList.push(
		{
			id:"femail",
			name:"Email",
			control_category:1
		}
	);
	$.fbuilder.controls[ 'femail'] = function(){};
	$.extend(
		$.fbuilder.controls[ 'femail' ].prototype,
		$.fbuilder.controls[ 'ffields' ].prototype,
		{
			title:"Email",
			ftype:"femail",
			predefined:"",
			predefinedClick:false,
			required:false,
			size:"medium",
			equalTo:"",
			display:function()
				{
					return '<div class="fields '+this.name+' femail" id="field'+this.form_identifier+'-'+this.index+'">' + '<div class="ahb-fb-field-toolbar"><span class="ahb-fb-field-badge">Email</span><span class="ahb-fb-drag-handle" title="Drag to reorder"><span class="dashicons dashicons-move"></span></span><button type="button" class="ahb-fb-action-btn ahb-fb-move-up" title="Move up"><span class="dashicons dashicons-arrow-up-alt2"></span></button><button type="button" class="ahb-fb-action-btn ahb-fb-move-down" title="Move down"><span class="dashicons dashicons-arrow-down-alt2"></span></button><button type="button" class="copy ahb-fb-action-btn" title="Duplicate field"><span class="dashicons dashicons-admin-page"></span></button><button type="button" class="remove ahb-fb-action-btn is-danger" title="Delete field"><span class="dashicons dashicons-trash"></span></button></div>' + '<label>'+$.fbuilder.htmlEncode(this.title)+''+((this.required)?'<span class="ahb-fb-req">*</span>':'')+'</label><div class="dfield"><input class="field disabled '+this.size+'" type="text" value="'+$.fbuilder.htmlEncode(this.predefined)+'"/><span class="uh">'+$.fbuilder.htmlEncode(this.userhelp)+'</span></div><div class="clearer"></div></div>';
				},
			editItemEvents:function()
				{
					$("#sSize").bind("change", {obj: this}, function(e) 
						{
							e.data.obj.size = $(this).val();
							$.fbuilder.reloadItems();
						});
					$("#sEqualTo").bind("change", {obj: this}, function(e) 
						{
							e.data.obj.equalTo = $(this).val();
							$.fbuilder.reloadItems();
						});
					var items = this.fBuild.getItems();
					$('.equalTo').each(function()
						{
							var str = '<option value="" '+(("" == $(this).attr("dvalue"))?"selected":"")+'></option>';
							for (var i=0;i<items.length;i++)
							{
								if ((items[i].ftype=="ftext" || items[i].ftype=="femail" || items[i].ftype=="fpassword") && (items[i].name != $(this).attr("dname")))
								{
									str += '<option value="'+items[i].name+'" '+((items[i].name == $(this).attr("dvalue"))?"selected":"")+'>'+(items[i].title)+'</option>';
								}	
							}		
							$(this).html(str);
						});
					$.fbuilder.controls[ 'ffields' ].prototype.editItemEvents.call(this);
				},
			showSpecialDataInstance: function() 
				{
					var str = "";
					return str;
				}
	});