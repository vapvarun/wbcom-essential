/**
 * Wbcom Essential panel: header search, block and widget library filters, Copy buttons.
 * Everything still works without it: the menu, the forms and saving are plain HTML.
 */
( function () {
	const { __, _n, sprintf } = wp.i18n;

	/* Phones and tablets: the menu is one scrolling row, so bring the open section into view. */
	const nav = document.querySelector( '.wbe-nav' );
	const open = nav?.querySelector( '[aria-current="page"]' );
	if ( open && nav.scrollWidth > nav.clientWidth ) {
		open.scrollIntoView( { block: 'nearest', inline: 'center' } );
	}

	/* Header search over every section, setting, block and widget. */
	const input = document.getElementById( 'wbe-search' );
	const box = document.getElementById( 'wbe-search-results' );
	if ( input && box ) {
		let index = [];
		try {
			index = JSON.parse( input.dataset.index || '[]' );
		} catch {}

		const close = () => {
			box.hidden = true;
			input.setAttribute( 'aria-expanded', 'false' );
		};

		input.addEventListener( 'input', () => {
			const q = input.value.trim().toLowerCase();
			if ( ! q ) {
				close();
				return;
			}
			const hits = index
				.filter( ( [ label, where ] ) =>
					( label + ' ' + where ).toLowerCase().includes( q )
				)
				.slice( 0, 8 );
			box.replaceChildren();
			if ( ! hits.length ) {
				const p = document.createElement( 'p' );
				p.textContent = __( 'No setting matches.', 'wbcom-essential' );
				box.append( p );
			}
			hits.forEach( ( [ label, where, url ] ) => {
				const a = document.createElement( 'a' );
				a.href = url;
				a.setAttribute( 'role', 'option' );
				a.textContent = label;
				const span = document.createElement( 'span' );
				span.textContent = where;
				a.append( span );
				box.append( a );
			} );
			box.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
		} );

		input.addEventListener( 'keydown', ( e ) => {
			const links = [ ...box.querySelectorAll( 'a' ) ];
			if ( 'Escape' === e.key ) {
				input.value = '';
				close();
			} else if ( 'ArrowDown' === e.key && links.length ) {
				e.preventDefault();
				links[ 0 ].focus();
			} else if ( 'Enter' === e.key && links.length ) {
				e.preventDefault();
				links[ 0 ].click();
			}
		} );

		box.addEventListener( 'keydown', ( e ) => {
			const links = [ ...box.querySelectorAll( 'a' ) ];
			const i = links.indexOf( box.ownerDocument.activeElement );
			if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
				e.preventDefault();
				(
					links[ i + ( 'ArrowDown' === e.key ? 1 : -1 ) ] || input
				).focus();
			} else if ( 'Escape' === e.key ) {
				close();
				input.focus();
			}
		} );

		document.addEventListener( 'click', ( e ) => {
			if ( ! e.target.closest( '.wbe-search' ) ) {
				close();
			}
		} );
	}

	/* Block and widget library: search, filter by plugin, count. */
	const lib = document.querySelector( '.wbe-lib' );
	if ( lib ) {
		const q = document.getElementById( 'wbe-lib-q' );
		const chips = [ ...document.querySelectorAll( '.wbe-chip' ) ];
		const count = document.querySelector( '.wbe-count' );
		const empty = document.querySelector( '.wbe-empty' );
		const params = new URLSearchParams( window.location.search );
		let only = params.get( 'int' ) ?? '*';

		const run = () => {
			const term = q.value.trim().toLowerCase();
			let shown = 0;
			let on = 0;
			lib.querySelectorAll( '.wbe-item' ).forEach( ( item ) => {
				const visible =
					( '*' === only || item.dataset.int === only ) &&
					item.dataset.title.includes( term );
				item.hidden = ! visible;
				if ( visible ) {
					shown++;
					on += item.querySelector( '.wbe-switch' ).checked ? 1 : 0;
				}
			} );
			chips.forEach( ( chip ) =>
				chip.setAttribute(
					'aria-pressed',
					String( chip.dataset.int === only )
				)
			);
			count.textContent = sprintf(
				/* translators: 1: items shown, 2: of those, switched on. */
				_n(
					'%1$d shown, %2$d on',
					'%1$d shown, %2$d on',
					shown,
					'wbcom-essential'
				),
				shown,
				on
			);
			empty.hidden = shown > 0;
		};

		q.addEventListener( 'input', run );
		lib.addEventListener( 'change', run );
		chips.forEach( ( chip ) =>
			chip.addEventListener( 'click', () => {
				only = chip.dataset.int;
				run();
			} )
		);
		run();
	}

	/* Copy buttons. */
	document.querySelectorAll( '[data-copy]' ).forEach( ( btn ) => {
		btn.addEventListener( 'click', () => {
			const text = document.getElementById(
				btn.dataset.copy
			).textContent;
			const label = btn.lastChild;
			const done = ( msg ) => {
				const was = label.textContent;
				label.textContent = msg;
				setTimeout( () => ( label.textContent = was ), 2000 );
			};
			navigator.clipboard.writeText( text ).then(
				() => done( __( 'Copied', 'wbcom-essential' ) ),
				() =>
					done(
						__( 'Select the text to copy it', 'wbcom-essential' )
					)
			);
		} );
	} );
} )();
