@if(session('book_demo_submitted'))
<div class="alert alert-success position-fixed px-4 py-3 shadow"
	style="z-index: 1080; top: 1rem; left: 50%; transform: translateX(-50%); max-width: 90%;" role="alert"
	id="book-demo-flash">
	{{ session('book_demo_submitted') }}
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
	setTimeout(function() {
		var el = document.getElementById('book-demo-flash');
		if (el) el.remove();
	}, 5000);
});
</script>
@endif

<style>
#bookDemoModal.book-demo-modal-top {
	z-index: 10000010 !important;
}

#bookDemoModal.book-demo-modal-top .modal-dialog {
	z-index: 10000011 !important;
}

body.book-demo-modal-open .modal-backdrop {
	z-index: 10000009 !important;
}
</style>

<div class="modal fade book-demo-modal-top" id="bookDemoModal" tabindex="-1" aria-labelledby="bookDemoModalLabel"
	aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header border-0 pb-0">
				<span class="modal-title" id="bookDemoModalLabel">{{ __('main.book_demo') }}</span>
				<button type="button" class="btn-close" data-bs-dismiss="modal"
					aria-label="{{ __('main.Close') }}"></button>
			</div>
			<form action="{{ frontend_route('frontend.book_demo') }}" method="POST" id="bookDemoForm">
				<input type="hidden" name="_token" id="bookDemoCsrf" value="{{ !empty($hasSession) ? csrf_token() : '' }}">
				<div class="modal-body pt-2">
					<div class="mb-3">
						<label class="form-label"
							for="book-demo-clinic-name">{{ __('main.clinic_name') }}</label>
						<input type="text" class="form-control"
							id="book-demo-clinic-name" name="clinic_name"
							value="{{ old('clinic_name') }}" required
							maxlength="255"
							placeholder="{{ __('main.clinic_name') }}">
					</div>
					<div class="mb-3">
						<label class="form-label"
							for="book-demo-name">{{ __('main.name') }}</label>
						<input type="text" class="form-control" id="book-demo-name"
							name="name" value="{{ old('name') }}" required
							maxlength="255"
							placeholder="{{ __('main.name') }}">
					</div>
					<div class="mb-3">
						<label class="form-label"
							for="book-demo-email">{{ __('main.email') }}</label>
						<input type="email" class="form-control"
							id="book-demo-email" name="email"
							value="{{ old('email') }}" required
							maxlength="255"
							placeholder="{{ __('main.email') }}">
					</div>
					<div class="mb-0">
						<label class="form-label"
							for="book-demo-phone">{{ __('main.phone_number') }}</label>
						<input type="tel" class="form-control" id="book-demo-phone"
							name="phone" value="{{ old('phone') }}" required
							maxlength="50"
							placeholder="{{ __('main.phone_number') }}">
					</div>
					<div class="alert alert-danger mt-3 mb-0 {{ $errors->getBag('bookDemo')->isNotEmpty() ? '' : 'd-none' }}"
						id="bookDemoError" role="alert">
						<ul class="mb-0 ps-3" id="bookDemoErrorList">
							@foreach ($errors->getBag('bookDemo')->all() as
							$err)
							<li>{{ $err }}</li>
							@endforeach
						</ul>
					</div>
				</div>
				<div class="modal-footer border-0 pt-0">
					<button type="button"
						style="background:transparent!important;color:var(--theme-color,#3b82f6)!important;border-color:var(--theme-color,#3b82f6)!important;box-shadow:none!important;transform:none!important"
						class="th-btn th-border"
						data-bs-dismiss="modal">{{ __('main.Close') }}</button>
					<button type="submit"
						class="th-btn">{{ __('main.book_demo_submit') }}</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
	var modal = document.getElementById('bookDemoModal');
	if (!modal || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
		return;
	}

	var csrfInput = document.getElementById('bookDemoCsrf');
	var csrfPromise = null;

	function ensureCsrfToken() {
		if (csrfInput && csrfInput.value) {
			return Promise.resolve(csrfInput.value);
		}
		if (csrfPromise) {
			return csrfPromise;
		}
		var meta = document.querySelector('meta[name="csrf-token"]');
		if (meta && meta.getAttribute('content')) {
			if (csrfInput) {
				csrfInput.value = meta.getAttribute('content');
			}
			return Promise.resolve(meta.getAttribute('content'));
		}
		var urlMeta = document.querySelector('meta[name="csrf-token-url"]');
		var url = urlMeta ? urlMeta.getAttribute('content') : '/csrf-token';
		csrfPromise = fetch(url, {
			credentials: 'same-origin',
			headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function (res) {
			return res.json();
		}).then(function (data) {
			var token = data && data.token ? data.token : '';
			if (csrfInput) {
				csrfInput.value = token;
			}
			if (token) {
				var headMeta = document.querySelector('meta[name="csrf-token"]');
				if (!headMeta) {
					headMeta = document.createElement('meta');
					headMeta.setAttribute('name', 'csrf-token');
					document.head.appendChild(headMeta);
				}
				headMeta.setAttribute('content', token);
			}
			csrfPromise = null;
			return token;
		}).catch(function () {
			csrfPromise = null;
			return '';
		});
		return csrfPromise;
	}

	modal.addEventListener('show.bs.modal', function() {
		document.body.classList.add('book-demo-modal-open');
		ensureCsrfToken();
	});

	modal.addEventListener('hidden.bs.modal', function() {
		document.body.classList.remove('book-demo-modal-open');
	});

	var form = document.getElementById('bookDemoForm');
	var errorBox = document.getElementById('bookDemoError');
	var errorList = document.getElementById('bookDemoErrorList');
	var noLinksOrCodeMessage = @json(__('main.book_demo_no_links_or_code'));

	function decodeEntities(value) {
		var textarea = document.createElement('textarea');
		textarea.innerHTML = value;
		return textarea.value;
	}

	function looksLikeCode(value) {
		return /<\s*\/?\s*[a-z!?]/i.test(value)
			|| /<\?|%>|\{\{|}}|<%/.test(value)
			|| /javascript\s*:/i.test(value)
			|| /vbscript\s*:/i.test(value)
			|| /data\s*:\s*text\/html/i.test(value)
			|| /\bon[a-z]+\s*=/i.test(value)
			|| /\bhref\s*=/i.test(value)
			|| /`[^`]+`/.test(value)
			|| /\[[^\]]+\]\([^)]+\)/.test(value);
	}

	function looksLikeLink(value, allowEmailDomain) {
		if (/(?:https?|ftp)\s*:\s*\/\s*\//i.test(value) || /\bwww\s*\./i.test(value)) {
			return true;
		}
		if (/\b(?:bit\.ly|t\.me|wa\.me|tinyurl\.com|goo\.gl|cutt\.ly)\b/i.test(value)) {
			return true;
		}
		if (allowEmailDomain) {
			return false;
		}
		var tlds = 'com|net|org|info|biz|io|co|me|app|dev|xyz|ru|cn|uk|eg|sa|ae|us|de|fr|in|online|site|shop|store|link|click|top|club|pro|live|fun|icu|buzz|wang|cc|tv|ly|to';
		var domainPattern = new RegExp('\\b[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)*\\.(?:' + tlds + ')\\b', 'i');
		var obfuscatedPattern = new RegExp('\\b[a-z0-9-]+\\s*(?:\\[\\.\\]|\\(\\.\\)|\\(\\s*dot\\s*\\)|\\s+dot\\s+)\\s*(?:' + tlds + ')\\b', 'i');
		return domainPattern.test(value) || obfuscatedPattern.test(value);
	}

	function containsLinkOrCode(value, allowEmailDomain) {
		var raw = String(value || '').replace(/\0/g, '');
		var decoded = decodeEntities(raw);
		var candidates = [raw, decoded];
		try {
			candidates.push(decodeURIComponent(decoded));
		} catch (e) {}
		for (var i = 0; i < candidates.length; i++) {
			if (looksLikeCode(candidates[i]) || looksLikeLink(candidates[i], allowEmailDomain)) {
				return true;
			}
		}
		return false;
	}

	function showBookDemoErrors(messages) {
		if (!errorBox || !errorList) {
			return;
		}
		errorList.innerHTML = '';
		messages.forEach(function (message) {
			var item = document.createElement('li');
			item.textContent = message;
			errorList.appendChild(item);
		});
		errorBox.classList.remove('d-none');
	}

	function validateBookDemoForm() {
		var fields = [
			{ name: 'clinic_name', allowEmailDomain: false },
			{ name: 'name', allowEmailDomain: false },
			{ name: 'email', allowEmailDomain: true },
			{ name: 'phone', allowEmailDomain: false }
		];
		for (var i = 0; i < fields.length; i++) {
			var input = form.querySelector('[name="' + fields[i].name + '"]');
			if (input && containsLinkOrCode(input.value, fields[i].allowEmailDomain)) {
				showBookDemoErrors([noLinksOrCodeMessage]);
				input.focus();
				return false;
			}
		}
		return true;
	}

	if (form) {
		form.addEventListener('submit', function (event) {
			if (!validateBookDemoForm()) {
				event.preventDefault();
				return;
			}
			if (csrfInput && csrfInput.value) {
				return;
			}
			event.preventDefault();
			ensureCsrfToken().then(function (token) {
				if (!token) {
					return;
				}
				form.submit();
			});
		});
	}

	@if($errors->getBag('bookDemo')->isNotEmpty())
	new bootstrap.Modal(modal).show();
	@endif
});
</script>
