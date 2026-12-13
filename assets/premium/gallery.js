/**
 * Next Custom Fields - Gallery field (edit screen).
 *
 * Uses the native WordPress Media Library (through the framework's nextcf.newMediaPopup,
 * which wraps wp.media) for choosing/uploading images, and wp.media attachment models
 * for saving image details, so WordPress's own nonce and capability checks apply.
 *
 * Markup contract (rendered by NextCF\Premium\Gallery\GalleryField):
 *   .next-custom-fields-gallery[data-min][data-max][data-insert][data-library][data-mime_types][data-preview_size][data-edit-label][data-remove-label]
 *     .next-custom-fields-gallery-items > li.next-custom-fields-gallery-item[data-id] (hidden input name="{name}[]")
 *     .next-custom-fields-gallery-panel (details editor, not submitted with the post)
 */
( function ( $, nextcf ) {
	'use strict';

	if ( ! nextcf || ! nextcf.Field ) {
		return;
	}

	const DETAIL_PROPS = [ 'title', 'alt', 'caption', 'description' ];

	/**
	 * Best preview URL for an attachment.
	 *
	 * @param {Object} attrs Attachment attributes.
	 * @param {string} size  Preferred size.
	 * @return {string} URL.
	 */
	const previewUrl = ( attrs, size ) => {
		const sizes = attrs.sizes || {};
		const pick = sizes[ size ] || sizes.medium || sizes.thumbnail || sizes.full;
		return ( pick && pick.url ) || attrs.url || '';
	};

	const Gallery = nextcf.Field.extend( {
		type: 'gallery',

		events: {
			'click [data-event="add-images"]': 'onClickAdd',
			'click [data-event="remove-image"]': 'onClickRemove',
			'click [data-event="edit-details"]': 'onClickEdit',
			'click [data-event="save-details"]': 'onClickSave',
			'click [data-event="close-details"]': 'onClickClose',
			'click [data-event="edit-in-library"]': 'onClickEditInLibrary',
		},

		$control() {
			return this.$( '.next-custom-fields-gallery:first' );
		},

		$list() {
			return this.$control().find( '.next-custom-fields-gallery-items:first' );
		},

		$items() {
			return this.$list().children( '.next-custom-fields-gallery-item' );
		},

		$panel() {
			return this.$control().children( '.next-custom-fields-gallery-panel' );
		},

		$addButton() {
			return this.$control().find( '[data-event="add-images"]:first' );
		},

		getMax() {
			return parseInt( this.$control().attr( 'data-max' ), 10 ) || 0;
		},

		getIds() {
			return this.$items().map( ( i, el ) => parseInt( $( el ).attr( 'data-id' ), 10 ) ).get();
		},

		count() {
			return this.$items().length;
		},

		canAdd() {
			const max = this.getMax();
			return ! max || this.count() < max;
		},

		initialize() {
			this.addSortable();
			this.refresh();
		},

		addSortable() {
			const $list = this.$list();
			if ( ! $list.length || ! $.fn.sortable || $list.hasClass( 'ui-sortable' ) ) {
				return;
			}

			$list.sortable( {
				items: '> .next-custom-fields-gallery-item',
				tolerance: 'pointer',
				forcePlaceholderSize: true,
				placeholder: 'next-custom-fields-gallery-placeholder',
				scroll: true,
				stop: () => {
					this.refresh();
					this.markChanged();
				},
			} );
		},

		/*
		 * Selecting images
		 */
		onClickAdd( e ) {
			e.preventDefault();

			if ( ! this.canAdd() ) {
				this.notice( this.$addButton(), nextcf.__( 'Maximum selection reached ({max})' ).replace( '{max}', this.getMax() ) );
				return;
			}

			const $control = this.$control();
			let warned = false;

			nextcf.newMediaPopup( {
				mode: 'select',
				type: 'image',
				title: nextcf.__( 'Add Images to Gallery' ),
				button: nextcf.__( 'Add to gallery' ),
				field: this.get( 'key' ),
				multiple: 'add',
				library: $control.attr( 'data-library' ) || 'all',
				allowedTypes: $control.attr( 'data-mime_types' ) || '',
				select: ( attachment ) => {
					const added = this.addAttachment( attachment );
					if ( false === added && ! warned && ! this.canAdd() ) {
						warned = true;
						this.notice( this.$addButton(), nextcf.__( 'Maximum selection reached ({max})' ).replace( '{max}', this.getMax() ) );
					}
				},
			} );
		},

		/**
		 * Adds one attachment (ignores non-images, duplicates and anything past the maximum).
		 *
		 * @param {Object} attachment wp.media attachment model or attributes.
		 * @return {jQuery|false} New item.
		 */
		addAttachment( attachment ) {
			const attrs = attachment && attachment.attributes ? attachment.attributes : attachment || {};
			const id = parseInt( attrs.id, 10 );

			if ( ! id || 'image' !== attrs.type || this.getIds().includes( id ) || ! this.canAdd() ) {
				return false;
			}

			const $item = this.buildItem( id, attrs );
			if ( 'prepend' === this.$control().attr( 'data-insert' ) ) {
				this.$list().prepend( $item );
			} else {
				this.$list().append( $item );
			}

			this.refresh();
			this.markChanged();
			return $item;
		},

		/**
		 * Builds a thumbnail item with DOM APIs (values are never parsed as HTML).
		 *
		 * @param {number} id    Attachment ID.
		 * @param {Object} attrs Attachment attributes.
		 * @return {jQuery} Item.
		 */
		buildItem( id, attrs ) {
			// The field's own hidden input is renamed by nextcf.duplicate/nextcf.rename when this gallery
			// sits in a cloned or duplicated repeater / flexible row; data-* attributes are not.
			const name = this.$control().children( 'input[type="hidden"]:first' ).attr( 'name' );
			const size = this.$control().attr( 'data-preview_size' ) || 'medium';

			const li = document.createElement( 'li' );
			li.className = 'next-custom-fields-gallery-item';
			li.setAttribute( 'data-id', String( id ) );

			const input = document.createElement( 'input' );
			input.type = 'hidden';
			input.name = `${ name }[]`;
			input.value = String( id );

			const thumb = document.createElement( 'button' );
			thumb.type = 'button';
			thumb.className = 'next-custom-fields-gallery-thumb';
			thumb.setAttribute( 'data-event', 'edit-details' );
			thumb.title = this.$control().attr( 'data-edit-label' ) || '';

			const img = document.createElement( 'img' );
			img.src = previewUrl( attrs, size );
			img.alt = attrs.alt || attrs.title || '';
			img.loading = 'lazy';
			thumb.appendChild( img );

			const remove = document.createElement( 'button' );
			remove.type = 'button';
			remove.className = 'next-custom-fields-gallery-remove';
			remove.setAttribute( 'data-event', 'remove-image' );
			const removeLabel = this.removeLabel();
			remove.setAttribute( 'aria-label', removeLabel );
			remove.title = removeLabel;
			const icon = document.createElement( 'span' );
			icon.className = 'dashicons dashicons-no-alt';
			icon.setAttribute( 'aria-hidden', 'true' );
			remove.appendChild( icon );

			li.append( input, thumb, remove );
			return $( li );
		},

		removeLabel() {
			return this.$control().attr( 'data-remove-label' ) || '';
		},

		/*
		 * Removing
		 */
		onClickRemove( e, $el ) {
			e.preventDefault();
			const $item = $el.closest( '.next-custom-fields-gallery-item' );

			nextcf.newTooltip( {
				confirmRemove: true,
				text: nextcf.__( 'Remove this image from the gallery?' ),
				target: $el,
				context: this,
				confirm: () => {
					if ( String( this.$panel().attr( 'data-id' ) ) === String( $item.attr( 'data-id' ) ) ) {
						this.closePanel();
					}
					$item.remove();
					this.refresh();
					this.markChanged();
				},
			} );
		},

		/*
		 * Inline details editor
		 */
		onClickEdit( e, $el ) {
			e.preventDefault();
			const id = parseInt( $el.closest( '.next-custom-fields-gallery-item' ).attr( 'data-id' ), 10 );
			if ( id ) {
				this.openPanel( id );
			}
		},

		/**
		 * Opens the details panel for an attachment.
		 *
		 * @param {number} id Attachment ID.
		 * @return {void}
		 */
		openPanel( id ) {
			const $panel = this.$panel();
			const model = wp.media.attachment( id );

			this.$items().removeClass( '-active' ).filter( `[data-id="${ id }"]` ).addClass( '-active' );
			$panel.attr( 'data-id', id ).prop( 'hidden', false );
			this.$control().addClass( '-panel-open' );
			this.setStatus( '' );
			$panel.find( '[data-prop]' ).val( '' ).prop( 'disabled', true );
			// Never save before this image's details are loaded (would blank them).
			$panel.find( '[data-event="save-details"]' ).prop( 'disabled', true );
			$panel.removeAttr( 'data-loaded' );

			model.fetch().done( () => {
				if ( String( $panel.attr( 'data-id' ) ) !== String( id ) ) {
					return; // Another image was opened meanwhile.
				}
				this.fillPanel( model );
				$panel.attr( 'data-loaded', String( id ) );
			} ).fail( () => {
				if ( String( $panel.attr( 'data-id' ) ) === String( id ) ) {
					this.setStatus( nextcf.__( 'Could not load the image details.' ), true );
				}
			} );
		},

		/**
		 * Fills the panel from an attachment model.
		 *
		 * @param {Object} model wp.media attachment model.
		 * @return {void}
		 */
		fillPanel( model ) {
			const $panel = this.$panel();
			const attrs = model.attributes;
			const canEdit = !! ( attrs.nonces && attrs.nonces.update );

			DETAIL_PROPS.forEach( ( prop ) => {
				$panel.find( `[data-prop="${ prop }"]` ).val( attrs[ prop ] || '' ).prop( 'disabled', ! canEdit );
			} );
			$panel.find( '[data-event="save-details"]' ).prop( 'disabled', ! canEdit );

			const img = document.createElement( 'img' );
			img.src = previewUrl( attrs, 'medium' );
			img.alt = '';
			$panel.find( '.next-custom-fields-gallery-panel-preview' ).empty().append( img );

			const meta = [ attrs.filename, attrs.width && attrs.height ? `${ attrs.width } × ${ attrs.height }` : '' ].filter( Boolean ).join( ' · ' );
			$panel.find( '.next-custom-fields-gallery-panel-file' ).text( meta );
		},

		onClickSave( e ) {
			e.preventDefault();
			const $panel = this.$panel();
			const id = parseInt( $panel.attr( 'data-id' ), 10 );
			if ( ! id || String( $panel.attr( 'data-loaded' ) ) !== String( id ) ) {
				return;
			}

			const changes = {};
			DETAIL_PROPS.forEach( ( prop ) => {
				changes[ prop ] = String( $panel.find( `[data-prop="${ prop }"]` ).val() || '' );
			} );

			const $button = $( e.currentTarget ).prop( 'disabled', true );

			// Saved through WordPress (admin-ajax "save-attachment"): requires edit permission on the image.
			wp.media.attachment( id ).save( changes ).done( () => {
				this.setStatus( nextcf.__( 'Saved' ) );
				this.$items().filter( `[data-id="${ id }"]` ).find( 'img' ).attr( 'alt', changes.alt || changes.title );
			} ).fail( () => {
				this.setStatus( nextcf.__( 'Could not save the image details.' ), true );
			} ).always( () => {
				$button.prop( 'disabled', false );
			} );
		},

		onClickClose( e ) {
			e.preventDefault();
			this.closePanel();
		},

		closePanel() {
			this.$panel().prop( 'hidden', true ).removeAttr( 'data-id' );
			this.$control().removeClass( '-panel-open' );
			this.$items().removeClass( '-active' );
		},

		onClickEditInLibrary( e ) {
			e.preventDefault();
			const id = parseInt( this.$panel().attr( 'data-id' ), 10 );
			if ( ! id ) {
				return;
			}

			nextcf.newMediaPopup( {
				mode: 'edit',
				title: nextcf.__( 'Edit Image' ),
				button: nextcf.__( 'Update Image' ),
				attachment: id,
				field: this.get( 'key' ),
				select: ( attachment ) => {
					const attrs = attachment && attachment.attributes ? attachment.attributes : attachment || {};
					const size = this.$control().attr( 'data-preview_size' ) || 'medium';
					this.$items().filter( `[data-id="${ id }"]` ).find( 'img' ).attr( {
						src: previewUrl( attrs, size ),
						alt: attrs.alt || attrs.title || '',
					} );
				},
				close: () => {
					// Only if the panel still shows this image and it is still in the gallery.
					const stillHere = this.$items().filter( `[data-id="${ id }"]` ).length > 0;
					if ( stillHere && String( this.$panel().attr( 'data-id' ) ) === String( id ) ) {
						this.openPanel( id );
					}
				},
			} );
		},

		setStatus( text, isError = false ) {
			this.$panel().find( '.next-custom-fields-gallery-panel-status' ).text( text ).toggleClass( '-error', !! isError );
		},

		/*
		 * UI state
		 */
		refresh() {
			const count = this.count();
			const max = this.getMax();
			const $control = this.$control();

			$control.toggleClass( '-empty', 0 === count );
			$control.toggleClass( '-max', !! max && count >= max );

			let text;
			if ( max ) {
				text = nextcf.__( '{count} of {max} images' ).replace( '{count}', count ).replace( '{max}', max );
			} else {
				text = ( 1 === count ? nextcf.__( '{count} image' ) : nextcf.__( '{count} images' ) ).replace( '{count}', count );
			}
			$control.find( '.next-custom-fields-gallery-count:first' ).text( text );

			this.$addButton().toggleClass( 'disabled', ! this.canAdd() ).attr( 'aria-disabled', this.canAdd() ? 'false' : 'true' );
		},

		notice( $target, text ) {
			nextcf.newTooltip( {
				text: nextcf.strEscape( String( text ) ),
				target: $target,
				timeout: 2500,
			} );
		},

		markChanged() {
			this.$control().children( 'input[type="hidden"]:first' ).trigger( 'change' );
		},
	} );

	nextcf.registerFieldType( Gallery );
}( window.jQuery, window.nextcf ) );
