$.fbuilder.typeList.push(
	{
		id:"fapp",
		name:"Appointment",
		control_category:1
	}
);
$.fbuilder.controls[ 'fapp' ]=function(){  this.init();  };
$.extend(
	$.fbuilder.controls[ 'fapp' ].prototype,
	$.fbuilder.controls[ 'ffields' ].prototype,
	{
		title:"Appointment",
		ftype:"fapp",			
		services:new Array({name:"Sample Service",price:24.99,capacity:1,duration:60,pb:0,pa:0,ohindex:0}),
		/*openhours:new Array({type:"all",d:"",h1:8,m1:0,h2:17,m2:0}),new Array({name:"Default",openhours:new Array({type:"all",d:"",h1:8,m1:0,h2:17,m2:0})})*/
		openhours:new Array(),
		allOH:new Array({name:"Default",openhours:new Array({type:"all",d:"",h1:8,m1:0,h2:17,m2:0})}),
		dateFormat:"mm/dd/yy",
		showDropdown:false,
		showTotalCost:false,
		showTotalCostFormat:"$ {0}",
		showEndTime:false,
		showQuantity:false,
		usedSlotsCheckbox:false,
		avoidOverlaping:true,
		emptySelectCheckbox:false,
		emptySelect:"-- Please select service --",
		dropdownRange:"-10:+10",
		working_dates:[true,true,true,true,true,true,true],
		numberOfMonths:1,
		maxNumberOfApp:0,
		firstDay:0,
		minDate:"0",
		maxDate:"",
		defaultDate:"",
		invalidDates:"",
		tmpinvalidDates:[],
		required:true,
		bSlotsCheckbox: true,
		bSlots:30,
		militaryTime:1,
		autonum:0,
		autonumStaff:0,
		quantityMin:1,
		display:function()
		{
			return '<div class="fields '+this.name+' fapp" id="field'+this.form_identifier+'-'+this.index+'">' + '<div class="ahb-fb-field-toolbar"><span class="ahb-fb-field-badge">Calendar</span><span class="ahb-fb-drag-handle" title="Drag to reorder"><span class="dashicons dashicons-move"></span></span><button type="button" class="ahb-fb-action-btn ahb-fb-move-up" title="Move up"><span class="dashicons dashicons-arrow-up-alt2"></span></button><button type="button" class="ahb-fb-action-btn ahb-fb-move-down" title="Move down"><span class="dashicons dashicons-arrow-down-alt2"></span></button><button type="button" class="copy ahb-fb-action-btn" title="Duplicate field"><span class="dashicons dashicons-admin-page"></span></button><button type="button" class="remove ahb-fb-action-btn is-danger" title="Delete field"><span class="dashicons dashicons-trash"></span></button></div>' + '<label>'+$.fbuilder.htmlEncode(this.title)+''+((this.required)?'<span class="ahb-fb-req">*</span>':'')+'</label><div class="dfield"><div class="fieldCalendarService'+this.name+'"></div><div class="fieldCalendar'+this.name+'"></div><div class="slotsCalendar'+this.name+'"></div><span class="uh">'+$.fbuilder.htmlEncode(this.userhelp)+'</span></div><div class="clearer"></div></div>';
		},
		msort:function(arr){
            for(var i =0;i<arr.length;i++){
                for(var j= i+1;j<arr.length;j++){
                    if(arr[i].type>arr[j].type || (arr[i].type==arr[j].type && (arr[i].type=="special" || arr[i].type=="specialrange") && arr[i].d>arr[j].d) || (arr[i].type==arr[j].type && (arr[i].type!="special" && arr[i].type!="specialrange") && arr[i].h1*60+arr[i].m1>arr[j].h1*60+arr[j].m1)){
                        var swap = arr[i];
                        arr[i] = arr[j];
                        arr[j] = swap;
                    }
                }
            }
            return arr;
        },
        rangeFormat:function(str,f){
            if (str!="")
			{ 
			    var s = str.split(":");
			    if (s.length == 2)
			        return $.datepicker.formatDate(f,$.datepicker.parseDate("yy-mm-dd", s[0]))+":"+ $.datepicker.formatDate(f,$.datepicker.parseDate("yy-mm-dd", s[1]));
			    else 
			        return $.datepicker.formatDate(f,$.datepicker.parseDate("yy-mm-dd", s[0]));
			}    
            return str;
        },
        normalizeSelectIndex:function(ind)
        {
            if (this.emptySelectCheckbox)
                ind--;
            return ind;
        },
        showopenhourAll:function()
		{
		    var str = "", e   = $( '#field' + this.form_identifier + '-' + this.index + ' .fieldCalendar'+this.name );
		    var me = this;
		    for (var i=0;i<me.allOH.length;i++)
		    {
		        str += '<div class="openhoursdiv" i="'+i+'">';
		        if (i>0)
		            str += '<div><label>Open hours:  <input type="text" class="nameopenhours" i="'+i+'" value="'+me.allOH[i].name+'"></label> <input type="button" i="'+i+'" class="deleteopenhours" value="Delete"></div>';
		        str += me.showOpenHours(me.allOH[i].openhours,me.dateFormat);
		        str += '<hr /></div>';    
		    }
		    $("#openHoursSection").html(str);
			$(".openhours_special").datepicker('destroy').datepicker({dateFormat:me.dateFormat,
				onSelect: function(d,inst) {
				    var i = inst.input.parents(".openhoursdiv").attr("i")*1;
					me.allOH[i].openhours[inst.input.attr("i")].d = $.datepicker.formatDate("yy-mm-dd", $.datepicker.parseDate(me.dateFormat, d));
					$.fbuilder.reloadItems({'field':me});
         	}});
         	$(".openhours_specialrange").datepicker('destroy').datepicker({dateFormat:me.dateFormat,
         	    beforeShowDay: function(date) {
         	        var i = $(this).parents(".openhoursdiv").attr("i")*1;
					if (me.allOH[i].openhours[$(this).attr("i")].d!="")
					{ 
					    var s = me.allOH[i].openhours[$(this).attr("i")].d.split(":");
					    var startDate = $.datepicker.parseDate("yy-mm-dd", s[0]);
					    var endDate = $.datepicker.parseDate("yy-mm-dd", s[0]);
					    if (s.length == 2)
					        var endDate = $.datepicker.parseDate("yy-mm-dd", s[1]);
					}
                    if (startDate && endDate) {
                        var dateInRange = date >= startDate && date <= endDate;
                        return [true, dateInRange ? "highlight" : ""];
                    }
                    return [true, ""];
                },      
				onSelect: function(d,inst) {
				    $(this).data('datepicker').inline = true;
				    var date = $(this).datepicker("getDate");
				    var i = $(this).parents(".openhoursdiv").attr("i")*1;
				    var o = me.allOH[i].openhours[$(this).attr("i")] || {};
				    if (me.allOH[i].openhours[$(this).attr("i")].d!="")
					{ 
					    var s = me.allOH[i].openhours[$(this).attr("i")].d.split(":");
					    if (s.length == 2)
					    {
					        o.startDate = $.datepicker.parseDate("yy-mm-dd", s[0]);
					        o.endDate = $.datepicker.parseDate("yy-mm-dd", s[1]);;
					    }
					    else
					        o.startDate = $.datepicker.parseDate("yy-mm-dd", s[0]);   
					}    
                    if (!o.startDate || (o.startDate && o.endDate)) {
                        o.startDate = date;
                        o.endDate = null;
                    } else {
                        o.endDate = date;
                        if (o.startDate > o.endDate)
                        {
                            var tmp = new Date(o.startDate);
                            o.startDate = new Date(o.endDate);
                            o.endDate = new Date(tmp);
                        } 
                    }
                    me.allOH[i].openhours[$(this).attr("i")].d = $.datepicker.formatDate("yy-mm-dd", o.startDate) + (o.endDate ? ":" + $.datepicker.formatDate("yy-mm-dd", o.endDate) : "");
					$(this).val(me.rangeFormat(me.allOH[i].openhours[$(this).attr("i")].d,me.dateFormat));
					$.fbuilder.reloadItems({'field':me});
				    $(this).datepicker("show");
                    if (o.startDate && o.endDate)
                        $(this).data('datepicker').inline = false;
         	}});
         	$(".service_openhours").each( function(){
         	    var str = "";
				for (var i=0;i<me.allOH.length;i++)
  	  		        str += '<option  value="'+i+'">'+me.allOH[i].name+'</option>';
  	  		    $(this).html(str); 
  	  		    $(this).val(me.services[$(this).attr("i")*1].ohindex);
  	  		    if (me.allOH.length>1)
  	  		        $(this).parent().css("display","block");
  	  		    else
  	  		        $(this).parent().css("display","none");    
		    });
		},
        showOpenHours:function(openhours,df)
		{
		    var str="", dayNames = $.datepicker.regional[""].dayNames;
		    var me = this;
		    str += '<div class="ahb-fb-oh-header"><span>Day(s)</span><span>From</span><span>To</span><span></span></div>';
		    for (var i=0;i<openhours.length;i++)
		    {
		        var isSpecial = (openhours[i].type=="special" || openhours[i].type=="specialrange");
		        var specialVal = "";
		        if (openhours[i].type=="special" && openhours[i].d) {
		            try { specialVal = $.datepicker.formatDate(df, $.datepicker.parseDate("yy-mm-dd", openhours[i].d)); } catch(err) { specialVal = openhours[i].d; }
		        }
		        var rangeVal = "";
		        if (openhours[i].type=="specialrange" && openhours[i].d) {
		            try { rangeVal = me.rangeFormat(openhours[i].d,df); } catch(err) { rangeVal = openhours[i].d; }
		        }
		        str += '<div class="choicesEdit ahb-fb-oh-row">';
		        str += '<select class="openhours_type" i="'+i+'"><option value="all" '+((openhours[i].type=='all')?"selected":"")+'>All days</option>';
		        for (var d=0;d<7;d++)
		            str += '<option value="d'+d+'" '+((openhours[i].type=="d"+d)?"selected":"")+'>'+dayNames[d]+'</option>';
		        str += '<option value="special" '+((openhours[i].type=='special')?"selected":"")+'>Only ...</option>';
		        str += '<option value="specialrange" '+((openhours[i].type=='specialrange')?"selected":"")+'>From ... to ...</option></select>';
		        str += '<select class="openhours_from" i="'+i+'">';
		        for (var h=0;h<24;h++)
		          for (var m=0;m<60;m=m+5)
		            str += '<option h="'+h+'" m="'+m+'" value="'+((h<10)?"0":"")+h+":"+((m<10)?"0":"")+m+'" '+((openhours[i].h1==h && openhours[i].m1==m)?"selected":"")+'>'+me.formattime(h*60+m)+'</option>';    
		        str += '</select>';
		        str += '<select class="openhours_to" i="'+i+'">';
		        for (var h=0;h<24;h++)
		          for (var m=0;m<60;m=m+5)
		            str += '<option h="'+h+'" m="'+m+'" value="'+((h<10)?"0":"")+h+":"+((m<10)?"0":"")+m+'" '+((openhours[i].h2==h && openhours[i].m2==m)?"selected":"")+'>'+me.formattime(h*60+m)+'</option>'; 
		        str += '<option h="0" m="0" value="00:00">00:00</option>';        
		        str += '</select>';
		        str += '<div class="ahb-fb-oh-actions"><button type="button" class="choice_add ahb-fb-mini-btn" i="'+i+'" title="Add time range"><span class="dashicons dashicons-plus-alt2"></span></button><button type="button" class="choice_remove ahb-fb-mini-btn is-danger" i="'+i+'" title="Remove time range"'+(openhours.length<=1?' disabled':'')+'><span class="dashicons dashicons-trash"></span></button></div>';
		        str += '<div class="specialcover'+(isSpecial?' is-visible':'')+'">';
		        str += '<span class="ahb-fb-special-label">'+(openhours[i].type=="specialrange"?'Date range:':'Specific date:')+'</span>';
		        str += '<input style="display:'+((openhours[i].type=="special")?"block":"none")+'" class="openhours_special" i="'+i+'" type="text" placeholder="Pick a date..." value="'+$.fbuilder.htmlEncode(specialVal)+'"/>';
		        str += '<input style="display:'+((openhours[i].type=="specialrange")?"block":"none")+'" class="openhours_specialrange" i="'+i+'" type="text" placeholder="Pick start &amp; end dates..." value="'+$.fbuilder.htmlEncode(rangeVal)+'"/>';
		        str += '</div></div>';
		    }
		    return str;
		},	
		showSlots:function()
		{		
		    function isOpen(h,m,s)
		    {                
		    	for (var i=0;i<s.length;i++)
		          if ((h*60+m>=s[i].h1*60+s[i].m1) && (h*60+m<=s[i].h2*60+s[i].m2))
		              return "sopen";
		        return "";        
		    }			    
		    var slots = '';
		    for (var i=0;i<24;i++)
		    {
		        slots += '<div><div>'+i+'</div>';
		        for (var j=0;j<60;j=j+5)
		            slots += '<div id="d'+i+'-'+j+'" class="slot '+isOpen(i,j,this.slots)+'" ></div>';
		        slots += '</div>';
		    }
		    return slots+this.slots.length;
		},	
		editItemEvents:function()
		{
            var me = this;
            me.showopenhourAll();				    		
			var evt = [
			    {s:"#sDateFormat",e:"change", l:"dateFormat"},
				{s:"#sNumberOfMonths",e:"change", l:"numberOfMonths"},
				{s:"#sMaxNumberOfApp",e:"change", l:"maxNumberOfApp"},
				
				{s:"#sFirstDay",e:"change", l:"firstDay"},
				{s:"#sMilitaryTime",e:"change", l:"militaryTime"},
				
				{s:"#sMinDate",e:"change", l:"minDate"},
				{s:"#sMaxDate",e:"change", l:"maxDate"},
				{s:"#sInvalidDates",e:"keyup", l:"invalidDates"},
				{s:"#sDefaultDate",e:"change", l:"defaultDate"},
				{s:"#sDropdownRange",e:"keyup", l:"dropdownRange"},
				{s:"#sShowTotalCostFormat",e:"keyup", l:"showTotalCostFormat"},
				{s:"#sQuantityMin",e:"change", l:"quantityMin"},
				{s:"#sEmptySelectCheckbox",e:"click", l:"emptySelectCheckbox", f:function(el){
					var v = el.is(':checked'); 
					$("#sEmptySelectDiv")[( v ) ? 'show' : 'hide']();
					return v;
					}
				},
				{s:"#sBSlotsCheckbox",e:"click", l:"bSlotsCheckbox", f:function(el){
					var v = el.is(':checked'); 
					$("#sBSlotsDiv")[( v ) ? 'hide' : 'show']();
					return v;
					}
				},
				{s:"#sEmptySelect",e:"keyup", l:"emptySelect"},
				{s:"#sBSlots",e:"change", l:"bSlots"},							
				{s:"#sShowEndTime",e:"click", l:"showEndTime", f:function(el){
					return el.is(':checked');
					}
				},							
				{s:"#sShowQuantity",e:"click", l:"showQuantity", f:function(el){
					var v = el.is(':checked'); 
					$("#divQuantityMin")[( v ) ? 'show' : 'hide']();
					return v;
					}
				},
				{s:"#sUsedSlotsCheckbox",e:"click", l:"usedSlotsCheckbox", f:function(el){
					return el.is(':checked');
					}
				},				
				{s:"#sAvoidOverlaping",e:"click", l:"avoidOverlaping", f:function(el){
					return el.is(':checked');
					}
				},
				{s:"#sShowTotalCost",e:"click", l:"showTotalCost", f:function(el){
					var v = el.is(':checked'); 
					$("#divTotalCostFormat")[( v ) ? 'show' : 'hide']();
					return v;
					}
				},
				{s:"#sShowDropdown",e:"click", l:"showDropdown", f:function(el){
					var v = el.is(':checked'); 
					$("#divdropdownRange")[( v ) ? 'show' : 'hide']();
					return v;
					}
				}
			];
			$(".working_dates input").bind("change", {obj: this}, function(e) {
			  var checked = $(this).is(':checked');
			  $(this).closest('.ahb-fb-day-pill').toggleClass('is-active', checked);
			  e.data.obj.working_dates[$(this).val()] = checked;
			  $.fbuilder.reloadItems({'field':e.data.obj});
		    });
			$(".ahb-fb-add-service").bind("click", {obj: this}, function(e) {
			    e.data.obj.autonum++;
				e.data.obj.services.push({name:"Sample Service",price:24.99,capacity:1,duration:60,pb:0,pa:0,ohindex:0,idx:e.data.obj.autonum});
				$.fbuilder.editItem(e.data.obj.index);
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
			$(".service_name").bind("keyup", {obj: this}, function(e) 
			{
				e.data.obj.services[$(this).attr("i")].name= $(this).val();
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
		    $(".service_price").bind("keyup", {obj: this}, function(e) 
			{
				e.data.obj.services[$(this).attr("i")].price= Number($(this).val().replace(/[^0-9\.]+/g,""));
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
		    $(".service_capacity").bind("keyup", {obj: this}, function(e) 
			{
				e.data.obj.services[$(this).attr("i")].capacity= $(this).val();
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
			$(".service_duration").bind("change", {obj: this}, function(e) 
			{
				e.data.obj.services[$(this).attr("i")].duration= $(this).val();
				$.fbuilder.reloadItems({'field':e.data.obj});
			});						
			$(".service_paddingbefore").bind("change", {obj: this}, function(e) 
			{
				e.data.obj.services[$(this).attr("i")].pb = parseInt($(this).val());
				$.fbuilder.reloadItems({'field':e.data.obj});
			});						
			$(".service_paddingafter").bind("change", {obj: this}, function(e) 
			{
				e.data.obj.services[$(this).attr("i")].pa = parseInt($(this).val());
				$.fbuilder.reloadItems({'field':e.data.obj});
			});						
			$(document).off("change", ".service_openhours").on("change", ".service_openhours", {obj: this}, function(e)
			{
			    e.data.obj.services[$(this).attr("i")].ohindex = parseInt($(this).val());
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
		    $(".services .choice_up").bind("click", {obj: this}, function(e) 
			{
				var i = $(this).attr("i")*1;
				if (i!=0)
				    e.data.obj.services.splice(i-1, 0, e.data.obj.services.splice(i, 1)[0]);
				$.fbuilder.editItem(e.data.obj.index);
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
		    $(".services .choice_down").bind("click", {obj: this}, function(e) 
			{
				var i = $(this).attr("i")*1;
				var n = $(this).attr("n")*1;
				if (i!=n)
				    e.data.obj.services.splice(i, 0, e.data.obj.services.splice(i+1, 1)[0]);
				$.fbuilder.editItem(e.data.obj.index);
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
		    $(".services .choice_add").bind("click", {obj: this}, function(e) 
			{
			    e.data.obj.autonum++;
				e.data.obj.services.splice($(this).attr("i")*1+1,0,{name:"Sample Service",price:24.99,capacity:1,duration:60,pb:0,pa:0,ohindex:0,idx:e.data.obj.autonum});
				$.fbuilder.editItem(e.data.obj.index);
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
			$(".services .choice_remove").bind("click", {obj: this}, function(e) 
			{
				if (e.data.obj.services.length>1)
					e.data.obj.services.splice( $(this).attr("i")*1, 1 )							
				$.fbuilder.editItem(e.data.obj.index);
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
			$(".openhours").off("change", ".openhours_type").on("change", ".openhours_type", {obj: this}, function(e)
			{
			    var i = $(this).parents(".openhoursdiv").attr("i")*1;
			    var val = $(this).val();
				e.data.obj.allOH[i].openhours[$(this).attr("i")].type = val;
				var $row = $(this).closest(".choicesEdit");
				var $cover = $row.find(".specialcover");
				$row.find(".openhours_special").css("display","none");
				$row.find(".openhours_specialrange").css("display","none");
				if (val=="special")
				{
				    $cover.addClass("is-visible").find(".ahb-fb-special-label").text("Specific date:");
				    $row.find(".openhours_special").css("display","block");
				}
				else if (val=="specialrange")
				{
				    $cover.addClass("is-visible").find(".ahb-fb-special-label").text("Date range:");
					$row.find(".openhours_specialrange").css("display","block");
				}
				else
				{
				    $cover.removeClass("is-visible");
				}
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
			$(".openhours").off("change", ".openhours_from").on("change", ".openhours_from", {obj: this}, function(e)
			{
			    var i = $(this).parents(".openhoursdiv").attr("i")*1;
			    e.data.obj.allOH[i].openhours[$(this).attr("i")].h1= $(this).find(":selected").attr("h");
				e.data.obj.allOH[i].openhours[$(this).attr("i")].m1= $(this).find(":selected").attr("m");						
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
			$(".openhours").off("change", ".openhours_to").on("change", ".openhours_to", {obj: this}, function(e)
			{
			    var i = $(this).parents(".openhoursdiv").attr("i")*1;
			    e.data.obj.allOH[i].openhours[$(this).attr("i")].h2= $(this).find(":selected").attr("h");
				e.data.obj.allOH[i].openhours[$(this).attr("i")].m2= $(this).find(":selected").attr("m");
				$.fbuilder.reloadItems({'field':e.data.obj});
			}); 
		    $(".openhours").off("click", ".choice_add").on("click", ".choice_add", {obj: this}, function(e)
			{
			    var i = $(this).parents(".openhoursdiv").attr("i")*1;
			    e.data.obj.allOH[i].openhours.splice($(this).attr("i")*1+1,0,{type:"all",d:"",h1:8,m1:0,h2:17,m2:0});    
				e.data.obj.allOH[i].openhours = me.msort(e.data.obj.allOH[i].openhours);
				$.fbuilder.editItem(e.data.obj.index);
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
			$(".openhours").off("click", ".choice_remove").on("click", ".choice_remove", {obj: this}, function(e) 
			{
			    var i = $(this).parents(".openhoursdiv").attr("i")*1;
			    if (e.data.obj.allOH[i].openhours.length>1)
				    e.data.obj.allOH[i].openhours.splice( $(this).attr("i")*1, 1 );								
				$.fbuilder.editItem(e.data.obj.index);
				$.fbuilder.reloadItems({'field':e.data.obj});
			});
			$(".openhours").off("click", "input.addOpenHours").on("click", "input.addOpenHours", {obj: this}, function(e) {
                e.data.obj.allOH[e.data.obj.allOH.length] = {name:"Special",openhours:new Array({type:"all",d:"",h1:8,m1:0,h2:17,m2:0})};
                me.showopenhourAll();
                $.fbuilder.reloadItems({'field':e.data.obj});
            });
            $(".openhours").off("click", "input.deleteopenhours").on("click", "input.deleteopenhours", {obj: this}, function(e) {
                var ind = $(this).attr("i")*1;
                for (var i=0;i<e.data.obj.services.length;i++)
                    if (e.data.obj.services[i].ohindex > ind)
                        e.data.obj.services[i].ohindex--;
                    else if (e.data.obj.services[i].ohindex == ind)
                        e.data.obj.services[i].ohindex = 0;            
  	            e.data.obj.allOH.splice(ind, 1 ); 
  	  	        me.showopenhourAll();
  	  	        $.fbuilder.reloadItems({'field':e.data.obj});
  	        });
  	        $(".openhours").off("keyup", "input.nameopenhours").on("keyup", "input.nameopenhours", {obj: this}, function(e) {		        
  	  	        e.data.obj.allOH[$(this).attr("i")*1].name = $(this).val();
  	  	        $.fbuilder.reloadItems({'field':e.data.obj});
  	        });
			// Normalize & chronologically sort existing invalid dates on open
			if (me.invalidDates) {
				var sortedInit = me.parseInvalidDatesList(me.invalidDates);
				var joinedInit = sortedInit.join(", ");
				if (joinedInit !== me.invalidDates) {
					me.invalidDates = joinedInit;
					$("#sInvalidDates").val(joinedInit);
				}
			}
			me.invalidDatesExpanded = false;
			me.renderInvalidDateChips();

			$("#sInvalidDates").off("input.ahbInv keyup.ahbInv change.ahbInv").on("input.ahbInv keyup.ahbInv change.ahbInv", function() {
				me.invalidDates = $(this).val();
				me.renderInvalidDateChips();
			});

			$(".ahb-fb-date-helper-btn").off("click.ahbDateHelper").on("click.ahbDateHelper", function(e) {
				e.preventDefault();
				e.stopPropagation();
				var targetId = $(this).attr("data-target");
				me.openDateRuleModal(targetId);
			});

			$(".ahb-fb-pick-invalid-btn").off("click.ahbInvModal").on("click.ahbInvModal", function(e) {
				e.preventDefault();
				e.stopPropagation();
				me.openInvalidDatesModal();
			});

			// Easy Total Cost currency & style controls
			me.initTotalCostHelper();

			// Collapsible Advanced section toggle (Field Tag, Short Label, Additional CSS Class)
			$(".ahb-fb-adv-toggle").off("click.ahbAdv").on("click.ahbAdv", function(e) {
				e.preventDefault();
				var $card = $(this).closest(".ahb-fb-advanced-card");
				var isOpen = $card.toggleClass("is-open").hasClass("is-open");
				$(this).attr("aria-expanded", isOpen ? "true" : "false");
			});

			$.fbuilder.controls[ 'ffields' ].prototype.editItemEvents.call(this, evt);
		},
		getActiveDateFormat: function()
		{
			if ($("#date_format").length > 0 && $("#date_format").val())
				return $("#date_format").val();
			return this.dateFormat || "mm/dd/yy";
		},
		getInvalidEntryTimestamp: function(entryStr)
		{
			var firstPart = $.trim(String(entryStr || "").split("-")[0]);
			try {
				var d = $.datepicker.parseDate("mm/dd/yy", firstPart);
				if (d) return new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
			} catch (e) {}
			return Number.MAX_SAFE_INTEGER;
		},
		sortInvalidDatesList: function(listArr)
		{
			var me = this;
			var seen = {};
			var unique = [];
			for (var i = 0; i < listArr.length; i++)
			{
				var clean = $.trim(String(listArr[i] || ""));
				if (clean !== "" && !seen[clean])
				{
					seen[clean] = true;
					unique.push(clean);
				}
			}
			unique.sort(function(a, b) {
				var ta = me.getInvalidEntryTimestamp(a);
				var tb = me.getInvalidEntryTimestamp(b);
				if (ta !== tb) return ta - tb;
				return a.localeCompare(b);
			});
			return unique;
		},
		parseInvalidDatesList: function(rawStr)
		{
			var out = [];
			var parts = String(rawStr || "").split(",");
			for (var i = 0; i < parts.length; i++)
			{
				var item = $.trim(parts[i]);
				if (item !== "") out.push(item);
			}
			return this.sortInvalidDatesList(out);
		},
		setInvalidDatesList: function(listArr)
		{
			var sorted = this.sortInvalidDatesList(listArr);
			var val = sorted.join(", ");
			this.invalidDates = val;
			$("#sInvalidDates").val(val).trigger("change");
			this.renderInvalidDateChips();
			$.fbuilder.reloadItems({'field': this});
		},
		renderInvalidDateChips: function()
		{
			var me = this;
			var $wrap = $("#ahb_fb_invalid_chips");
			if (!$wrap.length) return;
			var entries = me.parseInvalidDatesList(me.invalidDates);
			$wrap.empty();

			if (entries.length === 0)
			{
				$wrap.removeClass("is-expanded").html('<div class="ahb-fb-invalid-empty">No blocked dates selected. Click <strong>Pick Dates</strong> to block holidays or unavailable days.</div>');
				return;
			}

			// Show up to 16 chips (~4 rows) when collapsed so the list never exceeds 5 rows
			var MAX_VISIBLE = 16;
			var expanded = !!me.invalidDatesExpanded;
			var hasOverflow = (entries.length > MAX_VISIBLE);
			var visibleCount = (hasOverflow && !expanded) ? MAX_VISIBLE : entries.length;

			$wrap.toggleClass("is-expanded", hasOverflow && expanded);

			for (var i = 0; i < visibleCount; i++)
			{
				(function(entryText, idx) {
					var $chip = $('<span class="ahb-fb-date-chip"></span>').text(entryText);
					var $rm = $('<button type="button" aria-label="Remove">&times;</button>').on("click", function(evt) {
						evt.preventDefault();
						evt.stopPropagation();
						var cur = me.parseInvalidDatesList(me.invalidDates);
						cur.splice(idx, 1);
						me.setInvalidDatesList(cur);
					});
					$chip.append($rm);
					$wrap.append($chip);
				})(entries[i], i);
			}

			if (hasOverflow)
			{
				var hiddenCount = entries.length - MAX_VISIBLE;
				var $toggle = $('<button type="button" class="ahb-fb-chips-more-btn"></button>')
					.text(expanded ? 'Show fewer \u25b4' : ('+' + hiddenCount + ' more \u25be'))
					.on("click", function(evt) {
						evt.preventDefault();
						evt.stopPropagation();
						me.invalidDatesExpanded = !me.invalidDatesExpanded;
						me.renderInvalidDateChips();
					});
				$wrap.append($toggle);
			}
		},
		initTotalCostHelper: function()
		{
			var me = this;
			var $fmtInput = $("#sShowTotalCostFormat");
			var $symSel   = $("#ahb_fb_cost_currency");
			var $symCust  = $("#ahb_fb_cost_currency_custom");
			var $posSel   = $("#ahb_fb_cost_position");
			var $custWrap = $("#ahb_fb_cost_custom_wrap");
			var $preview  = $("#ahb_fb_cost_preview");
			if (!$fmtInput.length || !$symSel.length) return;

			var knownSymbols = ["$", "€", "£", "¥", "₹", "CHF", "kr", "R$"];
			var rawFmt = String(me.showTotalCostFormat || "$ {0}");

			function parseFormat(fmt) {
				var mBeforeSpace = fmt.match(/^([^\{\}\s]+)\s+\{0\}$/);
				if (mBeforeSpace) return { mode: "before_space", sym: mBeforeSpace[1] };
				var mBeforeTight = fmt.match(/^([^\{\}\s]+)\{0\}$/);
				if (mBeforeTight) return { mode: "before_tight", sym: mBeforeTight[1] };
				var mAfterSpace = fmt.match(/^\{0\}\s+([^\{\}\s]+)$/);
				if (mAfterSpace) return { mode: "after_space", sym: mAfterSpace[1] };
				return { mode: "custom", sym: "$" };
			}

			var parsed = parseFormat(rawFmt);
			if ($.inArray(parsed.sym, knownSymbols) !== -1) {
				$symSel.val(parsed.sym);
				$symCust.val(parsed.sym).hide();
			} else {
				$symSel.val("__custom__");
				$symCust.val(parsed.sym).show();
			}
			$posSel.val(parsed.mode);
			$custWrap.toggle(parsed.mode === "custom");

			function updatePreview(fmtStr) {
				$preview.text(fmtStr.replace("{0}", "24.99"));
			}
			updatePreview(rawFmt);

			function syncFromHelper() {
				var mode = $posSel.val();
				var symChoice = $symSel.val();
				var sym = (symChoice === "__custom__") ? ($.trim($symCust.val()) || "$") : symChoice;
				$symCust.toggle(symChoice === "__custom__");
				$custWrap.toggle(mode === "custom");

				var nextFmt = rawFmt;
				if (mode === "before_space") nextFmt = sym + " {0}";
				else if (mode === "before_tight") nextFmt = sym + "{0}";
				else if (mode === "after_space") nextFmt = "{0} " + sym;
				else nextFmt = $fmtInput.val() || (sym + " {0}");

				$fmtInput.val(nextFmt);
				me.showTotalCostFormat = nextFmt;
				updatePreview(nextFmt);
				$.fbuilder.reloadItems({'field': me});
			}

			$symSel.off("change.ahbCost").on("change.ahbCost", syncFromHelper);
			$symCust.off("keyup.ahbCost change.ahbCost").on("keyup.ahbCost change.ahbCost", syncFromHelper);
			$posSel.off("change.ahbCost").on("change.ahbCost", syncFromHelper);
			$fmtInput.off("keyup.ahbCost change.ahbCost").on("keyup.ahbCost change.ahbCost", function() {
				updatePreview($(this).val());
			});
		},
		openDateRuleModal: function(targetId)
		{
			var me = this;
			var df = me.getActiveDateFormat();
			var configs = {
				"sMinDate": {
					title: "Configure Min Date (Lead Time)",
					prop: "minDate",
					allowHours: true,
					subtitle: "Choose how soon customers are allowed to book from now, or pick a fixed earliest date.",
					presets: [
						{ label: "No limit", val: "", desc: "Allow past & future dates" },
						{ label: "Current date & time", val: "0", desc: "0 (Now)" },
						{ label: "+2 hours", val: "+2h", desc: "2h notice" },
						{ label: "+4 hours", val: "+4h", desc: "4h notice" },
						{ label: "+12 hours", val: "+12h", desc: "12h notice" },
						{ label: "+24 hours", val: "+24h", desc: "24h notice" },
						{ label: "Tomorrow", val: "+1d", desc: "+1d (Next day)" },
						{ label: "+2 days", val: "+2d", desc: "2 days ahead" },
						{ label: "+1 week", val: "+1w", desc: "7 days ahead" }
					],
					docUrl: "https://apphourbooking.dwbooster.com/blog/2021/05/12/minimum-available-time/"
				},
				"sMaxDate": {
					title: "Configure Max Date (Booking Window)",
					prop: "maxDate",
					allowHours: false,
					subtitle: "Limit how far into the future customers can book, or select a fixed cutoff date.",
					presets: [
						{ label: "No limit", val: "", desc: "Open indefinitely" },
						{ label: "+1 week", val: "+1w", desc: "7 days ahead" },
						{ label: "+2 weeks", val: "+2w", desc: "14 days ahead" },
						{ label: "+1 month", val: "+1m", desc: "1 month ahead" },
						{ label: "+2 months", val: "+2m", desc: "2 months ahead" },
						{ label: "+3 months", val: "+3m", desc: "3 months ahead" },
						{ label: "+6 months", val: "+6m", desc: "6 months ahead" },
						{ label: "+1 year", val: "+1y", desc: "12 months ahead" }
					],
					docUrl: ""
				},
				"sDefaultDate": {
					title: "Configure Default Date",
					prop: "defaultDate",
					allowHours: false,
					subtitle: "Set which date is highlighted first when the booking calendar loads.",
					presets: [
						{ label: "Today (default)", val: "", desc: "Current date" },
						{ label: "Tomorrow", val: "+1d", desc: "+1d" },
						{ label: "+3 days", val: "+3d", desc: "3 days ahead" },
						{ label: "+1 week", val: "+1w", desc: "1 week ahead" },
						{ label: "+2 weeks", val: "+2w", desc: "2 weeks ahead" },
						{ label: "+1 month", val: "+1m", desc: "1 month ahead" }
					],
					docUrl: ""
				}
			};

			var cfg = configs[targetId];
			if (!cfg) return;

			$("#ahb-fb-date-rule-backdrop, #ahb-fb-date-rule-modal").remove();
			var currentVal = $.trim($("#" + targetId).val() || "");

			var presetsHtml = '';
			for (var i = 0; i < cfg.presets.length; i++)
			{
				var p = cfg.presets[i];
				var isAct = (currentVal === p.val);
				presetsHtml += '<button type="button" class="ahb-fb-preset-btn'+(isAct?' is-active':'')+'" data-val="'+$.fbuilder.htmlEncode(p.val)+'">' +
					'<span class="ahb-fb-preset-label">'+$.fbuilder.htmlEncode(p.label)+'</span>' +
					'<span class="ahb-fb-preset-code">'+$.fbuilder.htmlEncode(p.val === "" ? "(empty)" : p.val)+'</span>' +
				'</button>';
			}

			var unitOptions = (cfg.allowHours ? '<option value="h">Hour(s)</option>' : '') +
				'<option value="d" selected>Day(s)</option>' +
				'<option value="w">Week(s)</option>' +
				'<option value="m">Month(s)</option>' +
				'<option value="y">Year(s)</option>';

			var docFooter = cfg.docUrl
				? '<a class="ahb-fb-modal-doc-link" href="'+cfg.docUrl+'" target="_blank" rel="noopener noreferrer">Advanced cutoff rules &amp; examples &rarr;</a>'
				: '<span></span>';

			var modalHtml =
				'<div id="ahb-fb-date-rule-backdrop" class="ahb-fb-modal-backdrop"></div>' +
				'<div id="ahb-fb-date-rule-modal" class="ahb-fb-modal" role="dialog" aria-modal="true">' +
					'<div class="ahb-fb-modal-head">' +
						'<div><h3>'+cfg.title+'</h3><p>'+cfg.subtitle+'</p></div>' +
						'<button type="button" class="ahb-fb-modal-close" aria-label="Close">&times;</button>' +
					'</div>' +
					'<div class="ahb-fb-modal-body">' +
						'<div class="ahb-fb-modal-section">' +
							'<div class="ahb-fb-modal-section-title">Quick Presets</div>' +
							'<div class="ahb-fb-preset-grid">'+presetsHtml+'</div>' +
						'</div>' +
						'<div class="ahb-fb-modal-section">' +
							'<div class="ahb-fb-modal-section-title">Custom Relative Offset</div>' +
							'<div class="ahb-fb-offset-row">' +
								'<select id="ahb_fb_off_sign"><option value="+" selected>+ (Future)</option><option value="-">- (Past)</option></select>' +
								'<input type="number" id="ahb_fb_off_num" min="0" value="2" />' +
								'<select id="ahb_fb_off_unit">'+unitOptions+'</select>' +
								'<button type="button" class="button button-primary" id="ahb_fb_off_apply">Apply</button>' +
							'</div>' +
						'</div>' +
						'<div class="ahb-fb-modal-section">' +
							'<div class="ahb-fb-modal-section-title">Or Pick a Fixed Date <span class="ahb-fb-fmt-tag">Format: '+$.fbuilder.htmlEncode(df)+'</span></div>' +
							'<div id="ahb_fb_fixed_datepicker" class="ahb-fb-inline-dp"></div>' +
						'</div>' +
					'</div>' +
					'<div class="ahb-fb-modal-foot">' +
						docFooter +
						'<button type="button" class="button ahb-fb-modal-close">Close</button>' +
					'</div>' +
				'</div>';

			$("body").append(modalHtml);

			function closeModal() {
				$("#ahb-fb-date-rule-backdrop, #ahb-fb-date-rule-modal").remove();
				$(document).off("keydown.ahbDateRule");
			}

			function applyValue(newVal) {
				me[cfg.prop] = newVal;
				$("#" + targetId).val(newVal).trigger("change");
				$.fbuilder.reloadItems({'field': me});
				closeModal();
			}

			$("#ahb-fb-date-rule-backdrop, #ahb-fb-date-rule-modal .ahb-fb-modal-close").on("click", closeModal);
			$(document).on("keydown.ahbDateRule", function(e) {
				if (e.key === "Escape") closeModal();
			});

			$("#ahb-fb-date-rule-modal .ahb-fb-preset-btn").on("click", function() {
				applyValue($(this).attr("data-val"));
			});

			$("#ahb_fb_off_apply").on("click", function() {
				var sign = $("#ahb_fb_off_sign").val() || "+";
				var num  = parseInt($("#ahb_fb_off_num").val(), 10);
				var unit = $("#ahb_fb_off_unit").val() || "d";
				if (isNaN(num) || num < 0) num = 0;
				var result = (num === 0) ? "0" : (sign + num + unit);
				applyValue(result);
			});

			var initFixedDate = null;
			if (currentVal && !/^[+-]?\d/.test(currentVal)) {
				try { initFixedDate = $.datepicker.parseDate(df, currentVal); } catch(e) { initFixedDate = null; }
			}

			$("#ahb_fb_fixed_datepicker").datepicker({
				dateFormat: df,
				defaultDate: initFixedDate,
				changeMonth: true,
				changeYear: true,
				onSelect: function(dateText) {
					applyValue(dateText);
				}
			});
			if (initFixedDate) {
				$("#ahb_fb_fixed_datepicker").datepicker("setDate", initFixedDate);
			}
		},
		openInvalidDatesModal: function()
		{
			var me = this;
			$("#ahb-fb-invalid-backdrop, #ahb-fb-invalid-modal").remove();

			var mode = "single";
			var rangeStart = null;

			function parseDateMDY(str) {
				try { return $.datepicker.parseDate("mm/dd/yy", $.trim(str)); } catch(e) { return null; }
			}

			function formatMDY(dObj) {
				return $.datepicker.formatDate("mm/dd/yy", dObj);
			}

			function isDateBlocked(dObj) {
				var t = new Date(dObj.getFullYear(), dObj.getMonth(), dObj.getDate()).getTime();
				var entries = me.parseInvalidDatesList(me.invalidDates);
				for (var i = 0; i < entries.length; i++)
				{
					var parts = entries[i].split("-");
					if (parts.length === 2)
					{
						var d1 = parseDateMDY(parts[0]);
						var d2 = parseDateMDY(parts[1]);
						if (d1 && d2)
						{
							var t1 = new Date(d1.getFullYear(), d1.getMonth(), d1.getDate()).getTime();
							var t2 = new Date(d2.getFullYear(), d2.getMonth(), d2.getDate()).getTime();
							if (t >= Math.min(t1, t2) && t <= Math.max(t1, t2)) return true;
						}
					}
					else
					{
						var ds = parseDateMDY(entries[i]);
						if (ds)
						{
							var ts = new Date(ds.getFullYear(), ds.getMonth(), ds.getDate()).getTime();
							if (t === ts) return true;
						}
					}
				}
				return false;
			}

			var modalHtml =
				'<div id="ahb-fb-invalid-backdrop" class="ahb-fb-modal-backdrop"></div>' +
				'<div id="ahb-fb-invalid-modal" class="ahb-fb-modal" role="dialog" aria-modal="true">' +
					'<div class="ahb-fb-modal-head">' +
						'<div><h3>Select Invalid / Blocked Dates</h3><p>Dates are automatically formatted as <code>mm/dd/yyyy</code> (or <code>mm/dd/yyyy-mm/dd/yyyy</code> for ranges).</p></div>' +
						'<button type="button" class="ahb-fb-modal-close" aria-label="Close">&times;</button>' +
					'</div>' +
					'<div class="ahb-fb-modal-body">' +
						'<div class="ahb-fb-inv-mode-bar">' +
							'<div class="ahb-fb-mode-switch">' +
								'<button type="button" class="ahb-fb-mode-btn is-active" data-mode="single">Single Dates</button>' +
								'<button type="button" class="ahb-fb-mode-btn" data-mode="range">Date Range</button>' +
							'</div>' +
							'<span id="ahb_fb_inv_hint" class="ahb-fb-inv-hint">Click any date to block or unblock it.</span>' +
						'</div>' +
						'<div id="ahb_fb_invalid_datepicker" class="ahb-fb-inline-dp"></div>' +
						'<div class="ahb-fb-modal-section" style="margin-top:12px;">' +
							'<div class="ahb-fb-modal-section-title" style="display:flex;justify-content:space-between;align-items:center;">' +
								'<span>Blocked Entries (<span id="ahb_fb_inv_count">0</span>)</span>' +
								'<button type="button" class="ahb-fb-clear-link" id="ahb_fb_inv_clear">Clear all</button>' +
							'</div>' +
							'<div id="ahb_fb_inv_modal_chips" class="ahb-fb-date-chips"></div>' +
						'</div>' +
					'</div>' +
					'<div class="ahb-fb-modal-foot">' +
						'<span class="ahb-help-text" style="margin:0;">Changes apply live to the calendar.</span>' +
						'<button type="button" class="button button-primary ahb-fb-modal-close">Done</button>' +
					'</div>' +
				'</div>';

			$("body").append(modalHtml);

			function closeModal() {
				$("#ahb-fb-invalid-backdrop, #ahb-fb-invalid-modal").remove();
				$(document).off("keydown.ahbInvModal");
			}

			function refreshModalChips() {
				var entries = me.parseInvalidDatesList(me.invalidDates);
				$("#ahb_fb_inv_count").text(entries.length);
				var $box = $("#ahb_fb_inv_modal_chips").empty();
				if (entries.length === 0)
				{
					$box.html('<span class="ahb-help-text" style="margin:0;">No blocked dates selected yet.</span>');
				}
				else
				{
					for (var i = 0; i < entries.length; i++)
					{
						(function(entryText, idx) {
							var $chip = $('<span class="ahb-fb-date-chip"></span>').text(entryText);
							var $rm = $('<button type="button" aria-label="Remove">&times;</button>').on("click", function() {
								var cur = me.parseInvalidDatesList(me.invalidDates);
								cur.splice(idx, 1);
								me.setInvalidDatesList(cur);
								refreshModalChips();
								$("#ahb_fb_invalid_datepicker").datepicker("refresh");
							});
							$chip.append($rm);
							$box.append($chip);
						})(entries[i], i);
					}
				}
			}

			$("#ahb-fb-invalid-backdrop, #ahb-fb-invalid-modal .ahb-fb-modal-close").on("click", closeModal);
			$(document).on("keydown.ahbInvModal", function(e) {
				if (e.key === "Escape") closeModal();
			});

			$("#ahb-fb-invalid-modal .ahb-fb-mode-btn").on("click", function() {
				mode = $(this).attr("data-mode");
				rangeStart = null;
				$("#ahb-fb-invalid-modal .ahb-fb-mode-btn").removeClass("is-active");
				$(this).addClass("is-active");
				$("#ahb_fb_inv_hint").text(
					mode === "range"
						? "Click a start date, then click an end date."
						: "Click any date to block or unblock it."
				);
				$("#ahb_fb_invalid_datepicker").datepicker("refresh");
			});

			$("#ahb_fb_inv_clear").on("click", function() {
				rangeStart = null;
				me.setInvalidDatesList([]);
				refreshModalChips();
				$("#ahb_fb_invalid_datepicker").datepicker("refresh");
			});

			$("#ahb_fb_invalid_datepicker").datepicker({
				dateFormat: "mm/dd/yy",
				changeMonth: true,
				changeYear: true,
				beforeShowDay: function(d) {
					var cls = [];
					if (isDateBlocked(d)) cls.push("ahb-fb-dp-blocked");
					if (rangeStart && d.getFullYear() === rangeStart.getFullYear() && d.getMonth() === rangeStart.getMonth() && d.getDate() === rangeStart.getDate()) {
						cls.push("ahb-fb-dp-range-start");
					}
					return [true, cls.join(" ")];
				},
				onSelect: function(dateText) {
					var picked = parseDateMDY(dateText);
					if (!picked) return;
					var cur = me.parseInvalidDatesList(me.invalidDates);
					if (mode === "single")
					{
						var existingIdx = $.inArray(dateText, cur);
						if (existingIdx !== -1)
							cur.splice(existingIdx, 1);
						else
							cur.push(dateText);
						me.setInvalidDatesList(cur);
					}
					else
					{
						if (!rangeStart)
						{
							rangeStart = picked;
							$("#ahb_fb_inv_hint").text("Start: " + formatMDY(rangeStart) + " — now click the end date.");
						}
						else
						{
							var d1 = rangeStart;
							var d2 = picked;
							if (d1 > d2) { var tmp = d1; d1 = d2; d2 = tmp; }
							var rangeStr = (formatMDY(d1) === formatMDY(d2)) ? formatMDY(d1) : (formatMDY(d1) + "-" + formatMDY(d2));
							if ($.inArray(rangeStr, cur) === -1) cur.push(rangeStr);
							rangeStart = null;
							$("#ahb_fb_inv_hint").text("Range added! Click a start date to add another range.");
							me.setInvalidDatesList(cur);
						}
					}
					refreshModalChips();
					setTimeout(function() {
						$("#ahb_fb_invalid_datepicker").datepicker("refresh");
						$("#ahb_fb_invalid_datepicker .ui-state-active").removeClass("ui-state-active");
					}, 10);
				}
			});

			refreshModalChips();
		},		  	    
		formattime:function(t)
		{
		    var me  = this;
		    if (t<0) t+=(24*60);
		    t = t % (24*60);
		    var h = Math.floor(t/60);
		    var m = t%60;
		    var suffix = "";
		    if (me.militaryTime==0)
		    {
		        if (h>12)
		        {
		            h = h-12;
		            suffix = " PM";
		        }
		        else if (h==12)
		            suffix = " PM"; 
		        else
		        {  
		            if (h==0) h=12;
		            suffix = " AM";
		        }    
		    }
			  return (((h<10)?"0":"")+h+":"+(m<10?"0":"")+m)+suffix;									
		},
		after_show:function()
		{ 
		    var me  = this,
				e   = $( '#field' + me.form_identifier + '-' + me.index + ' .fieldCalendar'+me.name ),
				d   = $( '#field' + me.form_identifier + '-' + me.index + ' .fieldCalendarService'+me.name ),
				str = "",
			    op = "";
			if (me.openhours.length>0)/*compatible with old version*/
			{
			    if (!me.openhours[0].name)
			    {
			        var obj = {name:"Default",openhours:me.openhours.slice(0)};
			        me.openhours = new Array();			     
			        me.openhours[0] = obj;			     
			    }
			    me.allOH = new Array();
			    me.allOH = me.openhours.slice(0);
			    me.openhours = new Array();
			}
			for (var i=0; i< me.services.length;i++)
			    me.services[i].ohindex = me.services[i].ohindex || 0;
		  	if (me.autonum==0)
			    for (var i=0; i< me.services.length;i++)
			    {   
			        me.autonum++; 
			        me.services[i].idx = me.autonum; 
			    }
			function onChangeDateOrService(d)
		  	{    
		  	    if (!(!me.emptySelectCheckbox || (me.emptySelectCheckbox && $(".fieldCalendarService"+me.name+" select option:selected").index() > 0 )))
		  	    {
		  	        $( '#field' + me.form_identifier + '-' + me.index + ' .slotsCalendar'+me.name ).html("");
		  	        return;
		  	    }
				function getSlots(arr, duration, bduration, pa, pb)
				{
				    var str = "";
				    var a1 = new Array();
				    var minutesStart = 0;
				    if (me.bSlotsCheckbox)
				        bduration += pa + pb;//
				    for (var i=0;i<arr.length;i++)
				    {
				    	
				    	st = arr[i].h1*60+arr[i].m1*1;
				    	et = arr[i].h2*60+arr[i].m2*1;
				    	st += pb;
				    	if (st >= et)
		  		            et += 24 * 60;
				    	while (st + duration + pa <= et  && st<24 * 60)
				    	{
				    	    if ($.inArray(st ,a1)==-1 )
				    	        if (st>=minutesStart)
				    	            a1[a1.length] = st;
				    	    st += bduration;
				    	}
				    }
				    a1.sort(function (a, b) {return a - b;});
				    for (var i=0;i<a1.length;i++)
				        str+= "<div>"+me.formattime(a1[i])+(me.showEndTime?("-"+me.formattime(a1[i]+duration)):"")+"</div>";
				    return str;	
				}
				var arr = new Array();								
				var day = d;
				var s = $( '#field' + me.form_identifier + '-' + me.index + ' .slotsCalendar'+me.name );
				var ohindex = me.services[me.normalizeSelectIndex($(".fieldCalendarService"+me.name+" select option:selected").index())].ohindex;
				for (var i=0;i<me.allOH[ohindex].openhours.length;i++)
				{
			        if (me.allOH[ohindex].openhours[i].type=="special")
				    {
				    	  arr[me.allOH[ohindex].openhours[i].d] = arr[me.allOH[ohindex].openhours[i].d] || [];
				    	  arr[me.allOH[ohindex].openhours[i].d][arr[me.allOH[ohindex].openhours[i].d].length] = me.allOH[ohindex].openhours[i];
				    }
				    else if (me.allOH[ohindex].openhours[i].type=="specialrange")
				    {
				        if (me.allOH[ohindex].openhours[i].d != "")
				        {
				            var str = me.allOH[ohindex].openhours[i].d.split(":");
			                if (str.length == 2)
			                {
			                    fromD = $.datepicker.parseDate("yy-mm-dd", str[0]);
			                    toD = $.datepicker.parseDate("yy-mm-dd", str[1]);
			                    fromD.setDate( fromD.getDate() + 1 );
				                while( fromD <= toD )
				  	  	        {
				  	  	            var st = $.datepicker.formatDate("yy-mm-dd",fromD);
				  	  	            arr[st] = arr[st] || [];
				    	            arr[st][arr[st].length] = me.allOH[ohindex].openhours[i];
				  	  	            fromD.setDate( fromD.getDate() + 1 );
				  	  	        }	  
				  	  	    }	  
				    	    arr[str[0]] = arr[str[0]] || [];
				    	    arr[str[0]][arr[str[0]].length] = me.allOH[ohindex].openhours[i];
				    	}
				    }
				    else
				    {
				        arr[me.allOH[ohindex].openhours[i].type] = arr[me.allOH[ohindex].openhours[i].type] || [];
				        arr[me.allOH[ohindex].openhours[i].type][arr[me.allOH[ohindex].openhours[i].type].length] = me.allOH[ohindex].openhours[i];	
				    }        
				}
				var duration = $(".fieldCalendarService"+me.name+" select option:selected").val()*1;
				var bduration = duration;
				if (!me.bSlotsCheckbox)
				    bduration = me.bSlots*1;
				var st, et, str = "", ind = me.normalizeSelectIndex($(".fieldCalendarService"+me.name+" select option:selected").index());
				var pa = me.services[ind].pa * 1 || 0;								
				var pb = me.services[ind].pb * 1 || 0;
				if (arr[d])
				    str = getSlots(arr[d],duration,bduration,pa,pb);
				else if (arr["d"+$.datepicker.parseDate('yy-mm-dd', d).getDay()])
					  str = getSlots(arr["d"+$.datepicker.parseDate('yy-mm-dd', d).getDay()],duration,bduration,pa,pb);
				else if (arr["all"])
					  str = getSlots(arr["all"],duration,bduration,pa,pb);	  
				s.html("<div class=\"slots\">"+$.datepicker.formatDate(me.dateFormat, $.datepicker.parseDate("yy-mm-dd", d))+"<br />"+str+"</div>");
		  	}
		  					
			for (var i=0;i<me.services.length;i++)
			    str += '<option value="'+me.services[i].duration+'">'+me.services[i].name+'</option>';
			if (me.emptySelectCheckbox) 
			    str = '<option value="">'+ me.emptySelect +'</option>'+ str ;
			    
			d.html('<select>'+str+'</select>');
			if (me.emptySelectCheckbox)
		  	    d.find("select").prop('selectedIndex', 1);
			$(".fieldCalendarService"+me.name+" select").bind("change", function() 
			{
				if (e.datepicker("getDate"))
				    onChangeDateOrService($.datepicker.formatDate('yy-mm-dd', e.datepicker("getDate")))
			});
			this.tmpinvalidDates = this.invalidDates;
			this.tmpinvalidDates = this.tmpinvalidDates.replace( /\s+/g, '' );
			if( !/^\s*$/.test( this.tmpinvalidDates ) )
			{
				  var	dateRegExp = new RegExp( /^\d{1,2}\/\d{1,2}\/\d{4}$/ ),
				      counter = 0,
				      dates = this.tmpinvalidDates.split( ',' );
				  this.tmpinvalidDates = [];
				  for( var i = 0, h = dates.length; i < h; i++ )
				  {
				  	  var range = dates[ i ].split( '-' );
            
				  	  if( range.length == 2 && range[0].match( dateRegExp ) != null && range[1].match( dateRegExp ) != null )
				  	  {
				  	  	  var fromD = new Date( range[ 0 ] ),
				  	  	  	  toD = new Date( range[ 1 ] );
				  	  	  while( fromD <= toD )
				  	  	  {
				  	  	  	  this.tmpinvalidDates[ counter ] = fromD;
				  	  	  	  var tmp = new Date( fromD.valueOf() );
				  	  	  	  tmp.setDate( tmp.getDate() + 1 );
				  	  	  	  fromD = tmp;
				  	  	  	  counter++;
				  	  	  }
				  	  }
				  	  else
				  	  {
				  	  	  for( var j = 0, k = range.length; j < k; j++ )
				  	  	  {
				  	  	  	  if( range[ j ].match( dateRegExp ) != null )
				  	  	  	  {
				  	  	  	  	  this.tmpinvalidDates[ counter ] = new Date( range[ j ] );
				  	  	  	  	  counter++;
				  	  	  	  }
				  	  	  }
				  	  }
				  }
			}
		
		    me.special_days = new Array();
		    if (!me.emptySelectCheckbox || (me.emptySelectCheckbox && $(".fieldCalendarService"+me.name+" select option:selected").index() > 0 ))
		    {
		        var ohindex = me.services[me.normalizeSelectIndex($(".fieldCalendarService"+me.name+" select option:selected").index())].ohindex;		    
		        for (var i=0;i<me.allOH[ohindex].openhours.length;i++)
		            if (me.allOH[ohindex].openhours[i].type=="special")
		                me.special_days[me.special_days.length] = me.allOH[ohindex].openhours[i].d;
		            else if (me.allOH[ohindex].openhours[i].type=="specialrange")
		            {    
		                if (me.allOH[ohindex].openhours[i].d != "")
				        {
				            var str = me.allOH[ohindex].openhours[i].d.split(":");
			                if (str.length == 2)
			                {
			                    fromD = $.datepicker.parseDate("yy-mm-dd", str[0]);
			                    toD = $.datepicker.parseDate("yy-mm-dd", str[1]);
			                    fromD.setDate( fromD.getDate() + 1 );
				                while( fromD <= toD )
				  	  	        {
				  	  	            var st = $.datepicker.formatDate("yy-mm-dd",fromD);
				  	  	        	me.special_days[me.special_days.length] = st;
				  	  	        	fromD.setDate( fromD.getDate() + 1 );
				  	  	        }	  
				  	  	    }	  
				    	    me.special_days[me.special_days.length] = str[0];
				    	} 
		            }     	  
		    }
		    if ($("#date_format").length>0)
		        me.dateFormat = $("#date_format").val();
		     
		  	var hrs = 0;
		  	me.minDateTmp = me.minDate;
		  	if (me.minDate!=="")
		    {
		        if (me.minDate.indexOf("h")!= -1)
		        {		            
		            if (me.minDate.indexOf(" ")!= -1)
		            {
		                var a = me.minDate.split(" ");
		                var find = false;
		                for (var i=0;(i<a.length && !find);i++)
		                {
		                    if (a[i].indexOf("h")!= -1)
		                    {
		                        find = true;
		                        hrs = parseInt(a[i].replace("h",""));
		                        me.minDateTmp = me.minDate.replace(a[i],"");
		                    }
		                }
		            }
		            else
		            {
		                hrs = parseInt(me.minDate.replace("h",""));
		                me.minDateTmp = 0;
		            }
		        }
		    }
		    e.datepicker({numberOfMonths:parseInt(me.numberOfMonths),
		    	firstDay:parseInt(me.firstDay),
		    	minDate:me.minDateTmp,
		    	maxDate:me.maxDate,
		    	dateFormat:me.dateFormat,
		    	defaultDate:me.defaultDate,
		    	changeMonth: me.showDropdown, 
		    	changeYear: me.showDropdown,
		    	yearRange: ((me.showDropdown)?me.dropdownRange:""),
		    	onSelect: function(d,inst) {
		    		onChangeDateOrService($.datepicker.formatDate("yy-mm-dd", $.datepicker.parseDate(me.dateFormat, d)));
             	},
		    	beforeShowDay: function (d) {
		    		var day = $.datepicker.formatDate('yy-mm-dd', d);
                    var c =  new Array(day);
                    if (me.working_dates[d.getDay()]==0  && ($.inArray(day, me.special_days) == -1))
                        c.push("nonworking");
                    for( var i = 0, l = me.tmpinvalidDates.length; i < l; i++ )
                    {
                    	if (d.getTime() === me.tmpinvalidDates[i].getTime())
                    	   c.push("nonworking invalidDate");
                    }    
                    return [true,c.join(" ")];
	              }
	        });
	        if (me.minDateTmp!=="")
		    {	
		        me.getMinDate = e.datepicker("getDate");
		        var t = new Date();
		        var isRelativeDate = 1;
		        try{
		          $.datepicker.parseDate(me.dateFormat,me.minDateTmp);
		          isRelativeDate = 0;
		        } catch (e) {}		            
		        me.getMinDate = new Date((me.getMinDate.getTime() + isRelativeDate * t.getHours() * 60 * 60 * 1000 + isRelativeDate * t.getMinutes() * 60 * 1000 + hrs * 60 * 60 * 1000) );
		        e.datepicker("option", "minDate", me.getMinDate );
		        e.datepicker("setDate", me.getMinDate);
		    }
	        me.tmpinvalidDatestime = new Array();
            for (var i=0;i<me.tmpinvalidDates.length;i++)
                me.tmpinvalidDatestime[i]=me.tmpinvalidDates[i].getTime();
            function DisableSpecificDates(date) {
                var currentdate = date.getTime();
                if ($.inArray(currentdate, me.tmpinvalidDatestime) > -1 ) 
                    return false;
                if (me.working_dates[date.getDay()]==0)
                    return false; 
                return true;
            }
            var sum = 0;
            for (var i=0;i<me.working_dates.length;i++)
                sum += me.working_dates[i];
            if (sum>0)
            {       
	            var nextdateAvailable = e.datepicker("getDate");
                while (!DisableSpecificDates(nextdateAvailable))
                    nextdateAvailable.setDate(nextdateAvailable.getDate() + 1);
	            e.datepicker("setDate", nextdateAvailable);    
	            onChangeDateOrService($.datepicker.formatDate('yy-mm-dd', nextdateAvailable));
	        }
        },
		showSpecialDataInstance: function() 
		{    
			var str = "", dayNames = $.datepicker.regional[""].dayNames;
			var shortDays = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];

			// 1. SERVICES CARD
			str += '<div class="ahb-fb-card-group choicesSet services">';
			str += '<div class="ahb-fb-group-header">' +
				'<span class="ahb-fb-group-title">Services <a class="helpfbuilder" text="Add the services offered:\n\n.Name: The service name\n\n.Price: Price number only, without currency symbol or code\n\n.Capacity: For example the number of persons can book/attend the same service at the same time, default is 1\n\n.Duration: The service duration, example 30 mins\n\n.Padding: The padding time is a period before and/or after the appointment not used for other bookings. It can be used for prep for next appointment, travel, clean-up or a snack/bathroom break.">?</a></span>' +
				'<button type="button" class="button button-small ahb-fb-add-service"><span class="dashicons dashicons-plus-alt2"></span> Add Service</button>' +
			'</div>';

			for (var i=0;i<this.services.length;i++)
			{
			    str += '<div class="choicesEdit ahb-fb-service-card">';
			    str += '<div class="ahb-fb-service-top">' +
			        '<div class="ahb-fb-service-name-wrap"><label>Service Name</label><input class="service_name" i="'+i+'" type="text" name="sService'+this.name+'" id="sService'+this.name+'_'+i+'" value="'+$.fbuilder.htmlEncode(this.services[i].name)+'"/></div>' +
			        '<div class="ahb-fb-service-actions">' +
			            '<button type="button" class="choice_up ahb-fb-mini-btn" i="'+i+'" title="Move up"'+(i===0?' disabled':'')+'><span class="dashicons dashicons-arrow-up-alt2"></span></button>' +
			            '<button type="button" class="choice_down ahb-fb-mini-btn" i="'+i+'" n="'+(this.services.length-1)+'" title="Move down"'+(i===this.services.length-1?' disabled':'')+'><span class="dashicons dashicons-arrow-down-alt2"></span></button>' +
			            '<button type="button" class="choice_add ahb-fb-mini-btn" i="'+i+'" title="Duplicate service"><span class="dashicons dashicons-admin-page"></span></button>' +
			            '<button type="button" class="choice_remove ahb-fb-mini-btn is-danger" i="'+i+'" title="Remove service"'+(this.services.length<=1?' disabled':'')+'><span class="dashicons dashicons-trash"></span></button>' +
			        '</div>' +
			    '</div>';

			    str += '<div class="ahb-fb-grid-3">';
			    str += '<div><label>Price</label><input class="service_price" i="'+i+'" type="text" name="sService'+this.name+'P'+i+'" id="sService'+this.name+'P'+i+'" value="'+$.fbuilder.htmlEncode(this.services[i].price)+'"/></div>';
			    str += '<div><label>Capacity</label><input class="service_capacity" i="'+i+'" type="text" name="sService'+this.name+'C'+i+'" id="sService'+this.name+'C'+i+'" value="'+$.fbuilder.htmlEncode(((parseInt(this.services[i].capacity)>0)?this.services[i].capacity:"1"))+'"/></div>';
			    str += '<div><label>Duration</label><select class="service_duration" i="'+i+'" name="sService'+this.name+'D'+i+'" id="sService'+this.name+'D'+i+'">';
			    for (var j=1;j<15;j++)
			        str += '<option value="'+(j)+'" '+((this.services[i].duration==j)?"selected":"")+'>'+(j)+' min</option>';
			    for (var j=3;j<=24*12;j++)
			        str += '<option value="'+(5*j)+'" '+((this.services[i].duration==5*j)?"selected":"")+'>'+(5*j)+' min</option>';    
			    str += '</select></div>';
			    str += '</div>';

			    str += '<div class="ahb-fb-grid-2" style="margin-top:8px;">';
			    str += '<div><label>Padding Before</label><select class="service_paddingbefore" i="'+i+'" name="sService'+this.name+'before'+i+'" id="sService'+this.name+'before'+i+'">';
			    for (var j=0;j<=6*12;j++)
			        str += '<option value="'+(5*j)+'" '+((this.services[i].pb==5*j)?"selected":"")+'>'+(5*j)+' min</option>';
			    for (var j=7;j<=12;j++)
			        str += '<option value="'+(60*j)+'" '+((this.services[i].pb==60*j)?"selected":"")+'>'+(j)+' hours</option>';        
			    str += '</select></div>';
			    str += '<div><label>Padding After</label><select class="service_paddingafter" i="'+i+'" name="sService'+this.name+'after'+i+'" id="sService'+this.name+'after'+i+'">';
			    for (var j=0;j<=6*12;j++)
			        str += '<option value="'+(5*j)+'" '+((this.services[i].pa==5*j)?"selected":"")+'>'+(5*j)+' min</option>';
			    for (var j=7;j<=12;j++)
			        str += '<option value="'+(60*j)+'" '+((this.services[i].pa==60*j)?"selected":"")+'>'+(j)+' hours</option>';        
			    str += '</select></div>';
			    str += '</div>';

			    str += '<div style="margin-top:8px;"><label>Open hours</label><select class="service_openhours" i="'+i+'" ></select></div>';
			    str += '</div>';
			}

			str += '<div class="ahb-fb-setting-row"><label class="ahb-fb-check-row"><input type="checkbox" name="sBSlotsCheckbox" id="sBSlotsCheckbox" '+((this.bSlotsCheckbox)?"checked":"")+'/> <span>Generate time slots automatically based on service duration</span></label>';
			str += '<div id="sBSlotsDiv" class="ahb-fb-subbox" style="display:'+((this.bSlotsCheckbox)?"none":"block")+'"><label>Generate slots every</label> <select class="BSlots" name="sBSlots" id="sBSlots">';
			for (var j=1;j<=24*12;j++)
			    str += '<option value="'+(5*j)+'" '+((this.bSlots==5*j)?"selected":"")+'>'+(5*j)+' min</option>';    
		    str += '</select></div></div>';

			str += '<div id="sBUsedSlotsDiv" class="ahb-fb-setting-row"><label class="ahb-fb-check-row"><input type="checkbox" name="sUsedSlotsCheckbox" id="sUsedSlotsCheckbox" '+((this.usedSlotsCheckbox)?"checked":"")+'/> <span>Show used slots</span></label></div>';

			str += '<div class="ahb-fb-setting-row"><label class="ahb-fb-check-row"><input type="checkbox" name="sEmptySelectCheckbox" id="sEmptySelectCheckbox" '+((this.emptySelectCheckbox)?"checked":"")+'/> <span>Make user choose service before displaying times</span></label>';
			if (typeof apphourbk_cmadmin !== 'undefined')
			    str += '<label class="ahb-fb-check-row" style="margin-top:6px;"><input type="checkbox" name="sAvoidOverlaping" id="sAvoidOverlaping" '+((this.avoidOverlaping)?"checked":"")+'/> <span>Avoid overlapping between services <a class="helpfbuilder" text="If checked only one service will used for each time-slot. If un-checked each time-slot availability will be calculated separately for each service.">?</a></span></label>';
			str += '<div id="sEmptySelectDiv" class="ahb-fb-subbox" style="display:'+((this.emptySelectCheckbox)?"block":"none")+'"><label>Placeholder Text</label><input type="text" class="large" name="sEmptySelect" id="sEmptySelect" value="'+$.fbuilder.htmlEncode(this.emptySelect)+'"></div></div>';
			str += '</div>';

			// 2. OPEN HOURS / AVAILABILITY CARD
			str += '<div class="ahb-fb-card-group choicesSet openhours">';
			str += '<div class="ahb-fb-group-header"><span class="ahb-fb-group-title">Open Hours &amp; Availability <a class="helpfbuilder" text="Open hours for all dates, for each weekday or specific date. Examples: \n\n - For all days: All days from 08:00 to 17:00 hours. \n\n - For specific weekdays: Mondays from 08:00 to 17:00 hours. \n\n - For specific dates: 27/12/2018 from 08:00 to 10:00 hours.">?</a></span></div>';
			str += '<div id="openHoursSection"></div>';
			if (typeof apphourbk_cmadmin !== 'undefined')
			    str += '<input type="button" class="button addOpenHours" value="Add Special Open Hours">';
			str += '</div>';

			// 3. WORKING DAYS CARD
			str += '<div class="ahb-fb-card-group">';
			str += '<div class="ahb-fb-group-header"><span class="ahb-fb-group-title">Working Days</span></div>';
			str += '<div class="working_dates ahb-fb-days-grid">';
			for (var dIdx=0; dIdx<7; dIdx++)
			{
				var isChecked = !!this.working_dates[dIdx];
				str += '<label class="ahb-fb-day-pill'+(isChecked?' is-active':'')+'" for="sWD'+dIdx+'">' +
					'<input name="sWD'+dIdx+'" id="sWD'+dIdx+'" value="'+dIdx+'" type="checkbox" '+(isChecked?'checked':'')+'/>' +
					'<span>'+shortDays[dIdx]+'</span>' +
				'</label>';
			}
			str += '</div></div>';

			// 4. CALENDAR RULES & DISPLAY CARD
			str += '<div class="ahb-fb-card-group">';
			str += '<div class="ahb-fb-group-header"><span class="ahb-fb-group-title">Calendar Rules &amp; Display</span></div>';
			var sfirst = "";
			for (var i=0;i<7;i++)
				sfirst += '<option value="'+i+'" '+((i==this.firstDay)?"selected":"")+'>'+dayNames[i]+'</option>';
			var snumberOfM = "";
			for (var i=1;i<=12;i++)
				snumberOfM += '<option value="'+i+'" '+((i==this.numberOfMonths)?"selected":"")+'>'+i+'</option>';
			var snumberOfApp = "";
			for (var i=0;i<=300;i++)
				snumberOfApp += '<option value="'+i+'" '+((i==this.maxNumberOfApp)?"selected":"")+'>'+((i==0)?"Unlimited":i)+'</option>';

			str += '<div class="ahb-fb-grid-2">';
			str += '<div><label for="sFirstDay">First Day of Week</label><select class="large" name="sFirstDay" id="sFirstDay">'+sfirst+'</select></div>';
			str += '<div><label for="sMilitaryTime">Time Format</label><select class="large" name="sMilitaryTime" id="sMilitaryTime"><option value="1" '+((1==this.militaryTime)?"selected":"")+'>24 hours (14:00)</option><option value="0" '+((1!=this.militaryTime)?"selected":"")+'>12 hours (2:00 PM)</option></select></div>';
            str += '<div><label for="sNumberOfMonths">Months Displayed</label><select class="large" name="sNumberOfMonths" id="sNumberOfMonths">'+snumberOfM+'</select></div>';
			str += '<div><label for="sMaxNumberOfApp">Max Appointments</label><select class="large" name="sMaxNumberOfApp" id="sMaxNumberOfApp">'+snumberOfApp+'</select></div>';
			str += '<div><label for="sDefaultDate">Default Date <a class="helpfbuilder" text="You can put one of the following type of values into this field:\n\nEmpty: Leave empty for current date.\n\nDate: A Fixed date with the same date format indicated in the &quot;Date Format&quot; drop-down field.\n\nNumber: A number of days from today. For example 2 represents two days from today and -1 represents yesterday.\n\nString: A smart text indicating a relative date. Relative dates must contain value (number) and period pairs; valid periods are &quot;y&quot; for years, &quot;m&quot; for months, &quot;w&quot; for weeks, and &quot;d&quot; for days. For example, &quot;+1m +7d&quot; represents one month and seven days from today.">?</a></label><div class="ahb-fb-input-with-btn"><input type="text" class="large" name="sDefaultDate" id="sDefaultDate" placeholder="Today" value="'+$.fbuilder.htmlEncode(this.defaultDate)+'" /><button type="button" class="ahb-fb-mini-btn ahb-fb-date-helper-btn" data-target="sDefaultDate" title="Choose preset or date"><span class="dashicons dashicons-calendar-alt"></span></button></div></div>';
			str += '<div id="sdMindate"><label for="sMinDate">Min Date <a class="helpfbuilder" text="You can put one of the following type of values into this field:\n\nEmpty: No min Date.\n\nDate: A Fixed date with the same date format indicated in the &quot;Date Format&quot; drop-down field.\n\nNumber: A number of days from today. For example 2 represents two days from today and -1 represents yesterday.\n\nString: A smart text indicating a relative date. Relative dates must contain value (number) and period pairs; valid periods are &quot;y&quot; for years, &quot;m&quot; for months, &quot;w&quot; for weeks, and &quot;d&quot; for days, and &quot;h&quot; for hours. For example, &quot;+1m +7d&quot; represents one month and seven days from today.">?</a></label><div class="ahb-fb-input-with-btn"><input type="text" class="large" name="sMinDate" id="sMinDate" placeholder="e.g. 0 or +2h" value="'+$.fbuilder.htmlEncode(this.minDate)+'" /><button type="button" class="ahb-fb-mini-btn ahb-fb-date-helper-btn" data-target="sMinDate" title="Choose preset or date"><span class="dashicons dashicons-calendar-alt"></span></button></div></div>';
			str += '<div id="sdMaxdate"><label for="sMaxDate">Max Date <a class="helpfbuilder" text="You can put one of the following type of values into this field:\n\nEmpty: No max Date.\n\nDate: A Fixed date with the same date format indicated in the &quot;Date Format&quot; drop-down field.\n\nNumber: A number of days from today. For example 2 represents two days from today and -1 represents yesterday.\n\nString: A smart text indicating a relative date. Relative dates must contain value (number) and period pairs; valid periods are &quot;y&quot; for years, &quot;m&quot; for months, &quot;w&quot; for weeks, and &quot;d&quot; for days. For example, &quot;+1m +7d&quot; represents one month and seven days from today.">?</a></label><div class="ahb-fb-input-with-btn"><input type="text" class="large" name="sMaxDate" id="sMaxDate" placeholder="No limit" value="'+$.fbuilder.htmlEncode(this.maxDate)+'" /><button type="button" class="ahb-fb-mini-btn ahb-fb-date-helper-btn" data-target="sMaxDate" title="Choose preset or date"><span class="dashicons dashicons-calendar-alt"></span></button></div></div>';
			str += '</div>';

            str += '<div id="sdInvalidDates" class="ahb-fb-setting-row" style="margin-top:10px;">' +
                '<div class="ahb-fb-label-row">' +
                    '<label>Invalid / Blocked Dates <a class="helpfbuilder" text="Block specific dates or date ranges (holidays, closures) so customers cannot book them.">?</a></label>' +
                    '<button type="button" class="button button-small ahb-fb-pick-invalid-btn"><span class="dashicons dashicons-calendar-alt"></span> Pick Dates</button>' +
                '</div>' +
                '<textarea name="sInvalidDates" id="sInvalidDates" style="display:none;">'+$.fbuilder.htmlEncode(this.invalidDates)+'</textarea>' +
                '<div id="ahb_fb_invalid_chips" class="ahb-fb-date-chips"></div>' +
            '</div>';

            str += '<div class="ahb-fb-setting-row"><label class="ahb-fb-check-row"><input type="checkbox" name="sShowDropdown" id="sShowDropdown" '+((this.showDropdown)?"checked":"")+'/> <span>Show Dropdown Year and Month</span></label><div id="divdropdownRange" class="ahb-fb-subbox" style="display:'+((this.showDropdown)?"":"none")+'"><label>Year Range <a class="helpfbuilder" text="The range of years displayed in the year drop-down: either relative to today\'s year (&quot;-nn:+nn&quot;), absolute (&quot;nnnn:nnnn&quot;), or combinations of these formats (&quot;nnnn:-nn&quot;)">?</a></label><input type="text" class="large" name="sDropdownRange" id="sDropdownRange" value="'+$.fbuilder.htmlEncode(this.dropdownRange)+'"/></div></div>';
			str += '<div class="ahb-fb-setting-row"><label class="ahb-fb-check-row"><input type="checkbox" name="sShowEndTime" id="sShowEndTime" '+((this.showEndTime)?"checked":"")+'/> <span>Show end time <a class="helpfbuilder" text="If enabled it will display the end time for each time-slot based in the duration of the selected service.">?</a></span></label></div>';

			str += '<div class="ahb-fb-setting-row">' +
                '<label class="ahb-fb-check-row"><input type="checkbox" name="sShowTotalCost" id="sShowTotalCost" '+((this.showTotalCost)?"checked":"")+'/> <span>Show Total Cost</span></label>' +
                '<div id="divTotalCostFormat" class="ahb-fb-subbox" style="display:'+((this.showTotalCost)?"":"none")+'">' +
                    '<div class="ahb-fb-cost-header">' +
                        '<span>Currency &amp; Display</span>' +
                        '<span class="ahb-fb-cost-preview-badge">Preview: <strong id="ahb_fb_cost_preview"></strong></span>' +
                    '</div>' +
                    '<div class="ahb-fb-grid-2">' +
                        '<div>' +
                            '<label for="ahb_fb_cost_currency">Currency</label>' +
                            '<select id="ahb_fb_cost_currency" class="large">' +
                                '<option value="$">$ (USD / AUD / CAD)</option>' +
                                '<option value="€">€ (EUR)</option>' +
                                '<option value="£">£ (GBP)</option>' +
                                '<option value="¥">¥ (JPY / CNY)</option>' +
                                '<option value="₹">₹ (INR)</option>' +
                                '<option value="CHF">CHF</option>' +
                                '<option value="kr">kr</option>' +
                                '<option value="R$">R$</option>' +
                                '<option value="__custom__">Other...</option>' +
                            '</select>' +
                            '<input type="text" id="ahb_fb_cost_currency_custom" class="large" placeholder="Symbol" style="display:none;margin-top:5px;" />' +
                        '</div>' +
                        '<div>' +
                            '<label for="ahb_fb_cost_position">Format Style</label>' +
                            '<select id="ahb_fb_cost_position" class="large">' +
                                '<option value="before_space">Before ($ 24.99)</option>' +
                                '<option value="before_tight">Before tight ($24.99)</option>' +
                                '<option value="after_space">After (24.99 €)</option>' +
                                '<option value="custom">Custom template</option>' +
                            '</select>' +
                        '</div>' +
                    '</div>' +
                    '<div id="ahb_fb_cost_custom_wrap" style="display:none;margin-top:8px;">' +
                        '<label for="sShowTotalCostFormat">Custom format <a class="helpfbuilder" text="The placeholder {0} is replaced with the calculated price.">?</a></label>' +
                        '<input type="text" class="large" name="sShowTotalCostFormat" id="sShowTotalCostFormat" value="'+$.fbuilder.htmlEncode(this.showTotalCostFormat)+'"/>' +
                    '</div>' +
                '</div>' +
            '</div>';

			var sQMin = "";
			for (var i=0;i<=this.services[0].capacity;i++)
				sQMin += '<option value="'+i+'" '+((i==this.quantityMin)?"selected":"")+'>'+i+'</option>';
			str += '<div class="ahb-fb-setting-row"><label class="ahb-fb-check-row"><input type="checkbox" name="sShowQuantity" id="sShowQuantity" '+((this.showQuantity)?"checked":"")+'/> <span>Show quantity field <a class="helpfbuilder" text="If enabled a drop-down field will be displayed above the calendar to select the quantity to book for the selected service (useful for services with capacity greater than 1).">?</a></span></label><div id="divQuantityMin" class="ahb-fb-subbox" style="display:'+((this.showQuantity)?"":"none")+'"><label for="sQuantityMin">Minimum quantity</label><select name="sQuantityMin" id="sQuantityMin">'+sQMin+'</select></div></div>';
			str += '</div>';

			return str;
		},
		showAllSettings: function()
		{
			return this.showFieldType() +
				this.showTitle() +
				this.showRequired() +
				this.showSpecialData() +
				this.showUserhelp() +
				'<div class="ahb-fb-card-group ahb-fb-advanced-card">' +
					'<button type="button" class="ahb-fb-adv-toggle" aria-expanded="false">' +
						'<span class="ahb-fb-group-title">Advanced Settings</span>' +
						'<span class="ahb-fb-adv-chevron dashicons dashicons-arrow-down-alt2"></span>' +
					'</button>' +
					'<div class="ahb-fb-adv-body">' +
						this.showName() +
						this.showShortLabel() +
						this.showCsslayout() +
					'</div>' +
				'</div>';
		}
	}
);
