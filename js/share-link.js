( function () {
	var copyButtons = document.querySelectorAll( '.post-link-actions__copy' );

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}

		return new Promise( function ( resolve, reject ) {
			var helper = document.createElement( 'textarea' );
			helper.value = text;
			helper.setAttribute( 'readonly', '' );
			helper.style.position = 'absolute';
			helper.style.left = '-9999px';
			document.body.appendChild( helper );
			helper.select();

			if ( document.execCommand( 'copy' ) ) {
				document.body.removeChild( helper );
				resolve();
				return;
			}

			document.body.removeChild( helper );
			reject();
		} );
	}

	copyButtons.forEach( function ( button ) {
		var defaultTitle = button.getAttribute( 'title' );
		var successTitle = button.getAttribute( 'data-copy-success' ) || defaultTitle;

		button.addEventListener( 'click', function () {
			var url = button.getAttribute( 'data-copy-url' );

			if ( ! url ) {
				return;
			}

			copyText( url ).then( function () {
				button.classList.add( 'is-copied' );
				button.setAttribute( 'title', successTitle );
				button.setAttribute( 'aria-label', successTitle );

				window.setTimeout( function () {
					button.classList.remove( 'is-copied' );
					button.setAttribute( 'title', defaultTitle );
					button.setAttribute( 'aria-label', defaultTitle );
				}, 2000 );
			} ).catch( function () {
				button.setAttribute( 'title', defaultTitle );
				button.setAttribute( 'aria-label', defaultTitle );
			} );
		} );
	} );
}() );
