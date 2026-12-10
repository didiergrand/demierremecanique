/**
 * Filtres de la grille [demierre_machines_filtres].
 * Un choix par groupe (marque, type) ; les groupes se combinent.
 * L'état est reflété dans l'URL (?marque=…&type=…) pour pouvoir partager un lien filtré.
 */
( function () {
	'use strict';

	document.querySelectorAll( '[data-machines-filtres]' ).forEach( function ( root ) {
		var groups = Array.prototype.slice.call( root.querySelectorAll( '[data-filter-group]' ) );
		var cards = Array.prototype.slice.call( root.querySelectorAll( '.machines-card' ) );
		var countEl = root.querySelector( '[data-filter-count]' );
		var emptyEl = root.querySelector( '[data-filter-empty]' );
		var resetEl = root.querySelector( '[data-filter-reset]' );
		var state = {};

		groups.forEach( function ( g ) {
			state[ g.dataset.filterGroup ] = '';
		} );

		function matches( card, group, value ) {
			if ( ! value ) {
				return true;
			}
			var values = ( card.dataset[ group ] || '' ).split( ' ' );
			return values.indexOf( value ) !== -1;
		}

		function matchesAll( card, s ) {
			return Object.keys( s ).every( function ( group ) {
				return matches( card, group, s[ group ] );
			} );
		}

		function render() {
			var visible = 0;
			cards.forEach( function ( card ) {
				var show = matchesAll( card, state );
				card.hidden = ! show;
				if ( show ) {
					visible++;
				}
			} );

			// Boutons : état actif + désactivés s'ils ne donneraient aucun résultat.
			groups.forEach( function ( g ) {
				var group = g.dataset.filterGroup;
				g.querySelectorAll( '.machines-chip' ).forEach( function ( chip ) {
					var value = chip.dataset.value;
					chip.setAttribute( 'aria-pressed', value === state[ group ] ? 'true' : 'false' );
					if ( value ) {
						var test = Object.assign( {}, state );
						test[ group ] = value;
						chip.disabled = ! cards.some( function ( c ) {
							return matchesAll( c, test );
						} );
					}
				} );
			} );

			if ( countEl ) {
				countEl.textContent = visible + ( visible > 1 ? ' machines' : ' machine' );
			}
			if ( emptyEl ) {
				emptyEl.hidden = visible > 0;
			}
		}

		function syncUrl() {
			if ( ! window.history || ! window.history.replaceState ) {
				return;
			}
			var params = new URLSearchParams( window.location.search );
			Object.keys( state ).forEach( function ( group ) {
				if ( state[ group ] ) {
					params.set( group, state[ group ] );
				} else {
					params.delete( group );
				}
			} );
			var qs = params.toString();
			window.history.replaceState( null, '', window.location.pathname + ( qs ? '?' + qs : '' ) + window.location.hash );
		}

		groups.forEach( function ( g ) {
			g.addEventListener( 'click', function ( e ) {
				var chip = e.target.closest( '.machines-chip' );
				if ( ! chip || chip.disabled ) {
					return;
				}
				var group = g.dataset.filterGroup;
				var value = chip.dataset.value;
				// Re-cliquer sur le filtre actif le retire.
				state[ group ] = state[ group ] === value ? '' : value;
				render();
				syncUrl();
			} );
		} );

		if ( resetEl ) {
			resetEl.addEventListener( 'click', function () {
				Object.keys( state ).forEach( function ( group ) {
					state[ group ] = '';
				} );
				render();
				syncUrl();
			} );
		}

		// État initial depuis l'URL (valeurs inconnues ignorées).
		var initial = new URLSearchParams( window.location.search );
		groups.forEach( function ( g ) {
			var group = g.dataset.filterGroup;
			var value = initial.get( group );
			if ( value && g.querySelector( '.machines-chip[data-value="' + CSS.escape( value ) + '"]' ) ) {
				state[ group ] = value;
			}
		} );

		render();
	} );
}() );
