/**
 * Local display preference and user-initiated endpoint copy only.
 *
 * @package WPAutoConnector
 */

( () => {
	const root = document.querySelector( '.wpa-console' );
	if ( ! root ) {
		return;
	}

	const key       = 'wp-auto.console.language';
	const languages = root.querySelectorAll( '.wpa-language input' );

	function rememberLanguage( event ) {
		try {
			localStorage.setItem( key, event.target.value );
		} catch {
			// Switching still works in this document.
		}
	}

	for ( const radio of languages ) {
		radio.addEventListener( 'change', rememberLanguage );
		try {
			if ( radio.value === localStorage.getItem( key ) ) {
				radio.checked = true;
			}
		} catch {
			// The WordPress locale remains selected if storage is unavailable.
		}
	}

	const copy     = root.querySelector( '.wpa-copy' );
	const endpoint = root.querySelector( '#wp-auto-endpoint' );
	if ( ! copy || ! endpoint || ! navigator.clipboard || ! navigator.clipboard.writeText ) {
		return;
	}

	const success = root.querySelector( '[data-copy="ok"]' );
	const failure = root.querySelector( '[data-copy="fail"]' );
	let timer;

	function resetFeedback() {
		success.hidden = true;
		failure.hidden = true;
	}

	async function copyEndpoint() {
		clearTimeout( timer );
		resetFeedback();
		copy.disabled = true;
		try {
			await navigator.clipboard.writeText( endpoint.textContent );
			success.hidden = false;
		} catch {
			failure.hidden = false;
		} finally {
			copy.disabled  = false;
			timer          = setTimeout( resetFeedback, 4000 );
		}
	}

	copy.hidden = false;
	copy.addEventListener( 'click', copyEndpoint );
} )();
