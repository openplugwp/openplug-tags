/**
 * The panel for who owns the site: which tags have started, which wait, and what was counted.
 */
( () => {
	const place = document.getElementById( 'openplug-tags' );
	const data = place && JSON.parse( place.textContent ).look;
	if ( ! data ) {
		return;
	}
	const words = data.words;
	const make = ( tag, text = '', className = '' ) => Object.assign( document.createElement( tag ), { textContent: text, className } );
	const host = make( 'div' );
	const box = host.attachShadow( { mode: 'closed' } );
	const style = make( 'style', `
		:host { all: initial; position: fixed; z-index: 2147483000; inset-block-end: 16px; inset-inline-start: 16px; }
		section { box-sizing: border-box; width: min(360px, calc(100vw - 32px)); max-height: 60vh; overflow: auto; padding: 16px; border-radius: 10px; background: #fff; color: #1d2327; box-shadow: 0 4px 32px rgba(0, 0, 0, .35); font: 14px/1.5 system-ui, sans-serif; }
		h2 { margin: 0 0 4px; font-size: 16px; }
		h3 { margin: 14px 0 4px; font-size: 13px; }
		p, ul { margin: 0 0 8px; padding: 0; }
		li { display: block; padding: 6px 0; border-top: 1px solid #e0e0e0; }
		.soft { color: #50575e; font-size: 13px; }
		.good { color: #00630f; }
		.wait { color: #7a4b00; }
		.bad { color: #a4262c; }
		a { color: #135e96; }
	` );
	const panel = make( 'section' );
	panel.setAttribute( 'aria-label', words.title );
	box.append( style, panel );
	document.body.append( host );

	const twice = new Set();
	const lookTwice = ( tags ) => {
		const others = [ ...document.querySelectorAll( 'script:not([data-openplug-tag])' ) ].filter( ( script ) => ! script.id.startsWith( 'openplug-tags' ) ).map( ( script ) => script.src + script.textContent );
		tags.filter( ( tag ) => tag.type !== 'code' && tag.type !== 'matomo' && others.some( ( text ) => text.includes( tag.values.id ) ) ).forEach( ( tag ) => {
			// Google's own script asks for others with the same ID: only a code written in the page counts.
			if ( others.some( ( text ) => text.includes( tag.values.id ) && ! /^https:\/\/(?:www\.googletagmanager\.com|connect\.facebook\.net)/.test( text ) ) ) {
				twice.add( tag.key );
			}
		} );
	};

	let last = '';
	let late = false;
	const tellHome = ( now ) => {
		const found = JSON.stringify( [ now.source, [ ...twice ] ] );
		if ( ! late || found === last ) {
			return;
		}
		last = found;
		const body = new URLSearchParams( { action: 'openplug_tags_seen', _ajax_nonce: data.nonce, banner: now.source } );
		twice.forEach( ( key ) => body.append( 'twice[]', key ) );
		fetch( data.url, { method: 'POST', credentials: 'same-origin', body } ).catch( () => {} );
	};
	let shown = null;
	const draw = ( now ) => {
		shown = now;
		const tags = make( 'ul' );
		now.tags.forEach( ( tag ) => {
			const item = make( 'li' );
			const [ text, mood ] = tag.failed ? [ words.blocked, 'bad' ] : tag.started ? [ words.started, 'good' ] : [ words.waits, 'wait' ];
			item.append( make( 'strong', tag.name ), document.createElement( 'br' ), make( 'span', text, mood ) );
			if ( twice.has( tag.key ) ) {
				item.append( make( 'p', words.twice, 'bad' ) );
			}
			tags.append( item );
		} );
		data.codes.forEach( ( name ) => {
			const item = make( 'li' );
			item.append( make( 'strong', name ), document.createElement( 'br' ), make( 'span', words.printed, 'good' ) );
			tags.append( item );
		} );
		const events = make( 'ul' );
		now.happened.forEach( ( event ) => {
			const item = make( 'li' );
			item.append( make( 'strong', words[ event.what ] || event.what ), make( 'span', event.to.length ? `: ${ event.to.join( ', ' ) }` : '' ) );
			events.append( item );
		} );
		const back = make( 'a', words.close );
		back.href = data.back;
		panel.replaceChildren( make( 'h2', words.title ), make( 'p', words.hint, 'soft' ), tags.children.length ? tags : make( 'p', words.none ), make( 'h3', words.consent ), make( 'p', words[ now.source ] ), make( 'h3', words.events ), events.children.length ? events : make( 'p', words.nothing, 'soft' ), back );
		tellHome( now );
	};
	window.openplugTags?.look( draw );
	setTimeout( () => { // A banner may come late, and what a theme adds too.
		late = true;
		if ( shown ) {
			lookTwice( shown.tags );
			window.openplugTags.look( draw );
		}
	}, 4000 );
} )();
