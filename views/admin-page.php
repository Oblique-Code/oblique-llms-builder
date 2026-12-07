<?php
/**
 * Admin Page Template
 *
 * The builder screen: site details, sections of links, options, and a live
 * preview of the served file. Sections and dialogs are rendered by
 * assets/js/oblique-llms-admin.js; this file holds the static frame.
 *
 * @package Oblique_LLMs_Builder
 */

defined( 'ABSPATH' ) || exit;

$oblique_llms_url      = Oblique_Llms_Endpoint::oblique_url();
$oblique_llms_full_url = Oblique_Llms_Endpoint::oblique_url( 'full' );
?>

<div class="wrap oblique-llms-wrap">

	<div class="oblique-llms-header">
		<div class="oblique-llms-header__left">
			<h1 class="oblique-llms-header__title">
				<img class="oblique-llms-logo" src="<?php echo esc_url( OBLIQUE_LLMS_URL . 'assets/images/icon.svg' ); ?>" width="32" height="32" alt="" />
				<?php echo esc_html__( 'LLMs.txt Builder', 'oblique-llms-builder' ); ?>
			</h1>
			<span class="oblique-llms-badge"><?php echo esc_html( 'v' . OBLIQUE_LLMS_VERSION ); ?></span>
		</div>
		<div class="oblique-llms-header__right">
			<span id="oblique-save-status" class="oblique-llms-save-status" role="status" aria-live="polite"></span>
			<a href="<?php echo esc_url( $oblique_llms_url ); ?>" target="_blank" rel="noopener" class="button">
				<span class="dashicons dashicons-external" aria-hidden="true"></span><?php echo esc_html__( 'View llms.txt', 'oblique-llms-builder' ); ?>
				<span class="screen-reader-text"><?php echo esc_html__( '(opens in a new tab)', 'oblique-llms-builder' ); ?></span>
			</a>
			<button type="button" id="oblique-save-btn" class="button button-primary" aria-keyshortcuts="Control+S Meta+S">
				<span class="dashicons dashicons-saved" aria-hidden="true"></span><span class="oblique-llms-save-label"><?php echo esc_html__( 'Save changes', 'oblique-llms-builder' ); ?></span>
			</button>
		</div>
	</div>
	<hr class="wp-header-end">

	<div id="oblique-notices" class="oblique-llms-notices" aria-live="polite"></div>

	<?php if ( Oblique_Llms_Endpoint::oblique_has_static_file() ) : ?>
		<div class="notice notice-warning inline">
			<p><?php echo esc_html__( 'A physical llms.txt file exists in your site root. Your web server serves that file instead of the one built here. Delete or rename it to use this builder.', 'oblique-llms-builder' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( '0' === (string) get_option( 'blog_public' ) ) : ?>
		<div class="notice notice-warning inline">
			<p>
				<?php
				printf(
					/* translators: %s: link to the Reading settings screen. */
					esc_html__( 'Your site asks search engines not to index it, but llms.txt is still public for AI assistants. If the site is not ready to be found, remove all sections or deactivate this plugin. Change this in %s.', 'oblique-llms-builder' ),
					'<a href="' . esc_url( admin_url( 'options-reading.php' ) ) . '">' . esc_html__( 'Settings → Reading', 'oblique-llms-builder' ) . '</a>'
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
		<div class="notice notice-info inline">
			<p>
				<?php
				printf(
					/* translators: 1: URL where the file is served, 2: link to the Permalinks settings screen. */
					esc_html__( 'Your site uses plain permalinks, so the file is served at %1$s. To serve it at /llms.txt, choose any other structure in %2$s.', 'oblique-llms-builder' ),
					'<code>' . esc_html( $oblique_llms_url ) . '</code>',
					'<a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">' . esc_html__( 'Settings → Permalinks', 'oblique-llms-builder' ) . '</a>'
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<div class="oblique-llms-layout">

		<div class="oblique-llms-main">

			<!-- 1. About your site -->
			<section class="oblique-llms-card" aria-labelledby="oblique-site-heading">
				<div class="oblique-llms-card__head">
					<div>
						<h2 id="oblique-site-heading" class="oblique-llms-card__title"><?php echo esc_html__( 'About your site', 'oblique-llms-builder' ); ?></h2>
						<p class="oblique-llms-card__desc"><?php echo esc_html__( 'The first lines AI assistants read: who you are and what the site is for.', 'oblique-llms-builder' ); ?></p>
					</div>
				</div>
				<div class="oblique-llms-field">
					<label for="oblique-site-title"><?php echo esc_html__( 'Site name', 'oblique-llms-builder' ); ?></label>
					<input type="text" id="oblique-site-title" value="<?php echo esc_attr( get_option( 'oblique_llms_site_title', get_bloginfo( 'name' ) ) ); ?>" />
				</div>
				<div class="oblique-llms-field">
					<label for="oblique-site-desc"><?php echo esc_html__( 'Short description', 'oblique-llms-builder' ); ?></label>
					<textarea id="oblique-site-desc" rows="2" aria-describedby="oblique-site-desc-hint"><?php echo esc_textarea( get_option( 'oblique_llms_site_desc', get_bloginfo( 'description' ) ) ); ?></textarea>
					<p id="oblique-site-desc-hint" class="oblique-llms-hint"><?php echo esc_html__( 'One or two plain sentences work best.', 'oblique-llms-builder' ); ?></p>
				</div>
			</section>

			<!-- 2. Sections -->
			<section class="oblique-llms-card" aria-labelledby="oblique-sections-heading">
				<div class="oblique-llms-card__head">
					<div>
						<h2 id="oblique-sections-heading" class="oblique-llms-card__title">
							<?php echo esc_html__( 'Sections', 'oblique-llms-builder' ); ?>
							<span id="oblique-sections-count" class="oblique-llms-count"></span>
						</h2>
						<p class="oblique-llms-card__desc"><?php echo esc_html__( 'Group the pages that matter most. High-priority sections are listed first. Drag to reorder.', 'oblique-llms-builder' ); ?></p>
					</div>
					<div class="oblique-llms-card__actions">
						<button type="button" id="oblique-autogen-btn" class="button">
							<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span><?php echo esc_html__( 'Auto Generate', 'oblique-llms-builder' ); ?>
						</button>
						<button type="button" id="oblique-import-toggle" class="button" aria-expanded="false" aria-controls="oblique-import-panel">
							<span class="dashicons dashicons-download" aria-hidden="true"></span><?php echo esc_html__( 'Import sitemap', 'oblique-llms-builder' ); ?>
						</button>
					</div>
				</div>

				<div id="oblique-import-panel" class="oblique-llms-import" hidden>
					<label for="oblique-sitemap-url"><?php echo esc_html__( 'Sitemap URL', 'oblique-llms-builder' ); ?></label>
					<div class="oblique-llms-import__row">
						<input type="url" id="oblique-sitemap-url" value="<?php echo esc_attr( home_url( '/sitemap.xml' ) ); ?>" placeholder="https://example.com/sitemap.xml" aria-describedby="oblique-sitemap-hint" />
						<button type="button" id="oblique-import-btn" class="button button-primary"><?php echo esc_html__( 'Import', 'oblique-llms-builder' ); ?></button>
					</div>
					<p id="oblique-sitemap-hint" class="oblique-llms-hint"><?php echo esc_html__( 'A sitemap, sub-sitemap (such as post-sitemap.xml) or sitemap index on this site. Up to 50 links are added as a new section.', 'oblique-llms-builder' ); ?></p>
				</div>

				<div id="oblique-sections" class="oblique-llms-sections"></div>

				<div id="oblique-empty" class="oblique-llms-empty" hidden>
					<span class="oblique-llms-empty__icon dashicons dashicons-text-page" aria-hidden="true"></span>
					<h3><?php echo esc_html__( 'Start your llms.txt', 'oblique-llms-builder' ); ?></h3>
					<p><?php echo esc_html__( 'The quickest start is Auto Generate: it builds sections from your pages, posts and categories. You can edit everything afterwards.', 'oblique-llms-builder' ); ?></p>
					<div class="oblique-llms-empty__actions">
						<button type="button" class="button button-primary" data-oblique-action="autogen"><?php echo esc_html__( 'Auto Generate', 'oblique-llms-builder' ); ?></button>
						<button type="button" class="button" data-oblique-action="import"><?php echo esc_html__( 'Import sitemap', 'oblique-llms-builder' ); ?></button>
						<button type="button" class="button-link" data-oblique-action="add-section"><?php echo esc_html__( 'Add a section by hand', 'oblique-llms-builder' ); ?></button>
					</div>
				</div>

				<button type="button" id="oblique-add-section" class="oblique-llms-add-section">
					<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php echo esc_html__( 'Add section', 'oblique-llms-builder' ); ?>
				</button>
			</section>

			<!-- 3. Options -->
			<section class="oblique-llms-card" aria-labelledby="oblique-options-heading">
				<div class="oblique-llms-card__head">
					<h2 id="oblique-options-heading" class="oblique-llms-card__title"><?php echo esc_html__( 'Options', 'oblique-llms-builder' ); ?></h2>
				</div>
				<label class="oblique-llms-switch">
					<input type="checkbox" id="oblique-full-enabled" role="switch" <?php checked( Oblique_Llms_Endpoint::oblique_full_enabled() ); ?> />
					<span class="oblique-llms-switch__track" aria-hidden="true"></span>
					<span class="oblique-llms-switch__text">
						<strong><?php echo esc_html__( 'Also publish llms-full.txt', 'oblique-llms-builder' ); ?></strong>
						<span>
							<?php
							printf(
								/* translators: %s: URL of the llms-full.txt file. */
								esc_html__( 'The full text of every linked page, at %s. Password-protected and noindex pages are left out.', 'oblique-llms-builder' ),
								'<code>' . esc_html( wp_parse_url( $oblique_llms_full_url, PHP_URL_PATH ) . ( get_option( 'permalink_structure' ) ? '' : '?oblique_llms=full' ) ) . '</code>'
							);
							?>
						</span>
					</span>
				</label>
				<div class="oblique-llms-danger">
					<div>
						<strong><?php echo esc_html__( 'Start over', 'oblique-llms-builder' ); ?></strong>
						<span><?php echo esc_html__( 'Removes every section and link. Your site name and description stay.', 'oblique-llms-builder' ); ?></span>
					</div>
					<button type="button" id="oblique-reset-btn" class="button oblique-llms-button-danger"><?php echo esc_html__( 'Remove all sections', 'oblique-llms-builder' ); ?></button>
				</div>
			</section>

		</div>

		<!-- Preview -->
		<aside class="oblique-llms-preview" aria-labelledby="oblique-preview-heading">
			<div class="oblique-llms-preview__head">
				<div>
					<h2 id="oblique-preview-heading" class="oblique-llms-card__title"><?php echo esc_html__( 'Preview', 'oblique-llms-builder' ); ?></h2>
					<code class="oblique-llms-preview__url"><?php echo esc_html( $oblique_llms_url ); ?></code>
				</div>
				<button type="button" id="oblique-copy-btn" class="button button-small">
					<span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span class="oblique-llms-copy-label"><?php echo esc_html__( 'Copy', 'oblique-llms-builder' ); ?></span>
				</button>
			</div>
			<p id="oblique-preview-stats" class="oblique-llms-preview__stats"></p>
			<pre id="oblique-preview" tabindex="0" aria-label="<?php echo esc_attr__( 'llms.txt preview', 'oblique-llms-builder' ); ?>"></pre>
			<p class="oblique-llms-hint"><?php echo esc_html__( 'Exactly what AI assistants will read once you save.', 'oblique-llms-builder' ); ?></p>
		</aside>

	</div>

	<!-- Auto Generate dialog -->
	<div id="oblique-autogen-overlay" class="oblique-llms-overlay" hidden>
		<div class="oblique-llms-dialog" role="dialog" aria-modal="true" aria-labelledby="oblique-autogen-title" aria-describedby="oblique-autogen-intro">

			<div class="oblique-llms-dialog__head">
				<div>
					<h2 id="oblique-autogen-title"><?php echo esc_html__( 'Auto Generate', 'oblique-llms-builder' ); ?></h2>
					<p id="oblique-autogen-intro"><?php echo esc_html__( 'Choose what to include. Each choice becomes a section you can edit.', 'oblique-llms-builder' ); ?></p>
				</div>
				<button type="button" id="oblique-autogen-close" class="oblique-llms-dialog__close" aria-label="<?php echo esc_attr__( 'Close', 'oblique-llms-builder' ); ?>">
					<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
				</button>
			</div>

			<div class="oblique-llms-dialog__body">

				<div id="oblique-autogen-loading" class="oblique-llms-loading">
					<span class="spinner is-active" aria-hidden="true"></span>
					<?php echo esc_html__( 'Loading your content…', 'oblique-llms-builder' ); ?>
				</div>

				<div id="oblique-autogen-content" hidden>

					<fieldset class="oblique-llms-group">
						<legend><?php echo esc_html__( 'Content', 'oblique-llms-builder' ); ?></legend>
						<p class="oblique-llms-hint oblique-llms-group__hint"><?php echo esc_html__( 'Every published item is included. Use “Choose pages” to leave some out.', 'oblique-llms-builder' ); ?></p>
						<div id="oblique-autogen-post-types" class="oblique-llms-types"></div>
					</fieldset>

					<fieldset class="oblique-llms-group">
						<legend><?php echo esc_html__( 'Groupings', 'oblique-llms-builder' ); ?> <span class="oblique-llms-optional"><?php echo esc_html__( 'optional', 'oblique-llms-builder' ); ?></span></legend>
						<div class="oblique-llms-choices">
							<div id="oblique-autogen-taxonomies" class="oblique-llms-choices__inner"></div>
							<label class="oblique-llms-choice">
								<input type="checkbox" id="oblique-autogen-archives" />
								<span><strong><?php echo esc_html__( 'Monthly archives', 'oblique-llms-builder' ); ?></strong><small><?php echo esc_html__( 'Date-based archive pages', 'oblique-llms-builder' ); ?></small></span>
							</label>
							<label class="oblique-llms-choice">
								<input type="checkbox" id="oblique-autogen-authors" />
								<span><strong><?php echo esc_html__( 'Author pages', 'oblique-llms-builder' ); ?></strong><small id="oblique-autogen-authors-count"></small></span>
							</label>
						</div>
					</fieldset>

					<fieldset id="oblique-autogen-mode-group" class="oblique-llms-group">
						<legend><?php echo esc_html__( 'Your current sections', 'oblique-llms-builder' ); ?></legend>
						<div class="oblique-llms-modes">
							<label class="oblique-llms-mode">
								<input type="radio" name="oblique_autogen_mode" value="append" checked />
								<span><strong><?php echo esc_html__( 'Keep them', 'oblique-llms-builder' ); ?></strong><small><?php echo esc_html__( 'Add the new sections. Sections with the same name are refreshed.', 'oblique-llms-builder' ); ?></small></span>
							</label>
							<label class="oblique-llms-mode">
								<input type="radio" name="oblique_autogen_mode" value="replace" />
								<span><strong><?php echo esc_html__( 'Replace them', 'oblique-llms-builder' ); ?></strong><small><?php echo esc_html__( 'Start fresh with only the generated sections.', 'oblique-llms-builder' ); ?></small></span>
							</label>
						</div>
					</fieldset>

					<p id="oblique-autogen-error" class="oblique-llms-inline-error" role="alert" hidden></p>
				</div>
			</div>

			<div class="oblique-llms-dialog__foot">
				<p id="oblique-autogen-summary" class="oblique-llms-dialog__summary" aria-live="polite"></p>
				<button type="button" id="oblique-autogen-cancel" class="button"><?php echo esc_html__( 'Cancel', 'oblique-llms-builder' ); ?></button>
				<button type="button" id="oblique-autogen-generate" class="button button-primary" disabled><?php echo esc_html__( 'Generate sections', 'oblique-llms-builder' ); ?></button>
			</div>

		</div>
	</div>

</div>
