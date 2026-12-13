/**
 * Next Custom Fields - Repeater field (edit screen).
 *
 * Built on the field framework's JS model (nextcf.Field). The framework itself uses jQuery,
 * so jQuery is used only where the framework API requires it.
 *
 * Markup contract (rendered by NextCF\Premium\Repeater\RepeaterField):
 *   .next-custom-fields-field-repeater > .next-custom-fields-input > .next-custom-fields-repeater[data-min][data-max][data-layout][data-key][data-row-label]
 *     .next-custom-fields-repeater-rows > .next-custom-fields-row[data-id] ... + .next-custom-fields-row.next-custom-fields-clone[data-id="nextcfcloneindex"]
 *     .next-custom-fields-repeater-footer > .next-custom-fields-repeater-count + a.next-custom-fields-button[data-event="add-row"]
 */
( function ( $, nextcf ) {
	'use strict';

	if ( ! nextcf || ! nextcf.Field ) {
		return;
	}

	const CLONE_INDEX = 'nextcfcloneindex';
	const common = window.nextcfPremium;

	const Repeater = nextcf.Field.extend( {
		type: 'repeater',

		events: {
			'click [data-event="add-row"]': 'onClickAdd',
			'click [data-event="duplicate-row"]': 'onClickDuplicate',
			'click [data-event="remove-row"]': 'onClickRemove',
			'click [data-event="collapse-row"]': 'onClickCollapse',
			'showField': 'onShow',
		},

		$control() {
			return this.$( '.next-custom-fields-repeater:first' );
		},

		$rowsWrap() {
			return this.$control().find( '.next-custom-fields-repeater-rows:first' );
		},

		$rows() {
			return this.$rowsWrap().children( '.next-custom-fields-row' ).not( '.next-custom-fields-clone' );
		},

		$clone() {
			return this.$rowsWrap().children( '.next-custom-fields-row.next-custom-fields-clone' );
		},

		$footerButton() {
			return this.$control().children( '.next-custom-fields-repeater-footer' ).find( '[data-event="add-row"]' );
		},

		/**
		 * True when the element belongs to this repeater (not to a nested one).
		 *
		 * @param {jQuery} $el Element.
		 * @return {boolean} Whether it is ours.
		 */
		owns( $el ) {
			return $el.closest( '.next-custom-fields-repeater' ).get( 0 ) === this.$control().get( 0 );
		},

		/**
		 * The row of ours that contains $el (or an empty set).
		 *
		 * @param {jQuery} $el Element inside a row.
		 * @return {jQuery} Row.
		 */
		rowOf( $el ) {
			const rows = this.$rows().toArray();
			let $row = $el.closest( '.next-custom-fields-row' );
			while ( $row.length && ! rows.includes( $row.get( 0 ) ) ) {
				$row = $row.parent().closest( '.next-custom-fields-row' );
			}
			return $row;
		},

		getMin() {
			return parseInt( this.$control().attr( 'data-min' ), 10 ) || 0;
		},

		getMax() {
			return parseInt( this.$control().attr( 'data-max' ), 10 ) || 0;
		},

		count() {
			return this.$rows().length;
		},

		canAdd() {
			const max = this.getMax();
			return ! max || this.count() < max;
		},

		canRemove() {
			return this.count() > this.getMin();
		},

		initialize() {
			this.addSortable();
			this.bindLabelUpdates();
			this.refresh();
		},

		/**
		 * Live row-label updates. Bound directly because the field model ignores events
		 * coming from inside sub fields (eventScope), which is where typing happens.
		 *
		 * @return {void}
		 */
		bindLabelUpdates() {
			this.$rowsWrap()
				.off( '.nextcfRepeaterLabel' )
				.on( 'input.nextcfRepeaterLabel change.nextcfRepeaterLabel', ( e ) => this.onInput( e ) );
		},

		onShow() {
			// Re-measure sortable helpers when a hidden tab/accordion becomes visible.
			this.refresh();
		},

		/*
		 * Sorting
		 */
		addSortable() {
			const $wrap = this.$rowsWrap();
			if ( ! $wrap.length || ! $.fn.sortable || $wrap.hasClass( 'ui-sortable' ) ) {
				return;
			}

			$wrap.sortable( {
				items: '> .next-custom-fields-row:not(.next-custom-fields-clone)',
				handle: '> .next-custom-fields-repeater-row-handle',
				axis: 'y',
				forceHelperSize: true,
				forcePlaceholderSize: true,
				scroll: true,
				helper: ( e, $item ) => {
					// Keep table cell widths while dragging.
					$item.children().each( function () {
						$( this ).width( $( this ).width() );
					} );
					return $item;
				},
				start: ( e, ui ) => {
					nextcf.doAction( 'sortstart', ui.item, ui.placeholder );
				},
				stop: ( e, ui ) => {
					ui.item.children().css( 'width', '' );
					nextcf.doAction( 'sortstop', ui.item, ui.placeholder );
					this.refresh();
					this.markChanged();
				},
			} );
		},

		/*
		 * Row operations
		 */

		/**
		 * Adds a new empty row.
		 *
		 * @param {jQuery|null} $before Insert before this row (null = at the end).
		 * @return {jQuery|false} New row.
		 */
		add( $before = null ) {
			if ( ! this.canAdd() ) {
				this.notice( this.$footerButton(), nextcf.__( 'Maximum rows reached ({max} rows)' ).replace( '{max}', this.getMax() ) );
				return false;
			}

			const $row = common.duplicateRow( {
				target: this.$clone(),
				key: this.get( 'key' ),
				search: CLONE_INDEX,
				insert: ( $new ) => {
					if ( $before && $before.length ) {
						$before.before( $new );
					} else {
						this.$clone().before( $new );
					}
				},
			} );

			$row.removeClass( '-collapsed' );
			this.refresh();
			this.markChanged();
			return $row;
		},

		/**
		 * Duplicates a row (inserted right after it).
		 *
		 * @param {jQuery} $row Row.
		 * @return {jQuery|false} Copy.
		 */
		duplicate( $row ) {
			if ( ! this.canAdd() ) {
				this.notice( $row.find( '[data-event="duplicate-row"]:first' ), nextcf.__( 'Maximum rows reached ({max} rows)' ).replace( '{max}', this.getMax() ) );
				return false;
			}

			const $copy = common.duplicateRow( {
				target: $row,
				key: this.get( 'key' ),
				search: $row.attr( 'data-id' ),
				insert: ( $new ) => $row.after( $new ),
			} );

			this.refresh();
			this.markChanged();
			return $copy;
		},

		/**
		 * Removes a row.
		 *
		 * @param {jQuery} $row Row.
		 * @return {void}
		 */
		remove( $row ) {
			nextcf.remove( {
				target: $row,
				endHeight: 0,
				complete: () => {
					this.refresh();
					this.markChanged();
				},
			} );
		},

		/**
		 * Collapses / expands a row.
		 *
		 * @param {jQuery}  $row      Row.
		 * @param {boolean} collapsed Force state (optional).
		 * @return {void}
		 */
		toggle( $row, collapsed ) {
			const isCollapsed = undefined === collapsed ? ! $row.hasClass( '-collapsed' ) : !! collapsed;
			$row.toggleClass( '-collapsed', isCollapsed );
			$row.find( '> .next-custom-fields-repeater-row-actions [data-event="collapse-row"]' ).attr( 'aria-expanded', isCollapsed ? 'false' : 'true' );
			if ( isCollapsed ) {
				this.updateLabel( $row );
			} else {
				// Let fields inside (e.g. maps, editors) re-measure.
				nextcf.doAction( 'show', $row, 'collapse' );
			}
		},

		/*
		 * Event handlers
		 */
		onClickAdd( e, $el ) {
			e.preventDefault();
			if ( ! this.owns( $el ) ) {
				return;
			}
			const $row = $el.closest( '.next-custom-fields-repeater-row-actions' ).length ? this.rowOf( $el ) : null;
			this.add( $row && $row.length ? $row : null );
		},

		onClickDuplicate( e, $el ) {
			e.preventDefault();
			if ( ! this.owns( $el ) ) {
				return;
			}
			const $row = this.rowOf( $el );
			if ( $row.length ) {
				this.duplicate( $row );
			}
		},

		onClickRemove( e, $el ) {
			e.preventDefault();
			if ( ! this.owns( $el ) ) {
				return;
			}

			const $row = this.rowOf( $el );
			if ( ! $row.length ) {
				return;
			}

			if ( ! this.canRemove() ) {
				this.notice( $el, nextcf.__( 'Minimum rows reached ({min} rows)' ).replace( '{min}', this.getMin() ) );
				return;
			}

			// Ask before deleting so rows are not removed by accident.
			nextcf.newTooltip( {
				confirmRemove: true,
				text: nextcf.__( 'Remove this row?' ),
				target: $el,
				context: this,
				confirm: () => this.remove( $row ),
			} );
		},

		onClickCollapse( e, $el ) {
			e.preventDefault();
			if ( ! this.owns( $el ) ) {
				return;
			}
			const $row = this.rowOf( $el );
			if ( $row.length ) {
				this.toggle( $row );
			}
		},

		onInput( e ) {
			const $target = $( e.target );
			if ( ! this.owns( $target ) ) {
				return;
			}
			const $row = this.rowOf( $target );
			if ( $row.length && this.$control().attr( 'data-row-label' ) ) {
				this.updateLabel( $row );
			}
		},

		/*
		 * UI state
		 */

		/**
		 * Updates numbering, counter, empty state and button states.
		 *
		 * @return {void}
		 */
		refresh() {
			const $control = this.$control();
			const count = this.count();
			const max = this.getMax();

			this.$rows().each( ( index, row ) => {
				const $row = $( row );
				$row.find( '> .next-custom-fields-repeater-row-handle .next-custom-fields-repeater-row-number' ).text( index + 1 );
				if ( $row.hasClass( '-collapsed' ) ) {
					this.updateLabel( $row, index );
				}
			} );

			$control.toggleClass( '-empty', 0 === count );
			$control.toggleClass( '-max', !! max && count >= max );
			$control.toggleClass( '-min', count <= this.getMin() );

			let text;
			if ( max ) {
				text = nextcf.__( '{count} of {max} rows' ).replace( '{count}', count ).replace( '{max}', max );
			} else {
				text = ( 1 === count ? nextcf.__( '{count} row' ) : nextcf.__( '{count} rows' ) ).replace( '{count}', count );
			}
			$control.children( '.next-custom-fields-repeater-footer' ).find( '.next-custom-fields-repeater-count' ).text( text );

			this.$footerButton().toggleClass( 'disabled', ! this.canAdd() ).attr( 'aria-disabled', this.canAdd() ? 'false' : 'true' );
		},

		/**
		 * Computes the collapsed-row label from the "row label" template.
		 *
		 * @param {jQuery} $row  Row.
		 * @param {number} index Optional row index.
		 * @return {void}
		 */
		updateLabel( $row, index ) {
			const position = undefined === index ? this.$rows().index( $row ) : index;
			const template = this.$control().attr( 'data-row-label' ) || nextcf.__( 'Row {index}' );

			let label = template.replace( /\{index\}/g, String( position + 1 ) );
			label = label.replace( /\{field:([A-Za-z0-9_\-]+)\}/g, ( match, name ) => {
				const $field = $row.find( `.next-custom-fields-field[data-name="${ name }"]` ).first();
				if ( ! $field.length ) {
					return '';
				}
				const field = nextcf.getField( $field );
				const value = field ? field.val() : '';
				return 'string' === typeof value || 'number' === typeof value ? String( value ) : '';
			} );

			// .text() escapes - the label is never treated as HTML.
			$row.find( '> .next-custom-fields-repeater-row-label, > .next-custom-fields-repeater-row-body > .next-custom-fields-repeater-row-label' ).first().text( label );
		},

		/**
		 * Short tooltip message.
		 *
		 * @param {jQuery} $target Anchor element.
		 * @param {string} text    Message.
		 * @return {void}
		 */
		notice( $target, text ) {
			common.notice( $target, text );
		},

		/**
		 * Tells WordPress the form has unsaved changes.
		 *
		 * @return {void}
		 */
		markChanged() {
			common.markChanged( this.$control() );
		},
	} );

	nextcf.registerFieldType( Repeater );
}( window.jQuery, window.nextcf ) );
