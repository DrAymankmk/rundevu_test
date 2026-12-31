@php
    $authUser = auth()->user();
    $appType = (int) ($authUser->app_type ?? 0);
    $isSuperAdmin = $appType === 6;
    $isClinicAdmin = in_array($appType, [1, 7, 11], true);

    /**
     * Active-state helper: matches route-name patterns (e.g. "deals.*"),
     * optionally excluding some patterns.
     */
    $isActive = function (array $patterns, array $except = []) {
        return request()->routeIs(...$patterns) && (empty($except) || ! request()->routeIs(...$except));
    };

    /**
     * Sidebar ACL: string|array permission slug(s). Arrays are OR.
     * Filters by Spatie grants so custom admin roles hide links.
     * Soft mode + zero assigned permissions keeps the menu usable during rollout.
     */
    $assignedPermissionCount = 0;
    try {
        $assignedPermissionCount = $authUser->getAllPermissions()->count();
    } catch (\Throwable $e) {
        $assignedPermissionCount = 0;
    }
    $bypassAcl = \App\Support\Authz::isEnvSuperAdmin($authUser)
        || (! (bool) config('authz.enforce_permissions', false) && $assignedPermissionCount === 0);

    $can = function ($permission = null) use ($authUser, $bypassAcl) {
        if ($permission === null || $permission === '' || $bypassAcl) {
            return true;
        }
        if (is_array($permission)) {
            foreach ($permission as $perm) {
                if ($perm && $authUser->can($perm)) {
                    return true;
                }
            }

            return false;
        }

        return $authUser->can($permission);
    };

    $filterMenuByPermissions = function (array $menu) use ($can): array {
        $out = [];
        foreach ($menu as $section) {
            $items = [];
            foreach ($section['items'] ?? [] as $item) {
                if (! empty($item['children'])) {
                    $children = array_values(array_filter($item['children'], function ($child) use ($can) {
                        return $can($child['can'] ?? null);
                    }));
                    if ($children === []) {
                        continue;
                    }
                    $item['children'] = $children;
                    $items[] = $item;
                    continue;
                }

                if (! $can($item['can'] ?? null)) {
                    continue;
                }
                $items[] = $item;
            }
            if ($items === []) {
                continue;
            }
            $section['items'] = $items;
            $out[] = $section;
        }

        return $out;
    };

    $reportChildren = [
        ['label' => trans('main.reports'), 'route' => 'reports.index', 'active' => ['reports.*'], 'can' => 'reports.view'],
    ];
    if ($isSuperAdmin) {
        $reportChildren[] = ['label' => trans('financial_reports.title'), 'route' => 'financial-reports.index', 'active' => ['financial-reports.*'], 'can' => 'financial_reports.view'];
        $reportChildren[] = ['label' => trans('main.deals_financial'), 'route' => 'deals-financial.index', 'active' => ['deals-financial.*'], 'can' => 'deals_financial.view'];
    } elseif ($isClinicAdmin) {
        $reportChildren[] = ['label' => trans('financial_reports.title'), 'route' => 'financial-reports.index', 'active' => ['financial-reports.*'], 'can' => 'financial_reports.view'];
        $reportChildren[] = ['label' => trans('deals_financial.clinic_title'), 'route' => 'clinic-deals-financial.index', 'active' => ['clinic-deals-financial.*'], 'can' => 'clinic_deals_financial.view'];
        $reportChildren[] = ['label' => trans('clinic_reports.title'), 'route' => 'clinic-reports.appointments', 'active' => ['clinic-reports.*'], 'can' => 'report_appointments.view'];
    }

    $websiteItems = [
        ['label' => trans('main.website-media'), 'icon' => 'ti-photo', 'route' => 'website-media.index', 'active' => ['website-media.*'], 'can' => 'website_media.view'],
        ['label' => trans('main.website-links'), 'icon' => 'ti-link', 'route' => 'website-links.index', 'active' => ['website-links.*'], 'can' => 'website_links.view'],
        ['label' => __('sitemap_links.title'), 'icon' => 'ti-sitemap', 'route' => 'sitemap-links.index', 'active' => ['sitemap-links.*'], 'can' => 'sitemap_links.view'],
    ];
    if ($isSuperAdmin) {
        $websiteItems[] = ['label' => trans('main.website-visit-logs'), 'icon' => 'ti-chart-bar', 'route' => 'website-visit-logs.index', 'active' => ['website-visit-logs.*'], 'can' => 'website_visit_logs.view'];
    }
    $websiteItems[] = ['label' => trans('main.cms'), 'icon' => 'ti-layout-board', 'active' => ['cms.*'], 'children' => [
        ['label' => trans('main.cms-pages'), 'route' => 'cms.pages.index', 'active' => ['cms.pages.*'], 'except' => ['cms.pages.builder.*'], 'can' => ['cms.pages.view', 'cms.view']],
        ['label' => trans('main.cms-page-builder'), 'route' => 'cms.pages.builder.create', 'active' => ['cms.pages.builder.*'], 'can' => 'cms.builder.manage'],
        ['label' => trans('main.cms-sections'), 'route' => 'cms.sections.index', 'active' => ['cms.sections.*'], 'can' => 'cms.sections.manage'],
        ['label' => trans('main.cms-items'), 'route' => 'cms.items.index', 'active' => ['cms.items.*'], 'can' => 'cms.items.manage'],
        ['label' => trans('main.cms-links'), 'route' => 'cms.links.index', 'active' => ['cms.links.*'], 'can' => 'cms.links.manage'],
        ['label' => trans('main.cms-media'), 'route' => 'cms.media.index', 'active' => ['cms.media.*'], 'can' => 'cms.media.manage'],
    ]];
    $websiteItems[] = ['label' => trans('main.blogs'), 'icon' => 'ti-article', 'active' => ['blog.*'], 'children' => [
        ['label' => trans('main.blog-posts'), 'route' => 'blog.posts.index', 'active' => ['blog.posts.*'], 'can' => 'blogs.view'],
        ['label' => trans('main.blog-categories'), 'route' => 'blog.categories.index', 'active' => ['blog.categories.*'], 'can' => 'blog_categories.view'],
    ]];

    $menu = [
        ['title' => trans('main.sb_main'), 'items' => [
            ['label' => trans('admin.dashboard'), 'icon' => 'ti-layout-dashboard', 'route' => 'admin.dashboard', 'active' => ['admin.dashboard'], 'can' => 'dashboards.access.platform'],
            // Menu visibility uses the .view permission (not .manage) so unchecking View hides the module.
            ['label' => trans('main.clinics'), 'icon' => 'ti-building-hospital', 'route' => 'clinics', 'active' => ['clinics', 'clinic-details', 'doctor-details', 'doctor-seo-form', 'app-types'], 'can' => 'clinics.view'],
            ['label' => trans('admin.reception.appointments_list'), 'icon' => 'ti-calendar-event', 'route' => 'appointments-list', 'active' => ['appointments-list'], 'can' => 'appointments.view'],
            ['label' => trans('admin.patient_messages'), 'icon' => 'ti-messages', 'route' => 'reception.patient-messages', 'active' => ['reception.patient-messages'], 'can' => 'patient_messages.view'],
            ['label' => trans('main.emergency_hospitals'), 'icon' => 'ti-emergency-bed', 'route' => 'emergency-hospitals.index', 'active' => ['emergency-hospitals.*'], 'can' => 'emergency_hospitals.view'],
            ['label' => trans('admin.Notifications'), 'icon' => 'ti-bell', 'route' => 'notificationsList.index', 'active' => ['notificationsList.*'], 'can' => 'notifications.view'],
            ['label' => trans('activity_logs.title'), 'icon' => 'ti-history', 'route' => 'activity-logs.index', 'active' => ['activity-logs.*'], 'can' => 'activity_logs.view_all'],
        ]],
    ];

    if ($isSuperAdmin) {
        $menu[] = [
            'title' => trans('main.sb_access'),
            'items' => [
                ['label' => trans('authz.platform_admins'), 'icon' => 'ti-users', 'route' => 'users', 'active' => ['users', 'users.create', 'users.store', 'edit-user'], 'can' => 'platform_admins.view'],
                ['label' => trans('authz.platform_roles'), 'icon' => 'ti-shield-lock', 'route' => 'roles.index', 'active' => ['roles.*'], 'can' => 'roles.view'],
            ],
        ];
    }

    if ($isClinicAdmin) {
        $menu[] = [
            'title' => trans('main.sb_access'),
            'items' => [
                ['label' => trans('authz.clinic_staff'), 'icon' => 'ti-users', 'route' => 'clinic.staff.index', 'active' => ['clinic.staff.*'], 'can' => 'staff.view'],
                ['label' => trans('authz.clinic_roles'), 'icon' => 'ti-shield-lock', 'route' => 'clinic.roles.index', 'active' => ['clinic.roles.*'], 'can' => 'roles.view'],
                ['label' => trans('activity_logs.title'), 'icon' => 'ti-history', 'route' => 'clinic.activity-logs.index', 'active' => ['clinic.activity-logs.*'], 'can' => 'activity_logs.view'],
            ],
        ];
    }

    $menu = array_merge($menu, [
        ['title' => trans('main.sb_marketing'), 'items' => [
            ['label' => trans('main.deals'), 'icon' => 'ti-discount-2', 'active' => ['deals.*', 'deals-financial.*'], 'children' => [
                ['label' => trans('main.deals'), 'route' => 'deals.index', 'active' => ['deals.*'], 'can' => 'deals.view'],
                ['label' => trans('main.deals_financial'), 'route' => 'deals-financial.index', 'active' => ['deals-financial.*'], 'can' => 'deals_financial.view'],
            ]],
            ['label' => trans('admin.points'), 'icon' => 'ti-gift', 'active' => ['loyalty-organizations*', 'loyalty-point-rules*', 'loyalty-coupons*', 'points-exchanges.*'], 'children' => [
                ['label' => trans('main.loyalty_organizations'), 'route' => 'loyalty-organizations', 'active' => ['loyalty-organizations*'], 'can' => 'loyalty_organizations.view'],
                ['label' => trans('main.loyalty_point_rules'), 'route' => 'loyalty-point-rules', 'active' => ['loyalty-point-rules*'], 'can' => 'loyalty_point_rules.view'],
                ['label' => trans('main.loyalty_coupons'), 'route' => 'loyalty-coupons', 'active' => ['loyalty-coupons*'], 'can' => 'loyalty_coupons.view'],
                ['label' => trans('main.points_exchanges'), 'route' => 'points-exchanges.index', 'active' => ['points-exchanges.*'], 'can' => 'points_exchanges.view'],
            ]],
        ]],
        ['title' => trans('main.reports'), 'items' => [
            ['label' => trans('main.reports'), 'icon' => 'ti-chart-histogram', 'active' => ['reports.*', 'financial-reports.*', 'clinic-deals-financial.*', 'clinic-reports.*'], 'children' => $reportChildren],
        ]],
        ['title' => trans('main.sb_support'), 'items' => [
            ['label' => trans('main.Complaints Box'), 'icon' => 'ti-message-report', 'route' => 'complains-box', 'active' => ['complains-box'],
             'badge' => $unrepliedComplaintsCount ?? 0, 'badgeTone' => 'warning', 'can' => 'complaints.view'],
            ['label' => trans('main.contact_us'), 'icon' => 'ti-mail', 'route' => 'contact-us.index', 'active' => ['contact-us.*'],
             'badge' => $unreadContactUsCount ?? 0, 'badgeTone' => 'danger', 'can' => 'contact_us.view'],
            ['label' => trans('main.demo-request'), 'icon' => 'ti-presentation', 'route' => 'demo-requests.index', 'active' => ['demo-requests.*'], 'can' => 'demo_requests.view'],
            ['label' => trans('main.notification_recipients'), 'icon' => 'ti-user-share', 'route' => 'notification-recipients.index', 'active' => ['notification-recipients.*'], 'can' => 'notification_recipients.view'],
        ]],
        ['title' => trans('main.sb_website'), 'items' => $websiteItems],
        ['title' => trans('main.sb_settings'), 'items' => [
            ['label' => trans('admin.setting'), 'icon' => 'ti-settings', 'active' => ['main-specialties', 'SubSpecialties', 'main-specialty-seo-form', 'cities', 'packages.*'], 'children' => [
                ['label' => trans('admin.specialties'), 'route' => 'main-specialties', 'active' => ['main-specialties', 'SubSpecialties', 'main-specialty-seo-form'], 'can' => 'specialties.view'],
                ['label' => trans('admin.cities'), 'route' => 'cities', 'active' => ['cities'], 'can' => 'cities.view'],
                ['label' => trans('main.packages'), 'route' => 'packages.index', 'active' => ['packages.*'], 'can' => 'packages.view'],
            ]],
        ]],
    ]);

    $menu = $filterMenuByPermissions($menu);
@endphp

<!-- Sidenav Menu Start -->
<div class="sidebar sb-modern" id="sidebar">

    <!-- Logo -->
    <div class="sidebar-logo">
        <div>
            <a href="{{ route('admin.dashboard') }}" class="logo logo-normal">
                <img src="{{ URL::asset('media/logo/logo_header.png') }}" alt="Randevou" style="width:60px;height:60px;object-fit:contain">
            </a>
            <a href="{{ route('admin.dashboard') }}" class="logo-small">
                <img src="{{ URL::asset('media/logo/logo_header.png') }}" alt="Randevou">
            </a>
            <a href="{{ route('admin.dashboard') }}" class="dark-logo">
                <img src="{{ URL::asset('media/logo/logo_header.png') }}" alt="Randevou">
            </a>
        </div>
        <button class="sidenav-toggle-btn btn border-0 p-0 active" id="toggle_btn" aria-label="Toggle sidebar">
            <i class="ti ti-arrow-left"></i>
        </button>
        <button class="sidebar-close" aria-label="Close sidebar">
            <i class="ti ti-x align-middle"></i>
        </button>
    </div>

    <div class="sidebar-inner" data-simplebar>
        <div id="sidebar-menu" class="sidebar-menu">

            <!-- User card -->
            <div class="sb-user">
                <span class="sb-user-avatar">
                    @if(!empty($authUser->image))
                        <img src="{{ $authUser->image }}" alt="" loading="lazy">
                    @else
                        {{ mb_substr($authUser->name ?? '?', 0, 1) }}
                    @endif
                </span>
                <div class="sb-user-info">
                    <h6>{{ $authUser->name ?? '' }}</h6>
                    <p>{{ \App\Models\Clinic::app_type_account($appType) ?? '' }}</p>
                </div>
                <a href="{{ route('admin.logout') }}" class="sb-user-logout" title="@lang('main.sb_logout')" aria-label="@lang('main.sb_logout')">
                    <i class="ti ti-logout"></i>
                </a>
            </div>

            <!-- Quick search -->
            <div class="sb-search">
                <i class="ti ti-search"></i>
                <input type="search" id="sbSearch" placeholder="@lang('main.sb_search')" autocomplete="off" aria-label="@lang('main.sb_search')">
                <kbd class="sb-kbd">/</kbd>
            </div>
            <div class="sb-no-results d-none" id="sbNoResults">
                <i class="ti ti-mood-empty"></i> @lang('main.sb_no_results')
            </div>

            <ul>
                @foreach($menu as $section)
                    <li class="menu-title sb-section"><span>{{ $section['title'] }}</span></li>
                    <li class="sb-group">
                        <ul>
                            @foreach($section['items'] as $item)
                                @php
                                    $hasChildren = !empty($item['children']);
                                    $active = $isActive($item['active'] ?? [], $item['except'] ?? []);
                                @endphp
                                @if($hasChildren)
                                    <li class="submenu sb-item">
                                        <a href="javascript:void(0);" class="{{ $active ? 'active subdrop' : '' }}">
                                            <i class="ti {{ $item['icon'] }}"></i><span class="sb-label">{{ $item['label'] }}</span>
                                            <span class="menu-arrow"></span>
                                        </a>
                                        <ul @if($active) style="display: block" @endif>
                                            @foreach($item['children'] as $child)
                                                <li class="sb-child">
                                                    <a href="{{ route($child['route']) }}"
                                                       class="{{ $isActive($child['active'], $child['except'] ?? []) ? 'active' : '' }}">{{ $child['label'] }}</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                @else
                                    <li class="sb-item {{ $active ? 'active' : '' }}">
                                        <a href="{{ route($item['route']) }}" class="{{ $active ? 'active' : '' }}">
                                            <i class="ti {{ $item['icon'] }}"></i><span class="sb-label">{{ $item['label'] }}</span>
                                            @if(!empty($item['badge']))
                                                <span class="sb-badge sb-badge-{{ $item['badgeTone'] ?? 'danger' }}">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
<!-- Sidenav Menu End -->

@once
    <style>
        .sb-modern { --sb-primary: #2E37A4; --sb-primary-soft: #EEF0FF; --sb-text: #4B5563; --sb-muted: #9CA3AF; }
        .sb-modern .sidebar-menu { padding: 12px; }

        /* User card */
        .sb-modern .sb-user { display: flex; align-items: center; gap: 10px; padding: 10px; margin-bottom: 12px;
            border-radius: 12px; background: linear-gradient(120deg, #2E37A4, #4F46E5); color: #fff; }
        .sb-modern .sb-user-avatar { width: 38px; height: 38px; border-radius: 10px; flex-shrink: 0; overflow: hidden;
            background: rgba(255,255,255,.2); display: inline-flex; align-items: center; justify-content: center; font-weight: 700; }
        .sb-modern .sb-user-avatar img { width: 100%; height: 100%; object-fit: cover; background: #fff; }
        .sb-modern .sb-user-info { flex-grow: 1; min-width: 0; }
        .sb-modern .sb-user-info h6 { color: #fff; font-size: 14px; font-weight: 700; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sb-modern .sb-user-info p { color: rgba(255,255,255,.8); font-size: 12px; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sb-modern .sb-user-logout { color: #fff; opacity: .8; font-size: 18px; padding: 4px; border-radius: 8px; }
        .sb-modern .sb-user-logout:hover { opacity: 1; background: rgba(255,255,255,.15); color: #fff; }

        /* Search */
        .sb-modern .sb-search { position: relative; margin-bottom: 8px; }
        .sb-modern .sb-search > i { position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 11px; color: var(--sb-muted); font-size: 16px; }
        .sb-modern .sb-search input { width: 100%; border: 1px solid #E5E7EB; background: #F9FAFB; border-radius: 10px;
            padding: 8px 34px; font-size: 13px; outline: none; transition: border-color .15s, background .15s; }
        .sb-modern .sb-search input:focus { border-color: var(--sb-primary); background: #fff; box-shadow: 0 0 0 3px rgba(46,55,164,.08); }
        .sb-modern .sb-kbd { position: absolute; top: 50%; transform: translateY(-50%); inset-inline-end: 9px; font-size: 11px;
            background: #fff; color: var(--sb-muted); border: 1px solid #E5E7EB; border-radius: 5px; padding: 0 6px; box-shadow: none; }
        .sb-modern .sb-no-results { font-size: 13px; color: var(--sb-muted); text-align: center; padding: 14px 0; }

        /* Sections & items */
        .sb-modern .sidebar-menu .menu-title { padding: 14px 10px 6px; }
        .sb-modern .sidebar-menu .menu-title span { font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--sb-muted); }
        .sb-modern .sidebar-menu > ul > li > ul > li > a { display: flex; align-items: center; gap: 10px; padding: 9px 10px;
            border-radius: 10px; color: var(--sb-text); font-weight: 500; position: relative; transition: background .12s, color .12s; }
        .sb-modern .sidebar-menu > ul > li > ul > li > a i { font-size: 19px; width: 22px; text-align: center; color: #8B93A7; transition: color .12s; margin: 0; }
        .sb-modern .sidebar-menu > ul > li > ul > li > a:hover { background: #F4F5FB; color: var(--sb-primary); }
        .sb-modern .sidebar-menu > ul > li > ul > li > a:hover i { color: var(--sb-primary); }
        .sb-modern .sidebar-menu > ul > li > ul > li > a.active,
        .sb-modern .sidebar-menu > ul > li > ul > li.active > a { background: var(--sb-primary-soft); color: var(--sb-primary); font-weight: 600; }
        .sb-modern .sidebar-menu > ul > li > ul > li > a.active i { color: var(--sb-primary); }
        .sb-modern .sidebar-menu > ul > li > ul > li > a.active::before { content: ''; position: absolute; inset-inline-start: -12px; top: 8px; bottom: 8px;
            width: 4px; border-radius: 0 4px 4px 0; background: var(--sb-primary); }
        [dir="rtl"] .sb-modern .sidebar-menu > ul > li > ul > li > a.active::before { border-radius: 4px 0 0 4px; }
        .sb-modern .sb-label { flex-grow: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sb-modern .sb-badge { font-size: 11px; font-weight: 700; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px;
            display: inline-flex; align-items: center; justify-content: center; color: #fff; }
        .sb-modern .sb-badge-danger { background: #EF4444; }
        .sb-modern .sb-badge-warning { background: #F59E0B; }

        /* Sub items */
        .sb-modern .sidebar-menu li.submenu > ul { padding: 4px 0 4px; margin-inline-start: 20px; border-inline-start: 1px dashed #E5E7EB; }
        .sb-modern .sidebar-menu li.submenu > ul > li > a { display: block; padding: 7px 14px; border-radius: 8px; font-size: 13.5px; color: #6B7280; position: relative; }
        .sb-modern .sidebar-menu li.submenu > ul > li > a::before { content: ''; position: absolute; top: 50%; inset-inline-start: -4px; width: 7px; height: 7px;
            border-radius: 50%; background: #D1D5DB; transform: translateY(-50%); transition: background .12s; }
        .sb-modern .sidebar-menu li.submenu > ul > li > a:hover { color: var(--sb-primary); background: #F7F8FC; }
        .sb-modern .sidebar-menu li.submenu > ul > li > a.active { color: var(--sb-primary); font-weight: 600; background: transparent; }
        .sb-modern .sidebar-menu li.submenu > ul > li > a.active::before { background: var(--sb-primary); box-shadow: 0 0 0 3px rgba(46,55,164,.15); }
        .sb-modern mark { background: #FEF3C7; color: inherit; padding: 0 1px; border-radius: 3px; }

        /* Mini (collapsed) sidebar */
        .mini-sidebar:not(.expand-menu) .sb-modern .sb-search,
        .mini-sidebar:not(.expand-menu) .sb-modern .sb-user-info,
        .mini-sidebar:not(.expand-menu) .sb-modern .sb-user-logout,
        .mini-sidebar:not(.expand-menu) .sb-modern .sb-badge { display: none; }
        .mini-sidebar:not(.expand-menu) .sb-modern .sb-user { justify-content: center; padding: 6px; background: transparent; }
        .mini-sidebar:not(.expand-menu) .sb-modern .sb-user-avatar { background: var(--sb-primary); color: #fff; }
    </style>

    <script>
        (function () {
            function initSidebar() {
                var input = document.getElementById('sbSearch');
                var menu = document.getElementById('sidebar-menu');
                if (!input || !menu) return;

                var noResults = document.getElementById('sbNoResults');
                var items = Array.prototype.slice.call(menu.querySelectorAll('.sb-item'));
                var normalize = function (s) {
                    return (s || '').toLowerCase()
                        .replace(/[ً-ْـ]/g, '')     // Arabic diacritics & tatweel
                        .replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي');
                };

                // Index labels once (cheap filtering on each keystroke)
                items.forEach(function (li) {
                    var link = li.querySelector(':scope > a');
                    li._label = normalize(link.textContent);
                    li._children = Array.prototype.slice.call(li.querySelectorAll(':scope > ul > li')).map(function (c) {
                        return { el: c, text: normalize(c.textContent) };
                    });
                });

                var filter = function () {
                    var q = normalize(input.value.trim());
                    var anyVisible = false;

                    items.forEach(function (li) {
                        var selfMatch = !q || li._label.indexOf(q) > -1;
                        var childMatch = false;
                        li._children.forEach(function (c) {
                            var m = !q || selfMatch || c.text.indexOf(q) > -1;
                            c.el.style.display = m ? '' : 'none';
                            if (q && c.text.indexOf(q) > -1) childMatch = true;
                        });
                        var show = selfMatch || childMatch;
                        li.style.display = show ? '' : 'none';
                        var sub = li.querySelector(':scope > ul');
                        if (sub && q) sub.style.display = show ? 'block' : '';
                        if (show) anyVisible = true;
                    });

                    // Hide section titles with no visible items
                    menu.querySelectorAll('.sb-group').forEach(function (group) {
                        var visible = Array.prototype.some.call(group.querySelectorAll(':scope > ul > .sb-item'), function (li) { return li.style.display !== 'none'; });
                        group.style.display = visible ? '' : 'none';
                        var title = group.previousElementSibling;
                        if (title && title.classList.contains('sb-section')) title.style.display = visible ? '' : 'none';
                    });

                    if (!q) {
                        // restore submenu state when search cleared
                        items.forEach(function (li) {
                            var sub = li.querySelector(':scope > ul');
                            var link = li.querySelector(':scope > a');
                            if (sub) sub.style.display = link.classList.contains('subdrop') ? 'block' : 'none';
                        });
                    }
                    noResults.classList.toggle('d-none', anyVisible);
                };

                input.addEventListener('input', filter);
                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') { input.value = ''; filter(); input.blur(); }
                    if (e.key === 'Enter') {
                        var first = menu.querySelector('.sb-item:not([style*="none"]) a[href]:not([href^="javascript"]), .sb-item:not([style*="none"]) li:not([style*="none"]) > a[href]:not([href^="javascript"])');
                        if (first) window.location.href = first.href;
                    }
                });

                // "/" focuses the search from anywhere (unless typing in a field)
                document.addEventListener('keydown', function (e) {
                    if (e.key !== '/' || e.ctrlKey || e.metaKey) return;
                    var t = e.target;
                    if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable)) return;
                    e.preventDefault();
                    input.focus();
                });

                // Keep the active link in view
                var activeLink = menu.querySelector('li.submenu > ul a.active') || menu.querySelector('.sb-item > a.active');
                if (activeLink) {
                    var scroller = activeLink.closest('.simplebar-content-wrapper') || activeLink.closest('.sidebar-inner');
                    if (scroller) {
                        var top = activeLink.getBoundingClientRect().top - scroller.getBoundingClientRect().top;
                        if (top > scroller.clientHeight - 60) scroller.scrollTop = top - scroller.clientHeight / 2;
                    }
                }
            }

            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initSidebar);
            else initSidebar();
        })();
    </script>
@endonce
