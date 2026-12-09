	$.fbuilder.controls[ 'femail' ] = function(){};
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
			show:function()
				{
					var safeSize = String(this.size || '').replace(/[^a-zA-Z0-9_-]/g, '');
					return '<div class="fields '+$.fbuilder.htmlEncode(this.csslayout)+'" id="field'+$.fbuilder.htmlEncode(this.form_identifier)+'-'+parseInt(this.index, 10)+'"><label for="'+$.fbuilder.htmlEncode(this.name)+'">'+$.fbuilder.sanitizeHtml(this.title)+''+((this.required)?"<span class='r'>*</span>":"")+'</label><div class="dfield"><input id="'+$.fbuilder.htmlEncode(this.name)+'" name="'+$.fbuilder.htmlEncode(this.name)+'" '+((this.equalTo!="")?"equalTo=\"#"+$.fbuilder.htmlEncode(this.equalTo+this.form_identifier)+"\"":"" )+' class="field email '+safeSize+((this.required)?" required":"")+'" type="text" value="'+$.fbuilder.htmlEncode(this.predefined)+'"/><span class="uh">'+$.fbuilder.sanitizeHtml(this.userhelp)+'</span></div><div class="clearer"></div></div>';
				},
			val:function()
				{
					var e = $( '[id="' + this.name + '"]:not(.ignore)' );
					if( e.length ) return $.fbuilder.parseValStr( e.val() );
					return '';
				}	
		}
	);