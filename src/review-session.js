/**
 * Check session access only on the WordPress origin.
 *
 * @package WPAutoConnector
 */

const button = document.getElementById( 'session' );

async function checkSession() {
	button.disabled = true;
	try {
		if ( document.requestStorageAccess ) {
			await document.requestStorageAccess();
		}
		location.reload();
	} catch ( error ) {
		document.getElementById( 'message' ).hidden       = true;
		document.getElementById( 'session-error' ).hidden = false;

		button.disabled = false;
	}
}

button.addEventListener( 'click', checkSession );
