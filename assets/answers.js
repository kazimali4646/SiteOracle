/* SiteOracle: sends the question and shows the answer with links to the pages it came from. */
(function () {
	'use strict';

	function render(out, data) {
		out.textContent = '';
		var p = document.createElement('p');
		p.className = 'siteoracle-answer';
		p.textContent = data.answer;
		out.appendChild(p);

		if (data.sources && data.sources.length) {
			var label = document.createElement('p');
			label.className = 'siteoracle-src-label';
			label.textContent = SITEORACLE.i18n.sources;
			var ul = document.createElement('ul');
			ul.className = 'siteoracle-src';
			data.sources.forEach(function (s) {
				var li = document.createElement('li');
				var a = document.createElement('a');
				a.href = s.url;
				a.textContent = s.title;
				li.appendChild(a);
				ul.appendChild(li);
			});
			out.appendChild(label);
			out.appendChild(ul);
		}
	}

	function message(out, text) {
		out.textContent = '';
		var p = document.createElement('p');
		p.className = 'siteoracle-note';
		p.textContent = text;
		out.appendChild(p);
	}

	document.querySelectorAll('.siteoracle').forEach(function (box) {
		var form = box.querySelector('.siteoracle-form');
		var input = box.querySelector('.siteoracle-q');
		var button = form.querySelector('button');
		var out = box.querySelector('.siteoracle-out');

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var q = input.value.trim();
			if (!q) {
				return;
			}
			button.disabled = true;
			message(out, SITEORACLE.i18n.thinking);

			fetch(SITEORACLE.url, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				credentials: 'omit',
				body: JSON.stringify({ question: q })
			})
				.then(function (r) {
					return r.json().then(function (body) {
						return { ok: r.ok, body: body };
					});
				})
				.then(function (res) {
					if (res.ok) {
						render(out, res.body);
					} else {
						message(out, (res.body && res.body.message) || SITEORACLE.i18n.error);
					}
				})
				.catch(function () {
					message(out, SITEORACLE.i18n.error);
				})
				.finally(function () {
					button.disabled = false;
				});
		});
	});
})();
