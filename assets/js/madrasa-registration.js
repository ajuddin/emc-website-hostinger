/* Madrasa Registration page — the embedded IBEAMS form has no error
   styling and no post-submit confirmation screen, so we add both here
   by hooking its existing native 'invalid' event and its success-only
   form.reset() call. No changes to IBEAMS' own markup/script. */
document.addEventListener( 'DOMContentLoaded', function () {
	var form = document.getElementById( 'regForm' );
	if ( ! form ) {
		return;
	}

	form.addEventListener( 'invalid', function ( e ) {
		e.target.classList.add( 'madrasa-reg-invalid' );
	}, true );

	form.addEventListener( 'input', function ( e ) {
		if ( e.target.checkValidity() ) {
			e.target.classList.remove( 'madrasa-reg-invalid' );
		}
	}, true );

	// IBEAMS' script only calls form.reset() after a successful submit.
	form.addEventListener( 'reset', function () {
		var success = document.createElement( 'div' );
		success.className = 'madrasa-reg-success';
		success.setAttribute( 'tabindex', '-1' );
		success.innerHTML =
			'<i class="fas fa-circle-check" aria-hidden="true"></i>' +
			'<h2>Registration submitted</h2>' +
			'<p>Thank you for registering your child with Essex Muslim Centre Madrasa. You will receive a confirmation email shortly, and our admin team will be in touch to confirm admission.</p>';
		form.replaceWith( success );
		success.focus();
	} );
} );
