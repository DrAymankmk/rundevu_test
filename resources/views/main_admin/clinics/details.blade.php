<?php $page = 'patient-details'; ?>
@extends('layout_new.mainlayout')

@push('styles')
    <style>
        .clinic-stats .clinic-kpi { border: 1px solid #EEF0F6; border-radius: 14px; box-shadow: 0 1px 2px rgba(16, 24, 40, .04); }
        .clinic-stats .clinic-kpi-label { color: #6B7280; font-size: 13px; }
        .clinic-stats .clinic-kpi-value { font-size: 1.45rem; font-weight: 800; color: #111827; line-height: 1.2; margin: 0; }
        .clinic-stats .clinic-kpi-sub { font-size: 12px; color: #8A94A6; margin-top: .35rem; }
        .clinic-stats .clinic-kpi-icon { width: 42px; height: 42px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; background: var(--tone-bg, #EEF0FF); color: var(--tone, #2E37A4); font-size: 20px; flex-shrink: 0; }
        .clinic-stats .adm-tone-primary { --tone: #2E37A4; --tone-bg: #EEF0FF; }
        .clinic-stats .adm-tone-success { --tone: #16A34A; --tone-bg: #EAF8EF; }
        .clinic-stats .adm-tone-info { --tone: #0284C7; --tone-bg: #E6F5FC; }
        .clinic-stats .adm-tone-warning { --tone: #D97706; --tone-bg: #FEF5E6; }
        .clinic-stats .adm-tone-danger { --tone: #DC2626; --tone-bg: #FDECEC; }
        .clinic-stats .adm-tone-purple { --tone: #7C3AED; --tone-bg: #F3EDFF; }
    </style>
@endpush

@section('content')

    <!-- ========================
        Start Page Content
    ========================= -->

    <div class="page-wrapper">

        <!-- Start Content -->
        <div class="content">

            <!-- page header start -->
            <div class="mb-4">
                <h6 class="fw-bold mb-0 d-flex align-items-center"> <a href="{{route('clinics')}}" class="text-dark"> <i class="ti ti-chevron-left me-1"></i>{{ trans('main.clinics') }}</a></h6>
            </div>
            <!-- page header end -->

            @php
                $fmt = fn ($v) => number_format((float) $v);
                $clinicKpis = [
                    ['icon' => 'ti-stethoscope', 'tone' => 'info', 'label' => trans('main.dash_total_doctors'), 'value' => $fmt($stats['doctors'] ?? 0), 'sub' => ($stats['receptionists'] ?? 0) . ' ' . trans('admin.receptionists')],
                    ['icon' => 'ti-users', 'tone' => 'success', 'label' => trans('main.dash_total_patients'), 'value' => $fmt($stats['patients'] ?? 0), 'sub' => null],
                    ['icon' => 'ti-calendar-event', 'tone' => 'purple', 'label' => trans('main.dash_total_appointments'), 'value' => $fmt($stats['appointments'] ?? 0), 'sub' => trans('main.dash_today_appointments') . ': ' . $fmt($stats['today_appointments'] ?? 0)],
                    ['icon' => 'ti-calendar-check', 'tone' => 'primary', 'label' => trans('main.doctor_details.reservations_done'), 'value' => $fmt($stats['completed_appointments'] ?? 0), 'sub' => null],
                    ['icon' => 'ti-building', 'tone' => 'info', 'label' => trans('main.no.branches'), 'value' => $fmt($stats['branches'] ?? 0), 'sub' => ($stats['specialties'] ?? 0) . ' ' . trans('admin.specialties')],
                    ['icon' => 'ti-discount-2', 'tone' => 'warning', 'label' => trans('admin.offers'), 'value' => $fmt($stats['offers'] ?? 0), 'sub' => null],
                    ['icon' => 'ti-star', 'tone' => 'warning', 'label' => trans('main.dash_avg_rating'), 'value' => ($stats['avg_rating'] ?? 0) . ' / 5', 'sub' => $fmt($stats['ratings_count'] ?? 0) . ' ' . trans('main.dash_ratings')],
                    ['icon' => 'ti-message-report', 'tone' => 'danger', 'label' => trans('main.dash_complaints'), 'value' => $fmt($stats['complaints'] ?? 0), 'sub' => $fmt($stats['points'] ?? 0) . ' ' . trans('main.clinic_points')],
                ];
            @endphp

            <div class="clinic-stats mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0"><i class="ti ti-chart-bar me-1"></i>@lang('main.statistics')</h5>
                </div>
                <div class="row g-3">
                    @foreach($clinicKpis as $kpi)
                        <div class="col-6 col-md-4 col-xl-3">
                            <div class="card clinic-kpi adm-tone-{{ $kpi['tone'] }} h-100 mb-0">
                                <div class="card-body">
                                    <div class="d-flex align-items-start justify-content-between gap-2">
                                        <div>
                                            <p class="clinic-kpi-label mb-1">{{ $kpi['label'] }}</p>
                                            <h4 class="clinic-kpi-value">{{ $kpi['value'] }}</h4>
                                            @if(!empty($kpi['sub']))
                                                <p class="clinic-kpi-sub mb-0">{{ $kpi['sub'] }}</p>
                                            @endif
                                        </div>
                                        <span class="clinic-kpi-icon"><i class="ti {{ $kpi['icon'] }}"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- card start -->
            <div class="card">
                <div class="row align-items-end">
                    <div class="col-xl-9 col-lg-8">
                        <div class="d-sm-flex align-items-center position-relative z-0 overflow-hidden p-3">
{{--                            <img src="{{$clinic->qr_code}}" alt="img" class="z-n1 position-absolute end-0 top-0 d-none d-lg-flex">--}}
                            <a href="javascript:void(0);" class="avatar avatar-xxxl patient-avatar me-2 flex-shrink-0">
                                <img src="{{$clinic->image}}" alt="product" class="rounded">
                            </a>
                            <div>
                                <p class="text-primary mb-1">{{ $clinic->ID_Number ?? null }}</p>
                                <h5 class="mb-1"><a href="javascript:void(0);" class="fw-bold">{{ $clinic->name ?? null }}</a></h5>
                                <p class="mb-3">{{ $clinic->address ?? null }}</p>
                                <div class="d-flex align-items-center flex-wrap">
                                    <p class="mb-0 d-inline-flex align-items-center"><i class="ti ti-phone me-1 text-dark"></i>@lang('main.Phone') : <span class="text-dark ms-1">{{ $clinic->phone }}</span></p>
                                    <span class="mx-2 text-light">|</span>
                                    <p class="mb-0 d-inline-flex align-items-center"><i class="ti ti-calendar-time me-1 text-dark"></i>{{ trans('admin.Created Date') }}: <span class="text-dark ms-1">{{ $clinic->created_at->format('d M Y') }}</span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-4">
                        <div class="p-3 text-lg-end">
                            <div class="mb-4">
                                <a href="tel:{{$clinic->phone}}" class="btn btn-outline-white shadow-sm rounded-circle d-inline-flex align-items-center p-2 fs-14 me-2"><i class="ti ti-phone"></i></a>
                                <a href="mailto:{{$clinic->email}}" class="btn btn-outline-white shadow-sm rounded-circle d-inline-flex align-items-center p-2 fs-14 me-2"><i class="ti ti-mail"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- card end -->

            <!-- row start -->
            <div class="row">
                <div class="col-xl-12 d-flex">
                    <div class="card shadow-sm flex-fill w-100">
                        <div class="card-header">
                            <h5 class="fw-bold mb-0"><i class="ti ti-user-star me-1"></i>@lang('main.about_clinic')</h5>
                        </div>
                        <div class="card-body pb-0">
                            @php
                                $detailsContractModel = optional($clinic->contract)->contract_model ?? 'cash_commission';
                                $detailsPaymentMethod = optional($clinic->contract)->payment_method ?? 'cash';
                            @endphp
                            <div class="row">
                                <div class="col-sm-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-package fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">@lang('main.package_type')</h6>
                                            <p class="mb-0">{{ app()->getLocale() == 'en' ? $clinic->currentPackage?->name_en : $clinic->currentPackage?->name_ar }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-file-dollar fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">@lang('main.contract_model')</h6>
                                            <p class="mb-0">
                                                @if($detailsContractModel === 'annual_subscription')
                                                    @lang('main.contract_annual_subscription_short')
                                                @elseif($detailsContractModel === 'online_payment_commission')
                                                    @lang('main.contract_online_payment_commission_short')
                                                @else
                                                    @lang('main.contract_cash_commission_short')
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-credit-card fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">@lang('main.contract_payment_method')</h6>
                                            <p class="mb-0">
                                                {{ $detailsPaymentMethod === 'online' ? __('main.payment_online') : __('main.payment_cash') }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-calendar-time fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">@lang('main.expired_date')</h6>
                                            <p class="mb-0">{{ $clinic->package_end_date ?? null }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-calendar-check fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">@lang('main.trial_ends_at')</h6>
                                            <p class="mb-0">{{ optional($clinic->trial_ends_at)->format('Y-m-d') ?? __('main.not_applicable') }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-calendar-event fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">@lang('main.contract_number')</h6>
                                            <p class="mb-0">{{ $clinic->communication_officer_phone ?? null }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-droplet fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">@lang('main.communication_officer')</h6>
                                            <p class="mb-0">{{ $clinic->communication_officer ?? null }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-gender-male fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">@lang('main.responsible_person_name')</h6>
                                            <p class="mb-0">{{ $clinic->monitor_username ?? null }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-mail fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">@lang('main.Email Address')</h6>
                                            <p class="mb-0 text-break">{{ $clinic->email ?? null }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-sm-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-placeholder fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">@lang('main.city')</h6>
                                            <p class="mb-0 text-break">{{ $clinic->city->name_ar ?? null }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-sm-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-link fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">@lang('main.website')</h6>
                                            <p class="mb-0 text-break">{{ $clinic->website ?? null }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-12">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="avatar rounded-circle bg-light text-dark flex-shrink-0 me-2"><i class="ti ti-share fs-16"></i></span>
                                        <div>
                                            <h6 class="fs-13 fw-bold mb-1">Social Media</h6>
                                            <p class="mb-0 text-break">
                                                @foreach([
                                                    'Facebook' => $clinic->facebook_url,
                                                    'Instagram' => $clinic->instagram_url,
                                                    'TikTok' => $clinic->tiktok_url,
                                                    'Snapchat' => $clinic->snapchat_url,
                                                    'YouTube' => $clinic->youtube_url,
                                                ] as $label => $url)
                                                    @if($url)
                                                        <a href="{{ $url }}" target="_blank" class="me-3">{{ $label }}</a>
                                                    @endif
                                                @endforeach
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- row end -->
            @include('components.seo-form', [
                 'languages' => $languages,
                 'seo' => $clinic->seoMeta,
                 'entity' => $clinic,
                'showEntitySlugs' => true,
                 'formAction' => route('update-clinic-seo', $clinic->id),
             ])
            @php
                $contract = $clinic->contract ?: new \App\Models\ClinicContract(\App\Models\ClinicContract::defaultAttributes());
                $contractModel = old('contract_model', $contract->contract_model);
                $paymentMethod = old('payment_method', $contract->payment_method ?? 'cash');
            @endphp
            <div class="row">
                <div class="col-xl-12 d-flex">
                    <div class="card shadow-sm flex-fill w-100">
                        <div class="card-header">
                            <h5 class="fw-bold mb-0"><i class="ti ti-file-dollar me-1"></i>@lang('main.contract_booking_system')</h5>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('update-clinic', $clinic->id) }}" method="POST" id="clinic-details-form">
                                @csrf
                                <div class="row g-3 mb-3">
                                    <div class="col-lg-6">
                                        <label class="form-label">@lang('admin.name_en')</label>
                                        <input type="text" name="name_en" class="form-control" value="{{ old('name_en', $clinic->name_en) }}">
                                    </div>
                                    <div class="col-lg-6">
                                        <label class="form-label">@lang('admin.address_en')</label>
                                        <input type="text" name="address_en" class="form-control" value="{{ old('address_en', $clinic->address_en) }}">
                                    </div>
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-lg-12">
                                        <label class="form-label">@lang('admin.address')</label>
                                        <input type="text" name="address" id="clinic_details_address" class="form-control" value="{{ old('address', $clinic->address) }}">
                                    </div>
                                    <div class="col-lg-12">
                                        <div id="clinic_details_map" style="width: 100%; height: 320px; border-radius: 8px; overflow: hidden;"></div>
                                    </div>
                                </div>
                                <input type="hidden" name="lat" id="clinic_details_lat" value="{{ old('lat', $clinic->lat) }}">
                                <input type="hidden" name="lng" id="clinic_details_lng" value="{{ old('lng', $clinic->lng) }}">
                                <div class="row g-3 align-items-end">
                                    <div class="col-lg-4">
                                        <label class="form-label">@lang('main.contract_model')</label>
                                        <select name="contract_model" id="contract_model" class="form-control">
                                            <option value="cash_commission" {{ $contractModel === 'cash_commission' ? 'selected' : '' }}>@lang('main.contract_cash_commission')</option>
                                            <option value="online_payment_commission" {{ $contractModel === 'online_payment_commission' ? 'selected' : '' }}>@lang('main.contract_online_payment_commission')</option>
                                            <option value="annual_subscription" {{ $contractModel === 'annual_subscription' ? 'selected' : '' }}>@lang('main.contract_annual_subscription')</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-2">
                                        <label class="form-label">@lang('main.contract_payment_method')</label>
                                        <select name="payment_method" id="payment_method" class="form-control">
                                            <option value="cash" {{ $paymentMethod === 'cash' ? 'selected' : '' }}>@lang('main.payment_cash')</option>
                                            <option value="online" {{ $paymentMethod === 'online' ? 'selected' : '' }}>@lang('main.payment_online')</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-2 contract-commission-field">
                                        <label class="form-label">@lang('main.platform_commission_rate')</label>
                                        <input type="number" name="commission_rate" class="form-control" min="0" max="100" step="0.01" value="{{ old('commission_rate', $contract->commission_rate) }}">
                                    </div>
                                    <div class="col-lg-2 contract-commission-field">
                                        <label class="form-label">@lang('main.minimum_consultation_commission')</label>
                                        <input type="number" name="minimum_consultation_commission" class="form-control" min="0" step="0.01" value="{{ old('minimum_consultation_commission', $contract->minimum_consultation_commission) }}">
                                    </div>
                                    <div class="col-lg-2">
                                        <label class="form-label">@lang('main.trial_ends_at')</label>
                                        <input type="date" name="trial_ends_at" class="form-control" value="{{ old('trial_ends_at', optional($clinic->trial_ends_at)->format('Y-m-d')) }}">
                                    </div>
                                    <div class="col-lg-2 contract-subscription-field">
                                        <label class="form-label">@lang('main.annual_subscription_amount')</label>
                                        <input type="number" name="annual_subscription_amount" class="form-control" min="0" step="0.01" value="{{ old('annual_subscription_amount', $contract->annual_subscription_amount) }}">
                                    </div>
                                    <div class="col-lg-2 contract-subscription-field">
                                        <label class="form-label">@lang('main.annual_subscription_starts_at')</label>
                                        <input type="date" name="annual_subscription_starts_at" class="form-control" value="{{ old('annual_subscription_starts_at', optional($contract->annual_subscription_starts_at)->format('Y-m-d')) }}">
                                    </div>
                                    <div class="col-lg-2 contract-subscription-field">
                                        <label class="form-label">@lang('main.annual_subscription_ends_at')</label>
                                        <input type="date" name="annual_subscription_ends_at" class="form-control" value="{{ old('annual_subscription_ends_at', optional($contract->annual_subscription_ends_at)->format('Y-m-d')) }}">
                                    </div>
                                    <div class="col-lg-9">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="rendezvous_badge_enabled" value="1" id="rendezvous_badge_enabled" {{ old('rendezvous_badge_enabled', $contract->rendezvous_badge_enabled) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="rendezvous_badge_enabled">@lang('main.rendezvous_badge_enabled')</label>
                                        </div>
                                    </div>

                                    <div class="row g-3 align-items-end mt-1">
                                        <div class="col-lg-4">
                                            <label class="form-label">@lang('main.deal_revenue_type')</label>
                                            <select name="deal_revenue_type" class="form-control">
                                                <option value="">—</option>
                                                <option value="percentage" {{ old('deal_revenue_type', $contract->deal_revenue_type) === 'percentage' ? 'selected' : '' }}>@lang('main.deal_revenue_percentage')</option>
                                                <option value="fixed" {{ old('deal_revenue_type', $contract->deal_revenue_type) === 'fixed' ? 'selected' : '' }}>@lang('main.deal_revenue_fixed')</option>
                                            </select>
                                        </div>
                                        <div class="col-lg-4">
                                            <label class="form-label">@lang('main.deal_revenue_amount')</label>
                                            <input type="number" name="deal_revenue_amount" class="form-control" min="0" step="0.01" value="{{ old('deal_revenue_amount', $contract->deal_revenue_amount ?? 0) }}">
                                        </div>
                                    </div>

                                    <div class="col-lg-3 text-lg-end">
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="ti ti-device-floppy me-1"></i>@lang('main.save_contract')
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- tab start -->
            <ul class="nav nav-tabs nav-bordered mb-3" id="appTypeTabs">
                <li class="nav-item">
                    <a href="#appointments" data-bs-toggle="tab" aria-expanded="false" class="nav-link active bg-transparent">
                        <span>@lang('main.Appointments')</span>
                    </a>
                </li>
                @foreach($app_types as $index=>$app_type)
                <li class="nav-item">
                    <a href="javascript:void(0);"  class="nav-link bg-transparent"
                       data-id="{{ $app_type->id }}" data-clinic = {{$clinic->id}} data-bs-toggle="tab" aria-expanded="true" >
                        <span>{{ app()->getLocale() == 'en' ? $app_type->name_en : $app_type->name_ar }}</span>
                    </a>
                </li>
                @endforeach
            </ul>
            <!-- tab end -->

            <!-- tab content start -->
            <div class="tab-content">
                <div class="tab-pane show active" id="appointments">
                    <!--  Start Filter -->
                    <div class=" d-flex align-items-center justify-content-between flex-wrap">
                        <div class="d-flex align-items-center gap-2">
                            <div class="search-set mb-3">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <div class="table-search d-flex align-items-center mb-0">
                                        <div class="search-input">
                                            <a href="javascript:void(0);" class="btn-searchset"></a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex right-content align-items-center flex-wrap mb-3">
                                <div class="reportrange-picker d-flex align-items-center reportrange">
                                    <i class="ti ti-calendar text-gray-5 fs-14 me-1"></i><span class="reportrange-picker-field">16 Apr 25 - 16 Apr 25</span>
                                </div>
                            </div>
                        </div>

{{--                        <div class="d-flex table-dropdown mb-3 right-content align-items-center flex-wrap row-gap-3">--}}
{{--                            <div class="dropdown me-2">--}}
{{--                                <a href="javascript:void(0);" class="bg-white border rounded btn btn-md text-dark fs-14 py-1 align-items-center d-flex fw-normal" data-bs-toggle="dropdown" data-bs-auto-close="outside">--}}
{{--                                    <i class="ti ti-filter text-gray-5 me-1"></i>@lang('admin.Filters')--}}
{{--                                </a>--}}
{{--                                <div class="dropdown-menu dropdown-lg dropdown-menu-end filter-dropdown p-0">--}}
{{--                                    <div class="d-flex align-items-center justify-content-between border-bottom filter-header">--}}
{{--                                        <h4 class="mb-0 fw-bold">@lang('admin.Filter')</h4>--}}
{{--                                        <div class="d-flex align-items-center">--}}
{{--                                            <a href="javascript:void(0);" class="link-danger text-decoration-underline">@lang('admin.Clear All')</a>--}}
{{--                                        </div>--}}
{{--                                    </div>--}}
{{--                                    <form action="#">--}}
{{--                                        <div class="filter-body pb-0">--}}
{{--                                            <div class="mb-3">--}}
{{--                                                <div class="d-flex align-items-center justify-content-between">--}}
{{--                                                    <label class="form-label">Doctor</label>--}}
{{--                                                    <a href="javascript:void(0);" class="link-primary mb-1">Reset</a>--}}
{{--                                                </div>--}}
{{--                                                <div class="dropdown">--}}
{{--                                                    <a href="javascript:void(0);" class="dropdown-toggle btn bg-white  d-flex align-items-center justify-content-start fs-13 p-2 fw-normal border" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="true">--}}
{{--                                                        Select <i class="ti ti-chevron-down ms-auto"></i>--}}
{{--                                                    </a>--}}
{{--                                                    <div class="dropdown-menu shadow-lg w-100 dropdown-info p-3">--}}
{{--                                                        <div class="mb-3">--}}
{{--                                                            <div class="input-icon-start input-icon position-relative">--}}
{{--                                                                <span class="input-icon-addon fs-12">--}}
{{--                                                                    <i class="ti ti-search"></i>--}}
{{--                                                                </span>--}}
{{--                                                                <input type="text" class="form-control form-control-md" placeholder="Search">--}}
{{--                                                            </div>--}}
{{--                                                        </div>--}}
{{--                                                        <ul class="mb-3">--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    <span class="avatar avatar-xs rounded-circle me-2"><img src="{{URL::asset('build/img/doctors/doctor-01.jpg')}}" class="flex-shrink-0 rounded-circle" alt="img"></span>Dr. Mick Thompson--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    <span class="avatar avatar-xs rounded-circle me-2"><img src="{{URL::asset('build/img/doctors/doctor-02.jpg')}}" class="flex-shrink-0 rounded-circle" alt="img"></span>Dr. Sarah Johnson--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    <span class="avatar avatar-xs rounded-circle me-2"><img src="{{URL::asset('build/img/doctors/doctor-03.jpg')}}" class="flex-shrink-0 rounded-circle" alt="img"></span>Dr. Emily Carter--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    <span class="avatar avatar-xs rounded-circle me-2"><img src="{{URL::asset('build/img/doctors/doctor-04.jpg')}}" class="flex-shrink-0 rounded-circle" alt="img"></span>Dr. David Lee--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-0">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    <span class="avatar avatar-xs rounded-circle me-2"><img src="{{URL::asset('build/img/doctors/doctor-05.jpg')}}" class="flex-shrink-0 rounded-circle" alt="img"></span>Dr. Anna Kim--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                        </ul>--}}
{{--                                                        <div class="row g-2">--}}
{{--                                                            <div class="col-6">--}}
{{--                                                                <a href="javascript:void(0);" class="btn btn-outline-white w-100 close-filter">Cancel</a>--}}
{{--                                                            </div>--}}
{{--                                                            <div class="col-6">--}}
{{--                                                                <a href="javascript:void(0);" class="btn btn-primary w-100">Select</a>--}}
{{--                                                            </div>--}}
{{--                                                        </div>--}}
{{--                                                    </div>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="mb-3">--}}
{{--                                                <div class="d-flex align-items-center justify-content-between">--}}
{{--                                                    <label class="form-label">Designation</label>--}}
{{--                                                    <a href="javascript:void(0);" class="link-primary mb-1">Reset</a>--}}
{{--                                                </div>--}}
{{--                                                <div class="dropdown">--}}
{{--                                                    <a href="javascript:void(0);" class="dropdown-toggle btn bg-white  d-flex align-items-center justify-content-start fs-13 p-2 fw-normal border" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="true">--}}
{{--                                                        Select <i class="ti ti-chevron-down ms-auto"></i>--}}
{{--                                                    </a>--}}
{{--                                                    <div class="dropdown-menu shadow-lg w-100 dropdown-info p-3">--}}
{{--                                                        <div class="mb-3">--}}
{{--                                                            <div class="input-icon-start input-icon position-relative">--}}
{{--                                                                <span class="input-icon-addon fs-12">--}}
{{--                                                                    <i class="ti ti-search"></i>--}}
{{--                                                                </span>--}}
{{--                                                                <input type="text" class="form-control form-control-md" placeholder="Search">--}}
{{--                                                            </div>--}}
{{--                                                        </div>--}}
{{--                                                        <ul class="mb-3">--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Cardiologist--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Orthopedic Surgeon--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Pediatrician--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Gynecologist--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Psychiatrist--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Neurosurgeon--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Oncologist--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Pulmonologist--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Urologist--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Dermatologist--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                        </ul>--}}
{{--                                                        <div class="row g-2">--}}
{{--                                                            <div class="col-6">--}}
{{--                                                                <a href="javascript:void(0);" class="btn btn-outline-white w-100 close-filter">Cancel</a>--}}
{{--                                                            </div>--}}
{{--                                                            <div class="col-6">--}}
{{--                                                                <a href="javascript:void(0);" class="btn btn-primary w-100">Select</a>--}}
{{--                                                            </div>--}}
{{--                                                        </div>--}}
{{--                                                    </div>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="mb-3">--}}
{{--                                                <div class="d-flex align-items-center justify-content-between">--}}
{{--                                                    <label class="form-label">Mode</label>--}}
{{--                                                    <a href="javascript:void(0);" class="link-primary mb-1">Reset</a>--}}
{{--                                                </div>--}}
{{--                                                <div class="dropdown">--}}
{{--                                                    <a href="javascript:void(0);" class="dropdown-toggle btn bg-white  d-flex align-items-center justify-content-start fs-13 p-2 fw-normal border" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="true">--}}
{{--                                                        Select <i class="ti ti-chevron-down ms-auto"></i>--}}
{{--                                                    </a>--}}
{{--                                                    <div class="dropdown-menu shadow-lg w-100 dropdown-info p-3">--}}
{{--                                                        <div class="mb-3">--}}
{{--                                                            <div class="input-icon-start input-icon position-relative">--}}
{{--                                                                <span class="input-icon-addon fs-12">--}}
{{--                                                                    <i class="ti ti-search"></i>--}}
{{--                                                                </span>--}}
{{--                                                                <input type="text" class="form-control form-control-md" placeholder="Search">--}}
{{--                                                            </div>--}}
{{--                                                        </div>--}}
{{--                                                        <ul class="mb-3">--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    In Person--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-0">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Online--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                        </ul>--}}
{{--                                                        <div class="row g-2">--}}
{{--                                                            <div class="col-6">--}}
{{--                                                                <a href="javascript:void(0);" class="btn btn-outline-white w-100 close-filter">Cancel</a>--}}
{{--                                                            </div>--}}
{{--                                                            <div class="col-6">--}}
{{--                                                                <a href="javascript:void(0);" class="btn btn-primary w-100">Select</a>--}}
{{--                                                            </div>--}}
{{--                                                        </div>--}}
{{--                                                    </div>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="mb-3">--}}
{{--                                                <label class="form-label mb-1 text-dark fs-14 fw-medium">Date<span class="text-danger">*</span></label>--}}
{{--                                                <div class="input-icon-end position-relative">--}}
{{--                                                    <input type="text" class="form-control bookingrange" placeholder="dd/mm/yyyy">--}}
{{--                                                    <span class="input-icon-addon">--}}
{{--                                                        <i class="ti ti-calendar"></i>--}}
{{--                                                    </span>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="mb-3">--}}
{{--                                                <div class="d-flex align-items-center justify-content-between">--}}
{{--                                                    <label class="form-label">Status</label>--}}
{{--                                                    <a href="javascript:void(0);" class="link-primary mb-1">Reset</a>--}}
{{--                                                </div>--}}
{{--                                                <div class="dropdown">--}}
{{--                                                    <a href="javascript:void(0);" class="dropdown-toggle btn bg-white  d-flex align-items-center justify-content-start fs-13 p-2 fw-normal border" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="true">--}}
{{--                                                        Select <i class="ti ti-chevron-down ms-auto"></i>--}}
{{--                                                    </a>--}}
{{--                                                    <div class="dropdown-menu shadow-lg w-100 dropdown-info p-3">--}}
{{--                                                        <div class="mb-3">--}}
{{--                                                            <div class="input-icon-start input-icon position-relative">--}}
{{--                                                                <span class="input-icon-addon fs-12">--}}
{{--                                                                    <i class="ti ti-search"></i>--}}
{{--                                                                </span>--}}
{{--                                                                <input type="text" class="form-control form-control-md" placeholder="Search">--}}
{{--                                                            </div>--}}
{{--                                                        </div>--}}
{{--                                                        <ul class="mb-3">--}}
{{--                                                            <li class="mb-1">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Checked Out--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-0">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Checked In--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-0">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Cancelled--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-0">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Schedule--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                            <li class="mb-0">--}}
{{--                                                                <label class="dropdown-item px-2 d-flex align-items-center text-dark">--}}
{{--                                                                    <input class="form-check-input m-0 me-2" type="checkbox">--}}
{{--                                                                    Confirmed--}}
{{--                                                                </label>--}}
{{--                                                            </li>--}}
{{--                                                        </ul>--}}
{{--                                                        <div class="row g-2">--}}
{{--                                                            <div class="col-6">--}}
{{--                                                                <a href="javascript:void(0);" class="btn btn-outline-white w-100 close-filter">Cancel</a>--}}
{{--                                                            </div>--}}
{{--                                                            <div class="col-6">--}}
{{--                                                                <a href="javascript:void(0);" class="btn btn-primary w-100">Select</a>--}}
{{--                                                            </div>--}}
{{--                                                        </div>--}}
{{--                                                    </div>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                        </div>--}}
{{--                                        <div class="filter-footer d-flex align-items-center justify-content-end border-top">--}}
{{--                                            <a href="javascript:void(0);" class="btn btn-light btn-md me-2 fw-medium close-filter">Close</a>--}}
{{--                                            <button type="submit" class="btn btn-primary btn-md fw-medium">Filter</button>--}}
{{--                                        </div>--}}
{{--                                    </form>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
                    </div>
                    <!--  End Filter -->

                    <!--  Start Table -->
                    <div class="table-responsive">
                        <table class="table datatable table-nowrap">
                            <thead class="">
                            <tr>
                                <th class="no-sort">
                                    @lang('main.Date & Time')
                                </th>
                                <th>@lang('main.User Name')</th>
                                <th>@lang('main.Doctor Name')</th>
                                <th>@lang('admin.ID_Number')</th>
                                <th>@lang('admin.file_number')</th>
                                <th>@lang('admin.status')</th>
{{--                                <th>@lang('admin.action')</th>--}}
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($clinic->reservations_clinics as $reservation)
                            <tr>
                                <td>{{ $reservation->date }} - {{ $reservation->appointment }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <a href="{{url('doctor-details')}}" class="avatar me-2 flex-shrink-0">
                                            <img src="{{ $reservation->user->image ?? null }}" alt="img" class="rounded-circle">
                                        </a>
                                        <div>
                                            <h6 class="fs-14 mb-1 text-truncate"><a href="{{ route('doctor-details',$reservation->doctor_id) }}" class="fw-semibold">{{ $reservation->user->name }}</a></h6>
                                            <p class="mb-0 fs-13 text-truncate">@if($reservation->user->gender == 1) @lang('admin.male')@else @lang('admin.female') @endif , {{ $reservation->user->phone }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <a href="{{url('doctor-details')}}" class="avatar me-2 flex-shrink-0">
                                            <img src="{{ $reservation->doctor->image }}" alt="img" class="rounded-circle">
                                        </a>
                                        <div>
                                            <h6 class="fs-14 mb-1 text-truncate"><a href="{{url('doctor-details')}}" class="fw-semibold">{{ $reservation->doctor->name }}</a></h6>
                                            <p class="mb-0 fs-13 text-truncate">{{ $reservation->doctor->phone ?? null }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $reservation->user->ID_Number ?? null }}</td>
                                <td>{{ $reservation->user->file_number ?? null }}</td>
                                @php
                                    if ($reservation->status_id == 1) {
                                        $color = "badge-soft-warning rounded text-warning";
                                    } elseif ($reservation->status_id == 2) {
                                        $color = "badge-soft-success rounded text-success";
                                    } elseif ($reservation->status_id == 6) {
                                        $color = "badge-soft-info rounded text-info";
                                    } else {
                                        $color = "badge-soft-danger rounded text-danger";
                                    }
                                @endphp

                                <td> <span class="badge fs-13 {{$color ?? null}} fw-medium">{{ app()->getLocale() == 'en' ? $reservation->reservation_status->name_en : $reservation->reservation_status->name_ar }}</span> </td>


{{--                                <td class="action-item">--}}
{{--                                    <a href="javascript:void(0);" data-bs-toggle="dropdown">--}}
{{--                                        <i class="ti ti-dots-vertical"></i>--}}
{{--                                    </a>--}}
{{--                                    <ul class="dropdown-menu p-2">--}}
{{--                                        <li>--}}
{{--                                            <a href="javascript:void(0);" class="dropdown-item d-flex align-items-center" data-bs-toggle="offcanvas" data-bs-target="#view_details">View</a>--}}
{{--                                        </li>--}}
{{--                                        <li>--}}
{{--                                            <a href="javascript:void(0);" class="dropdown-item d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#delete_modal">Delete</a>--}}
{{--                                        </li>--}}
{{--                                    </ul>--}}
{{--                                </td>--}}
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <!--  End Table -->

                </div>
                    <div class="tab-pane fade show active" id="dynamicTabContent">
                        <p class="text-muted">@lang('main.loading')</p>
                </div>
            </div>
            <!-- tab content end -->
        </div>
        <!-- End Content -->

        @component('components.footer')
        @endcomponent
    </div>

    <div class="modal fade" id="doctorSeoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        {{ __('seo.edit_seo') }}
                        <span class="text-muted fs-14" id="doctorSeoModalSubtitle"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="doctorSeoModalBody">
                    <p class="text-muted mb-0">@lang('main.loading')</p>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================
        End Page Content
    ========================= -->


    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const model = document.getElementById('contract_model');
            const paymentMethod = document.getElementById('payment_method');
            const subscriptionFields = document.querySelectorAll('.contract-subscription-field');
            const commissionFields = document.querySelectorAll('.contract-commission-field');
            const doctorSeoModalEl = document.getElementById('doctorSeoModal');
            const doctorSeoModalBody = document.getElementById('doctorSeoModalBody');
            const doctorSeoModalSubtitle = document.getElementById('doctorSeoModalSubtitle');
            const doctorSeoModal = doctorSeoModalEl && window.bootstrap
                ? bootstrap.Modal.getOrCreateInstance(doctorSeoModalEl)
                : null;
            const paymentOptions = {
                cash: '@lang('main.payment_cash')',
                online: '@lang('main.payment_online')',
            };

            function setPaymentOptions(options, selectedValue) {
                paymentMethod.innerHTML = '';
                options.forEach(value => {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = paymentOptions[value];
                    option.selected = value === selectedValue;
                    paymentMethod.appendChild(option);
                });
            }

            function toggleContractFields() {
                if (!model) {
                    return;
                }

                const isSubscription = model.value === 'annual_subscription';
                subscriptionFields.forEach(field => field.style.display = isSubscription ? '' : 'none');
                commissionFields.forEach(field => field.style.display = isSubscription ? 'none' : '');

                if (!paymentMethod) {
                    return;
                }

                if (model.value === 'online_payment_commission') {
                    setPaymentOptions(['online'], 'online');
                    paymentMethod.disabled = true;
                } else if (model.value === 'cash_commission') {
                    setPaymentOptions(['cash'], 'cash');
                    paymentMethod.disabled = true;
                } else {
                    setPaymentOptions(['cash', 'online'], paymentMethod.value || 'cash');
                    paymentMethod.disabled = false;
                }
            }

            if (model) {
                model.addEventListener('change', toggleContractFields);
                toggleContractFields();
            }

            function loadTabContent(id,clinic) {
                const contentBox = document.getElementById('dynamicTabContent');
                contentBox.innerHTML = `<div class="text-center my-4">{{ trans('main.loading') }}</div>`;

                fetch(`/admin/load-tab-content/${id}/${clinic}`)
                    .then(res => res.text())
                    .then(html => {
                        contentBox.innerHTML = html;
                    })
                    .catch(() => {
                        contentBox.innerHTML = `<div class="text-danger">حدث خطأ أثناء تحميل المحتوى</div>`;
                    });
            }

            // تحميل أول تبويب افتراضياً
            const firstTab = document.querySelector('#appTypeTabs a[data-id]');
            if (firstTab) {
                loadTabContent(firstTab.getAttribute('data-id'), firstTab.getAttribute('data-clinic'));
            }

            // عند النقر على تبويب
            document.querySelectorAll('#appTypeTabs a[data-id]').forEach(tab => {
                tab.addEventListener('click', function () {
                    document.querySelectorAll('#appTypeTabs a').forEach(t => t.classList.remove('active'));
                    this.classList.add('active');
                    const id = this.getAttribute('data-id');
                    const clinic = this.getAttribute('data-clinic');
                    loadTabContent(id,clinic);
                });
            });

            document.addEventListener('click', function (event) {
                const trigger = event.target.closest('.edit-doctor-seo-btn');
                if (!trigger || !doctorSeoModal || !doctorSeoModalBody) {
                    return;
                }

                event.preventDefault();
                const seoUrl = trigger.getAttribute('data-seo-url');
                const doctorName = trigger.getAttribute('data-doctor-name') || '';
                if (doctorSeoModalSubtitle) {
                    doctorSeoModalSubtitle.textContent = doctorName ? ` - ${doctorName}` : '';
                }
                if (typeof window.teardownCmsQuillRoot === 'function') {
                    doctorSeoModalBody.querySelectorAll('.cms-quill-root').forEach(function (wrap) {
                        window.teardownCmsQuillRoot(wrap);
                    });
                }
                doctorSeoModalBody.innerHTML = `<p class="text-muted mb-0">{{ trans('main.loading') }}</p>`;
                doctorSeoModal.show();

                fetch(seoUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                })
                    .then(res => {
                        if (!res.ok) {
                            throw new Error('Failed to load SEO form');
                        }
                        return res.text();
                    })
                    .then(html => {
                        doctorSeoModalBody.innerHTML = html;
                        // Scripts from AJAX HTML do not run; mount Quill on injected editors.
                        if (typeof window.initCmsQuillRoots === 'function') {
                            window.initCmsQuillRoots(doctorSeoModalBody);
                        }
                    })
                    .catch(() => {
                        doctorSeoModalBody.innerHTML = `<div class="text-danger">{{ __('cms.an_error_occurred') }}</div>`;
                    });
            });
        });
    </script>

    <script>
        let clinicDetailsMap, clinicDetailsMarker, clinicDetailsAutocomplete, clinicDetailsGeocoder;
        let clinicDetailsSelectedAddress = '';
        let clinicDetailsIsGeocodingBeforeSubmit = false;
        let clinicDetailsLocationRevision = 0;

        function initClinicDetailsLocationMap() {
            const latValue = document.getElementById('clinic_details_lat').value.trim();
            const lngValue = document.getElementById('clinic_details_lng').value.trim();
            const hasSavedLocation = latValue !== '' && lngValue !== ''
                && Number.isFinite(Number(latValue)) && Math.abs(Number(latValue)) <= 90
                && Number.isFinite(Number(lngValue)) && Math.abs(Number(lngValue)) <= 180;
            const defaultLocation = hasSavedLocation
                ? { lat: Number(latValue), lng: Number(lngValue) }
                : { lat: 21.485811, lng: 39.192505 };
            const addressInput = document.getElementById('clinic_details_address');
            const form = document.getElementById('clinic-details-form');
            clinicDetailsSelectedAddress = hasSavedLocation ? addressInput.value.trim() : '';
            addressInput.addEventListener('input', function () {
                clinicDetailsLocationRevision++;
                addressInput.setCustomValidity('');
            });

            clinicDetailsGeocoder = new google.maps.Geocoder();
            clinicDetailsMap = new google.maps.Map(document.getElementById('clinic_details_map'), {
                zoom: 14,
                center: defaultLocation,
                mapTypeControl: true,
                streetViewControl: true,
                fullscreenControl: true,
            });

            clinicDetailsMarker = new google.maps.Marker({
                position: defaultLocation,
                map: hasSavedLocation ? clinicDetailsMap : null,
                draggable: true,
            });

            clinicDetailsAutocomplete = new google.maps.places.Autocomplete(addressInput, { types: ['geocode'] });
            clinicDetailsAutocomplete.addListener('place_changed', function () {
                const place = clinicDetailsAutocomplete.getPlace();
                clinicDetailsLocationRevision++;
                if (!place.geometry) {
                    clinicDetailsGeocodeAddress(addressInput.value);
                    return;
                }

                clinicDetailsSetMarker(place.geometry.location, false);
                if (place.formatted_address) {
                    addressInput.value = place.formatted_address;
                    clinicDetailsSelectedAddress = place.formatted_address;
                } else {
                    clinicDetailsSelectedAddress = addressInput.value;
                }
            });

            clinicDetailsMap.addListener('click', function (event) {
                clinicDetailsSetMarker(event.latLng, true);
            });

            clinicDetailsMarker.addListener('dragend', function (event) {
                clinicDetailsSetMarker(event.latLng, true);
            });

            form.addEventListener('submit', function (event) {
                const address = addressInput.value.trim();
                const lat = document.getElementById('clinic_details_lat').value;
                const lng = document.getElementById('clinic_details_lng').value;

                if (!address || (address === clinicDetailsSelectedAddress && lat && lng)) {
                    return;
                }

                event.preventDefault();
                if (clinicDetailsIsGeocodingBeforeSubmit) return;
                clinicDetailsIsGeocodingBeforeSubmit = true;
                const submitter = event.submitter;
                clinicDetailsGeocodeAddress(address, function () {
                    clinicDetailsIsGeocodingBeforeSubmit = false;
                    form.requestSubmit(submitter || undefined);
                }, function () {
                    clinicDetailsIsGeocodingBeforeSubmit = false;
                    addressInput.setCustomValidity(@json(__('main.location_lookup_failed')));
                    addressInput.reportValidity();
                });
            });
        }

        function clinicDetailsSetMarker(location, updateAddress) {
            clinicDetailsLocationRevision++;
            clinicDetailsMarker.setMap(clinicDetailsMap);
            clinicDetailsMarker.setPosition(location);
            clinicDetailsMap.panTo(location);
            clinicDetailsMap.setZoom(15);
            clinicDetailsSetLatLng(location);
            const addressInput = document.getElementById('clinic_details_address');
            addressInput.setCustomValidity('');
            clinicDetailsSelectedAddress = addressInput.value.trim();

            if (updateAddress) {
                clinicDetailsReverseGeocode(location);
            }
        }

        function clinicDetailsSetLatLng(location) {
            document.getElementById('clinic_details_lat').value = typeof location.lat === 'function' ? location.lat() : location.lat;
            document.getElementById('clinic_details_lng').value = typeof location.lng === 'function' ? location.lng() : location.lng;
        }

        function clinicDetailsReverseGeocode(location) {
            const revision = clinicDetailsLocationRevision;
            clinicDetailsGeocoder.geocode({ location: location }, function (results, status) {
                if (revision !== clinicDetailsLocationRevision) return;
                if (status === 'OK' && results[0]) {
                    document.getElementById('clinic_details_address').value = results[0].formatted_address;
                    clinicDetailsSelectedAddress = results[0].formatted_address;
                }
            });
        }

        function clinicDetailsGeocodeAddress(address, successCallback, failureCallback) {
            if (!address) {
                if (failureCallback) failureCallback();
                return;
            }

            const revision = clinicDetailsLocationRevision;
            clinicDetailsGeocoder.geocode({ address: address }, function (results, status) {
                if (revision !== clinicDetailsLocationRevision) {
                    clinicDetailsIsGeocodingBeforeSubmit = false;
                    return;
                }
                if (status === 'OK' && results[0]) {
                    clinicDetailsSetMarker(results[0].geometry.location, false);
                    document.getElementById('clinic_details_address').value = results[0].formatted_address;
                    clinicDetailsSelectedAddress = results[0].formatted_address;
                    if (successCallback) successCallback();
                    return;
                }

                if (failureCallback) failureCallback();
            });
        }
    </script>
    <script async defer
            src="https://maps.googleapis.com/maps/api/js?key=AIzaSyAPf96eskAPXvkyDLPyYhxSCAKIziCUG_E&libraries=places&callback=initClinicDetailsLocationMap">
    </script>


@endsection
