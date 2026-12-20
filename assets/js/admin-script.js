/* WebAllCo Team Notes — admin UI (jQuery) */
(function ($) {
	'use strict';

	var D = window.wacData || {};
	var T = D.i18n || {};
	var $board = $('#wac-board');
	var $editor = $('#wac-editor-modal');
	var $comments = $('#wac-comments-modal');
	var lastFocus = null;
	var commentNote = 0;
	var searchTimer = null;
	var filterVersion = 0;

	/* ------------------------------ Helpers ------------------------------ */
	function post(action, data) {
		return $.ajax({
			url: D.ajaxUrl,
			method: 'POST',
			dataType: 'json',
			data: $.extend({ action: 'wac_' + action, nonce: D.nonce }, data || {})
		});
	}

	function errMsg(xhr) {
		var r = xhr && xhr.responseJSON;
		return (r && r.data && r.data.message) || T.error || 'Error';
	}

	function toast(msg, isError) {
		var $t = $('#wac-toast');
		if (!$t.length) { return; }
		$t.text(msg).toggleClass('is-error', !!isError).prop('hidden', false);
		clearTimeout($t.data('timer'));
		$t.data('timer', setTimeout(function () { $t.prop('hidden', true); }, 3500));
	}

	function openModal($m) {
		lastFocus = document.activeElement;
		$m.prop('hidden', false);
		setTimeout(function () { $m.find('input:visible:not([type=hidden]), textarea').first().trigger('focus'); }, 30);
	}

	function closeModal($m) {
		$m.prop('hidden', true);
		if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
	}

	/* ------------------------------- Board ------------------------------- */
	function filters() {
		return {
			search: $('#wac-search').val(),
			category: $('#wac-filter-category').val(),
			priority: $('#wac-filter-priority').val(),
			status: $('#wac-filter-status').val(),
			mine: $('#wac-filter-mine').is(':checked') ? 1 : 0
		};
	}

	function loadNotes() {
		var version = filterVersion;
		post('get_notes', filters()).done(function (r) {
			if (version !== filterVersion) { return; }
			$board.html(r.data.html);
			$('#wac-empty').prop('hidden', r.data.count > 0);
		}).fail(function (x) {
			if (version === filterVersion) { toast(errMsg(x), true); }
		});
	}

	if ($board.length) {
		$('#wac-search').on('input', function () {
			filterVersion++;
			clearTimeout(searchTimer);
			searchTimer = setTimeout(loadNotes, 300);
		});
		$('#wac-filter-category, #wac-filter-priority, #wac-filter-status, #wac-filter-mine').on('change', function () {
			filterVersion++;
			clearTimeout(searchTimer);
			loadNotes();
		});

		$board.on('click', '.wac-act-pin', function () {
			var id = $(this).closest('.wac-note').data('id');
			post('toggle_pin', { id: id }).done(loadNotes).fail(function (x) { toast(errMsg(x), true); });
		});

		$board.on('click', '.wac-act-status', function () {
			var $n = $(this).closest('.wac-note');
			var order = ['pending', 'progress', 'done'];
			var next = order[(order.indexOf($n.data('status')) + 1) % order.length];
			post('set_status', { id: $n.data('id'), status: next }).done(loadNotes).fail(function (x) { toast(errMsg(x), true); });
		});

		$board.on('click', '.wac-act-delete', function () {
			if (!window.confirm(T.confirmDelete)) { return; }
			var id = $(this).closest('.wac-note').data('id');
			post('delete_note', { id: id }).done(function () { toast(T.deleted); loadNotes(); }).fail(function (x) { toast(errMsg(x), true); });
		});

		$board.on('click', '.wac-act-edit', function () {
			var id = $(this).closest('.wac-note').data('id');
			post('get_note', { id: id }).done(function (r) { fillEditor(r.data); }).fail(function (x) { toast(errMsg(x), true); });
		});

		$board.on('click', '.wac-act-comments', function () {
			commentNote = $(this).closest('.wac-note').data('id');
			$('#wac-comments-list').html('');
			openModal($comments);
			post('get_comments', { id: commentNote }).done(function (r) { $('#wac-comments-list').html(r.data.html); });
		});

		$('#wac-new-note').on('click', function () { fillEditor(null); });
	}

	/* ------------------------------- Editor ------------------------------- */
	function fillEditor(n) {
		var f = $('#wac-note-form')[0];
		if (!f) { return; }
		f.reset();
		f.id.value = n ? n.id : 0;
		$('#wac-editor-title').text(n ? T.editNote : T.newNote);
		if (n) {
			f.title.value = n.title;
			f.content.value = n.content;
			f.category.value = n.category;
			f.priority.value = n.priority;
			f.status.value = n.status;
			f.due_time.value = n.due_time || '00:00';
			f.is_pinned.checked = !!+n.pinned;
			$(f).find('input[name=color][value=' + n.color + ']').prop('checked', true);
		}
		if (window.wacDueDatePicker) { window.wacDueDatePicker.setValue(n ? n.due_j : ''); }
		openModal($editor);
	}

	$('#wac-note-form').on('submit', function (e) {
		e.preventDefault();
		var f = this;
		if (!$.trim(f.title.value)) { toast(T.titleRequired, true); f.title.focus(); return; }
		var $btn = $(f).find('[type=submit]').prop('disabled', true);
		post('save_note', {
			id: f.id.value,
			title: f.title.value,
			content: f.content.value,
			category: f.category.value,
			priority: f.priority.value,
			status: f.status.value,
			color: $(f).find('input[name=color]:checked').val(),
			due_date: f.due_date.value,
			due_time: f.due_time.value,
			is_pinned: f.is_pinned.checked ? 1 : 0
		}).done(function () {
			closeModal($editor);
			toast(T.saved);
			loadNotes();
		}).fail(function (x) { toast(errMsg(x), true); }).always(function () { $btn.prop('disabled', false); });
	});

	/* ------------------------------ Comments ------------------------------ */
	$('#wac-comment-send').on('click', function () {
		var $ta = $('#wac-comment-text');
		var txt = $.trim($ta.val());
		if (!txt || !commentNote) { return; }
		var $b = $(this).prop('disabled', true);
		post('add_comment', { id: commentNote, content: txt }).done(function (r) {
			$ta.val('');
			$('#wac-comments-list').html(r.data.html);
			loadNotes();
		}).fail(function (x) { toast(errMsg(x), true); }).always(function () { $b.prop('disabled', false); });
	});

	/* ------------------------- Modal close handlers ------------------------- */
	$(document).on('click', '[data-close]', function () { closeModal($(this).closest('.wac-modal')); });
	$(document).on('mousedown', '.wac-modal', function (e) { if (e.target === this) { closeModal($(this)); } });
	$(document).on('keydown', function (e) {
		if (e.key === 'Escape') {
			$('.wac-modal:visible').each(function () { closeModal($(this)); });
		}
	});

	/* ------------------------- @mention autocomplete ------------------------- */
	var $menu = $('<ul class="wac-mention-menu" role="listbox"></ul>').css({
		position: 'absolute', zIndex: 100003, margin: 0, padding: '4px', listStyle: 'none', display: 'none',
		background: '#fff', color: '#0f1f45', border: '1px solid #1a3673', borderRadius: '8px', maxHeight: '180px', overflow: 'auto', minWidth: '180px'
	}).appendTo('body');
	var mentionTarget = null;

	function hideMenu() { $menu.hide().empty(); mentionTarget = null; }

	$(document).on('input', '#wac-note-form textarea[name=content], #wac-comment-text', function () {
		var ta = this;
		var before = ta.value.slice(0, ta.selectionStart);
		var m = /(?:^|\s)@([\p{L}\p{N}_.\-]*)$/u.exec(before);
		if (!m || !D.users) { hideMenu(); return; }
		var q = m[1].toLowerCase();
		var list = D.users.filter(function (u) {
			return u.id !== D.userId && (u.login.toLowerCase().indexOf(q) === 0 || u.name.toLowerCase().indexOf(q) > -1);
		}).slice(0, 6);
		if (!list.length) { hideMenu(); return; }
		$menu.empty();
		list.forEach(function (u) {
			$('<li role="option" tabindex="-1"></li>').css({ padding: '6px 10px', cursor: 'pointer', borderRadius: '6px' })
				.text(u.name + '  (@' + u.login + ')').data('login', u.login)
				.on('mouseenter', function () { $(this).css('background', '#7ee0e0'); })
				.on('mouseleave', function () { $(this).css('background', ''); })
				.appendTo($menu);
		});
		var off = $(ta).offset();
		$menu.css({ top: off.top + $(ta).outerHeight() + 2, left: off.left, display: 'block' });
		mentionTarget = { ta: ta, query: m[1] };
	});

	$menu.on('mousedown', 'li', function (e) {
		e.preventDefault();
		if (!mentionTarget) { return; }
		var ta = mentionTarget.ta;
		var pos = ta.selectionStart;
		var start = pos - mentionTarget.query.length - 1;
		ta.value = ta.value.slice(0, start) + '@' + $(this).data('login') + ' ' + ta.value.slice(pos);
		var np = start + $(this).data('login').length + 2;
		ta.setSelectionRange(np, np);
		hideMenu();
		ta.focus();
	});
	$(document).on('click', function (e) { if (!$(e.target).closest('.wac-mention-menu, textarea').length) { hideMenu(); } });

	/* ---------------------------- Settings page ---------------------------- */
	$('#wac-settings-form').on('submit', function (e) {
		e.preventDefault();
		var f = this;
		post('save_settings', {
			calendar: $(f).find('input[name=calendar]:checked').val(),
			separator: f.separator.value,
			digits: f.digits.value,
			rate_limit: f.rate_limit.value,
			mentions: f.mentions.checked ? 1 : 0
		}).done(function () { toast(T.saved); }).fail(function (x) { toast(errMsg(x), true); });
	});

	/* --------------------------- Categories page --------------------------- */
	$('#wac-cat-form').on('submit', function (e) {
		e.preventDefault();
		var f = this;
		post('save_category', { label: f.label.value, slug: f.slug.value }).done(function () {
			toast(T.saved);
			window.location.reload();
		}).fail(function (x) { toast(errMsg(x), true); });
	});

	$(document).on('click', '.wac-cat-delete', function () {
		if (!window.confirm(T.confirmCat)) { return; }
		post('delete_category', { slug: $(this).closest('tr').data('slug') }).done(function () {
			window.location.reload();
		}).fail(function (x) { toast(errMsg(x), true); });
	});

	/* ------------------------- Dashboard: clear mentions ------------------------- */
	if ($('[data-mark-seen]').length && D.unseen > 0) {
		setTimeout(function () { post('mark_seen'); }, 2000);
	}
})(jQuery);
