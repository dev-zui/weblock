/* WeBlock Contents Sort: drag & drop ordering (HTML5, no libraries). */
(function () {
	'use strict';

	var sorter = document.getElementById('wbcs-sorter');
	var notice = document.getElementById('wbcs-notice');
	var search = document.getElementById('wbcs-search');
	var dirty = false;
	var dragging = null;

	function showNotice(message, isError) {
		if (!notice) { return; }
		notice.textContent = message;
		notice.classList.toggle('is-error', !!isError);
		notice.hidden = false;
	}

	function renumber(list) {
		var number = 1;
		list.querySelectorAll('.wbcs-item').forEach(function (item) {
			var el = item.querySelector('.wbcs-number');
			if (el) { el.textContent = number; }
			number++;
		});
	}

	function markDirty() {
		dirty = true;
		showNotice('未保存の変更があります。「保存」を押してください。', false);
	}

	function post(action, params) {
		var body = new URLSearchParams();
		body.set('action', action);
		body.set('nonce', weblockContentsSort.nonce);
		Object.keys(params).forEach(function (key) { body.set(key, params[key]); });
		return fetch(weblockContentsSort.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (response) { return response.json(); });
	}

	if (sorter) {
		var lists = sorter.querySelectorAll('.wbcs-list');

		lists.forEach(function (list) {
			list.addEventListener('dragstart', function (event) {
				var item = event.target.closest('.wbcs-item');
				if (!item || item.getAttribute('draggable') !== 'true') { return; }
				dragging = item;
				item.classList.add('is-dragging');
				event.dataTransfer.effectAllowed = 'move';
				try { event.dataTransfer.setData('text/plain', item.dataset.id); } catch (e) { /* noop */ }
			});

			list.addEventListener('dragend', function () {
				if (dragging) {
					dragging.classList.remove('is-dragging');
					renumber(list);
				}
				dragging = null;
			});

			list.addEventListener('dragover', function (event) {
				if (!dragging || dragging.parentNode !== list) { return; }
				event.preventDefault();
				event.dataTransfer.dropEffect = 'move';
				var target = event.target.closest('.wbcs-item');
				if (!target || target === dragging) { return; }
				var rect = target.getBoundingClientRect();
				var after = (event.clientY - rect.top) > rect.height / 2;
				var reference = after ? target.nextSibling : target;
				if (reference !== dragging && reference !== dragging.nextSibling) {
					list.insertBefore(dragging, reference);
					markDirty();
				}
			});

			list.addEventListener('drop', function (event) {
				event.preventDefault();
			});

			// Up / down buttons (touch & keyboard friendly).
			list.addEventListener('click', function (event) {
				var button = event.target.closest('.wbcs-move-btn');
				if (!button) { return; }
				if (search && search.value.trim() !== '') {
					showNotice('検索中は並び替えできません。検索をクリアしてください。', true);
					return;
				}
				var item = button.closest('.wbcs-item');
				if (!item) { return; }
				if (button.dataset.dir === '-1' && item.previousElementSibling) {
					list.insertBefore(item, item.previousElementSibling);
				} else if (button.dataset.dir === '1' && item.nextElementSibling) {
					list.insertBefore(item.nextElementSibling, item);
				} else {
					return;
				}
				renumber(list);
				markDirty();
			});
		});

		// Search: display filter only. Dragging is disabled while filtering
		// so the overall order can never be broken by a partial view.
		if (search) {
			search.addEventListener('input', function () {
				var query = search.value.trim().toLowerCase();
				var filtering = query !== '';
				sorter.querySelectorAll('.wbcs-item').forEach(function (item) {
					var match = !filtering || item.dataset.title.indexOf(query) !== -1;
					item.hidden = !match;
					item.setAttribute('draggable', filtering ? 'false' : 'true');
				});
				if (filtering) {
					showNotice('検索中はドラッグできません。検索をクリアすると並び替えできます。', false);
				} else if (dirty) {
					markDirty();
				} else if (notice) {
					notice.hidden = true;
				}
			});
		}

		sorter.querySelectorAll('.wbcs-save').forEach(function (button) {
			button.addEventListener('click', function () {
				if (search && search.value.trim() !== '') {
					showNotice('検索をクリアしてから保存してください。', true);
					return;
				}
				var groups = {};
				lists.forEach(function (list) {
					var ids = [];
					list.querySelectorAll('.wbcs-item').forEach(function (item) {
						ids.push(parseInt(item.dataset.id, 10));
					});
					groups[list.dataset.parent] = ids;
				});
				var buttons = sorter.querySelectorAll('.wbcs-save');
				buttons.forEach(function (btn) { btn.disabled = true; });
				showNotice('保存中…', false);
				post('weblock_contents_sort_save', {
					kind: sorter.dataset.kind,
					target: sorter.dataset.target,
					groups: JSON.stringify(groups)
				}).then(function (result) {
					if (result && result.success) {
						dirty = false;
						showNotice(result.data.message, false);
					} else {
						showNotice((result && result.data && result.data.message) || '保存に失敗しました。', true);
					}
				}).catch(function () {
					showNotice('保存に失敗しました。通信環境を確認してください。', true);
				}).finally(function () {
					buttons.forEach(function (btn) { btn.disabled = false; });
				});
			});
		});

		var reset = document.getElementById('wbcs-reset');
		if (reset) {
			reset.addEventListener('click', function () {
				if (!window.confirm('並び順をリセットして、元の表示順に戻しますか？')) { return; }
				reset.disabled = true;
				post('weblock_contents_sort_reset', {
					kind: sorter.dataset.kind,
					target: sorter.dataset.target
				}).then(function (result) {
					if (result && result.success) {
						dirty = false;
						window.location.reload();
					} else {
						showNotice((result && result.data && result.data.message) || 'リセットに失敗しました。', true);
						reset.disabled = false;
					}
				}).catch(function () {
					showNotice('リセットに失敗しました。通信環境を確認してください。', true);
					reset.disabled = false;
				});
			});
		}

		window.addEventListener('beforeunload', function (event) {
			if (dirty) {
				event.preventDefault();
				event.returnValue = '';
			}
		});
	}

	// Auto-apply settings toggles: save on change.
	var settingInputs = document.querySelectorAll('.wbcs-setting');
	settingInputs.forEach(function (input) {
		input.addEventListener('change', function () {
			var params = {};
			settingInputs.forEach(function (el) {
				params[el.dataset.key] = el.checked ? '1' : '0';
			});
			post('weblock_contents_sort_settings', params).then(function (result) {
				if (!(result && result.success)) {
					input.checked = !input.checked;
					window.alert((result && result.data && result.data.message) || '設定の保存に失敗しました。');
				}
			}).catch(function () {
				input.checked = !input.checked;
				window.alert('設定の保存に失敗しました。通信環境を確認してください。');
			});
		});
	});
})();
