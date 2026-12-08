# Roadmap

Oblique LLMs.txt Builder is the llms.txt plugin that **never publishes private content** and **shows whether AI actually reads it**. Each release below moves toward that. It's ordered by what unblocks approval first, then by value to the narrow audience in [suggestions.md](suggestions.md): membership, course and shop sites.

Status as of 8 December 2026: 1.0.0 was pended in WordPress.org review. 1.0.1 is built and verified (`build/oblique-llms-builder-1.0.1.zip`) and ready to upload.

**Branch:** all submission work, 1.0.1 included, is on `release/wporg-1.0.0`. The name records the release the branch was opened for; it is kept rather than renamed so links and any open pull request keep working. It is merged into `main` once WordPress.org approves the plugin (see "After approval").

## 1.0.1: review resubmission (now)

Goal: clear the review points and make the plugin's difference obvious on its listing page, without claiming more than is tested.

- [x] Readme example output as a 4-space indented code block (rendered with standard Markdown: one code block, no stray headings).

- [x] SortableJS 1.15.0 → 1.15.7, confirmed as the latest stable release on npm and checked against npm's published integrity hash.

- [x] Version references updated: plugin header, version constant, Stable tag, script version, translation template, readme and README.

- [x] Readme opening rewritten around the build-time privacy check, plus a **Membership plugins** section that states what is tested and what isn't.

- [x] Membership integrations tested with the real Restrict Content plugin (automated, in CI). This found and fixed two leaks: Auto Generate used members-only text as summaries, and `llms-full.txt` included text inside membership blocks.

- [x] Privacy filtering and existing functionality tested: 80 integration checks on WordPress 6.4 and 7.1, Plugin Check with low-severity checks, coding standards. Drag-and-drop retested in a browser.

- [x] Drag a link into another section once by hand (the automated drag can't trigger it, on 1.15.0 or 1.15.7).

- [x] Paste the final `readme.txt` into the [readme validator](https://wordpress.org/plugins/developers/readme-validator/).

- [ ] Check the CI runs on the release branch (Actions tab) and fix anything that fails only on GitHub.

- [ ] Upload the zip and reply to the review thread (draft in [suggestions.md](suggestions.md)).

### Not yet tested, so not advertised as guaranteed

- **Paid Memberships Pro:** no longer on WordPress.org. Installing it from GitHub for testing needs explicit permission. A test fixture is already in `tests/integration/test-membership.php` and runs once the plugin is present.
- **MemberPress and WooCommerce Memberships:** paid plugins. They need a licensed copy and a fixture before they can be tested.

Until these are covered, the readme describes them as "detected through each plugin's own access check, not yet covered by automated tests".

## After approval

WordPress.org creates the SVN repository at `https://plugins.svn.wordpress.org/oblique-llms-builder/` only once the plugin is approved. Then:

1. Merge `release/wporg-1.0.0` into `main` through a pull request, with CI green.
2. In the GitHub repository settings, add the `SVN_USERNAME` (your WordPress.org username) and `SVN_PASSWORD` secrets. They are per repository, so AI Crawler Monitor's secrets don't apply here.
3. Run **Deploy to WordPress.org** from the Actions tab with "Dry run" ticked, and check the file list it prints: plugin files only, no `docs/`, `tests/`, `bin/` or `.github/`.
4. Publish a GitHub Release tagged `v1.0.1` from `main`. The deploy workflow checks that the tag, the plugin version and the readme Stable tag match, then commits to SVN `trunk/`, `tags/1.0.1/` and `assets/` (banners, icons and screenshots from `.wordpress-org/`), and attaches the zip to the release.

What reaches WordPress.org is decided by `.distignore`, for both the deploy workflow and `composer build`. This folder (`docs/`) is listed there, so it stays in GitHub only.

## 1.1: "Does AI read it?"

Goal: the feature no other llms.txt plugin has. It closes the loop between what you publish for AI and what AI reads, with data that never leaves the site.

- **llms.txt reads.** Count requests to `/llms.txt` and `/llms-full.txt` per AI bot per day, using a small list of known AI user agents. Store counts only: no IP addresses, no full user agents. Show the last 30 days on the builder screen.
- **Oblique AI Crawler Monitor integration.** When Crawler Monitor is active, read its per-page AI visit data and show it next to each link, with a "not yet visited by AI bots" list to add from. When it isn't active, show a one-line suggestion, never a nag. The two plugins stay independent: each works alone, and there's no shared database table.
- **Link health check.** Flag links that return 404, redirect elsewhere, point off-site, or are left out as not public. Run it on demand and once a day via WP-Cron, with results on the builder screen.
- **Done when:** a site owner can answer "did any AI tool fetch my llms.txt this week, and which of my listed pages do AI bots visit?" from the builder screen alone.

## 1.2: Editor-native and always current

Goal: llms.txt maintained where content is written, so it never goes stale.

- **Block editor panel.** A document sidebar panel on posts and pages: "Include in llms.txt", which section, and the summary to use. Saved as post meta, so it travels with the post.
- **Rules for new content.** For example, "new posts in the Release notes category go into the Journal section". New posts appear in llms.txt when published, with no visit to the builder.
- **Per-page Markdown.** Optional `.md` versions of listed pages (for example `/services.md`), as the llmstxt.org proposal suggests. Built with the same privacy and members-only checks as `llms-full.txt`.
- **Multilingual sites.** With WPML or Polylang, one file per language, at the address each plugin uses for that language.

## 1.3: For agencies and developers

- **WP-CLI.** `wp llms build`, `wp llms check` (the health check, with a non-zero exit code on problems, for CI) and `wp llms export` / `import` (sections as JSON).
- **Settings export and import** on the builder screen, to copy a setup between sites.
- **Multisite.** Network defaults that each site can override.
- **Read-only REST endpoint** for the generated file and its health status, for monitoring tools. Admins only.

## Maintenance (every release)

- **Bundled libraries.** Add a CI step that compares bundled SortableJS with the latest npm release and fails or warns when it's behind. This is the issue this review caught.
- **Keep CI green:** PHP 7.4–8.4 syntax, coding standards, integration tests on the oldest and latest supported WordPress, Plugin Check.
- **Update "Tested up to"** with each WordPress major release, after running the integration tests against it.
- **Watch the standard.** llms.txt is still a proposal. Follow llmstxt.org and update the output format if it changes.

## Fallback: inside Oblique AI Crawler Monitor

If WordPress.org rejects the plugin as too similar to existing ones, ship the builder as an "llms.txt" screen inside Oblique AI Crawler Monitor. It's already approved, so the feature reaches users through a normal update.

What keeps this cheap:

- Everything is prefixed `oblique_llms` / `Oblique_Llms`, with one entry point per class, so it can be included as a module.
- Options and hooks don't collide with Crawler Monitor's.
- The integration tests in `tests/integration/` run unchanged against either plugin.

## Not planned

- **AI-written summaries through external APIs.** They'd send site content to third parties, which contradicts the plugin's privacy position. Summaries stay the site owner's words or post excerpts.
- **Ranking or "AI SEO score" claims.** llms.txt isn't a ranking factor, and the readme says so.