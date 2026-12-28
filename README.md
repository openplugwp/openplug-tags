# OPTags

**Analytics, pixels and chats, started only after the visitor's yes.**

Paste the code or the ID a service gave you. OPTags recognizes it, waits for the consent given in your cookie banner, and counts forms, calls and orders for all your services at once.

Requires WordPress 6.4 and PHP 7.4, or newer. Tested up to WordPress 7.2. Part of OpenPlugWP: open source WordPress plugins, written from scratch.

![The tags of a site, and the services to choose from](.github/screenshot.png)

## What it does

- 22 services. Statistics: Google Analytics, Google Tag Manager, Matomo, Clarity, Hotjar, Plausible, Fathom, Umami. Ads: Google, Meta, TikTok, LinkedIn, Pinterest, Microsoft, X, Snapchat, Reddit. Chat and newsletters: Tawk.to, Crisp, Tidio, HubSpot, Klaviyo.
- **Paste the whole code**: it finds the ID in it.
- **Each tag starts after the right yes**, to statistics or to marketing. It listens to OPConsent, and to every banner that uses the WP Consent API or the consent mode of Google.
- **Counts what matters**, and tells each service in its own words: forms sent, clicks on phone, WhatsApp and email, and in WooCommerce products seen, cart, checkout and orders. An order counts once.
- Shows you the site with a panel that only you see: which tags have started, which wait, what was counted, and whether something else on the site adds the same tag.
- All pages, only some, or all except some.
- Leaves out the visits of who works on the site.
- Works with page caches: the same page is right for everybody.
- Finds the tags written in other plugins, and brings them here.

## Install

Clone the repository into the plugins folder of your site, then activate OPTags from the Plugins page:

```
git clone https://github.com/openplugwp/openplug-tags.git wp-content/plugins/openplug-tags
```

Without git: **Code → Download ZIP**, unzip it, rename the folder to `openplug-tags` and copy it to `wp-content/plugins`.

## First steps

1. Open **OpenPlugWP → Tags**, paste what the service gave you, and add the tag.
2. Click **Look at the site**, answer the cookie banner, and see the tag start.
3. Take the same tag away from the theme or from other plugins, if the panel says that it is there twice.

## Your data

- Three options: the settings, the tags, and what the last look at the site has found.
- For its work the server contacts nobody. The browser of your visitors contacts the services you add, after their yes.
- What the services are told never has names, emails or phone numbers. Of an order: its number, total, tax, shipping and products.
- In the browser of who buys, the numbers of the last orders counted, so that none counts twice.
- Deleting the plugin removes the options.
- The copy from openplugwp.com asks our site for the list of the new versions, when WordPress looks for its own. The list is the same for everybody: the question does not say which site asks, nor which plugins it has. `add_filter( 'openplug_updates', '__return_false' );` turns it off.

## What it leaves out

- It does not ask for consent: a cookie banner does.
- A tag that has started can't be stopped on the same page: if a visitor changes idea, the banner must load the page again. OPConsent does.
- It sends nothing from the server to the services (Conversions API and the like).
- Only the services it knows: there is no box for a code of any kind. If yours is missing, ask for it on GitHub.
- Forms are counted when they are sent without leaving the page. For a form that opens a page of thanks, a theme can call `openplugTags.tell( 'form' )`.

## For developers

- What the plugin can do is described for programs and AI too: `GET /wp-json/openplug/v1/actions` lists every action with what it needs, `POST /wp-json/openplug/v1/actions/openplug-tags/{action}` does it. With WP-CLI: `wp openplug actions --user=<login>`. From WordPress 6.9 they are also abilities. Always with the permissions of who is signed in.
- `openplug_tags_here` filters whether a tag is on a page.
- In the browser, `openplugTags.tell( 'form', { form: 'quote' } )` counts something, and the event `openplug-tags` of the document says what was counted.

## Tests

They need Node 22, WP-CLI and a throwaway WordPress with only this plugin active, user and password `admin`. **Never run them on a real site**: they change content, and at the end they delete the plugin.

```
SITE_URL=http://localhost:8080 SITE_PATH=/path/to/wordpress WP=wp node tests/test.mjs
```

## Contributing

Issues and pull requests are welcome, in English. For a new feature, open an issue first: every plugin does one job, and stays small on purpose.

Some files are the same in every OpenPlugWP plugin and are not changed here: `includes/suite.php`, `includes/actions.php`, `includes/settings.php`, `includes/settings.css`, `includes/settings.js`, `includes/leave.php` and `tests/lib.mjs`.

What changed in each version is in the changelog of [readme.txt](readme.txt).

## License

[GPL-2.0-or-later](LICENSE)
