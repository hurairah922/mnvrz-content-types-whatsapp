(function ($) {
	'use strict';

	const adminData = window.mnvrz_ctw_admin || {};
	const dashicons = Array.isArray(adminData.dashicons) ? adminData.dashicons : [];
	const palette = Array.isArray(adminData.palette) ? adminData.palette : [];
	const taxonomyPresets = adminData.taxonomyPresets || {};

	const initCptBuilder = function () {
		const list = document.querySelector('[data-mnvrz-ctw-cpt-list]');
		const addButton = document.querySelector('[data-mnvrz-ctw-add-cpt]');
		const template = document.getElementById('tmpl-mnvrz-ctw-cpt-card');
		let nextIndex = list ? list.querySelectorAll('.mnvrz-ctw-card').length : 0;

		if (addButton && list && template) {
			addButton.addEventListener('click', function () {
				const markup = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
				const wrapper = document.createElement('div');
				wrapper.innerHTML = markup.trim();

				if (wrapper.firstElementChild) {
					const card = wrapper.firstElementChild;
					list.appendChild(card);
					initDashiconPicker(card);
					nextIndex += 1;
				}
			});
		}

		document.addEventListener('click', function (event) {
			const removeButton = event.target.closest('[data-mnvrz-ctw-remove-card]');

			if (removeButton) {
				event.preventDefault();
				const card = removeButton.closest('.mnvrz-ctw-card');

				if (card) {
					card.remove();
				}
			}
		});
	};

	const initConfirmDialogs = function () {
		document.addEventListener('click', function (event) {
			const button = event.target.closest('[data-mnvrz-ctw-confirm]');

			if (!button) {
				return;
			}

			const message = button.getAttribute('data-mnvrz-ctw-confirm');

			if (message && !window.confirm(message)) {
				event.preventDefault();
			}
		});
	};

	const applyMode = function (mode) {
		document.querySelectorAll('[data-mnvrz-ctw-advanced]').forEach(function (element) {
			element.hidden = mode !== 'advanced';
		});

		document.querySelectorAll('[data-mnvrz-ctw-mode]').forEach(function (button) {
			button.classList.toggle('button-primary', button.getAttribute('data-mnvrz-ctw-mode') === mode);
			button.classList.toggle('button', true);
		});

		try {
			window.localStorage.setItem('mnvrzCtwMode', mode);
		} catch (error) {
			/* noop */
		}
	};

	const initModeSwitcher = function () {
		const buttons = document.querySelectorAll('[data-mnvrz-ctw-mode]');

		if (!buttons.length) {
			return;
		}

		let mode = 'beginner';

		try {
			mode = window.localStorage.getItem('mnvrzCtwMode') || 'beginner';
		} catch (error) {
			mode = 'beginner';
		}

		if (mode !== 'advanced') {
			mode = 'beginner';
		}

		applyMode(mode);

		buttons.forEach(function (button) {
			button.addEventListener('click', function () {
				applyMode(button.getAttribute('data-mnvrz-ctw-mode'));
			});
		});
	};

	const filterDashicons = function (panel, search) {
		const query = (search || '').toLowerCase();

		panel.querySelectorAll('button[data-dashicon]').forEach(function (button) {
			const icon = button.getAttribute('data-dashicon') || '';
			button.hidden = query.length > 0 && icon.toLowerCase().indexOf(query) === -1;
		});
	};

	const updateDashiconPreview = function (picker) {
		const input = picker.querySelector('[data-mnvrz-ctw-icon-input]');
		const preview = picker.querySelector('[data-mnvrz-ctw-icon-preview]');

		if (!input || !preview) {
			return;
		}

		const normalized = /^dashicons-[a-z0-9-]+$/.test(input.value) ? input.value : 'dashicons-admin-post';
		preview.className = 'dashicons ' + normalized;
	};

	const buildDashiconPanel = function (picker) {
		const panel = picker.querySelector('[data-mnvrz-ctw-icon-panel]');

		if (!panel || panel.children.length > 0) {
			return;
		}

		const search = document.createElement('input');
		search.type = 'search';
		search.className = 'regular-text';
		search.placeholder = adminData.texts ? adminData.texts.searchDashicons : 'Search Dashicons';
		search.setAttribute('aria-label', adminData.texts ? adminData.texts.searchDashicons : 'Search Dashicons');
		panel.appendChild(search);

		const grid = document.createElement('div');
		grid.className = 'mnvrz-ctw-dashicon-grid';
		panel.appendChild(grid);

		dashicons.forEach(function (icon) {
			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'mnvrz-ctw-dashicon-choice';
			button.setAttribute('data-dashicon', icon);
			button.innerHTML = '<span class="dashicons ' + icon + '"></span><span>' + icon + '</span>';
			grid.appendChild(button);
		});

		search.addEventListener('input', function () {
			filterDashicons(panel, search.value);
		});

		grid.addEventListener('click', function (event) {
			const choice = event.target.closest('[data-dashicon]');
			const input = picker.querySelector('[data-mnvrz-ctw-icon-input]');

			if (!choice || !input) {
				return;
			}

			input.value = choice.getAttribute('data-dashicon') || '';
			input.dispatchEvent(new Event('input', { bubbles: true }));
			panel.hidden = true;
		});
	};

	const initDashiconPicker = function (root) {
		(root || document).querySelectorAll('[data-mnvrz-ctw-icon-picker]').forEach(function (picker) {
			if (picker.getAttribute('data-mnvrz-ctw-icon-ready') === '1') {
				return;
			}

			picker.setAttribute('data-mnvrz-ctw-icon-ready', '1');
			buildDashiconPanel(picker);
			updateDashiconPreview(picker);

			const input = picker.querySelector('[data-mnvrz-ctw-icon-input]');
			const toggleButton = picker.querySelector('[data-mnvrz-ctw-toggle-icons]');
			const panel = picker.querySelector('[data-mnvrz-ctw-icon-panel]');

			if (input) {
				input.addEventListener('input', function () {
					updateDashiconPreview(picker);
					if (panel && !panel.hidden) {
						filterDashicons(panel, input.value);
					}
				});
			}

			if (toggleButton && panel) {
				toggleButton.addEventListener('click', function () {
					panel.hidden = !panel.hidden;

					if (!panel.hidden) {
						filterDashicons(panel, input ? input.value : '');
					}
				});
			}
		});
	};

	const initTaxonomyPresets = function () {
		document.querySelectorAll('[data-mnvrz-ctw-taxonomy-preset]').forEach(function (button) {
			button.addEventListener('click', function () {
				const presetKey = button.getAttribute('data-mnvrz-ctw-taxonomy-preset') || '';
				const preset = taxonomyPresets[presetKey];

				if (!preset) {
					return;
				}

				const singular = document.getElementById('mnvrz-ctw-taxonomy-singular_label');
				const plural = document.getElementById('mnvrz-ctw-taxonomy-plural_label');
				const slug = document.getElementById('mnvrz-ctw-taxonomy-slug');
				const hierarchicalRadios = document.querySelectorAll('input[name="taxonomy_definition[hierarchical]"]');

				if (singular) {
					singular.value = preset.singular || '';
				}

				if (plural) {
					plural.value = preset.plural || '';
				}

				if (slug) {
					slug.value = preset.slug || '';
				}

				hierarchicalRadios.forEach(function (radio) {
					radio.checked = String(preset.hierarchical) === radio.value;
				});

				const checkboxes = document.querySelectorAll('input[name="taxonomy_definition[object_types][]"]');
				checkboxes.forEach(function (checkbox) {
					if (presetKey === 'project_type') {
						checkbox.checked = checkbox.value === 'mnvrz_project';
					} else if (presetKey === 'service_type') {
						checkbox.checked = checkbox.value === 'mnvrz_service';
					} else {
						checkbox.checked = true;
					}
				});
			});
		});
	};

	const initColorPalette = function () {
		$('.mnvrz-ctw-color-field').wpColorPicker({
			palettes: palette
		});

		document.querySelectorAll('[data-mnvrz-ctw-palette]').forEach(function (paletteWrap) {
			paletteWrap.addEventListener('click', function (event) {
				const swatch = event.target.closest('[data-mnvrz-ctw-color]');
				const field = paletteWrap.parentElement ? paletteWrap.parentElement.querySelector('.mnvrz-ctw-color-field') : null;

				if (!swatch || !field) {
					return;
				}

				const color = swatch.getAttribute('data-mnvrz-ctw-color') || '';
				field.value = color;
				$(field).wpColorPicker('color', color);
				field.dispatchEvent(new Event('change', { bubbles: true }));
			});
		});
	};

	const updatePickerCards = function () {
		document.querySelectorAll('.mnvrz-ctw-picker-card').forEach(function (card) {
			const input = card.querySelector('input');

			if (!input) {
				return;
			}

			card.classList.toggle('is-selected', input.checked);
		});
	};

	const updateDisplayModeSections = function () {
		const displayMode = document.getElementById('mnvrz-ctw-display-mode');
		const hideField = document.getElementById('mnvrz-ctw-hide-post-types');
		const showField = document.getElementById('mnvrz-ctw-show-post-types');

		if (!displayMode) {
			return;
		}

		const hideWrap = hideField ? hideField.closest('.mnvrz-ctw-field') : null;
		const showWrap = showField ? showField.closest('.mnvrz-ctw-field') : null;

		if (hideWrap) {
			hideWrap.hidden = displayMode.value !== 'hide_selected_post_types';
		}

		if (showWrap) {
			showWrap.hidden = displayMode.value !== 'only_selected_post_types';
		}
	};

	const initWhatsappPreview = function () {
		const preview = document.querySelector('[data-mnvrz-ctw-preview]');
		const previewLabel = document.querySelector('[data-mnvrz-ctw-preview-label]');
		const previewMessage = document.querySelector('[data-mnvrz-ctw-preview-message]');
		const previewIcon = document.querySelector('[data-mnvrz-ctw-preview-icon]');
		const form = document.querySelector('.mnvrz-ctw-whatsapp-form');

		if (!preview || !form) {
			return;
		}

		const getField = function (suffix) {
			return form.querySelector('[name="mnvrz_ctw_whatsapp_settings[' + suffix + ']"]');
		};

		const updatePreview = function () {
			const labelField = getField('label');
			const messageField = document.getElementById('mnvrz-ctw-message');
			const bgField = getField('background_color');
			const textField = getField('text_color');
			const iconField = getField('icon_color');
			const radiusField = getField('border_radius');
			const sizeField = getField('button_size');
			const fontSizeField = getField('font_size');
			const showIconField = getField('show_icon');
			const styleField = form.querySelector('input[name="mnvrz_ctw_whatsapp_settings[button_style]"]:checked');
			const positionField = form.querySelector('input[name="mnvrz_ctw_whatsapp_settings[position]"]:checked');

			if (previewLabel && labelField) {
				previewLabel.textContent = labelField.value || (adminData.texts ? adminData.texts.previewLabel : 'Chat on WhatsApp');
			}

			if (previewMessage && messageField) {
				previewMessage.textContent = messageField.value || (adminData.texts ? adminData.texts.previewMessage : '');
			}

			if (bgField) {
				preview.style.setProperty('--mnvrz-ctw-preview-bg', bgField.value || '#25D366');
			}

			if (textField) {
				preview.style.setProperty('--mnvrz-ctw-preview-text', textField.value || '#FFFFFF');
			}

			if (iconField) {
				preview.style.setProperty('--mnvrz-ctw-preview-icon', iconField.value || '#FFFFFF');
			}

			if (radiusField) {
				preview.style.setProperty('--mnvrz-ctw-preview-radius', (radiusField.value || '999') + 'px');
			}

			if (sizeField) {
				preview.style.setProperty('--mnvrz-ctw-preview-size', (sizeField.value || '56') + 'px');
			}

			if (fontSizeField) {
				preview.style.setProperty('--mnvrz-ctw-preview-font-size', (fontSizeField.value || '15') + 'px');
			}

			if (previewIcon && showIconField) {
				previewIcon.hidden = !showIconField.checked;
			}

			preview.classList.remove(
				'mnvrz-ctw-style-icon-only',
				'mnvrz-ctw-style-text-only',
				'mnvrz-ctw-style-icon-text',
				'mnvrz-ctw-preview-pos-bottom-right',
				'mnvrz-ctw-preview-pos-bottom-left',
				'mnvrz-ctw-preview-pos-top-right',
				'mnvrz-ctw-preview-pos-top-left'
			);

			if (styleField) {
				preview.classList.add('mnvrz-ctw-style-' + styleField.value.replaceAll('_', '-'));
			}

			if (positionField) {
				preview.classList.add('mnvrz-ctw-preview-pos-' + positionField.value.replaceAll('_', '-'));
			}

			updatePickerCards();
			updateDisplayModeSections();
		};

		form.addEventListener('input', updatePreview);
		form.addEventListener('change', updatePreview);
		updatePreview();
	};

	$(function () {
		initCptBuilder();
		initConfirmDialogs();
		initModeSwitcher();
		initDashiconPicker(document);
		initTaxonomyPresets();
		initColorPalette();
		initWhatsappPreview();
		updatePickerCards();
		updateDisplayModeSections();

		document.addEventListener('change', function (event) {
			if (event.target.closest('.mnvrz-ctw-picker-card')) {
				updatePickerCards();
			}

			if (event.target.id === 'mnvrz-ctw-display-mode') {
				updateDisplayModeSections();
			}
		});
	});
})(jQuery);
