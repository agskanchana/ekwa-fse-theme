/**
 * Ekwa Search block — front-end behaviour (overlay open/close).
 *
 * The overlay is a modal dialog: while it is open, Tab and Shift+Tab cycle
 * through its own controls and focus that lands outside it (a click, a screen
 * reader jump) is brought back in. Closing it (Esc, close button, backdrop)
 * returns focus to the search button that opened it.
 */
(function () {
	'use strict';

	function init() {
		var searchOverlay = document.getElementById('ekwa-search-overlay-1');
		var searchInput   = document.getElementById('ekwa-search-input-1');
		var opener        = null;
		var prevOverflow  = '';

		function isOpen() {
			return !!searchOverlay && searchOverlay.classList.contains('is-open');
		}

		function visible(el) {
			return !!el && el.isConnected !== false && document.documentElement.contains(el) && el.getClientRects().length > 0;
		}

		function focusables() {
			if (!searchOverlay) return [];
			var list = searchOverlay.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])');
			return Array.prototype.filter.call(list, visible);
		}

		function openSearch(trigger) {
			if (!searchOverlay || !searchInput) return;
			if (!isOpen()) {
				prevOverflow = document.body.style.overflow;
			}
			opener = trigger || null;
			searchOverlay.classList.add('is-open');
			document.body.style.overflow = 'hidden';
			searchInput.value = '';
			setTimeout(function () { searchInput.focus(); }, 60);
		}

		function closeSearch() {
			if (!searchOverlay) return;
			var wasOpen = isOpen();
			searchOverlay.classList.remove('is-open');
			document.querySelectorAll('.ekwa-search-trigger').forEach(function (t) {
				t.setAttribute('aria-expanded', 'false');
			});
			if (!wasOpen) return;
			document.body.style.overflow = prevOverflow;

			// Back to the button that opened the overlay; if it is gone or
			// hidden now (e.g. the header switched layout), the first visible
			// search button instead.
			var target = visible(opener) ? opener : null;
			if (!target) {
				var triggers = document.querySelectorAll('.ekwa-search-trigger');
				for (var i = 0; i < triggers.length; i++) {
					if (visible(triggers[i])) { target = triggers[i]; break; }
				}
			}
			opener = null;
			if (target) {
				try { target.focus({ preventScroll: true }); } catch (err) { target.focus(); }
			}
		}

		// Any search trigger opens the shared overlay.
		document.addEventListener('click', function (e) {
			var trigger = e.target.closest('.ekwa-search-trigger');
			if (trigger) {
				e.preventDefault();
				trigger.setAttribute('aria-expanded', 'true');
				openSearch(trigger);
			}
		});

		if (searchOverlay) {
			// Close button.
			var closeBtn = searchOverlay.querySelector('.ekwa-search-overlay__close');
			if (closeBtn) closeBtn.addEventListener('click', closeSearch);

			// Backdrop click.
			var bg = searchOverlay.querySelector('.ekwa-search-overlay__bg');
			if (bg) bg.addEventListener('click', closeSearch);
		}

		// Escape closes; Tab / Shift+Tab stay inside the open overlay.
		document.addEventListener('keydown', function (e) {
			if (!isOpen()) return;
			if (e.key === 'Escape') {
				closeSearch();
				return;
			}
			if (e.key !== 'Tab') return;
			var items = focusables();
			if (!items.length) return;
			var first = items[0];
			var last  = items[items.length - 1];
			var inside = searchOverlay.contains(document.activeElement);
			if (e.shiftKey && (document.activeElement === first || !inside)) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && (document.activeElement === last || !inside)) {
				e.preventDefault();
				first.focus();
			}
		});

		// Focus that escapes the open overlay is brought back to the input.
		document.addEventListener('focusin', function (e) {
			if (!isOpen() || searchOverlay.contains(e.target)) return;
			if (searchInput && visible(searchInput)) searchInput.focus();
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
