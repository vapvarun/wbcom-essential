/**
 * Activity Feed Block — Frontend JS
 *
 * The server prints the cards (render.php for page 1, the wbcom-essential/v1/activity-feed
 * route for Load More, both through one PHP card renderer), so this file never builds a card.
 * Handles: load-more pagination, favorite toggle, comments.
 *
 * Security note: comment HTML comes from the BP REST API which is
 * sanitized server-side by BuddyPress (wp_kses).
 */

( function () {
	'use strict';

	/**
	 * Human-readable time ago from ISO date string.
	 */
	function timeAgo( dateStr, i18n ) {
		const now = Date.now();
		const then = new Date( dateStr + 'Z' ).getTime();
		const diff = Math.floor( ( now - then ) / 1000 );

		if ( diff < 60 ) {
			return i18n.justNow;
		}
		// Each format string comes translated from render.php; %s is the number.
		const fmt = function ( key, n ) {
			return i18n[ key ].replace( '%s', n );
		};
		const mins = Math.floor( diff / 60 );
		if ( mins < 60 ) {
			return fmt( 'minutesAgo', mins );
		}
		const hours = Math.floor( mins / 60 );
		if ( hours < 24 ) {
			return fmt( 'hoursAgo', hours );
		}
		const days = Math.floor( hours / 24 );
		if ( days < 30 ) {
			return fmt( 'daysAgo', days );
		}
		const months = Math.floor( days / 30 );
		if ( months < 12 ) {
			return fmt( 'monthsAgo', months );
		}
		return fmt( 'yearsAgo', Math.floor( months / 12 ) );
	}

	/**
	 * Decode HTML entities.
	 */
	function decodeEntities( str ) {
		const el = document.createElement( 'textarea' );
		el.textContent = str;
		// For entity-encoded URLs from BP REST API.
		const tmp = document.createElement( 'textarea' );
		tmp.innerHTML = str;
		return tmp.value;
	}

	/**
	 * Create an element with classes.
	 */
	function el( tag, className, textContent ) {
		const node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( textContent ) {
			node.textContent = textContent;
		}
		return node;
	}

	/**
	 * Set sanitized HTML content from BP REST API response.
	 * BP REST API applies wp_kses on the server side.
	 */
	function setTrustedBPContent( node, html ) {
		// Create a template to parse the HTML safely.
		const template = document.createElement( 'template' );
		template.innerHTML = html;
		node.appendChild( template.content );
	}

	/**
	 * Build a single comment item using DOM methods.
	 */
	function renderComment( comment, cfg ) {
		const commentEl = el( 'div', 'wbe-af__comment-item' );

		const avatarUrl = decodeEntities( comment.user_avatar?.thumb || comment.user_avatar?.full || '' );
		if ( avatarUrl ) {
			const img = document.createElement( 'img' );
			img.src = avatarUrl;
			img.className = 'wbe-af__comment-avatar';
			img.width = 28;
			img.height = 28;
			img.alt = '';
			commentEl.appendChild( img );
		}

		const bubble = el( 'div', 'wbe-af__comment-bubble' );

		// Extract just the user name from title (e.g., "<a>Name</a> posted a new activity comment").
		if ( comment.title ) {
			const nameEl = document.createElement( 'div' );
			nameEl.className = 'wbe-af__comment-name';
			// Only show the first link (the name), not the full action text.
			const tmp = document.createElement( 'div' );
			setTrustedBPContent( tmp, comment.title );
			const firstLink = tmp.querySelector( 'a' );
			if ( firstLink ) {
				nameEl.appendChild( firstLink );
			} else {
				nameEl.textContent = tmp.textContent;
			}
			bubble.appendChild( nameEl );
		}

		if ( comment.content?.rendered ) {
			const bodyEl = el( 'div', 'wbe-af__comment-text' );
			setTrustedBPContent( bodyEl, comment.content.rendered );
			bubble.appendChild( bodyEl );
		}

		const time = comment.date_gmt || comment.date
			? timeAgo( comment.date_gmt || comment.date, cfg.i18n )
			: cfg.i18n.justNow;
		bubble.appendChild( el( 'span', 'wbe-af__comment-time', time ) );

		commentEl.appendChild( bubble );
		return commentEl;
	}

	/**
	 * Initialize a single activity feed.
	 */
	function initFeed( listEl ) {
		const cfg = JSON.parse( listEl.dataset.wbeAfConfig || '{}' );
		if ( ! cfg.cardsUrl ) {
			return;
		}

		let currentPage = 1;

		// Next page of cards, printed by the same PHP renderer as the first page.
		function loadMore( btn ) {
			const url = new URL( cfg.cardsUrl, window.location.origin );
			Object.keys( cfg.query ).forEach( function ( key ) {
				url.searchParams.set( key, cfg.query[ key ] );
			} );
			url.searchParams.set( 'page', currentPage + 1 );

			btn.textContent = cfg.i18n.loading;
			btn.disabled = true;

			fetch( url.toString(), {
				headers: cfg.restNonce ? { 'X-WP-Nonce': cfg.restNonce } : {},
				credentials: 'same-origin',
			} )
				.then( function ( res ) {
					if ( ! res.ok ) {
						throw new Error( res.status );
					}
					return res.json();
				} )
				.then( function ( data ) {
					currentPage++;
					btn.closest( '.wbe-af__load-more-wrap' ).remove();
					// Our own server output, escaped in wbcom_essential_activity_feed_card().
					setTrustedBPContent( listEl, data.html || '' );
				} )
				.catch( function () {
					btn.textContent = cfg.i18n.loadMore;
					btn.disabled = false;
				} );
		}

		/**
		 * Load and render comments for an activity.
		 */
		function loadComments( section, activityId ) {
			if ( section.dataset.loaded === '1' ) {
				return;
			}
			section.dataset.loaded = '1';

			const commentsListEl = el( 'div', 'wbe-af__comments-list' );
			section.appendChild( commentsListEl );

			// Render existing comments from stored data (fetched with display_comments=threaded).
			if ( section.dataset.commentsJson ) {
				try {
					const existingComments = JSON.parse( section.dataset.commentsJson );
					existingComments.forEach( function ( c ) {
						commentsListEl.appendChild( renderComment( c, cfg ) );
					} );
				} catch ( err ) {
					// Ignore parse errors.
				}
				// Clean up the stored data.
				delete section.dataset.commentsJson;
			}

			// Add comment form if logged in.
			if ( cfg.loggedIn ) {
				const form = el( 'div', 'wbe-af__comment-form' );

				const input = document.createElement( 'textarea' );
				input.className = 'wbe-af__comment-input';
				input.placeholder = cfg.i18n.commentPlaceholder || 'Write a comment...';
				input.rows = 1;
				form.appendChild( input );

				const submitBtn = document.createElement( 'button' );
				submitBtn.type = 'button';
				submitBtn.className = 'wbe-af__action-btn wbe-af__comment-submit';
				submitBtn.textContent = cfg.i18n.postComment || 'Post';
				submitBtn.dataset.activityId = activityId;
				form.appendChild( submitBtn );

				section.appendChild( form );

				// Auto-resize textarea.
				input.addEventListener( 'input', function () {
					this.style.height = 'auto';
					this.style.height = this.scrollHeight + 'px';
				} );
			}
		}

		/**
		 * Post a comment via BP REST API.
		 */
		function postComment( activityId, content, section ) {
			const url = cfg.restUrl;

			return fetch( url, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': cfg.restNonce,
				},
				credentials: 'same-origin',
				body: JSON.stringify( {
					type: 'activity_comment',
					primary_item_id: parseInt( activityId, 10 ),
					content: content,
				} ),
			} )
				.then( function ( res ) {
					if ( ! res.ok ) {
						throw new Error( 'Failed' );
					}
					return res.json();
				} )
				.then( function ( response ) {
					// BP REST returns an array — get the first item.
					const comment = Array.isArray( response ) ? response[ 0 ] : response;
					if ( ! comment ) {
						return;
					}

					// Add the new comment to the list.
					const listEl2 = section.querySelector( '.wbe-af__comments-list' );
					if ( listEl2 ) {
						listEl2.appendChild( renderComment( comment, cfg ) );
					}

					// Clear the input.
					const textarea = section.querySelector( '.wbe-af__comment-input' );
					if ( textarea ) {
						textarea.value = '';
						textarea.style.height = 'auto';
					}

					// Update comment count on the toggle button.
					const card = section.closest( '.wbe-af__card' );
					if ( card ) {
						const toggleBtn = card.querySelector( '.wbe-af__comment-toggle' );
						if ( toggleBtn ) {
							// Count visible comments.
							const count = section.querySelectorAll( '.wbe-af__comment-item' ).length;
							toggleBtn.lastChild.textContent = ' ' + cfg.i18n.comment + ( count > 0 ? ' (' + count + ')' : '' );
						}
					}
				} )
				.catch( function () {
					// Show inline error.
					const errorEl = el( 'p', 'wbe-af__comment-error', cfg.i18n.commentError || 'Could not post comment.' );
					section.appendChild( errorEl );
					setTimeout( function () { errorEl.remove(); }, 3000 );
				} );
		}

		// Event delegation for clicks.
		listEl.addEventListener( 'click', function ( e ) {
			// Comment toggle.
			const commentToggle = e.target.closest( '.wbe-af__comment-toggle' );
			if ( commentToggle ) {
				const actId = commentToggle.dataset.activityId;
				const card = commentToggle.closest( '.wbe-af__card' );
				const section = card ? card.querySelector( '.wbe-af__comments[data-activity-id="' + actId + '"]' ) : null;
				if ( section ) {
					const isOpen = section.style.display !== 'none';
					section.style.display = isOpen ? 'none' : 'block';
					if ( ! isOpen ) {
						loadComments( section, actId );
						// Focus the input.
						const input = section.querySelector( '.wbe-af__comment-input' );
						if ( input ) {
							input.focus();
						}
					}
				}
				return;
			}

			// Comment submit.
			const submitBtn = e.target.closest( '.wbe-af__comment-submit' );
			if ( submitBtn ) {
				const actId = submitBtn.dataset.activityId;
				const section = submitBtn.closest( '.wbe-af__comments' );
				const input = section ? section.querySelector( '.wbe-af__comment-input' ) : null;
				if ( input && input.value.trim() ) {
					submitBtn.disabled = true;
					submitBtn.textContent = cfg.i18n.posting || 'Posting...';
					postComment( actId, input.value.trim(), section )
						.finally( function () {
							submitBtn.disabled = false;
							submitBtn.textContent = cfg.i18n.postComment || 'Post';
						} );
				}
				return;
			}

			// Load more.
			const loadMoreBtn = e.target.closest( '.wbe-af__load-more' );
			if ( loadMoreBtn ) {
				if ( ! loadMoreBtn.disabled ) {
					loadMore( loadMoreBtn );
				}
				return;
			}

			// Favorite toggle.
			const favBtn = e.target.closest( '.wbe-af__fav-toggle' );
			if ( favBtn && cfg.loggedIn ) {
				const actId = favBtn.dataset.activityId;
				const wasFav = favBtn.dataset.favorited === '1';
				const favUrl = cfg.restUrl.replace( /\/$/, '' ) + '/' + actId + '/favorite';

				// Optimistic UI.
				favBtn.dataset.favorited = wasFav ? '0' : '1';
				favBtn.classList.toggle( 'wbe-af__action-btn--fav' );
				const svgEl = favBtn.querySelector( 'svg' );
				if ( svgEl ) {
					svgEl.setAttribute( 'fill', wasFav ? 'none' : 'currentColor' );
				}
				const labelEl = favBtn.querySelector( 'span' );
				if ( labelEl ) {
					labelEl.textContent = wasFav ? cfg.i18n.favorite : cfg.i18n.favorited;
				}

				fetch( favUrl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-WP-Nonce': cfg.restNonce,
					},
					credentials: 'same-origin',
				} ).catch( function () {
					// Revert on failure.
					favBtn.dataset.favorited = wasFav ? '1' : '0';
					favBtn.classList.toggle( 'wbe-af__action-btn--fav' );
					if ( svgEl ) {
						svgEl.setAttribute( 'fill', wasFav ? 'currentColor' : 'none' );
					}
					if ( labelEl ) {
						labelEl.textContent = wasFav ? cfg.i18n.favorited : cfg.i18n.favorite;
					}
				} );
			}
		} );

	}

	// ── Boot ──────────────────────────────────────────────────────────────────
	function boot() {
		document.querySelectorAll( '[data-wbe-af-config]' ).forEach( initFeed );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
