/* WeBlock product reorder: HTML5 drag & drop within each category. */
(function () {
	'use strict';

	var lists = document.querySelectorAll('.wb-order-list');
	var notice = document.getElementById('wb-order-notice');
	var dragging = null;
	var dirty = false;

	function markDirty() {
		dirty = true;
		showNotice('未保存の変更があります。「保存」を押してください。', false);
	}

	function showNotice(message, isError) {
		if (!notice) { return; }
		notice.textContent = message;
		notice.classList.toggle('is-error', !!isError);
		notice.hidden = false;
	}

	lists.forEach(function (list) {
		list.addEventListener('dragstart', function (event) {
			var item = event.target.closest('.wb-order-item');
			if (!item) { return; }
			dragging = item;
			item.classList.add('is-dragging');
			event.dataTransfer.effectAllowed = 'move';
			try { event.dataTransfer.setData('text/plain', item.dataset.id); } catch (e) { /* noop */ }
		});

		list.addEventListener('dragend', function () {
			if (dragging) { dragging.classList.remove('is-dragging'); }
			dragging = null;
			list.querySelectorAll('.wb-order-item').forEach(function (item) {
				item.classList.remove('is-drop-target');
			});
		});

		list.addEventListener('dragover', function (event) {
			if (!dragging || dragging.parentNode !== list) { return; }
			event.preventDefault();
			event.dataTransfer.dropEffect = 'move';
			var target = event.target.closest('.wb-order-item');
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
	});

	function save(button) {
		var order = {};
		lists.forEach(function (list) {
			var ids = [];
			list.querySelectorAll('.wb-order-item').forEach(function (item) {
				ids.push(parseInt(item.dataset.id, 10));
			});
			order[list.dataset.category] = ids;
		});

		var buttons = document.querySelectorAll('#wb-order-save, #wb-order-save-bottom');
		buttons.forEach(function (btn) { btn.disabled = true; });
		showNotice('保存中…', false);

		var body = new URLSearchParams();
		body.set('action', 'weblock_product_order_save');
		body.set('nonce', weblockProductOrder.nonce);
		body.set('order', JSON.stringify(order));

		fetch(weblockProductOrder.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		})
			.then(function (response) { return response.json(); })
			.then(function (result) {
				if (result && result.success) {
					dirty = false;
					showNotice(result.data.message, false);
				} else {
					showNotice((result && result.data && result.data.message) || '保存に失敗しました。', true);
				}
			})
			.catch(function () {
				showNotice('保存に失敗しました。通信環境を確認してください。', true);
			})
			.finally(function () {
				buttons.forEach(function (btn) { btn.disabled = false; });
			});
	}

	['wb-order-save', 'wb-order-save-bottom'].forEach(function (id) {
		var button = document.getElementById(id);
		if (button) {
			button.addEventListener('click', function () { save(button); });
		}
	});

	window.addEventListener('beforeunload', function (event) {
		if (dirty) {
			event.preventDefault();
			event.returnValue = '';
		}
	});
})();
