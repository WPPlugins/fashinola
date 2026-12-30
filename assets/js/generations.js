/**
 * Reloads the generations list while a try-on is still running.
 */
( function () {
	if ( ! document.getElementById( 'fashinola-generations-refresh-notice' ) ) {
		return;
	}

	window.setTimeout( function () {
		window.location.reload();
	}, 20000 );
}() );
