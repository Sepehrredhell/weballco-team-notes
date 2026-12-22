/**
 * WebAllCo Jalali date picker — vanilla JS, no dependencies.
 * Usage: new WacJalaliDatePicker(input, { onSelect(jalali, gregorian){}, shortcuts: true, today: '1403/08/15' })
 * Auto-initialises every input.wac-datepicker and exposes window.wacDueDatePicker for #wac-due-date.
 */
(function () {
	'use strict';

	var cfg = window.wacData || {};
	var MONTHS = cfg.jalaliMonths || ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
	var WEEKDAYS = cfg.jalaliWeekdays || ['شنبه', 'یک‌شنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنج‌شنبه', 'جمعه'];
	var I18N = cfg.i18n || {};
	var FA = '۰۱۲۳۴۵۶۷۸۹';

	/* ---------- Calendar math (same algorithm as PHP Jalali class) ---------- */
	function g2j(gy, gm, gd) {
		var gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
		var gy2 = gm > 2 ? gy + 1 : gy;
		var days = 355666 + 365 * gy + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + gdm[gm - 1];
		var jy = -1595 + 33 * Math.floor(days / 12053);
		days %= 12053;
		jy += 4 * Math.floor(days / 1461);
		days %= 1461;
		if (days > 365) {
			jy += Math.floor((days - 1) / 365);
			days = (days - 1) % 365;
		}
		var jm, jd;
		if (days < 186) {
			jm = 1 + Math.floor(days / 31);
			jd = 1 + (days % 31);
		} else {
			jm = 7 + Math.floor((days - 186) / 30);
			jd = 1 + ((days - 186) % 30);
		}
		return [jy, jm, jd];
	}

	function j2g(jy, jm, jd) {
		jy += 1595;
		var days = -355668 + 365 * jy + Math.floor(jy / 33) * 8 + Math.floor(((jy % 33) + 3) / 4) + jd + (jm < 7 ? (jm - 1) * 31 : (jm - 7) * 30 + 186);
		var gy = 400 * Math.floor(days / 146097);
		days %= 146097;
		if (days > 36524) {
			days--;
			gy += 100 * Math.floor(days / 36524);
			days %= 36524;
			if (days >= 365) { days++; }
		}
		gy += 4 * Math.floor(days / 1461);
		days %= 1461;
		if (days > 365) {
			gy += Math.floor((days - 1) / 365);
			days = (days - 1) % 365;
		}
		var gd = days + 1;
		var leap = (gy % 4 === 0 && gy % 100 !== 0) || gy % 400 === 0;
		var sal = [0, 31, leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
		var gm;
		for (gm = 0; gm < 13 && gd > sal[gm]; gm++) { gd -= sal[gm]; }
		return [gy, gm, gd];
	}

	function isLeap(jy) {
		var g = j2g(jy, 12, 30);
		var b = g2j(g[0], g[1], g[2]);
		return b[0] === jy && b[1] === 12 && b[2] === 30;
	}

	function daysIn(jy, jm) {
		if (jm <= 6) { return 31; }
		if (jm <= 11) { return 30; }
		return isLeap(jy) ? 30 : 29;
	}

	/** 0 = Saturday … 6 = Friday for a Jalali date */
	function weekdayIndex(jy, jm, jd) {
		var g = j2g(jy, jm, jd);
		return (new Date(Date.UTC(g[0], g[1] - 1, g[2])).getUTCDay() + 1) % 7;
	}

	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function toFa(s) { return String(s).replace(/\d/g, function (d) { return FA.charAt(d); }); }
	function toEn(s) { return String(s).replace(/[۰-۹]/g, function (d) { return FA.indexOf(d); }).replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; }); }
	function digits(s) { return cfg.digits === 'en' ? String(s) : toFa(s); }

	function parseJalali(str) {
		var m = /^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})$/.exec(toEn(String(str || '').trim()));
		if (!m) { return null; }
		var y = +m[1], mo = +m[2], d = +m[3];
		if (y < 1300 || y > 1500 || mo < 1 || mo > 12 || d < 1 || d > daysIn(y, mo)) { return null; }
		return [y, mo, d];
	}

	function todayParts() {
		var g = /^(\d{4})-(\d{2})-(\d{2})$/.exec(cfg.todayGregorian || '');
		var d = g ? new Date(Date.UTC(+g[1], +g[2] - 1, +g[3])) : new Date();
		if (!g) { d = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate())); }
		return d;
	}

	function addDays(days) {
		var d = todayParts();
		d.setUTCDate(d.getUTCDate() + days);
		return g2j(d.getUTCFullYear(), d.getUTCMonth() + 1, d.getUTCDate());
	}

	/* ---------------------------- Picker ---------------------------- */
	function Picker(input, opts) {
		this.input = input;
		this.opts = Object.assign({ format: 'Y/m/d', shortcuts: true, onSelect: null }, opts || {});
		this.wrap = input.closest('.wac-datepicker-wrap') || input.parentNode;
		this.clearBtn = this.wrap.querySelector('.wac-datepicker-clear');
		this.selected = null;
		var t = todayParts();
		this.today = g2j(t.getUTCFullYear(), t.getUTCMonth() + 1, t.getUTCDate());
		this.view = { y: this.today[0], m: this.today[1] };
		this.build();
		this.bind();
	}

	Picker.prototype.build = function () {
		this.pop = document.createElement('div');
		this.pop.className = 'wac-dp';
		this.pop.hidden = true;
		this.pop.setAttribute('role', 'dialog');
		this.pop.setAttribute('aria-label', 'تقویم شمسی');
		this.wrap.appendChild(this.pop);
		this.pop.style.top = '100%';
		this.pop.style.insetInlineStart = '0';
		this.pop.style.marginTop = '4px';
	};

	Picker.prototype.bind = function () {
		var self = this;
		this.input.addEventListener('click', function () { self.toggle(); });
		this.input.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); self.toggle(); }
		});
		if (this.clearBtn) { this.clearBtn.addEventListener('click', function () { self.clear(); }); }
		document.addEventListener('click', function (e) {
			if (self.pop.hidden) { return; }
			if (e.target && e.target.nodeType === 1 && e.target.isConnected === false) { return; }
			if (!self.wrap.contains(e.target)) { self.close(); }
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !self.pop.hidden) { self.close(); self.input.focus(); }
		});
		this.pop.addEventListener('click', function (e) {
			var t = e.target.closest('button');
			if (!t) { return; }
			e.preventDefault();
			e.stopPropagation();
			if (t.dataset.nav) { self.nav(+t.dataset.nav); }
			else if (t.dataset.day) { self.pick([self.view.y, self.view.m, +t.dataset.day]); }
			else if (t.dataset.quick) { self.quick(t.dataset.quick); }
		});
	};

	Picker.prototype.render = function () {
		var y = this.view.y, m = this.view.m, html = '';
		html += '<div class="wac-dp-head">' +
			'<button type="button" class="wac-dp-nav" data-nav="-1" aria-label="ماه قبل">›</button>' +
			'<span class="wac-dp-title">' + MONTHS[m - 1] + ' ' + digits(y) + '</span>' +
			'<button type="button" class="wac-dp-nav" data-nav="1" aria-label="ماه بعد">‹</button></div>';
		html += '<div class="wac-dp-grid">';
		for (var w = 0; w < 7; w++) { html += '<span class="wac-dp-dow" title="' + WEEKDAYS[w] + '">' + WEEKDAYS[w].charAt(0) + '</span>'; }
		var offset = weekdayIndex(y, m, 1), n = daysIn(y, m), i;
		for (i = 0; i < offset; i++) { html += '<button type="button" class="wac-dp-day" disabled></button>'; }
		for (var d = 1; d <= n; d++) {
			var cls = 'wac-dp-day';
			if ((offset + d - 1) % 7 === 6) { cls += ' is-friday'; }
			if (this.today[0] === y && this.today[1] === m && this.today[2] === d) { cls += ' is-today'; }
			if (this.selected && this.selected[0] === y && this.selected[1] === m && this.selected[2] === d) { cls += ' is-selected'; }
			html += '<button type="button" class="' + cls + '" data-day="' + d + '">' + digits(d) + '</button>';
		}
		html += '</div>';
		if (this.opts.shortcuts) {
			html += '<div class="wac-dp-quick">' +
				'<button type="button" data-quick="today">' + (I18N.today || 'امروز') + '</button>' +
				'<button type="button" data-quick="tomorrow">' + (I18N.tomorrow || 'فردا') + '</button>' +
				'<button type="button" data-quick="week">' + (I18N.nextWeek || 'هفته آینده') + '</button>' +
				'<button type="button" data-quick="clear">' + (I18N.clear || 'پاک کردن') + '</button></div>';
		}
		this.pop.innerHTML = html;
	};

	Picker.prototype.nav = function (dir) {
		var m = this.view.m + dir, y = this.view.y;
		if (m < 1) { m = 12; y--; }
		if (m > 12) { m = 1; y++; }
		this.view = { y: y, m: m };
		this.render();
	};

	Picker.prototype.open = function () {
		var s = this.selected || this.today;
		this.view = { y: s[0], m: s[1] };
		this.render();
		this.pop.hidden = false;
	};
	Picker.prototype.close = function () { this.pop.hidden = true; };
	Picker.prototype.toggle = function () { if (this.pop.hidden) { this.open(); } else { this.close(); } };

	Picker.prototype.format = function (p) {
		var sep = this.opts.format.indexOf('-') > -1 ? '-' : (this.opts.format.indexOf('.') > -1 ? '.' : '/');
		return digits(p[0] + sep + pad(p[1]) + sep + pad(p[2]));
	};

	Picker.prototype.pick = function (p, silent) {
		this.selected = p;
		var g = j2g(p[0], p[1], p[2]);
		var gStr = g[0] + '-' + pad(g[1]) + '-' + pad(g[2]);
		this.input.value = this.format(p);
		this.input.dataset.gregorian = gStr;
		this.input.title = gStr;
		this.close();
		if (!silent) {
			this.input.dispatchEvent(new Event('change', { bubbles: true }));
			if (typeof this.opts.onSelect === 'function') { this.opts.onSelect(p.join('/'), gStr); }
		}
	};

	Picker.prototype.quick = function (k) {
		if (k === 'clear') { this.clear(); return; }
		this.pick(addDays(k === 'today' ? 0 : (k === 'tomorrow' ? 1 : 7)));
	};

	Picker.prototype.clear = function () {
		this.selected = null;
		this.input.value = '';
		this.input.dataset.gregorian = '';
		this.input.title = '';
		this.close();
		this.input.dispatchEvent(new Event('change', { bubbles: true }));
		if (typeof this.opts.onSelect === 'function') { this.opts.onSelect('', ''); }
	};

	/** Set from a Jalali string (e.g. "1403/08/15"); empty clears silently. */
	Picker.prototype.setValue = function (jalali) {
		var p = parseJalali(jalali);
		if (p) { this.pick(p, true); } else {
			this.selected = null;
			this.input.value = '';
			this.input.dataset.gregorian = '';
			this.input.title = '';
		}
	};

	window.WacJalaliDatePicker = Picker;
	window.WacJalali = { g2j: g2j, j2g: j2g, isLeap: isLeap, daysIn: daysIn, parse: parseJalali };

	function init() {
		var pickers = [];
		document.querySelectorAll('input.wac-datepicker').forEach(function (el) {
			var p = new Picker(el, { format: 'Y/m/d', shortcuts: true });
			pickers.push(p);
			if (el.id === 'wac-due-date') { window.wacDueDatePicker = p; }
		});
		window.wacPickers = pickers;
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
