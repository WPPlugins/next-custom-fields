/**
 * Next Custom Fields - Flexible Content field (edit screen).
 *
 * Markup contract (rendered by NextCF\Premium\FlexibleContent\FlexibleContentField):
 *   .next-custom-fields-flexible[data-min][data-max][data-key]
 *     .next-custom-fields-flexible-rows > .next-custom-fields-row.next-custom-fields-flexible-row[data-id][data-layout]
 *     .next-custom-fields-flexible-templates > .next-custom-fields-row.next-custom-fields-clone[data-layout]   (one per layout)
 *     .next-custom-fields-flexible-menu > button[data-layout][data-label][data-min][data-max]
 */
( function ( $, nextcf ) {
	'use strict';

	if ( ! nextcf || ! nextcf.Field ) {
		return;
	}

	const CLONE_INDEX = 'nextcfcloneindex';
	const common = window.nextcfPremium;

	const Flexible = nextcf.Field.extend( {
		type: 'flexible_content',

		events: {
			'click [data-event="open-layouts"]': 'onClickOpenMenu',
			'click [data-event="add-layout"]': 'onClickAddLayout',
			'click [data-event="duplicate-layout"]': 'onClickDuplicate',
			'click [data-event="remove-layout"]': 'onClickRemove',
			'click [data-event="collapse-layout"]': 'onClickCollapse',
			'keydown .next-custom-fields-flexible-menu': 'onMenuKeydown',
		},

		$control() {
			return this.$( '.next-custom-fields-flexible:first' );
		},

		$rowsWrap() {
			return this.$control().children( '.next-custom-fields-flexible-rows' );
		},

		$rows() {
			return this.$rowsWrap().children( '.next-custom-fields-row' );
		},

		$template( name ) {
			return this.$control().children( '.next-custom-fields-flexible-templates' ).children( '.next-custom-fields-row' ).filter( function () {
				return $( this ).attr( 'data-layout' ) === name;
			} );
		},

		/**
		 * This field's layout menu. It moves next to whichever button opened it, so a
		 * reference is kept instead of searching (which could find a nested field's menu).
		 *
		 * @return {jQuery} Menu.
		 */
		$menu() {
			if ( ! this.menuEl ) {
				this.menuEl = this.$control().children( '.next-custom-fields-flexible-menu' ).get( 0 ) || null;
			}
			return $( this.menuEl );
		},

		$footerButton() {
			return this.$control().children( '.next-custom-fields-flexible-footer' ).find( '[data-event="open-layouts"]' );
		},

		getMin() {
			return parseInt( this.$control().attr( 'data-min' ), 10 ) || 0;
		},

		getMax() {
			return parseInt( this.$control().attr( 'data-max' ), 10 ) || 0;
		},

		count( name ) {
			const $rows = this.$rows();
			return name ? $rows.filter( ( i, el ) => $( el ).attr( 'data-layout' ) === name ).length : $rows.length;
		},

		layoutInfo( name ) {
			const $item = this.$menu().children( '[data-layout]' ).filter( ( i, el ) => $( el ).attr( 'data-layout' ) === name );
			return {
				label: $item.attr( 'data-label' ) || name,
				min: parseInt( $item.attr( 'data-min' ), 10 ) || 0,
				max: parseInt( $item.attr( 'data-max' ), 10 ) || 0,
			};
		},

		/**
		 * Reason a layout cannot be added (empty string when allowed).
		 *
		 * @param {string} name Layout name.
		 * @return {string} Message.
		 */
		addBlockedReason( name ) {
			const max = this.getMax();
			if ( max && this.count() >= max ) {
				return nextcf.__( 'This field allows at most {max} layouts.' ).replace( '{max}', max );
			}
			const info = this.layoutInfo( name );
			if ( info.max && this.count( name ) >= info.max ) {
				return nextcf.__( '"{label}" can be used at most {max} times.' ).replace( '{label}', info.label ).replace( '{max}', info.max );
			}
			return '';
		},

		/**
		 * Reason a section cannot be removed (empty string when allowed).
		 *
		 * @param {string} name Layout name of the section.
		 * @return {string} Message.
		 */
		removeBlockedReason( name ) {
			const min = this.getMin();
			if ( min && this.count() <= min ) {
				return nextcf.__( 'This field requires at least {min} layouts.' ).replace( '{min}', min );
			}
			const info = this.layoutInfo( name );
			if ( info.min && this.count( name ) <= info.min ) {
				return nextcf.__( '"{label}" must be used at least {min} times.' ).replace( '{label}', info.label ).replace( '{min}', info.min );
			}
			return '';
		},

		initialize() {
			this.$menu();
			this.addSortable();
			this.refresh();
		},

		addSortable() {
			const $wrap = this.$rowsWrap();
			if ( ! $wrap.length || ! $.fn.sortable || $wrap.hasClass( 'ui-sortable' ) ) {
				return;
			}

			$wrap.sortable( {
				items: '> .next-custom-fields-row',
				handle: '> .next-custom-fields-flexible-row-head > .next-custom-fields-flexible-row-handle',
				axis: 'y',
				forcePlaceholderSize: true,
				scroll: true,
				start: ( e, ui ) => nextcf.doAction( 'sortstart', ui.item, ui.placeholder ),
				stop: ( e, ui ) => {
					nextcf.doAction( 'sortstop', ui.item, ui.placeholder );
					this.refresh();
					common.markChanged( this.$control() );
				},
			} );
		},

		/*
		 * Layout menu
		 */
		onClickOpenMenu( e, $el ) {
			e.preventDefault();
			e.stopPropagation();

			const $menu = this.$menu();
			const isOpenHere = ! $menu.prop( 'hidden' ) && $menu.data( 'nextcfAnchor' ) === $el.get( 0 );
			this.closeMenu();
			if ( isOpenHere ) {
				return;
			}

			// Remember where to insert: above a row, or at the end.
			const $row = $el.closest( '.next-custom-fields-flexible-row' );
			$menu.data( 'nextcfBefore', $row.length && this.$rows().is( $row ) ? $row : null );
			$menu.data( 'nextcfAnchor', $el.get( 0 ) );

			$menu.children( '[data-layout]' ).each( ( i, item ) => {
				const blocked = this.addBlockedReason( $( item ).attr( 'data-layout' ) );
				$( item ).toggleClass( 'disabled', !! blocked ).attr( 'aria-disabled', blocked ? 'true' : 'false' ).attr( 'title', blocked );
			} );

			$menu.insertAfter( $el ).prop( 'hidden', false );
			$el.attr( 'aria-expanded', 'true' );
			$menu.children( '[data-layout]:not(.disabled):first' ).trigger( 'focus' );

			this.outsideHandler = ( event ) => {
				if ( ! $( event.target ).closest( $menu ).length ) {
					this.closeMenu();
				}
			};
			$( document ).on( 'mousedown' + this.menuNamespace(), this.outsideHandler );
		},

		/**
		 * Event namespace unique to this field instance.
		 *
		 * @return {string} Namespace.
		 */
		menuNamespace() {
			return '.nextcfFlexibleMenu' + this.cid;
		},

		closeMenu() {
			const $menu = this.$menu();
			if ( ! $menu.length ) {
				return;
			}
			$menu.prop( 'hidden', true ).appendTo( this.$control() );
			const anchor = $menu.data( 'nextcfAnchor' );
			if ( anchor ) {
				$( anchor ).attr( 'aria-expanded', 'false' );
			}
			$( document ).off( 'mousedown' + this.menuNamespace() );
		},

		onMenuKeydown( e ) {
			const $items = this.$menu().children( '[data-layout]:not(.disabled)' );
			const index = $items.index( document.activeElement );

			if ( 'Escape' === e.key ) {
				e.preventDefault();
				const anchor = this.$menu().data( 'nextcfAnchor' );
				this.closeMenu();
				if ( anchor ) {
					anchor.focus();
				}
			} else if ( 'ArrowDown' === e.key ) {
				e.preventDefault();
				$items.eq( ( index + 1 ) % $items.length ).trigger( 'focus' );
			} else if ( 'ArrowUp' === e.key ) {
				e.preventDefault();
				$items.eq( ( index - 1 + $items.length ) % $items.length ).trigger( 'focus' );
			}
		},

		onClickAddLayout( e, $el ) {
			e.preventDefault();
			const name = $el.attr( 'data-layout' );
			const blocked = this.addBlockedReason( name );
			const $menu = this.$menu();
			const $before = $menu.data( 'nextcfBefore' );
			const anchor = $menu.data( 'nextcfAnchor' );

			this.closeMenu();

			if ( blocked ) {
				common.notice( anchor ? $( anchor ) : this.$footerButton(), blocked );
				return;
			}

			const $row = this.add( name, $before );
			if ( $row ) {
				$row.find( ':input:visible:first' ).trigger( 'focus' );
			}
		},

		/*
		 * Section operations
		 */

		/**
		 * Adds a section of the given layout.
		 *
		 * @param {string}      name    Layout name.
		 * @param {jQuery|null} $before Insert before this section (null = at the end).
		 * @return {jQuery|false} New section.
		 */
		add( name, $before = null ) {
			this.closeMenu();
			const $template = this.$template( name );
			if ( ! $template.length ) {
				return false;
			}

			const $row = common.duplicateRow( {
				target: $template,
				key: this.get( 'key' ),
				search: CLONE_INDEX,
				insert: ( $new ) => {
					if ( $before && $before.length ) {
						$before.before( $new );
					} else {
						this.$rowsWrap().append( $new );
					}
				},
			} );

			this.refresh();
			common.markChanged( this.$control() );
			return $row;
		},

		onClickDuplicate( e, $el ) {
			e.preventDefault();
			// The menu may sit inside this section (opened from its "+" button): never copy it.
			this.closeMenu();
			const $row = this.rowOf( $el );
			if ( ! $row.length ) {
				return;
			}

			const blocked = this.addBlockedReason( $row.attr( 'data-layout' ) );
			if ( blocked ) {
				common.notice( $el, blocked );
				return;
			}

			common.duplicateRow( {
				target: $row,
				key: this.get( 'key' ),
				search: $row.attr( 'data-id' ),
				insert: ( $new ) => $row.after( $new ),
			} );

			this.refresh();
			common.markChanged( this.$control() );
		},

		onClickRemove( e, $el ) {
			e.preventDefault();
			this.closeMenu();
			const $row = this.rowOf( $el );
			if ( ! $row.length ) {
				return;
			}

			const blocked = this.removeBlockedReason( $row.attr( 'data-layout' ) );
			if ( blocked ) {
				common.notice( $el, blocked );
				return;
			}

			nextcf.newTooltip( {
				confirmRemove: true,
				text: nextcf.__( 'Remove this section?' ),
				target: $el,
				context: this,
				confirm: () => {
					nextcf.remove( {
						target: $row,
						endHeight: 0,
						complete: () => {
							this.refresh();
							common.markChanged( this.$control() );
						},
					} );
				},
			} );
		},

		onClickCollapse( e, $el ) {
			e.preventDefault();
			const $row = this.rowOf( $el );
			if ( ! $row.length ) {
				return;
			}

			const collapsed = ! $row.hasClass( '-collapsed' );
			$row.toggleClass( '-collapsed', collapsed );
			$el.attr( 'aria-expanded', collapsed ? 'false' : 'true' );
			if ( ! collapsed ) {
				nextcf.doAction( 'show', $row, 'collapse' );
			}
		},

		/**
		 * The section of ours that contains $el.
		 *
		 * @param {jQuery} $el Element.
		 * @return {jQuery} Section.
		 */
		rowOf( $el ) {
			const rows = this.$rows().toArray();
			let $row = $el.closest( '.next-custom-fields-row' );
			while ( $row.length && ! rows.includes( $row.get( 0 ) ) ) {
				$row = $row.parent().closest( '.next-custom-fields-row' );
			}
			return $row;
		},

		refresh() {
			const count = this.count();
			const max = this.getMax();
			const $control = this.$control();

			this.$rows().each( ( index, row ) => {
				$( row ).find( '> .next-custom-fields-flexible-row-head .next-custom-fields-flexible-row-number' ).text( index + 1 );
			} );

			$control.toggleClass( '-empty', 0 === count );
			$control.toggleClass( '-max', !! max && count >= max );

			let text;
			if ( max ) {
				text = nextcf.__( '{count} of {max} sections' ).replace( '{count}', count ).replace( '{max}', max );
			} else {
				text = ( 1 === count ? nextcf.__( '{count} section' ) : nextcf.__( '{count} sections' ) ).replace( '{count}', count );
			}
			$control.children( '.next-custom-fields-flexible-footer' ).find( '.next-custom-fields-flexible-count' ).text( text );

			const full = !! max && count >= max;
			this.$footerButton().toggleClass( 'disabled', full ).attr( 'aria-disabled', full ? 'true' : 'false' );
		},
	} );

	nextcf.registerFieldType( Flexible );
}( window.jQuery, window.nextcf ) );
