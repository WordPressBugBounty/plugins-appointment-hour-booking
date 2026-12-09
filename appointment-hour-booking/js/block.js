( function( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element || ! wp.components ) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var el                = wp.element.createElement;
	var Fragment          = wp.element.Fragment;
	var useEffect         = wp.element.useEffect;
	var useState          = wp.element.useState;
	var blockEditor       = wp.blockEditor || wp.editor;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps     = blockEditor.useBlockProps;
	var SelectControl     = wp.components.SelectControl;
	var ToggleControl     = wp.components.ToggleControl;
	var PanelBody         = wp.components.PanelBody;
	var Button            = wp.components.Button;
	var Notice            = wp.components.Notice;
	var __                = ( wp.i18n && wp.i18n.__ ) ? wp.i18n.__ : function( s ) { return s; };

	var config   = window.apphourbk_forms || {};
	var rawForms = Array.isArray( config.forms ) ? config.forms : [];
	var previews = ( config.previews && typeof config.previews === 'object' ) ? config.previews : {};
	var adminUrl = typeof config.adminUrl === 'string' ? config.adminUrl : '';

	var formsList = rawForms
		.filter( function( item ) {
			return item && String( item.value ) !== '0' && String( item.value ) !== '';
		} )
		.map( function( item ) {
			return {
				value: String( item.value ),
				label: String( item.label || ( 'Form #' + item.value ) )
			};
		} );

	var selectOptions = [
		{ value: '', label: __( '- Select a booking form -', 'appointment-hour-booking' ) }
	].concat( formsList );

	// Inline SVG icons (work cleanly inside iframed editor-canvas)
	function CalendarIcon() {
		return el(
			'svg',
			{
				width: 18,
				height: 18,
				viewBox: '0 0 24 24',
				fill: 'none',
				stroke: '#2271b1',
				strokeWidth: 2,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
				'aria-hidden': 'true',
				style: { flexShrink: 0, display: 'block' }
			},
			el( 'rect', { x: 3, y: 4, width: 18, height: 18, rx: 2, ry: 2 } ),
			el( 'line', { x1: 16, y1: 2, x2: 16, y2: 6 } ),
			el( 'line', { x1: 8, y1: 2, x2: 8, y2: 6 } ),
			el( 'line', { x1: 3, y1: 10, x2: 21, y2: 10 } )
		);
	}

	function ShieldIcon() {
		return el(
			'svg',
			{
				width: 16,
				height: 16,
				viewBox: '0 0 24 24',
				fill: 'none',
				stroke: '#1e6e3e',
				strokeWidth: 2,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
				'aria-hidden': 'true',
				style: { flexShrink: 0, display: 'block' }
			},
			el( 'path', { d: 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z' } ),
			el( 'polyline', { points: '9 12 11 14 15 10' } )
		);
	}

	var MONTH_NAMES = [
		'January', 'February', 'March', 'April', 'May', 'June',
		'July', 'August', 'September', 'October', 'November', 'December'
	];
	var DAY_NAMES = [ 'Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa' ];

	function formatMinutes( totalMins, militaryTime ) {
		var mins = ( ( totalMins % 1440 ) + 1440 ) % 1440;
		var h    = Math.floor( mins / 60 );
		var m    = mins % 60;
		var mm   = ( m < 10 ? '0' : '' ) + m;
		if ( ! militaryTime || militaryTime === 0 ) {
			var suffix = h >= 12 ? ' PM' : ' AM';
			var h12    = h % 12;
			if ( h12 === 0 ) h12 = 12;
			return h12 + ':' + mm + suffix;
		}
		return ( h < 10 ? '0' : '' ) + h + ':' + mm;
	}

	function buildSampleSlots( field, activeService ) {
		var oh       = field.sampleHours || { h1: 9, m1: 0, h2: 17, m2: 0 };
		var startMin = ( parseInt( oh.h1, 10 ) || 0 ) * 60 + ( parseInt( oh.m1, 10 ) || 0 );
		var endMin   = ( parseInt( oh.h2, 10 ) || 17 ) * 60 + ( parseInt( oh.m2, 10 ) || 0 );
		var duration = ( activeService && activeService.duration > 0 ) ? parseInt( activeService.duration, 10 ) : 60;
		var slots    = [];

		if ( endMin <= startMin ) {
			endMin = startMin + 480;
		}

		var cur = startMin;
		while ( cur + duration <= endMin && slots.length < 8 ) {
			var label = formatMinutes( cur, field.militaryTime );
			if ( field.showEndTime ) {
				label += ' - ' + formatMinutes( cur + duration, field.militaryTime );
			}
			slots.push( label );
			cur += duration;
		}

		if ( slots.length === 0 ) {
			slots.push( formatMinutes( startMin, field.militaryTime ) );
		}
		return slots;
	}

	function sizeWidth( size ) {
		if ( size === 'small' ) return '42%';
		if ( size === 'large' ) return '100%';
		return '70%';
	}

	var inputBaseStyle = {
		display: 'block',
		boxSizing: 'border-box',
		padding: '7px 10px',
		border: '1px solid #c3c4c7',
		borderRadius: '4px',
		backgroundColor: '#ffffff',
		color: '#50575e',
		fontSize: '13px',
		lineHeight: '1.4',
		minHeight: '34px'
	};

	function renderFieldLabel( field ) {
		if ( ! field.title ) {
			return null;
		}
		return el(
			'div',
			{
				style: {
					fontWeight: 600,
					fontSize: '13px',
					color: '#1d2327',
					marginBottom: '5px',
					lineHeight: '1.35'
				}
			},
			field.title,
			field.required && el( 'span', { style: { color: '#d63638', marginLeft: '3px' } }, '*' )
		);
	}

	function renderFieldHelp( field ) {
		if ( ! field.userhelp ) {
			return null;
		}
		return el(
			'div',
			{
				style: {
					fontSize: '12px',
					color: '#646970',
					marginTop: '4px',
					lineHeight: '1.35'
				}
			},
			field.userhelp
		);
	}

	function renderAppointmentField( field, preview, key ) {
		var services   = Array.isArray( field.services ) && field.services.length > 0
			? field.services
			: [ { name: __( 'Service 1', 'appointment-hour-booking' ), duration: 60, price: 0, capacity: 1 } ];
		var activeSvc  = services[ 0 ];
		var selectText = field.emptySelectCheckbox
			? ( field.emptySelect || __( '-- Please select service --', 'appointment-hour-booking' ) )
			: activeSvc.name;

		var now         = new Date();
		var year        = now.getFullYear();
		var month       = now.getMonth();
		var todayDate   = now.getDate();
		var firstDay    = ( typeof field.firstDay === 'number' && field.firstDay >= 0 && field.firstDay <= 6 ) ? field.firstDay : 0;
		var working     = Array.isArray( field.working_dates ) && field.working_dates.length === 7
			? field.working_dates
			: [ true, true, true, true, true, true, true ];
		var firstOfMon  = new Date( year, month, 1 ).getDay();
		var leadingBlks = ( firstOfMon - firstDay + 7 ) % 7;
		var daysInMonth = new Date( year, month + 1, 0 ).getDate();

		var orderedDayHeaders = [];
		for ( var d = 0; d < 7; d++ ) {
			orderedDayHeaders.push( DAY_NAMES[ ( firstDay + d ) % 7 ] );
		}

		var highlightedDay = -1;
		for ( var dd = todayDate; dd <= daysInMonth; dd++ ) {
			if ( working[ new Date( year, month, dd ).getDay() ] ) {
				highlightedDay = dd;
				break;
			}
		}
		if ( highlightedDay === -1 ) {
			for ( var dd2 = 1; dd2 <= daysInMonth; dd2++ ) {
				if ( working[ new Date( year, month, dd2 ).getDay() ] ) {
					highlightedDay = dd2;
					break;
				}
			}
		}

		var cells = [];
		for ( var b = 0; b < leadingBlks; b++ ) {
			cells.push( el( 'div', { key: 'b-' + b, style: { padding: '4px 0' } } ) );
		}
		for ( var dayNum = 1; dayNum <= daysInMonth; dayNum++ ) {
			var dow       = new Date( year, month, dayNum ).getDay();
			var isWorking = !! working[ dow ];
			var isPast    = dayNum < todayDate;
			var isActive  = dayNum === highlightedDay;

			cells.push(
				el(
					'div',
					{
						key: 'd-' + dayNum,
						style: {
							textAlign: 'center',
							padding: '4px 2px',
							fontSize: '11px',
							borderRadius: '4px',
							fontWeight: isActive ? 700 : 400,
							backgroundColor: isActive ? '#2271b1' : ( isWorking && ! isPast ? '#f0f6fc' : 'transparent' ),
							color: isActive ? '#ffffff' : ( ! isWorking || isPast ? '#a7aaad' : '#1d2327' ),
							textDecoration: ! isWorking ? 'line-through' : 'none'
						}
					},
					String( dayNum )
				)
			);
		}

		var sampleSlots = buildSampleSlots( field, activeSvc );

		return el(
			'div',
			{ key: key, style: { marginBottom: '14px' } },
			renderFieldLabel( field ),
			el(
				'div',
				{ style: { display: 'flex', gap: '10px', flexWrap: 'wrap', marginBottom: '10px', alignItems: 'flex-end' } },
				el(
					'div',
					{ style: { flex: '1 1 200px', minWidth: '160px' } },
					el(
						'div',
						{
							style: Object.assign( {}, inputBaseStyle, {
								width: '100%',
								display: 'flex',
								justifyContent: 'space-between',
								alignItems: 'center',
								color: '#1d2327'
							} )
						},
						el( 'span', { style: { overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } }, selectText ),
						el( 'span', { style: { color: '#646970', fontSize: '11px', marginLeft: '8px' } }, '▾' )
					),
					services.length > 1 && el(
						'div',
						{ style: { fontSize: '11px', color: '#646970', marginTop: '3px' } },
						services.length + ' ' + __( 'services available', 'appointment-hour-booking' ) +
						( activeSvc.duration ? ' · ' + activeSvc.duration + ' ' + __( 'min', 'appointment-hour-booking' ) : '' )
					)
				),
				field.showQuantity && el(
					'div',
					{ style: { flex: '0 0 95px' } },
					el(
						'div',
						{ style: { fontSize: '11px', fontWeight: 600, color: '#50575e', marginBottom: '3px' } },
						preview.quantityLabel || __( 'Quantity', 'appointment-hour-booking' )
					),
					el(
						'div',
						{
							style: Object.assign( {}, inputBaseStyle, {
								width: '100%',
								display: 'flex',
								justifyContent: 'space-between',
								alignItems: 'center'
							} )
						},
						el( 'span', null, '1' ),
						el( 'span', { style: { color: '#646970', fontSize: '11px' } }, '▾' )
					)
				)
			),
			el(
				'div',
				{ style: { display: 'flex', gap: '12px', flexWrap: 'wrap', alignItems: 'flex-start' } },
				el(
					'div',
					{
						style: {
							flex: '1 1 220px',
							maxWidth: '280px',
							border: '1px solid #dcdcde',
							borderRadius: '6px',
							backgroundColor: '#ffffff',
							overflow: 'hidden'
						}
					},
					el(
						'div',
						{
							style: {
								display: 'flex',
								justifyContent: 'space-between',
								alignItems: 'center',
								padding: '7px 10px',
								backgroundColor: '#f6f7f7',
								borderBottom: '1px solid #e2e4e7',
								fontSize: '12px',
								fontWeight: 600,
								color: '#1d2327'
							}
						},
						el( 'span', { style: { color: '#8c8f94' } }, '‹' ),
						el( 'span', null, MONTH_NAMES[ month ] + ' ' + year ),
						el( 'span', { style: { color: '#8c8f94' } }, '›' )
					),
					el(
						'div',
						{
							style: {
								display: 'grid',
								gridTemplateColumns: 'repeat(7, 1fr)',
								gap: '2px',
								padding: '6px 6px 2px',
								borderBottom: '1px solid #f0f0f1'
							}
						},
						orderedDayHeaders.map( function( dn, idx ) {
							return el(
								'div',
								{
									key: 'dh-' + idx,
									style: { textAlign: 'center', fontSize: '10px', fontWeight: 600, color: '#646970', padding: '2px 0' }
								},
								dn
							);
						} )
					),
					el(
						'div',
						{
							style: {
								display: 'grid',
								gridTemplateColumns: 'repeat(7, 1fr)',
								gap: '2px',
								padding: '6px'
							}
						},
						cells
					)
				),
				el(
					'div',
					{
						style: {
							flex: '1 1 180px',
							minWidth: '165px',
							border: '1px solid #dcdcde',
							borderRadius: '6px',
							backgroundColor: '#ffffff',
							padding: '10px'
						}
					},
					el(
						'div',
						{ style: { fontSize: '12px', fontWeight: 600, color: '#1d2327', marginBottom: '8px' } },
						__( 'Available Time Slots', 'appointment-hour-booking' )
					),
					el(
						'div',
						{ style: { display: 'flex', flexWrap: 'wrap', gap: '6px' } },
						sampleSlots.map( function( slotLabel, sIdx ) {
							var isFirst = sIdx === 0;
							return el(
								'span',
								{
									key: 'slot-' + sIdx,
									style: {
										display: 'inline-block',
										padding: '4px 9px',
										fontSize: '12px',
										borderRadius: '4px',
										border: isFirst ? '1px solid #2271b1' : '1px solid #c3c4c7',
										backgroundColor: isFirst ? '#2271b1' : '#f6f7f7',
										color: isFirst ? '#ffffff' : '#1d2327',
										fontWeight: isFirst ? 600 : 400
									}
								},
								slotLabel
							);
						} )
					),
					field.showTotalCost && activeSvc && activeSvc.price > 0 && el(
						'div',
						{
							style: {
								marginTop: '10px',
								paddingTop: '8px',
								borderTop: '1px solid #f0f0f1',
								fontSize: '12px',
								color: '#1d2327',
								fontWeight: 600
							}
						},
						__( 'Cost:', 'appointment-hour-booking' ) + ' ' +
						String( field.showTotalCostFormat || '$ {0}' ).replace( '{0}', Number( activeSvc.price ).toFixed( 2 ) )
					)
				)
			),
			renderFieldHelp( field )
		);
	}

	function renderPreviewField( field, preview, index ) {
		var key   = 'ahb-f-' + index;
		var ftype = field.ftype;

		if ( ftype === 'fapp' ) {
			return renderAppointmentField( field, preview, key );
		}

		if ( ftype === 'fPageBreak' ) {
			return el(
				'div',
				{
					key: key,
					style: {
						display: 'flex',
						alignItems: 'center',
						gap: '8px',
						margin: '14px 0',
						color: '#646970',
						fontSize: '11px',
						textTransform: 'uppercase',
						letterSpacing: '0.04em'
					}
				},
				el( 'div', { style: { flex: 1, borderTop: '1px dashed #c3c4c7' } } ),
				el( 'span', null, field.title || __( 'Page Break', 'appointment-hour-booking' ) ),
				el( 'div', { style: { flex: 1, borderTop: '1px dashed #c3c4c7' } } )
			);
		}

		if ( ftype === 'fSectionBreak' || ftype === 'fCommentArea' ) {
			return el(
				'div',
				{
					key: key,
					style: {
						margin: '14px 0',
						paddingTop: ftype === 'fSectionBreak' ? '10px' : '0',
						borderTop: ftype === 'fSectionBreak' ? '1px solid #e2e4e7' : 'none'
					}
				},
				field.title && el(
					'div',
					{ style: { fontWeight: 600, fontSize: '14px', color: '#1d2327', marginBottom: '3px' } },
					field.title
				),
				renderFieldHelp( field )
			);
		}

		if ( ftype === 'facceptance' ) {
			return el(
				'div',
				{ key: key, style: { marginBottom: '12px', display: 'flex', alignItems: 'flex-start', gap: '8px' } },
				el( 'span', {
					style: {
						display: 'inline-block',
						width: '14px',
						height: '14px',
						marginTop: '2px',
						border: '1px solid #8c8f94',
						borderRadius: '2px',
						backgroundColor: '#ffffff',
						flexShrink: 0
					}
				} ),
				el(
					'span',
					{ style: { fontSize: '13px', color: ( field.hasUrl || field.hasMessage ) ? '#2271b1' : '#1d2327', textDecoration: ( field.hasUrl || field.hasMessage ) ? 'underline' : 'none' } },
					field.title || __( 'Accept terms and conditions', 'appointment-hour-booking' ),
					field.required && el( 'span', { style: { color: '#d63638', marginLeft: '3px', textDecoration: 'none' } }, '*' )
				)
			);
		}

		if ( ftype === 'ftextarea' ) {
			return el(
				'div',
				{ key: key, style: { marginBottom: '12px' } },
				renderFieldLabel( field ),
				el(
					'div',
					{
						style: Object.assign( {}, inputBaseStyle, {
							width: sizeWidth( field.size ),
							minHeight: ( ( field.rows || 3 ) * 18 + 14 ) + 'px',
							color: '#8c8f94'
						} )
					},
					field.predefined || ''
				),
				renderFieldHelp( field )
			);
		}

		if ( ftype === 'fdropdown' ) {
			var firstOpt = ( Array.isArray( field.choices ) && field.choices.length > 0 )
				? field.choices[ 0 ]
				: __( 'Select a choice', 'appointment-hour-booking' );
			return el(
				'div',
				{ key: key, style: { marginBottom: '12px' } },
				renderFieldLabel( field ),
				el(
					'div',
					{
						style: Object.assign( {}, inputBaseStyle, {
							width: sizeWidth( field.size ),
							display: 'flex',
							justifyContent: 'space-between',
							alignItems: 'center'
						} )
					},
					el( 'span', { style: { overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } }, firstOpt ),
					el( 'span', { style: { color: '#646970', fontSize: '11px', marginLeft: '8px' } }, '▾' )
				),
				renderFieldHelp( field )
			);
		}

		if ( ftype === 'fradio' || ftype === 'fcheck' ) {
			var isRadio     = ( ftype === 'fradio' );
			var choicesList = ( Array.isArray( field.choices ) && field.choices.length > 0 )
				? field.choices.slice( 0, 6 )
				: [ __( 'Option 1', 'appointment-hour-booking' ) ];
			var remaining   = Math.max( 0, ( field.totalChoices || choicesList.length ) - choicesList.length );
			var isInline    = ( field.layout === 'side_by_side' || field.layout === 'two_column' || field.layout === 'three_column' );

			return el(
				'div',
				{ key: key, style: { marginBottom: '12px' } },
				renderFieldLabel( field ),
				el(
					'div',
					{
						style: {
							display: 'flex',
							flexDirection: isInline ? 'row' : 'column',
							flexWrap: 'wrap',
							gap: isInline ? '6px 16px' : '5px'
						}
					},
					choicesList.map( function( choiceText, cIdx ) {
						return el(
							'div',
							{ key: 'c-' + cIdx, style: { display: 'flex', alignItems: 'center', gap: '7px', fontSize: '13px', color: '#1d2327' } },
							el( 'span', {
								style: {
									display: 'inline-block',
									width: '13px',
									height: '13px',
									border: '1px solid #8c8f94',
									borderRadius: isRadio ? '50%' : '2px',
									backgroundColor: '#ffffff',
									flexShrink: 0
								}
							} ),
							el( 'span', null, choiceText )
						);
					} )
				),
				remaining > 0 && el(
					'div',
					{ style: { fontSize: '11px', color: '#646970', marginTop: '4px' } },
					'+' + remaining + ' ' + __( 'more options', 'appointment-hour-booking' )
				),
				renderFieldHelp( field )
			);
		}

		if ( ftype === 'fPhone' ) {
			var segments = String( field.dformat || '### ### ####' ).trim().split( /\s+/ );
			return el(
				'div',
				{ key: key, style: { marginBottom: '12px' } },
				renderFieldLabel( field ),
				el(
					'div',
					{ style: { display: 'flex', gap: '6px', flexWrap: 'wrap' } },
					segments.map( function( seg, sIdx ) {
						return el(
							'div',
							{
								key: 'p-' + sIdx,
								style: Object.assign( {}, inputBaseStyle, {
									width: Math.max( 48, seg.length * 14 + 18 ) + 'px',
									color: '#8c8f94',
									textAlign: 'center'
								} )
							},
							seg
						);
					} )
				),
				renderFieldHelp( field )
			);
		}

		if ( ftype === 'fdate' ) {
			return el(
				'div',
				{ key: key, style: { marginBottom: '12px' } },
				renderFieldLabel( field ),
				el(
					'div',
					{ style: { display: 'flex', gap: '8px', flexWrap: 'wrap', alignItems: 'center' } },
					field.showDatepicker !== false && el(
						'div',
						{ style: Object.assign( {}, inputBaseStyle, { width: sizeWidth( field.size ), maxWidth: '220px', color: '#8c8f94' } ) },
						field.predefined || field.dformat || 'mm/dd/yyyy'
					),
					field.showTimepicker && el(
						'div',
						{ style: Object.assign( {}, inputBaseStyle, { width: '90px', color: '#8c8f94', textAlign: 'center' } ) },
						'09 : 00'
					)
				),
				renderFieldHelp( field )
			);
		}

		if ( ftype === 'ffile' ) {
			return el(
				'div',
				{ key: key, style: { marginBottom: '12px' } },
				renderFieldLabel( field ),
				el(
					'div',
					{ style: Object.assign( {}, inputBaseStyle, { width: sizeWidth( field.size ), display: 'flex', alignItems: 'center', gap: '8px' } ) },
					el( 'span', {
						style: {
							padding: '2px 8px',
							backgroundColor: '#f0f0f1',
							border: '1px solid #c3c4c7',
							borderRadius: '3px',
							fontSize: '12px',
							color: '#1d2327'
						}
					}, __( 'Choose File', 'appointment-hour-booking' ) ),
					el( 'span', { style: { fontSize: '12px', color: '#8c8f94' } }, __( 'No file chosen', 'appointment-hour-booking' ) )
				),
				renderFieldHelp( field )
			);
		}

		var placeholderText = field.predefined || '';
		if ( ! placeholderText ) {
			if ( ftype === 'femail' ) {
				placeholderText = 'name@example.com';
			} else if ( ftype === 'fpassword' ) {
				placeholderText = '••••••••';
			} else if ( ftype === 'fnumber' ) {
				placeholderText = '0';
			}
		}

		return el(
			'div',
			{ key: key, style: { marginBottom: '12px' } },
			renderFieldLabel( field ),
			el(
				'div',
				{
					style: Object.assign( {}, inputBaseStyle, {
						width: sizeWidth( field.size ),
						color: '#8c8f94'
					} )
				},
				placeholderText
			),
			renderFieldHelp( field )
		);
	}

	function renderVisualPreview( preview ) {
		var fields = Array.isArray( preview.fields ) ? preview.fields : [];

		return el(
			'div',
			{
				'aria-hidden': 'true',
				style: {
					pointerEvents: 'none',
					userSelect: 'none',
					padding: '18px 20px',
					backgroundColor: '#fafafa',
					borderTop: '1px solid #e2e4e7'
				}
			},
			( preview.title || preview.description ) && el(
				'div',
				{ style: { marginBottom: '14px', paddingBottom: '10px', borderBottom: '1px solid #e2e4e7' } },
				preview.title && el(
					'div',
					{ style: { fontSize: '18px', fontWeight: 700, color: '#1d2327', marginBottom: preview.description ? '4px' : '0' } },
					preview.title
				),
				preview.description && el(
					'div',
					{ style: { fontSize: '13px', color: '#50575e', lineHeight: '1.45' } },
					preview.description
				)
			),
			fields.map( function( field, idx ) {
				return renderPreviewField( field, preview, idx );
			} ),
			// CAPTCHA indicator (excludes actual CAPTCHA image/input from editor)
			preview.captchaEnabled && el(
				'div',
				{
					style: {
						display: 'flex',
						alignItems: 'center',
						gap: '10px',
						marginTop: '6px',
						marginBottom: '14px',
						padding: '9px 12px',
						borderRadius: '5px',
						border: '1px solid #b8dec5',
						backgroundColor: '#edfaef',
						color: '#1e4620',
						fontSize: '12px',
						lineHeight: '1.4'
					}
				},
				el( ShieldIcon ),
				el(
					'div',
					null,
					el( 'strong', { style: { marginRight: '6px' } }, __( 'CAPTCHA Enabled:', 'appointment-hour-booking' ) ),
					el( 'span', null, __( 'Security code verification will appear here on the live booking form.', 'appointment-hour-booking' ) )
				)
			),
			el(
				'div',
				{ style: { marginTop: '4px' } },
				el(
					'span',
					{
						style: {
							display: 'inline-block',
							padding: '8px 20px',
							borderRadius: '4px',
							backgroundColor: '#2271b1',
							color: '#ffffff',
							fontSize: '13px',
							fontWeight: 600
						}
					},
					preview.submitLabel || __( 'Submit', 'appointment-hour-booking' )
				)
			)
		);
	}

	registerBlockType( 'cpapphourbk/form-rendering', {
		apiVersion: 3,
		title: __( 'Appointment Hour Booking', 'appointment-hour-booking' ),
		description: __( 'Embed an Appointment Hour Booking calendar and form.', 'appointment-hour-booking' ),
		icon: 'calendar-alt',
		category: 'cpapphourbk',
		keywords: [
			__( 'booking', 'appointment-hour-booking' ),
			__( 'appointment', 'appointment-hour-booking' ),
			__( 'calendar', 'appointment-hour-booking' )
		],
		supports: {
			html: false,
			align: [ 'wide', 'full' ]
		},
		attributes: {
			formId: {
				type: 'string',
				default: ''
			},
			instanceId: {
				type: 'string',
				default: ''
			}
		},
		example: {
			attributes: {
				formId: formsList.length > 0 ? formsList[ 0 ].value : ''
			}
		},

		edit: function( props ) {
			var attributes     = props.attributes;
			var setAttributes  = props.setAttributes;
			var blockProps     = useBlockProps ? useBlockProps() : { className: props.className || '' };
			var currentFormId  = attributes.formId ? String( attributes.formId ) : '';
			var previewState   = useState( true );
			var showPreview    = previewState[ 0 ];
			var setShowPreview = previewState[ 1 ];

			useEffect( function() {
				if ( ! currentFormId && formsList.length > 0 ) {
					setAttributes( { formId: formsList[ 0 ].value } );
				}
			}, [] );

			var selectedForm = null;
			for ( var i = 0; i < formsList.length; i++ ) {
				if ( formsList[ i ].value === currentFormId ) {
					selectedForm = formsList[ i ];
					break;
				}
			}

			var formPreview    = ( selectedForm && previews[ selectedForm.value ] ) ? previews[ selectedForm.value ] : null;
			var editFormUrl    = ( adminUrl && selectedForm ) ? adminUrl + '?page=cp_apphourbooking&cal=' + encodeURIComponent( selectedForm.value ) : '';
			var manageFormsUrl = adminUrl ? adminUrl + '?page=cp_apphourbooking' : '';
			var missingForm    = currentFormId !== '' && ! selectedForm;

			var inspector = el(
				InspectorControls,
				{ key: 'ahb-inspector' },
				el(
					PanelBody,
					{
						title: __( 'Booking Form Settings', 'appointment-hour-booking' ),
						initialOpen: true
					},
					el( SelectControl, {
						label: __( 'Booking Form', 'appointment-hour-booking' ),
						value: selectedForm ? selectedForm.value : '',
						options: selectOptions,
						onChange: function( newVal ) {
							setAttributes( { formId: String( newVal || '' ) } );
						}
					} ),
					el( ToggleControl, {
						label: __( 'Show visual form preview', 'appointment-hour-booking' ),
						checked: showPreview,
						onChange: function( val ) {
							setShowPreview( !! val );
						}
					} ),
					formPreview && el(
						'div',
						{ style: { fontSize: '12px', color: '#50575e', marginBottom: '12px' } },
						el( 'strong', null, __( 'CAPTCHA:', 'appointment-hour-booking' ) + ' ' ),
						formPreview.captchaEnabled
							? __( 'Enabled (shown on live form)', 'appointment-hour-booking' )
							: __( 'Disabled', 'appointment-hour-booking' )
					),
					editFormUrl && el(
						Button,
						{
							variant: 'secondary',
							href: editFormUrl,
							target: '_blank',
							rel: 'noopener noreferrer'
						},
						__( 'Edit Form Settings', 'appointment-hour-booking' )
					)
				),
				el(
					PanelBody,
					{
						title: __( 'Help & Support', 'appointment-hour-booking' ),
						initialOpen: false
					},
					el(
						'p',
						{ style: { marginTop: 0 } },
						__( 'Need assistance configuring your booking form?', 'appointment-hour-booking' )
					),
					el(
						Button,
						{
							variant: 'link',
							href: 'https://apphourbooking.dwbooster.com/contact-us',
							target: '_blank',
							rel: 'noopener noreferrer'
						},
						__( 'Contact Support', 'appointment-hour-booking' )
					)
				)
			);

			if ( formsList.length === 0 ) {
				return el(
					Fragment,
					null,
					inspector,
					el(
						'div',
						blockProps,
						el(
							'div',
							{
								style: {
									padding: '24px 20px',
									border: '1px solid #dcdcde',
									borderRadius: '6px',
									backgroundColor: '#f6f7f7',
									fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif'
								}
							},
							el(
								'div',
								{ style: { display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' } },
								el( CalendarIcon ),
								el( 'strong', { style: { fontSize: '15px', color: '#1d2327' } }, __( 'Appointment Hour Booking', 'appointment-hour-booking' ) )
							),
							el(
								'p',
								{ style: { margin: '0 0 12px', color: '#50575e', fontSize: '13px' } },
								__( 'No booking forms found. Create a booking form first to embed it here.', 'appointment-hour-booking' )
							),
							manageFormsUrl && el(
								Button,
								{
									variant: 'primary',
									href: manageFormsUrl,
									target: '_blank',
									rel: 'noopener noreferrer'
								},
								__( 'Create Booking Form', 'appointment-hour-booking' )
							)
						)
					)
				);
			}

			return el(
				Fragment,
				null,
				inspector,
				el(
					'div',
					blockProps,
					el(
						'div',
						{
							style: {
								border: '1px solid #c3c4c7',
								borderRadius: '6px',
								backgroundColor: '#ffffff',
								overflow: 'hidden',
								fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif'
							}
						},
						el(
							'div',
							{
								style: {
									display: 'flex',
									alignItems: 'center',
									justifyContent: 'space-between',
									gap: '10px',
									flexWrap: 'wrap',
									padding: '10px 14px',
									backgroundColor: '#ffffff'
								}
							},
							el(
								'div',
								{ style: { display: 'flex', alignItems: 'center', gap: '8px', flex: '1 1 220px', minWidth: '180px' } },
								el( CalendarIcon ),
								el(
									'span',
									{ style: { fontSize: '13px', fontWeight: 600, color: '#1d2327', whiteSpace: 'nowrap' } },
									__( 'Appointment Hour Booking', 'appointment-hour-booking' )
								),
								el(
									'select',
									{
										'aria-label': __( 'Select Booking Form', 'appointment-hour-booking' ),
										value: selectedForm ? selectedForm.value : '',
										onChange: function( evt ) {
											setAttributes( { formId: String( evt.target.value || '' ) } );
										},
										style: {
											flex: '1 1 140px',
											maxWidth: '260px',
											minHeight: '30px',
											padding: '2px 24px 2px 8px',
											fontSize: '13px',
											border: '1px solid #8c8f94',
											borderRadius: '4px',
											backgroundColor: '#ffffff',
											color: '#1d2327'
										}
									},
									selectOptions.map( function( opt ) {
										return el( 'option', { key: 'opt-' + opt.value, value: opt.value }, opt.label );
									} )
								)
							),
							el(
								'div',
								{ style: { display: 'flex', alignItems: 'center', gap: '6px' } },
								formPreview && el(
									Button,
									{
										variant: 'tertiary',
										size: 'small',
										onClick: function() {
											setShowPreview( ! showPreview );
										}
									},
									showPreview ? __( 'Hide Preview', 'appointment-hour-booking' ) : __( 'Show Preview', 'appointment-hour-booking' )
								),
								editFormUrl && el(
									Button,
									{
										variant: 'secondary',
										size: 'small',
										href: editFormUrl,
										target: '_blank',
										rel: 'noopener noreferrer'
									},
									__( 'Edit Form', 'appointment-hour-booking' )
								)
							)
						),
						missingForm && el(
							'div',
							{ style: { padding: '0 14px 12px' } },
							el(
								Notice,
								{ status: 'warning', isDismissible: false },
								__( 'The previously selected booking form (ID ', 'appointment-hour-booking' ) + currentFormId + __( ') no longer exists. Please select another form.', 'appointment-hour-booking' )
							)
						),
						formPreview && showPreview && renderVisualPreview( formPreview ),
						( ! formPreview || ! showPreview ) && el(
							'div',
							{
								style: {
									padding: '10px 14px',
									borderTop: '1px solid #e2e4e7',
									backgroundColor: '#f6f7f7',
									fontSize: '12px',
									color: '#50575e',
									display: 'flex',
									alignItems: 'center',
									justifyContent: 'space-between',
									flexWrap: 'wrap',
									gap: '8px'
								}
							},
							el(
								'span',
								null,
								selectedForm
									? __( 'Booking form ready — live interactive calendar renders on the published page.', 'appointment-hour-booking' )
									: __( 'Choose a booking form above to preview and embed it.', 'appointment-hour-booking' )
							),
							formPreview && formPreview.captchaEnabled && el(
								'span',
								{ style: { display: 'inline-flex', alignItems: 'center', gap: '5px', color: '#1e6e3e', fontWeight: 600 } },
								el( ShieldIcon ),
								__( 'CAPTCHA Enabled', 'appointment-hour-booking' )
							)
						)
					)
				)
			);
		},

		save: function() {
			return null;
		}
	} );
} )( window.wp );
