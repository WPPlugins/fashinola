(function () {
	'use strict';

	function maskSecret(value) {
		if (!value) {
			return '';
		}

		if (value.length <= 4) {
			return '.'.repeat(value.length);
		}

		if (value.length <= 10) {
			var middleLength = Math.max(4, value.length - 4);
			return value.slice(0, 2) + '.'.repeat(middleLength) + value.slice(-2);
		}

		return value.slice(0, 5) + '........' + value.slice(-5);
	}

	function setVisible(field, visible) {
		var input = field.querySelector('.fashinola-secret-field__input');
		var masked = field.querySelector('.fashinola-secret-field__masked');
		var toggle = field.querySelector('.fashinola-secret-field__toggle');
		var icon = toggle ? toggle.querySelector('.dashicons') : null;
		var value = input ? input.value : '';

		field.dataset.visible = visible ? '1' : '0';

		if (!input || !masked || !toggle || !icon) {
			return;
		}

		if (visible) {
			input.type = 'text';
			input.hidden = false;
			masked.hidden = true;
			toggle.setAttribute('aria-pressed', 'true');
			toggle.setAttribute('aria-label', toggle.dataset.hideLabel || 'Hide key');
			toggle.setAttribute('title', toggle.dataset.hideLabel || 'Hide key');
			icon.classList.remove('dashicons-visibility');
			icon.classList.add('dashicons-hidden');
			input.focus();
			return;
		}

		if (value) {
			masked.textContent = maskSecret(value);
			masked.hidden = false;
			input.type = 'hidden';
			input.hidden = true;
		} else {
			masked.hidden = true;
			input.type = 'password';
			input.hidden = false;
		}

		toggle.setAttribute('aria-pressed', 'false');
		toggle.setAttribute('aria-label', toggle.dataset.showLabel || 'Show key');
		toggle.setAttribute('title', toggle.dataset.showLabel || 'Show key');
		icon.classList.remove('dashicons-hidden');
		icon.classList.add('dashicons-visibility');
	}

	function initField(field) {
		if (field.dataset.fashinolaInitialized === '1') {
			return;
		}

		var toggle = field.querySelector('.fashinola-secret-field__toggle');
		var input = field.querySelector('.fashinola-secret-field__input');

		if (!toggle || !input) {
			return;
		}

		field.dataset.fashinolaInitialized = '1';

		toggle.addEventListener('click', function (event) {
			event.preventDefault();
			setVisible(field, field.dataset.visible !== '1');
		});

		setVisible(field, false);
	}

	function initAll() {
		var fields = document.querySelectorAll('.fashinola-secret-field');

		for (var i = 0; i < fields.length; i++) {
			initField(fields[i]);
		}
	}

	function outputFormatSupportsCompression(format) {
		return format === 'jpeg' || format === 'webp';
	}

	function syncOutputCompressionRow() {
		var select = document.querySelector('select.fashinola-output-format, select[name*="[output_format]"]');
		var row = document.querySelector('.fashinola-output-compression-row');

		if (!select || !row) {
			return;
		}

		var tableRow = row.closest('tr');
		if (!tableRow) {
			return;
		}

		tableRow.hidden = !outputFormatSupportsCompression(select.value);
	}

	function initOutputCompressionToggle() {
		var select = document.querySelector('select.fashinola-output-format, select[name*="[output_format]"]');

		if (!select) {
			return;
		}

		select.addEventListener('change', syncOutputCompressionRow);
		syncOutputCompressionRow();
	}

	function boot() {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', function () {
				initAll();
				initOutputCompressionToggle();
				cleanAccountNoticeQuery();
			});
			return;
		}

		initAll();
		initOutputCompressionToggle();
		cleanAccountNoticeQuery();
	}

	function cleanAccountNoticeQuery() {
		if (!window.history || !window.history.replaceState || !window.URL) {
			return;
		}

		var url = new URL(window.location.href);

		if (!url.searchParams.has('fashinola_account_notice')) {
			return;
		}

		url.searchParams.delete('fashinola_account_notice');
		window.history.replaceState({}, '', url.toString());
	}

	boot();
})();
