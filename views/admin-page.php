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
				<?php echo esc_html__( 'LLMs Builder', 'oblique-llms-builder' ); ?>
			</h1>
			<span class="oblique-llms-badge"><?php echo esc_html( 'v' . OBLIQUE_LLMS_VERSION ); ?></span>
		</div>
		<div class="oblique-llms-header__right">
			<a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank" rel="noopener" class="button">
				🔗 <?php echo esc_html__( 'View llms.txt', 'oblique-llms-builder' ); ?>
			</a>
		</div>
	</div>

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

</div>
