/*
 * Посадка бренда (/brends/<код>/) — компонент custom:brand.landing.
 * Вкладки категорий и серий отрисованы на сервере; скрипт только переключает
 * видимость, ведёт фокус и открывает фото крупнее. Без скрипта страница читается:
 * виден первый вариант, остальные остаются в разметке.
 */
(function () {
	'use strict';

	var root = document.querySelector('.bl');
	if (!root) return;

	/* ------------------------------------------------------------ вкладки */

	// Группа вкладок: список кнопок role="tab" и панели, на которые они ссылаются.
	function initTabs(list) {
		var tabs = Array.prototype.slice.call(list.querySelectorAll('[role="tab"]'));
		if (tabs.length < 2) return;

		var panels = tabs.map(function (tab) {
			return document.getElementById(tab.getAttribute('aria-controls'));
		});

		function select(index, focus) {
			tabs.forEach(function (tab, i) {
				var on = i === index;
				tab.setAttribute('aria-selected', on ? 'true' : 'false');
				tab.tabIndex = on ? 0 : -1;
				if (panels[i]) panels[i].hidden = !on;
			});
			if (focus && tabs[index]) tabs[index].focus();
		}

		tabs.forEach(function (tab, i) {
			tab.addEventListener('click', function () {
				select(i, false);
			});
			tab.addEventListener('keydown', function (event) {
				var next = null;
				if (event.key === 'ArrowLeft') next = (i + tabs.length - 1) % tabs.length;
				if (event.key === 'ArrowRight') next = (i + 1) % tabs.length;
				if (event.key === 'Home') next = 0;
				if (event.key === 'End') next = tabs.length - 1;
				if (next === null) return;
				event.preventDefault();
				select(next, true);
			});
		});
	}

	Array.prototype.forEach.call(root.querySelectorAll('[role="tablist"]'), initTabs);

	/* ------------------------------------------------- просмотр фото крупнее */

	var viewer = document.getElementById('bl-viewer');
	var photo = document.getElementById('bl-viewer-photo');
	var caption = document.getElementById('bl-viewer-caption');

	// <dialog> не поддерживается (старые браузеры) — оставляем кнопки как есть,
	// фото и так видно в разметке.
	if (!viewer || !photo || typeof viewer.showModal !== 'function') return;

	var openedBy = null;

	root.addEventListener('click', function (event) {
		var button = event.target.closest ? event.target.closest('[data-bl-zoom]') : null;
		if (!button || !root.contains(button)) return;

		var source = button.querySelector('img');
		if (!source) return;

		event.preventDefault();
		photo.src = source.currentSrc || source.src;
		photo.alt = source.alt || '';
		if (caption) caption.textContent = button.getAttribute('data-bl-caption') || '';
		openedBy = button;
		viewer.showModal();
	});

	// клик по подложке закрывает окно
	viewer.addEventListener('click', function (event) {
		if (event.target === viewer) viewer.close();
	});

	viewer.addEventListener('close', function () {
		if (openedBy) openedBy.focus();
		openedBy = null;
	});
})();
