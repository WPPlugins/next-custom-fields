/**
 * Next Custom Fields - helpers shared by the premium field scripts
 * (Repeater, Flexible Content, ...). Exposed as window.nextcfPremium.
 */
( function ( window ) {
	'use strict';

	const nextcf = window.nextcf;

	window.nextcfPremium = {
		/**
		 * Rewrites only one field's row id inside an input name / id / for attribute.
		 * name: nextcf[field_a][row-0][field_b]  ->  "[field_a][row-0]"
		 * id:   next-custom-fields-field_a-row-0-field_b     ->  "field_a-row-0"
		 * Matching the parent field key too keeps nested rows (which may reuse the same
		 * row ids) untouched.
		 *
		 * @param {string} key     Field key that owns the rows.
		 * @param {string} attr    Attribute name.
		 * @param {string} value   Attribute value.
		 * @param {string} search  Old row id.
		 * @param {string} replace New row id.
		 * @return {string} Updated value.
		 */
		renameAttr( key, attr, value, search, replace ) {
			if ( 'name' === attr ) {
				return value.replace( `[${ key }][${ search }]`, `[${ key }][${ replace }]` );
			}
			const lowerKey = key.toLowerCase();
			return value.replace( `${ lowerKey }-${ String( search ).toLowerCase() }`, `${ lowerKey }-${ String( replace ).toLowerCase() }` );
		},

		/**
		 * Duplicates a row element with fresh, collision-free input names.
		 *
		 * @param {Object}   args         Arguments.
		 * @param {jQuery}   args.target  Row (or template row) to copy.
		 * @param {string}   args.key     Owning field key.
		 * @param {string}   args.search  Current row id.
		 * @param {Function} args.insert  Called with the new row to place it in the DOM.
		 * @return {jQuery} New row.
		 */
		duplicateRow( { target, key, search, insert } ) {
			return nextcf.duplicate( {
				target,
				search,
				replace: nextcf.uniqid(),
				rename: ( attr, value, find, replace ) => window.nextcfPremium.renameAttr( key, attr, value, find, replace ),
				append: ( $el, $new ) => insert( $new ),
			} );
		},

		/**
		 * Escapes text for the framework's tooltips, which insert their text as HTML.
		 * Every message passed to nextcf.newTooltip() from premium scripts goes through this.
		 *
		 * @param {string} text Plain text.
		 * @return {string} HTML-safe text.
		 */
		escape( text ) {
			return nextcf.strEscape( String( text === undefined || text === null ? '' : text ) );
		},

		/**
		 * Short tooltip message next to an element (plain text, escaped).
		 *
		 * @param {jQuery} $target Anchor element.
		 * @param {string} text    Message (plain text).
		 * @return {void}
		 */
		notice( $target, text ) {
			nextcf.newTooltip( {
				text: window.nextcfPremium.escape( text ),
				target: $target,
				timeout: 2500,
			} );
		},

		/**
		 * Tells WordPress the form has unsaved changes.
		 *
		 * @param {jQuery} $control Field control element whose first hidden input is the field input.
		 * @return {void}
		 */
		markChanged( $control ) {
			$control.children( 'input[type="hidden"]:first' ).trigger( 'change' );
		},
	};
}( window ) );
