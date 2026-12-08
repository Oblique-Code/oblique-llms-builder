# Suggestions: WordPress.org review, 7 December 2026

The first submission of `oblique-llms-builder` 1.0.0 was pended by the automated pre-review (review ID `P0TDX423377HGN`). It raised three points. Two are quick fixes. The third, standing out in a crowded category, decides whether the plugin is approved at all, so it gets most of this document.

Reply to the **same email thread** after uploading the fixed zip, and keep the reply short. A draft is at the end.

## 1. Readme example output renders badly

**What the reviewer saw.** "The example output has malformed section headings and links that run together."

**Why.** In `readme.txt` the example under `= Example output =` is wrapped in single backticks on their own lines. The WordPress.org readme parser doesn't treat that as a code block, so `## Services` renders as a real heading and the list items merge into one paragraph.

**Fix.** Indent every line of the example by four spaces, which the readme parser renders as a code block:

```text
= Example output =

    # Your Site Name
    > One or two sentences about what your site offers.

    ## Services
    - [Web design](https://example.com/services/web-design/): Custom websites for small businesses.
    - [Pricing](https://example.com/pricing/)
```

Check the result in the [readme validator](https://wordpress.org/plugins/developers/readme-validator/) before uploading. Paste the whole `readme.txt` and confirm the example shows as one code block.

## 2. SortableJS is out of date

**What the reviewer saw.** `assets/js/sortable.min.js` is SortableJS 1.15.0.

**Fix.** Replace it with the current stable release, **1.15.7** (published 11 February 2026 on npm), the unmodified `Sortable.min.js` from the release. Then:

- update the version passed to `wp_enqueue_script( 'oblique-llms-sortable', … )` in `includes/class-oblique-llms-admin.php`;
- update "SortableJS 1.15.0" in `readme.txt` (Third-party libraries) and in `README.md`;
- re-test drag-and-drop of sections and links, and moving a link between sections.

1.15.x keeps the same API, so no code changes are expected.

**Prevent it next time.** Add a CI step that compares the bundled version with `npm view sortablejs version` and warns when it falls behind (see the roadmap).

## 3. Standing out in a crowded category

**What the reviewer said.** There are more than 150 llms.txt plugins. Plugins too similar to existing ones may be rejected. They suggest a narrower audience, a "missing link", or contributing to an existing plugin.

**This is the real risk to approval.** A search of the directory shows many generators with overlapping features, including one already called "LLMs.txt Builder" (`nt-llms-txt-builder`). Several also exclude noindex pages and integrate with Yoast SEO, Rank Math, SEOPress and AIOSEO, as Website LLMs.txt does. Excluding noindex pages alone isn't distinctive. Users in this category also tend to stay with what their SEO plugin offers.

### What is already different

These are real and tested, but the readme currently presents them as items in a long feature list:

1. **A privacy guarantee, checked at build time.** Every saved link is checked against the page's *current* status whenever the file is built. Pages made private, password-protected, drafted, trashed or noindex after being added drop out automatically. Most generators check visibility only when they generate the list.
2. **Members-only content never leaks.** `llms-full.txt` never includes text restricted by MemberPress, Paid Memberships Pro, WooCommerce Memberships or Restrict Content Pro, and the files are always built as a logged-out visitor.
3. **Curated, not dumped.** A hand-edited table of contents with priorities, page-by-page selection and a live preview that matches the served file exactly. It isn't an automatic list of every post.

### Recommendation

Do both of the following. Ship them as part of the resubmission if you can; otherwise describe them in the reply as committed and in progress.

**a) Lead with the privacy guarantee.** Rewrite the top of `readme.txt` so the first two paragraphs say what no other listing says: "the llms.txt plugin that never publishes private, protected or members-only content", with the build-time check as the reason. Membership sites, course sites and shops with hidden products are a clear, narrow audience the reviewer's advice points to.

**b) Connect it to Oblique AI Crawler Monitor, the "missing link".** Writing an llms.txt is easy. Knowing whether any AI tool *reads* it, and which pages AI bots already visit, isn't. Your own approved plugin already records AI bot visits per page. When it's active, the builder can show:

- how often `/llms.txt` and `/llms-full.txt` were fetched, and by which AI bots, over the last 30 days;
- next to each link, how many AI bot visits that page had, so you can promote pages AI tools miss and drop ones nobody reads;
- a "not yet visited by AI bots" suggestion list to add to the High section.

No other llms.txt plugin closes the loop between *what you publish for AI* and *what AI actually reads* using data that never leaves the site. It's concrete, and it builds on work you've already shipped. The roadmap (version 1.1) has the details.

**If the reviewer still rejects it.** Fold the builder into Oblique AI Crawler Monitor as an "llms.txt" screen. That's the "collaboration" route the reviewer describes. Crawler Monitor is already approved, so the feature reaches users through a normal update with no new plugin review. The roadmap keeps the code ready for this: no shared globals, and one entry point per class.

## Before you reply

- [ ] Readme example indented and checked in the readme validator.

- [ ] SortableJS 1.15.7 bundled, versions updated, drag-and-drop retested.

- [ ] Readme opening rewritten around the privacy guarantee.

- [ ] Crawler Monitor integration shipped, or described as committed work (see roadmap 1.1).

- [ ] `composer lint`, `composer test` and `wp plugin check oblique-llms-builder` all pass.

- [ ] `composer build`, then upload the new zip on the "Add your plugin" page, logged in as `obliquecode`.

- [ ] Reply to the existing email thread. Don't send a new email.

## Draft reply

Keep it this short. The team asks for no list of changes.

> Hi,
>
> Thanks for the review. I've uploaded version 1.0.1: the readme example now renders as a code block, and SortableJS is updated to 1.15.7.
>
> On standing out: this plugin is aimed at sites with content that must stay private, such as membership, course and shop sites. Every link is re-checked against the page's current status each time the file is built, so pages made private, password-protected, drafted or noindex later drop out automatically. Members-only pages are listed without their text, and that is covered by automated tests with Restrict Content. The readme's "Membership plugins" section explains exactly what is checked.
>
> I'd like to keep the slug oblique-llms-builder.
>
> Thanks,
> Oblique Code

Don't mention the AI Crawler Monitor integration until it ships in an uploaded version.
