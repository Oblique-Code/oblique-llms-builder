=== Oblique LLMs.txt Builder ===
Contributors: obliquecode, nurulanam
Tags: llms.txt, ai seo, ai search, llm, sitemap
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create your llms.txt visually. Drag-and-drop sections, auto-generate from your content, and serve /llms.txt to AI assistants and AI search.

== Description ==

**Help AI assistants and AI search engines understand your site.**

`llms.txt` is a proposed standard ([llmstxt.org](https://llmstxt.org/)): a short Markdown file at `yourdomain.com/llms.txt` that tells large language models what your site is about and which pages matter most. AI tools can read it instead of guessing from your navigation, menus and page HTML.

Oblique LLMs.txt Builder creates that file for you inside WordPress, with a visual drag-and-drop editor and a live preview. There is nothing to upload and no code to write.

= Features =

* **Drag-and-drop builder.** Add sections, then reorder sections and links with drag handles.
* **Live preview.** See the exact Markdown your visitors' AI tools will read while you edit.
* **Priorities.** Mark each section High, Medium or Low. High-priority sections are listed first.
* **Auto-generate from your content.** Build sections from any public post type, taxonomy, monthly archive or author page in one click. Post excerpts become link summaries.
* **Exclude what doesn't belong.** Search posts by title and leave them out. Excluded posts show as removable tags.
* **Append or replace.** Add generated sections to what you have, or start fresh. Sections with the same title merge and duplicate URLs are skipped.
* **Sitemap import.** Import up to 50 URLs from your own XML sitemap or sitemap index.
* **Served automatically.** The file is served at `/llms.txt` through WordPress rewrite rules. No physical file, no FTP.
* **llms-full.txt, too.** Optionally publish `/llms-full.txt`: the full text of every page you link, in the same order, so AI tools can read your content without crawling it.
* **Respects your SEO settings.** Password-protected posts and anything marked noindex in Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework are left out automatically.
* **Fast.** Both files are cached and sent with HTTP caching headers. The cache clears when you save, when you edit content, and when you change your site title, address or permalinks.
* **Private by design.** No external services, no accounts, no tracking. Your content never leaves your site.
* **Translation-ready** and built to the WordPress coding standards.

= Who it's for =

* Site owners who want AI assistants to describe their business accurately.
* Content and SEO teams preparing for AI search and generative engine optimization (GEO).
* Agencies that want a repeatable, client-friendly way to publish llms.txt.

= How it works =

1. Go to **LLMs.txt** in the WordPress admin menu.
2. Click **Auto Generate** to start from your content, or **Add Section** to build by hand.
3. Drag sections and links into order, set priorities, and add short summaries.
4. Optionally switch on **Also publish llms-full.txt**.
5. Click **Save llms.txt**. Your file is live at `/llms.txt`.

= Example output =

`
# Your Site Name
> One or two sentences about what your site offers.

## Services
- [Web design](https://example.com/services/web-design/): Custom websites for small businesses.
- [Pricing](https://example.com/pricing/)

## Blog
- [How we work](https://example.com/blog/how-we-work/): Our process, start to finish.
`

= Privacy =

This plugin does not send any data to external services and does not use cookies. Sitemap import only fetches sitemaps on your own domain. `llms-full.txt` is off until you switch it on, and only ever contains published, public pages that are already visible to every visitor. Everything you enter is stored in your WordPress database (`wp_options`) and removed when you delete the plugin.

= Open source =

Developed in the open by [Oblique Code](https://obliquecode.com/). Bug reports and pull requests are welcome on [GitHub](https://github.com/Oblique-Code/oblique-llms-builder).

= Third-party libraries =

* [SortableJS](https://github.com/SortableJS/Sortable) 1.15.0, MIT License. Powers drag-and-drop. The bundled `assets/js/sortable.min.js` is the unmodified upstream build; its source is available in the SortableJS repository.

= Trademarks =

Yoast SEO, Rank Math, All in One SEO, SEOPress and The SEO Framework are trademarks of their respective owners. They are named only to describe compatibility: this plugin reads their noindex settings. The llms.txt format is a community proposal published at llmstxt.org. This plugin is an independent implementation and is not affiliated with or endorsed by any of these projects or companies.

== Installation ==

= From your WordPress dashboard =

1. Go to **Plugins → Add New**.
2. Search for **Oblique LLMs.txt Builder**.
3. Click **Install Now**, then **Activate**.
4. Open **LLMs.txt** in the admin menu.

= Manual upload =

1. Download the plugin zip.
2. Go to **Plugins → Add New → Upload Plugin**, choose the zip and click **Install Now**.
3. Activate the plugin and open **LLMs.txt** in the admin menu.

= After activation =

Visit `yourdomain.com/llms.txt` to check the file. If it shows a 404, go to **Settings → Permalinks** and click **Save Changes** once to refresh your rewrite rules.

== Frequently Asked Questions ==

= What is llms.txt? =

A proposed standard for a plain Markdown file at the root of your site that summarizes your site for large language models: a title, a short description, and sections of links with optional notes. Think of it as a curated table of contents for AI tools. Learn more at [llmstxt.org](https://llmstxt.org/).

= Will llms.txt improve my rankings? =

It's an emerging standard, not a ranking factor. It helps AI tools that support it find and understand your most important pages. Support varies between AI providers and changes over time.

= Does it create a physical file? =

No. The plugin serves `/llms.txt` dynamically through WordPress rewrite rules, so there is nothing to upload and nothing to keep in sync.

= My /llms.txt shows a 404. =

Go to **Settings → Permalinks** and click **Save Changes** to refresh your rewrite rules. If your site uses **Plain** permalinks, the file is served at `yourdomain.com/?oblique_llms=1` instead; choose any other permalink structure to use `/llms.txt`. The builder screen shows the correct address for your site.

= I see a different llms.txt than the one I built. =

A physical `llms.txt` file in your site's root folder takes priority over the plugin, because your web server serves it directly. Delete or rename that file. The builder screen warns you when it finds one.

= What is llms-full.txt? =

A companion file at `/llms-full.txt` with the full text of the pages your llms.txt links to, so an AI tool can read your content in one request. It is off by default. Switch it on with **Also publish llms-full.txt** on the builder screen. Shortcodes are removed (never run), HTML is converted to plain text, and each page is limited to 20,000 characters.

= Which content is left out automatically? =

Drafts, private and password-protected posts, and posts marked noindex in Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework. If a page is hidden from search engines, it isn't advertised to AI either. Developers can adjust this with the `oblique_llms_exclude_post` filter.

= Which sitemaps can I import? =

Any XML sitemap or sitemap index on your own domain, such as the WordPress core sitemap (`/wp-sitemap.xml`) or one generated by your SEO plugin. For a sitemap index, URLs are read from its first child sitemap. Up to 50 URLs are imported at a time.

= How many posts can Auto Generate include? =

Up to 200 of the latest published items per post type and 100 terms per taxonomy. You can exclude individual posts before generating.

= Can I edit generated sections? =

Yes. Everything generated or imported becomes normal sections and links you can rename, reorder, edit or delete before saving.

= Is my content sent anywhere? =

No. There are no external API calls and no accounts. See the Privacy section above.

= Does it work with caching and CDN plugins? =

Yes. The file is sent with a one-hour public cache header. After you save, purge your page cache or CDN if you want the change to appear immediately.

= Does it work on multisite? =

Yes. Each site in a network has its own llms.txt, managed from that site's admin.

= What happens when I delete the plugin? =

All of its settings are removed from your database. Deactivating keeps your settings and stops serving `/llms.txt`.

= Can I contribute? =

Yes, please! Report bugs and send pull requests on [GitHub](https://github.com/Oblique-Code/oblique-llms-builder).

== Screenshots ==

1. The builder: drag-and-drop sections and links with a live Markdown preview.
2. Auto Generate: build sections from your content, choose exactly which pages to include, and see the result before you add it.
3. The finished llms.txt, served at your domain.

== Changelog ==

= 1.0.0 =
* Initial release.
* Visual drag-and-drop builder with live Markdown preview.
* High, Medium and Low section priorities.
* Auto Generate from public post types, taxonomies, monthly archives and author pages, with post exclusions and append or replace modes.
* Sitemap and sitemap-index import (same domain only, up to 50 URLs).
* `/llms.txt` served through rewrite rules, with output caching. Plain-permalink sites are supported at `/?oblique_llms=1`.
* Optional `/llms-full.txt` with the full text of every linked page.
* Password-protected and noindex content (Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework) is left out automatically.
* Caches clear on save, on content changes, and when site settings change.
* Warnings for plain permalinks and for a physical llms.txt file that would take priority.
* Fully translatable, including the builder's JavaScript.
* No external services, no tracking, clean uninstall.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
