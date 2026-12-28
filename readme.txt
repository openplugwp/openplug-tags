=== OPTags ===
Contributors: openplugwp
Tags: google analytics, tag manager, meta pixel, conversion tracking, consent
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Analytics, pixels and chats, started only after the visitor's yes. Counts forms, calls and orders.

== Description ==

Paste the code or the ID a service gave you. OPTags recognizes it, waits for the consent given in your cookie banner, and counts forms, calls and orders for all your services at once.

= What it does =

* 22 services. Statistics: Google Analytics, Google Tag Manager, Matomo, Clarity, Hotjar, Plausible, Fathom, Umami. Ads: Google, Meta, TikTok, LinkedIn, Pinterest, Microsoft, X, Snapchat, Reddit. Chat and newsletters: Tawk.to, Crisp, Tidio, HubSpot, Klaviyo.
* Each tag starts after the right yes, to statistics or to marketing. It listens to OPConsent, and to every banner that uses the WP Consent API or the consent mode of Google.
* Counts forms sent, clicks on phone, WhatsApp and email, and in WooCommerce products seen, cart, checkout and orders.
* Shows you the site with a panel that only you see: which tags have started, which wait, and what was counted.
* All pages, only some, or all except some.
* Leaves out the visits of who works on the site, and works with page caches.
* Finds the tags written in other plugins, and brings them here.

= What it leaves out =

* It does not ask for consent: a cookie banner does.
* It sends nothing from the server to the services.
* Only the services it knows: there is no box for a code of any kind. If yours is missing, ask for it on GitHub.

= For developers =

* `openplug_tags_here` filters whether a tag is on a page.
* In the browser, `openplugTags.tell( 'form', { form: 'quote' } )` counts something.

== External services ==

For its work, the plugin itself contacts no server. The services you add are contacted by the browser of your visitors, after their consent: which ones, and with which account, is your choice. Each receives what it reads in the browser, such as the address of the page and of the visitor, and what you chose to count: forms, contacts, and of an order its number, total and products. Never names, emails or phone numbers from us.

* Google Analytics, Tag Manager, Ads: [terms](https://policies.google.com/terms), [privacy](https://policies.google.com/privacy).
* Meta Pixel: [terms](https://www.facebook.com/legal/terms/businesstools), [privacy](https://www.facebook.com/privacy/policy/).
* TikTok Pixel: [terms](https://ads.tiktok.com/i18n/official/policy/terms), [privacy](https://www.tiktok.com/legal/privacy-policy).
* LinkedIn Insight Tag: [terms](https://www.linkedin.com/legal/user-agreement), [privacy](https://www.linkedin.com/legal/privacy-policy).
* Pinterest Tag: [terms](https://business.pinterest.com/en/pinterest-advertising-services-agreement/), [privacy](https://policy.pinterest.com/privacy-policy).
* Microsoft Advertising: [terms](https://www.microsoft.com/servicesagreement), [privacy](https://privacy.microsoft.com/privacystatement).
* Microsoft Clarity: [terms](https://clarity.microsoft.com/terms), [privacy](https://privacy.microsoft.com/privacystatement).
* Hotjar: [terms](https://www.hotjar.com/legal/policies/terms-of-service/), [privacy](https://www.hotjar.com/legal/policies/privacy/).
* X Pixel: [terms](https://x.com/en/tos), [privacy](https://x.com/en/privacy).
* Snapchat Pixel: [terms](https://www.snap.com/terms), [privacy](https://values.snap.com/privacy/privacy-policy).
* Reddit Pixel: [terms](https://redditinc.com/policies/user-agreement), [privacy](https://www.reddit.com/policies/privacy-policy).
* Plausible: [terms](https://plausible.io/terms), [privacy](https://plausible.io/data-policy).
* Fathom: [terms](https://usefathom.com/legal/terms), [privacy](https://usefathom.com/legal/privacy).
* Umami: [terms](https://umami.is/terms), [privacy](https://umami.is/privacy).
* HubSpot: [terms](https://legal.hubspot.com/terms-of-service), [privacy](https://legal.hubspot.com/privacy-policy).
* Klaviyo: [terms](https://www.klaviyo.com/legal/terms-of-service), [privacy](https://www.klaviyo.com/legal/privacy).
* Tawk.to: [terms](https://www.tawk.to/terms-of-service/), [privacy](https://www.tawk.to/privacy-policy/).
* Crisp: [terms](https://crisp.chat/en/terms/), [privacy](https://crisp.chat/en/privacy/).
* Tidio: [terms](https://www.tidio.com/terms/), [privacy](https://www.tidio.com/privacy-policy/).
* Matomo is on the server you write.

== Frequently Asked Questions ==

= My tags don't start. Why? =

They wait for a yes. If the site has no cookie banner, or the banner tells nobody what the visitor has chosen, the yes never comes. Click “Look at the site”: the panel says what we hear.

= I open my site, and Analytics does not see me. Why? =

You are signed in, and your visits are left out. Use a private window, or change it in Settings.

= Can I use it without a cookie banner? =

Yes, in Settings, if the law where your visitors are does not ask for consent. In Europe, statistics and marketing need it.

== Changelog ==

= 1.2.0 =
* From openplugwp.com: new versions show in Dashboard, Updates, and install with a click. Each one is signed, and one that is not ours is refused.

= 1.1.0 =
* Eleven more services: X, Snapchat, Reddit, Plausible, Fathom, Umami, HubSpot, Klaviyo, Tawk.to, Crisp and Tidio.
* The services are in groups: statistics, ads, chat and newsletters.
* A code of any kind can't be added any more: the WordPress.org directory does not allow it in new plugins. Those already on your site go on, and will stop with one of the next versions. Their page says what to do.
* The actions for AI tools are offered only where WordPress knows them.

= 1.0.0 =
* First public version.
