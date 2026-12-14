<style>
.clean-admin-header {
	gap: 12px;
	min-height: 66px;
	border-bottom: 1px solid #eef1f7;
	position: fixed !important;
	top: 0;
	left: 0;
	right: 0;
	z-index: 1039;
	width: 100%;
	box-sizing: border-box;
}

.clean-admin-header .header-start,
.clean-admin-header .header-end {
	display: flex;
	align-items: center;
	gap: 10px;
	min-width: 0;
}

.clean-admin-header .header-end {
	margin-inline-start: auto;
	flex-shrink: 0;
}

.clean-admin-header .logo {
	margin: 0;
	min-width: 0;
}

.clean-admin-header #toggle_btn,
.clean-admin-header #mobile_btn,
.clean-admin-header .mobile-user-menu > a {
	width: 38px;
	height: 38px;
	border-radius: 10px;
	background: #eef3ff;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	flex: 0 0 38px;
	position: static !important;
	top: auto !important;
	left: auto !important;
	right: auto !important;
	padding: 0 !important;
	line-height: 1 !important;
	height: 38px !important;
	width: 38px !important;
	color: #3557a8 !important;
	z-index: 1;
}

.clean-admin-header #toggle_btn img,
.clean-admin-header #mobile_btn img {
	width: 18px;
	height: 18px;
}

.clean-admin-header .user-menu {
	margin: 0;
	gap: 10px;
	align-items: center;
}

.clean-admin-header .user-link {
	gap: 10px;
	padding: 4px 8px;
	border-radius: 12px;
}

.clean-admin-header .mobile-user-menu {
	display: none;
	position: static !important;
	top: auto !important;
	left: auto !important;
	right: auto !important;
	width: auto !important;
	height: auto !important;
	line-height: 1 !important;
	padding: 0 !important;
	text-align: inherit !important;
	color: inherit !important;
	z-index: 1;
}

.clean-admin-header .mobile-user-menu > a {
	font-size: 18px;
}

.clean-admin-header .mobile-language-switch {
	display: none;
}

@media (min-width: 992px) {
	.clean-admin-header #mobile_btn {
		display: none !important;
	}

	.clean-admin-header .mobile-user-menu,
	.clean-admin-header .mobile-language-switch {
		display: none !important;
	}
}

@media (max-width: 991.98px) {
	.clean-admin-header {
		gap: 8px;
		padding-inline: 10px !important;
		overflow: visible;
	}

	.clean-admin-header .header-start,
	.clean-admin-header .header-end {
		gap: 8px;
		height: 100%;
	}

	.clean-admin-header #toggle_btn {
		display: none !important;
	}

	.clean-admin-header #mobile_btn {
		display: inline-flex !important;
	}

	.clean-admin-header .user-menu {
		display: none !important;
	}

	.clean-admin-header .mobile-user-menu {
		display: inline-flex !important;
		align-items: center;
	}

	.clean-admin-header .mobile-language-switch {
		display: inline-flex !important;
		align-items: center;
	}

	.clean-admin-header .logo {
		max-width: min(42vw, 160px);
		max-height: 44px !important;
		height: 44px !important;
		padding: 4px 8px !important;
	}

	.clean-admin-header .logo img {
		width: 28px !important;
		height: 28px !important;
	}

	.clean-admin-header .logo span {
		font-size: 14px;
		max-width: 88px;
	}
}

@media (max-width: 420px) {
	.clean-admin-header .logo span {
		display: none;
	}

	.clean-admin-header .logo {
		width: 44px !important;
		min-width: 44px;
		padding: 4px !important;
		justify-content: center;
	}

	.clean-admin-header #mobile_btn,
	.clean-admin-header .mobile-user-menu > a {
		width: 36px !important;
		height: 36px !important;
		flex-basis: 36px;
		min-width: 36px;
	}

	.clean-admin-header .mobile-language-switch .nav-link {
		min-width: 48px;
		height: 36px;
		padding: 4px 7px !important;
		font-size: 11px;
	}
}
</style>
<div class="header no-print clean-admin-header d-flex align-items-center justify-content-between px-3">
	<div class="header-start">
		<a id="mobile_btn" class="mobile_btn" href="#sidebar" aria-label="Open menu">
			<img src="/assets/img/icons/bar-icon.svg" alt="">
		</a>
		<a id="toggle_btn" href="javascript:void(0);" aria-label="Toggle sidebar">
			<img src="/assets/img/icons/bar-icon.svg" alt="">
		</a>
		<a href="{{ route('admin.dashboard') }}" class="logo">
			<img src="/media/logo/logo_header.png" width="42" height="42" alt="">
			<span>{{ trans('admin.takafol_title') }}</span>
		</a>
	</div>

	<div class="header-end">
		<ul class="nav user-menu">
			<li class="nav-item dropdown has-arrow user-profile-list">
				<a href="#" class="dropdown-toggle nav-link user-link" data-bs-toggle="dropdown">
					<div class="user-names">
						<h5>{{ auth()->user()->name ?? null }}</h5>
						@if(auth()->user()->app_type == 3)
							<span>@lang('admin.doctor_account')</span>
						@else
							<span>{{ \App\Models\Clinic::app_type_account(auth()->user()->app_type) }}</span>
						@endif
					</div>
					<span class="user-img">
						<img src="{{ auth()->user()->image ?? null }}" alt="Admin">
					</span>
				</a>
				<div class="dropdown-menu">
					<a class="dropdown-item" href="{{ route('profile') }}">@lang('admin.doctor.personal_information')</a>
					<a class="dropdown-item" href="{{ route('admin.logout') }}">@lang('admin.Sign out')</a>
				</div>
			</li>
			<li class="nav-item desktop-language-switch">
				@if(\Illuminate\Support\Facades\Session::get('lang') == 'en' || app()->getLocale() == 'en')
					<a href="{{ URL::to('changeLanguageAdmin','ar') }}" class="hasnotifications nav-link"
						aria-label="Change language to Arabic">
						<i class="fa-solid fa-globe"></i>
						<img src="/assets/img/ar.png" alt="">
						<span>AR</span>
					</a>
				@else
					<a href="{{ URL::to('changeLanguageAdmin','en') }}" class="hasnotifications nav-link"
						aria-label="Change language to English">
						<i class="fa-solid fa-globe"></i>
						<img src="/assets/img/en.jpg" alt="">
						<span>EN</span>
					</a>
				@endif
			</li>
		</ul>

		<div class="mobile-language-switch">
			@if(\Illuminate\Support\Facades\Session::get('lang') == 'en' || app()->getLocale() == 'en')
				<a href="{{ URL::to('changeLanguageAdmin','ar') }}" class="hasnotifications nav-link"
					aria-label="Change language to Arabic">
					<i class="fa-solid fa-globe"></i>
					<img src="/assets/img/ar.png" alt="">
					<span>AR</span>
				</a>
			@else
				<a href="{{ URL::to('changeLanguageAdmin','en') }}" class="hasnotifications nav-link"
					aria-label="Change language to English">
					<i class="fa-solid fa-globe"></i>
					<img src="/assets/img/en.jpg" alt="">
					<span>EN</span>
				</a>
			@endif
		</div>

		<div class="dropdown mobile-user-menu">
			<a href="#" class="dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"
				aria-label="Account menu">
				<i class="fa-solid fa-ellipsis-vertical"></i>
			</a>
			<div class="dropdown-menu dropdown-menu-end">
				<a class="dropdown-item" href="{{ route('profile') }}">@lang('admin.doctor.personal_information')</a>
				<a class="dropdown-item" href="{{ route('admin.logout') }}">@lang('admin.Sign out')</a>
			</div>
		</div>
	</div>
</div>
