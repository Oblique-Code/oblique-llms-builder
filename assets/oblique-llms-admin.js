/* oblique-llms-admin.js — Drag-and-drop builder for llms.txt */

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
			.map( p => '<option value="' + p + '"' + ( oblique_section.priority === p ? ' selected' : '' ) + '>' + p.charAt(0).toUpperCase() + p.slice(1) + '</option>' )
			.join('');

		const oblique_items_html = ( oblique_section.items || [] )
			.map( ( oblique_item, oblique_i ) => this.oblique_item_html( oblique_item, oblique_index, oblique_i ) )
			.join('');

		return '<div class="oblique-section" data-index="' + oblique_index + '" data-id="' + ( oblique_section.id || '' ) + '">'
			+ '<div class="oblique-section-header">'
			+ '<span class="oblique-drag-handle dashicons dashicons-menu"></span>'
			+ '<input type="text" class="oblique-section-title" value="' + this.oblique_esc( oblique_section.title ) + '" placeholder="Section Title" />'
			+ '<select class="oblique-section-priority">' + oblique_priority_options + '</select>'
			+ '<button class="oblique-btn-remove-section button-link-delete" title="Remove section">&times;</button>'
			+ '</div>'
			+ '<div class="oblique-items" data-section="' + oblique_index + '">'
			+ oblique_items_html
			+ '</div>'
			+ '<button class="oblique-btn-add-item button button-small">+ Add URL</button>'
			+ '</div>';
	},

	oblique_item_html( oblique_item, oblique_si, oblique_ii ) {
		return '<div class="oblique-item" data-section="' + oblique_si + '" data-item="' + oblique_ii + '">'
			+ '<span class="oblique-drag-handle dashicons dashicons-menu"></span>'
			+ '<input type="url"  class="oblique-item-url"     value="' + this.oblique_esc( oblique_item.url ) + '"     placeholder="https://example.com/page" />'
			+ '<input type="text" class="oblique-item-label"   value="' + this.oblique_esc( oblique_item.label ) + '"   placeholder="Page Label" />'
			+ '<input type="text" class="oblique-item-summary" value="' + this.oblique_esc( oblique_item.summary ) + '" placeholder="Short AI summary (optional)" />'
			+ '<button class="oblique-btn-remove-item button-link-delete" title="Remove">&times;</button>'
			+ '</div>';
	},

	oblique_esc( oblique_str ) {
		const oblique_div = document.createElement( 'div' );
		oblique_div.appendChild( document.createTextNode( oblique_str || '' ) );
		return oblique_div.innerHTML;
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
		let oblique_md = '# ' + oblique_title + '\n';

		if ( oblique_desc ) {
			oblique_md += '> ' + oblique_desc + '\n';
		}
		oblique_md += '\n';

		const oblique_priority_order = { high: 0, medium: 1, low: 2 };
		const oblique_sorted = [ ...oblique_data ].sort(
			( a, b ) => ( oblique_priority_order[ a.priority ] || 1 ) - ( oblique_priority_order[ b.priority ] || 1 )
		);

		oblique_sorted.forEach( ( oblique_section ) => {
			if ( ! oblique_section.title.trim() ) return;
			oblique_md += '## ' + oblique_section.title + '\n';
			oblique_section.items.forEach( ( oblique_item ) => {
				if ( ! oblique_item.url && ! oblique_item.label ) return;
				oblique_md += oblique_item.summary
					? '- [' + oblique_item.label + '](' + oblique_item.url + '): ' + oblique_item.summary + '\n'
					: '- [' + oblique_item.label + '](' + oblique_item.url + ')\n';
			});
			oblique_md += '\n';
		});

		const oblique_preview = document.getElementById( 'oblique-preview' );
		if ( oblique_preview ) {
			oblique_preview.textContent = oblique_md;
		}
	},

	oblique_save() {
		const oblique_data = this.oblique_collect_data();
		const oblique_btn  = document.getElementById( 'oblique-save-btn' );

		oblique_btn.disabled = true;
		oblique_btn.innerHTML = '<span class="dashicons dashicons-update spin"></span> ' + ( obliqueLlmsVars.i18n.saving || 'Saving…' );

		jQuery.post( obliqueLlmsVars.ajax_url, {
			action:     'oblique_llms_save_sections',
			nonce:      obliqueLlmsVars.nonce,
			sections:   JSON.stringify( oblique_data ),
			site_title: document.getElementById( 'oblique-site-title' ).value,
			site_desc:  document.getElementById( 'oblique-site-desc' ).value,
		}).done( () => {
			oblique_btn.innerHTML = '<span class="dashicons dashicons-yes-alt"></span> ' + ( obliqueLlmsVars.i18n.saved || 'Saved' );
			setTimeout( () => {
				oblique_btn.disabled = false;
				oblique_btn.innerHTML = '<span class="dashicons dashicons-saved"></span> Save llms.txt';
			}, 2000 );
		}).fail( () => {
			oblique_btn.disabled = false;
			oblique_btn.innerHTML = '<span class="dashicons dashicons-saved"></span> Save llms.txt';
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
			alert( 'Please enter a valid URL.' );
			oblique_url_input.focus();
			return;
		}

		// Validate: scheme must be http or https.
		if ( oblique_parsed_url.protocol !== 'http:' && oblique_parsed_url.protocol !== 'https:' ) {
			alert( 'Only http and https URLs are allowed.' );
			oblique_url_input.focus();
			return;
		}

		// Validate: domain must match site domain.
		const oblique_site_host = new URL( obliqueLlmsVars.llms_url ).hostname.toLowerCase();
		if ( oblique_parsed_url.hostname.toLowerCase() !== oblique_site_host ) {
			alert( 'Sitemap URL must be on your own domain (' + oblique_site_host + ').' );
			oblique_url_input.focus();
			return;
		}

		// Validate: must end with .xml.
		if ( ! /\.xml$/i.test( oblique_parsed_url.pathname ) ) {
			alert( 'Only .xml sitemap files are accepted.' );
			oblique_url_input.focus();
			return;
		}

		oblique_btn.disabled = true;
		oblique_btn.innerHTML = '<span class="dashicons dashicons-update spin"></span> ' + ( obliqueLlmsVars.i18n.importing || 'Importing…' );

		jQuery.post( obliqueLlmsVars.ajax_url, {
			action:      'oblique_llms_import_sitemap',
			nonce:       obliqueLlmsVars.nonce,
			sitemap_url: oblique_sitemap_url,
		}).done( ( oblique_res ) => {
			if ( oblique_res.success && oblique_res.data.length ) {
				// Derive section title from the sitemap filename.
				const oblique_url_parts = oblique_sitemap_url.split( '/' );
				const oblique_filename = oblique_url_parts[ oblique_url_parts.length - 1 ] || 'sitemap.xml';
				const oblique_section_title = 'Imported: ' + oblique_filename.replace( /\.xml$/i, '' ).replace( /[-_]/g, ' ' );

				this.oblique_sections.push({
					id:       'section_imported_' + Date.now(),
					title:    oblique_section_title,
					priority: 'medium',
					items:    oblique_res.data,
				});
				this.oblique_render_sections();
				this.oblique_render_preview();
				this.oblique_init_sortable();
			} else if ( ! oblique_res.success ) {
				alert( oblique_res.data || 'Import failed.' );
			}
			oblique_btn.disabled = false;
			oblique_btn.innerHTML = '<span class="dashicons dashicons-download"></span> Import';
		}).fail( () => {
			oblique_btn.disabled = false;
			oblique_btn.innerHTML = '<span class="dashicons dashicons-download"></span> Import';
		});
	},

	oblique_init_sortable() {
		const oblique_container = document.getElementById( 'oblique-sections' );
		if ( ! oblique_container ) return;

		// Section-level drag-drop.
		Sortable.create( oblique_container, {
			handle:    '.oblique-section > .oblique-section-header > .oblique-drag-handle',
			animation: 200,
			ghostClass: 'oblique-ghost',
			onEnd: () => this.oblique_render_preview(),
		});

		// Item-level drag-drop per section.
		document.querySelectorAll( '.oblique-items' ).forEach( ( oblique_el ) => {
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
					id: 'section_' + Date.now(), title: 'New Section', priority: 'medium', items: [],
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
				if ( confirm( obliqueLlmsVars.i18n.confirmReset || 'Reset all sections?' ) ) {
					jQuery.post( obliqueLlmsVars.ajax_url, {
						action: 'oblique_llms_reset_sections',
						nonce:  obliqueLlmsVars.nonce,
					}).done( () => location.reload() );
				}
			}
		});

		// Live preview on input change.
		document.addEventListener( 'input', () => this.oblique_render_preview() );
	},
};

document.addEventListener( 'DOMContentLoaded', () => ObliqueLlmsBuilder.oblique_init() );
