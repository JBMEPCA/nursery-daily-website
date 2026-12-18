/* Inspection Watch sign-up. See inc/inspection-watch.php. */
(function () {
	var STORE = 'ndInspectionWatch';
	var root = document.documentElement;
	var form = document.querySelector('.iw-form');

	// Private windows can refuse storage. Then the emailed link still works.
	function saved(value) {
		try {
			if (value === null) { localStorage.removeItem(STORE); }
			else if (value) { localStorage.setItem(STORE, value); }
			return localStorage.getItem(STORE);
		} catch (e) { return null; }
	}

	function post(path, data) {
		return fetch(window.ndInspectionWatch.url + path, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(data)
		}).then(function (r) { return r.json(); });
	}

	var key = saved();

	if (!form) {
		// An opened edition: remember this browser, once.
		var pass = new URLSearchParams(location.search).get('pass');
		if (pass && !key) {
			post('remember', { key: pass }).then(function (d) { if (d.ok) { saved(d.key); } }).catch(function () {});
		}
		return;
	}

	if (key) {
		post('open', { key: key })
			.then(function (d) {
				if (d.ok && d.html) { document.querySelector('main.iw').outerHTML = d.html; }
				else if (!d.ok) { saved(null); }
			})
			.catch(function () {})
			.then(function () { root.classList.remove('iw-returning'); });
	}

	var input = form.querySelector('input[name="email"]');
	var button = form.querySelector('button');
	var msg = form.querySelector('.iw-form__msg');
	var label = button.textContent;
	var lock = document.querySelector('.iw-lock');
	var title = document.getElementById('iw-lock-title');

	lock.querySelector('.iw-lock__behind').addEventListener('click', function () { input.focus(); });
	document.querySelectorAll('a[href="#get-it"]').forEach(function (a) {
		a.addEventListener('click', function () { setTimeout(function () { input.focus({ preventScroll: true }); }, 300); });
	});

	function say(text, ok) {
		msg.textContent = text;
		form.classList.toggle('is-done', ok);
		form.classList.toggle('is-error', !ok);
	}

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		if (!input.value || input.value.indexOf('@') === -1) {
			say('Please enter your email address.', false);
			input.focus();
			return;
		}
		button.disabled = true;
		button.textContent = 'Sending…';
		post('link', { email: input.value, website: form.elements.website.value })
			.then(function (data) {
				say(data.message || 'Something went wrong. Please try again.', !!data.ok);
				if (data.ok) {
					title.textContent = 'Check your inbox';
					lock.classList.add('is-sent');
				}
			})
			.catch(function () { say('Could not reach the server. Email ' + window.ndInspectionWatch.email + ' and we will send it to you.', false); })
			.then(function () {
				button.disabled = false;
				button.textContent = label;
			});
	});
})();
