@php
    use Carbon\Carbon;

    $isEn = app()->getLocale() == 'en';
    $currency = trans('admin.SAR');
    $money = fn ($v, $d = 0) => number_format((float) $v, $d);
    $growthBadge = function ($value) {
        $up = $value >= 0;
        return '<span class="adm-pill ' . ($up ? 'adm-pill-up' : 'adm-pill-down') . '">'
            . '<i class="ti ti-trending-' . ($up ? 'up' : 'down') . '"></i> '
            . ($up ? '+' : '') . $value . '%</span>';
    };

    $kpis = [
        ['icon' => 'ti-building-hospital', 'tone' => 'primary', 'label' => trans('main.dash_total_clinics'), 'value' => $money($data['total_clinics']),
         'sub' => $data['active_clinics'] . ' ' . trans('main.dash_active_clinics') . ' · ' . $data['inactive_clinics_count'] . ' ' . trans('main.dash_inactive_clinics'), 'href' => route('clinics')],
        ['icon' => 'ti-stethoscope', 'tone' => 'info', 'label' => trans('main.dash_total_doctors'), 'value' => $money($data['total_doctors']), 'sub' => null, 'href' => null],
        ['icon' => 'ti-users', 'tone' => 'success', 'label' => trans('main.dash_total_patients'), 'value' => $money($data['total_users']),
         'sub' => '+' . $money($data['new_users_month']) . ' ' . trans('main.dash_new_this_month'), 'href' => route('users')],
        ['icon' => 'ti-calendar-event', 'tone' => 'purple', 'label' => trans('main.dash_total_appointments'), 'value' => $money($data['total_appointments']),
         'sub' => trans('main.dash_today_appointments') . ': ' . $money($data['today_appointments']), 'href' => route('appointments-list')],
        ['icon' => 'ti-crown', 'tone' => 'warning', 'label' => trans('main.dash_subscribed_users'), 'value' => $money($data['total_subscribed_users']),
         'sub' => $money($data['active_subscriptions']) . ' ' . trans('main.dash_active_subscriptions'), 'href' => null],
        ['icon' => 'ti-star', 'tone' => 'warning', 'label' => trans('main.dash_avg_rating'), 'value' => $data['avg_rating'] . ' / 5',
         'sub' => $money($data['ratings_count']) . ' ' . trans('main.dash_ratings'), 'href' => null],
        ['icon' => 'ti-message-report', 'tone' => 'danger', 'label' => trans('main.dash_complaints'), 'value' => $money($data['complaints_count']),
         'sub' => $money($data['complaints_unreplied']) . ' ' . trans('main.dash_unreplied'), 'subTone' => $data['complaints_unreplied'] > 0 ? 'text-danger' : null, 'href' => route('complains-box')],
        ['icon' => 'ti-presentation', 'tone' => 'info', 'label' => trans('main.dash_demo_requests'), 'value' => $money($data['demo_requests_month']), 'sub' => null, 'href' => route('demo-requests.index')],
    ];

    $accountTones = ['primary', 'success', 'info', 'purple', 'warning', 'danger'];
    $accountIcons = [1 => 'ti-building-hospital', 2 => 'ti-headset', 3 => 'ti-stethoscope'];

    $statusLabels = $data['statuses']->map(fn ($s) => $isEn ? $s->name_en : $s->name_ar)->values();
    $statusCounts = $data['statuses']->pluck('reservations_count')->values();
    $statusTotal = max(1, $statusCounts->sum());
    $statusColors = ['#2E37A4', '#16A34A', '#F59E0B', '#EF4444', '#0EA5E9', '#8B5CF6', '#64748B', '#EC4899'];
@endphp

@extends('layout_new.mainlayout')

@push('styles')
    <style>
        .adm-dash { --adm-primary: #2E37A4; --adm-radius: 14px; }
        .adm-dash .card { border: 1px solid #EEF0F6; border-radius: var(--adm-radius); box-shadow: 0 1px 2px rgba(16, 24, 40, .04); }
        .adm-dash .card-header { background: transparent; border-bottom: 1px solid #F1F3F8; padding: 1rem 1.25rem; }
        .adm-dash .card-title-sm { font-size: 1rem; font-weight: 700; margin: 0; }
        .adm-dash .card-sub { font-size: 12px; color: #8A94A6; margin: 2px 0 0; }

        /* Hero */
        .adm-hero { position: relative; overflow: hidden; border-radius: 18px; color: #fff; padding: 1.75rem;
            background: linear-gradient(120deg, #2E37A4 0%, #4F46E5 55%, #0EA5E9 100%); }
        .adm-hero::after { content: ''; position: absolute; width: 320px; height: 320px; border-radius: 50%;
            background: rgba(255, 255, 255, .08); top: -140px; inset-inline-end: -80px; }
        .adm-hero h3 { color: #fff; font-weight: 800; margin-bottom: .25rem; }
        .adm-hero .adm-hero-date { opacity: .85; font-size: 14px; }
        .adm-hero-stat { background: rgba(255, 255, 255, .14); border: 1px solid rgba(255, 255, 255, .18);
            border-radius: 12px; padding: .85rem 1rem; height: 100%; backdrop-filter: blur(4px); position: relative; z-index: 1; }
        .adm-hero-stat p { margin: 0; font-size: 13px; opacity: .85; }
        .adm-hero-stat h4 { color: #fff; margin: .2rem 0 0; font-weight: 800; }
        .adm-hero .btn-hero { background: #fff; color: var(--adm-primary); font-weight: 600; border-radius: 10px; position: relative; z-index: 1; }
        .adm-hero .btn-hero-ghost { background: rgba(255, 255, 255, .15); color: #fff; border: 1px solid rgba(255, 255, 255, .3); border-radius: 10px; position: relative; z-index: 1; }
        .adm-hero .btn-hero-ghost:hover { background: rgba(255, 255, 255, .25); color: #fff; }

        /* Tones */
        .adm-tone-primary { --tone: #2E37A4; --tone-bg: #EEF0FF; }
        .adm-tone-success { --tone: #16A34A; --tone-bg: #EAF8EF; }
        .adm-tone-info { --tone: #0284C7; --tone-bg: #E6F5FC; }
        .adm-tone-warning { --tone: #D97706; --tone-bg: #FEF5E6; }
        .adm-tone-danger { --tone: #DC2626; --tone-bg: #FDECEC; }
        .adm-tone-purple { --tone: #7C3AED; --tone-bg: #F3EDFF; }
        .adm-icon { width: 46px; height: 46px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center;
            background: var(--tone-bg); color: var(--tone); font-size: 22px; flex-shrink: 0; }
        .adm-icon-sm { width: 36px; height: 36px; border-radius: 10px; font-size: 18px; }

        /* KPI card */
        .adm-kpi { transition: transform .15s ease, box-shadow .15s ease; height: 100%; }
        .adm-kpi.is-link { cursor: pointer; }
        .adm-kpi.is-link:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(46, 55, 164, .10); }
        .adm-kpi .card-body { padding: 1.1rem 1.2rem; }
        .adm-kpi-label { color: #6B7280; font-size: 13px; margin-bottom: .2rem; }
        .adm-kpi-value { font-size: 1.5rem; font-weight: 800; color: #111827; line-height: 1.2; margin: 0; }
        .adm-kpi-sub { font-size: 12px; color: #8A94A6; margin: .35rem 0 0; }
        .adm-kpi .adm-arrow { color: #C3C8D4; transition: color .15s; }
        .adm-kpi.is-link:hover .adm-arrow { color: var(--adm-primary); }

        .adm-pill { display: inline-flex; align-items: center; gap: 2px; border-radius: 999px; padding: 2px 8px; font-size: 12px; font-weight: 600; }
        .adm-pill-up { background: #EAF8EF; color: #16A34A; }
        .adm-pill-down { background: #FDECEC; color: #DC2626; }

        /* Lists */
        .adm-list-item { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .7rem 0; }
        .adm-list-item + .adm-list-item { border-top: 1px dashed #EEF0F6; }
        .adm-list-item img { width: 38px; height: 38px; object-fit: cover; border-radius: 10px; background: #F3F4F6; }
        .adm-rank { width: 26px; height: 26px; border-radius: 8px; background: #F3F4F8; color: #6B7280; font-size: 12px; font-weight: 700;
            display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .adm-rank.r-1 { background: #FEF3C7; color: #B45309; }
        .adm-rank.r-2 { background: #E5E7EB; color: #374151; }
        .adm-rank.r-3 { background: #FDE7D9; color: #C2410C; }
        .adm-bar { height: 6px; border-radius: 6px; background: #F1F3F8; overflow: hidden; }
        .adm-bar span { display: block; height: 100%; border-radius: 6px; }
        .adm-empty { text-align: center; color: #9CA3AF; padding: 1.5rem 0; font-size: 14px; }
        .adm-empty i { font-size: 28px; display: block; margin-bottom: .35rem; }

        .adm-seg .btn { font-size: 12px; padding: .25rem .7rem; border-radius: 8px; }
        .adm-seg .btn.active { background: var(--adm-primary); color: #fff; border-color: var(--adm-primary); }
        .adm-mini-card { border: 1px solid #EEF0F6; border-radius: 12px; padding: .8rem; height: 100%; }
        .adm-appt { border-inline-start: 3px solid var(--adm-primary); background: #F8F9FC; border-radius: 10px; padding: .7rem .9rem; }
        .adm-appt + .adm-appt { margin-top: .6rem; }
    </style>
@endpush

@section('content')

    <div class="page-wrapper">
        <div class="content pb-0 adm-dash">

            <!-- ======================= HERO ======================= -->
            <div class="adm-hero mb-4">
                <div class="row align-items-center g-3">
                    <div class="col-lg-5">
                        <h3>@lang('main.dash_welcome'), {{ auth()->user()->name }} 👋</h3>
                        <div class="adm-hero-date mb-3">
                            <i class="ti ti-calendar"></i> {{ Carbon::now()->translatedFormat('l، d F Y') }}
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('appointments-list') }}" class="btn btn-sm btn-hero"><i class="ti ti-calendar-event me-1"></i>@lang('main.dash_reservations')</a>
                            <a href="{{ route('clinics') }}" class="btn btn-sm btn-hero-ghost"><i class="ti ti-building-hospital me-1"></i>@lang('main.dash_total_clinics')</a>
                            <a href="{{ route('contact-us.index') }}" class="btn btn-sm btn-hero-ghost position-relative">
                                <i class="ti ti-mail me-1"></i>@lang('main.dash_messages')
                                @if($data['unread_messages'] > 0)
                                    <span class="badge bg-danger rounded-pill ms-1">{{ $data['unread_messages'] }}</span>
                                @endif
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <div class="row g-2">
                            <div class="col-6 col-md-3">
                                <div class="adm-hero-stat">
                                    <p>@lang('main.dash_today_appointments')</p>
                                    <h4>{{ $money($data['today_appointments']) }}</h4>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="adm-hero-stat">
                                    <p>@lang('main.dash_month_appointments')</p>
                                    <h4>{{ $money($data['month_appointments']) }}</h4>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="adm-hero-stat">
                                    <p>@lang('main.dash_month_revenue')</p>
                                    <h4>{{ $money($data['month_revenue']) }} <small class="fs-13 fw-normal">{{ $currency }}</small></h4>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="adm-hero-stat">
                                    <p>@lang('main.dash_month_commission')</p>
                                    <h4>{{ $money($data['month_commission']) }} <small class="fs-13 fw-normal">{{ $currency }}</small></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================= ACCOUNTS ======================= -->
            <div class="row g-3 mb-4">
                @foreach($data['app_types'] as $app_type)
                    @php $tone = $accountTones[$loop->index % count($accountTones)]; @endphp
                    <div class="col-xl-4 col-md-6">
                        <div class="card adm-kpi adm-tone-{{ $tone }} mb-0">
                            <div class="card-body d-flex align-items-center gap-3">
                                <span class="adm-icon"><i class="ti {{ $accountIcons[$app_type->id] ?? 'ti-user' }}"></i></span>
                                <div class="flex-grow-1">
                                    <div class="adm-kpi-label">{{ $isEn ? $app_type->name_en : $app_type->name_ar }}</div>
                                    <p class="adm-kpi-value">{{ $money($app_type->accounts_count) }}</p>
                                </div>
                                <div class="text-end">
                                    {!! $growthBadge($app_type->growth_percent) !!}
                                    <div class="adm-kpi-sub">+{{ $app_type->new_accounts }} @lang('main.in last 7 Days')</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- ======================= REVENUE + KPIs ======================= -->
            <div class="row g-3 mb-4">
                <div class="col-xl-4">
                    <div class="card adm-tone-success h-100 mb-0">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="adm-icon"><i class="ti ti-cash"></i></span>
                                <span class="badge badge-soft-success"><i class="ti ti-circle-check"></i> @lang('main.dash_paid_only')</span>
                            </div>
                            <div class="adm-kpi-label">@lang('main.dash_month_revenue')</div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <p class="adm-kpi-value fs-2">{{ $money($data['month_revenue'], 2) }} <small class="fs-14 fw-semibold text-muted">{{ $currency }}</small></p>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-1">
                                {!! $growthBadge($data['revenue_growth']) !!}
                                <span class="adm-kpi-sub mt-0">@lang('main.dash_vs_last_month')</span>
                            </div>
                            <hr class="my-3">
                            <div class="row g-2 mt-auto">
                                <div class="col-6">
                                    <div class="adm-mini-card">
                                        <div class="adm-kpi-sub mt-0">@lang('main.dash_total_revenue')</div>
                                        <div class="fw-bold">{{ $money($data['total_revenue']) }} {{ $currency }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="adm-mini-card">
                                        <div class="adm-kpi-sub mt-0">@lang('main.dash_total_commission')</div>
                                        <div class="fw-bold">{{ $money($data['total_commission']) }} {{ $currency }}</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="adm-mini-card d-flex justify-content-between align-items-center">
                                        <span class="adm-kpi-sub mt-0">@lang('main.dash_paid_bookings_month')</span>
                                        <span class="fw-bold">{{ $money($data['month_paid_count']) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-8">
                    <div class="row g-3">
                        @foreach($kpis as $kpi)
                            <div class="col-sm-6 col-lg-3">
                                <div class="card adm-kpi adm-tone-{{ $kpi['tone'] }} mb-0 {{ $kpi['href'] ? 'is-link' : '' }}" @if($kpi['href']) data-href="{{ $kpi['href'] }}" @endif>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <span class="adm-icon adm-icon-sm"><i class="ti {{ $kpi['icon'] }}"></i></span>
                                            @if($kpi['href'])
                                                <i class="ti {{ $isEn ? 'ti-arrow-up-right' : 'ti-arrow-up-left' }} adm-arrow"></i>
                                            @endif
                                        </div>
                                        <div class="adm-kpi-label text-truncate">{{ $kpi['label'] }}</div>
                                        <p class="adm-kpi-value">{{ $kpi['value'] }}</p>
                                        @if($kpi['sub'])
                                            <p class="adm-kpi-sub {{ $kpi['subTone'] ?? '' }}">{{ $kpi['sub'] }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- ======================= CHARTS ======================= -->
            <div class="row g-3 mb-4">
                <div class="col-xl-8">
                    <div class="card h-100 mb-0">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h5 class="card-title-sm">@lang('main.dash_reservations_30_days')</h5>
                                <p class="card-sub">@lang('main.dash_revenue_paid_note')</p>
                            </div>
                            <div class="btn-group adm-seg" role="group">
                                <button type="button" class="btn btn-outline-light text-dark active" data-series="both">@lang('main.dash_all')</button>
                                <button type="button" class="btn btn-outline-light text-dark" data-series="bookings">@lang('main.dash_reservations')</button>
                                <button type="button" class="btn btn-outline-light text-dark" data-series="revenue">@lang('main.dash_revenue')</button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="chart-reservations-30"></div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4">
                    <div class="card h-100 mb-0">
                        <div class="card-header">
                            <h5 class="card-title-sm">@lang('main.dash_status_distribution')</h5>
                            <p class="card-sub">@lang('main.Appointment Statistics')</p>
                        </div>
                        <div class="card-body">
                            @if($statusCounts->sum() > 0)
                                <div id="chart-status"></div>
                                <div class="mt-2">
                                    @foreach($data['statuses'] as $status)
                                        @php $pct = round($status->reservations_count / $statusTotal * 100); $color = $statusColors[$loop->index % count($statusColors)]; @endphp
                                        <div class="mb-2">
                                            <div class="d-flex justify-content-between fs-13 mb-1">
                                                <span><i class="ti ti-point-filled" style="color: {{ $color }}"></i> {{ $isEn ? $status->name_en : $status->name_ar }}</span>
                                                <span class="fw-semibold">{{ $money($status->reservations_count) }} <span class="text-muted">({{ $pct }}%)</span></span>
                                            </div>
                                            <div class="adm-bar"><span style="width: {{ $pct }}%; background: {{ $color }}"></span></div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="adm-empty"><i class="ti ti-chart-donut"></i>@lang('main.dash_no_data')</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================= RANKINGS ======================= -->
            <div class="row g-3 mb-4">
                <div class="col-xl-4">
                    <div class="card h-100 mb-0">
                        <div class="card-header">
                            <h5 class="card-title-sm">@lang('main.dash_new_users_30_days')</h5>
                            <p class="card-sub">+{{ $money(array_sum($data['chart_users'])) }} @lang('main.dash_new_users')</p>
                        </div>
                        <div class="card-body pt-2">
                            <div id="chart-users-30"></div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="card h-100 mb-0">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title-sm">@lang('main.dash_top_clinics')</h5>
                            <a href="{{ route('clinics') }}" class="fs-13">@lang('main.View All')</a>
                        </div>
                        <div class="card-body py-1">
                            @forelse($data['top_clinics']->values() as $row)
                                <div class="adm-list-item">
                                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                                        <span class="adm-rank r-{{ $loop->iteration }}">{{ $loop->iteration }}</span>
                                        <img src="{{ $row->clinic->image }}" alt="">
                                        <div class="overflow-hidden">
                                            <h6 class="fw-semibold mb-0 text-truncate">{{ $row->clinic->name }}</h6>
                                            <span class="fs-12 text-success">{{ $money($row->revenue) }} {{ $currency }}</span>
                                        </div>
                                    </div>
                                    <span class="badge badge-soft-primary flex-shrink-0">{{ $money($row->total) }} @lang('main.dash_bookings')</span>
                                </div>
                            @empty
                                <div class="adm-empty"><i class="ti ti-building-hospital"></i>@lang('main.dash_no_data')</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="card h-100 mb-0">
                        <div class="card-header">
                            <h5 class="card-title-sm">@lang('main.dash_top_patients')</h5>
                            <p class="card-sub">@lang('main.dash_paid_only')</p>
                        </div>
                        <div class="card-body py-1">
                            @forelse($data['top_reservations']->filter(fn ($r) => $r->user)->values() as $row)
                                <div class="adm-list-item">
                                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                                        <span class="adm-rank r-{{ $loop->iteration }}">{{ $loop->iteration }}</span>
                                        <div class="overflow-hidden">
                                            <h6 class="fw-semibold mb-0 text-truncate">{{ $row->user->name }}</h6>
                                            <span class="fs-12 text-muted">{{ $money($row->total_appointments) }} @lang('main.dash_bookings')</span>
                                        </div>
                                    </div>
                                    <span class="fw-bold text-success flex-shrink-0">{{ $money($row->total_paid) }} {{ $currency }}</span>
                                </div>
                            @empty
                                <div class="adm-empty"><i class="ti ti-users"></i>@lang('main.dash_no_data')</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================= ACTIVITY ======================= -->
            <div class="row g-3 mb-4">
                <div class="col-xl-4">
                    <div class="card h-100 mb-0">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title-sm">@lang('main.dash_today_appointments')</h5>
                            <span class="badge badge-soft-primary">{{ $data['today_appointments'] }}</span>
                        </div>
                        <div class="card-body d-flex flex-column">
                            @forelse($data['appointments'] as $appointment)
                                @php
                                    $parts = array_map('trim', explode('-', (string) $appointment->appointment, 2));
                                    try {
                                        $startTime = !empty($parts[0]) ? Carbon::parse($appointment->date . ' ' . $parts[0])->translatedFormat('h:i A') : null;
                                        $endTime = !empty($parts[1]) ? Carbon::parse($appointment->date . ' ' . $parts[1])->translatedFormat('h:i A') : null;
                                    } catch (\Throwable $e) {
                                        $startTime = $appointment->appointment; $endTime = null;
                                    }
                                @endphp
                                <div class="adm-appt">
                                    <div class="d-flex justify-content-between gap-2">
                                        <strong class="text-truncate">{{ optional($appointment->doctor)->name }}</strong>
                                        <span class="fs-12 text-muted flex-shrink-0"><i class="ti ti-clock"></i> {{ $startTime }}@if($endTime) - {{ $endTime }}@endif</span>
                                    </div>
                                    <div class="fs-13 text-muted text-truncate">
                                        <i class="ti ti-user"></i> {{ optional($appointment->user)->name }}
                                        @if($appointment->clinic) · {{ $appointment->clinic->name }} @endif
                                    </div>
                                </div>
                            @empty
                                <div class="adm-empty"><i class="ti ti-calendar-off"></i>@lang('main.dash_no_data')</div>
                            @endforelse
                            <a href="{{ route('appointments-list') }}" class="btn btn-light w-100 mt-auto">
                                @lang('main.View All Appointments')
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="card h-100 mb-0">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title-sm">@lang('main.dash_pending_clinics')</h5>
                            <a href="{{ route('clinics') }}" class="fs-13">@lang('main.View All')</a>
                        </div>
                        <div class="card-body py-1">
                            @forelse($data['clinics_not_activated'] as $clinic)
                                <div class="adm-list-item">
                                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                                        <img src="{{ $clinic->image }}" alt="">
                                        <div class="overflow-hidden">
                                            <h6 class="fw-semibold mb-0 text-truncate">{{ $clinic->name }}</h6>
                                            <span class="fs-12 text-muted">{{ optional($clinic->created_at)->translatedFormat('d M Y') }}</span>
                                        </div>
                                    </div>
                                    @if($clinic->rating)
                                        <span class="badge badge-soft-warning flex-shrink-0"><i class="ti ti-star-filled"></i> {{ round($clinic->rating, 1) }}</span>
                                    @else
                                        <span class="badge badge-soft-secondary flex-shrink-0">@lang('main.dash_inactive_clinics')</span>
                                    @endif
                                </div>
                            @empty
                                <div class="adm-empty"><i class="ti ti-circle-check"></i>@lang('main.dash_no_data')</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="card h-100 mb-0">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title-sm">@lang('main.dash_latest_complaints')</h5>
                            <a href="{{ route('complains-box') }}" class="fs-13">@lang('main.View All')</a>
                        </div>
                        <div class="card-body py-1">
                            @forelse($data['complaints_box'] as $complaint)
                                <div class="adm-list-item align-items-start">
                                    <span class="adm-icon adm-icon-sm {{ $complaint->reply ? 'adm-tone-success' : 'adm-tone-danger' }}">
                                        <i class="ti {{ $complaint->reply ? 'ti-message-check' : 'ti-message-exclamation' }}"></i>
                                    </span>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="d-flex justify-content-between gap-2">
                                            <h6 class="fw-semibold mb-0 text-truncate">{{ optional($complaint->clinics)->name }}</h6>
                                            <span class="fs-12 text-muted flex-shrink-0">{{ optional($complaint->created_at)->diffForHumans() }}</span>
                                        </div>
                                        <p class="fs-13 text-muted mb-0">{{ \Illuminate\Support\Str::limit($complaint->complain, 70) }}</p>
                                    </div>
                                </div>
                            @empty
                                <div class="adm-empty"><i class="ti ti-mood-happy"></i>@lang('main.dash_no_data')</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================= POPULAR DOCTORS ======================= -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title-sm">@lang('main.Popular Doctors')</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @forelse($data['top_doctors'] as $doctor)
                            <div class="col-xl col-md-4 col-sm-6">
                                <div class="adm-mini-card text-center">
                                    <img src="{{ $doctor->image }}" class="rounded-circle mb-2" width="56" height="56" style="object-fit: cover" alt="">
                                    <h6 class="fw-semibold mb-1 text-truncate">@lang('main.dash_dr') {{ $doctor->name }}</h6>
                                    <span class="badge badge-soft-primary">{{ $money($doctor->reservations_count) }} @lang('main.Bookings')</span>
                                </div>
                            </div>
                        @empty
                            <div class="col-12"><div class="adm-empty"><i class="ti ti-stethoscope"></i>@lang('main.dash_no_data')</div></div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- ======================= EXPIRING SUBSCRIPTIONS ======================= -->
            @php
                $expiryGroups = [
                    ['key' => 'pkg', 'title' => trans('main.Clinics Expiring Soon'), 'field' => 'package_end_date', 'label' => trans('main.Expiry Date'),
                     'week' => $data['expiring_clinics_week'], 'month' => $data['expiring_clinics_month'],
                     'emptyWeek' => trans('main.No clinics expiring this week'), 'emptyMonth' => trans('main.No clinics expiring this month')],
                    ['key' => 'trial', 'title' => trans('main.trial_clinics_expiring_soon'), 'field' => 'trial_ends_at', 'label' => trans('main.trial_end_date'),
                     'week' => $data['trial_expiring_clinics_week'], 'month' => $data['trial_expiring_clinics_month'],
                     'emptyWeek' => trans('main.no_trial_clinics_expiring_this_week'), 'emptyMonth' => trans('main.no_trial_clinics_expiring_this_month')],
                ];
            @endphp
            <div class="row g-3 mb-4">
                @foreach($expiryGroups as $group)
                    <div class="col-xl-6">
                        <div class="card h-100 mb-0">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title-sm">{{ $group['title'] }}</h5>
                                <div class="btn-group adm-seg" role="group">
                                    <button type="button" class="btn btn-outline-light text-dark active expiry-toggle" data-group="{{ $group['key'] }}" data-target="week">
                                        @lang('main.Weekly') <span class="badge bg-danger rounded-pill ms-1">{{ $group['week']->count() }}</span>
                                    </button>
                                    <button type="button" class="btn btn-outline-light text-dark expiry-toggle" data-group="{{ $group['key'] }}" data-target="month">
                                        @lang('main.Monthly') <span class="badge bg-warning rounded-pill ms-1">{{ $group['month']->count() }}</span>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body py-1">
                                @foreach(['week', 'month'] as $period)
                                    <div id="expiry-{{ $group['key'] }}-{{ $period }}" class="{{ $period == 'month' ? 'd-none' : '' }}">
                                        @forelse($group[$period] as $clinic)
                                            @php $end = Carbon::parse($clinic->{$group['field']}); $daysLeft = max(0, (int) now()->diffInDays($end, false)); @endphp
                                            <div class="adm-list-item">
                                                <div class="d-flex align-items-center gap-2 overflow-hidden">
                                                    <img src="{{ $clinic->image }}" alt="">
                                                    <div class="overflow-hidden">
                                                        <h6 class="fw-semibold mb-0 text-truncate">{{ $clinic->name }}</h6>
                                                        <span class="fs-12 text-muted">{{ $group['label'] }}: {{ $end->translatedFormat('d M Y') }}</span>
                                                    </div>
                                                </div>
                                                <span class="badge {{ $daysLeft <= 7 ? 'badge-soft-danger' : 'badge-soft-warning' }} flex-shrink-0">
                                                    {{ $daysLeft }} @lang('main.dash_days_left')
                                                </span>
                                            </div>
                                        @empty
                                            <div class="adm-empty"><i class="ti ti-calendar-check"></i>{{ $period == 'week' ? $group['emptyWeek'] : $group['emptyMonth'] }}</div>
                                        @endforelse
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

        </div>

        @component('components.footer') @endcomponent
    </div>

    <script src="{{ URL::asset('build/plugins/apexchart/apexcharts.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Clickable KPI cards
            document.querySelectorAll('.adm-kpi.is-link').forEach(function (card) {
                card.addEventListener('click', function () {
                    window.location.href = card.dataset.href;
                });
            });

            // Expiry week / month toggles
            document.querySelectorAll('.expiry-toggle').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const group = btn.dataset.group;
                    document.querySelectorAll('.expiry-toggle[data-group="' + group + '"]').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    ['week', 'month'].forEach(function (p) {
                        document.getElementById('expiry-' + group + '-' + p).classList.toggle('d-none', p !== btn.dataset.target);
                    });
                });
            });

            if (typeof ApexCharts === 'undefined') return;

            const isRtl = document.documentElement.dir === 'rtl';
            const days = @json($data['chart_days']);
            const currency = @json($currency);
            const fmt = v => Math.round(v).toLocaleString();
            const bookingsName = @json(trans('main.dash_reservations'));
            const revenueName = @json(trans('main.dash_revenue'));
            const seriesData = {
                bookings: { name: bookingsName, type: 'column', data: @json($data['chart_reservations']) },
                revenue: { name: revenueName, type: 'area', data: @json($data['chart_revenue']) },
            };

            const mainChart = new ApexCharts(document.querySelector('#chart-reservations-30'), {
                chart: { height: 320, type: 'line', toolbar: { show: false }, fontFamily: 'inherit', zoom: { enabled: false } },
                series: [seriesData.bookings, seriesData.revenue],
                colors: ['#2E37A4', '#16A34A'],
                stroke: { width: [0, 2.5], curve: 'smooth' },
                fill: { type: ['solid', 'gradient'], gradient: { opacityFrom: 0.25, opacityTo: 0.02 } },
                plotOptions: { bar: { columnWidth: '45%', borderRadius: 4 } },
                dataLabels: { enabled: false },
                xaxis: { categories: days, tickAmount: 10, labels: { rotate: 0, style: { fontSize: '11px', colors: '#8A94A6' } }, axisBorder: { show: false }, axisTicks: { show: false } },
                yaxis: [
                    { seriesName: bookingsName, labels: { formatter: fmt, style: { colors: '#8A94A6' } }, opposite: isRtl },
                    { seriesName: revenueName, labels: { formatter: fmt, style: { colors: '#8A94A6' } }, opposite: !isRtl }
                ],
                tooltip: { shared: true, intersect: false, y: { formatter: (v, { seriesIndex, w }) => w.config.series[seriesIndex].name === revenueName ? fmt(v) + ' ' + currency : fmt(v) } },
                legend: { position: 'top', horizontalAlign: isRtl ? 'right' : 'left', markers: { radius: 12 } },
                grid: { borderColor: '#F1F3F8', strokeDashArray: 4 }
            });
            mainChart.render();

            document.querySelectorAll('.adm-seg [data-series]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    btn.parentElement.querySelectorAll('.btn').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    const s = btn.dataset.series;
                    mainChart.showSeries(bookingsName);
                    mainChart.showSeries(revenueName);
                    if (s === 'bookings') mainChart.hideSeries(revenueName);
                    if (s === 'revenue') mainChart.hideSeries(bookingsName);
                });
            });

            new ApexCharts(document.querySelector('#chart-users-30'), {
                chart: { height: 260, type: 'area', toolbar: { show: false }, fontFamily: 'inherit', sparkline: { enabled: false }, zoom: { enabled: false } },
                series: [{ name: @json(trans('main.dash_new_users')), data: @json($data['chart_users']) }],
                colors: ['#0EA5E9'],
                stroke: { width: 2.5, curve: 'smooth' },
                fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.02 } },
                dataLabels: { enabled: false },
                xaxis: { categories: days, labels: { show: false }, axisBorder: { show: false }, axisTicks: { show: false } },
                yaxis: { labels: { formatter: fmt, style: { colors: '#8A94A6' } }, opposite: isRtl },
                grid: { borderColor: '#F1F3F8', strokeDashArray: 4 }
            }).render();

            const statusEl = document.querySelector('#chart-status');
            if (statusEl) {
                new ApexCharts(statusEl, {
                    chart: { height: 220, type: 'donut', fontFamily: 'inherit' },
                    series: @json($statusCounts),
                    labels: @json($statusLabels),
                    colors: @json($statusColors),
                    legend: { show: false },
                    stroke: { width: 2 },
                    dataLabels: { enabled: false },
                    plotOptions: { pie: { donut: { size: '72%', labels: { show: true, total: { show: true, label: @json(trans('main.dash_total_appointments')), formatter: w => fmt(w.globals.seriesTotals.reduce((a, b) => a + b, 0)) } } } } }
                }).render();
            }
        });
    </script>

@endsection
