/**
 * Shaban OTP Verify - frontend widget.
 *
 * Finds the phone field of every form switched on in Settings (all five
 * supported form plugins are detected here, no per-plugin scripts), adds a
 * Verify button under it, and on success puts hidden token inputs in the form.
 */
(function () {
	'use strict';

	if (typeof WPOTP === 'undefined') return;
	var T = WPOTP.i18n;

	// Firebase sends the code from the browser; our server re-verifies the signed token (/verify-token).
	if (typeof firebase === 'undefined') return;
	var app = firebase.apps.length ? firebase.app() : firebase.initializeApp(WPOTP.firebase);
	var auth = firebase.auth(app);

	function post(path, body) {
		return fetch(WPOTP.restUrl + path, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(body)
		}).then(function (res) { return res.json(); });
	}

	// Same rule as WPOTP_Firebase::normalize_phone() in PHP.
	function normalizePhone(value) {
		var d = (value || '').replace(/\D/g, '').replace(/^0+/, '');
		return d.length > 10 && d.indexOf('91') === 0 ? d.slice(2) : d;
	}

	function isValidMobile(value, cc) {
		var d = normalizePhone(value);
		return cc === '+91' ? /^[6-9]\d{9}$/.test(d) : /^\d{6,14}$/.test(d);
	}

	/* ---------- which forms, which field ---------- */

	// key = settings key (enabled_<key>); id() must match what the Forms tab saves.
	var FORM_TYPES = [
		{ key: 'cf7',          sel: 'form.wpcf7-form',         id: function (f) { var i = f.querySelector('input[name="_wpcf7"]'); return i ? i.value : ''; } },
		{ key: 'elementor',    sel: 'form.elementor-form',     id: function (f) {
			// Elementor forms are identified by their Form Name; unnamed ones by page id.
			var name = f.getAttribute('name');
			var post = f.querySelector('input[name="post_id"]');
			return name || (post ? 'untitled-' + post.value : '');
		} }
	];

	function phoneField(form) {
		var tel = form.querySelector('input[type="tel"]');
		if (tel) return tel;
		// Fallback: a plain text input that is clearly a phone field.
		var inputs = form.querySelectorAll('input[type="text"]');
		for (var i = 0; i < inputs.length; i++) {
			var el = inputs[i];
			var label = el.id ? form.querySelector('label[for="' + el.id + '"]') : null;
			var hint = [el.placeholder, el.name, el.id, label ? label.textContent : ''].join(' ');
			if (/phone|mobile|whatsapp/i.test(hint)) return el;
		}
		return null;
	}

	/* ---------- the widget ---------- */

	function buildWidget(phoneInput, form, plugin, formId) {
		var wrapper = document.createElement('div');
		wrapper.className = 'wpotp-widget';
		wrapper.style.setProperty('--wpotp-brand', WPOTP.brandColor);
		wrapper.innerHTML =
			'<div class="wpotp-row">' +
				'<select class="wpotp-cc" style="display:none;"></select>' +
				'<button type="button" class="wpotp-send-btn"></button>' +
				'<span class="wpotp-status" aria-live="polite"></span>' +
			'</div>' +
			'<div class="wpotp-otp-row" style="display:none;">' +
				'<input type="text" class="wpotp-otp-input" inputmode="numeric" autocomplete="one-time-code" maxlength="8" />' +
				'<button type="button" class="wpotp-confirm-btn"></button>' +
				'<button type="button" class="wpotp-resend-btn" style="display:none;"></button>' +
			'</div>' +
			'<div class="wpotp-recaptcha-container"></div>';

		phoneInput.insertAdjacentElement('afterend', wrapper);

		var sendBtn     = wrapper.querySelector('.wpotp-send-btn');
		var confirmBtn  = wrapper.querySelector('.wpotp-confirm-btn');
		var resendBtn   = wrapper.querySelector('.wpotp-resend-btn');
		var otpRow      = wrapper.querySelector('.wpotp-otp-row');
		var otpInput    = wrapper.querySelector('.wpotp-otp-input');
		var statusEl    = wrapper.querySelector('.wpotp-status');
		var recaptchaEl = wrapper.querySelector('.wpotp-recaptcha-container');

		// Country picker only when the admin allows more than one country.
		var ccSelect = wrapper.querySelector('.wpotp-cc');
		ccSelect.setAttribute('aria-label', T.country);
		(WPOTP.countries || []).forEach(function (c) {
			var o = document.createElement('option');
			o.value = o.textContent = c;
			ccSelect.appendChild(o);
		});
		if ((WPOTP.countries || []).length > 1) ccSelect.style.display = '';
		function cc() { return ccSelect.value || WPOTP.defaultCountryCode; }

		// textContent / attributes: text is never parsed as HTML.
		sendBtn.textContent = WPOTP.buttonText;
		confirmBtn.textContent = T.confirm;
		resendBtn.textContent = T.resend;
		otpInput.setAttribute('placeholder', T.codePlaceholder);
		otpInput.setAttribute('aria-label', T.codePlaceholder);

		var confirmationResult = null;
		var recaptchaVerifier = null;
		var cooldownTimer = null;

		function setStatus(text, kind) {
			statusEl.textContent = text;
			statusEl.className = 'wpotp-status wpotp-status-' + (kind || 'info');
		}

		function ensureRecaptcha() {
			if (!recaptchaVerifier) {
				recaptchaVerifier = new firebase.auth.RecaptchaVerifier(recaptchaEl, { size: 'invisible' });
			}
			return recaptchaVerifier;
		}

		function startCooldown(seconds) {
			sendBtn.disabled = true;
			resendBtn.disabled = true;
			resendBtn.style.display = 'inline-block';
			var remaining = seconds;
			resendBtn.textContent = T.resend + ' (' + remaining + 's)';
			clearInterval(cooldownTimer);
			cooldownTimer = setInterval(function () {
				remaining--;
				if (remaining <= 0) {
					clearInterval(cooldownTimer);
					resendBtn.textContent = T.resend;
					resendBtn.disabled = false;
					sendBtn.disabled = false;
				} else {
					resendBtn.textContent = T.resend + ' (' + remaining + 's)';
				}
			}, 1000);
		}

		function friendlyError(error) {
			var code = (error && error.code) || '';
			if (code === 'auth/invalid-phone-number') return T.invalidPhone;
			if (code === 'auth/too-many-requests') return T.tooMany;
			if (code === 'auth/quota-exceeded') return T.quota;
			if (code === 'auth/unauthorized-domain') return T.unauthorizedDomain;
			return T.sendFailed + (code ? ' (' + code + ')' : '');
		}

		function sendOtp() {
			var national = normalizePhone(phoneInput.value);
			if (!isValidMobile(national, cc())) {
				setStatus(T.enterValid, 'error');
				return;
			}

			var e164 = cc() + national;
			sendBtn.disabled = true;
			setStatus(T.sending, 'info');

			auth.signInWithPhoneNumber(e164, ensureRecaptcha())
				.then(function (result) {
					confirmationResult = result;
					otpRow.style.display = 'flex';
					setStatus(T.sentTo + ' ' + e164, 'success');
					startCooldown(30);
				})
				.catch(function (error) {
					console.error('[WPOTP] send failed', error);
					sendBtn.disabled = false;
					setStatus(friendlyError(error), 'error');
					if (recaptchaVerifier) {
						recaptchaVerifier.render().then(function (id) {
							if (window.grecaptcha) window.grecaptcha.reset(id);
						});
					}
				});
		}

		function confirmOtp() {
			var code = (otpInput.value || '').trim();
			if (!/^\d{4,8}$/.test(code)) { setStatus(T.enterCode, 'error'); return; }
			if (!confirmationResult) { setStatus(T.requestNew, 'error'); return; }

			confirmBtn.disabled = true;
			setStatus(T.verifying, 'info');

			var checked = confirmationResult.confirm(code)
				.then(function (cred) { return cred.user.getIdToken(); })
				.then(function (idToken) {
					return post('/verify-token', { id_token: idToken, phone: normalizePhone(phoneInput.value), cc: cc(), form_plugin: plugin, form_id: formId });
				});

			checked
				.then(function (data) {
					if (!data.success) {
						setStatus(data.message || T.failed, 'error');
						confirmBtn.disabled = false;
						return;
					}
					onVerified(data.token);
				})
				.catch(function (error) {
					console.error('[WPOTP] confirm failed', error);
					confirmBtn.disabled = false;
					setStatus(T.invalidCode, 'error');
				});
		}

		// Elementor reads submitted fields as form_fields[...]; the others read plain names.
		function setHidden(name, value) {
			if (form.classList.contains('elementor-form')) name = 'form_fields[' + name + ']';
			var el = form.querySelector('input[name="' + name + '"]');
			if (!el) {
				el = document.createElement('input');
				el.type = 'hidden';
				el.name = name;
				form.appendChild(el);
			}
			el.value = value;
		}

		function onVerified(token) {
			setStatus(WPOTP.verifiedText, 'success');
			otpRow.style.display = 'none';
			sendBtn.style.display = 'none';
			phoneInput.setAttribute('readonly', 'readonly');
			ccSelect.disabled = true;
			phoneInput.classList.add('wpotp-field-verified');
			setHidden('wpotp_token', token);
			setHidden('wpotp_verified_phone', normalizePhone(phoneInput.value));
		}

		sendBtn.addEventListener('click', sendOtp);
		resendBtn.addEventListener('click', sendOtp);
		confirmBtn.addEventListener('click', confirmOtp);
		otpInput.addEventListener('keydown', function (e) {
			if (e.key === 'Enter') { e.preventDefault(); confirmOtp(); }
		});
	}

	/* ---------- scan now, and again whenever the page changes ---------- */

	function scan() {
		FORM_TYPES.forEach(function (type) {
			var on = (WPOTP.enabled && WPOTP.enabled[type.key]) || [];
			document.querySelectorAll(type.sel).forEach(function (form) {
				var id = String(type.id(form));
				if (on.indexOf('all') < 0 && on.indexOf(id) < 0) return;
				var input = phoneField(form);
				if (!input || input.dataset.wpotpDone) return; // not rendered yet, or already has a widget
				input.dataset.wpotpDone = '1';
				buildWidget(input, form, type.key, id);
			});
		});
	}

	var timer;
	function scheduleScan() { clearTimeout(timer); timer = setTimeout(scan, 100); }

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scan);
	else scan();

	// Popups, AJAX steps and Elementor widgets that render late.
	new MutationObserver(scheduleScan).observe(document.body, { childList: true, subtree: true });
})();
