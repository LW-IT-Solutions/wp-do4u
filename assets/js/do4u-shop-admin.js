/**
 * do4u.eu - shop tools page: confirmations, selection helpers and the progress of a running batch.
 * The page works without this script; it only adds comfort.
 */
( function () {
	'use strict';

	var cfg = window.do4uShopAdmin || {};
	var i18n = cfg.i18n || {};
	// Fills %d, %1$d and %2$d of a translated text.
	function fill( text, a, b ) {
		return String( text || '' ).replace( '%1$d', a ).replace( '%2$d', b ).replace( '%d', a );
	}

	/*
	 * Confirmation before buttons that use credits, delete, overwrite or undo: a native modal dialog of the page (focus
	 * kept inside, Escape cancels, Enter on the focused button confirms, focus goes back to the button afterwards).
	 * An optional preview (for undo: the values that are restored) is shown below the question.
	 * After "Continue" the button is pressed again.
	 */
	var dialogCount = 0;
	function confirmDialog( message, onConfirm, trigger, preview, okLabel ) {
		var n = ++dialogCount;
		var dialog = document.createElement( 'dialog' );
		dialog.className = 'do4u-shop-dialog' + ( preview ? ' has-preview' : '' );
		dialog.setAttribute( 'aria-labelledby', 'do4u-shop-dialog-text-' + n );
		var text = document.createElement( 'p' );
		text.id = 'do4u-shop-dialog-text-' + n;
		text.textContent = message;
		dialog.append( text );
		if ( preview ) {
			var copy = preview.cloneNode( true );
			copy.hidden = false;
			copy.id = 'do4u-shop-dialog-preview-' + n;
			copy.querySelectorAll( '[id]' ).forEach( function ( el ) {
				el.removeAttribute( 'id' );
			} );
			copy.classList.add( 'do4u-shop-dialog-preview' );
			dialog.setAttribute( 'aria-describedby', copy.id );
			dialog.append( copy );
		}
		var actions = document.createElement( 'p' );
		actions.className = 'do4u-shop-dialog-actions';
		var cancel = document.createElement( 'button' );
		cancel.type = 'button';
		cancel.className = 'button';
		cancel.textContent = i18n.cancel || 'Cancel';
		var ok = document.createElement( 'button' );
		ok.type = 'button';
		ok.className = 'button button-primary';
		ok.textContent = okLabel || i18n.confirm || 'Continue';
		actions.append( cancel, ok );
		dialog.append( actions );
		document.body.append( dialog );
		dialog.addEventListener( 'close', function () {
			dialog.remove();
			if ( 'ok' === dialog.returnValue ) {
				onConfirm();
			} else if ( trigger && trigger.focus ) {
				// Cancelled: back to the button that opened the dialog, also when it was pressed without getting the focus.
				trigger.focus();
			}
		} );
		// Tab and Shift+Tab stay inside the dialog.
		dialog.addEventListener( 'keydown', function ( e ) {
			if ( 'Tab' !== e.key ) {
				return;
			}
			var items = Array.prototype.filter.call(
				dialog.querySelectorAll( 'button, a[href], input, select, textarea, [tabindex]:not([tabindex="-1"])' ),
				function ( el ) {
					return ! el.disabled && null !== el.offsetParent;
				}
			);
			if ( ! items.length ) {
				return;
			}
			var first = items[ 0 ];
			var last = items[ items.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		} );
		cancel.addEventListener( 'click', function () {
			dialog.close( 'cancel' );
		} );
		ok.addEventListener( 'click', function () {
			dialog.close( 'ok' );
		} );
		dialog.showModal();
		ok.focus();
	}

	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '[data-do4u-shop-confirm]' ) : null;
		if ( ! b || b.getAttribute( 'data-do4u-shop-confirmed' ) ) {
			return;
		}
		e.preventDefault();
		var previewId = b.getAttribute( 'data-do4u-shop-preview' );
		confirmDialog( b.getAttribute( 'data-do4u-shop-confirm' ), function () {
			b.setAttribute( 'data-do4u-shop-confirmed', '1' );
			b.click();
			b.removeAttribute( 'data-do4u-shop-confirmed' );
		}, b, previewId ? document.getElementById( previewId ) : null, b.getAttribute( 'data-do4u-shop-ok' ) );
	} );

	// Product choice: select all, count against the batch size.
	var all = document.querySelector( '.do4u-shop-check-all' );
	var count = document.querySelector( '.do4u-shop-count' );
	var boxes = document.querySelectorAll( '.do4u-shop-products input[name="products[]"]' );
	function updateCount() {
		if ( ! count ) {
			return;
		}
		var n = 0;
		boxes.forEach( function ( b ) {
			if ( b.checked ) {
				n++;
			}
		} );
		var max = parseInt( count.getAttribute( 'data-max' ), 10 ) || 0;
		count.textContent = fill( i18n.selected, n );
		count.classList.toggle( 'is-over', max > 0 && n > max );
	}
	if ( all ) {
		all.addEventListener( 'change', function () {
			boxes.forEach( function ( b ) {
				b.checked = all.checked;
			} );
			updateCount();
		} );
	}
	boxes.forEach( function ( b ) {
		b.addEventListener( 'change', updateCount );
	} );
	updateCount();

	/*
	 * Batch form: check the choice before it is sent (no product, no field, more products than a batch takes) and say
	 * what is missing next to the button. The server checks the same again.
	 */
	var estimateForm = document.querySelector( 'form.do4u-shop-estimate' );
	if ( estimateForm ) {
		var formError = null;
		var clearError = function () {
			if ( formError ) {
				formError.remove();
				formError = null;
			}
		};
		estimateForm.addEventListener( 'change', clearError );
		estimateForm.addEventListener( 'submit', function ( e ) {
			clearError();
			var products = estimateForm.querySelectorAll( 'input[name="products[]"]:checked' ).length;
			var fieldBoxes = estimateForm.querySelectorAll( 'input[name="fields[]"]' );
			var fields = estimateForm.querySelectorAll( 'input[name="fields[]"]:checked' ).length;
			var max = count ? parseInt( count.getAttribute( 'data-max' ), 10 ) || 0 : 0;
			var message = '';
			var focus = null;
			if ( ! products ) {
				message = i18n.noProd;
				focus = estimateForm.querySelector( 'input[name="products[]"]' );
			} else if ( fieldBoxes.length && ! fields ) {
				message = i18n.noField;
				focus = fieldBoxes[ 0 ];
			} else if ( max > 0 && products > max ) {
				message = fill( i18n.tooMany, products, max );
				focus = count;
			}
			if ( ! message ) {
				return;
			}
			e.preventDefault();
			formError = document.createElement( 'div' );
			formError.className = 'notice notice-error inline do4u-shop-form-error';
			formError.setAttribute( 'role', 'alert' );
			var p = document.createElement( 'p' );
			p.textContent = message;
			formError.append( p );
			var submit = estimateForm.querySelector( '.do4u-shop-estimate-submit' );
			if ( submit ) {
				submit.before( formError );
			} else {
				estimateForm.append( formError );
			}
			if ( focus && focus.focus ) {
				if ( focus === count ) {
					count.setAttribute( 'tabindex', '-1' );
				}
				focus.focus();
			}
		} );
	}

	/*
	 * Tool cards: mark the chosen one. A click with the mouse or a tap shows the fields of the new choice at once. The
	 * arrow keys move through a radio group and would reload the page at every step, so with the keyboard the choice
	 * only moves, and "Show products" loads it.
	 */
	var byPointer = false;
	var toolSet = document.querySelector( '.do4u-shop-tools' );
	if ( toolSet ) {
		toolSet.addEventListener( 'pointerdown', function () {
			byPointer = true;
		} );
		toolSet.addEventListener( 'keydown', function () {
			byPointer = false;
		} );
	}
	document.querySelectorAll( '.do4u-shop-tool input' ).forEach( function ( r ) {
		r.addEventListener( 'change', function () {
			document.querySelectorAll( '.do4u-shop-tool' ).forEach( function ( l ) {
				l.classList.toggle( 'is-selected', l.contains( r ) && r.checked );
			} );
			// Fields and options depend on the tool: show them for the new choice.
			if ( r.form && byPointer ) {
				r.form.submit();
			}
			byPointer = false;
		} );
	} );

	// Review: tick all without warnings, untick all.
	document.querySelectorAll( '[data-do4u-shop-tick]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var mode = btn.getAttribute( 'data-do4u-shop-tick' );
			document.querySelectorAll( '.do4u-shop-review input[type="checkbox"][name^="apply["]' ).forEach( function ( b ) {
				b.checked = 'safe' === mode && '1' === b.getAttribute( 'data-do4u-shop-safe' );
			} );
		} );
	} );

	// Product choice: the buttons of the text overview tick the products whose field is empty.
	document.querySelectorAll( '[data-do4u-pick]' ).forEach( function ( btn ) {
		btn.hidden = false;
		btn.addEventListener( 'click', function () {
			var field = btn.getAttribute( 'data-do4u-pick' );
			document.querySelectorAll( '.do4u-shop-products tbody tr' ).forEach( function ( tr ) {
				var box = tr.querySelector( 'input[name="products[]"]' );
				if ( box ) {
					box.checked = ( ' ' + ( tr.getAttribute( 'data-do4u-gaps' ) || '' ) + ' ' ).indexOf( ' ' + field + ' ' ) !== -1;
					tr.classList.toggle( 'is-picked', box.checked );
				}
			} );
			updateCount();
		} );
	} );

	/*
	 * Review: one chip per entry (state at a glance, jumps to the entry), a live count of ticked fields and the
	 * number of words of each suggestion against the current text.
	 */
	var review = document.querySelector( '.do4u-shop-review' );
	var overview = document.querySelector( '[data-do4u-shop-overview]' );
	var ticked = document.querySelector( '[data-do4u-shop-ticked]' );
	function words( node ) {
		if ( ! node || node.classList.contains( 'is-empty' ) ) {
			return 0;
		}
		var copy = node.cloneNode( true );
		copy.querySelectorAll( '.do4u-shop-meta' ).forEach( function ( m ) {
			m.remove();
		} );
		return copy.textContent.split( /\s+/ ).filter( Boolean ).length;
	}
	function refresh() {
		var fields = 0;
		var entries = 0;
		var list = overview ? overview.querySelector( 'ol' ) : null;
		if ( list ) {
			list.textContent = '';
		}
		review.querySelectorAll( '.do4u-shop-item' ).forEach( function ( item ) {
			var boxes = item.querySelectorAll( 'input[type="checkbox"][name^="apply["]' );
			var on = 0;
			boxes.forEach( function ( b ) {
				on += b.checked ? 1 : 0;
			} );
			fields += on;
			entries += on ? 1 : 0;
			if ( ! list ) {
				return;
			}
			var state = 'open';
			var label = i18n.ovOpen;
			if ( item.querySelector( '.do4u-shop-error' ) ) {
				state = 'fail';
				label = i18n.ovFail;
			} else if ( item.classList.contains( 'is-discarded' ) ) {
				state = 'off';
				label = i18n.ovOff;
			} else if ( ! boxes.length ) {
				state = 'done';
				label = i18n.ovDone;
			} else if ( on ) {
				state = item.querySelector( '.do4u-shop-flag' ) && item.querySelector( 'input[data-do4u-shop-safe="0"]:checked' ) ? 'warn' : 'tick';
				label = 'warn' === state ? i18n.ovWarn : fill( i18n.ovTicked, on );
			} else if ( item.querySelector( '.do4u-shop-flag' ) ) {
				state = 'warn';
				label = i18n.ovWarn;
			}
			var heading = item.querySelector( 'h3' );
			var li = document.createElement( 'li' );
			var a = document.createElement( 'a' );
			a.href = '#' + item.id;
			a.className = 'do4u-shop-ov is-' + state;
			var dot = document.createElement( 'span' );
			dot.className = 'do4u-shop-ov-dot';
			dot.setAttribute( 'aria-hidden', 'true' );
			var name = document.createElement( 'span' );
			name.className = 'do4u-shop-ov-name';
			name.textContent = heading ? heading.textContent : '';
			var st = document.createElement( 'span' );
			st.className = 'do4u-shop-ov-state';
			st.textContent = label;
			a.append( dot, name, st );
			li.append( a );
			list.append( li );
		} );
		if ( overview && list && list.children.length > 1 ) {
			overview.hidden = false;
		}
		if ( ticked ) {
			ticked.textContent = fill( i18n.ticked, fields, entries );
		}
	}
	if ( review ) {
		review.querySelectorAll( '.do4u-shop-compare' ).forEach( function ( cmp ) {
			var cols = cmp.querySelectorAll( ':scope > div' );
			if ( cols.length < 2 || ! i18n.words ) {
				return;
			}
			var before = words( cols[ 0 ].querySelector( '.do4u-shop-value' ) );
			var after = words( cols[ 1 ].querySelector( '.do4u-shop-value' ) );
			var diff = after - before;
			var head = cols[ 1 ].querySelector( '.do4u-shop-col' );
			if ( head ) {
				var badge = document.createElement( 'span' );
				badge.className = 'do4u-shop-words' + ( diff > 0 ? ' is-up' : ( diff < 0 ? ' is-down' : '' ) );
				badge.textContent = fill( i18n.words, after, 0 ).replace( '%2$s', ( diff > 0 ? '+' : ( diff < 0 ? '\u2212' : '\u00b1' ) ) + Math.abs( diff ) );
				head.append( ' ', badge );
			}
		} );
		review.addEventListener( 'change', refresh );
		document.querySelectorAll( '[data-do4u-shop-tick]' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', refresh );
		} );
		refresh();
	}

	/*
	 * Progress of a running batch: first after 5 seconds, then every 15 seconds; reload when the suggestions are ready.
	 * While the tab is in the background nothing is asked; on return the page asks at once. After an error the page says
	 * so, offers "Try again" and tries again by itself after 30 seconds, at most five times in a row.
	 */
	var box = document.querySelector( '[data-do4u-shop-poll]' );
	if ( box && cfg.ajax && window.fetch && window.FormData ) {
		var bar = box.querySelector( '.do4u-shop-progress' );
		var text = box.querySelector( '.do4u-shop-progress-text' );
		var errBox = box.querySelector( '.do4u-shop-poll-error' );
		var errText = errBox ? errBox.querySelector( '.do4u-shop-poll-error-text' ) : null;
		var retry = errBox ? errBox.querySelector( '[data-do4u-shop-retry]' ) : null;
		var timer = null;
		var busy = false;
		var skipped = false;
		var failures = 0;
		var last = 0;
		var MAX_FAILURES = 5;
		var schedule = function ( ms ) {
			window.clearTimeout( timer );
			timer = window.setTimeout( poll, ms );
		};
		var setText = function ( node, value ) {
			// Only real changes, so a screen reader does not repeat the same text every 15 seconds.
			if ( node && node.textContent !== value ) {
				node.textContent = value;
			}
		};
		var fail = function ( message ) {
			failures++;
			var note = failures >= MAX_FAILURES ? i18n.pollStop : fill( i18n.pollFail, failures );
			if ( errBox ) {
				setText( errText, ( message ? message + ' ' : '' ) + note );
				errBox.hidden = false;
			}
			if ( failures < MAX_FAILURES ) {
				schedule( 30000 );
			}
		};
		var poll = function () {
			timer = null;
			if ( document.hidden ) {
				skipped = true;
				return;
			}
			if ( busy ) {
				return;
			}
			busy = true;
			last = Date.now();
			var data = new window.FormData();
			data.append( 'action', 'do4u_shop_status' );
			data.append( '_ajax_nonce', cfg.nonce );
			data.append( 'batch', box.getAttribute( 'data-do4u-shop-poll' ) );
			window.fetch( cfg.ajax, { method: 'POST', body: data, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.text().then( function ( raw ) {
						var json = null;
						try {
							json = JSON.parse( raw );
						} catch ( err ) {
							json = null;
						}
						// "-1" is valid JSON too (a number): only an object is an answer of the plugin.
						if ( json && 'object' === typeof json ) {
							return json;
						}
						// WordPress answers "-1" (status 403) when the security token of the page has expired.
						if ( 403 === r.status || '-1' === raw.trim() ) {
							return { success: false, data: { message: i18n.expired, expired: true } };
						}
						throw new Error( 'invalid answer' );
					} );
				} )
				.then( function ( r ) {
					busy = false;
					if ( r && r.data && r.data.expired ) {
						// Asking again cannot help: only a reload gives the page a new token.
						failures = MAX_FAILURES;
						if ( errBox ) {
							setText( errText, String( r.data.message || '' ) );
							if ( retry ) {
								retry.hidden = true;
							}
							errBox.hidden = false;
						}
						return;
					}
					if ( ! r || ! r.success ) {
						fail( r && r.data && r.data.message ? String( r.data.message ) : '' );
						return;
					}
					failures = 0;
					if ( errBox ) {
						errBox.hidden = true;
					}
					if ( 'running' !== r.data.status && 'starting' !== r.data.status ) {
						window.location.reload();
						return;
					}
					if ( bar && r.data.total ) {
						bar.max = r.data.total;
						bar.value = r.data.done;
					}
					setText( text, fill( i18n.progress, r.data.done, r.data.total ) );
					schedule( 15000 );
				} )
				.catch( function () {
					busy = false;
					fail( '' );
				} );
		};
		if ( retry ) {
			retry.addEventListener( 'click', function () {
				failures = 0;
				errBox.hidden = true;
				window.clearTimeout( timer );
				poll();
				if ( text ) {
					// The error box is gone; keep the keyboard focus on the progress.
					text.setAttribute( 'tabindex', '-1' );
					text.focus();
				}
			} );
		}
		document.addEventListener( 'visibilitychange', function () {
			if ( document.hidden || failures >= MAX_FAILURES ) {
				return;
			}
			if ( skipped || Date.now() - last >= 15000 ) {
				skipped = false;
				window.clearTimeout( timer );
				poll();
			}
		} );
		schedule( 5000 );
	}

	/*
	 * Review: word changes between the current value and the suggestion, in a closed details element. Added and removed
	 * words are marked with underline or strike-through and a hidden "added:"/"removed:" for screen readers, not by colour
	 * alone. Long texts (over 600 words) are left out.
	 */
	function tokens( node ) {
		if ( ! node || node.classList.contains( 'is-empty' ) ) {
			return [];
		}
		var copy = node.cloneNode( true );
		copy.querySelectorAll( '.do4u-shop-meta' ).forEach( function ( m ) {
			m.remove();
		} );
		copy.querySelectorAll( 'p, li, br, h1, h2, h3, h4, h5, h6, div' ).forEach( function ( el ) {
			el.append( ' ' );
		} );
		return copy.textContent.split( /\s+/ ).filter( Boolean );
	}
	function diffWords( a, b ) {
		var n = a.length;
		var m = b.length;
		var w = m + 1;
		var lcs = new Uint16Array( ( n + 1 ) * w );
		var i;
		var j;
		for ( i = n - 1; i >= 0; i-- ) {
			for ( j = m - 1; j >= 0; j-- ) {
				lcs[ i * w + j ] = a[ i ] === b[ j ] ? lcs[ ( i + 1 ) * w + j + 1 ] + 1 : Math.max( lcs[ ( i + 1 ) * w + j ], lcs[ i * w + j + 1 ] );
			}
		}
		var ops = [];
		var push = function ( op, word ) {
			var prev = ops[ ops.length - 1 ];
			if ( prev && prev.op === op ) {
				prev.words.push( word );
			} else {
				ops.push( { op: op, words: [ word ] } );
			}
		};
		i = 0;
		j = 0;
		while ( i < n && j < m ) {
			if ( a[ i ] === b[ j ] ) {
				push( '=', a[ i ] );
				i++;
				j++;
			} else if ( lcs[ ( i + 1 ) * w + j ] >= lcs[ i * w + j + 1 ] ) {
				push( '-', a[ i ] );
				i++;
			} else {
				push( '+', b[ j ] );
				j++;
			}
		}
		for ( ; i < n; i++ ) {
			push( '-', a[ i ] );
		}
		for ( ; j < m; j++ ) {
			push( '+', b[ j ] );
		}
		return ops;
	}
	if ( review && i18n.diffShow ) {
		review.querySelectorAll( '.do4u-shop-compare' ).forEach( function ( cmp ) {
			var cols = cmp.querySelectorAll( ':scope > div' );
			if ( cols.length < 2 ) {
				return;
			}
			var before = tokens( cols[ 0 ].querySelector( '.do4u-shop-value' ) );
			var after = tokens( cols[ 1 ].querySelector( '.do4u-shop-value' ) );
			if ( ! before.length || ! after.length || before.length > 600 || after.length > 600 ) {
				return;
			}
			var ops = diffWords( before, after );
			var added = 0;
			var removed = 0;
			ops.forEach( function ( o ) {
				if ( '+' === o.op ) {
					added += o.words.length;
				} else if ( '-' === o.op ) {
					removed += o.words.length;
				}
			} );
			if ( ! added && ! removed ) {
				return;
			}
			var details = document.createElement( 'details' );
			details.className = 'do4u-shop-diff';
			var summary = document.createElement( 'summary' );
			summary.textContent = i18n.diffShow + ' (' + fill( i18n.diffSum, added, removed ) + ')';
			var body = document.createElement( 'p' );
			body.className = 'do4u-shop-diff-body';
			ops.forEach( function ( o, k ) {
				if ( k > 0 ) {
					body.append( ' ' );
				}
				if ( '=' === o.op ) {
					body.append( o.words.join( ' ' ) );
					return;
				}
				var el = document.createElement( '+' === o.op ? 'ins' : 'del' );
				var sr = document.createElement( 'span' );
				sr.className = 'screen-reader-text';
				sr.textContent = ( '+' === o.op ? i18n.added : i18n.removed ) + ' ';
				el.append( sr, o.words.join( ' ' ) );
				body.append( el );
			} );
			details.append( summary, body );
			cmp.after( details );
		} );
	}
}() );
