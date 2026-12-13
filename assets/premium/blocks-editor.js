/**
 * Next Custom Fields - field-powered blocks in the block editor.
 *
 * Uses WordPress's own editor packages (no build step, no JSX):
 * - the block's fields are shown in the sidebar ("Fields" panel). The form HTML is rendered
 *   by PHP (REST: next-custom-fields/v1/blocks/form) and initialised by the field framework's JS;
 * - edits are sent (debounced) to next-custom-fields/v1/blocks/data, which runs each field type's
 *   save logic + validation and returns the block's `data` attribute;
 * - the canvas shows a live server-side preview (core block-renderer endpoint).
 */
( function ( wp, $, nextcf, config ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! nextcf || ! config || ! Array.isArray( config.blocks ) ) {
		return;
	}

	const { registerBlockType, getBlockType } = wp.blocks;
	const { createElement: el, Fragment, useEffect, useRef, useState } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, Notice, Spinner, Placeholder } = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const apiFetch = wp.apiFetch;
	const i18n = config.i18n || {};

	const DEBOUNCE_MS = 500;

	const currentPostId = () => {
		const editor = wp.data.select( 'core/editor' );
		return editor && editor.getCurrentPostId ? parseInt( editor.getCurrentPostId(), 10 ) || 0 : 0;
	};

	/*
	 * Save locks. Two kinds, per block:
	 * - "pending": an edit is waiting to be converted to block data (debounce + request);
	 * - "invalid": the block's fields failed validation.
	 * Both survive the sidebar closing (the block being deselected). Invalid locks are released
	 * when the block becomes valid or is removed from the post.
	 */
	const invalidBlocks = new Set();

	const setLock = ( key, locked ) => {
		const editor = wp.data.dispatch( 'core/editor' );
		if ( ! editor || ! editor.lockPostSaving ) {
			return;
		}
		if ( locked ) {
			editor.lockPostSaving( key );
		} else {
			editor.unlockPostSaving( key );
		}
	};

	const setInvalid = ( clientId, invalid ) => {
		if ( invalid ) {
			invalidBlocks.add( clientId );
		} else {
			invalidBlocks.delete( clientId );
		}
		setLock( `next-custom-fields-block-invalid-${ clientId }`, invalid );
	};

	const setPending = ( clientId, pending ) => setLock( `next-custom-fields-block-pending-${ clientId }`, pending );

	// Release the lock of invalid blocks that were deleted.
	wp.data.subscribe( () => {
		if ( ! invalidBlocks.size ) {
			return;
		}
		const blockEditor = wp.data.select( 'core/block-editor' );
		invalidBlocks.forEach( ( clientId ) => {
			if ( blockEditor && ! blockEditor.getBlock( clientId ) ) {
				setInvalid( clientId, false );
			}
		} );
	} );

	/**
	 * Inputs whose name is exactly `input` or starts with `input[` (no selector built from data).
	 *
	 * @param {jQuery} $container Form container.
	 * @param {string} input      Input name.
	 * @return {jQuery} Matching inputs.
	 */
	const inputsNamed = ( $container, input ) => $container.find( '[name]' ).filter( ( i, node ) => node.name === input || node.name.indexOf( `${ input }[` ) === 0 );

	/**
	 * Sidebar form for one block.
	 *
	 * The panel unmounts whenever the block is deselected, so pending edits are flushed on
	 * unmount and the server's answer is still applied to the block afterwards.
	 *
	 * @param {Object} props Block edit props.
	 * @return {Object} Element.
	 */
	function FieldsPanel( props ) {
		const { name, attributes, setAttributes, clientId } = props;
		const container = useRef( null );
		const alive = useRef( false );
		const timer = useRef( null );
		const sequence = useRef( 0 );
		const lastData = useRef( null ); // JSON of the data this panel last wrote / loaded.
		const [ state, setState ] = useState( { loading: true, hasFields: true, error: '', invalid: invalidBlocks.has( clientId ) } );
		const uid = String( clientId ).replace( /[^A-Za-z0-9-]/g, '' ).toLowerCase().slice( 0, 40 ) || 'block';
		const dataKey = JSON.stringify( attributes.data || {} );

		const showErrors = ( errors ) => {
			const $container = $( container.current );
			nextcf.getFields( { parent: $container } ).forEach( ( field ) => field.removeError && field.removeError() );
			errors.forEach( ( error ) => {
				const $input = inputsNamed( $container, String( error.input || '' ) ).first();
				const field = $input.length ? nextcf.getField( $input.closest( '.next-custom-fields-field' ) ) : null;
				if ( field && field.showError ) {
					field.showError( String( error.message || '' ) );
				}
			} );
		};

		// $form is passed explicitly on unmount: React has already detached the ref by then.
		const sync = ( $form = $( container.current ) ) => {
			timer.current = null;
			if ( ! $form || ! $form.length ) {
				// No form to read: never send (and save) an empty value set.
				setPending( clientId, false );
				return;
			}
			const mine = ++sequence.current;
			const values = nextcf.serialize( $form, `next-custom-fields-block_${ uid }` ) || {};

			apiFetch( {
				path: '/next-custom-fields/v1/blocks/data',
				method: 'POST',
				data: { name, uid, post_id: currentPostId(), values },
			} ).then( ( response ) => {
				if ( mine !== sequence.current ) {
					return; // A newer edit is on its way.
				}
				const errors = Array.isArray( response.errors ) ? response.errors : [];
				const data = response.data && typeof response.data === 'object' ? response.data : {};

				// Applied even when the sidebar has closed in the meantime.
				lastData.current = JSON.stringify( data );
				setAttributes( { data } );
				setInvalid( clientId, errors.length > 0 );
				setPending( clientId, false );

				if ( alive.current ) {
					showErrors( errors );
					setState( ( previous ) => ( { ...previous, invalid: errors.length > 0 } ) );
				}
			} ).catch( () => {
				if ( mine === sequence.current ) {
					setPending( clientId, false );
				}
			} );
		};

		const onChange = () => {
			setPending( clientId, true );
			window.clearTimeout( timer.current );
			timer.current = window.setTimeout( () => sync(), DEBOUNCE_MS );
		};

		const loadForm = ( data ) => {
			const $container = $( container.current );
			setState( ( previous ) => ( { ...previous, loading: true, error: '' } ) );

			apiFetch( {
				path: '/next-custom-fields/v1/blocks/form',
				method: 'POST',
				data: { name, uid, post_id: currentPostId(), data },
			} ).then( ( response ) => {
				if ( ! alive.current ) {
					return;
				}
				nextcf.doAction( 'remove', $container );
				$container.html( response.html || '' );
				nextcf.doAction( 'append', $container );
				setState( ( previous ) => ( { ...previous, loading: false, hasFields: !! response.hasFields } ) );
			} ).catch( () => {
				if ( alive.current ) {
					setState( ( previous ) => ( { ...previous, loading: false, error: i18n.loadError || 'Error' } ) );
				}
			} );
		};

		// Mount / unmount (block selected / deselected).
		useEffect( () => {
			alive.current = true;
			const $container = $( container.current );
			$container.on( 'change.nextcfBlock input.nextcfBlock', onChange );

			return () => {
				alive.current = false;
				$container.off( '.nextcfBlock' );
				// Flush an edit still waiting for the debounce instead of dropping it.
				if ( timer.current ) {
					window.clearTimeout( timer.current );
					sync( $container );
				}
				nextcf.doAction( 'remove', $container );
			};
			// eslint-disable-next-line react-hooks/exhaustive-deps
		}, [ clientId ] );

		// (Re)load the form on mount and whenever the data changed from outside this panel
		// (undo / redo, pasted block...), but not after the panel's own edits.
		useEffect( () => {
			if ( dataKey === lastData.current ) {
				return;
			}
			lastData.current = dataKey;
			loadForm( attributes.data || {} );
			// eslint-disable-next-line react-hooks/exhaustive-deps
		}, [ clientId, dataKey ] );

		return el(
			Fragment,
			null,
			state.loading ? el( 'p', { className: 'next-custom-fields-block-loading' }, el( Spinner ), ' ', i18n.loading ) : null,
			state.error ? el( Notice, { status: 'error', isDismissible: false }, state.error ) : null,
			! state.loading && ! state.hasFields ? el( 'p', { className: 'next-custom-fields-block-no-fields' }, i18n.noFields ) : null,
			state.invalid ? el( Notice, { status: 'warning', isDismissible: false }, i18n.fixErrors ) : null,
			el( 'div', { ref: container, className: 'next-custom-fields-block-form next-custom-fields-block-fields' } )
		);
	}

	/**
	 * Placeholder shown when the server returns an empty preview.
	 *
	 * @param {Object} props Props.
	 * @return {Object} Element.
	 */
	function EmptyPreview( props ) {
		const type = getBlockType( props.block );
		return el( Placeholder, { label: type ? type.title : props.block, instructions: i18n.emptyRender } );
	}

	function edit( props ) {
		const blockProps = useBlockProps( { className: 'next-custom-fields-block-editor' } );

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el( PanelBody, { title: i18n.fields || 'Fields', initialOpen: true }, el( FieldsPanel, props ) )
			),
			el(
				'div',
				blockProps,
				el( ServerSideRender, {
					block: props.name,
					attributes: props.attributes,
					httpMethod: 'POST',
					EmptyResponsePlaceholder: EmptyPreview,
				} )
			)
		);
	}

	config.blocks.forEach( ( name ) => {
		// The block type itself (title, icon, attributes, supports) comes from block.json on the server.
		registerBlockType( name, {
			edit,
			save: () => null,
		} );
	} );
}( window.wp, window.jQuery, window.nextcf, window.nextcfBlocks ) );
