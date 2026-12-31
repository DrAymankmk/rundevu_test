@extends('includes_admin.mainlayout')

@section('styles')
<style>
    .or-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 20px; }
    .or-head h3 { margin: 0 0 4px; }
    .or-head p { margin: 0; color: #6b7280; font-size: 14px; }

    .or-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
    .or-tab { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 999px;
              border: 1px solid var(--randevou-border); background: #fff; color: #374151; font-size: 14px; font-weight: 600;
              text-decoration: none; transition: background .15s, border-color .15s, color .15s; }
    .or-tab:hover { border-color: var(--randevou-primary); color: var(--randevou-primary); }
    .or-tab .or-count { min-width: 24px; padding: 1px 8px; border-radius: 999px; background: #f3f4f6; color: #374151; font-size: 12px; text-align: center; }
    .or-tab.is-active { background: var(--randevou-primary); border-color: var(--randevou-primary); color: #fff; }
    .or-tab.is-active .or-count { background: rgba(255,255,255,.22); color: #fff; }
    .or-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }

    .or-filters .card-body { padding: 16px 20px; }
    .or-filters .form-label { font-size: 13px; font-weight: 600; color: #4b5563; margin-bottom: 4px; }
    .or-search { position: relative; }
    .or-search i { position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 12px; color: #9ca3af; pointer-events: none; }
    .or-search input { padding-inline-start: 36px; }

    .or-patient { display: flex; align-items: center; gap: 10px; min-width: 180px; }
    .or-avatar { flex: 0 0 36px; width: 36px; height: 36px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
                 background: var(--randevou-primary-soft); color: var(--randevou-primary); font-weight: 700; font-size: 15px; }
    .or-name { font-weight: 600; color: #111827; }
    .or-phone { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
    .or-icon-btn { width: 30px; height: 30px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;
                   border: 1px solid var(--randevou-border); color: #4b5563; background: #fff; text-decoration: none; transition: background .15s, color .15s, border-color .15s; }
    .or-icon-btn:hover { color: var(--randevou-primary); border-color: var(--randevou-primary); }
    .or-icon-btn.is-wa:hover { color: #128c4a; border-color: #25d366; background: #effcf4; }
    .or-offer { max-width: 280px; white-space: normal; }
    .or-date { white-space: nowrap; }
    .or-date small { display: block; color: #9ca3af; font-size: 12px; }
    .or-muted { color: #9ca3af; }

    .or-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; }
    .or-badge.is-sent    { background: #ecfdf5; color: #047857; }
    .or-badge.is-pending { background: #fffbeb; color: #b45309; }
    .or-badge.is-failed  { background: var(--randevou-accent-soft); color: #be123c; }
    .or-dot.is-sent { background: #10b981; } .or-dot.is-pending { background: #f59e0b; } .or-dot.is-failed { background: var(--randevou-accent); }

    .or-empty { text-align: center; padding: 48px 16px; }
    .or-empty-icon { width: 64px; height: 64px; border-radius: 50%; margin: 0 auto 14px; display: flex; align-items: center; justify-content: center;
                     background: var(--randevou-primary-soft); color: var(--randevou-primary); font-size: 26px; }
    .or-empty h5 { font-weight: 700; color: #1f2937; margin-bottom: 6px; }
    .or-empty p { color: #6b7280; margin-bottom: 14px; }

    .or-footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding-top: 16px; }
    .or-footer .pagination { margin: 0; }
    .or-footer-info { color: #6b7280; font-size: 13px; }
</style>
@endsection

@section('content')
@php
    $statuses = \App\Http\Controllers\AdminPanel\OfferRequestsController::STATUSES;
    $activeStatus = $filters['status'] ?? null;
    $statusIcons = ['sent' => 'fa-circle-check', 'pending' => 'fa-clock', 'failed' => 'fa-circle-exclamation'];
@endphp
<div class="page-body">
    <div class="container-fluid">

        <div class="page-header">
            <ul class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">@lang('admin.dashboard')</a></li>
                <li class="breadcrumb-item active">{{ __('offer_requests.title') }}</li>
            </ul>
            <div class="or-head">
                <div>
                    <h3>{{ __('offer_requests.title') }}</h3>
                    <p>{{ __('offer_requests.subtitle') }}</p>
                </div>
            </div>
        </div>

        {{-- Status tabs: one click filters by WhatsApp status, keeping search and dates --}}
        <nav class="or-tabs" aria-label="{{ __('offer_requests.whatsapp') }}">
            <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}"
               class="or-tab {{ $activeStatus ? '' : 'is-active' }}" @if(! $activeStatus) aria-current="page" @endif>
                {{ __('offer_requests.all') }} <span class="or-count">{{ $totalCount }}</span>
            </a>
            @foreach($statuses as $status)
                <a href="{{ request()->fullUrlWithQuery(['status' => $status, 'page' => null]) }}"
                   class="or-tab {{ $activeStatus === $status ? 'is-active' : '' }}" @if($activeStatus === $status) aria-current="page" @endif>
                    <span class="or-dot is-{{ $status }}"></span>
                    {{ __('offer_requests.'.$status) }}
                    <span class="or-count">{{ $statusCounts[$status] }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('offer-requests') }}" class="card or-filters">
            @if($activeStatus)<input type="hidden" name="status" value="{{ $activeStatus }}">@endif
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-lg-5">
                        <label class="form-label" for="or-q">{{ __('offer_requests.search') }}</label>
                        <div class="or-search">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="search" id="or-q" name="q" class="form-control" maxlength="100"
                                   value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('offer_requests.search_placeholder') }}">
                        </div>
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label" for="or-from">{{ __('offer_requests.from') }}</label>
                        <input type="date" id="or-from" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label" for="or-to">{{ __('offer_requests.to') }}</label>
                        <input type="date" id="or-to" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
                    </div>
                    <div class="col-12 col-lg-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill">
                            <i class="fa-solid fa-filter me-1"></i>{{ __('offer_requests.apply') }}
                        </button>
                        @if($hasFilters)
                            <a href="{{ route('offer-requests') }}" class="btn btn-light flex-fill">{{ __('offer_requests.clear') }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        <div class="card">
            <div class="card-body">
                @if($requests->isEmpty())
                    <div class="or-empty">
                        <div class="or-empty-icon"><i class="fa-solid {{ $hasFilters ? 'fa-magnifying-glass' : 'fa-inbox' }}"></i></div>
                        @if($hasFilters)
                            <h5>{{ __('offer_requests.no_results') }}</h5>
                            <p>{{ __('offer_requests.no_results_hint') }}</p>
                            <a href="{{ route('offer-requests') }}" class="btn btn-light">{{ __('offer_requests.clear') }}</a>
                        @else
                            <h5>{{ __('offer_requests.empty') }}</h5>
                            <p class="mb-0">{{ __('offer_requests.empty_hint') }}</p>
                        @endif
                    </div>
                @else
                    <div class="table-responsive">
                        {{-- Paginated on the server: keep the global DataTable script off this table. --}}
                        <table class="table mb-0" data-no-datatable>
                            <thead>
                                <tr>
                                    <th>{{ __('offer_requests.patient') }}</th>
                                    <th>{{ __('offer_requests.phone') }}</th>
                                    <th>{{ __('offer_requests.offer') }}</th>
                                    <th>{{ __('offer_requests.date') }}</th>
                                    <th>{{ __('offer_requests.whatsapp') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($requests as $item)
                                @php
                                    $phone = trim((string) $item->patient_phone);
                                    $digits = preg_replace('/\D+/', '', $phone);
                                    // wa.me needs the international number: only offer it for +… / 00… numbers.
                                    $waNumber = null;
                                    if ($digits !== '' && str_starts_with($phone, '+')) {
                                        $waNumber = $digits;
                                    } elseif (str_starts_with($digits, '00')) {
                                        $waNumber = substr($digits, 2);
                                    }
                                    $status = in_array($item->whatsapp_status, $statuses, true) ? $item->whatsapp_status : 'pending';
                                    $initial = mb_strtoupper(mb_substr(trim((string) $item->patient_name), 0, 1)) ?: '?';
                                @endphp
                                <tr>
                                    <td>
                                        <div class="or-patient">
                                            <span class="or-avatar" aria-hidden="true">{{ $initial }}</span>
                                            <span class="or-name">{{ $item->patient_name }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        @if($phone !== '')
                                            <span class="or-phone">
                                                <span dir="ltr">{{ $phone }}</span>
                                                <a href="tel:{{ $digits ? (str_starts_with($phone, '+') ? '+' : '').$digits : $phone }}"
                                                   class="or-icon-btn" title="{{ __('offer_requests.call') }}" aria-label="{{ __('offer_requests.call') }}">
                                                    <i class="fa-solid fa-phone"></i>
                                                </a>
                                                @if($waNumber)
                                                    <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer"
                                                       class="or-icon-btn is-wa" title="{{ __('offer_requests.open_whatsapp') }}" aria-label="{{ __('offer_requests.open_whatsapp') }}">
                                                        <i class="fa-brands fa-whatsapp"></i>
                                                    </a>
                                                @endif
                                            </span>
                                        @else
                                            <span class="or-muted">{{ __('offer_requests.no_phone') }}</span>
                                        @endif
                                    </td>
                                    <td class="or-offer">{{ $item->offer_title }}</td>
                                    <td class="or-date">
                                        {{ optional($item->created_at)->format('Y-m-d H:i') }}
                                        <small>{{ optional($item->created_at)->diffForHumans() }}</small>
                                    </td>
                                    <td>
                                        <span class="or-badge is-{{ $status }}">
                                            <i class="fa-solid {{ $statusIcons[$status] }}"></i>
                                            {{ __('offer_requests.'.$status) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="or-footer">
                        <div class="or-footer-info">
                            {{ __('offer_requests.showing', ['from' => $requests->firstItem(), 'to' => $requests->lastItem(), 'total' => $requests->total()]) }}
                        </div>
                        @if($requests->hasPages())
                            {{ $requests->onEachSide(1)->links() }}
                        @endif
                    </div>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection
