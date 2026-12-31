@php
$navAppType = (int) (auth()->user()->app_type ?? 0);
$isClinicAdminNav = in_array($navAppType, [1, 7, 11], true);
@endphp
<div class="sidebar no-print" id="sidebar">
	<div class="sidebar-inner slimscroll">
		<div id="sidebar-menu" class="sidebar-menu">
			<ul>


				@if($isClinicAdminNav)
				<li class="clinic-nav-section"><span>@lang('main.sb_main')</span></li>
				@endif

				{{-- Shared top links (skip for reception — rebuilt with sections below) --}}
				@if(!in_array($navAppType, [2, 5, 4, 25, 26], true)
					&& (!$isClinicAdminNav || auth()->user()->can('dashboards.access.clinic'))
					&& ($navAppType !== 6 || auth()->user()->can('dashboards.access.platform')))
				<li><a href="{{ route('admin.dashboard') }}"><span
							class="menu-side clinic-admin-menu-icon"><i
								class="fa-solid fa-gauge-high"></i></span>
						<span>@lang('admin.dashboard')</span></a></li>
				@endif
				@if($navAppType !== 2)
				<li><a href="{{ route('profile') }}"><span
							class="menu-side clinic-admin-menu-icon"><i
								class="fa-solid fa-user-gear"></i></span>
						<span>@lang('admin.doctor.personal_information')</span></a>
				</li>
				@endif

				@if(!in_array($navAppType, [2, 6], true))
				@can('notifications.view')
				<li><a href="{{ route('notifications') }}"><span
							class="menu-side clinic-admin-menu-icon"><i
								class="fa-solid fa-bell"></i></span>
						<span>@lang('admin.doctor.Notifications')</span></a></li>
				@endcan
				@endif

				{{-- Clinic access control --}}
				@if($isClinicAdminNav)
				@if(auth()->user()->can('staff.view') || auth()->user()->can('roles.view'))
				<li class="clinic-nav-section"><span>@lang('main.sb_access')</span></li>
				@endif
				@can('staff.view')
				<li class="{{ request()->routeIs('clinic.staff.*') ? 'active' : '' }}">
					<a href="{{ route('clinic.staff.index') }}"><span
							class="menu-side clinic-admin-menu-icon"><i
								class="fa fa-users"></i></span>
						<span>{{ __('authz.clinic_staff') }}</span></a>
				</li>
				@endcan
				@can('roles.view')
				<li class="{{ request()->routeIs('clinic.roles.*') ? 'active' : '' }}">
					<a href="{{ route('clinic.roles.index') }}"><span
							class="menu-side clinic-admin-menu-icon"><i
								class="fa fa-shield"></i></span>
						<span>{{ __('authz.clinic_roles') }}</span></a>
				</li>
				@endcan
				@can('activity_logs.view')
				<li class="{{ request()->routeIs('clinic.activity-logs.*') ? 'active' : '' }}">
					<a href="{{ route('clinic.activity-logs.index') }}"><span
							class="menu-side clinic-admin-menu-icon"><i
								class="fa fa-history"></i></span>
						<span>{{ __('activity_logs.title') }}</span></a>
				</li>
				@endcan
				@endif

				{{-- Platform access control (top of sidebar for super admin) --}}
				@if($navAppType === 6)
				@can('platform_admins.view')
				<li><a href="{{ route('users') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/menu-icon-02.svg"
								alt=""></span>
						<span>@lang('authz.platform_admins')</span></a></li>
				@endcan
				@can('roles.view')
				<li><a href="{{ route('roles.index') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/personal_information.png"
								alt=""></span>
						<span>@lang('authz.platform_roles')</span></a></li>
				@endcan
				@endif

				@if(auth()->user()->app_type == 6)

				<li><a href="{{ route('notifications') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/notifications.png"
								alt=""></span>
						<span>@lang('admin.doctor.Notifications')</span></a></li>


				@if(auth()->user()->app_type == 6)

				@can('cities.view')
				<li><a href="{{ route('cities') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/menu-icon-02.svg"
								alt=""></span>
						<span>@lang('admin.all_cities')</span></a></li>
				@endcan

				@can('clinics.view')
				<li><a href="{{ route('clinics') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/personal_information.png"
								alt=""></span>
						<span>@lang('main.clinics')</span></a></li>
				@endcan

				@can('platform_admins.view')
				<li><a href="{{ route('users') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/menu-icon-02.svg"
								alt=""></span>
						<span>@lang('authz.platform_admins')</span></a></li>
				@endcan

				@can('roles.view')
				<li><a href="{{ route('roles.index') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/personal_information.png"
								alt=""></span>
						<span>@lang('authz.platform_roles')</span></a></li>
				@endcan

				@can('complaints.view')
				<li><a href="{{ route('complains-box') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/menu-icon-10.svg"
								alt=""></span>
						<span>@lang('main.Complaints Box')</span></a></li>
				@endcan

				@can('specialties.view')
				<li><a href="{{ route('main-specialties') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/menu-icon-06.svg"
								alt=""></span>
						<span>@lang('admin.specialties')</span></a></li>
				@endcan

				@can('reports.view')
				<li><a href="{{ route('reports.index') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/personal_information.png"
								alt=""></span>
						<span>@lang('main.reports')</span></a></li>
				@endcan

				@can('financial_reports.view')
				<li><a href="{{ route('financial-reports.index') }}"><span
							class="menu-side clinic-admin-menu-icon"><i
								class="fa-solid fa-file-invoice-dollar"></i></span>
						<span>@lang('financial_reports.title')</span></a></li>
				@endcan

				@can('deals.view')
				<li><a href="{{ route('deals.index') }}"><span
							class="menu-side clinic-admin-menu-icon"><i
								class="fa-solid fa-handshake"></i></span>
						<span>@lang('main.deals')</span></a></li>
				@endcan

				@can('deals_financial.view')
				<li><a href="{{ route('deals-financial.index') }}"><span
							class="menu-side clinic-admin-menu-icon"><i
								class="fa-solid fa-coins"></i></span>
						<span>@lang('main.deals_financial')</span></a></li>
				@endcan

				<li><a href="{{ route('analytics.index') }}"><span
							class="menu-side clinic-admin-menu-icon"><i
								class="fa-solid fa-chart-line"></i></span>
						<span>@lang('analytics.title')</span></a></li>

				<li><a href="{{ route('points') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/personal_information.png"
								alt=""></span>
						<span>@lang('main.all_points')</span></a></li>

				@can('loyalty_organizations.view')
				<li><a href="{{ route('loyalty-organizations') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/my_points.png"
								alt=""></span>
						<span>@lang('main.loyalty_organizations')</span></a></li>
				@endcan

				@can('loyalty_point_rules.view')
				<li><a href="{{ route('loyalty-point-rules') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/my_points.png"
								alt=""></span>
						<span>@lang('main.loyalty_point_rules')</span></a></li>
				@endcan

				@can('loyalty_coupons.view')
				<li><a href="{{ route('loyalty-coupons') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/my_points.png"
								alt=""></span>
						<span>@lang('main.loyalty_coupons')</span></a></li>
				@endcan

				@can('packages.view')
				<li><a href="{{ route('packages.index') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/personal_information.png"
								alt=""></span>
						<span>@lang('main.packages')</span></a></li>
				@endcan

				<li><a href="{{ route('permissionsTypes.index') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/menu-icon-06.svg"
								alt=""></span>
						<span>@lang('main.permissions_types')</span></a></li>

				<li>
					<a class="active" href="{{ route('app-setting',['terms',1]) }}"><span
							class="menu-side"><img
								src="/media/icons/menu-icon-16.svg"
								alt=""></span>
						<span>@lang('admin.setting')</span></a>
				</li>
				@endif

				<li><a href="{{ route('doctor-attendance-departure') }}"><span
							class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/Attendance and Departure.png"
								alt=""></span>
						<span>@lang('admin.doctor.Attendance and
							Departure')</span></a></li>

				<li><a href="{{ route('employee-clinic-shifts') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/personal_information.png"
								alt=""></span>
						<span>@lang('admin.doctor.Shifts')</span></a></li>


				<li><a href="{{ route('request-permission') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/Attendance and Departure.png"
								alt=""></span>
						<span>@lang('admin.doctor.request a permission')</span></a>
				</li>


				<li><a href="{{ route('points') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/my_points.png"
								alt=""></span>
						<span>@lang('admin.My Points')</span></a></li>
				<li><a href="{{ route('change-password') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/change_password.png"
								alt=""></span>
						<span>@lang('admin.Change Password')</span></a></li>
				@if(auth()->user()->app_type != 6)
				<li><a href="{{ route('setting','about') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/abut_app.png"
								alt=""></span>
						<span>@lang('admin.About The App')</span></a></li>
				<li><a href="{{ route('setting','privacy') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/Privacy Policy.png"
								alt=""></span>
						<span>@lang('admin.Privacy Policy')</span></a></li>
				<li><a href="{{ route('setting','terms') }}"><span class="menu-side"><img
								style="background-color: #888"
								src="/media/icons/Terms of use.png"
								alt=""></span>
						<span>@lang('admin.Terms of use')</span></a></li>
				@endif

			</ul>
			<div class="logout-btn">
				<a href="{{ route('admin.logout') }}"><span class="menu-side"><img
							src="/assets/img/icons/logout.svg" alt=""></span>
					<span>@lang('admin.Sign out')</span></a>
			</div>


			<!-- reception: module visibility is gated by *.view only -->
			@elseif($navAppType === 2)
			<li class="clinic-nav-section"><span>@lang('main.sb_main')</span></li>
			<li class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
				<a href="{{ route('admin.dashboard') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-gauge-high"></i></span>
					<span>@lang('admin.dashboard')</span></a>
			</li>
			@can('notifications.view')
			<li class="{{ request()->routeIs('notifications') ? 'active' : '' }}">
				<a href="{{ route('notifications') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-bell"></i></span>
					<span>@lang('admin.doctor.Notifications')</span></a>
			</li>
			@endcan

			<li class="clinic-nav-section"><span>@lang('admin.reception.reception')</span></li>
			@can('appointments.view')
			<li class="{{ request()->routeIs('appointments') ? 'active' : '' }}">
				<a href="{{ route('appointments') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-calendar-check"></i></span>
					<span>@lang('admin.reception.appointments_list')</span></a>
			</li>
			@can('appointments.create')
			<li class="{{ request()->routeIs('add-appointment') ? 'active' : '' }}">
				<a href="{{ route('add-appointment') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-calendar-plus"></i></span>
					<span>@lang('admin.reception.add_appointment')</span></a>
			</li>
			@endcan
			@endcan

			@can('patients.view')
			@can('patients.create')
			<li class="{{ request()->routeIs('add-patient') ? 'active' : '' }}">
				<a href="{{ route('add-patient') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-user-plus"></i></span>
					<span>@lang('admin.reception.add_patient')</span></a>
			</li>
			@endcan
			@endcan

			@can('chat.view')
			<li class="{{ request()->routeIs('chatList', 'appointments.chat') ? 'active' : '' }}">
				<a href="{{ route('chatList') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-comments"></i></span>
					<span>@lang('admin.chat_list')</span></a>
			</li>
			@endcan
			@can('patient_messages.view')
			<li class="{{ request()->routeIs('reception.patient-messages') ? 'active' : '' }}">
				<a href="{{ route('reception.patient-messages') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-inbox"></i></span>
					<span>@lang('admin.patient_messages')</span></a>
			</li>
			@endcan
			@can('complaints.view')
			<li class="{{ request()->routeIs('contactUs') ? 'active' : '' }}">
				<a href="{{ route('contactUs') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-comments"></i></span>
					<span>@lang('admin.Complaints Box')</span></a>
			</li>
			@endcan

			@php
			$receptionHasLoyalty = false;
			try {
			$receptionHasLoyalty = clinic_has_module('points') &&
			auth()->user()->can('loyalty_program.view');
			} catch (\Throwable $e) {
			$receptionHasLoyalty = false;
			}
			$receptionHasDeals = auth()->user()->canany(['clinic_deals.view', 'clinic_deals_financial.view', 'manage_deals.view']);
			$receptionHasOffers = clinic_has_module('clinic_admin') && auth()->user()->can('offers.view');
			$receptionHasOfferRequests = clinic_has_module('clinic_admin') && auth()->user()->can('offer_requests.view');
			@endphp
			@if($receptionHasLoyalty || $receptionHasDeals || $receptionHasOffers || $receptionHasOfferRequests)
			<li class="clinic-nav-section"><span>@lang('main.sb_marketing')</span></li>
			@endif

			@if($receptionHasOffers)
			<li class="{{ request()->routeIs('offers') ? 'active' : '' }}">
				<a href="{{ route('offers') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-tags"></i></span>
					<span class="sb-two-line">{!! nl2br(e(__('main.sb_clinic_offers'))) !!}</span></a>
			</li>
			@endif

			@if($receptionHasOfferRequests)
			<li class="{{ request()->routeIs('offer-requests') ? 'active' : '' }}">
				<a href="{{ route('offer-requests') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-list"></i></span>
					<span>{{ __('offer_requests.title') }}</span></a>
			</li>
			@endif

			@if($receptionHasLoyalty)
			<li class="{{ request()->routeIs('loyalty.*') ? 'active' : '' }}">
				<a href="{{ route('loyalty.redemptions') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-gift"></i></span>
					<span>@lang('main.loyalty_program')</span></a>
			</li>
			@endif

			@if($receptionHasDeals)
			@php($receptionDealsOpen = request()->routeIs('clinic-deals.*', 'clinic-deals-financial.*', 'manage-deals.*'))
			<li class="submenu {{ $receptionDealsOpen ? 'active' : '' }}">
				<a href="#"><span class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-handshake"></i></span>
					<span>@lang('main.sb_rundevo_deals')</span>
					<span class="menu-arrow"></span></a>
				<ul style="display: {{ $receptionDealsOpen ? 'block' : 'none' }};">
					@can('clinic_deals.view')
					<li><a href="{{ route('clinic-deals.index') }}"
							class="{{ request()->routeIs('clinic-deals.*') ? 'active' : '' }}">@lang('deals.clinic_deals')</a>
					</li>
					@endcan
					@can('clinic_deals_financial.view')
					<li><a href="{{ route('clinic-deals-financial.index') }}"
							class="{{ request()->routeIs('clinic-deals-financial.*') ? 'active' : '' }}">@lang('deals_financial.clinic_title')</a>
					</li>
					@endcan
					@can('manage_deals.view')
					<li><a href="{{ route('manage-deals.index') }}"
							class="{{ request()->routeIs('manage-deals.*') ? 'active' : '' }}">@lang('deals.manage_deals')</a>
					</li>
					@endcan
				</ul>
			</li>
			@endif

			<li class="clinic-nav-section"><span>@lang('main.sb_account')</span></li>
			<li class="{{ request()->routeIs('profile') ? 'active' : '' }}">
				<a href="{{ route('profile') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-user-gear"></i></span>
					<span>@lang('admin.doctor.personal_information')</span></a>
			</li>
			<li class="{{ request()->routeIs('change-password') ? 'active' : '' }}">
				<a href="{{ route('change-password') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-key"></i></span>
					<span>@lang('admin.Change Password')</span></a>
			</li>
			</ul>
			<div class="logout-btn">
				<a href="{{ route('admin.logout') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-right-from-bracket"></i></span>
					<span>@lang('admin.Sign out')</span></a>
			</div>

			<!-- pharmacy -->
			@elseif(in_array(auth()->user()->app_type, [5, 4, 25, 26]))
			@clinicModule('points')
			@can('loyalty_program.view')
			<li><a href="{{ route('loyalty.redemptions') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-gift"></i></span>
					<span>@lang('main.loyalty_program')</span></a></li>
			@endcan
			@endclinicModule
			<li><a href="{{ route('change-password') }}"><span class="menu-side"><img
							style="background-color: #888"
							src="/media/icons/change_password.png"
							alt=""></span>
					<span>@lang('admin.Change Password')</span></a></li>
			<li><a href="{{ route('setting','about') }}"><span class="menu-side"><img
							style="background-color: #888"
							src="/media/icons/abut_app.png" alt=""></span>
					<span>@lang('admin.About The App')</span></a></li>
			<li><a href="{{ route('setting','privacy') }}"><span class="menu-side"><img
							style="background-color: #888"
							src="/media/icons/Privacy Policy.png"
							alt=""></span>
					<span>@lang('admin.Privacy Policy')</span></a></li>
			<li><a href="{{ route('setting','terms') }}"><span class="menu-side"><img
							style="background-color: #888"
							src="/media/icons/Terms of use.png" alt=""></span>
					<span>@lang('admin.Terms of use')</span></a></li>
			</ul>
			<div class="logout-btn">
				<a href="{{ route('admin.logout') }}"><span class="menu-side"><img
							src="/assets/img/icons/logout.svg" alt=""></span>
					<span>@lang('admin.Sign out')</span></a>
			</div>

			@else

			<!-- clinic -->
			@if(in_array(auth()->user()->app_type, [1, 7, 11, 5]))
			@canany(['departments.view', 'clinic_specialties.view', 'branches.view',
			'supervisors.view'])
			<li class="clinic-nav-section"><span>@lang('main.sb_clinic_setup')</span></li>
			@endcanany

			@can('departments.view')
			<li><a href="{{ route('departments') }}"><span class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-layer-group"></i></span>
					<span>@lang('admin.departments')</span></a></li>
			@endcan

			@can('clinic_specialties.view')
			<li><a href="{{ route('specialties') }}"><span class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-stethoscope"></i></span>
					<span>@lang('admin.Manage available specialties')</span></a></li>
			@endcan

			@if(auth()->user()->app_type != 7)
			@can('branches.view')
			<li><a href="{{ route('branches') }}"><span class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-code-branch"></i></span>
					<span>@lang('admin.Manage Branch')</span></a></li>
			@endcan
			@endif

			@can('supervisors.view')
			<li><a href="{{ route('clinic.supervisor') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-user-shield"></i></span>
					<span>@lang('admin.SuperVisor Management')</span></a></li>
			@endcan

			@canany(['offers.view', 'offer_requests.view', 'loyalty_program.view', 'clinic_deals.view', 'clinic_deals_financial.view', 'manage_deals.view'])
			<li class="clinic-nav-section"><span>@lang('main.sb_marketing')</span></li>
			@endcanany

			@can('offers.view')
			<li><a href="{{ route('offers') }}"><span class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-tags"></i></span>
					<span class="sb-two-line">{!! nl2br(e(__('main.sb_clinic_offers'))) !!}</span></a></li>
			@endcan

			@can('offer_requests.view')
			<li><a href="{{ route('offer-requests') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-list"></i></span>
					<span>{{ __('offer_requests.title') }}</span></a></li>
			@endcan

			@clinicModule('points')
			@can('loyalty_program.view')
			<li><a href="{{ route('loyalty.redemptions') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-gift"></i></span>
					<span>@lang('main.loyalty_program')</span></a></li>
			@endcan
			@endclinicModule

			@canany(['clinic_deals.view', 'clinic_deals_financial.view', 'manage_deals.view'])
			<li
				class="submenu {{ request()->routeIs('clinic-deals.*', 'clinic-deals-financial.*', 'manage-deals.*') ? 'active' : '' }}">
				<a href="#"><span class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-handshake"></i></span>
					<span>@lang('main.sb_rundevo_deals')</span>
					<span class="menu-arrow"></span></a>
				<ul @if(request()->routeIs('clinic-deals.*', 'clinic-deals-financial.*',
					'manage-deals.*')) style="display: block" @else style="display: none;"
					@endif>
					@can('clinic_deals.view')
					<li><a href="{{ route('clinic-deals.index') }}"
							class="{{ request()->routeIs('clinic-deals.*') ? 'active' : '' }}">@lang('deals.clinic_deals')</a>
					</li>
					@endcan
					@can('clinic_deals_financial.view')
					<li><a href="{{ route('clinic-deals-financial.index') }}"
							class="{{ request()->routeIs('clinic-deals-financial.*') ? 'active' : '' }}">@lang('deals_financial.clinic_title')</a>
					</li>
					@endcan
					@can('manage_deals.view')
					<li><a href="{{ route('manage-deals.index') }}"
							class="{{ request()->routeIs('manage-deals.*') ? 'active' : '' }}">@lang('deals.manage_deals')</a>
					</li>
					@endcan
				</ul>
			</li>
			@endcanany

			@canany(['report_appointments.view', 'report_doctors.view', 'report_patients.view', 'report_reviews.view', 'financial_reports.view', 'doctors_ratings.view', 'complaints.view'])
			<li class="clinic-nav-section"><span>@lang('main.sb_reports')</span></li>
			@endcanany

			@canany(['report_appointments.view', 'report_doctors.view', 'report_patients.view', 'report_reviews.view'])
			<li class="submenu {{ request()->routeIs('clinic-reports.*') ? 'active' : '' }}">
				<a href="#"><span class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-chart-column"></i></span>
					<span>@lang('main.reports')</span>
					<span class="menu-arrow"></span></a>
				<ul @if(request()->routeIs('clinic-reports.*')) style="display: block" @else
					style="display: none;" @endif>
					@can('report_appointments.view')
					<li><a href="{{ route('clinic-reports.appointments') }}"
							class="{{ request()->routeIs('clinic-reports.appointments') ? 'active' : '' }}">@lang('clinic_reports.appointments')</a>
					</li>
					@endcan
					@can('report_doctors.view')
					<li><a href="{{ route('clinic-reports.doctors') }}"
							class="{{ request()->routeIs('clinic-reports.doctors') ? 'active' : '' }}">@lang('clinic_reports.doctors')</a>
					</li>
					@endcan
					@can('report_patients.view')
					<li><a href="{{ route('clinic-reports.patients') }}"
							class="{{ request()->routeIs('clinic-reports.patients') ? 'active' : '' }}">@lang('clinic_reports.patients')</a>
					</li>
					@endcan
					@can('report_reviews.view')
					<li><a href="{{ route('clinic-reports.reviews') }}"
							class="{{ request()->routeIs('clinic-reports.reviews') ? 'active' : '' }}">@lang('clinic_reports.reviews')</a>
					</li>
					@endcan
				</ul>
			</li>
			@endcanany

			@can('financial_reports.view')
			<li><a href="{{ route('financial-reports.index') }}"
					class="{{ request()->routeIs('financial-reports.*') ? 'active' : '' }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-file-invoice-dollar"></i></span>
					<span>@lang('financial_reports.title')</span></a></li>
			@endcan

			@can('doctors_ratings.view')
			<li><a href="{{ route('admin.doctors.ratings') }}"
					class="{{ request()->routeIs('admin.doctors.ratings') ? 'active' : '' }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-star-half-stroke"></i></span>
					<span>@lang('admin.doctors_ratings')</span></a></li>
			@endcan

			@can('complaints.view')
			<li><a href="{{ route('contactUs') }}"><span class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-comments"></i></span>
					<span>@lang('admin.Complaints Box')</span></a></li>
			@endcan

			<li class="clinic-nav-section"><span>@lang('main.sb_account')</span></li>

			<li><a href="{{ route('change-password') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-key"></i></span>
					<span>@lang('admin.Change Password')</span></a></li>

			@can('settings.view')
			<li><a href="{{ route('setting','about') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-circle-info"></i></span>
					<span>@lang('admin.About The App')</span></a></li>
			<li><a href="{{ route('setting','privacy') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-shield-halved"></i></span>
					<span>@lang('admin.Privacy Policy')</span></a></li>
			<li><a href="{{ route('setting','terms') }}"><span
						class="menu-side clinic-admin-menu-icon"><i
							class="fa-solid fa-file-contract"></i></span>
					<span>@lang('admin.Terms of use')</span></a></li>
			@endcan

			@else
			{{--                <li><a href="{{ route('doctor-medical-reports') }}"><span
				class="menu-side">--}}
				{{--                            <img style="background-color: #888" src="/media/icons/View patient appointments.png" alt=""></span>--}}
				{{--                        <span>@lang('admin.doctor.View medical reports')</span></a></li>--}}

				<li><a href="{{ route('patients-waiting') }}"><span class="menu-side">
							<img style="background-color: #888"
								src="/media/icons/View patient appointments.png"
								alt=""></span>
						<span>@lang('admin.doctor.waiting_list')</span></a></li>

				{{--                <li><a href="{{ route('prescription-record') }}"><span
					class="menu-side">--}}
					{{--                            <img style="background-color: #888" src="/media/icons/prescription record.png"--}}
					{{--                                 alt=""></span>--}}
					{{--                        <span>@lang('admin.doctor.prescription record')</span></a></li>--}}

					<li><a href="{{ route('doctor-appointment') }}"><span
								class="menu-side">
								<img style="background-color: #888"
									src="/media/icons/doctor_appointments.png"
									alt=""></span>
							<span>@lang('admin.doctor.doctor_appointments')</span></a>
					</li>

					<li><a href="{{ route('patient-appointment') }}"><span
								class="menu-side">
								<img style="background-color: #888"
									src="/media/icons/View patient appointments.png"
									alt=""></span>
							<span>@lang('admin.doctor.View patient
								appointments')</span></a></li>

					<li>
						<a href="{{route('chat')}}"><span class="menu-side"><img
									src="/media/icons/menu-icon-10.svg"
									alt=""></span>
							<span>@lang('admin.chat_list')</span></a>
					</li>

					<li class="submenu">
						<a href="#"><span class="menu-side"><img
									style="background-color: #888"
									src="/media/icons/Medical_prescription_menu.png"
									alt=""></span>
							<span> @lang('admin.doctor.Drug lists') </span>
							<span class="menu-arrow"></span></a>
						<ul style="display: none;">
							<li><a href="{{ route('drugs') }}">@lang('admin.doctor.Drug
									lists')</a></li>
							<li><a href="{{ route('create-drug') }}">@lang('admin.doctor.add_drug')</a>
							</li>
						</ul>
					</li>

					<li><a href="{{ route('doctor-attendance-departure') }}"><span
								class="menu-side"><img
									style="background-color: #888"
									src="/media/icons/Attendance and Departure.png"
									alt=""></span>
							<span>@lang('admin.doctor.Attendance and
								Departure')</span></a></li>

					<li><a href="{{ route('employee-clinic-shifts') }}"><span
								class="menu-side"><img
									style="background-color: #888"
									src="/media/icons/personal_information.png"
									alt=""></span>
							<span>@lang('admin.doctor.Shifts')</span></a></li>


					<li><a href="{{ route('request-permission') }}"><span
								class="menu-side"><img
									style="background-color: #888"
									src="/media/icons/Attendance and Departure.png"
									alt=""></span>
							<span>@lang('admin.doctor.request a
								permission')</span></a></li>
					<li><a href="{{ route('notifications') }}"><span
								class="menu-side"><img
									style="background-color: #888"
									src="/media/icons/notifications.png"
									alt=""></span>
							<span>@lang('admin.doctor.Notifications')</span></a>
					</li>


					<li><a href="{{ route('contactUs') }}"><span class="menu-side"><img
									style="background-color: #888"
									src="/media/icons/questions received menu.png"
									alt=""></span>
							<span>@lang('admin.doctor.questions
								received')</span></a></li>

					<li><a href="{{ route('points') }}"><span class="menu-side"><img
									style="background-color: #888"
									src="/media/icons/my_points.png"
									alt=""></span>
							<span>@lang('admin.My Points')</span></a></li>
					<li><a href="{{ route('change-password') }}"><span
								class="menu-side"><img
									style="background-color: #888"
									src="/media/icons/change_password.png"
									alt=""></span>
							<span>@lang('admin.Change Password')</span></a>
					</li>
					<li><a href="{{ route('setting','about') }}"><span
								class="menu-side"><img
									style="background-color: #888"
									src="/media/icons/abut_app.png"
									alt=""></span>
							<span>@lang('admin.About The App')</span></a></li>
					<li><a href="{{ route('setting','privacy') }}"><span
								class="menu-side"><img
									style="background-color: #888"
									src="/media/icons/Privacy Policy.png"
									alt=""></span>
							<span>@lang('admin.Privacy Policy')</span></a>
					</li>

					<li><a href="{{ route('setting','terms') }}"><span class="menu-side">
								<img style="background-color: #888"
									src="/media/icons/Terms of use.png"
									alt=""></span>
							<span>@lang('admin.Terms of use')</span></a></li>
					@endif
					</ul>
					<div class="logout-btn">
						<a href="{{ route('admin.logout') }}"><span
								class="menu-side"><img
									src="/assets/img/icons/logout.svg"
									alt=""></span>
							<span>@lang('admin.Sign out')</span></a>
					</div>
					@endif
		</div>
	</div>
</div>