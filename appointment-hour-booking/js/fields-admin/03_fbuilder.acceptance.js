	$.fbuilder.typeList.push(
		{
			id:"facceptance",
			name:"Accept/GDPR",
			control_category:1
		}
	);
	$.fbuilder.controls[ 'facceptance' ] = function(){};
	$.extend(
		$.fbuilder.controls[ 'facceptance' ].prototype,
		$.fbuilder.controls[ 'ffields' ].prototype,
		{
			title:"Accept terms and conditions",
			ftype:"facceptance",
			value:"I accept",
			url:"",
			message:"",
			required:true,
			display:function()
				{
					var	str = '<div class="one_column"><input class="field" disabled="true" type="checkbox"/> '+$.fbuilder.htmlEncode(this.title)+((this.required)?"*":"")+'</div>';
					return '<div class="fields '+this.name+' facceptance" id="field'+this.form_identifier+'-'+this.index+'" title="'+this.name+'">' + '<div class="ahb-fb-field-toolbar"><span class="ahb-fb-field-badge">Accept/GDPR</span><span class="ahb-fb-drag-handle" title="Drag to reorder"><span class="dashicons dashicons-move"></span></span><button type="button" class="ahb-fb-action-btn ahb-fb-move-up" title="Move up"><span class="dashicons dashicons-arrow-up-alt2"></span></button><button type="button" class="ahb-fb-action-btn ahb-fb-move-down" title="Move down"><span class="dashicons dashicons-arrow-down-alt2"></span></button><button type="button" class="copy ahb-fb-action-btn" title="Duplicate field"><span class="dashicons dashicons-admin-page"></span></button><button type="button" class="remove ahb-fb-action-btn is-danger" title="Delete field"><span class="dashicons dashicons-trash"></span></button></div>' + '<div class="dfield">'+str+'<span class="uh">'+$.fbuilder.htmlEncode(this.userhelp)+'</span></div><div class="clearer"></div></div>';
				},
			editItemEvents:function()
				{
					var me 		= this;
						evt 	= [
							{s:"#sValue",e:"change keyup", l:"value"},
							{s:"#sURL",e:"change keyup", l:"url"},
							{s:"#sMessage",e:"change keyup", l:"message"}
						];
					$.fbuilder.controls[ 'ffields' ].prototype.editItemEvents.call(this, evt);
				},
			showRequired: function(v)
				{
					return '<div><input type="checkbox" checked disabled><label>Acceptance fields are always required</label></div>';
				},
			showUserhelp: function(){ return ''; },
			showValue:function()
				{
					return '<div><label>Value</label><input class="large" type="text" name="sValue" id="sValue" value="'+$.fbuilder.htmlEncode(this.value)+'"></div>';
				},
			showURL:function()
				{
					return '<div><label>URL to the Consent and Acknowledgement page</label><input class="large" type="text" name="sURL" id="sURL" value="'+$.fbuilder.htmlEncode(this.url)+'"></div>';
				},
			showMessage:function()
				{
					return '<div><label>- or - enter the Consent and Acknowledgement text</label><textarea class="large" name="sMessage" id="sMessage" style="height:150px;">'+this.message+'</textarea></div>';
				},
			showCsslayout:function()
				{
					var str = '<div style="color: #666;border: 1px solid #EF7E59;display: block;padding: 5px;background: #FBF0EC;border-radius: 4px;text-align: center;margin-top:20px;">The Acceptance control helps to make the form comply with one of requirements of the General Data Protection Regulation (GDPR)</div>';

					return $.fbuilder.controls[ 'ffields' ].prototype.showCsslayout.call(this)+str;
				},
			showSpecialDataInstance: function()
				{
					return this.showValue()+this.showURL()+this.showMessage();
				}
	});