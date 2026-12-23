/* Frost theme for Question2Answer. Everything here is an extra: pages work without it. */
(function () {
	'use strict';

	var root = document.documentElement;
	var $1 = function (s, el) { return (el || document).querySelector(s); };
	var $$ = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };
	var calm = window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches;
	var main = $1('.qa-main'), words = main ? main.dataset : {};

	/* Open the answer form: Q2A keeps it closed until its own Answer button is used */
	function answer() {
		var form = $1('#anew'), button = document.getElementById('q_doanswer');
		if (!form) return;
		if (form.offsetParent === null && button && !form.qa_disabled) button.click();
		form.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'center' });
		var field = $1('textarea', form);
		if (field && field.offsetParent) field.focus({ preventScroll: true });
	}

	/* Copying: the newer way needs https, so there is an older one behind it */
	function copy(text, label, before) {
		function done(ok) {
			label.textContent = ok ? words.copied : words.notCopied;
			setTimeout(function () { label.textContent = before; }, 1500);
		}
		function older() {
			var box = document.createElement('textarea'), ok = false;
			box.value = text;
			box.style.cssText = 'position:fixed;opacity:0';
			document.body.appendChild(box);
			box.select();
			try { ok = document.execCommand('copy'); } catch (e) { /* not allowed */ }
			box.remove();
			done(ok);
		}
		if (navigator.clipboard) navigator.clipboard.writeText(text).then(function () { done(true); }, older);
		else older();
	}

	document.addEventListener('click', function (e) {
		var on = function (s) { return e.target.closest(s); }, b;

		if (on('[data-fr-mode]')) {
			root.dataset.mode = root.dataset.mode === 'dark' ? 'light' : 'dark';
			try { localStorage.setItem('frost-mode', root.dataset.mode); } catch (x) { /* private browsing */ }
		}
		if ((b = on('[data-fr-menu]'))) b.setAttribute('aria-expanded', root.classList.toggle('fr-open') ? 'true' : 'false');
		if (on('[data-fr-answer]')) answer();
		if ((b = on('.fr-copy'))) copy($1('pre', b.parentNode).textContent.replace(/\n$/, ''), b, words.copy);
		if ((b = on('.fr-link')) && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
			e.preventDefault();
			var label = $1('span', b);
			if (!b.dataset.word) b.dataset.word = label.textContent;
			copy(b.href, label, b.dataset.word);
		}
	});

	/* The menu stays in view on wide screens; the ask button follows on phones */
	var nav = $1('.fr-nav'), head = $1('.qa-header');
	function moved() {
		if (nav) root.classList.toggle('fr-stuck', innerWidth > 960 && scrollY > 0 && nav.getBoundingClientRect().top <= 0);
		if (head) root.classList.toggle('fr-far', scrollY > head.offsetHeight);
	}
	addEventListener('scroll', moved, { passive: true });
	addEventListener('resize', moved);
	moved();

	/* No floating ask button while someone is writing an answer or a comment */
	function busy() {
		root.classList.toggle('fr-busy', $$('.qa-a-form form, .qa-c-form form').some(function (f) { return f.offsetParent !== null; }));
	}

	/* A copy button on every code block, also in answers and comments added later */
	function copies() {
		$$('.qa-post-content pre, .qa-c-item-content pre', main).forEach(function (pre) {
			if (pre.parentNode.classList.contains('fr-code')) return;
			var box = document.createElement('div'), button = document.createElement('button');
			box.className = 'fr-code';
			button.type = 'button';
			button.className = 'fr-copy';
			button.textContent = words.copy;
			pre.parentNode.insertBefore(box, pre);
			box.append(pre, button);
		});
	}
	if (main) {
		copies();
		busy();
		if (window.MutationObserver) {
			new MutationObserver(copies).observe(main, { childList: true, subtree: true });
			new MutationObserver(busy).observe(main, { childList: true, subtree: true, attributes: true, attributeFilter: ['style'] });
		}
	}

	/* Sorting answers, when all of them are on this page */
	var list = $1('#a_list'), title = $1('#a_list_title');
	var items = function () { return $$('.qa-a-list-item', list).filter(function (a) { return a.parentNode === list; }); };
	var orders = {
		best: function (a, b) { return b.classList.contains('fr-best') - a.classList.contains('fr-best') || b.dataset.votes - a.dataset.votes || a.dataset.time - b.dataset.time; },
		newest: function (a, b) { return b.dataset.time - a.dataset.time; },
		oldest: function (a, b) { return a.dataset.time - b.dataset.time; }
	};
	function sort(name) { items().sort(orders[name]).forEach(function (a) { list.appendChild(a); }); }
	if (list && title && !$1('.qa-page-links') && items().length > 1) {
		var now = items(), pick = document.createElement('select');
		var same = function (name) { return now.slice().sort(orders[name]).every(function (a, i) { return a === now[i]; }); };
		pick.className = 'fr-sort';
		pick.setAttribute('aria-label', words.sortAnswers);
		[['best', words.bestFirst], ['newest', words.newest], ['oldest', words.oldest]].forEach(function (o) { pick.add(new Option(o[1], o[0])); });
		pick.value = same('best') ? 'best' : same('oldest') ? 'oldest' : same('newest') ? 'newest' : 'best';
		pick.addEventListener('change', function () { sort(pick.value); });
		title.parentNode.insertBefore(pick, list);
	}

	if (list && window.MutationObserver) {
		/* Choosing a best answer also changes the other answers, so reload once it is saved */
		var best = function () { return $$('.fr-best', list).map(function (a) { return a.id; }).join(); }, before = best();
		new MutationObserver(function () {
			var next = best(), form = $1('#anew');
			if (form && form.qa_disabled) form.classList.add('fr-answered'); // no second invitation to answer
			if (next !== before) {
				before = next;
				location.reload();
			}
		}).observe(list, { childList: true });
	}

	/* Keep the chosen tab in view on narrow screens */
	$$('.qa-nav-sub-list').forEach(function (tabs) {
		var on = $1('.qa-nav-sub-selected', tabs);
		if (on && tabs.scrollWidth > tabs.clientWidth) tabs.scrollLeft += on.getBoundingClientRect().left - tabs.getBoundingClientRect().left - 40;
	});

	/* The editor writes in its own small page, so give that page the dark colours too, and keep pictures in shape */
	function inkEditors() {
		var c = window.CKEDITOR, look = getComputedStyle(root), dark = root.dataset.mode === 'dark';
		if (!c) return;
		var hex = function (name) { return look.getPropertyValue(name); };
		Object.keys(c.instances).forEach(function (key) {
			var doc = c.instances[key].document && c.instances[key].document.$, style;
			if (!doc || !doc.head) return;
			style = doc.getElementById('fr-ink');
			if (!style) {
				style = doc.createElement('style');
				style.id = 'fr-ink';
				doc.head.appendChild(style);
			}
			style.textContent = 'body{font-size:15px}img{max-width:100%;object-fit:contain}img[style*=width],img[width]{height:auto!important}' + (dark ? 'html{color-scheme:dark}html,body{background:' + hex('--sheet') + '!important;color:' + hex('--ink') +
				'!important}a{color:' + getComputedStyle($1('.qa-main a') || root).color + '}' : '');
		});
	}
	function watchEditors() {
		var c = window.CKEDITOR, add = function (editor) { editor.on('contentDom', inkEditors); };
		if (!c) return;
		Object.keys(c.instances).forEach(function (key) { add(c.instances[key]); });
		c.on('instanceCreated', function (e) { add(e.editor); });
		c.on('instanceReady', inkEditors);
		inkEditors();
		new MutationObserver(inkEditors).observe(root, { attributes: true, attributeFilter: ['data-mode'] });
	}
	if (document.readyState === 'complete') watchEditors();
	else window.addEventListener('load', watchEditors);
})();
