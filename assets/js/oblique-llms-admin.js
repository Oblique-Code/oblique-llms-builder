/* oblique-llms-admin.js — Drag-and-drop builder for llms.txt */

( function () {
'use strict';

const { __, _n, sprintf } = wp.i18n;

const ObliqueLlmsBuilder = {

	oblique_sections: obliqueLlmsVars.sections || [],

	oblique_init() {
		this.oblique_render_sections();
		this.oblique_bind_events();
		this.oblique_render_preview();
		this.oblique_init_sortable();
	},

	oblique_render_sections() {
		const oblique_container = document.getElementById( 'oblique-sections' );
		if ( ! oblique_container ) return;
		oblique_container.innerHTML = '';

		this.oblique_sections.forEach( ( oblique_section, oblique_index ) => {
			oblique_container.insertAdjacentHTML(
				'beforeend',
				this.oblique_section_html( oblique_section, oblique_index )
			);
		});
	},

	oblique_section_html( oblique_section, oblique_index ) {
		const oblique_priority_options = [ 'high', 'medium', 'low' ]
			.map( p => '<option value="' + p + '"' + ( oblique_section.priority === p ? ' selected' : '' ) + '>' + this.oblique_esc( { high: __( 'High', 'oblique-llms-builder' ), medium: __( 'Medium', 'oblique-llms-builder' ), low: __( 'Low', 'oblique-llms-builder' ) }[ p ] ) + '</option>' )
			.join('');

		const oblique_items_html = ( oblique_section.items || [] )
			.map( ( oblique_item, oblique_i ) => this.oblique_item_html( oblique_item, oblique_index, oblique_i ) )
			.join('');

		return '<div class="oblique-section" data-index="' + oblique_index + '" data-id="' + this.oblique_esc( oblique_section.id || '' ) + '">'
			+ '<div class="oblique-section-header">'
			+ '<span class="oblique-drag-handle dashicons dashicons-menu"></span>'
			+ '<input type="text" class="oblique-section-title" value="' + this.oblique_esc( oblique_section.title ) + '" placeholder="' + this.oblique_esc( __( 'Section title', 'oblique-llms-builder' ) ) + '" />'
			+ '<select class="oblique-section-priority">' + oblique_priority_options + '</select>'
			+ '<button type="button" class="oblique-btn-remove-section button-link-delete" title="' + this.oblique_esc( __( 'Remove section', 'oblique-llms-builder' ) ) + '" aria-label="' + this.oblique_esc( __( 'Remove section', 'oblique-llms-builder' ) ) + '">&times;</button>'
			+ '</div>'
			+ '<div class="oblique-items" data-section="' + oblique_index + '">'
			+ oblique_items_html
			+ '</div>'
			+ '<button type="button" class="oblique-btn-add-item button button-small">' + this.oblique_esc( __( '+ Add URL', 'oblique-llms-builder' ) ) + '</button>'
			+ '</div>';
	},

	oblique_item_html( oblique_item, oblique_si, oblique_ii ) {
		return '<div class="oblique-item" data-section="' + oblique_si + '" data-item="' + oblique_ii + '">'
			+ '<span class="oblique-drag-handle dashicons dashicons-menu"></span>'
			+ '<input type="url"  class="oblique-item-url"     value="' + this.oblique_esc( oblique_item.url ) + '"     placeholder="https://example.com/page" />'
			+ '<input type="text" class="oblique-item-label"   value="' + this.oblique_esc( oblique_item.label ) + '"   placeholder="' + this.oblique_esc( __( 'Page label', 'oblique-llms-builder' ) ) + '" />'
			+ '<input type="text" class="oblique-item-summary" value="' + this.oblique_esc( oblique_item.summary ) + '" placeholder="' + this.oblique_esc( __( 'Short summary for AI (optional)', 'oblique-llms-builder' ) ) + '" />'
			+ '<button type="button" class="oblique-btn-remove-item button-link-delete" title="' + this.oblique_esc( __( 'Remove URL', 'oblique-llms-builder' ) ) + '" aria-label="' + this.oblique_esc( __( 'Remove URL', 'oblique-llms-builder' ) ) + '">&times;</button>'
			+ '</div>';
	},

	// Escape for HTML text AND attribute values (quotes included).
	oblique_esc( oblique_str ) {
		return String( oblique_str == null ? '' : oblique_str ).replace( /[&<>"']/g, ( c ) => ( {
			'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
		}[ c ] ) );
	},

	oblique_collect_data() {
		const oblique_sections_el = document.querySelectorAll( '.oblique-section' );
		const oblique_data = [];

		oblique_sections_el.forEach( ( oblique_el ) => {
			const oblique_items_el = oblique_el.querySelectorAll( '.oblique-item' );
			const oblique_items = [];

			oblique_items_el.forEach( ( oblique_item_el ) => {
				oblique_items.push({
					id:      'item_' + Date.now() + '_' + Math.floor( Math.random() * 10000 ),
					url:     oblique_item_el.querySelector( '.oblique-item-url' ).value,
					label:   oblique_item_el.querySelector( '.oblique-item-label' ).value,
					summary: oblique_item_el.querySelector( '.oblique-item-summary' ).value,
				});
			});

			oblique_data.push({
				id:       oblique_el.dataset.id || 'section_' + Date.now(),
				title:    oblique_el.querySelector( '.oblique-section-title' ).value,
				priority: oblique_el.querySelector( '.oblique-section-priority' ).value,
				items:    oblique_items,
			});
		});

		return oblique_data;
	},

	oblique_render_preview() {
		const oblique_data  = this.oblique_collect_data();
		const oblique_title = document.getElementById( 'oblique-site-title' ).value;
		const oblique_desc  = document.getElementById( 'oblique-site-desc' ).value;
		// Same formatting rules as Oblique_Llms_Generator, so the preview is exact.
		const oblique_line = ( t ) => String( t || '' ).replace( /<[^>]*>/g, '' ).replace( /\s+/g, ' ' ).trim();
		const oblique_link_text = ( t ) => oblique_line( t ).replace( /\[/g, '\\[' ).replace( /\]/g, '\\]' );
		const oblique_link_url = ( u ) => String( u || '' ).trim().replace( / /g, '%20' ).replace( /\(/g, '%28' ).replace( /\)/g, '%29' );
		let oblique_md = '# ' + oblique_line( oblique_title ) + '\n';

		if ( oblique_desc ) {
			oblique_desc.trim().split( /\r?\n/ ).forEach( ( oblique_line ) => {
				oblique_md += ( '> ' + oblique_line.trim() ).trimEnd() + '\n';
			});
		}
		oblique_md += '\n';

		const oblique_priority_order = { high: 0, medium: 1, low: 2 };
		const oblique_sorted = [ ...oblique_data ].sort(
			( a, b ) => ( a.priority in oblique_priority_order ? oblique_priority_order[ a.priority ] : 1 ) - ( b.priority in oblique_priority_order ? oblique_priority_order[ b.priority ] : 1 )
		);

		oblique_sorted.forEach( ( oblique_section ) => {
			if ( ! oblique_line( oblique_section.title ) ) return;
			oblique_md += '## ' + oblique_line( oblique_section.title ) + '\n';
			oblique_section.items.forEach( ( oblique_item ) => {
				if ( ! String( oblique_item.url || '' ).trim() ) return;
				const oblique_label   = oblique_link_text( oblique_item.label || oblique_item.url );
				const oblique_summary = oblique_line( oblique_item.summary );
				oblique_md += '- [' + oblique_label + '](' + oblique_link_url( oblique_item.url ) + ')'
					+ ( oblique_summary ? ': ' + oblique_summary : '' ) + '\n';
			});
			oblique_md += '\n';
		});

		const oblique_preview = document.getElementById( 'oblique-preview' );
		if ( oblique_preview ) {
			oblique_preview.textContent = oblique_md;
		}
	},

	oblique_merge_sections( oblique_llms_new_sections ) {
		const oblique_llms_existing_urls = new Set();
		this.oblique_sections.forEach( ( oblique_llms_sec ) => {
			( oblique_llms_sec.items || [] ).forEach( ( oblique_llms_sec_item ) => {
				if ( oblique_llms_sec_item.url ) {
					oblique_llms_existing_urls.add( oblique_llms_sec_item.url.replace( /\/$/, '' ).toLowerCase() );
				}
			});
		});

		oblique_llms_new_sections.forEach( ( oblique_llms_new_sec ) => {
			const oblique_llms_target_sec = this.oblique_sections.find(
				( oblique_llms_s ) => oblique_llms_s.title.trim().toLowerCase() === oblique_llms_new_sec.title.trim().toLowerCase()
			);

			const oblique_llms_items_to_add = [];
			( oblique_llms_new_sec.items || [] ).forEach( ( oblique_llms_new_item ) => {
				if ( oblique_llms_new_item.url ) {
					const oblique_llms_norm_url = oblique_llms_new_item.url.replace( /\/$/, '' ).toLowerCase();
					if ( ! oblique_llms_existing_urls.has( oblique_llms_norm_url ) ) {
						oblique_llms_items_to_add.push( oblique_llms_new_item );
						oblique_llms_existing_urls.add( oblique_llms_norm_url );
					}
				} else {
					oblique_llms_items_to_add.push( oblique_llms_new_item );
				}
			});

			if ( oblique_llms_items_to_add.length > 0 ) {
				if ( oblique_llms_target_sec ) {
					oblique_llms_target_sec.items = ( oblique_llms_target_sec.items || [] ).concat( oblique_llms_items_to_add );
				} else {
					oblique_llms_new_sec.items = oblique_llms_items_to_add;
					this.oblique_sections.push( oblique_llms_new_sec );
				}
			} else if ( ! oblique_llms_target_sec && ( oblique_llms_new_sec.items || [] ).length === 0 ) {
				this.oblique_sections.push( oblique_llms_new_sec );
			}
		});
	},

	oblique_save() {
		const oblique_data = this.oblique_collect_data();
		const oblique_btn  = document.getElementById( 'oblique-save-btn' );

		oblique_btn.disabled = true;
		oblique_btn.innerHTML = '<span class="dashicons dashicons-update spin"></span> ' + this.oblique_esc( __( 'Saving…', 'oblique-llms-builder' ) );

		jQuery.post( obliqueLlmsVars.ajax_url, {
			action:     'oblique_llms_save_sections',
			nonce:      obliqueLlmsVars.nonce,
			sections:   JSON.stringify( oblique_data ),
			site_title: document.getElementById( 'oblique-site-title' ).value,
			site_desc:  document.getElementById( 'oblique-site-desc' ).value,
			full_enabled: document.getElementById( 'oblique-full-enabled' ).checked ? '1' : '0',
		}).done( () => {
			oblique_btn.innerHTML = '<span class="dashicons dashicons-yes-alt"></span> ' + this.oblique_esc( __( 'Saved', 'oblique-llms-builder' ) );
			setTimeout( () => {
				oblique_btn.disabled = false;
				oblique_btn.innerHTML = '<span class="dashicons dashicons-saved"></span> ' + this.oblique_esc( __( 'Save llms.txt', 'oblique-llms-builder' ) );
			}, 2000 );
		}).fail( () => {
			oblique_btn.disabled = false;
			oblique_btn.innerHTML = '<span class="dashicons dashicons-saved"></span> ' + this.oblique_esc( __( 'Save llms.txt', 'oblique-llms-builder' ) );
		});
	},

	oblique_import_sitemap() {
		const oblique_btn = document.getElementById( 'oblique-import-btn' );
		const oblique_url_input = document.getElementById( 'oblique-sitemap-url' );
		const oblique_sitemap_url = oblique_url_input ? oblique_url_input.value.trim() : '';

		// Validate: not empty.
		if ( ! oblique_sitemap_url ) {
			oblique_url_input.focus();
			return;
		}

		// Validate: valid URL format.
		let oblique_parsed_url;
		try {
			oblique_parsed_url = new URL( oblique_sitemap_url );
		} catch ( e ) {
			alert( __( 'Please enter a valid URL.', 'oblique-llms-builder' ) );
			oblique_url_input.focus();
			return;
		}

		// Validate: scheme must be http or https.
		if ( oblique_parsed_url.protocol !== 'http:' && oblique_parsed_url.protocol !== 'https:' ) {
			alert( __( 'Only http and https URLs are allowed.', 'oblique-llms-builder' ) );
			oblique_url_input.focus();
			return;
		}

		// Validate: domain must match site domain.
		const oblique_site_host = new URL( obliqueLlmsVars.llms_url ).hostname.toLowerCase();
		if ( oblique_parsed_url.hostname.toLowerCase() !== oblique_site_host ) {
			/* translators: %s: the site's domain name. */
			alert( sprintf( __( 'Sitemap URL must be on your own domain (%s).', 'oblique-llms-builder' ), oblique_site_host ) );
			oblique_url_input.focus();
			return;
		}

		// Validate: must end with .xml.
		if ( ! /\.xml$/i.test( oblique_parsed_url.pathname ) ) {
			alert( __( 'Only .xml sitemap files are accepted.', 'oblique-llms-builder' ) );
			oblique_url_input.focus();
			return;
		}

		oblique_btn.disabled = true;
		oblique_btn.innerHTML = '<span class="dashicons dashicons-update spin"></span> ' + this.oblique_esc( __( 'Importing…', 'oblique-llms-builder' ) );

		jQuery.post( obliqueLlmsVars.ajax_url, {
			action:      'oblique_llms_import_sitemap',
			nonce:       obliqueLlmsVars.nonce,
			sitemap_url: oblique_sitemap_url,
		}).done( ( oblique_res ) => {
			if ( oblique_res.success && oblique_res.data.length ) {
				// Derive section title from the sitemap filename.
				const oblique_url_parts = oblique_sitemap_url.split( '/' );
				const oblique_filename = oblique_url_parts[ oblique_url_parts.length - 1 ] || 'sitemap.xml';
				/* translators: %s: sitemap file name without the .xml extension. */
				const oblique_section_title = sprintf( __( 'Imported: %s', 'oblique-llms-builder' ), oblique_filename.replace( /\.xml$/i, '' ).replace( /[-_]/g, ' ' ) );

				// Sync in-memory array from DOM before merging.
				this.oblique_sections = this.oblique_collect_data();
				this.oblique_merge_sections([{
					id:       'section_imported_' + Date.now(),
					title:    oblique_section_title,
					priority: 'medium',
					items:    oblique_res.data,
				}]);
				this.oblique_render_sections();
				this.oblique_render_preview();
				this.oblique_init_sortable();
			} else if ( ! oblique_res.success ) {
				alert( oblique_res.data || __( 'Import failed.', 'oblique-llms-builder' ) );
			}
			oblique_btn.disabled = false;
			oblique_btn.innerHTML = '<span class="dashicons dashicons-download"></span> ' + this.oblique_esc( __( 'Import', 'oblique-llms-builder' ) );
		}).fail( () => {
			oblique_btn.disabled = false;
			oblique_btn.innerHTML = '<span class="dashicons dashicons-download"></span> ' + this.oblique_esc( __( 'Import', 'oblique-llms-builder' ) );
		});
	},

	oblique_init_sortable() {
		const oblique_container = document.getElementById( 'oblique-sections' );
		if ( ! oblique_container ) return;

		// Section-level drag-drop.
		if ( ! Sortable.get( oblique_container ) ) Sortable.create( oblique_container, {
			handle:    '.oblique-section > .oblique-section-header > .oblique-drag-handle',
			animation: 200,
			ghostClass: 'oblique-ghost',
			onEnd: () => this.oblique_render_preview(),
		});

		// Item-level drag-drop per section.
		document.querySelectorAll( '.oblique-items' ).forEach( ( oblique_el ) => {
			if ( Sortable.get( oblique_el ) ) return;
			Sortable.create( oblique_el, {
				handle:    '.oblique-drag-handle',
				animation: 200,
				group:     'oblique-items',
				ghostClass: 'oblique-ghost',
				onEnd: () => this.oblique_render_preview(),
			});
		});
	},

	oblique_bind_events() {
		document.addEventListener( 'click', ( oblique_e ) => {

			// Add section.
			if ( oblique_e.target.id === 'oblique-add-section' || oblique_e.target.closest( '#oblique-add-section' ) ) {
				this.oblique_sections.push({
					id: 'section_' + Date.now(), title: __( 'New section', 'oblique-llms-builder' ), priority: 'medium', items: [],
				});
				this.oblique_render_sections();
				this.oblique_init_sortable();
				this.oblique_render_preview();
			}

			// Remove section.
			if ( oblique_e.target.classList.contains( 'oblique-btn-remove-section' ) ) {
				oblique_e.target.closest( '.oblique-section' ).remove();
				this.oblique_render_preview();
			}

			// Add item.
			if ( oblique_e.target.classList.contains( 'oblique-btn-add-item' ) ) {
				const oblique_section_el = oblique_e.target.closest( '.oblique-section' );
				const oblique_items_el = oblique_section_el.querySelector( '.oblique-items' );
				oblique_items_el.insertAdjacentHTML(
					'beforeend',
					this.oblique_item_html( { url: '', label: '', summary: '' }, 0, 0 )
				);
				this.oblique_init_sortable();
				this.oblique_render_preview();
			}

			// Remove item.
			if ( oblique_e.target.classList.contains( 'oblique-btn-remove-item' ) ) {
				oblique_e.target.closest( '.oblique-item' ).remove();
				this.oblique_render_preview();
			}

			// Save.
			if ( oblique_e.target.id === 'oblique-save-btn' || oblique_e.target.closest( '#oblique-save-btn' ) ) {
				oblique_e.preventDefault();
				this.oblique_save();
			}

			// Import sitemap.
			if ( oblique_e.target.id === 'oblique-import-btn' || oblique_e.target.closest( '#oblique-import-btn' ) ) {
				oblique_e.preventDefault();
				this.oblique_import_sitemap();
			}

			// Reset.
			if ( oblique_e.target.id === 'oblique-reset-btn' || oblique_e.target.closest( '#oblique-reset-btn' ) ) {
				if ( confirm( __( 'Reset all sections? This cannot be undone.', 'oblique-llms-builder' ) ) ) {
					jQuery.post( obliqueLlmsVars.ajax_url, {
						action: 'oblique_llms_reset_sections',
						nonce:  obliqueLlmsVars.nonce,
					}).done( () => location.reload() );
				}
			}
		});

		// Live preview on input change.
		document.addEventListener( 'input', ( oblique_e ) => {
			if ( ! oblique_e.target.closest( '.oblique-llms-autogen-modal' ) ) {
				this.oblique_render_preview();
			}
		});
	},

	/* ── Auto Generate ── */

	oblique_autogen_excluded: [],
	oblique_llms_posts_cache: {},
	oblique_llms_excluded_titles: {},

	oblique_open_autogen() {
		const oblique_overlay = document.getElementById( 'oblique-autogen-overlay' );
		const oblique_loading = document.getElementById( 'oblique-autogen-loading' );
		const oblique_content = document.getElementById( 'oblique-autogen-content' );
		const oblique_gen_btn = document.getElementById( 'oblique-autogen-generate' );

		oblique_overlay.style.display = 'flex';
		oblique_loading.style.display = 'flex';
		oblique_content.style.display = 'none';
		oblique_gen_btn.disabled = true;
		this.oblique_autogen_excluded      = [];
		this.oblique_llms_posts_cache      = {};
		this.oblique_llms_excluded_titles  = {};

		jQuery.post( obliqueLlmsVars.ajax_url, {
			action: 'oblique_llms_autogen_options',
			nonce:  obliqueLlmsVars.nonce,
		}).done( ( oblique_res ) => {
			if ( ! oblique_res.success ) {
				alert( oblique_res.data || __( 'Failed to load options.', 'oblique-llms-builder' ) );
				this.oblique_close_autogen();
				return;
			}
			this.oblique_render_autogen_options( oblique_res.data );
			oblique_loading.style.display = 'none';
			oblique_content.style.display = 'block';
			oblique_gen_btn.disabled = false;
		}).fail( () => {
			alert( __( 'Failed to load options.', 'oblique-llms-builder' ) );
			this.oblique_close_autogen();
		});
	},

	oblique_close_autogen() {
		document.getElementById( 'oblique-autogen-overlay' ).style.display = 'none';
	},

	oblique_render_autogen_options( oblique_data ) {
		// Post types.
		const oblique_pt_container = document.getElementById( 'oblique-autogen-post-types' );
		oblique_pt_container.innerHTML = '';
		( oblique_data.post_types || [] ).forEach( ( oblique_pt ) => {
			oblique_pt_container.insertAdjacentHTML( 'beforeend',
				'<label class="oblique-llms-autogen-checkbox">'
				+ '<input type="checkbox" value="' + this.oblique_esc( oblique_pt.slug ) + '" checked />'
				+ '<span class="oblique-llms-autogen-checkbox__info">'
				+ '<strong>' + this.oblique_esc( oblique_pt.label ) + '</strong>'
				+ '<span class="oblique-llms-autogen-checkbox__count">' + oblique_pt.count + ' ' + this.oblique_esc( _n( 'post', 'posts', oblique_pt.count, 'oblique-llms-builder' ) ) + '</span>'
				+ '</span></label>'
			);
		});

		// Taxonomies.
		const oblique_tax_container = document.getElementById( 'oblique-autogen-taxonomies' );
		oblique_tax_container.innerHTML = '';
		( oblique_data.taxonomies || [] ).forEach( ( oblique_tax ) => {
			oblique_tax_container.insertAdjacentHTML( 'beforeend',
				'<label class="oblique-llms-autogen-checkbox">'
				+ '<input type="checkbox" value="' + this.oblique_esc( oblique_tax.slug ) + '" />'
				+ '<span class="oblique-llms-autogen-checkbox__info">'
				+ '<strong>' + this.oblique_esc( oblique_tax.label ) + '</strong>'
				+ '<span class="oblique-llms-autogen-checkbox__count">' + oblique_tax.count + ' ' + this.oblique_esc( _n( 'term', 'terms', oblique_tax.count, 'oblique-llms-builder' ) ) + '</span>'
				+ '</span></label>'
			);
		});

		// Authors count.
		const oblique_authors_count = document.getElementById( 'oblique-autogen-authors-count' );
		const oblique_num_authors = ( oblique_data.authors || [] ).length;
		/* translators: %d: number of authors. */
		oblique_authors_count.textContent = sprintf( _n( '%d author found', '%d authors found', oblique_num_authors, 'oblique-llms-builder' ), oblique_num_authors );

		// Populate exclusion post type dropdown.
		const oblique_exclude_select = document.getElementById( 'oblique-autogen-exclude-type' );
		// Keep the first default option.
		oblique_exclude_select.innerHTML = '<option value="">' + this.oblique_esc( __( '— Select post type —', 'oblique-llms-builder' ) ) + '</option>';
		( oblique_data.post_types || [] ).forEach( ( oblique_pt ) => {
			oblique_exclude_select.insertAdjacentHTML( 'beforeend',
				'<option value="' + this.oblique_esc( oblique_pt.slug ) + '">' + this.oblique_esc( oblique_pt.label ) + '</option>'
			);
		});
	},

	oblique_load_exclusion_posts( oblique_post_type ) {
		const oblique_llms_wrap   = document.getElementById( 'oblique-autogen-exclude-search-wrap' );
		const oblique_llms_search = document.getElementById( 'oblique-autogen-exclude-search' );
		const oblique_llms_status = document.getElementById( 'oblique-autogen-search-status' );
		const oblique_llms_results = document.getElementById( 'oblique-autogen-exclude-results' );

		if ( ! oblique_post_type ) {
			oblique_llms_wrap.style.display = 'none';
			if ( oblique_llms_results ) oblique_llms_results.innerHTML = '';
			return;
		}

		// Show search wrap, clear results and search field.
		oblique_llms_wrap.style.display  = 'block';
		oblique_llms_search.value        = '';
		oblique_llms_results.innerHTML   = '';

		// Already cached — nothing to fetch.
		if ( this.oblique_llms_posts_cache[ oblique_post_type ] ) {
			oblique_llms_status.textContent = '✓';
			return;
		}

		// Fetch posts silently in background.
		oblique_llms_status.textContent = __( 'Loading posts…', 'oblique-llms-builder' );

		jQuery.post( obliqueLlmsVars.ajax_url, {
			action:    'oblique_llms_autogen_posts',
			nonce:     obliqueLlmsVars.nonce,
			post_type: oblique_post_type,
		}).done( ( oblique_res ) => {
			this.oblique_llms_posts_cache[ oblique_post_type ] =
				( oblique_res.success && oblique_res.data.length ) ? oblique_res.data : [];
			/* translators: %d: number of posts. */
			oblique_llms_status.textContent = '✓ ' + sprintf( _n( '%d post ready', '%d posts ready', this.oblique_llms_posts_cache[ oblique_post_type ].length, 'oblique-llms-builder' ), this.oblique_llms_posts_cache[ oblique_post_type ].length );
		}).fail( () => {
			this.oblique_llms_posts_cache[ oblique_post_type ] = [];
			oblique_llms_status.textContent = '';
		});
	},

	oblique_llms_search_exclusions( oblique_llms_query ) {
		const oblique_llms_type    = document.getElementById( 'oblique-autogen-exclude-type' ).value;
		const oblique_llms_results = document.getElementById( 'oblique-autogen-exclude-results' );

		if ( ! oblique_llms_type || ! oblique_llms_results ) return;

		if ( ! oblique_llms_query.trim() ) {
			oblique_llms_results.innerHTML = '';
			return;
		}

		const oblique_llms_posts = this.oblique_llms_posts_cache[ oblique_llms_type ] || [];
		const oblique_llms_q     = oblique_llms_query.toLowerCase();
		const oblique_llms_hits  = oblique_llms_posts.filter(
			( oblique_llms_p ) => oblique_llms_p.title.toLowerCase().indexOf( oblique_llms_q ) !== -1
		);

		if ( ! oblique_llms_hits.length ) {
			oblique_llms_results.innerHTML = '<p class="oblique-llms-autogen-placeholder">' + this.oblique_esc( __( 'No published posts found.', 'oblique-llms-builder' ) ) + '</p>';
			return;
		}

		oblique_llms_results.innerHTML = '';
		oblique_llms_hits.slice( 0, 30 ).forEach( ( oblique_llms_post ) => {
			const oblique_post_id     = parseInt( oblique_llms_post.id, 10 );
			const oblique_is_excluded = this.oblique_autogen_excluded.indexOf( oblique_post_id ) !== -1;
			oblique_llms_results.insertAdjacentHTML( 'beforeend',
				'<label class="oblique-llms-autogen-exclude-item">'
				+ '<input type="checkbox" value="' + oblique_post_id + '" data-title="' + this.oblique_esc( oblique_llms_post.title ) + '"' + ( oblique_is_excluded ? ' checked' : '' ) + ' />'
				+ '<span class="oblique-llms-autogen-exclude-item__title">' + this.oblique_esc( oblique_llms_post.title ) + '</span>'
				+ '<span class="oblique-llms-autogen-exclude-item__id">' + this.oblique_esc( sprintf( /* translators: %d: post ID. */ __( 'ID: %d', 'oblique-llms-builder' ), oblique_post_id ) ) + '</span>'
				+ '</label>'
			);
		});
	},

	oblique_update_excluded_summary() {
		const oblique_llms_panel  = document.getElementById( 'oblique-autogen-selected-items' );
		const oblique_llms_list   = document.getElementById( 'oblique-autogen-selected-list' );
		const oblique_llms_count  = document.getElementById( 'oblique-autogen-selected-count' );

		if ( ! this.oblique_autogen_excluded.length ) {
			if ( oblique_llms_panel ) oblique_llms_panel.style.display = 'none';
			if ( oblique_llms_list ) oblique_llms_list.innerHTML = '';
			return;
		}

		oblique_llms_panel.style.display = 'block';
		oblique_llms_count.textContent   = '(' + this.oblique_autogen_excluded.length + ')';
		oblique_llms_list.innerHTML      = '';

		this.oblique_autogen_excluded.forEach( ( oblique_llms_eid ) => {
			const oblique_llms_title = this.oblique_llms_excluded_titles[ oblique_llms_eid ] || ( 'ID: ' + oblique_llms_eid );
			oblique_llms_list.insertAdjacentHTML( 'beforeend',
				'<span class="oblique-llms-autogen-tag">'
				+ this.oblique_esc( oblique_llms_title )
				+ '<button type="button" class="oblique-llms-autogen-tag__remove" data-id="' + parseInt( oblique_llms_eid, 10 ) + '" title="' + this.oblique_esc( __( 'Remove', 'oblique-llms-builder' ) ) + '" aria-label="' + this.oblique_esc( __( 'Remove', 'oblique-llms-builder' ) ) + '">&times;</button>'
				+ '</span>'
			);
		});
	},

	oblique_run_autogen() {
		const oblique_post_types = [];
		document.querySelectorAll( '#oblique-autogen-post-types input:checked' ).forEach( ( el ) => {
			oblique_post_types.push( el.value );
		});

		const oblique_taxonomies = [];
		document.querySelectorAll( '#oblique-autogen-taxonomies input:checked' ).forEach( ( el ) => {
			oblique_taxonomies.push( el.value );
		});

		const oblique_include_archives = document.getElementById( 'oblique-autogen-archives' ).checked;
		const oblique_include_authors = document.getElementById( 'oblique-autogen-authors' ).checked;
		const oblique_mode = document.querySelector( 'input[name="oblique_autogen_mode"]:checked' ).value;

		if ( ! oblique_post_types.length && ! oblique_taxonomies.length && ! oblique_include_archives && ! oblique_include_authors && ! this.oblique_autogen_excluded.length ) {
			alert( __( 'Please select at least one content type.', 'oblique-llms-builder' ) );
			return;
		}

		const oblique_btn = document.getElementById( 'oblique-autogen-generate' );
		oblique_btn.disabled = true;
		oblique_btn.innerHTML = '<span class="dashicons dashicons-update spin"></span> ' + this.oblique_esc( __( 'Generating…', 'oblique-llms-builder' ) );

		// jQuery.post handles arrays oddly; use jQuery.ajax for proper array serialization.
		jQuery.ajax({
			url:  obliqueLlmsVars.ajax_url,
			type: 'POST',
			data: {
				action:           'oblique_llms_autogen_generate',
				nonce:            obliqueLlmsVars.nonce,
				post_types:       oblique_post_types,
				taxonomies:       oblique_taxonomies,
				include_archives: oblique_include_archives ? 1 : 0,
				include_authors:  oblique_include_authors ? 1 : 0,
				excluded_posts:   this.oblique_autogen_excluded,
			},
		}).done( ( oblique_res ) => {
			if ( oblique_res.success && oblique_res.data.length ) {
				if ( oblique_mode === 'replace' ) {
					this.oblique_sections = oblique_res.data;
				} else {
					// Sync in-memory array from DOM.
					this.oblique_sections = this.oblique_collect_data();

					// Build a set of titles that were just generated.
					const oblique_llms_new_titles = new Set(
						oblique_res.data.map( ( oblique_llms_s ) => oblique_llms_s.title.trim().toLowerCase() )
					);

					// Drop existing sections that are being replaced so excludes take effect.
					this.oblique_sections = this.oblique_sections.filter(
						( oblique_llms_s ) => ! oblique_llms_new_titles.has( oblique_llms_s.title.trim().toLowerCase() )
					);

					// Append the freshly generated sections (already correctly filtered by PHP).
					this.oblique_sections = this.oblique_sections.concat( oblique_res.data );
				}
				this.oblique_render_sections();
				this.oblique_render_preview();
				this.oblique_init_sortable();
				this.oblique_close_autogen();
			} else {
				alert( oblique_res.data || __( 'No content generated.', 'oblique-llms-builder' ) );
			}

			oblique_btn.disabled = false;
			oblique_btn.innerHTML = '<span class="dashicons dashicons-admin-generic"></span> ' + this.oblique_esc( __( 'Generate', 'oblique-llms-builder' ) );
		}).fail( () => {
			oblique_btn.disabled = false;
			oblique_btn.innerHTML = '<span class="dashicons dashicons-admin-generic"></span> ' + this.oblique_esc( __( 'Generate', 'oblique-llms-builder' ) );
		});
	},

	oblique_bind_autogen_events() {
		// Open modal.
		document.addEventListener( 'click', ( oblique_e ) => {
			if ( oblique_e.target.id === 'oblique-autogen-btn' || oblique_e.target.closest( '#oblique-autogen-btn' ) ) {
				oblique_e.preventDefault();
				this.oblique_open_autogen();
			}

			// Close modal.
			if ( oblique_e.target.id === 'oblique-autogen-close' || oblique_e.target.id === 'oblique-autogen-cancel' ) {
				this.oblique_close_autogen();
			}

			// Close on overlay click.
			if ( oblique_e.target.id === 'oblique-autogen-overlay' ) {
				this.oblique_close_autogen();
			}

			// Generate button.
			if ( oblique_e.target.id === 'oblique-autogen-generate' || oblique_e.target.closest( '#oblique-autogen-generate' ) ) {
				oblique_e.preventDefault();
				this.oblique_run_autogen();
			}

			// Remove tag from selected list.
			if ( oblique_e.target.closest( '.oblique-llms-autogen-tag__remove' ) ) {
				const oblique_llms_rem_id = parseInt( oblique_e.target.closest( '.oblique-llms-autogen-tag__remove' ).dataset.id, 10 );
				this.oblique_autogen_excluded = this.oblique_autogen_excluded.filter(
					( oblique_llms_eid ) => oblique_llms_eid !== oblique_llms_rem_id
				);
				delete this.oblique_llms_excluded_titles[ oblique_llms_rem_id ];
				// Uncheck in results list if visible.
				const oblique_llms_cb = document.querySelector( '#oblique-autogen-exclude-results input[value="' + oblique_llms_rem_id + '"]' );
				if ( oblique_llms_cb ) oblique_llms_cb.checked = false;
				this.oblique_update_excluded_summary();
			}
		});

		// Exclusion post type dropdown change.
		document.addEventListener( 'change', ( oblique_e ) => {
			if ( oblique_e.target.id === 'oblique-autogen-exclude-type' ) {
				this.oblique_load_exclusion_posts( oblique_e.target.value );
			}

		// Exclusion checkbox toggle.
			if ( oblique_e.target.closest( '.oblique-llms-autogen-exclude-item' ) && oblique_e.target.type === 'checkbox' ) {
				const oblique_llms_toggle_id    = parseInt( oblique_e.target.value, 10 );
				const oblique_llms_toggle_title = oblique_e.target.dataset.title || ( 'ID: ' + oblique_llms_toggle_id );
				if ( oblique_e.target.checked ) {
					if ( this.oblique_autogen_excluded.indexOf( oblique_llms_toggle_id ) === -1 ) {
						this.oblique_autogen_excluded.push( oblique_llms_toggle_id );
						this.oblique_llms_excluded_titles[ oblique_llms_toggle_id ] = oblique_llms_toggle_title;
					}
				} else {
					this.oblique_autogen_excluded = this.oblique_autogen_excluded.filter(
						( oblique_llms_eid ) => oblique_llms_eid !== oblique_llms_toggle_id
					);
					delete this.oblique_llms_excluded_titles[ oblique_llms_toggle_id ];
				}
				this.oblique_update_excluded_summary();
			}

		});

		// Exclusion search filter.
		document.addEventListener( 'input', ( oblique_e ) => {
			if ( oblique_e.target.id === 'oblique-autogen-exclude-search' ) {
				this.oblique_llms_search_exclusions( oblique_e.target.value );
			}
		});
	},
};

document.addEventListener( 'DOMContentLoaded', () => {
	ObliqueLlmsBuilder.oblique_init();
	ObliqueLlmsBuilder.oblique_bind_autogen_events();
});

}() );
