(function ($) {
	'use strict';

	if (typeof acf === 'undefined') {
		return;
	}

	// Close all open panels except the given one
	function closeAllPanels(exceptWrap) {
		$('.acf-icomoon-picker-wrap').each(function () {
			if (exceptWrap && $(this).is(exceptWrap)) {
				return;
			}
			$(this).find('.acf-icomoon-panel').hide();
			$(this).find('.acf-icomoon-trigger').removeClass('is-open');
		});
	}

	function initIcomoonPicker($wrap) {
		if ($wrap.hasClass('acf-icomoon-picker-ready')) {
			return;
		}
		$wrap.addClass('acf-icomoon-picker-ready');

		var $trigger   = $wrap.find('.acf-icomoon-trigger');
		var $panel     = $wrap.find('.acf-icomoon-panel');
		var $input     = $wrap.find('.acf-icomoon-value-input');
		var $search    = $wrap.find('.acf-icomoon-search-input');
		var $items     = $panel.find('.acf-icomoon-grid-item');
		var $countEl   = $panel.find('.acf-icomoon-visible-count');
		var $clearBtn  = $wrap.find('.acf-icomoon-clear-btn');
		var allowNull  = parseInt($wrap.data('allow-null'), 10) === 1;
		var totalCount = $items.length;

		$countEl.text(totalCount + ' icons');

		// ---- Open / Close ----
		$trigger.on('click', function (e) {
			if ($(e.target).closest('.acf-icomoon-clear-btn').length) {
				return;
			}

			if ($panel.is(':visible')) {
				closePanel();
			} else {
				closeAllPanels($wrap);
				openPanel();
			}
		});

		function openPanel() {
			$panel.show();
			$trigger.addClass('is-open');
			// Scroll selected item into view
			var $selected = $items.filter('.is-selected');
			if ($selected.length) {
				var grid = $panel.find('.acf-icomoon-grid')[0];
				if (grid) {
					grid.scrollTop = $selected.position().top - 10;
				}
			}
			$search.val('').focus();
			filterIcons('');
		}

		function closePanel() {
			$panel.hide();
			$trigger.removeClass('is-open');
		}

		// ---- Search ----
		$search.on('input', function () {
			filterIcons($(this).val());
		});

		$search.on('keydown', function (e) {
			if (e.key === 'Escape') {
				closePanel();
			}
		});

		function filterIcons(query) {
			query = query.toLowerCase().trim();
			var visible = 0;
			var $noResults = $panel.find('.acf-icomoon-no-results');

			$items.each(function () {
				var name = String($(this).data('name')).toLowerCase();
				var icon = String($(this).data('icon')).toLowerCase();
				if (!query || name.indexOf(query) > -1 || icon.indexOf(query) > -1) {
					$(this).show();
					visible++;
				} else {
					$(this).hide();
				}
			});

			if (query) {
				$countEl.text(visible + ' of ' + totalCount + ' icons');
			} else {
				$countEl.text(totalCount + ' icons');
			}

			if ($noResults.length) {
				$noResults.toggle(visible === 0 && totalCount > 0);
			}
		}

		// ---- Select icon ----
		$items.on('click', function () {
			var iconClass = String($(this).data('icon'));
			var iconName  = String($(this).data('name'));

			// Update hidden input and notify ACF
			$input.val(iconClass).trigger('change');

			// Update trigger display — use DOM methods to avoid innerHTML injection.
			var $newIcon = $('<i>').addClass(iconClass);
			$wrap.find('.acf-icomoon-trigger-preview').empty().append($newIcon);
			$wrap.find('.acf-icomoon-trigger-text').text(iconName);
			$trigger.addClass('has-value');

			// Mark selected in grid
			$items.removeClass('is-selected');
			$(this).addClass('is-selected');

			if (allowNull) {
				$clearBtn.show();
			}

			closePanel();
		});

		// ---- Clear ----
		$clearBtn.on('click', function (e) {
			e.preventDefault();
			e.stopPropagation();

			$input.val('').trigger('change');
			var $emptySpan = $('<span>').addClass('acf-icomoon-empty-icon').text('□');
			$wrap.find('.acf-icomoon-trigger-preview').empty().append($emptySpan);
			$wrap.find('.acf-icomoon-trigger-text').text('Select an Icon');
			$trigger.removeClass('has-value');
			$items.removeClass('is-selected');
			$(this).hide();
		});
	}

	// Close panels when clicking outside
	$(document).on('mousedown.acf-icomoon', function (e) {
		if (!$(e.target).closest('.acf-icomoon-picker-wrap').length) {
			closeAllPanels(null);
		}
	});

	function initAll($el) {
		$el.find('.acf-icomoon-picker-wrap').each(function () {
			initIcomoonPicker($(this));
		});
	}

	// ACF hooks
	acf.add_action('ready', function ($el) {
		initAll($el);
	});

	acf.add_action('append', function ($el) {
		initAll($el);
	});

	// Fallback for edge cases where ACF hooks don't fire
	$(function () {
		setTimeout(function () {
			initAll($('body'));
		}, 200);
	});

})(jQuery);
