=== Oblique LLMs.txt Builder ===
Contributors: obliquecode, nurulanam
Tags: llms.txt, ai seo, ai search, llm, sitemap
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A curated llms.txt for AI assistants. Every link is re-checked each time the file is built, so private, protected and noindex pages stay out.

== Description ==

**An llms.txt you curate, built for sites with content that must stay private.**

`llms.txt` is a proposed standard ([llmstxt.org](https://llmstxt.org/)): a short Markdown file at `yourdomain.com/llms.txt` that tells AI assistants what your site is about and which pages matter most.

Most generators decide what to include once, when the list is made. Oblique LLMs.txt Builder checks again every time the file is built. If you later make a page private, add a password, return it to draft, trash it or set it to noindex, it drops out of `llms.txt` and `llms-full.txt` automatically, and the builder marks it "Not public".

That matters most for membership and course sites, stores with hidden products, and any site with private or password-protected pages:

* **Re-checked on every build.** Links are checked against each page's current status, not its status when you added it.
* **Built as a logged-out visitor.** Nothing you can see only because you're signed in decides what goes into the public files.
* **Members-only text kept out.** With a supported membership plugin, members-only pages are listed without their text, and content hidden inside membership blocks or shortcodes is left out of `llms-full.txt`. See **Membership plugins** below for exactly what is checked.
* **Curated, not dumped.** You choose the sections, the order, the priorities and the pages, with a live preview that matches the served file exactly.

= Features =

* **Drag-and-drop builder.** Add sections and links, then reorder them by dragging or with the arrow keys.
* **Live preview.** See the exact Markdown AI tools will read while you edit, and copy it with one click.
* **Priorities.** Mark each section High, Medium or Low. High-priority sections are listed first.
* **Auto Generate from your content.** Build sections from your pages, posts, products and other public content, plus categories, tags, monthly archives and author pages. Post excerpts become link summaries.
* **Choose exactly what goes in.** Open any content type to untick the pages you want to leave out, and see how many sections and links you'll get before you add them.
* **Keep or replace.** Add generated sections to what you have, or start fresh. Sections with the same name are refreshed and duplicate links are skipped.
* **Sitemap import.** Import up to 50 links from your own XML sitemap or sitemap index.
* **Safe editing.** An unsaved-changes indicator, Ctrl+S / Cmd+S to save, a warning before you leave with unsaved work, and Undo when you remove a section.
* **Served automatically.** The file is served at `/llms.txt` through WordPress rewrite rules. No physical file, no FTP.
* **llms-full.txt, too.** Optionally publish `/llms-full.txt`: the full text of every page you link, in the same order, so AI tools can read your content without crawling it.
* **Only public pages, always.** Every link is checked each time the file is built. Pages that are private, password-protected, drafts, scheduled, trashed or marked noindex are left out, even if they were public when you added them. You see them marked "Not public" in the builder.
* **Respects your SEO settings.** Anything marked noindex in Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework is left out, and so are WooCommerce products with Hidden visibility.
* **Members-only text kept out.** Members-only pages are listed without their text in llms-full.txt and without a generated summary, for the membership plugins listed below.
* **Fast.** Both files are cached and rebuilt only when something they depend on changes: when you save, when content or its visibility changes, and when you change your site title, address or permalinks.
* **Private by design.** No external services, no accounts, no tracking. Your content never leaves your site.
* **Accessible and translation-ready.** Keyboard-friendly, screen-reader labelled, and built to the WordPress coding standards.

= Who it's for =

* Membership, course and community sites that want AI assistants to describe them without exposing members-only content.
* Stores with hidden products or private pages.
* Site owners, SEO teams and agencies who want a curated llms.txt they control, instead of an automatic list of every post.

= How it works =

1. Go to **LLMs.txt** in the WordPress admin menu.
2. Click **Auto Generate** to start from your content, **Import sitemap**, or **Add section** to build by hand.
3. Drag sections and links into order, set priorities, and add short summaries.
4. Optionally switch on **Also publish llms-full.txt** under Options.
5. Click **Save changes**. Your file is live at `/llms.txt`.

= Example output =

    # Your Site Name
    > One or two sentences about what your site offers.

    ## Services
    - [Web design](https://example.com/services/web-design/): Custom websites for small businesses.
    - [Pricing](https://example.com/pricing/)

    ## Blog
    - [How we work](https://example.com/blog/how-we-work/): Our process, start to finish.

= Membership plugins =

When a membership plugin restricts a page, Oblique LLMs.txt Builder keeps the link in `llms.txt` (like the public teaser your site shows) but leaves out the page's text: it is not included in `llms-full.txt` and is not used as the link's summary when you Auto Generate. Restrictions are always checked as a logged-out visitor.

If a saved summary was copied from a page that is now members-only, it is left out of both files, although you still see it in the builder. Summaries you wrote yourself are kept, so don't put members-only details in them.

* **Restrict Content and Restrict Content Pro:** tested automatically on every change to this plugin, using Restrict Content's own "paid content" and role restrictions.
* **Paid Memberships Pro, MemberPress and WooCommerce Memberships:** detected through each plugin's own access-check function. They are not yet covered by our automated tests, so check `/llms-full.txt` on your site after enabling it.

Parts of a public page hidden with a membership block or shortcode are left out of `llms-full.txt` too: it keeps only WordPress's core blocks and removes shortcodes together with the text inside them. Text from third-party blocks, such as page-builder blocks, is therefore not included.

Content hidden in other ways, for example by custom code or a page builder's visibility rules, is not detected. Developers can mark it with the `oblique_llms_restricted_post` filter. `llms-full.txt` is off until you switch it on.

= Privacy =

This plugin does not send any data to external services and does not use cookies. Sitemap import only fetches sitemaps on your own domain.

Both files only list pages that every visitor can already see: each link is checked against the page's current status whenever the file is built, and the files are always built as a logged-out visitor. `llms-full.txt` is off until you switch it on; see **Membership plugins** for how members-only content is handled.

Everything you enter is stored in your WordPress database (`wp_options`) and removed when you delete the plugin.

= Open source =

Developed in the open by [Oblique Code](https://obliquecode.com/). Bug reports and pull requests are welcome on [GitHub](https://github.com/Oblique-Code/oblique-llms-builder).

= Third-party libraries =

* [SortableJS](https://github.com/SortableJS/Sortable) 1.15.7, MIT License. Powers drag-and-drop. The bundled `assets/js/sortable.min.js` is the unmodified upstream build; its source is available in the SortableJS repository.

= Trademarks =

Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, WooCommerce, WooCommerce Memberships, MemberPress, Paid Memberships Pro and Restrict Content Pro are trademarks of their respective owners. They are named only to describe compatibility: this plugin reads their noindex, visibility and content-restriction settings. The llms.txt format is a community proposal published at llmstxt.org. This plugin is an independent implementation and is not affiliated with or endorsed by any of these projects or companies.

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

Anything a visitor can't see: private, draft, scheduled, trashed and password-protected posts, posts of a content type that is no longer public, WooCommerce products with Hidden visibility, and posts marked noindex in Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework. If a page is hidden from search engines, it isn't advertised to AI either. Developers can adjust this with the `oblique_llms_exclude_post` filter.

= What if I make a page private after adding it? =

It drops out of llms.txt and llms-full.txt straight away. Every link is checked against the page's current status whenever the file is rebuilt, and the files are rebuilt when a post's status, password, noindex setting or visibility changes. The link stays in the builder, marked "Not public", so it comes back if you publish the page again.

= How is members-only content handled? =

Members-only pages stay linked in llms.txt, but their text is left out of llms-full.txt and isn't used as a generated summary. Restrict Content (Pro) is covered by our automated tests; Paid Memberships Pro, MemberPress and WooCommerce Memberships are detected through their own access checks but aren't automatically tested yet. See **Membership plugins** in the description for details and limits, and check `/llms-full.txt` after switching it on. Developers can mark other restricted content with the `oblique_llms_restricted_post` filter.

= Which sitemaps can I import? =

Any XML sitemap or sitemap index on your own domain, such as the WordPress core sitemap (`/wp-sitemap.xml`) or one generated by your SEO plugin. For a sitemap index, URLs are read from its first child sitemap. Up to 50 URLs are imported at a time.

= How many posts can Auto Generate include? =

Up to 200 of the latest published items per post type and 100 terms per taxonomy. Use **Choose pages** to leave individual items out. Shop pages such as cart, checkout and account are left out for you, and builder templates (such as Elementor templates) aren't selected by default.

= Can I edit generated sections? =

Yes. Everything generated or imported becomes normal sections and links you can rename, reorder, edit or delete before saving.

= Is my content sent anywhere? =

No. There are no external API calls and no accounts. See the Privacy section above.

= Does it work with caching and CDN plugins? =

Yes. The file is sent with a 10-minute public cache header. After you save, purge your page cache or CDN if you want the change to appear immediately.

= Does it work on multisite? =

Yes. Each site in a network has its own llms.txt, managed from that site's admin.

= What happens when I delete the plugin? =

All of its settings are removed from your database. Deactivating keeps your settings and stops serving `/llms.txt`.

= Can I contribute? =

Yes, please! Report bugs and send pull requests on [GitHub](https://github.com/Oblique-Code/oblique-llms-builder).

== Screenshots ==

1. The builder: sections and links you can drag into order, with priorities and a live preview of the file.
2. Auto Generate: build sections from your content, choose exactly which pages to include, and see the result before you add it.
3. The finished llms.txt, served at your domain.

== Changelog ==

= 1.0.1 =
* Members-only pages no longer get a generated summary from their text, even when an admin runs Auto Generate.
* llms-full.txt leaves out text inside third-party blocks (such as membership blocks) and keeps core blocks.
* Summaries that 1.0.0 copied from members-only pages are left out of both files. Summaries you wrote yourself are kept.
* Files cached by an older version are rebuilt after the update, and at least once an hour, so changes in a membership plugin's settings are picked up.
* "Remove all sections" now empties llms-full.txt too.
* Links to a page you delete for good are removed, so a trashed page is not listed again when the trash is emptied.
* Private pages are also left out when they have a custom status or were saved with the www address, and blocks hidden in the editor stay out of llms-full.txt.
* Updated SortableJS to 1.15.7.
* Readme: clearer example output and a Membership plugins section.

= 1.0.0 =
* Initial release.
* Visual builder with live preview, copy button, drag-and-drop and keyboard reordering, unsaved-changes tracking and undo.
* High, Medium and Low section priorities.
* Auto Generate from public content types, taxonomies, monthly archives and author pages, with a page-by-page picker, a live summary, and keep or replace modes.
* Sitemap and sitemap-index import (same domain only, up to 50 URLs).
* `/llms.txt` served through rewrite rules, with output caching. Plain-permalink sites are supported at `/?oblique_llms=1`.
* Optional `/llms-full.txt` with the full text of every linked page.
* Only public pages are ever listed: private, password-protected, unpublished, trashed, noindex and hidden content is left out whenever the file is built, and flagged "Not public" in the builder.
* llms-full.txt leaves out the text of members-only pages for supported membership plugins.
* Files are built as a logged-out visitor and sent as plain text with `nosniff` and `noindex` headers.
* Caches clear on save, on content and visibility changes, and when site settings change.
* Warnings for plain permalinks, for a physical llms.txt file that would take priority, and for sites that discourage search engines.
* Fully translatable, including the builder's JavaScript.
* No external services, no tracking, clean uninstall.

== Upgrade Notice ==

= 1.0.1 =
Privacy fixes: keeps members-only and deleted pages' text out of llms.txt and llms-full.txt. Update recommended if you use a membership plugin.

= 1.0.0 =
Initial release.
