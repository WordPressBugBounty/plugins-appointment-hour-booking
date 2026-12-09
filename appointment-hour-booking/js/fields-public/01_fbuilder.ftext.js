	$.fbuilder.controls[ 'ftext' ]=function(){};
	$.extend(
		$.fbuilder.controls[ 'ftext' ].prototype,
		$.fbuilder.controls[ 'ffields' ].prototype,
		{
			title:"Untitled",
			ftype:"ftext",
			predefined:"",
			predefinedClick:false,
			required:false,
			size:"medium",
			minlength:"",
			maxlength:"",
			equalTo:"",
			show:function()
				{
					var minLen = parseInt(this.minlength, 10),
						maxLen = parseInt(this.maxlength, 10),
						safeSize = String(this.size || '').replace(/[^a-zA-Z0-9_-]/g, '');
					return '<div class="fields '+$.fbuilder.htmlEncode(this.csslayout)+'" id="field'+$.fbuilder.htmlEncode(this.form_identifier)+'-'+parseInt(this.index, 10)+'"><label for="'+$.fbuilder.htmlEncode(this.name)+'">'+$.fbuilder.sanitizeHtml(this.title)+''+((this.required)?"<span class='r'>*</span>":"")+'</label><div class="dfield"><input id="'+$.fbuilder.htmlEncode(this.name)+'" name="'+$.fbuilder.htmlEncode(this.name)+'" '+((this.minlength!="" && !isNaN(minLen))?" minlength=\""+minLen+"\"":"")+' '+((this.maxlength!="" && !isNaN(maxLen))?" maxlength=\""+maxLen+"\"":"")+' '+((this.equalTo!="")?"equalTo=\"#"+$.fbuilder.htmlEncode(this.equalTo+this.form_identifier)+"\"":"" )+' class="field '+safeSize+((this.required)?" required":"")+'" type="text" value="'+$.fbuilder.htmlEncode(this.predefined)+'"/><span class="uh">'+$.fbuilder.sanitizeHtml(this.userhelp)+'</span></div><div class="clearer"></div></div>';
				}
		}	
	);