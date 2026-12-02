<?php
/**
 * Admin Page Template
 *
 * Visual drag-and-drop builder interface for llms.txt.
 *
 * @package Oblique_LLMs_Builder
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="wrap oblique-llms-wrap">

	<div class="oblique-llms-header">
		<div class="oblique-llms-header__left">
			<h1 class="oblique-llms-header__title">
				<span class="dashicons dashicons-text-page"></span>
				<?php echo esc_html__( 'LLMs.txt Builder', 'oblique-llms-builder' ); ?>
			</h1>
			<span class="oblique-llms-badge"><?php echo esc_html( 'v' . OBLIQUE_LLMS_VERSION ); ?></span>
		</div>
		<div class="oblique-llms-header__right">
			<a href="<?php echo esc_url( Oblique_Llms_Endpoint::oblique_url() ); ?>" target="_blank" rel="noopener" class="button">
				🔗 <?php echo esc_html__( 'View llms.txt', 'oblique-llms-builder' ); ?>
			</a>
		</div>
	</div>

	<?php if ( Oblique_Llms_Endpoint::oblique_has_static_file() ) : ?>
		<div class="notice notice-warning inline">
			<p><?php echo esc_html__( 'A physical llms.txt file exists in your site root. Your web server serves that file instead of the one built here. Delete or rename it to use this builder.', 'oblique-llms-builder' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
		<div class="notice notice-info inline">
			<p>
				<?php
				printf(
					/* translators: 1: URL where the file is served, 2: link to the Permalinks settings screen. */
					esc_html__( 'Your site uses plain permalinks, so the file is served at %1$s. To serve it at /llms.txt, choose any other structure in %2$s.', 'oblique-llms-builder' ),
					'<code>' . esc_html( Oblique_Llms_Endpoint::oblique_url() ) . '</code>',
					'<a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">' . esc_html__( 'Settings → Permalinks', 'oblique-llms-builder' ) . '</a>'
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<div class="oblique-llms-layout">

		<!-- LEFT: Builder -->
		<div class="oblique-llms-builder">

			<div class="oblique-llms-site-meta">
				<div class="oblique-llms-field">
					<label for="oblique-site-title"><?php echo esc_html__( 'Site Title', 'oblique-llms-builder' ); ?></label>
					<input type="text" id="oblique-site-title" value="<?php echo esc_attr( get_option( 'oblique_llms_site_title', get_bloginfo( 'name' ) ) ); ?>" />
				</div>
				<div class="oblique-llms-field">
					<label for="oblique-site-desc"><?php echo esc_html__( 'Site Description', 'oblique-llms-builder' ); ?></label>
					<textarea id="oblique-site-desc" rows="2"><?php echo esc_textarea( get_option( 'oblique_llms_site_desc', get_bloginfo( 'description' ) ) ); ?></textarea>
				</div>
				<div class="oblique-llms-autogen-toggles">
					<label class="oblique-llms-autogen-toggle">
						<input type="checkbox" id="oblique-full-enabled" <?php checked( Oblique_Llms_Endpoint::oblique_full_enabled() ); ?> />
						<span class="oblique-llms-autogen-toggle__label">
							<span class="dashicons dashicons-media-document"></span>
							<?php echo esc_html__( 'Also publish llms-full.txt', 'oblique-llms-builder' ); ?>
						</span>
						<span class="oblique-llms-autogen-toggle__desc">
							<?php
							printf(
								/* translators: %s: URL of the llms-full.txt file. */
								esc_html__( 'The full text of every page linked above, at %s. Password-protected and noindex pages are left out.', 'oblique-llms-builder' ),
								'<a href="' . esc_url( Oblique_Llms_Endpoint::oblique_url( 'full' ) ) . '" target="_blank" rel="noopener">' . esc_html( wp_parse_url( Oblique_Llms_Endpoint::oblique_url( 'full' ), PHP_URL_PATH ) . ( get_option( 'permalink_structure' ) ? '' : '?oblique_llms=full' ) ) . '</a>'
							);
							?>
						</span>
					</label>
				</div>
			</div>

			<div id="oblique-sections"></div>

			<!-- Import bar with custom sitemap URL -->
			<div class="oblique-llms-import-bar">
				<label for="oblique-sitemap-url"><?php echo esc_html__( 'Sitemap URL', 'oblique-llms-builder' ); ?></label>
				<div class="oblique-llms-import-row">
					<input type="url" id="oblique-sitemap-url"
						value="<?php echo esc_attr( home_url( '/sitemap.xml' ) ); ?>"
						placeholder="https://example.com/sitemap.xml" />
					<button id="oblique-import-btn" class="button">
						<span class="dashicons dashicons-download"></span>
						<?php echo esc_html__( 'Import', 'oblique-llms-builder' ); ?>
					</button>
				</div>
				<p class="oblique-llms-hint">
					<?php echo esc_html__( 'Enter any sitemap URL — main sitemap, sub-sitemap (e.g. post-sitemap.xml), or sitemap index. Up to 50 URLs imported per request.', 'oblique-llms-builder' ); ?>
				</p>
			</div>

			<div class="oblique-llms-actions">
			<button id="oblique-add-section" class="button">
				<span class="dashicons dashicons-plus-alt2"></span>
				<?php echo esc_html__( 'Add Section', 'oblique-llms-builder' ); ?>
			</button>
			<button id="oblique-autogen-btn" class="button oblique-llms-btn--autogen">
				<span class="dashicons dashicons-admin-generic"></span>
				<?php echo esc_html__( 'Auto Generate', 'oblique-llms-builder' ); ?>
			</button>
			<button id="oblique-save-btn" class="button button-primary">
				<span class="dashicons dashicons-saved"></span>
				<?php echo esc_html__( 'Save llms.txt', 'oblique-llms-builder' ); ?>
			</button>
			<button id="oblique-reset-btn" class="button oblique-llms-btn--danger">
				<?php echo esc_html__( 'Reset All', 'oblique-llms-builder' ); ?>
			</button>
		</div>

		</div>

		<!-- RIGHT: Preview -->
		<div class="oblique-llms-preview-panel">
			<div class="oblique-llms-preview-head">
				<h3><?php echo esc_html__( 'Live Preview', 'oblique-llms-builder' ); ?></h3>
				<span class="oblique-llms-preview-url"><?php echo esc_html( home_url( '/llms.txt' ) ); ?></span>
			</div>
			<pre id="oblique-preview"></pre>
		</div>

	</div>

	<!-- Auto Generate Modal -->
	<div id="oblique-autogen-overlay" class="oblique-llms-autogen-overlay" style="display:none;">
		<div class="oblique-llms-autogen-modal">

			<div class="oblique-llms-autogen-modal__header">
				<h2>
					<span class="dashicons dashicons-admin-generic"></span>
					<?php echo esc_html__( 'Auto Generate llms.txt', 'oblique-llms-builder' ); ?>
				</h2>
				<button id="oblique-autogen-close" class="oblique-llms-autogen-modal__close" title="<?php echo esc_attr__( 'Close', 'oblique-llms-builder' ); ?>">&times;</button>
			</div>

			<div class="oblique-llms-autogen-modal__body">

				<div id="oblique-autogen-loading" class="oblique-llms-autogen-loading">
					<span class="dashicons dashicons-update spin"></span>
					<?php echo esc_html__( 'Loading options…', 'oblique-llms-builder' ); ?>
				</div>

				<div id="oblique-autogen-content" style="display:none;">

					<!-- Post Types -->
					<div class="oblique-llms-autogen-section">
						<h3 class="oblique-llms-autogen-section__title">
							<span class="dashicons dashicons-admin-post"></span>
							<?php echo esc_html__( 'Post Types', 'oblique-llms-builder' ); ?>
						</h3>
						<div id="oblique-autogen-post-types" class="oblique-llms-autogen-grid"></div>
					</div>

					<!-- Taxonomies -->
					<div class="oblique-llms-autogen-section">
						<h3 class="oblique-llms-autogen-section__title">
							<span class="dashicons dashicons-tag"></span>
							<?php echo esc_html__( 'Taxonomies', 'oblique-llms-builder' ); ?>
						</h3>
						<div id="oblique-autogen-taxonomies" class="oblique-llms-autogen-grid"></div>
					</div>

					<!-- Extras: Archives & Authors -->
					<div class="oblique-llms-autogen-section">
						<h3 class="oblique-llms-autogen-section__title">
							<span class="dashicons dashicons-archive"></span>
							<?php echo esc_html__( 'Additional Content', 'oblique-llms-builder' ); ?>
						</h3>
						<div class="oblique-llms-autogen-toggles">
							<label class="oblique-llms-autogen-toggle">
								<input type="checkbox" id="oblique-autogen-archives" />
								<span class="oblique-llms-autogen-toggle__label">
									<span class="dashicons dashicons-calendar-alt"></span>
									<?php echo esc_html__( 'Include Archives', 'oblique-llms-builder' ); ?>
								</span>
								<span class="oblique-llms-autogen-toggle__desc"><?php echo esc_html__( 'Monthly date-based archives', 'oblique-llms-builder' ); ?></span>
							</label>
							<label class="oblique-llms-autogen-toggle">
								<input type="checkbox" id="oblique-autogen-authors" />
								<span class="oblique-llms-autogen-toggle__label">
									<span class="dashicons dashicons-groups"></span>
									<?php echo esc_html__( 'Include Author Pages', 'oblique-llms-builder' ); ?>
								</span>
								<span class="oblique-llms-autogen-toggle__desc" id="oblique-autogen-authors-count"></span>
							</label>
						</div>
					</div>

					<!-- Exclusions -->
					<div class="oblique-llms-autogen-section">
						<h3 class="oblique-llms-autogen-section__title">
							<span class="dashicons dashicons-dismiss"></span>
							<?php echo esc_html__( 'Exclude Items', 'oblique-llms-builder' ); ?>
						</h3>
						<p class="oblique-llms-autogen-hint"><?php echo esc_html__( 'Select a post type, then search to find specific posts to exclude.', 'oblique-llms-builder' ); ?></p>
						<div class="oblique-llms-autogen-exclude">
							<select id="oblique-autogen-exclude-type">
								<option value=""><?php echo esc_html__( '— Select Post Type —', 'oblique-llms-builder' ); ?></option>
							</select>
							<div id="oblique-autogen-exclude-search-wrap" style="display:none;">
								<div class="oblique-llms-autogen-search-row">
									<input type="text" id="oblique-autogen-exclude-search" placeholder="<?php echo esc_attr__( 'Type to search posts…', 'oblique-llms-builder' ); ?>" />
									<span id="oblique-autogen-search-status" class="oblique-llms-autogen-search-status"></span>
								</div>
								<div id="oblique-autogen-exclude-results" class="oblique-llms-autogen-exclude-results"></div>
							</div>
							<div id="oblique-autogen-selected-items" class="oblique-llms-autogen-selected-items" style="display:none;">
								<p class="oblique-llms-autogen-selected-label">
									<span class="dashicons dashicons-minus"></span>
									<?php echo esc_html__( 'Excluded items:', 'oblique-llms-builder' ); ?>
									<span id="oblique-autogen-selected-count" class="oblique-llms-autogen-selected-count"></span>
								</p>
								<div id="oblique-autogen-selected-list" class="oblique-llms-autogen-selected-list"></div>
							</div>
						</div>
					</div>

					<!-- Mode: Append vs Replace -->
					<div class="oblique-llms-autogen-section oblique-llms-autogen-section--mode">
						<h3 class="oblique-llms-autogen-section__title">
							<span class="dashicons dashicons-update"></span>
							<?php echo esc_html__( 'Generation Mode', 'oblique-llms-builder' ); ?>
						</h3>
						<div class="oblique-llms-autogen-mode">
							<label class="oblique-llms-autogen-mode__option">
								<input type="radio" name="oblique_autogen_mode" value="append" checked />
								<span class="oblique-llms-autogen-mode__card">
									<strong><?php echo esc_html__( 'Append', 'oblique-llms-builder' ); ?></strong>
									<span><?php echo esc_html__( 'Add generated sections to existing ones', 'oblique-llms-builder' ); ?></span>
								</span>
							</label>
							<label class="oblique-llms-autogen-mode__option">
								<input type="radio" name="oblique_autogen_mode" value="replace" />
								<span class="oblique-llms-autogen-mode__card">
									<strong><?php echo esc_html__( 'Replace', 'oblique-llms-builder' ); ?></strong>
									<span><?php echo esc_html__( 'Remove all existing sections and use generated ones', 'oblique-llms-builder' ); ?></span>
								</span>
							</label>
						</div>
					</div>

				</div>

			</div>

			<div class="oblique-llms-autogen-modal__footer">
				<button id="oblique-autogen-cancel" class="button"><?php echo esc_html__( 'Cancel', 'oblique-llms-builder' ); ?></button>
				<button id="oblique-autogen-generate" class="button button-primary" disabled>
					<span class="dashicons dashicons-admin-generic"></span>
					<?php echo esc_html__( 'Generate', 'oblique-llms-builder' ); ?>
				</button>
			</div>

		</div>
	</div>

</div>
