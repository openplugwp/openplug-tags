=== OPTags ===
Contributors: openplugwp
Tags: google analytics, tag manager, meta pixel, conversion tracking, consent
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Analytics, pixels and your own codes, started only after the visitor's yes. Counts forms, calls and orders.

== Description ==

Paste the code or the ID a service gave you. OPTags recognizes it, waits for the consent given in your cookie banner, and counts forms, calls and orders for all your services at once.

= What it does =

* Google Analytics, Google Tag Manager, Google Ads, Meta Pixel, TikTok, LinkedIn, Pinterest, Microsoft Advertising, Clarity, Hotjar, Matomo, and any other code.
* Each tag starts after the right yes, to statistics or to marketing. It listens to OPConsent, and to every banner that uses the WP Consent API or the consent mode of Google.
* Counts forms sent, clicks on phone, WhatsApp and email, and in WooCommerce products seen, cart, checkout and orders.
* Shows you the site with a panel that only you see: which tags have started, which wait, and what was counted.
* All pages, only some, or all except some.
* Leaves out the visits of who works on the site, and works with page caches.
* Finds the tags written in other plugins, and brings them here.

= What it leaves out =

* It does not ask for consent: a cookie banner does.
* It sends nothing from the server to the services.
* Codes that write in the page with `document.write` work only if they need no consent.

= For developers =

* `openplug_tags_here` filters whether a tag is on a page.
* In the browser, `openplugTags.tell( 'form', { form: 'quote' } )` counts something.

== External services ==

The plugin contacts no server. The services you add are contacted by the browser of your visitors, after their consent: which ones, and with which account, is your choice. Each has its own terms and privacy policy: Google (https://policies.google.com/privacy), Meta (https://www.facebook.com/privacy/policy/), TikTok (https://www.tiktok.com/legal/privacy-policy), LinkedIn (https://www.linkedin.com/legal/privacy-policy), Pinterest (https://policy.pinterest.com/privacy-policy), Microsoft (https://privacy.microsoft.com/privacystatement), Hotjar (https://www.hotjar.com/legal/policies/privacy/). Matomo is on the server you write.

== Frequently Asked Questions ==

= My tags don't start. Why? =

They wait for a yes. If the site has no cookie banner, or the banner tells nobody what the visitor has chosen, the yes never comes. Click “Look at the site”: the panel says what we hear.

= I open my site, and Analytics does not see me. Why? =

You are signed in, and your visits are left out. Use a private window, or change it in Settings.

= Can I use it without a cookie banner? =

Yes, in Settings, if the law where your visitors are does not ask for consent. In Europe, statistics and marketing need it.

== Changelog ==

= 1.0.0 =
* First public version.
