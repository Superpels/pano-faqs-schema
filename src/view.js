/**
 * Pano FAQ — view script.
 *
 * Single responsibility: deep-link to a FAQ item when the URL hash matches
 * a <details id="…"> that belongs to this plugin.
 *
 * Single-open (exclusive accordion) is handled entirely by the native
 * `name` attribute on <details>; no JavaScript is needed for that.
 */

/**
 * Open the FAQ item whose id matches `hash` and scroll it into view.
 *
 * @param {string} hash window.location.hash (includes the leading '#').
 */
function openByHash( hash ) {
	if ( ! hash ) {
		return;
	}

	const id = hash.slice( 1 ); // strip the leading '#'
	if ( ! id ) {
		return;
	}

	const el = document.getElementById( id );

	// Act only on our own <details> items; leave other page anchors alone.
	if (
		! el ||
		el.tagName !== 'DETAILS' ||
		! el.classList.contains( 'pano-faq__item' )
	) {
		return;
	}

	el.open = true;

	const prefersReduced =
		window.matchMedia &&
		window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	el.scrollIntoView( {
		behavior: prefersReduced ? 'auto' : 'smooth',
		block: 'start',
	} );
}

// The script is registered with `in_footer: true`, so the DOM is already
// ready when this runs. No DOMContentLoaded wrapper needed.
openByHash( window.location.hash );
window.addEventListener( 'hashchange', () =>
	openByHash( window.location.hash )
);
