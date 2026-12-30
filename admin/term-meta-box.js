/**
 * Pano FAQ — admin term meta box repeater.
 *
 * Handles add/remove rows for the FAQ items repeater on the
 * category add/edit screens. Vanilla JS, no dependencies.
 */
( function () {
	'use strict';

	const list = document.getElementById( 'pano-faq-admin-list' );
	const addBtn = document.getElementById( 'pano-faq-admin-add-btn' );
	const tpl = document.getElementById( 'pano-faq-admin-row-tpl' );

	if ( ! list || ! addBtn || ! tpl ) {
		return;
	}

	// Counter starts at the number of server-rendered rows so new indices
	// never collide with existing ones (PHP named them 0, 1, 2 …).
	let counter = list.querySelectorAll( '.pano-faq-admin-row' ).length;

	// Single delegated listener covers both server-rendered and cloned rows.
	list.addEventListener( 'click', function ( event ) {
		const btn = event.target.closest( '.pano-faq-admin-remove' );
		if ( ! btn ) {
			return;
		}
		const row = btn.closest( '.pano-faq-admin-row' );
		if ( row ) {
			row.remove();
			// Keep keyboard focus on the page once the pressed button is gone.
			addBtn.focus();
		}
	} );

	addBtn.addEventListener( 'click', function () {
		const frag = tpl.content.cloneNode( true );
		const row = frag.querySelector( '.pano-faq-admin-row' );

		// Assign name attributes before appending to the DOM.
		frag.querySelectorAll( '[data-field]' ).forEach( function ( el ) {
			el.name =
				'pano_faq_items[' + counter + '][' + el.dataset.field + ']';
		} );

		counter++;
		list.appendChild( frag );

		// Focus the question field so the user can start typing immediately.
		row.querySelector( '.pano-faq-admin-question' ).focus();
	} );
} )();
