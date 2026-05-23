(function () {
	'use strict';

	var searchInput = document.getElementById('acf-ico-search');
	var searchClear = document.getElementById('acf-ico-search-clear');
	var countEl     = document.getElementById('acf-ico-count');
	var noResults   = document.getElementById('acf-ico-no-results');
	var toast       = document.getElementById('acf-ico-toast');
	var toastTimer  = null;

	// ---- Gallery search ----
	if (searchInput) {
		var items = document.querySelectorAll('.acf-icomoon-gallery-item');
		var total = items.length;

		var doFilter = function (query) {
			query = query.toLowerCase().trim();
			var visible = 0;

			items.forEach(function (item) {
				var name = item.getAttribute('data-name').toLowerCase();
				var show = !query || name.indexOf(query) !== -1;
				item.style.display = show ? '' : 'none';
				if (show) { visible++; }
			});

			if (countEl) {
				countEl.textContent = query
					? visible + ' / ' + total + ' icons'
					: total + ' icons';
			}

			if (noResults) {
				noResults.style.display = (visible === 0 && total > 0) ? '' : 'none';
			}

			if (searchClear) {
				searchClear.style.display = query ? '' : 'none';
			}
		};

		searchInput.addEventListener('input', function () {
			doFilter(this.value);
		});

		if (searchClear) {
			searchClear.addEventListener('click', function () {
				searchInput.value = '';
				doFilter('');
				searchInput.focus();
			});
		}

		// Initialise clear-button visibility
		if (searchClear) { searchClear.style.display = 'none'; }
	}

	// ---- Copy class to clipboard — click anywhere on the card ----
	document.addEventListener('click', function (e) {
		var card = e.target.closest('.acf-icomoon-gallery-item');
		if (!card) { return; }

		var text = card.getAttribute('data-copy');
		if (!text) { return; }

		copyText(text, card);
	});

	// Keyboard: Enter / Space also triggers copy
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Enter' && e.key !== ' ') { return; }
		var card = e.target.closest('.acf-icomoon-gallery-item');
		if (!card) { return; }
		e.preventDefault();
		var text = card.getAttribute('data-copy');
		if (text) { copyText(text, card); }
	});

	function copyText(text, card) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text)
				.then(function () { onCopied(text, card); })
				.catch(function () { legacyCopy(text, card); });
		} else {
			legacyCopy(text, card);
		}
	}

	function legacyCopy(text, card) {
		var ta = document.createElement('textarea');
		ta.value = text;
		ta.style.cssText = 'position:fixed;top:-9999px;left:-9999px;opacity:0';
		document.body.appendChild(ta);
		ta.focus();
		ta.select();
		try {
			document.execCommand('copy');
			onCopied(text, card);
		} catch (err) {
			showToast('Copy failed', false);
		}
		document.body.removeChild(ta);
	}

	function onCopied(text, card) {
		// Flash the entire card green
		if (card) {
			card.classList.add('is-copied');
			setTimeout(function () {
				card.classList.remove('is-copied');
			}, 1800);
		}
		showToast(text, true);
	}

	function showToast(message, success) {
		if (!toast) { return; }

		var icon = toast.querySelector('.dashicons');
		if (icon) {
			icon.style.display = success ? '' : 'none';
		}

		var textNode = toast.lastChild;
		if (textNode && textNode.nodeType === 3) {
			textNode.nodeValue = ' ' + message;
		} else {
			toast.appendChild(document.createTextNode(' ' + message));
		}

		toast.classList.add('is-visible');
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () {
			toast.classList.remove('is-visible');
		}, 2500);
	}
})();
