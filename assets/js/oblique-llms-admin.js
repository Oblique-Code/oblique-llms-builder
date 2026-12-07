/* oblique-llms-admin.js — the llms.txt builder screen. */

( function () {
'use strict';

const { __, _n, sprintf } = wp.i18n;
const vars = window.obliqueLlmsVars || {};
const $ = ( selector, root ) => ( root || document ).querySelector( selector );
const $$ = ( selector, root ) => Array.from( ( root || document ).querySelectorAll( selector ) );

// Escape for HTML text and attribute values.
const esc = ( value ) => String( value == null ? '' : value ).replace( /[&<>"']/g, ( c ) => ( {
	'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
}[ c ] ) );

let uid = 0;
const nextId = ( prefix ) => prefix + '_' + Date.now().toString( 36 ) + '_' + ( ++uid );

const PRIORITIES = [
	[ 'high', __( 'High', 'oblique-llms-builder' ) ],
	[ 'medium', __( 'Medium', 'oblique-llms-builder' ) ],
	[ 'low', __( 'Low', 'oblique-llms-builder' ) ],
];

const Builder = {

	dirty: false,
	saving: false,
	// Saved links the served file leaves out: the page is private, protected,
	// unpublished, noindex or hidden. Reported by the server on load and on save.
	hidden: new Set( vars.hidden || [] ),

	isHidden( url ) {
		return this.hidden.has( String( url || '' ).trim() );
	},

	init() {
		this.renderSections( vars.sections || [] );
		this.bindEvents();
		this.bindDialog();
		this.refresh();
		this.setDirty( false );
	},

	/* ── Rendering ─────────────────────────────────────────── */

	renderSections( sections ) {
		const container = $( '#oblique-sections' );
		container.innerHTML = sections.map( ( section ) => this.sectionHtml( section ) ).join( '' );
		this.initSortable();
	},

	sectionHtml( section ) {
		const id = section.id || nextId( 'section' );
		const priority = PRIORITIES.some( ( [ key ] ) => key === section.priority ) ? section.priority : 'medium';
		const radios = PRIORITIES.map( ( [ key, label ] ) =>
			'<label class="oblique-llms-priority__option oblique-llms-priority--' + key + '">'
			+ '<input type="radio" name="oblique-priority-' + esc( id ) + '" value="' + key + '"' + ( key === priority ? ' checked' : '' ) + ' />'
			+ '<span>' + esc( label ) + '</span></label>'
		).join( '' );
		const items = ( section.items || [] ).map( ( item ) => this.itemHtml( item ) ).join( '' );

		return '<div class="oblique-llms-section" data-id="' + esc( id ) + '">'
			+ '<div class="oblique-llms-section__head">'
			+ '<button type="button" class="oblique-llms-handle oblique-llms-handle--section" aria-label="' + esc( __( 'Reorder section. Use the arrow keys to move it.', 'oblique-llms-builder' ) ) + '"><span class="dashicons dashicons-move" aria-hidden="true"></span></button>'
			+ '<input type="text" class="oblique-llms-section__title" value="' + esc( section.title ) + '" placeholder="' + esc( __( 'Section name', 'oblique-llms-builder' ) ) + '" aria-label="' + esc( __( 'Section name', 'oblique-llms-builder' ) ) + '" />'
			+ '<div class="oblique-llms-priority" role="radiogroup" aria-label="' + esc( __( 'Priority', 'oblique-llms-builder' ) ) + '">' + radios + '</div>'
			+ '<button type="button" class="oblique-llms-icon-button oblique-llms-section__toggle" aria-expanded="true" aria-label="' + esc( __( 'Collapse section', 'oblique-llms-builder' ) ) + '"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>'
			+ '<button type="button" class="oblique-llms-icon-button oblique-llms-section__remove" aria-label="' + esc( __( 'Remove section', 'oblique-llms-builder' ) ) + '"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button>'
			+ '</div>'
			+ '<p class="oblique-llms-section__summary" hidden></p>'
			+ '<div class="oblique-llms-section__body">'
			+ '<div class="oblique-llms-items">' + items + '</div>'
			+ '<button type="button" class="oblique-llms-add-item"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>' + esc( __( 'Add link', 'oblique-llms-builder' ) ) + '</button>'
			+ '</div>'
			+ '</div>';
	},

	itemHtml( item ) {
		const id = item.id || nextId( 'item' );
		return '<div class="oblique-llms-item" data-id="' + esc( id ) + '">'
			+ '<button type="button" class="oblique-llms-handle oblique-llms-handle--item" aria-label="' + esc( __( 'Reorder link. Use the arrow keys to move it.', 'oblique-llms-builder' ) ) + '"><span class="dashicons dashicons-menu" aria-hidden="true"></span></button>'
			+ '<div class="oblique-llms-item__fields">'
			+ '<input type="text" class="oblique-llms-item__label" value="' + esc( item.label ) + '" placeholder="' + esc( __( 'Link text, e.g. Pricing', 'oblique-llms-builder' ) ) + '" aria-label="' + esc( __( 'Link text', 'oblique-llms-builder' ) ) + '" />'
			+ '<input type="url" class="oblique-llms-item__url" value="' + esc( item.url ) + '" placeholder="https://" aria-label="' + esc( __( 'URL', 'oblique-llms-builder' ) ) + '" spellcheck="false" />'
			+ '<input type="text" class="oblique-llms-item__summary" value="' + esc( item.summary ) + '" placeholder="' + esc( __( 'What this page is about (optional)', 'oblique-llms-builder' ) ) + '" aria-label="' + esc( __( 'Description (optional)', 'oblique-llms-builder' ) ) + '" />'
			+ '<p class="oblique-llms-item__hidden" hidden><span class="dashicons dashicons-hidden" aria-hidden="true"></span>' + esc( __( 'Not public: this page is private, password-protected, unpublished or set to noindex, so it is left out of llms.txt.', 'oblique-llms-builder' ) ) + '</p>'
			+ '</div>'
			+ '<button type="button" class="oblique-llms-icon-button oblique-llms-item__remove" aria-label="' + esc( __( 'Remove link', 'oblique-llms-builder' ) ) + '"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>'
			+ '</div>';
	},

	/* ── Reading the screen ────────────────────────────────── */

	collect() {
		return $$( '#oblique-sections > .oblique-llms-section' ).map( ( sectionEl ) => ( {
			id:       sectionEl.dataset.id,
			title:    $( '.oblique-llms-section__title', sectionEl ).value,
			priority: ( $( '.oblique-llms-priority input:checked', sectionEl ) || {} ).value || 'medium',
			items:    $$( '.oblique-llms-item', sectionEl ).map( ( itemEl ) => ( {
				id:      itemEl.dataset.id,
				url:     $( '.oblique-llms-item__url', itemEl ).value,
				label:   $( '.oblique-llms-item__label', itemEl ).value,
				summary: $( '.oblique-llms-item__summary', itemEl ).value,
			} ) ),
		} ) );
	},

	/** Markdown exactly as Oblique_Llms_Generator builds it. */
	markdown( sections ) {
		const decoder = document.createElement( 'textarea' );
		const decode = ( t ) => {
			decoder.innerHTML = t;
			return decoder.value;
		};
		const line = ( t ) => decode( String( t || '' ).replace( /<[^>]*>/g, '' ) ).replace( /\s+/g, ' ' ).trim();
		const linkText = ( t ) => line( t ).replace( /\[/g, '\\[' ).replace( /\]/g, '\\]' );
		const linkUrl = ( u ) => String( u || '' ).trim().replace( / /g, '%20' ).replace( /\(/g, '%28' ).replace( /\)/g, '%29' );
		const desc = $( '#oblique-site-desc' ).value;
		let md = '# ' + line( $( '#oblique-site-title' ).value ) + '\n';

		if ( desc ) {
			desc.trim().split( /\r?\n/ ).forEach( ( row ) => {
				md += ( '> ' + row.trim() ).trimEnd() + '\n';
			} );
		}
		md += '\n';

		const order = { high: 0, medium: 1, low: 2 };
		[ ...sections ].sort( ( a, b ) => ( order[ a.priority ] ?? 1 ) - ( order[ b.priority ] ?? 1 ) ).forEach( ( section ) => {
			if ( ! line( section.title ) ) return;
			md += '## ' + line( section.title ) + '\n';
			section.items.forEach( ( item ) => {
				if ( ! String( item.url || '' ).trim() || this.isHidden( item.url ) ) return;
				const summary = line( item.summary );
				md += '- [' + linkText( item.label || item.url ) + '](' + linkUrl( item.url ) + ')' + ( summary ? ': ' + summary : '' ) + '\n';
			} );
			md += '\n';
		} );
		return md;
	},

	/** Update everything derived from the sections: preview, counts, empty state, summaries. */
	refresh() {
		const sections = this.collect();
		$( '#oblique-preview' ).textContent = this.markdown( sections );

		const links = sections.reduce( ( total, section ) => total + section.items.filter( ( item ) => item.url.trim() && ! this.isHidden( item.url ) ).length, 0 );

		// Mark links the served file leaves out.
		$$( '.oblique-llms-item' ).forEach( ( itemEl ) => {
			const hidden = this.isHidden( $( '.oblique-llms-item__url', itemEl ).value );
			itemEl.classList.toggle( 'is-hidden', hidden );
			$( '.oblique-llms-item__hidden', itemEl ).hidden = ! hidden;
		} );
		/* translators: 1: number of sections, 2: number of links. */
		$( '#oblique-preview-stats' ).textContent = sprintf( __( '%1$s · %2$s', 'oblique-llms-builder' ),
			/* translators: %d: number of sections. */
			sprintf( _n( '%d section', '%d sections', sections.length, 'oblique-llms-builder' ), sections.length ),
			/* translators: %d: number of links. */
			sprintf( _n( '%d link', '%d links', links, 'oblique-llms-builder' ), links ) );
		$( '#oblique-sections-count' ).textContent = sections.length ? String( sections.length ) : '';

		const empty = ! sections.length;
		$( '#oblique-empty' ).hidden = ! empty;
		$( '#oblique-add-section' ).hidden = empty;

		$$( '#oblique-sections > .oblique-llms-section' ).forEach( ( sectionEl ) => {
			const count = $$( '.oblique-llms-item', sectionEl ).length;
			/* translators: %d: number of links. */
			$( '.oblique-llms-section__summary', sectionEl ).textContent = sprintf( _n( '%d link', '%d links', count, 'oblique-llms-builder' ), count );
		} );
	},

	/* ── Saving ────────────────────────────────────────────── */

	setDirty( dirty ) {
		this.dirty = dirty;
		const status = $( '#oblique-save-status' );
		status.textContent = dirty ? __( 'Unsaved changes', 'oblique-llms-builder' ) : '';
		status.classList.toggle( 'is-dirty', dirty );
		$( '#oblique-save-btn' ).classList.toggle( 'is-dirty', dirty );
	},

	changed() {
		this.refresh();
		this.setDirty( true );
	},

	setSaveLabel( text, icon ) {
		const btn = $( '#oblique-save-btn' );
		$( '.oblique-llms-save-label', btn ).textContent = text;
		$( '.dashicons', btn ).className = 'dashicons dashicons-' + icon + ( icon === 'update' ? ' oblique-llms-spin' : '' );
	},

	save() {
		if ( this.saving ) return;
		const invalid = $$( '.oblique-llms-item__url' ).find( ( input ) => ! this.validateUrl( input ) );
		if ( invalid ) {
			invalid.focus();
			this.notice( 'error', __( 'One of the links has a URL that isn’t valid. Fix it, then save.', 'oblique-llms-builder' ) );
			return;
		}

		this.saving = true;
		const btn = $( '#oblique-save-btn' );
		btn.disabled = true;
		this.setSaveLabel( __( 'Saving…', 'oblique-llms-builder' ), 'update' );

		jQuery.post( vars.ajax_url, {
			action:       'oblique_llms_save_sections',
			nonce:        vars.nonce,
			sections:     JSON.stringify( this.collect() ),
			site_title:   $( '#oblique-site-title' ).value,
			site_desc:    $( '#oblique-site-desc' ).value,
			full_enabled: $( '#oblique-full-enabled' ).checked ? '1' : '0',
		} ).done( ( res ) => {
			if ( res && res.success ) {
				if ( res.data && Array.isArray( res.data.hidden ) ) {
					this.hidden = new Set( res.data.hidden );
					this.refresh();
					if ( this.hidden.size ) {
						/* translators: %d: number of links left out. */
						this.notice( 'warning', sprintf( _n( '%d saved link points to a page that is not public, so it is left out of llms.txt.', '%d saved links point to pages that are not public, so they are left out of llms.txt.', this.hidden.size, 'oblique-llms-builder' ), this.hidden.size ) );
					}
				}
				this.setDirty( false );
				$( '#oblique-save-status' ).textContent = __( 'All changes saved', 'oblique-llms-builder' );
				this.setSaveLabel( __( 'Saved', 'oblique-llms-builder' ), 'yes' );
			} else {
				this.notice( 'error', ( res && res.data ) || __( 'Could not save. Please try again.', 'oblique-llms-builder' ) );
				this.setSaveLabel( __( 'Save changes', 'oblique-llms-builder' ), 'saved' );
			}
		} ).fail( () => {
			this.notice( 'error', __( 'Could not save: the connection to your site failed. Your changes are still here; try again.', 'oblique-llms-builder' ) );
			this.setSaveLabel( __( 'Save changes', 'oblique-llms-builder' ), 'saved' );
		} ).always( () => {
			this.saving = false;
			btn.disabled = false;
			setTimeout( () => {
				if ( ! this.saving ) this.setSaveLabel( __( 'Save changes', 'oblique-llms-builder' ), 'saved' );
			}, 2000 );
		} );
	},

	validateUrl( input ) {
		const value = input.value.trim();
		let ok = true;
		if ( value ) {
			try {
				ok = /^https?:$/.test( new URL( value ).protocol );
			} catch ( e ) {
				ok = false;
			}
		}
		input.classList.toggle( 'is-invalid', ! ok );
		input.setAttribute( 'aria-invalid', ok ? 'false' : 'true' );
		return ok;
	},

	/* ── Notices ───────────────────────────────────────────── */

	/** A WordPress-style inline notice; `action` adds a button such as Undo. */
	notice( type, message, action ) {
		const area = $( '#oblique-notices' );
		const el = document.createElement( 'div' );
		el.className = 'notice notice-' + type + ' inline oblique-llms-notice';
		el.innerHTML = '<p>' + esc( message ) + '</p>'
			+ ( action ? '<button type="button" class="button button-small oblique-llms-notice__action">' + esc( action.label ) + '</button>' : '' )
			+ '<button type="button" class="oblique-llms-notice__dismiss" aria-label="' + esc( __( 'Dismiss this notice', 'oblique-llms-builder' ) ) + '"><span class="dashicons dashicons-dismiss" aria-hidden="true"></span></button>';
		area.prepend( el );

		const remove = () => el.remove();
		$( '.oblique-llms-notice__dismiss', el ).addEventListener( 'click', remove );
		if ( action ) {
			$( '.oblique-llms-notice__action', el ).addEventListener( 'click', () => {
				action.run();
				remove();
			} );
		}
		if ( type !== 'error' ) setTimeout( remove, action ? 12000 : 8000 );
	},

	/* ── Sections and links ────────────────────────────────── */

	addSection() {
		$( '#oblique-sections' ).insertAdjacentHTML( 'beforeend', this.sectionHtml( { title: '', priority: 'medium', items: [ {} ] } ) );
		this.initSortable();
		this.changed();
		$( '#oblique-sections > .oblique-llms-section:last-child .oblique-llms-section__title' ).focus();
	},

	removeSection( sectionEl ) {
		const next = sectionEl.nextElementSibling;
		const title = $( '.oblique-llms-section__title', sectionEl ).value.trim() || __( 'Untitled section', 'oblique-llms-builder' );
		sectionEl.remove();
		this.changed();
		/* translators: %s: section name. */
		this.notice( 'info', sprintf( __( 'Removed “%s”.', 'oblique-llms-builder' ), title ), {
			label: __( 'Undo', 'oblique-llms-builder' ),
			run: () => {
				const container = $( '#oblique-sections' );
				container.insertBefore( sectionEl, next && next.parentNode === container ? next : null );
				this.initSortable();
				this.changed();
				$( '.oblique-llms-section__title', sectionEl ).focus();
			},
		} );
		const focusTarget = next || $( '#oblique-sections > .oblique-llms-section:last-child' );
		( focusTarget ? $( '.oblique-llms-section__title', focusTarget ) : $( '#oblique-autogen-btn' ) ).focus();
	},

	toggleSection( sectionEl ) {
		const collapsed = ! sectionEl.classList.contains( 'is-collapsed' );
		sectionEl.classList.toggle( 'is-collapsed', collapsed );
		$( '.oblique-llms-section__body', sectionEl ).hidden = collapsed;
		$( '.oblique-llms-section__summary', sectionEl ).hidden = ! collapsed;
		const toggle = $( '.oblique-llms-section__toggle', sectionEl );
		toggle.setAttribute( 'aria-expanded', String( ! collapsed ) );
		toggle.setAttribute( 'aria-label', collapsed ? __( 'Expand section', 'oblique-llms-builder' ) : __( 'Collapse section', 'oblique-llms-builder' ) );
		$( '.dashicons', toggle ).className = 'dashicons dashicons-arrow-' + ( collapsed ? 'down' : 'up' ) + '-alt2';
	},

	addItem( sectionEl ) {
		const items = $( '.oblique-llms-items', sectionEl );
		items.insertAdjacentHTML( 'beforeend', this.itemHtml( {} ) );
		this.changed();
		$( '.oblique-llms-item:last-child .oblique-llms-item__label', items ).focus();
	},

	removeItem( itemEl ) {
		const focusTarget = itemEl.nextElementSibling || itemEl.previousElementSibling;
		const sectionEl = itemEl.closest( '.oblique-llms-section' );
		itemEl.remove();
		this.changed();
		( focusTarget ? $( '.oblique-llms-item__label', focusTarget ) : $( '.oblique-llms-add-item', sectionEl ) ).focus();
	},

	/** Keyboard reordering from a focused drag handle. */
	moveWithKeys( handle, key ) {
		const el = handle.closest( handle.classList.contains( 'oblique-llms-handle--section' ) ? '.oblique-llms-section' : '.oblique-llms-item' );
		const sibling = key === 'ArrowUp' ? el.previousElementSibling : el.nextElementSibling;
		if ( ! sibling ) return;
		el.parentNode.insertBefore( el, key === 'ArrowUp' ? sibling : sibling.nextElementSibling );
		handle.focus();
		this.changed();
		const position = Array.prototype.indexOf.call( el.parentNode.children, el ) + 1;
		/* translators: 1: new position, 2: total number. */
		$( '#oblique-save-status' ).textContent = sprintf( __( 'Moved to position %1$d of %2$d', 'oblique-llms-builder' ), position, el.parentNode.children.length );
	},

	initSortable() {
		if ( typeof Sortable === 'undefined' ) return;
		const container = $( '#oblique-sections' );
		if ( ! Sortable.get( container ) ) {
			Sortable.create( container, {
				handle: '.oblique-llms-handle--section',
				animation: 180,
				ghostClass: 'oblique-llms-ghost',
				onEnd: () => this.changed(),
			} );
		}
		$$( '.oblique-llms-items' ).forEach( ( list ) => {
			if ( Sortable.get( list ) ) return;
			Sortable.create( list, {
				handle: '.oblique-llms-handle--item',
				animation: 180,
				group: 'oblique-llms-items',
				ghostClass: 'oblique-llms-ghost',
				onEnd: () => this.changed(),
			} );
		} );
	},

	/** Add new sections, skipping links that are already listed. */
	merge( current, incoming ) {
		const norm = ( url ) => String( url || '' ).replace( /\/$/, '' ).toLowerCase();
		const seen = new Set();
		current.forEach( ( section ) => section.items.forEach( ( item ) => item.url && seen.add( norm( item.url ) ) ) );
		incoming.forEach( ( section ) => {
			const fresh = ( section.items || [] ).filter( ( item ) => {
				if ( ! item.url ) return true;
				if ( seen.has( norm( item.url ) ) ) return false;
				seen.add( norm( item.url ) );
				return true;
			} );
			const target = current.find( ( s ) => s.title.trim().toLowerCase() === section.title.trim().toLowerCase() );
			if ( target ) target.items = target.items.concat( fresh );
			else if ( fresh.length || ! ( section.items || [] ).length ) current.push( Object.assign( {}, section, { items: fresh } ) );
		} );
		return current;
	},

	/* ── Sitemap import ────────────────────────────────────── */

	toggleImport( open ) {
		const panel = $( '#oblique-import-panel' );
		const show = open === undefined ? panel.hidden : open;
		panel.hidden = ! show;
		$( '#oblique-import-toggle' ).setAttribute( 'aria-expanded', String( show ) );
		if ( show ) $( '#oblique-sitemap-url' ).focus();
	},

	importSitemap() {
		const input = $( '#oblique-sitemap-url' );
		const url = input.value.trim();
		const fail = ( message ) => {
			this.notice( 'error', message );
			input.focus();
		};

		let parsed;
		try {
			parsed = new URL( url );
		} catch ( e ) {
			return fail( __( 'Enter a full sitemap URL, starting with https://.', 'oblique-llms-builder' ) );
		}
		const host = new URL( vars.llms_url ).hostname.toLowerCase();
		/* translators: %s: the site's domain name. */
		if ( parsed.hostname.toLowerCase() !== host ) return fail( sprintf( __( 'The sitemap must be on this site (%s).', 'oblique-llms-builder' ), host ) );
		if ( ! /\.xml$/i.test( parsed.pathname ) ) return fail( __( 'That doesn’t look like a sitemap. Sitemap URLs end in .xml.', 'oblique-llms-builder' ) );

		const btn = $( '#oblique-import-btn' );
		btn.disabled = true;
		btn.textContent = __( 'Importing…', 'oblique-llms-builder' );

		jQuery.post( vars.ajax_url, {
			action:      'oblique_llms_import_sitemap',
			nonce:       vars.nonce,
			sitemap_url: url,
		} ).done( ( res ) => {
			if ( res.success && res.data.length ) {
				const file = parsed.pathname.split( '/' ).pop().replace( /\.xml$/i, '' ).replace( /[-_]/g, ' ' );
				/* translators: %s: sitemap file name without the .xml extension. */
				const title = sprintf( __( 'Imported: %s', 'oblique-llms-builder' ), file || 'sitemap' );
				const before = this.collect();
				const total = before.reduce( ( n, s ) => n + s.items.length, 0 );
				const merged = this.merge( before, [ { id: nextId( 'section' ), title, priority: 'medium', items: res.data } ] );
				const added = merged.reduce( ( n, s ) => n + s.items.length, 0 ) - total;
				this.renderSections( merged );
				this.changed();
				this.toggleImport( false );
				/* translators: %d: number of links added. */
				const addedText = sprintf( _n( 'Added %d link from the sitemap. Review it, then save.', 'Added %d links from the sitemap. Review them, then save.', added, 'oblique-llms-builder' ), added );
				this.notice( 'success', added ? addedText : __( 'Every link in that sitemap is already listed.', 'oblique-llms-builder' ) );
			} else if ( res.success ) {
				this.notice( 'warning', __( 'That sitemap has no links.', 'oblique-llms-builder' ) );
			} else {
				this.notice( 'error', res.data || __( 'Import failed.', 'oblique-llms-builder' ) );
			}
		} ).fail( () => {
			this.notice( 'error', __( 'Import failed: the connection to your site failed.', 'oblique-llms-builder' ) );
		} ).always( () => {
			btn.disabled = false;
			btn.textContent = __( 'Import', 'oblique-llms-builder' );
		} );
	},

	/* ── Reset and copy ────────────────────────────────────── */

	reset() {
		// eslint-disable-next-line no-alert
		if ( ! window.confirm( __( 'Remove every section and link? This can’t be undone.', 'oblique-llms-builder' ) ) ) return;
		jQuery.post( vars.ajax_url, { action: 'oblique_llms_reset_sections', nonce: vars.nonce } ).done( ( res ) => {
			if ( ! res || ! res.success ) {
				this.notice( 'error', ( res && res.data ) || __( 'Could not remove the sections.', 'oblique-llms-builder' ) );
				return;
			}
			this.renderSections( [] );
			this.refresh();
			this.setDirty( false );
			this.notice( 'success', __( 'All sections removed.', 'oblique-llms-builder' ) );
			$( '#oblique-autogen-btn' ).focus();
		} ).fail( () => this.notice( 'error', __( 'Could not remove the sections: the connection to your site failed.', 'oblique-llms-builder' ) ) );
	},

	copy() {
		const label = $( '.oblique-llms-copy-label' );
		const text = $( '#oblique-preview' ).textContent;
		const done = () => {
			label.textContent = __( 'Copied', 'oblique-llms-builder' );
			setTimeout( () => {
				label.textContent = __( 'Copy', 'oblique-llms-builder' );
			}, 1600 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done, () => this.notice( 'error', __( 'Could not copy. Select the preview and copy it instead.', 'oblique-llms-builder' ) ) );
		} else {
			const area = document.createElement( 'textarea' );
			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();
			try {
				document.execCommand( 'copy' );
				done();
			} catch ( e ) {
				this.notice( 'error', __( 'Could not copy. Select the preview and copy it instead.', 'oblique-llms-builder' ) );
			}
			area.remove();
		}
	},

	/* ── Events ────────────────────────────────────────────── */

	bindEvents() {
		const wrap = $( '.oblique-llms-wrap' );

		wrap.addEventListener( 'click', ( e ) => {
			const t = e.target;
			const on = ( selector ) => t.closest( selector );

			if ( on( '#oblique-save-btn' ) ) this.save();
			else if ( on( '#oblique-add-section' ) || on( '[data-oblique-action="add-section"]' ) ) this.addSection();
			else if ( on( '#oblique-import-toggle' ) ) this.toggleImport();
			else if ( on( '[data-oblique-action="import"]' ) ) this.toggleImport( true );
			else if ( on( '#oblique-import-btn' ) ) this.importSitemap();
			else if ( on( '#oblique-reset-btn' ) ) this.reset();
			else if ( on( '#oblique-copy-btn' ) ) this.copy();
			else if ( on( '#oblique-autogen-btn' ) || on( '[data-oblique-action="autogen"]' ) ) this.openDialog();
			else if ( on( '.oblique-llms-section__remove' ) ) this.removeSection( t.closest( '.oblique-llms-section' ) );
			else if ( on( '.oblique-llms-section__toggle' ) ) this.toggleSection( t.closest( '.oblique-llms-section' ) );
			else if ( on( '.oblique-llms-add-item' ) ) this.addItem( t.closest( '.oblique-llms-section' ) );
			else if ( on( '.oblique-llms-item__remove' ) ) this.removeItem( t.closest( '.oblique-llms-item' ) );
		} );

		// Typing anywhere in the builder (not the dialog) updates the preview.
		const edited = ( e ) => {
			if ( e.target.closest( '.oblique-llms-overlay' ) || e.target.id === 'oblique-sitemap-url' ) return;
			if ( e.target.matches( '.oblique-llms-item__url.is-invalid' ) ) this.validateUrl( e.target );
			this.changed();
		};
		wrap.addEventListener( 'input', edited );
		wrap.addEventListener( 'change', ( e ) => {
			if ( e.target.matches( '.oblique-llms-priority input, #oblique-full-enabled' ) ) edited( e );
		} );
		wrap.addEventListener( 'focusout', ( e ) => {
			if ( e.target.matches( '.oblique-llms-item__url' ) ) this.validateUrl( e.target );
		} );

		wrap.addEventListener( 'keydown', ( e ) => {
			if ( e.target.matches( '.oblique-llms-handle' ) && ( e.key === 'ArrowUp' || e.key === 'ArrowDown' ) ) {
				e.preventDefault();
				this.moveWithKeys( e.target, e.key );
			}
			if ( e.key === 'Enter' && e.target.id === 'oblique-sitemap-url' ) {
				e.preventDefault();
				this.importSitemap();
			}
		} );

		// Ctrl/Cmd + S saves.
		document.addEventListener( 'keydown', ( e ) => {
			if ( ( e.ctrlKey || e.metaKey ) && e.key.toLowerCase() === 's' && $( '#oblique-autogen-overlay' ).hidden ) {
				e.preventDefault();
				this.save();
			}
		} );

		window.addEventListener( 'beforeunload', ( e ) => {
			if ( ! this.dirty ) return;
			e.preventDefault();
			e.returnValue = '';
		} );
	},

	/* ── Auto Generate dialog ──────────────────────────────── */

	excluded: [],
	postsCache: {},
	typeCounts: {},
	opener: null,
	// Generation reads at most this many items per content type (Oblique_Llms_Autogen::OBLIQUE_POSTS_PER_TYPE).
	perTypeLimit: 200,

	openDialog() {
		const overlay = $( '#oblique-autogen-overlay' );
		this.opener = document.activeElement;
		overlay.hidden = false;
		document.body.classList.add( 'oblique-llms-dialog-open' );
		$( '#oblique-autogen-loading' ).hidden = false;
		$( '#oblique-autogen-content' ).hidden = true;
		$( '#oblique-autogen-error' ).hidden = true;
		$( '#oblique-autogen-summary' ).textContent = '';
		$( '#oblique-autogen-generate' ).disabled = true;
		// Only ask about existing sections when there are some.
		$( '#oblique-autogen-mode-group' ).hidden = ! this.collect().length;
		this.excluded = [];
		this.postsCache = {};
		this.typeCounts = {};
		$( '#oblique-autogen-close' ).focus();

		jQuery.post( vars.ajax_url, { action: 'oblique_llms_autogen_options', nonce: vars.nonce } ).done( ( res ) => {
			if ( ! res.success ) {
				this.closeDialog();
				this.notice( 'error', res.data || __( 'Could not load your content.', 'oblique-llms-builder' ) );
				return;
			}
			this.renderOptions( res.data );
			$( '#oblique-autogen-loading' ).hidden = true;
			$( '#oblique-autogen-content' ).hidden = false;
			this.updateSummary();
			const first = $( '#oblique-autogen-content input' );
			if ( first ) first.focus();
		} ).fail( () => {
			this.closeDialog();
			this.notice( 'error', __( 'Could not load your content: the connection to your site failed.', 'oblique-llms-builder' ) );
		} );
	},

	closeDialog() {
		$( '#oblique-autogen-overlay' ).hidden = true;
		document.body.classList.remove( 'oblique-llms-dialog-open' );
		if ( this.opener && document.contains( this.opener ) ) this.opener.focus();
	},

	choiceHtml( value, label, meta, checked ) {
		return '<label class="oblique-llms-choice"><input type="checkbox" value="' + esc( value ) + '"' + ( checked ? ' checked' : '' ) + ' />'
			+ '<span><strong>' + esc( label ) + '</strong><small>' + esc( meta ) + '</small></span></label>';
	},

	/** One content type: include it, and optionally open its list to leave items out. */
	typeHtml( pt ) {
		const listId = 'oblique-type-list-' + esc( pt.slug );
		return '<div class="oblique-llms-type' + ( pt.suggested === false ? ' is-secondary' : '' ) + '" data-type="' + esc( pt.slug ) + '">'
			+ '<div class="oblique-llms-type__row">'
			+ '<label class="oblique-llms-type__main"><input type="checkbox" class="oblique-llms-type__check" value="' + esc( pt.slug ) + '"' + ( pt.count && pt.suggested !== false ? ' checked' : '' ) + ' />'
			+ '<span><strong>' + esc( pt.label ) + '</strong><small class="oblique-llms-type__meta"></small></span></label>'
			+ ( pt.count ? '<button type="button" class="button button-small oblique-llms-type__choose" aria-expanded="false" aria-controls="' + listId + '">' + esc( __( 'Choose pages', 'oblique-llms-builder' ) ) + '</button>' : '' )
			+ '</div>'
			+ '<div class="oblique-llms-type__list" id="' + listId + '" hidden></div>'
			+ '</div>';
	},

	renderOptions( data ) {
		( data.post_types || [] ).forEach( ( pt ) => {
			this.typeCounts[ pt.slug ] = pt.count;
		} );
		$( '#oblique-autogen-post-types' ).innerHTML = ( data.post_types || [] ).map( ( pt ) => this.typeHtml( pt ) ).join( '' );
		$( '#oblique-autogen-taxonomies' ).innerHTML = ( data.taxonomies || [] ).map( ( tax ) =>
			/* translators: %d: number of terms. */
			this.choiceHtml( tax.slug, tax.label, sprintf( _n( '%d term', '%d terms', tax.count, 'oblique-llms-builder' ), tax.count ), false ) ).join( '' );
		const authors = ( data.authors || [] ).length;
		/* translators: %d: number of authors. */
		$( '#oblique-autogen-authors-count' ).textContent = sprintf( _n( '%d author', '%d authors', authors, 'oblique-llms-builder' ), authors );
		$$( '.oblique-llms-type' ).forEach( ( el ) => this.updateTypeMeta( el ) );
	},

	/** How many of a type's items will be included, after leaving some out. */
	includedCount( type ) {
		const total = Math.min( this.typeCounts[ type ] || 0, this.perTypeLimit );
		const left = ( this.postsCache[ type ] || [] ).filter( ( p ) => this.excluded.includes( parseInt( p.id, 10 ) ) ).length;
		return Math.max( 0, total - left );
	},

	updateTypeMeta( typeEl ) {
		const type = typeEl.dataset.type;
		const total = this.typeCounts[ type ] || 0;
		const included = this.includedCount( type );
		const meta = $( '.oblique-llms-type__meta', typeEl );
		if ( total && typeEl.classList.contains( 'is-secondary' ) && ! $( '.oblique-llms-type__check', typeEl ).checked ) {
			/* translators: %d: number of published items. */
			meta.textContent = sprintf( _n( '%d published · usually not needed', '%d published · usually not needed', total, 'oblique-llms-builder' ), total );
		} else if ( ! total ) {
			meta.textContent = __( 'Nothing published yet', 'oblique-llms-builder' );
		} else if ( included < Math.min( total, this.perTypeLimit ) ) {
			/* translators: 1: number included, 2: number published. */
			meta.textContent = sprintf( __( '%1$d of %2$d included', 'oblique-llms-builder' ), included, total );
		} else {
			/* translators: %d: number of published items. */
			meta.textContent = sprintf( _n( '%d published', '%d published', total, 'oblique-llms-builder' ), total );
		}
		typeEl.classList.toggle( 'is-trimmed', included < Math.min( total, this.perTypeLimit ) );
	},

	toggleTypeList( typeEl ) {
		const button = $( '.oblique-llms-type__choose', typeEl );
		const list = $( '.oblique-llms-type__list', typeEl );
		const open = list.hidden;
		list.hidden = ! open;
		button.setAttribute( 'aria-expanded', String( open ) );
		button.textContent = open ? __( 'Done', 'oblique-llms-builder' ) : __( 'Choose pages', 'oblique-llms-builder' );
		if ( ! open ) return;

		const type = typeEl.dataset.type;
		// Choosing pages implies the type is included.
		$( '.oblique-llms-type__check', typeEl ).checked = true;
		if ( this.postsCache[ type ] ) {
			this.renderTypeList( typeEl );
			return;
		}
		list.innerHTML = '<p class="oblique-llms-loading"><span class="spinner is-active" aria-hidden="true"></span>' + esc( __( 'Loading…', 'oblique-llms-builder' ) ) + '</p>';
		jQuery.post( vars.ajax_url, { action: 'oblique_llms_autogen_posts', nonce: vars.nonce, post_type: type } ).done( ( res ) => {
			this.postsCache[ type ] = res.success && res.data.length ? res.data : [];
			this.renderTypeList( typeEl );
		} ).fail( () => {
			list.innerHTML = '<p class="oblique-llms-inline-error">' + esc( __( 'Could not load the list.', 'oblique-llms-builder' ) ) + '</p>';
		} );
	},

	renderTypeList( typeEl ) {
		const type = typeEl.dataset.type;
		const posts = this.postsCache[ type ] || [];
		const list = $( '.oblique-llms-type__list', typeEl );
		const filterId = 'oblique-type-filter-' + esc( type );
		list.innerHTML = '<div class="oblique-llms-type__tools">'
			+ ( posts.length > 8
				? '<label for="' + filterId + '" class="screen-reader-text">' + esc( __( 'Filter by title', 'oblique-llms-builder' ) ) + '</label>'
					+ '<input type="search" id="' + filterId + '" class="oblique-llms-type__filter" placeholder="' + esc( __( 'Filter by title…', 'oblique-llms-builder' ) ) + '" />'
				: '' )
			+ '<button type="button" class="button-link oblique-llms-type__all" data-check="1">' + esc( __( 'Select all', 'oblique-llms-builder' ) ) + '</button>'
			+ '<button type="button" class="button-link oblique-llms-type__all" data-check="0">' + esc( __( 'Select none', 'oblique-llms-builder' ) ) + '</button>'
			+ '</div>'
			+ '<div class="oblique-llms-type__items" role="group" aria-label="' + esc( __( 'Pages to include', 'oblique-llms-builder' ) ) + '">'
			+ posts.map( ( p ) => {
				const id = parseInt( p.id, 10 );
				return '<label class="oblique-llms-type__item" data-title="' + esc( String( p.title || '' ).toLowerCase() ) + '">'
					+ '<input type="checkbox" value="' + id + '"' + ( this.excluded.includes( id ) ? '' : ' checked' ) + ' />'
					+ '<span>' + esc( p.title || __( '(no title)', 'oblique-llms-builder' ) ) + '</span></label>';
			} ).join( '' )
			+ ( posts.length ? '' : '<p class="oblique-llms-hint">' + esc( __( 'Nothing published yet.', 'oblique-llms-builder' ) ) + '</p>' )
			+ '</div>';
		const first = $( 'input', list );
		if ( first ) first.focus();
	},

	/** Live footer: what Generate will add. */
	updateSummary() {
		const types = $$( '.oblique-llms-type__check:checked' ).map( ( el ) => el.value ).filter( ( t ) => this.includedCount( t ) > 0 );
		const taxonomies = $$( '#oblique-autogen-taxonomies input:checked' ).length;
		const archives = $( '#oblique-autogen-archives' ).checked;
		const authors = $( '#oblique-autogen-authors' ).checked;
		const sections = types.length + taxonomies + ( archives ? 1 : 0 ) + ( authors ? 1 : 0 );
		const links = types.reduce( ( n, t ) => n + this.includedCount( t ), 0 );
		const summary = $( '#oblique-autogen-summary' );
		const btn = $( '#oblique-autogen-generate' );

		btn.disabled = ! sections;
		if ( ! sections ) {
			summary.textContent = __( 'Choose at least one thing to include.', 'oblique-llms-builder' );
			btn.textContent = __( 'Generate sections', 'oblique-llms-builder' );
			return;
		}
		/* translators: %d: number of sections. */
		const sectionText = sprintf( _n( '%d section', '%d sections', sections, 'oblique-llms-builder' ), sections );
		/* translators: %d: number of links. */
		const linkText = sprintf( _n( '%d link', '%d links', links, 'oblique-llms-builder' ), links );
		summary.textContent = links ? sectionText + ' · ' + linkText + ( taxonomies || archives || authors ? ' ' + __( 'plus groupings', 'oblique-llms-builder' ) : '' ) : sectionText;
		/* translators: %d: number of sections. */
		btn.textContent = sprintf( _n( 'Add %d section', 'Add %d sections', sections, 'oblique-llms-builder' ), sections );
	},

	generate() {
		const postTypes = $$( '.oblique-llms-type__check:checked' ).map( ( el ) => el.value ).filter( ( t ) => this.includedCount( t ) > 0 );
		const taxonomies = $$( '#oblique-autogen-taxonomies input:checked' ).map( ( el ) => el.value );
		const archives = $( '#oblique-autogen-archives' ).checked;
		const authors = $( '#oblique-autogen-authors' ).checked;
		const modeInput = $( 'input[name="oblique_autogen_mode"]:checked' );
		const mode = $( '#oblique-autogen-mode-group' ).hidden ? 'append' : modeInput.value;
		const error = $( '#oblique-autogen-error' );
		error.hidden = true;
		// Only send exclusions for the types being generated; the server adds back
		// a type it sees exclusions for when no type is chosen.
		const excludedPosts = postTypes.flatMap( ( t ) => ( this.postsCache[ t ] || [] ).map( ( p ) => parseInt( p.id, 10 ) ) ).filter( ( id ) => this.excluded.includes( id ) );

		const btn = $( '#oblique-autogen-generate' );
		const label = btn.textContent;
		btn.disabled = true;
		btn.textContent = __( 'Generating…', 'oblique-llms-builder' );

		jQuery.ajax( {
			url: vars.ajax_url,
			type: 'POST',
			data: {
				action:           'oblique_llms_autogen_generate',
				nonce:            vars.nonce,
				post_types:       postTypes,
				taxonomies:       taxonomies,
				include_archives: archives ? 1 : 0,
				include_authors:  authors ? 1 : 0,
				excluded_posts:   excludedPosts,
			},
		} ).done( ( res ) => {
			if ( res.success && res.data.length ) {
				let sections;
				if ( mode === 'replace' ) {
					sections = res.data;
				} else {
					// Sections with the same name are replaced, so new choices take effect.
					const names = new Set( res.data.map( ( s ) => s.title.trim().toLowerCase() ) );
					sections = this.collect().filter( ( s ) => ! names.has( s.title.trim().toLowerCase() ) ).concat( res.data );
				}
				this.renderSections( sections );
				this.changed();
				this.closeDialog();
				/* translators: %d: number of sections generated. */
				this.notice( 'success', sprintf( _n( 'Added %d section. Review it, then save.', 'Added %d sections. Review them, then save.', res.data.length, 'oblique-llms-builder' ), res.data.length ) );
			} else {
				error.textContent = res.data || __( 'Nothing matched your choices.', 'oblique-llms-builder' );
				error.hidden = false;
			}
		} ).fail( () => {
			error.textContent = __( 'Could not generate: the connection to your site failed.', 'oblique-llms-builder' );
			error.hidden = false;
		} ).always( () => {
			btn.disabled = false;
			btn.textContent = label;
		} );
	},

	setItemIncluded( input ) {
		const id = parseInt( input.value, 10 );
		if ( input.checked ) this.excluded = this.excluded.filter( ( x ) => x !== id );
		else if ( ! this.excluded.includes( id ) ) this.excluded.push( id );
	},

	bindDialog() {
		const overlay = $( '#oblique-autogen-overlay' );

		overlay.addEventListener( 'click', ( e ) => {
			const t = e.target;
			if ( t === overlay || t.closest( '#oblique-autogen-close' ) || t.closest( '#oblique-autogen-cancel' ) ) this.closeDialog();
			else if ( t.closest( '#oblique-autogen-generate' ) ) this.generate();
			else if ( t.closest( '.oblique-llms-type__choose' ) ) this.toggleTypeList( t.closest( '.oblique-llms-type' ) );
			else if ( t.closest( '.oblique-llms-type__all' ) ) {
				const typeEl = t.closest( '.oblique-llms-type' );
				const check = t.closest( 'button' ).dataset.check === '1';
				$$( '.oblique-llms-type__item:not([hidden]) input', typeEl ).forEach( ( input ) => {
					input.checked = check;
					this.setItemIncluded( input );
				} );
				this.updateTypeMeta( typeEl );
				this.updateSummary();
			}
		} );

		overlay.addEventListener( 'change', ( e ) => {
			const typeEl = e.target.closest( '.oblique-llms-type' );
			if ( e.target.closest( '.oblique-llms-type__item' ) ) this.setItemIncluded( e.target );
			if ( typeEl ) this.updateTypeMeta( typeEl );
			this.updateSummary();
		} );

		overlay.addEventListener( 'input', ( e ) => {
			if ( ! e.target.matches( '.oblique-llms-type__filter' ) ) return;
			const q = e.target.value.trim().toLowerCase();
			$$( '.oblique-llms-type__item', e.target.closest( '.oblique-llms-type' ) ).forEach( ( item ) => {
				item.hidden = q !== '' && ! item.dataset.title.includes( q );
			} );
		} );

		// Escape closes; Tab stays inside the dialog.
		overlay.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Escape' ) {
				e.preventDefault();
				this.closeDialog();
				return;
			}
			if ( e.key !== 'Tab' ) return;
			const focusable = $$( 'button, input, select, textarea, [href], [tabindex]:not([tabindex="-1"])', overlay )
				.filter( ( el ) => ! el.disabled && el.offsetParent !== null );
			if ( ! focusable.length ) return;
			const first = focusable[ 0 ];
			const last = focusable[ focusable.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		} );
	},
};

document.addEventListener( 'DOMContentLoaded', () => Builder.init() );

}() );
