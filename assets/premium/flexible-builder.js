/**
 * Next Custom Fields - Flexible Content layouts builder (field group screen).
 *
 * Adds / deletes / reorders layouts inside a Flexible Content field's settings and keeps
 * each sub field's `parent_layout` in sync with the layout list it sits in.
 *
 * The field-group screen only saves fields that are marked as changed, so whenever a
 * field ends up in a different layout it is marked for a full settings save.
 */
( function ( $, nextcf ) {
	'use strict';

	if ( ! nextcf ) {
		return;
	}

	const TEMPLATE_KEY = 'layout_nextcftemplate';

	/** Field-object input prefix -> layout key, as rendered on page load. */
	const initialLayouts = new Map();

	const fieldObjectOf = ( $el ) => {
		const $object = $el.closest( '.next-custom-fields-field-object' );
		return $object.length && nextcf.getFieldObject ? nextcf.getFieldObject( $object ) : null;
	};

	/**
	 * Marks the Flexible Content field that owns $el as changed.
	 *
	 * @param {jQuery} $el Element inside the builder.
	 * @return {void}
	 */
	const markFieldChanged = ( $el ) => {
		const fieldObject = fieldObjectOf( $el.closest( '.next-custom-fields-fc-builder' ) );
		if ( fieldObject ) {
			fieldObject.save();
		}
	};

	/**
	 * Field objects that sit directly in a layout's field list.
	 *
	 * @param {jQuery} $layout Layout element.
	 * @return {jQuery} Field objects.
	 */
	const directFieldObjects = ( $layout ) => $layout.find( '.next-custom-fields-field-list:first' ).children( '.next-custom-fields-field-object' );

	/**
	 * Records which layout each sub field started in.
	 *
	 * @param {jQuery} $scope Element to scan.
	 * @return {void}
	 */
	const snapshot = ( $scope ) => {
		$scope.find( '.next-custom-fields-fc-builder-layouts > .next-custom-fields-fc-layout' ).each( function () {
			const $layout = $( this );
			const layoutKey = $layout.attr( 'data-layout-key' );
			directFieldObjects( $layout ).each( function () {
				const fieldObject = nextcf.getFieldObject( $( this ) );
				if ( fieldObject && ! initialLayouts.has( fieldObject.getInputName() ) ) {
					initialLayouts.set( fieldObject.getInputName(), layoutKey );
				}
			} );
		} );
	};

	/**
	 * Writes parent_layout for every sub field and marks moved/new ones for saving.
	 * Runs before the field-group screen strips inputs of unchanged fields.
	 *
	 * @return {void}
	 */
	const syncParentLayouts = () => {
		// Drop inputs written by an earlier (failed) submit: fields that have since left every
		// layout must not post an old layout key. Fields still in a layout get theirs back below.
		$( '.next-custom-fields-field-object > .meta > input.next-custom-fields-parent-layout' ).remove();

		$( '.next-custom-fields-fc-builder-layouts > .next-custom-fields-fc-layout' ).each( function () {
			const $layout = $( this );
			const layoutKey = $layout.attr( 'data-layout-key' );

			directFieldObjects( $layout ).each( function () {
				const fieldObject = nextcf.getFieldObject( $( this ) );
				if ( ! fieldObject ) {
					return;
				}

				const prefix = fieldObject.getInputName();
				const $meta = fieldObject.$el.children( '.meta' );
				const $input = $( '<input type="hidden" class="next-custom-fields-parent-layout" />' ).appendTo( $meta );
				$input.attr( 'name', `${ prefix }[parent_layout]` ).val( layoutKey );

				if ( initialLayouts.get( prefix ) !== layoutKey ) {
					fieldObject.save( 'settings' );
				}
			} );
		} );
	};

	/**
	 * Makes the layout list sortable (lazily, on first hover).
	 *
	 * @param {jQuery} $list Layout list.
	 * @return {void}
	 */
	const makeSortable = ( $list ) => {
		if ( ! $.fn.sortable || $list.hasClass( 'ui-sortable' ) ) {
			return;
		}
		$list.sortable( {
			items: '> .next-custom-fields-fc-layout',
			handle: '.next-custom-fields-fc-layout-handle',
			axis: 'y',
			forcePlaceholderSize: true,
			stop: ( e, ui ) => markFieldChanged( ui.item ),
		} );
	};

	const sanitizeName = ( value ) => String( value )
		.normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' )
		.toLowerCase()
		.replace( /[^a-z0-9_\-]+/g, '_' )
		.replace( /^[_\-]+|[_\-]+$/g, '' );

	/*
	 * Events (delegated, so builders rendered later by AJAX work too).
	 */
	$( document ).on( 'click', '.next-custom-fields-fc-builder [data-event="fc-add-layout"]', function ( e ) {
		e.preventDefault();
		const $builder = $( this ).closest( '.next-custom-fields-fc-builder' );
		const $template = $builder.children( '.next-custom-fields-fc-builder-template' ).children( '.next-custom-fields-fc-layout' );
		const newKey = nextcf.uniqid( 'layout_' );

		const $layout = nextcf.duplicate( {
			target: $template,
			search: TEMPLATE_KEY,
			replace: newKey,
			append: ( $el, $new ) => $builder.children( '.next-custom-fields-fc-builder-layouts' ).append( $new ),
		} );

		$layout.attr( 'data-layout-key', newKey );
		$layout.find( 'input[name$="[key]"]:first' ).val( newKey );
		$layout.find( '[data-fc-setting="label"]' ).trigger( 'focus' );
		markFieldChanged( $builder );
	} );

	$( document ).on( 'click', '.next-custom-fields-fc-builder [data-event="fc-delete-layout"]', function ( e ) {
		e.preventDefault();
		const $button = $( this );
		const $layout = $button.closest( '.next-custom-fields-fc-layout' );
		const $builder = $layout.closest( '.next-custom-fields-fc-builder' );

		nextcf.newTooltip( {
			confirmRemove: true,
			text: nextcf.strEscape( $button.text() ),
			target: $button,
			context: this,
			confirm: () => {
				// Delete the layout's fields through the field-group screen so they are removed on save.
				directFieldObjects( $layout ).each( function () {
					const fieldObject = nextcf.getFieldObject( $( this ) );
					if ( fieldObject ) {
						fieldObject.delete( { animate: false } );
					}
				} );
				$layout.remove();
				markFieldChanged( $builder );
			},
		} );
	} );

	$( document ).on( 'mouseenter', '.next-custom-fields-fc-builder .next-custom-fields-fc-layout-handle', function () {
		makeSortable( $( this ).closest( '.next-custom-fields-fc-builder-layouts' ) );
	} );

	// Fill an empty machine name from the label.
	$( document ).on( 'blur', '.next-custom-fields-fc-builder [data-fc-setting="label"]', function () {
		const $name = $( this ).closest( '.next-custom-fields-fc-layout' ).find( '[data-fc-setting="name"]' );
		if ( ! $name.val() ) {
			$name.val( sanitizeName( $( this ).val() ) ).trigger( 'change' );
		}
	} );

	$( document ).on( 'change', '.next-custom-fields-fc-builder [data-fc-setting="name"]', function () {
		const clean = sanitizeName( $( this ).val() );
		if ( clean !== $( this ).val() ) {
			$( this ).val( clean );
		}
	} );

	// Any layout setting change saves the Flexible Content field.
	$( document ).on( 'change input', '.next-custom-fields-fc-builder .next-custom-fields-fc-layout-head :input, .next-custom-fields-fc-builder .next-custom-fields-fc-layout-setting :input', function () {
		markFieldChanged( $( this ) );
	} );

	// Capture phase: runs before the field-group screen's own submit handling.
	document.addEventListener( 'submit', ( e ) => {
		if ( e.target && e.target.id === 'post' && $( e.target ).find( '.next-custom-fields-fc-builder' ).length ) {
			syncParentLayouts();
		}
	}, true );

	nextcf.addAction( 'ready', () => snapshot( $( document.body ) ) );
}( window.jQuery, window.nextcf ) );
