/**
 * Next Custom Fields: ease-of-use additions on the plugin screens.
 *  - Template gallery (field groups list / "+ New" menu)
 *  - One-click location presets
 *  - "Code" dialog with template snippets for a field or a whole options page
 */
( function ( $ ) {
	'use strict';

	const data = window.nextcfUx || {};
	const i18n = data.i18n || {};
	const FIELD = '.next-custom-fields-field-object';

	/* ------------------------------------------------------------ Helpers */

	/**
	 * Elements matching selector that belong to $field itself (not to a nested sub field).
	 *
	 * @param {jQuery} $field Field object.
	 * @param {string} selector Selector.
	 * @return {jQuery}
	 */
	function own( $field, selector ) {
		return $field.find( selector ).filter( function () {
			return $( this ).closest( FIELD )[ 0 ] === $field[ 0 ];
		} );
	}

	/**
	 * Value of one of the field's own settings.
	 *
	 * @param {jQuery} $field Field object.
	 * @param {string} name Setting name.
	 * @return {string}
	 */
	function setting( $field, name ) {
		const $row = own( $field, '.next-custom-fields-field-setting-' + name ).first();
		if ( ! $row.length ) {
			return '';
		}
		const $checked = $row.find( 'input[type="radio"]:checked' );
		if ( $checked.length ) {
			return String( $checked.val() );
		}
		const $checkbox = $row.find( 'input[type="checkbox"]' );
		if ( $checkbox.length && ! $row.find( 'input[type="text"], select, textarea' ).length ) {
			return $checkbox.is( ':checked' ) ? '1' : '';
		}
		const $input = $row.find( 'select, input[type="text"], input[type="number"], textarea' ).first();
		return $input.length ? String( $input.val() || '' ) : '';
	}

	/**
	 * Summary of a field object: label, name, type, return format, children, layouts.
	 *
	 * @param {jQuery} $field Field object.
	 * @return {Object}
	 */
	function describe( $field ) {
		const type = setting( $field, 'type' ) || String( $field.attr( 'data-type' ) || 'text' );
		const info = {
			label: setting( $field, 'label' ),
			name: setting( $field, 'name' ),
			type,
			returnFormat: setting( $field, 'return_format' ),
			multiple: '1' === setting( $field, 'multiple' ),
			children: [],
			layouts: [],
		};

		if ( 'flexible_content' !== type ) {
			// Direct sub fields (repeater / group): nearest parent field object is this one.
			$field.find( FIELD ).each( function () {
				const $child = $( this );
				if ( $child.parent().closest( FIELD )[ 0 ] === $field[ 0 ] ) {
					info.children.push( describe( $child ) );
				}
			} );
		} else {
			// Flexible content: sub fields grouped per layout.
			own( $field, '.next-custom-fields-fc-layout' ).each( function () {
				const $layout = $( this );
				const name = String( $layout.find( 'input[name$="[name]"]' ).filter( function () {
					return $( this ).closest( FIELD )[ 0 ] === $field[ 0 ];
				} ).first().val() || '' );
				const subs = [];
				$layout.find( FIELD ).each( function () {
					const $child = $( this );
					if ( $child.parent().closest( FIELD )[ 0 ] === $field[ 0 ] ) {
						subs.push( describe( $child ) );
					}
				} );
				if ( name ) {
					info.layouts.push( { name, children: subs } );
				}
			} );
		}

		return info;
	}

	/* ------------------------------------------------------------ Snippets */

	/**
	 * PHP snippet(s) for a field.
	 *
	 * @param {Object} f Field summary (see describe()).
	 * @param {Object} ctx { sub: bool, id: string } – sub field context and post id argument.
	 * @param {string} indent Indentation.
	 * @return {string}
	 */
	function snippet( f, ctx, indent ) {
		indent = indent || '';
		const n = f.name;
		const get = ctx.sub ? `nextcf_get_sub_field( '${ n }' )` : `nextcf_get_field( '${ n }'${ ctx.id } )`;
		const rows = ( name ) => ( ctx.sub ? `nextcf_have_rows( '${ name }' )` : `nextcf_have_rows( '${ name }'${ ctx.id } )` );
		const v = '$' + ( n.replace( /[^a-zA-Z0-9_]/g, '_' ) || 'value' );
		const lines = [];
		const add = ( text ) => text.split( '\n' ).forEach( ( l ) => lines.push( indent + l ) );

		switch ( f.type ) {
			case 'text':
			case 'number':
			case 'range':
			case 'password':
			case 'date_picker':
			case 'date_time_picker':
			case 'time_picker':
				add( `<?php echo esc_html( ${ get } ); ?>` );
				break;

			case 'textarea':
			case 'wysiwyg':
				add( `<?php echo wp_kses_post( ${ get } ); ?>` );
				break;

			case 'email':
				add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<a href="mailto:<?php echo esc_attr( antispambot( ${ v } ) ); ?>"><?php echo esc_html( antispambot( ${ v } ) ); ?></a>\n<?php endif; ?>` );
				break;

			case 'url':
			case 'page_link':
				add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<a href="<?php echo esc_url( ${ v } ); ?>"><?php echo esc_html( ${ v } ); ?></a>\n<?php endif; ?>` );
				break;

			case 'oembed':
				add( `<?php echo ${ get }; // phpcs:ignore -- oEmbed HTML from WordPress. ?>` );
				break;

			case 'color_picker':
				add( `<div style="background-color: <?php echo esc_attr( ${ get } ); ?>;"></div>` );
				break;

			case 'image':
				if ( 'url' === f.returnFormat ) {
					add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<img src="<?php echo esc_url( ${ v } ); ?>" alt="">\n<?php endif; ?>` );
				} else if ( 'id' === f.returnFormat ) {
					add( `<?php echo wp_get_attachment_image( ${ get }, 'large' ); ?>` );
				} else {
					add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<?php echo wp_get_attachment_image( ${ v }['ID'], 'large' ); ?>\n<?php endif; ?>` );
				}
				break;

			case 'file':
				if ( 'url' === f.returnFormat ) {
					add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<a href="<?php echo esc_url( ${ v } ); ?>" download><?php esc_html_e( 'Download' ); ?></a>\n<?php endif; ?>` );
				} else if ( 'id' === f.returnFormat ) {
					add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<a href="<?php echo esc_url( wp_get_attachment_url( ${ v } ) ); ?>" download><?php echo esc_html( get_the_title( ${ v } ) ); ?></a>\n<?php endif; ?>` );
				} else {
					add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<a href="<?php echo esc_url( ${ v }['url'] ); ?>" download><?php echo esc_html( ${ v }['filename'] ); ?></a>\n<?php endif; ?>` );
				}
				break;

			case 'gallery':
				add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<div class="gallery">\n\t\t<?php foreach ( ${ v } as $image ) : ?>\n\t\t\t<?php echo wp_get_attachment_image( ${ 'id' === f.returnFormat ? '$image' : "$image['ID']" }, 'medium' ); ?>\n\t\t<?php endforeach; ?>\n\t</div>\n<?php endif; ?>` );
				break;

			case 'select':
			case 'checkbox':
			case 'radio':
			case 'button_group': {
				const many = 'checkbox' === f.type || ( 'select' === f.type && f.multiple );
				const pick = 'array' === f.returnFormat ? "['label']" : '';
				if ( many ) {
					add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<ul>\n\t\t<?php foreach ( ${ v } as $item ) : ?>\n\t\t\t<li><?php echo esc_html( $item${ pick } ); ?></li>\n\t\t<?php endforeach; ?>\n\t</ul>\n<?php endif; ?>` );
				} else {
					add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<?php echo esc_html( ${ v }${ pick } ); ?>\n<?php endif; ?>` );
				}
				break;
			}

			case 'true_false':
				add( `<?php if ( ${ get } ) : ?>\n\t<!-- Shown when "${ f.label || n }" is on. -->\n<?php endif; ?>` );
				break;

			case 'link':
				if ( 'url' === f.returnFormat ) {
					add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<a href="<?php echo esc_url( ${ v } ); ?>"><?php echo esc_html( ${ v } ); ?></a>\n<?php endif; ?>` );
				} else {
					add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<a href="<?php echo esc_url( ${ v }['url'] ); ?>" target="<?php echo esc_attr( ${ v }['target'] ? ${ v }['target'] : '_self' ); ?>"><?php echo esc_html( ${ v }['title'] ); ?></a>\n<?php endif; ?>` );
				}
				break;

			case 'post_object':
			case 'relationship': {
				const many = 'relationship' === f.type || f.multiple;
				if ( many ) {
					add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<ul>\n\t\t<?php foreach ( ${ v } as $related ) : ?>\n\t\t\t<li><a href="<?php echo esc_url( get_permalink( $related ) ); ?>"><?php echo esc_html( get_the_title( $related ) ); ?></a></li>\n\t\t<?php endforeach; ?>\n\t</ul>\n<?php endif; ?>` );
				} else {
					add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<a href="<?php echo esc_url( get_permalink( ${ v } ) ); ?>"><?php echo esc_html( get_the_title( ${ v } ) ); ?></a>\n<?php endif; ?>` );
				}
				break;
			}

			case 'taxonomy':
				add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<?php foreach ( (array) ${ v } as $term ) : ?>\n\t\t<a href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( is_object( $term ) ? $term->name : get_term( $term )->name ); ?></a>\n\t<?php endforeach; ?>\n<?php endif; ?>` );
				break;

			case 'user':
				add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<?php echo esc_html( is_array( ${ v } ) ? ${ v }['display_name'] : get_the_author_meta( 'display_name', ${ v } ) ); ?>\n<?php endif; ?>` );
				break;

			case 'google_map':
				add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>\n\t<div class="map" data-lat="<?php echo esc_attr( ${ v }['lat'] ); ?>" data-lng="<?php echo esc_attr( ${ v }['lng'] ); ?>"></div>\n<?php endif; ?>` );
				break;

			case 'group':
				add( `<?php ${ v } = ${ get }; ?>\n<?php if ( ${ v } ) : ?>` );
				( f.children.length ? f.children : [ { name: 'sub_field_name' } ] ).forEach( ( c ) => {
					add( `\t<?php echo esc_html( ${ v }['${ c.name }'] ); ?>` );
				} );
				add( '<?php endif; ?>' );
				break;

			case 'repeater':
				add( `<?php if ( ${ rows( n ) } ) : ?>\n\t<ul>\n\t\t<?php while ( ${ rows( n ) } ) : nextcf_the_row(); ?>\n\t\t\t<li>` );
				( f.children.length ? f.children : [ { name: 'sub_field_name', type: 'text' } ] ).forEach( ( c ) => {
					lines.push( snippet( c, { sub: true, id: '' }, indent + '\t\t\t\t' ) );
				} );
				add( `\t\t\t</li>\n\t\t<?php endwhile; ?>\n\t</ul>\n<?php endif; ?>` );
				break;

			case 'flexible_content': {
				add( `<?php while ( ${ rows( n ) } ) : nextcf_the_row(); ?>` );
				const layouts = f.layouts.length ? f.layouts : [ { name: 'layout_name', children: [] } ];
				layouts.forEach( ( layout, i ) => {
					add( `\t<?php ${ 0 === i ? 'if' : 'elseif' } ( '${ layout.name }' === nextcf_get_row_layout() ) : ?>\n\t\t<section class="section-${ layout.name.replace( /_/g, '-' ) }">` );
					layout.children.forEach( ( c ) => lines.push( snippet( c, { sub: true, id: '' }, indent + '\t\t\t' ) ) );
					add( '\t\t</section>' );
				} );
				add( '\t<?php endif; ?>\n<?php endwhile; ?>' );
				break;
			}

			case 'message':
			case 'accordion':
			case 'tab':
			case 'separator':
				add( `<?php // "${ f.label || f.type }" only organises the edit screen; it stores no value. ?>` );
				break;

			default:
				add( `<?php ${ v } = ${ get }; ?>` );
		}

		return lines.join( '\n' );
	}

	/* ------------------------------------------------------------ Dialog */

	let $dialog = null;

	/**
	 * Opens the code dialog.
	 *
	 * @param {string} title Title.
	 * @param {string} note Optional note.
	 * @param {string} code Code.
	 * @param {string} kicker Optional line above the title.
	 * @return {void}
	 */
	function openDialog( title, note, code, kicker ) {
		if ( ! $dialog ) {
			$dialog = $(
				'<div class="ncf-dialog" role="dialog" aria-modal="true" aria-labelledby="ncf-dialog-title" hidden>' +
					'<div class="ncf-dialog-backdrop" data-ncf-close></div>' +
					'<div class="ncf-dialog-panel">' +
						'<header><div><span class="ncf-dialog-kicker"></span><h2 id="ncf-dialog-title"></h2></div>' +
						'<button type="button" class="ncf-icon-btn" data-ncf-close><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button></header>' +
						'<p class="ncf-dialog-note" hidden></p>' +
						'<pre class="ncf-code"><code></code></pre>' +
						'<footer><button type="button" class="next-custom-fields-btn next-custom-fields-btn-sm ncf-copy"></button></footer>' +
					'</div>' +
				'</div>'
			).appendTo( document.body );
			$dialog.find( '[data-ncf-close]' ).attr( 'aria-label', i18n.close || 'Close' );
			$dialog.on( 'click', '[data-ncf-close]', closeDialog );
			$dialog.on( 'click', '.ncf-copy', function () {
				const $btn = $( this );
				const text = $dialog.find( 'code' ).text();
				const done = () => {
					$btn.text( i18n.copied || 'Copied!' );
					setTimeout( () => $btn.text( i18n.copy || 'Copy' ), 1600 );
				};
				if ( navigator.clipboard && window.isSecureContext ) {
					navigator.clipboard.writeText( text ).then( done );
				} else {
					const $tmp = $( '<textarea>' ).val( text ).css( { position: 'fixed', opacity: 0 } ).appendTo( document.body );
					$tmp[ 0 ].select();
					document.execCommand( 'copy' ); // eslint-disable-line no-restricted-syntax -- Fallback for http:// sites.
					$tmp.remove();
					done();
				}
			} );
		}

		$dialog.find( '.ncf-dialog-kicker' ).text( kicker || i18n.codeTitle || '' );
		$dialog.find( 'h2' ).text( title );
		$dialog.find( '.ncf-dialog-note' ).text( note || '' ).prop( 'hidden', ! note );
		$dialog.find( 'code' ).text( code );
		$dialog.find( '.ncf-copy' ).text( i18n.copy || 'Copy' );
		$dialog.prop( 'hidden', false );
		$( document.body ).addClass( 'ncf-dialog-open' );
		$dialog.find( '.ncf-copy' ).trigger( 'focus' );
	}

	/**
	 * Closes the code dialog.
	 *
	 * @return {void}
	 */
	function closeDialog() {
		if ( $dialog ) {
			$dialog.prop( 'hidden', true );
		}
		$( document.body ).removeClass( 'ncf-dialog-open' );
	}

	/* ------------------------------------------------------------ Code button */

	/**
	 * "%s" placeholders of a translated string.
	 *
	 * @param {string} text Text with %s / %1$s placeholders.
	 * @param {...string} args Values.
	 * @return {string}
	 */
	function format( text, ...args ) {
		let i = 0;
		return String( text || '' ).replace( /%(\d+\$)?s/g, ( m, pos ) => String( args[ pos ? parseInt( pos, 10 ) - 1 : i++ ] ?? '' ) );
	}

	/**
	 * PHP string literal (single quoted).
	 *
	 * @param {string} value Value.
	 * @return {string}
	 */
	function phpString( value ) {
		return "'" + String( value ).replace( /\\/g, '\\\\' ).replace( /'/g, "\\'" ) + "'";
	}

	/**
	 * Options page the field group is shown on (first "Options Page is …" rule), if any.
	 *
	 * @return {Object|null} { slug, title, storage }
	 */
	function optionsPageOfGroup() {
		const pages = data.optionsPages || {};
		let found = null;
		$( 'select[name*="[location]"][name$="[param]"]' ).each( function () {
			if ( found || 'options_page' !== $( this ).val() ) {
				return;
			}
			const base = String( this.name ).replace( /\[param\]$/, '' );
			const operator = $( '[name="' + base + '[operator]"]' ).val();
			const slug = String( $( '[name="' + base + '[value]"]' ).val() || '' );
			if ( '!=' === operator ) {
				return;
			}
			const page = pages[ slug ];
			found = page ? { slug, title: page.title, storage: page.storage } : { slug, title: slug, storage: 'option' };
		} );
		return found;
	}

	$( document ).on( 'click', '.ncf-code-field', function ( e ) {
		e.preventDefault();
		e.stopPropagation();

		const $field = $( this ).closest( FIELD );
		const info = describe( $field );
		if ( ! info.name ) {
			openDialog( info.label || '…', i18n.noName || '', '' );
			return;
		}

		const $parent = $field.parent().closest( FIELD );
		const isSub = $parent.length > 0;
		const page = optionsPageOfGroup();
		const ctx = { sub: isSub, id: page ? ', ' + phpString( page.storage ) : '' };
		const notes = [];

		if ( isSub ) {
			notes.push( ( i18n.subField || '' ) + ' ' + ( setting( $parent, 'name' ) || '' ) );
		}
		if ( page && ! isSub ) {
			notes.push( format( i18n.optionsHint, page.title, page.storage ) );
		}

		openDialog( ( info.label || info.name ) + ' · ' + info.type.replace( /_/g, ' ' ), notes.join( ' ' ), snippet( info, ctx, '' ) );
	} );

	/* ------------------------------------------------------------ Options page code */

	$( document ).on( 'click', '[data-ncf-options-code]', function ( e ) {
		e.preventDefault();
		e.stopPropagation();

		let page;
		try {
			page = JSON.parse( $( this ).attr( 'data-ncf-options-code' ) || '{}' );
		} catch ( err ) {
			return;
		}

		const id = ', ' + phpString( page.storage || 'option' );
		const groups = ( page.groups || [] ).filter( ( g ) => g.fields && g.fields.length );
		const blocks = [];

		groups.forEach( ( group ) => {
			if ( groups.length > 1 ) {
				blocks.push( `<?php // ${ i18n.groupTitle || 'Field group:' } ${ group.title.replace( /\?>/g, '' ) } ?>` );
			}
			group.fields.forEach( ( f ) => blocks.push( snippet( f, { sub: false, id }, '' ) ) );
		} );

		let note = format( i18n.optionsPage, page.storage );
		if ( ! blocks.length ) {
			note = i18n.optionsNone || '';
			blocks.push( `<?php echo esc_html( nextcf_get_field( 'field_name'${ id } ) ); ?>` );
		}

		openDialog( ( page.title || '' ) + ' · ' + ( i18n.pageTitle || 'Options page' ), note, blocks.join( '\n\n' ), i18n.codePageTitle );
	} );

	/* ------------------------------------------------------------ Location presets */

	/**
	 * Waits until fn() returns something truthy (max ~5s).
	 *
	 * @param {Function} fn Check.
	 * @param {Function} then Callback with the result.
	 * @return {void}
	 */
	function waitFor( fn, then ) {
		let tries = 0;
		const tick = () => {
			const result = fn();
			if ( result ) {
				then( result );
			} else if ( ++tries < 50 ) {
				setTimeout( tick, 100 );
			}
		};
		tick();
	}

	$( document ).on( 'click', '.ncf-location-presets .ncf-chip', function () {
		const $chip = $( this );
		const param = String( $chip.data( 'param' ) );
		const value = String( $chip.data( 'value' ) );
		// The location rules next to the chips (fields' conditional logic uses the same markup).
		const $groups = $chip.closest( '.next-custom-fields-input' ).find( '> .rule-groups' );
		// The chip sets the last rule (last row of the last rule group).
		const $rule = $groups.find( '.rule-group' ).last().find( 'tr[data-id]' ).last();
		if ( ! $rule.length ) {
			return;
		}

		const ruleId = $rule.attr( 'data-id' );
		const groupId = $rule.closest( '.rule-group' ).attr( 'data-id' );
		const findRule = () => $groups.find( `.rule-group[data-id="${ groupId }"] tr[data-id="${ ruleId }"]` );
		const setValue = ( $row ) => {
			$row.find( 'td.operator select' ).val( '==' ).trigger( 'change' );
			$row.find( 'td.value select' ).val( value ).trigger( 'change' );
			$( '.ncf-location-presets .ncf-chip' ).removeClass( 'is-active' );
			$chip.addClass( 'is-active' );
		};

		const $param = $rule.find( 'td.param select' );
		if ( $param.val() === param ) {
			setValue( $rule );
			return;
		}

		$param.val( param ).trigger( 'change' );
		waitFor(
			() => {
				const $row = findRule();
				return $row.find( 'td.param select' ).val() === param && $row.find( `td.value select option[value="${ CSS.escape( value ) }"]` ).length ? $row : null;
			},
			setValue
		);
	} );

	/* ------------------------------------------------------------ Templates gallery */

	/**
	 * Opens or closes the template gallery.
	 *
	 * @param {boolean} open Open?
	 * @return {void}
	 */
	function toggleTemplates( open ) {
		const $modal = $( '#ncf-templates' );
		if ( ! $modal.length ) {
			if ( open && data.templatesUrl ) {
				window.location.href = data.templatesUrl;
			}
			return;
		}
		$modal.prop( 'hidden', ! open );
		$( document.body ).toggleClass( 'ncf-dialog-open', open );
		if ( open ) {
			$modal.find( '.ncf-template-card' ).first().trigger( 'focus' );
		}
	}

	$( document ).on( 'click', '[data-ncf-open-templates]', function ( e ) {
		e.preventDefault();
		$( this ).closest( 'details' ).prop( 'open', false );
		toggleTemplates( true );
	} );

	$( document ).on( 'click', '[data-ncf-close-templates]', () => toggleTemplates( false ) );

	$( document ).on( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		if ( $dialog && ! $dialog.prop( 'hidden' ) ) {
			closeDialog();
		} else if ( $( '#ncf-templates' ).length && ! $( '#ncf-templates' ).prop( 'hidden' ) ) {
			toggleTemplates( false );
		}
		$( '.ncf-new-menu[open]' ).prop( 'open', false );
	} );

	// Close the "+ New" menu when clicking elsewhere.
	$( document ).on( 'click', function ( e ) {
		$( '.ncf-new-menu[open]' ).each( function () {
			if ( ! this.contains( e.target ) ) {
				this.open = false;
			}
		} );
	} );

	/* ------------------------------------------------------------ Init */

	/**
	 * Moves WordPress' "Screen Options" / "Help" toggles into the plugin toolbar (top of the page).
	 * The panels themselves stay where WordPress renders them; only the toggles move, and
	 * their event handlers move with them.
	 *
	 * @return {void}
	 */
	function moveScreenMetaLinks() {
		const $links = $( '#screen-meta-links' );
		const $toolbar = $( '.next-custom-fields-admin-toolbar .next-custom-fields-admin-toolbar-inner' ).first();
		if ( ! $links.length || ! $toolbar.length ) {
			return;
		}

		// The toolbar is hidden on small screens (<= 600px): keep the toggles in WordPress' own spot there.
		const small = window.matchMedia( '(max-width: 600px)' );
		const place = () => {
			if ( small.matches ) {
				$links.removeClass( 'ncf-screen-meta-links' );
				if ( $( '#screen-meta' ).length ) {
					$links.insertAfter( '#screen-meta' );
				} else {
					$links.prependTo( '#wpbody-content' );
				}
				return;
			}
			const $newMenu = $toolbar.children( '.ncf-new-menu' );
			if ( $newMenu.length ) {
				$links.insertBefore( $newMenu );
			} else {
				$links.appendTo( $toolbar );
			}
			$links.addClass( 'ncf-screen-meta-links' );
		};

		place();
		if ( small.addEventListener ) {
			small.addEventListener( 'change', place );
		}
	}

	/* ------------------------------------------------------------ Hide on screen (field group settings) */

	/**
	 * Turns the "Hide on screen" setting into a collapsible row that shows how many items are hidden.
	 *
	 * @return {void}
	 */
	function compactHideOnScreen() {
		const $field = $( '#next-custom-fields-field-group-options .ncf-gs-hide-on-screen' ).first();
		if ( ! $field.length || $field.hasClass( 'ncf-collapsible' ) ) {
			return;
		}

		const $head = $field.children( '.next-custom-fields-label' );
		const $input = $field.children( '.next-custom-fields-input' );
		// Show the help as text inside the row (it is a tooltip or a description in the header).
		const $tip = $head.find( '.next-custom-fields-tip' );
		const $desc = $head.find( 'p.description' ).first();
		const help = $tip.find( '[title]' ).attr( 'title' ) || $tip.find( '[data-tooltip]' ).attr( 'data-tooltip' ) || $desc.text();
		$tip.remove();
		$desc.remove();
		if ( help ) {
			$( '<p class="ncf-hide-help"></p>' ).text( help ).prependTo( $input );
		}

		const $count = $( '<span class="ncf-hide-count"></span>' );
		const $chevron = $( '<span class="ncf-hide-chevron dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>' );
		$head.find( 'label' ).first().after( $count );
		$head.append( $chevron ).attr( { role: 'button', tabindex: 0, 'aria-expanded': 'false' } );
		$field.addClass( 'ncf-collapsible' );

		const update = () => {
			const n = $input.find( 'input[type="checkbox"]:checked' ).not( '.next-custom-fields-checkbox-toggle input, [name$="[toggle]"]' ).filter( function () {
				return !! this.value && 'on' !== this.value;
			} ).length;
			$count.text( n ? format( i18n.hiddenCount, n ) : ( i18n.nothingHidden || '' ) ).toggleClass( 'has-items', n > 0 );
		};
		const toggle = () => {
			$field.toggleClass( 'is-open' );
			$head.attr( 'aria-expanded', $field.hasClass( 'is-open' ) ? 'true' : 'false' );
		};

		$head.on( 'click', function ( e ) {
			e.preventDefault();
			toggle();
		} );
		$head.on( 'keydown', function ( e ) {
			if ( 'Enter' === e.key || ' ' === e.key ) {
				e.preventDefault();
				toggle();
			}
		} );
		$input.on( 'change', 'input[type="checkbox"]', () => setTimeout( update ) );
		update();
	}

	$( function () {
		moveScreenMetaLinks();
		compactHideOnScreen();
		if ( ! $( '#ncf-templates' ).prop( 'hidden' ) && $( '#ncf-templates' ).length ) {
			$( document.body ).addClass( 'ncf-dialog-open' );
		}
	} );
}( jQuery ) );
