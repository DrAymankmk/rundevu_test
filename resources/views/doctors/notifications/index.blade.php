@extends('includes_admin.mainlayout')
@section('content')
@php
$hasFilters = request()->anyFilled(['title', 'type', 'date_from', 'date_to']);
$notificationTypes = $notificationTypes ?? ['' => trans('admin.notification_type_all')];
@endphp
<div class="page-wrapper notifications-page-wrapper">
	<div class="content">
		<div class="page-header notifications-page-header">
			<div class="row">
				<div class="col-sm-12">
					<ul class="breadcrumb">
						<li class="breadcrumb-item"><a
								href="{{ route('admin.dashboard') }}">@lang('admin.dashboard')</a>
						</li>
						<li class="breadcrumb-item px-2"><i
								id="breadcrumbArrow"></i></li>
						<li class="breadcrumb-item active">
							@lang('admin.doctor.Notifications')</li>
					</ul>
				</div>
			</div>
		</div>

		<div class="row">
			<div class="col-sm-12">
				<div class="card notifications-page-card show-entire">
					<div class="card-body">
						<div class="notifications-page-head mb-3">
							<div>
								<h3 class="mb-1">
									@lang('admin.doctor.Notifications')
								</h3>
								<p class="notifications-page-sub mb-0">
									{{ __('pagination.showing_simple', ['count' => $notifications->total()]) }}
								</p>
							</div>
						</div>

						<div class="notifications-filters">
							<form action="{{ route('notifications') }}"
								method="get"
								id="notificationsFilterForm">
								<div class="row g-3 align-items-end">
									<div
										class="col-12 col-md-6 col-xl-3">
										<div
											class="form-group local-forms mb-0">
											<label
												for="notification_title">@lang('admin.title')</label>
											<div
												class="notifications-title-input">
												<i
													class="fa-solid fa-magnifying-glass"></i>
												<input id="notification_title"
													class="form-control"
													type="text"
													name="title"
													value="{{ request('title') }}"
													placeholder="@lang('admin.search_here') — @lang('admin.title')"
													autocomplete="off">
											</div>
										</div>
									</div>
									<div
										class="col-12 col-md-6 col-xl-3">
										<div
											class="form-group local-forms mb-0">
											<label
												for="notification_type">@lang('admin.notification_type')</label>
											<select id="notification_type"
												class="form-control"
												name="type">
												@foreach($notificationTypes as $value => $label)
												<option value="{{ $value }}"
													{{ (string) request('type') === (string) $value ? 'selected' : '' }}>
													{{ $label }}
												</option>
												@endforeach
											</select>
										</div>
									</div>
									<div
										class="col-12 col-md-6 col-xl-2">
										<div
											class="form-group local-forms cal-icon mb-0">
											<label
												for="date_from">@lang('admin.From')</label>
											<input id="date_from"
												class="form-control datetimepicker"
												type="text"
												name="date_from"
												value="{{ request('date_from') }}"
												autocomplete="off">
										</div>
									</div>
									<div
										class="col-12 col-md-6 col-xl-2">
										<div
											class="form-group local-forms cal-icon mb-0">
											<label
												for="date_to">@lang('admin.To')</label>
											<input id="date_to"
												class="form-control datetimepicker"
												type="text"
												name="date_to"
												value="{{ request('date_to') }}"
												autocomplete="off">
										</div>
									</div>
									<div class="col-12 col-xl-2">
										<div
											class="notifications-filter-actions">
											<button type="submit"
												class="btn btn-primary">
												<i
													class="fa-solid fa-filter"></i>
												<span>@lang('admin.filter')</span>
											</button>
											@if($hasFilters)
											<a href="{{ route('notifications') }}"
												class="btn btn-outline-secondary">
												@lang('admin.clear')
											</a>
											@endif
										</div>
									</div>
								</div>
							</form>
						</div>

						@if($notifications->count())
						<div class="notifications-list">
							@foreach($notifications as $notification)
							@php
							$badge = null;
							$titleEn = (string) ($notification->title_en ?? '');
							$titleAr = (string) ($notification->title_ar ?? '');
							$hay = $titleEn . ' ' . $titleAr;
							if ((int) $notification->type === 0) {
								$badge = ['key' => 'general', 'icon' => 'fa-bullhorn'];
							} elseif (stripos($hay, 'New message') !== false || str_contains($hay, 'رسالة جديدة')) {
								$badge = ['key' => 'message', 'icon' => 'fa-comments'];
							} elseif (stripos($hay, 'confirmed') !== false || str_contains($hay, 'مؤكد')) {
								$badge = ['key' => 'booking_confirmed', 'icon' => 'fa-calendar-check'];
							} elseif (stripos($hay, 'confirmation') !== false || str_contains($hay, 'تأكيد')) {
								$badge = ['key' => 'booking_pending', 'icon' => 'fa-hourglass-half'];
							} elseif (stripos($hay, 'unscheduled') !== false || str_contains($hay, 'معلق')) {
								$badge = ['key' => 'booking_unscheduled', 'icon' => 'fa-calendar-plus'];
							} elseif (stripos($hay, 'complaint') !== false || str_contains($hay, 'شكوى')) {
								$badge = ['key' => 'complaint', 'icon' => 'fa-triangle-exclamation'];
							}
							@endphp
							<article class="notification-item">
								<div class="notification-item-icon">
									@if(!empty($notification->image) && !str_ends_with((string) $notification->image, 'user.png'))
									<img src="{{ $notification->image }}"
										alt="">
									@else
									<i
										class="fa-solid {{ $badge['icon'] ?? 'fa-bell' }}"></i>
									@endif
								</div>
								<div class="notification-item-body">
									<div
										class="notification-item-top">
										<div
											class="notification-item-title-wrap">
											<h4>{{ $notification->title ?: '—' }}
											</h4>
											@if($badge)
											<span
												class="notification-type-badge notification-type-badge--{{ $badge['key'] }}">
												{{ $notificationTypes[$badge['key']] ?? trans('admin.notification_type_' . $badge['key']) }}
											</span>
											@endif
										</div>
										<time
											datetime="{{ optional($notification->created_at)->toIso8601String() }}">
											{{ optional($notification->created_at)->format('Y-m-d H:i') }}
										</time>
									</div>
									<p>{{ $notification->message }}
									</p>
									@if(!empty($notification->url))
									<a class="notification-item-link"
										href="{{ $notification->url }}"
										target="_blank"
										rel="noopener">
										<i
											class="fa-solid fa-arrow-up-right-from-square"></i>
										<span>{{ $notification->url }}</span>
									</a>
									@endif
								</div>
								@if(in_array((int) $notification->id, $deletableIds ?? [], true))
								<form method="POST" action="{{ route('delete-notification', $notification->id) }}"
									class="notification-item-delete"
									data-confirm="@lang('admin.delete_notification_confirm')"
									onsubmit="return confirm(this.dataset.confirm)">
									@csrf
									@method('DELETE')
									<button type="submit" title="@lang('admin.delete')" aria-label="@lang('admin.delete')">
										<i class="fa-regular fa-trash-can"></i>
									</button>
								</form>
								@endif
							</article>
							@endforeach
						</div>

						<div class="notifications-pagination">
							{{ $notifications->onEachSide(1)->links('vendor.pagination.admin') }}
						</div>
						@else
						<div class="notifications-empty">
							<div class="notifications-empty-icon">
								<i class="fa-regular fa-bell-slash"></i>
							</div>
							<h4>@lang('admin.doctor.Notifications')</h4>
							<p>@lang('admin.no_results_found')</p>
							@if($hasFilters)
							<a href="{{ route('notifications') }}"
								class="btn btn-primary mt-2">@lang('admin.clear')</a>
							@endif
						</div>
						@endif
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<style>
.page-wrapper.notifications-page-wrapper {
	padding-top: 90px !important;
}

.page-wrapper.notifications-page-wrapper>.content {
	padding-top: 8px !important;
	padding-bottom: 20px !important;
}

.notifications-page-header {
	margin-bottom: 10px !important;
	padding-top: 0 !important;
}

.notifications-page-card {
	border: 0;
	overflow: hidden;
	margin-bottom: 0;
}

.notifications-page-card>.card-body {
	padding-top: 16px !important;
}

.notifications-page-head h3 {
	color: #1a2a6c;
	font-size: 22px;
	font-weight: 700;
}

.notifications-page-sub {
	color: #7d89a6;
	font-size: 13px;
}

.notifications-filters {
	background: #f7f9ff;
	border: 1px solid var(--randevou-border, #e8edf7);
	border-radius: 14px;
	padding: 16px 18px;
	margin-bottom: 18px;
}

.notifications-title-input {
	position: relative;
}

.notifications-title-input>i {
	position: absolute;
	top: 50%;
	inset-inline-start: 14px;
	transform: translateY(-50%);
	color: #8b93a7;
	font-size: 14px;
	pointer-events: none;
}

.notifications-title-input .form-control {
	padding-inline-start: 40px;
	min-height: 44px;
	border-radius: 10px;
	border-color: var(--randevou-border, #e8edf7);
	background: #fff;
}

.notifications-filters .form-control,
.notifications-filters select.form-control {
	min-height: 44px;
	border-radius: 10px;
	border-color: var(--randevou-border, #e8edf7);
	background: #fff;
}

.notifications-filter-actions {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
}

.notifications-filter-actions .btn {
	min-height: 44px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	gap: 8px;
	border-radius: 10px;
	padding-inline: 14px;
}

.notifications-list {
	display: flex;
	flex-direction: column;
	gap: 10px;
}

.notification-item {
	display: flex;
	gap: 14px;
	align-items: flex-start;
	padding: 14px 16px;
	border: 1px solid var(--randevou-border, #e8edf7);
	border-radius: 14px;
	background: #fff;
	transition: box-shadow .18s ease, transform .18s ease, border-color .18s ease;
}

.notification-item:hover {
	border-color: rgba(53, 87, 168, 0.22);
	box-shadow: 0 8px 22px rgba(53, 87, 168, 0.08);
	transform: translateY(-1px);
}

.notification-item-icon {
	width: 44px;
	height: 44px;
	min-width: 44px;
	border-radius: 12px;
	background: var(--randevou-primary-soft, #eef3ff);
	color: var(--randevou-primary, #3557a8);
	display: inline-flex;
	align-items: center;
	justify-content: center;
	overflow: hidden;
}

.notification-item-icon img {
	width: 100%;
	height: 100%;
	object-fit: cover;
}

.notification-item-icon i {
	font-size: 18px;
}

.notification-item-body {
	min-width: 0;
	flex: 1;
}

.notification-item-top {
	display: flex;
	align-items: flex-start;
	justify-content: space-between;
	gap: 12px;
	margin-bottom: 4px;
}

.notification-item-title-wrap {
	min-width: 0;
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 8px;
}

.notification-item-top h4 {
	margin: 0;
	color: #1a2a6c;
	font-size: 15px;
	font-weight: 700;
	line-height: 1.35;
}

.notification-type-badge {
	display: inline-flex;
	align-items: center;
	min-height: 22px;
	padding: 0 8px;
	border-radius: 999px;
	font-size: 11px;
	font-weight: 700;
	line-height: 1;
	background: #eef3ff;
	color: #3557a8;
	white-space: nowrap;
}

.notification-type-badge--message {
	background: #ecfdf5;
	color: #047857;
}

.notification-type-badge--booking_confirmed {
	background: #eff6ff;
	color: #1d4ed8;
}

.notification-type-badge--booking_pending {
	background: #fff7ed;
	color: #c2410c;
}

.notification-type-badge--booking_unscheduled {
	background: #f5f3ff;
	color: #6d28d9;
}

.notification-type-badge--complaint {
	background: #fef2f2;
	color: #b91c1c;
}

.notification-type-badge--general {
	background: #f8fafc;
	color: #475569;
}

.notification-item-top time {
	color: #8b93a7;
	font-size: 12px;
	white-space: nowrap;
	flex-shrink: 0;
}

.notification-item-body p {
	margin: 0;
	color: #4b5563;
	font-size: 14px;
	line-height: 1.55;
	word-break: break-word;
}

.notification-item-delete {
	margin-inline-start: auto;
	flex-shrink: 0;
}

.notification-item-delete button {
	width: 32px;
	height: 32px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	border: 1px solid var(--randevou-border, #e8edf7);
	border-radius: 8px;
	background: #fff;
	color: #9ca3af;
	transition: color .15s, border-color .15s, background .15s;
}

.notification-item-delete button:hover,
.notification-item-delete button:focus-visible {
	color: #be123c;
	border-color: #fda4af;
	background: #fff1f2;
}

.notification-item-link {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	margin-top: 8px;
	color: var(--randevou-primary, #3557a8);
	font-size: 12px;
	font-weight: 600;
	max-width: 100%;
}

.notification-item-link span {
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.notifications-pagination {
	margin-top: 18px;
}

.admin-pagination {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
}

.admin-pagination-info {
	color: #5f6b84;
	font-size: 13px;
	font-weight: 600;
}

.admin-pagination .pagination {
	gap: 4px;
	flex-wrap: wrap;
}

.admin-pagination .page-link {
	border: 1px solid #dde2eb !important;
	border-radius: 8px !important;
	color: var(--randevou-primary, #3557a8) !important;
	min-width: 38px;
	text-align: center;
	background: #fff !important;
}

.admin-pagination .page-item.active .page-link {
	background: var(--randevou-primary, #3557a8) !important;
	border-color: var(--randevou-primary, #3557a8) !important;
	color: #fff !important;
}

.admin-pagination .page-item.disabled .page-link {
	opacity: .55;
}

.notifications-empty {
	text-align: center;
	padding: 48px 16px 28px;
	color: #6b7280;
}

.notifications-empty-icon {
	width: 64px;
	height: 64px;
	margin: 0 auto 14px;
	border-radius: 18px;
	background: var(--randevou-primary-soft, #eef3ff);
	color: var(--randevou-primary, #3557a8);
	display: inline-flex;
	align-items: center;
	justify-content: center;
	font-size: 24px;
}

.notifications-empty h4 {
	color: #1a2a6c;
	font-weight: 700;
	margin-bottom: 6px;
}

@media (max-width: 991.98px) {
	.page-wrapper.notifications-page-wrapper {
		padding-top: 64px !important;
		padding-inline: 10px !important;
	}

	.page-wrapper.notifications-page-wrapper>.content {
		padding-top: 6px !important;
		padding-inline: 0 !important;
	}
}

@media (max-width: 767.98px) {
	.notification-item {
		padding: 12px;
		gap: 10px;
	}

	.notification-item-top {
		flex-direction: column;
		gap: 4px;
	}

	.notifications-filter-actions .btn {
		flex: 1 1 auto;
	}

	.admin-pagination {
		flex-direction: column;
		align-items: stretch;
	}

	.admin-pagination .pagination {
		justify-content: center;
	}
}
</style>
@endsection
