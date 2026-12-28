/**
 * Starts each tag when the visitor has said yes, and tells it what happens on the page.
 */
( () => {
	const place = document.getElementById( 'openplug-tags' );
	if ( ! place ) {
		return;
	}
	const settings = JSON.parse( place.textContent );
	const layer = ( window.dataLayer = window.dataLayer || [] );
	const google = window.gtag || function () {
		layer.push( arguments );
	};
	const started = new Set();
	const failed = new Set();
	const happened = [];
	let watcher = () => {}; // The panel for who owns the site: see look.js.

	/* Consent. Whoever asks for it, we hear it: the banner of OpenPlugWP, the WP Consent API, the consent mode of Google. */
	const states = {}; // What the consent mode of Google says now.
	const readState = ( entry ) => {
		if ( entry && entry[ 0 ] === 'consent' && [ 'default', 'update' ].includes( entry[ 1 ] ) && entry[ 2 ] && ! entry[ 2 ].region && ! entry.openplug ) {
			Object.assign( states, entry[ 2 ] );
			return true;
		}
		return false;
	};
	const signal = { statistics: 'analytics_storage', marketing: 'ad_storage', preferences: 'functionality_storage' };
	const source = () => {
		if ( settings.free ) {
			return 'free';
		}
		if ( window.openplugConsentGuard ) {
			return 'openplug';
		}
		if ( typeof window.wp_has_consent === 'function' && window.wp_consent_type ) {
			return 'api'; // Without a type, it says yes to everything: nobody has asked yet.
		}
		return Object.keys( states ).length ? 'google' : 'unknown';
	};
	const says = {
		free: () => true,
		openplug: ( needs, service ) => window.openplugConsentGuard.allowed( needs, service ),
		api: ( needs ) => needs.split( ' ' ).some( ( one ) => window.wp_has_consent( one ) ),
		google: ( needs ) => needs.split( ' ' ).some( ( one ) => states[ signal[ one ] ] === 'granted' ),
		unknown: () => false,
	};
	const may = ( tag ) => tag.purpose === 'none' || says[ source() ]( tag.purpose, tag.service );

	/* Google wants to know what it may do before anything else. If the banner does not tell it, we do. */
	let told = '';
	const tellGoogle = () => {
		if ( ! [ 'api', 'free' ].includes( source() ) || Object.keys( states ).length ) {
			return;
		}
		const state = ( purpose ) => ( says[ source() ]( purpose, '' ) ? 'granted' : 'denied' );
		const now = { ad_storage: state( 'marketing' ), ad_user_data: state( 'marketing' ), ad_personalization: state( 'marketing' ), analytics_storage: state( 'statistics' ), functionality_storage: state( 'preferences' ), personalization_storage: state( 'preferences' ) };
		if ( JSON.stringify( now ) !== told ) {
			const entry = ( function () {
				return arguments;
			} )( 'consent', told ? 'update' : 'default', now );
			entry.openplug = true;
			told = JSON.stringify( now );
			layer.push( entry );
		}
	};

	/* The services. "start" is called once; "tell" for each thing that happens. */
	const load = ( tag, url, attributes = {}, ready = () => {} ) => {
		const script = document.createElement( 'script' );
		script.async = true;
		script.dataset.openplugTag = tag.key;
		Object.entries( attributes ).forEach( ( [ name, value ] ) => script.setAttribute( name, value ) );
		script.addEventListener( 'load', ready );
		script.addEventListener( 'error', () => {
			failed.add( tag.key );
			watcher();
		} );
		script.src = url;
		document.head.append( script );
	};
	// For the services that keep no list of their own: what happens before their script is there waits for it.
	const later = {};
	const wait = ( tag, act ) => ( later[ tag.key ] ? later[ tag.key ].push( act ) : act() );
	const loadAndTell = ( tag, url, attributes ) => {
		later[ tag.key ] = [];
		load( tag, url, attributes, () => {
			const acts = later[ tag.key ];
			delete later[ tag.key ];
			acts.forEach( ( act ) => act() );
		} );
	};
	const plain = { form: 'Form sent', contact: 'Contact', cart: 'Add to cart', checkout: 'Checkout', purchase: 'Order' }; // For services where the name of an event is free.
	const queue = ( name, method ) => {
		if ( ! window[ name ] ) {
			const wait = function () {
				( wait[ method ] = wait[ method ] || [] ).push( arguments );
			};
			window[ name ] = wait;
		}
		return window[ name ];
	};
	const id = encodeURIComponent;
	const goods = ( { items = [] } ) => items.map( ( item ) => ( { item_id: item.id, item_name: item.name, item_category: item.category, price: item.price, quantity: item.quantity } ) );
	const money = ( { value, currency } ) => ( currency && value !== undefined ? { value, currency } : {} );
	const count = ( { items = [] } ) => items.reduce( ( sum, item ) => sum + item.quantity, 0 );
	let googleLoaded = false;
	const googleTag = ( tag ) => {
		if ( ! googleLoaded ) {
			googleLoaded = true;
			load( tag, `https://www.googletagmanager.com/gtag/js?id=${ id( tag.values.id ) }` ); // One for all the tags of Google.
			google( 'js', new Date() );
		}
		google( 'config', tag.values.id );
	};
	const services = {
		ga4: {
			start: googleTag,
			tell( tag, what, data ) {
				const name = { form: 'generate_lead', contact: 'contact', view: 'view_item', cart: 'add_to_cart', checkout: 'begin_checkout', purchase: 'purchase' }[ what ];
				const more = { form: { form_id: data.form }, contact: { method: data.method }, purchase: { transaction_id: data.id, tax: data.tax, shipping: data.shipping } }[ what ] || {};
				google( 'event', name, { send_to: tag.values.id, ...money( data ), ...( data.items ? { items: goods( data ) } : {} ), ...more } );
			},
		},
		gtm: {
			start( tag ) {
				layer.push( { 'gtm.start': Date.now(), event: 'gtm.js' } );
				load( tag, `https://www.googletagmanager.com/gtm.js?id=${ id( tag.values.id ) }` );
			},
			tell( tag, what, data ) {
				const name = { form: 'form_sent', contact: 'contact', view: 'view_item', cart: 'add_to_cart', checkout: 'begin_checkout', purchase: 'purchase' }[ what ];
				if ( data.items ) {
					layer.push( { ecommerce: null } );
					layer.push( { event: name, ecommerce: { ...money( data ), items: goods( data ), ...( what === 'purchase' ? { transaction_id: data.id, tax: data.tax, shipping: data.shipping } : {} ) } } );
				} else {
					layer.push( { event: name, form_id: data.form, method: data.method } );
				}
			},
		},
		ads: {
			start: googleTag,
			tell( tag, what, data ) {
				if ( tag.values[ what ] ) {
					google( 'event', 'conversion', { send_to: `${ tag.values.id }/${ tag.values[ what ] }`, ...money( data ), ...( data.id ? { transaction_id: data.id } : {} ) } );
				}
				return Boolean( tag.values[ what ] );
			},
		},
		meta: {
			start( tag ) {
				if ( ! window.fbq ) {
					const wait = ( window.fbq = function () {
						wait.callMethod ? wait.callMethod( ...arguments ) : wait.queue.push( arguments );
					} );
					window._fbq = window._fbq || wait;
					Object.assign( wait, { push: wait, loaded: true, version: '2.0', queue: [] } );
					load( tag, 'https://connect.facebook.net/en_US/fbevents.js' );
				}
				window.fbq( 'init', tag.values.id );
				window.fbq( 'trackSingle', tag.values.id, 'PageView' );
			},
			tell( tag, what, data ) {
				const name = { form: 'Lead', contact: 'Contact', view: 'ViewContent', cart: 'AddToCart', checkout: 'InitiateCheckout', purchase: 'Purchase' }[ what ];
				const more = data.items ? { content_type: 'product', contents: data.items.map( ( item ) => ( { id: item.id, quantity: item.quantity } ) ), content_ids: data.items.map( ( item ) => item.id ), num_items: count( data ) } : {};
				window.fbq( 'trackSingle', tag.values.id, name, { ...money( data ), ...more }, data.id ? { eventID: `order-${ data.id }` } : {} );
			},
		},
		tiktok: {
			start( tag ) {
				if ( ! window.ttq ) {
					window.TiktokAnalyticsObject = 'ttq';
					const wait = ( window.ttq = [] );
					wait.methods = [ 'page', 'track', 'identify', 'instances', 'debug', 'on', 'off', 'once', 'ready', 'alias', 'group', 'enableCookie', 'disableCookie', 'holdConsent', 'revokeConsent', 'grantConsent' ];
					const teach = ( one ) => wait.methods.forEach( ( method ) => ( one[ method ] = ( ...values ) => one.push( [ method, ...values ] ) ) );
					teach( wait );
					wait.instance = ( name ) => {
						const one = wait._i[ name ] || [];
						teach( one );
						return one;
					};
					wait._i = {};
					wait._t = {};
					wait._o = {};
				}
				const url = 'https://analytics.tiktok.com/i18n/pixel/events.js';
				window.ttq._i = window.ttq._i || {};
				window.ttq._i[ tag.values.id ] = Object.assign( [], { _u: url } );
				window.ttq._t = { ...window.ttq._t, [ tag.values.id ]: Date.now() };
				window.ttq._o = { ...window.ttq._o, [ tag.values.id ]: {} };
				load( tag, `${ url }?sdkid=${ id( tag.values.id ) }&lib=ttq` );
				window.ttq.page();
			},
			tell( tag, what, data ) {
				const name = { form: 'Lead', contact: 'Contact', view: 'ViewContent', cart: 'AddToCart', checkout: 'InitiateCheckout', purchase: 'Purchase' }[ what ];
				const one = window.ttq.instance ? window.ttq.instance( tag.values.id ) : window.ttq;
				one.track( name, { ...money( data ), ...( data.items ? { contents: data.items.map( ( item ) => ( { content_id: item.id, content_type: 'product', content_name: item.name, price: item.price, quantity: item.quantity } ) ) } : {} ) } );
			},
		},
		linkedin: {
			start( tag ) {
				window._linkedin_partner_id = tag.values.id;
				( window._linkedin_data_partner_ids = window._linkedin_data_partner_ids || [] ).push( tag.values.id );
				queue( 'lintrk', 'q' );
				load( tag, 'https://snap.licdn.com/li.lms-analytics/insight.min.js' );
			},
			tell( tag, what ) {
				if ( tag.values[ what ] ) {
					window.lintrk( 'track', { conversion_id: Number( tag.values[ what ] ) } );
				}
				return Boolean( tag.values[ what ] );
			},
		},
		pinterest: {
			start( tag ) {
				if ( ! window.pintrk ) {
					const wait = ( window.pintrk = function () {
						wait.queue.push( Array.prototype.slice.call( arguments ) );
					} );
					Object.assign( wait, { queue: [], version: '3.0' } );
					load( tag, 'https://s.pinimg.com/ct/core.js' );
				}
				window.pintrk( 'load', tag.values.id );
				window.pintrk( 'page' );
			},
			tell( tag, what, data ) {
				const name = { form: 'lead', contact: 'contact', view: 'pagevisit', cart: 'addtocart', checkout: 'initiatecheckout', purchase: 'checkout' }[ what ];
				window.pintrk( 'track', name, { ...money( data ), ...( data.id ? { order_id: data.id } : {} ), ...( data.items ? { order_quantity: count( data ), line_items: data.items.map( ( item ) => ( { product_id: item.id, product_name: item.name, product_price: item.price, product_quantity: item.quantity } ) ) } : {} ) } );
			},
		},
		bing: {
			// The first one has the usual name. Each of the others needs its own, or it would never start.
			queue: ( tag ) => ( tag === settings.tags.find( ( { type } ) => type === 'bing' ) ? 'uetq' : `uetq_${ tag.values.id }` ),
			start( tag ) {
				const name = this.queue( tag );
				window[ name ] = window[ name ] || [];
				window[ name ].push( 'consent', 'default', { ad_storage: 'granted' } ); // We are here only after the yes.
				const script = document.createElement( 'script' );
				script.async = true;
				script.dataset.openplugTag = tag.key;
				script.addEventListener( 'load', () => {
					if ( window.UET && Array.isArray( window[ name ] ) ) {
						window[ name ] = new window.UET( { ti: tag.values.id, enableAutoSpaTracking: true, q: window[ name ] } );
						window[ name ].push( 'pageLoad' );
					}
				} );
				script.addEventListener( 'error', () => {
					failed.add( tag.key );
					watcher();
				} );
				script.src = 'https://bat.bing.com/bat.js';
				document.head.append( script );
			},
			tell( tag, what, data ) {
				const name = { form: 'generate_lead', contact: 'contact', view: 'view_item', cart: 'add_to_cart', checkout: 'begin_checkout', purchase: 'purchase' }[ what ];
				window[ this.queue( tag ) ].push( 'event', name, data.currency && data.value !== undefined ? { revenue_value: data.value, currency: data.currency, ...( data.id ? { transaction_id: data.id } : {} ) } : {} );
			},
		},
		clarity: {
			start( tag ) {
				queue( 'clarity', 'q' );
				window.clarity( 'consentv2', { ad_Storage: says[ source() ]( 'marketing', '' ) ? 'granted' : 'denied', analytics_Storage: 'granted' } );
				load( tag, `https://www.clarity.ms/tag/${ id( tag.values.id ) }` );
			},
			tell: ( tag, what ) => void window.clarity( 'event', what ),
		},
		hotjar: {
			start( tag ) {
				queue( 'hj', 'q' );
				window._hjSettings = { hjid: Number( tag.values.id ), hjsv: 6 };
				load( tag, `https://static.hotjar.com/c/hotjar-${ id( tag.values.id ) }.js?sv=6` );
			},
			tell: ( tag, what ) => void window.hj( 'event', what ),
		},
		matomo: {
			start( tag ) {
				const list = ( window._paq = window._paq || [] );
				list.push( [ 'trackPageView' ], [ 'enableLinkTracking' ], [ 'setTrackerUrl', `${ tag.values.url }matomo.php` ], [ 'setSiteId', tag.values.id ] );
				load( tag, `${ tag.values.url }matomo.js` );
			},
			tell( tag, what, data ) {
				if ( what === 'purchase' ) {
					data.items.forEach( ( item ) => window._paq.push( [ 'addEcommerceItem', item.id, item.name, item.category, item.price, item.quantity ] ) );
					window._paq.push( [ 'trackEcommerceOrder', data.id, data.value, undefined, data.tax, data.shipping ] );
				} else {
					window._paq.push( [ 'trackEvent', data.items ? 'Shop' : 'Contact', what, String( data.method || data.form || data.items?.[ 0 ]?.name || '' ) ] );
				}
			},
		},
		x: {
			start( tag ) {
				if ( ! window.twq ) {
					const list = ( window.twq = function () {
						list.exe ? list.exe( ...arguments ) : list.queue.push( arguments );
					} );
					Object.assign( list, { version: '1.1', queue: [] } );
					load( tag, 'https://static.ads-twitter.com/uwt.js' );
				}
				window.twq( 'config', tag.values.id );
			},
			tell( tag, what, data ) {
				if ( tag.values[ what ] ) {
					window.twq( 'event', tag.values[ what ], { ...money( data ), ...( data.id ? { conversion_id: data.id } : {} ), ...( data.items ? { contents: data.items.map( ( item ) => ( { content_type: 'product', content_id: item.id, content_name: item.name, content_price: item.price, num_items: item.quantity } ) ) } : {} ) } );
				}
				return Boolean( tag.values[ what ] );
			},
		},
		snapchat: {
			start( tag ) {
				if ( ! window.snaptr ) {
					const list = ( window.snaptr = function () {
						list.handleRequest ? list.handleRequest( ...arguments ) : list.queue.push( arguments );
					} );
					list.queue = [];
					load( tag, 'https://sc-static.net/scevent.min.js' );
				}
				window.snaptr( 'init', tag.values.id );
				window.snaptr( 'track', 'PAGE_VIEW' );
			},
			tell( tag, what, data ) {
				const name = { form: 'SIGN_UP', contact: 'CUSTOM_EVENT_1', view: 'VIEW_CONTENT', cart: 'ADD_CART', checkout: 'START_CHECKOUT', purchase: 'PURCHASE' }[ what ];
				const { value: price, currency } = money( data );
				window.snaptr( 'track', name, { ...( currency ? { price, currency } : {} ), ...( data.id ? { transaction_id: data.id } : {} ), ...( data.items ? { item_ids: data.items.map( ( item ) => item.id ), number_items: count( data ) } : {} ) } );
			},
		},
		reddit: {
			start( tag ) {
				if ( ! window.rdt ) {
					const list = ( window.rdt = function () {
						list.sendEvent ? list.sendEvent( ...arguments ) : list.callQueue.push( arguments );
					} );
					list.callQueue = [];
					load( tag, 'https://www.redditstatic.com/ads/pixel.js' );
				}
				window.rdt( 'init', tag.values.id );
				window.rdt( 'track', 'PageVisit' );
			},
			tell( tag, what, data ) {
				const name = { form: 'Lead', view: 'ViewContent', cart: 'AddToCart', purchase: 'Purchase' }[ what ] || 'Custom';
				const more = data.items ? { itemCount: count( data ), products: data.items.map( ( item ) => ( { id: item.id, name: item.name, category: item.category } ) ) } : {};
				window.rdt( 'track', name, { ...money( data ), ...more, ...( name === 'Custom' ? { customEventName: plain[ what ] } : {} ), ...( data.id ? { transactionId: data.id, conversionId: `order-${ data.id }` } : {} ) } );
			},
		},
		plausible: {
			start( tag ) {
				queue( 'plausible', 'q' );
				window.plausible.init = window.plausible.init || ( ( options ) => ( window.plausible.o = options || {} ) );
				window.plausible.init();
				load( tag, `https://plausible.io/js/${ id( tag.values.id ) }.js` );
			},
			tell( tag, what, data ) {
				if ( plain[ what ] ) {
					window.plausible( plain[ what ], what === 'purchase' && data.currency ? { revenue: { amount: data.value, currency: data.currency } } : {} );
				}
				return Boolean( plain[ what ] );
			},
		},
		fathom: {
			start: ( tag ) => loadAndTell( tag, 'https://cdn.usefathom.com/script.js', { 'data-site': tag.values.id } ),
			tell( tag, what, data ) {
				if ( plain[ what ] ) {
					wait( tag, () => window.fathom.trackEvent( plain[ what ], what === 'purchase' ? { _value: Math.round( data.value * 100 ) } : {} ) ); // In cents.
				}
				return Boolean( plain[ what ] );
			},
		},
		umami: {
			start: ( tag ) => loadAndTell( tag, 'https://cloud.umami.is/script.js', { 'data-website-id': tag.values.id } ),
			tell( tag, what, data ) {
				if ( plain[ what ] ) {
					wait( tag, () => window.umami.track( plain[ what ], what === 'purchase' && data.currency ? { revenue: data.value, currency: data.currency } : {} ) );
				}
				return Boolean( plain[ what ] );
			},
		},
		hubspot: {
			start: ( tag ) => load( tag, `https://${ tag.values.id }.js`, { id: 'hs-script-loader' } ),
			tell: () => false, // It looks at the forms by itself.
		},
		klaviyo: {
			start: ( tag ) => load( tag, `https://static.klaviyo.com/onsite/js/${ id( tag.values.id ) }/klaviyo.js?company_id=${ id( tag.values.id ) }` ),
			tell: () => false,
		},
		tawk: {
			start( tag ) {
				window.Tawk_API = window.Tawk_API || {};
				window.Tawk_LoadStart = new Date();
				load( tag, `https://embed.tawk.to/${ tag.values.id }`, { charset: 'UTF-8', crossorigin: '*' } );
			},
			tell: () => false,
		},
		crisp: {
			start( tag ) {
				window.$crisp = window.$crisp || [];
				window.CRISP_WEBSITE_ID = tag.values.id;
				load( tag, 'https://client.crisp.chat/l.js' );
			},
			tell: () => false,
		},
		tidio: {
			start: ( tag ) => load( tag, `https://code.tidio.co/${ id( tag.values.id ) }.js` ),
			tell: () => false,
		},
		code: { // Only those of before 1.1.
			start( tag ) {
				const pieces = document.createElement( 'template' );
				pieces.innerHTML = tag.values.code;
				// A script made by innerHTML does not run: it is made again. In order, and what comes after a file waits for it, as in a page.
				const scripts = [ ...pieces.content.querySelectorAll( 'script' ) ];
				const next = () => {
					const old = scripts.shift();
					if ( ! old ) {
						return;
					}
					const script = document.createElement( 'script' );
					// Only what the browser will load: the others never say that they are ready.
					const waits = old.hasAttribute( 'src' ) && ! old.async && ! old.defer && ! old.noModule && /^(?:(?:text|application)\/(?:x-)?(?:java|ecma)script)?$/i.test( old.type );
					waits && [ 'load', 'error' ].forEach( ( name ) => script.addEventListener( name, next ) );
					script.async = old.hasAttribute( 'async' );
					script.dataset.openplugTag = tag.key;
					script.textContent = old.textContent;
					[ ...old.attributes ].forEach( ( { name, value } ) => script.setAttribute( name, value ) );
					old.replaceWith( script );
					waits || next();
				};
				tag.place === 'head' ? document.head.append( pieces.content ) : tag.place === 'body' ? document.body.prepend( pieces.content ) : document.body.append( pieces.content );
				next();
			},
			tell: () => false,
		},
	};

	/* What happens on the page. A tag that starts later hears what it has missed. */
	const tell = ( tag, { what, data, to } ) => {
		try {
			if ( services[ tag.type ].tell( tag, what, data ) !== false ) {
				to.push( tag.name );
			}
		} catch ( error ) {
			window.console.error( error ); // One service that breaks must not stop the others.
		}
	};
	const happen = ( what, data = {} ) => {
		const event = { what, data, to: [] };
		happened.push( event );
		settings.tags.filter( ( tag ) => started.has( tag.key ) && may( tag ) ).forEach( ( tag ) => tell( tag, event ) ); // The yes may have been taken back.
		document.dispatchEvent( new CustomEvent( 'openplug-tags', { detail: { what, data } } ) );
		watcher();
	};
	const go = () => {
		tellGoogle();
		settings.tags.filter( ( tag ) => ! started.has( tag.key ) && services[ tag.type ] && may( tag ) ).forEach( ( tag ) => {
			started.add( tag.key );
			try {
				services[ tag.type ].start( tag );
			} catch ( error ) {
				window.console.error( error );
				failed.add( tag.key );
			}
			happened.forEach( ( event ) => tell( tag, event ) );
		} );
		watcher();
	};

	/* Forms. */
	const jquery = ( name, act ) => {
		const listen = () => window.jQuery && window.jQuery( document ).on( name, act );
		listen() || window.addEventListener( 'load', listen ); // It may come after us.
	};
	const watchForms = () => {
		const sent = ( form ) => happen( 'form', { form: String( form || '' ) } );
		document.addEventListener( 'openplug-forms:sent', ( event ) => sent( event.detail?.form ) );
		document.addEventListener( 'wpcf7mailsent', ( event ) => sent( event.detail?.contactFormId ) );
		document.addEventListener( 'fluentform_submission_success', ( event ) => sent( event.detail?.form?.dataset?.form_id ) );
		// Their forms with one question at a time tell it to the body, and the event stops there.
		document.body.addEventListener( 'fluentform_submission_success', ( event ) => event.target === document.body && event.detail?.form_id && sent( event.detail.form_id ) );
		jquery( 'nfFormSubmitResponse', ( event, answer ) => sent( answer?.id ) );
		jquery( 'wpformsAjaxSubmitSuccess', ( event ) => sent( event.target?.dataset?.formid ) );
		jquery( 'gform_confirmation_loaded', ( event, form ) => sent( form ) );
		jquery( 'submit_success', ( event ) => sent( event.target?.name ) );
		jquery( 'frmFormComplete', ( event, form ) => sent( form?.id ) );
		jquery( 'forminator:form:submit:success', ( event ) => sent( event.target?.dataset?.formId ) );
		// Some send the form by opening the page again, with the thanks in it.
		const thanks = document.querySelector( '.frm_forms .frm_message, .gform_confirmation_message, .wpforms-confirmation-container, .wpforms-confirmation-container-full' );
		thanks && sent( ( thanks.closest( '[id^="wpforms-"], [id^="frm_form_"], [id^="gform_"]' )?.id.match( /\d+/ ) || [] )[ 0 ] );
	};

	/* Phone, email, WhatsApp. */
	const watchContacts = () => document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest?.( 'a[href]' );
		const method = link && ( /^tel:/i.test( link.href ) ? 'phone' : /^mailto:/i.test( link.href ) ? 'email' : /^(?:whatsapp:|https?:\/\/(?:wa\.me|(?:api|web)\.whatsapp\.com)\/)/i.test( link.href ) ? 'whatsapp' : '' );
		if ( method ) {
			happen( 'contact', { method } ); // Never the number or the address.
		}
	}, true );

	/* Shop. */
	const watchShop = () => {
		const shop = document.getElementById( 'openplug-tags-shop' );
		if ( ! shop ) {
			return;
		}
		const { event: what, parts = [], ...data } = JSON.parse( shop.textContent );
		if ( what === 'purchase' ) {
			// The page of thanks can be opened again: an order counts once.
			const memory = 'openplug-tags-orders';
			let orders = [];
			try {
				orders = JSON.parse( window.localStorage.getItem( memory ) || '[]' );
			} catch {}
			if ( orders.includes( data.id ) ) {
				return;
			}
			happen( what, data );
			const remember = () => {
				if ( happened.some( ( one ) => one.what === 'purchase' && one.to.length ) ) {
					try {
						window.localStorage.setItem( memory, JSON.stringify( [ ...orders, data.id ].slice( -20 ) ) );
					} catch {}
				}
			};
			remember();
			window.addEventListener( 'pagehide', remember );
			return;
		}
		if ( what ) {
			happen( what, data );
		}
		const added = ( ...items ) => items.length && happen( 'cart', { currency: data.currency, value: Math.round( items.reduce( ( sum, item ) => sum + item.price * item.quantity, 0 ) * 100 ) / 100, items } );
		const written = ( button ) => ( { ...JSON.parse( button.dataset.openplugItem ), quantity: Number( button.dataset.quantity ) || 1 } );
		jquery( 'added_to_cart', ( event, fragments, hash, button ) => button?.[ 0 ]?.dataset.openplugItem && added( written( button[ 0 ] ) ) );
		// The buttons of the blocks only say that something is in the cart: what, is on the one just pressed.
		let pressed = [];
		document.addEventListener( 'click', ( { target } ) => {
			const button = target.closest?.( 'button.wc-interactive[data-openplug-item]' );
			button && pressed.push( [ Date.now(), written( button ) ] );
		}, true );
		document.addEventListener( 'wc-blocks_added_to_cart', () => {
			added( ...pressed.filter( ( [ time ] ) => time > Date.now() - 15000 ).map( ( one ) => one[ 1 ] ) );
			pressed = [];
		}, true );
		if ( what === 'view' ) {
			let chosen;
			jquery( 'found_variation', ( event, variation ) => ( chosen = variation ) );
			document.querySelector( 'form.cart' )?.addEventListener( 'submit', ( { target } ) => {
				const { variation_id: variation, quantity } = target.elements;
				if ( parts.length ) { // A group: each product has its own quantity.
					added( ...parts.map( ( item ) => ( { ...item, quantity: Number( target.elements[ `quantity[${ item.id }]` ]?.value ) || 0 } ) ).filter( ( item ) => item.quantity ) );
					return;
				}
				const price = chosen && String( chosen.variation_id ) === variation?.value && Number( chosen.display_price );
				added( { ...data.items[ 0 ], ...( variation?.value ? { id: variation.value } : {} ), ...( price ? { price } : {} ), quantity: Number( quantity?.value ) || 1 } );
			} );
		}
	};

	layer.forEach( readState );
	const push = layer.push;
	layer.push = function ( ...entries ) {
		const answer = push.apply( layer, entries );
		if ( entries.filter( readState ).length ) {
			go();
		}
		return answer;
	};
	[ 'openplug-consent', 'wp_listen_for_consent_change', 'wp_consent_type_defined' ].forEach( ( name ) => document.addEventListener( name, () => go() ) );

	window.openplugTags = {
		tell: happen, // For a theme: openplugTags.tell( 'form', { form: 'quote' } ).
		look( act ) {
			watcher = () => act( { source: source(), tags: settings.tags.map( ( tag ) => ( { ...tag, started: started.has( tag.key ), failed: failed.has( tag.key ) } ) ), happened } );
			watcher();
		},
	};
	go();
	settings.events.includes( 'form' ) && watchForms();
	settings.events.includes( 'contact' ) && watchContacts();
	settings.events.includes( 'shop' ) && ( document.readyState === 'complete' ? watchShop() : window.addEventListener( 'DOMContentLoaded', watchShop ) );
} )();
