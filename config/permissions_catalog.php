<?php

use App\Support\AppType;

/**
 * Code-owned permission catalog (English slugs).
 * Seeded into Spatie permissions + default roles.
 *
 * Platform sidebar modules use type=admin.
 * Clinic operational modules use type=clinic (also shown when editing platform roles).
 *
 * Optional group/permission key `for` = list of AppType ints that may receive
 * that permission when editing a role for that app_type (clinic UI + sync).
 * Platform MainAdmin role editor ignores `for` and shows the full catalog.
 * Groups/permissions without `for` are treated as platform-only for clinic editors.
 */
$managers = AppType::clinicAdminTypes(); // 1, 7, 11
$rx = [AppType::RECEPTION];
$doc = [AppType::DOCTOR];
$ph = [AppType::PHARMACY];
$lab = AppType::labTypes(); // 4, 25, 26
$labTech = [AppType::LABS_LEGACY, AppType::LAB];
$rays = [AppType::RAYS];
$nurse = [AppType::NURSING];
$acct = [AppType::ACCOUNTING];
$ins = [AppType::INSURANCE];
$emp = [AppType::EMPLOYEE];
$platform = [AppType::PLATFORM_ADMIN];

$clinicDash = array_values(array_unique(array_merge($managers, $emp)));
$patientsAudience = array_values(array_unique(array_merge($managers, $rx, $doc, $nurse, $ins)));
$appointmentsAudience = array_values(array_unique(array_merge($managers, $rx, $doc, $nurse)));
$invoicesAudience = array_values(array_unique(array_merge($managers, $rx, $acct, $ins)));
$offersAudience = array_values(array_unique(array_merge($managers, $rx)));
$dealsAudience = array_values(array_unique(array_merge($managers, $rx)));
$loyaltyAudience = array_values(array_unique(array_merge($managers, $rx, $ph, $lab)));
$chatAudience = array_values(array_unique(array_merge($rx, $doc)));
$rxDocPh = array_values(array_unique(array_merge($doc, $ph)));

$crud = static function (string $key, string $en, string $ar): array {
    return [
        ['name' => "{$key}.view", 'name_en' => "View {$en}", 'name_ar' => "عرض {$ar}"],
        ['name' => "{$key}.create", 'name_en' => "Create {$en}", 'name_ar' => "إضافة {$ar}"],
        ['name' => "{$key}.update", 'name_en' => "Update {$en}", 'name_ar' => "تعديل {$ar}"],
        ['name' => "{$key}.delete", 'name_en' => "Delete {$en}", 'name_ar' => "حذف {$ar}"],
    ];
};

return [

    'guard' => 'web',

    /*
    | Staff account types clinic admins may create under their org.
    | Org root accounts (clinic/branch) and platform admin are excluded.
    */
    'clinic_staff_app_types' => [
        AppType::CLINIC_ADMIN,
        AppType::RECEPTION,
    ],

    /*
    | Primary app_type stamped onto each system role (roles.app_type).
    | Used by seeders + assignable role queries.
    */
    'role_app_types' => [
        'super_admin' => AppType::PLATFORM_ADMIN,
        'clinic_owner' => AppType::CLINIC,
        'clinic_admin' => AppType::CLINIC_ADMIN,
        'branch_manager' => AppType::BRANCH,
        'receptionist' => AppType::RECEPTION,
        'doctor' => AppType::DOCTOR,
        'pharmacist' => AppType::PHARMACY,
        'lab_tech' => AppType::LAB,
        'radiology_tech' => AppType::RAYS,
        'nurse' => AppType::NURSING,
        'accountant' => AppType::ACCOUNTING,
        'insurance_officer' => AppType::INSURANCE,
        'employee' => AppType::EMPLOYEE,
        'accounting' => AppType::ACCOUNTING,
    ],

    /*
    | When resolving assignable roles for a staff app_type, also accept roles
    | stamped with these related app_types.
    | Clinic / branch / clinic_admin (1, 7, 11) are one clinic_admin family.
    */
    'role_app_type_aliases' => [
        AppType::CLINIC => [AppType::CLINIC, AppType::BRANCH, AppType::CLINIC_ADMIN],
        AppType::BRANCH => [AppType::CLINIC, AppType::BRANCH, AppType::CLINIC_ADMIN],
        AppType::CLINIC_ADMIN => [AppType::CLINIC, AppType::BRANCH, AppType::CLINIC_ADMIN],
        AppType::LABS_LEGACY => [AppType::LABS_LEGACY, AppType::LAB],
        AppType::LAB => [AppType::LAB, AppType::LABS_LEGACY],
    ],

    'groups' => [

        // ── Platform sidebar ──────────────────────────────────────────────
        [
            'key' => 'dashboards',
            'name_en' => 'Dashboards',
            'name_ar' => 'لوحات التحكم',
            'type' => 'admin',
            'permissions' => [
                ['name' => 'dashboards.access.platform', 'name_en' => 'Platform dashboard', 'name_ar' => 'لوحة المنصة', 'for' => $platform],
                ['name' => 'dashboards.access.clinic', 'name_en' => 'Clinic dashboard', 'name_ar' => 'لوحة العيادة', 'for' => $clinicDash],
                ['name' => 'dashboards.access.reception', 'name_en' => 'Reception dashboard', 'name_ar' => 'لوحة الاستقبال', 'for' => $rx],
                ['name' => 'dashboards.access.doctor', 'name_en' => 'Doctor dashboard', 'name_ar' => 'لوحة الطبيب', 'for' => $doc],
                ['name' => 'dashboards.access.pharmacy', 'name_en' => 'Pharmacy dashboard', 'name_ar' => 'لوحة الصيدلية', 'for' => $ph],
                ['name' => 'dashboards.access.lab', 'name_en' => 'Lab dashboard', 'name_ar' => 'لوحة المعمل', 'for' => $lab],
                ['name' => 'dashboards.access.nursing', 'name_en' => 'Nursing dashboard', 'name_ar' => 'لوحة التمريض', 'for' => $nurse],
                ['name' => 'dashboards.access.accounting', 'name_en' => 'Accounting dashboard', 'name_ar' => 'لوحة الحسابات', 'for' => $acct],
                ['name' => 'dashboards.access.insurance', 'name_en' => 'Insurance dashboard', 'name_ar' => 'لوحة التأمين', 'for' => $ins],
            ],
        ],

        [
            'key' => 'platform_admins',
            'name_en' => 'Administrators',
            'name_ar' => 'المديرون',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('platform_admins', 'administrators', 'المديرين'),
        ],

        [
            'key' => 'roles',
            'name_en' => 'Roles & Permissions',
            'name_ar' => 'الأدوار والصلاحيات',
            'type' => 'admin',
            'for' => array_values(array_unique(array_merge($platform, $managers))),
            'permissions' => array_merge(
                $crud('roles', 'roles', 'الأدوار'),
                [
                    ['name' => 'roles.manage', 'name_en' => 'Manage role permissions', 'name_ar' => 'إدارة صلاحيات الأدوار'],
                ]
            ),
        ],

        [
            'key' => 'clinics',
            'name_en' => 'Clinics',
            'name_ar' => 'العيادات',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => array_merge(
                $crud('clinics', 'clinics', 'العيادات'),
                [
                    ['name' => 'clinics.manage', 'name_en' => 'Manage clinics', 'name_ar' => 'إدارة العيادات'],
                ]
            ),
        ],

        [
            'key' => 'deals',
            'name_en' => 'Deals (platform)',
            'name_ar' => 'العروض الخاصة (المنصة)',
            'type' => 'admin',
            // Platform deal management only. Clinic/reception deal pages use the clinic_deals group below.
            'for' => $platform,
            'permissions' => array_merge(
                $crud('deals', 'deals', 'العروض الخاصة'),
                [
                    ['name' => 'deals.manage', 'name_en' => 'Manage deals', 'name_ar' => 'إدارة العروض الخاصة'],
                ]
            ),
        ],

        [
            // One permission per clinic/reception "Deals" sidebar link.
            'key' => 'clinic_deals',
            'name_en' => 'Clinic Deals',
            'name_ar' => 'عروض العيادة الخاصة',
            'type' => 'clinic',
            'for' => $dealsAudience,
            'permissions' => [
                ['name' => 'clinic_deals.view', 'name_en' => 'View clinic deals', 'name_ar' => 'عرض العروض الخاصة للعيادة'],
                ['name' => 'clinic_deals_financial.view', 'name_en' => 'View deals financial', 'name_ar' => 'عرض مالية العروض الخاصة'],
                ['name' => 'manage_deals.view', 'name_en' => 'View manage deals', 'name_ar' => 'عرض إدارة العروض الخاصة'],
                ['name' => 'manage_deals.assign', 'name_en' => 'Assign a deal to a patient', 'name_ar' => 'تعيين عرض خاص لمريض'],
                ['name' => 'manage_deals.confirm', 'name_en' => 'Confirm deal usage', 'name_ar' => 'تأكيد استخدام العرض الخاص'],
            ],
        ],

        [
            'key' => 'deals_financial',
            'name_en' => 'Deals Financial',
            'name_ar' => 'المالية للصفقات',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => [
                ['name' => 'deals_financial.view', 'name_en' => 'View deals financial', 'name_ar' => 'عرض مالية العروض الخاصة'],
                ['name' => 'deals_financial.manage', 'name_en' => 'Manage deals financial', 'name_ar' => 'إدارة مالية العروض الخاصة'],
            ],
        ],

        [
            'key' => 'loyalty_organizations',
            'name_en' => 'Loyalty Organizations',
            'name_ar' => 'منظمات الولاء',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('loyalty_organizations', 'loyalty organizations', 'منظمات الولاء'),
        ],

        [
            'key' => 'loyalty_point_rules',
            'name_en' => 'Loyalty Point Rules',
            'name_ar' => 'قواعد نقاط الولاء',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('loyalty_point_rules', 'loyalty point rules', 'قواعد نقاط الولاء'),
        ],

        [
            'key' => 'loyalty_coupons',
            'name_en' => 'Loyalty Coupons',
            'name_ar' => 'كوبونات الولاء',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('loyalty_coupons', 'loyalty coupons', 'كوبونات الولاء'),
        ],

        [
            'key' => 'points_exchanges',
            'name_en' => 'Points Exchanges',
            'name_ar' => 'استبدال النقاط',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('points_exchanges', 'points exchanges', 'استبدال النقاط'),
        ],

        [
            'key' => 'emergency_hospitals',
            'name_en' => 'Emergency Hospitals',
            'name_ar' => 'مستشفيات الطوارئ',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('emergency_hospitals', 'emergency hospitals', 'مستشفيات الطوارئ'),
        ],

        // NOTE: reception sidebar "Appointments List" uses appointments.* (clinic module below).
        // Do not add a separate appointments_list module — it confused role editors.

        [
            'key' => 'patient_messages',
            'name_en' => 'Patient Messages',
            'name_ar' => 'رسائل المرضى',
            'type' => 'admin',
            'for' => $rx,
            // View is also used by the platform "Patient messages" link.
            'permissions' => array_map(function ($p) use ($rx, $platform) {
                return $p['name'] === 'patient_messages.view'
                    ? $p + ['for' => array_values(array_unique(array_merge($rx, $platform)))]
                    : $p;
            }, $crud('patient_messages', 'patient messages', 'رسائل المرضى')),
        ],

        [
            'key' => 'specialties',
            'name_en' => 'Specialties',
            'name_ar' => 'التخصصات',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('specialties', 'specialties', 'التخصصات'),
        ],

        [
            'key' => 'cities',
            'name_en' => 'Cities',
            'name_ar' => 'المدن',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('cities', 'cities', 'المدن'),
        ],

        [
            'key' => 'packages',
            'name_en' => 'Packages',
            'name_ar' => 'الباقات',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('packages', 'packages', 'الباقات'),
        ],

        [
            'key' => 'notifications',
            'name_en' => 'Notifications',
            'name_ar' => 'الإشعارات',
            'type' => 'admin',
            'for' => array_values(array_unique(array_merge($platform, $managers, $rx))),
            'permissions' => [
                ['name' => 'notifications.view', 'name_en' => 'View notifications', 'name_ar' => 'عرض الإشعارات'],
                // Sending/editing notifications is a platform feature.
                ['name' => 'notifications.create', 'name_en' => 'Create notifications', 'name_ar' => 'إضافة الإشعارات', 'for' => $platform],
                ['name' => 'notifications.update', 'name_en' => 'Update notifications', 'name_ar' => 'تعديل الإشعارات', 'for' => $platform],
                ['name' => 'notifications.delete', 'name_en' => 'Delete notifications', 'name_ar' => 'حذف الإشعارات'],
            ],
        ],

        [
            'key' => 'reports',
            'name_en' => 'Reports (platform)',
            'name_ar' => 'التقارير (المنصة)',
            'type' => 'admin',
            // Platform reports page only. Clinic reports use the clinic_reports group below.
            'for' => $platform,
            'permissions' => [
                ['name' => 'reports.view', 'name_en' => 'View reports', 'name_ar' => 'عرض التقارير'],
            ],
        ],

        [
            // One permission per clinic "Reports" sidebar link.
            'key' => 'clinic_reports',
            'name_en' => 'Clinic Reports',
            'name_ar' => 'تقارير العيادة',
            'type' => 'clinic',
            'for' => $managers,
            'permissions' => [
                ['name' => 'report_appointments.view', 'name_en' => 'Appointments report', 'name_ar' => 'تقرير المواعيد'],
                ['name' => 'report_doctors.view', 'name_en' => 'Doctors report', 'name_ar' => 'تقرير الأطباء'],
                ['name' => 'report_patients.view', 'name_en' => 'Patients report', 'name_ar' => 'تقرير المرضى'],
                ['name' => 'report_reviews.view', 'name_en' => 'Reviews report', 'name_ar' => 'تقرير التقييمات'],
            ],
        ],

        [
            'key' => 'financial_reports',
            'name_en' => 'Financial Reports',
            'name_ar' => 'التقارير المالية',
            'type' => 'admin',
            'for' => array_values(array_unique(array_merge($platform, $managers))),
            'permissions' => [
                ['name' => 'financial_reports.view', 'name_en' => 'View financial reports', 'name_ar' => 'عرض التقارير المالية'],
            ],
        ],

        [
            'key' => 'complaints',
            'name_en' => 'Complaints Box',
            'name_ar' => 'صندوق الشكاوى',
            'type' => 'admin',
            // Clinic admins and reception (both see their clinic's complaints).
            'for' => array_values(array_unique(array_merge($managers, $rx))),
            'permissions' => [
                // Also the platform "Complaints box" page.
                ['name' => 'complaints.view', 'name_en' => 'View complaints', 'name_ar' => 'عرض الشكاوى', 'for' => array_values(array_unique(array_merge($managers, $rx, $platform)))],
                ['name' => 'complaints.update', 'name_en' => 'Update complaints', 'name_ar' => 'تعديل الشكاوى'],
                ['name' => 'complaints.delete', 'name_en' => 'Delete complaints', 'name_ar' => 'حذف الشكاوى'],
            ],
        ],

        [
            'key' => 'demo_requests',
            'name_en' => 'Demo Requests',
            'name_ar' => 'طلبات العرض',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('demo_requests', 'demo requests', 'طلبات العرض'),
        ],

        [
            'key' => 'contact_us',
            'name_en' => 'Contact Us',
            'name_ar' => 'تواصل معنا',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => [
                ['name' => 'contact_us.view', 'name_en' => 'View contact messages', 'name_ar' => 'عرض رسائل التواصل'],
                ['name' => 'contact_us.update', 'name_en' => 'Update contact messages', 'name_ar' => 'تعديل رسائل التواصل'],
                ['name' => 'contact_us.delete', 'name_en' => 'Delete contact messages', 'name_ar' => 'حذف رسائل التواصل'],
            ],
        ],

        [
            'key' => 'notification_recipients',
            'name_en' => 'Notification Recipients',
            'name_ar' => 'مستلمو الإشعارات',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('notification_recipients', 'notification recipients', 'مستلمي الإشعارات'),
        ],

        [
            'key' => 'website_media',
            'name_en' => 'Website Media',
            'name_ar' => 'وسائط الموقع',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('website_media', 'website media', 'وسائط الموقع'),
        ],

        [
            'key' => 'website_links',
            'name_en' => 'Social & App Links',
            'name_ar' => 'روابط التواصل والتطبيق',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('website_links', 'website links', 'روابط الموقع'),
        ],

        [
            'key' => 'sitemap_links',
            'name_en' => 'Sitemap Links',
            'name_ar' => 'روابط خريطة الموقع',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => $crud('sitemap_links', 'sitemap links', 'روابط خريطة الموقع'),
        ],

        [
            'key' => 'website_visit_logs',
            'name_en' => 'Website Visit Logs',
            'name_ar' => 'سجلات زيارات الموقع',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => [
                ['name' => 'website_visit_logs.view', 'name_en' => 'View website visit logs', 'name_ar' => 'عرض سجلات زيارات الموقع'],
                ['name' => 'website_visit_logs.delete', 'name_en' => 'Delete website visit logs', 'name_ar' => 'حذف سجلات زيارات الموقع'],
            ],
        ],

        [
            'key' => 'cms',
            'name_en' => 'CMS',
            'name_ar' => 'إدارة المحتوى',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => array_merge(
                $crud('cms', 'CMS', 'المحتوى'),
                [
                    ['name' => 'cms.pages.view', 'name_en' => 'View CMS pages', 'name_ar' => 'عرض صفحات المحتوى'],
                    ['name' => 'cms.pages.manage', 'name_en' => 'Manage CMS pages', 'name_ar' => 'إدارة صفحات المحتوى'],
                    ['name' => 'cms.sections.manage', 'name_en' => 'Manage CMS sections', 'name_ar' => 'إدارة أقسام المحتوى'],
                    ['name' => 'cms.items.manage', 'name_en' => 'Manage CMS items', 'name_ar' => 'إدارة عناصر المحتوى'],
                    ['name' => 'cms.links.manage', 'name_en' => 'Manage CMS links', 'name_ar' => 'إدارة روابط المحتوى'],
                    ['name' => 'cms.media.manage', 'name_en' => 'Manage CMS media', 'name_ar' => 'إدارة وسائط المحتوى'],
                    ['name' => 'cms.builder.manage', 'name_en' => 'Manage page builder', 'name_ar' => 'إدارة منشئ الصفحات'],
                ]
            ),
        ],

        [
            'key' => 'blogs',
            'name_en' => 'Blogs',
            'name_ar' => 'المدونات',
            'type' => 'admin',
            'for' => $platform,
            'permissions' => array_merge(
                $crud('blogs', 'blog posts', 'مقالات المدونة'),
                $crud('blog_categories', 'blog categories', 'تصنيفات المدونة')
            ),
        ],

        // ── Clinic modules ────────────────────────────────────────────────
        [
            'key' => 'settings',
            'name_en' => 'Clinic Settings',
            'name_ar' => 'إعدادات العيادة',
            'type' => 'clinic',
            'for' => $managers,
            'permissions' => [
                ['name' => 'settings.view', 'name_en' => 'View settings', 'name_ar' => 'عرض الإعدادات'],
                ['name' => 'settings.update', 'name_en' => 'Update settings', 'name_ar' => 'تعديل الإعدادات'],
            ],
        ],

        [
            'key' => 'patients',
            'name_en' => 'Patients',
            'name_ar' => 'المرضى',
            'type' => 'clinic',
            'for' => $patientsAudience,
            'permissions' => $crud('patients', 'patients', 'المرضى'),
        ],

        [
            'key' => 'appointments',
            'name_en' => 'Appointments',
            'name_ar' => 'المواعيد',
            'type' => 'clinic',
            'for' => $appointmentsAudience,
            'permissions' => [
                // Also the platform "Appointments list" page.
                ['name' => 'appointments.view', 'name_en' => 'View appointments', 'name_ar' => 'عرض المواعيد', 'for' => array_values(array_unique(array_merge($appointmentsAudience, $platform)))],
                ['name' => 'appointments.create', 'name_en' => 'Create appointments', 'name_ar' => 'إضافة مواعيد'],
                ['name' => 'appointments.update', 'name_en' => 'Update appointments', 'name_ar' => 'تعديل المواعيد'],
                ['name' => 'appointments.cancel', 'name_en' => 'Cancel appointments', 'name_ar' => 'إلغاء مواعيد'],
                ['name' => 'appointments.complete', 'name_en' => 'Complete appointments', 'name_ar' => 'إكمال مواعيد'],
                ['name' => 'appointments.delete', 'name_en' => 'Delete appointments', 'name_ar' => 'حذف المواعيد'],
            ],
        ],

        [
            'key' => 'invoices',
            'name_en' => 'Invoices',
            'name_ar' => 'الفواتير',
            'type' => 'clinic',
            'for' => $invoicesAudience,
            'permissions' => [
                ['name' => 'invoices.view', 'name_en' => 'View invoices', 'name_ar' => 'عرض الفواتير'],
                ['name' => 'invoices.create', 'name_en' => 'Create invoices', 'name_ar' => 'إنشاء فواتير'],
                ['name' => 'invoices.update', 'name_en' => 'Update invoices', 'name_ar' => 'تعديل الفواتير'],
                ['name' => 'invoices.delete', 'name_en' => 'Delete invoices', 'name_ar' => 'حذف الفواتير'],
                ['name' => 'invoices.refund', 'name_en' => 'Refund invoices', 'name_ar' => 'استرداد فواتير'],
            ],
        ],

        [
            'key' => 'offers',
            'name_en' => 'Clinic Offers',
            'name_ar' => 'عروض العياده',
            'type' => 'clinic',
            'for' => $offersAudience,
            'permissions' => $crud('offers', 'clinic offers', 'عروض العياده'),
        ],

        [
            'key' => 'prescriptions',
            'name_en' => 'Prescriptions & Pharmacy',
            'name_ar' => 'الوصفات والصيدلية',
            'type' => 'clinic',
            'for' => $rxDocPh,
            'permissions' => [
                ['name' => 'prescriptions.view', 'name_en' => 'View prescriptions', 'name_ar' => 'عرض الوصفات', 'for' => $rxDocPh],
                ['name' => 'prescriptions.create', 'name_en' => 'Create prescriptions', 'name_ar' => 'إنشاء وصفات', 'for' => $doc],
                ['name' => 'prescriptions.update', 'name_en' => 'Update prescriptions', 'name_ar' => 'تعديل الوصفات', 'for' => $doc],
                ['name' => 'prescriptions.delete', 'name_en' => 'Delete prescriptions', 'name_ar' => 'حذف الوصفات', 'for' => $doc],
                ['name' => 'pharmacy.dispense', 'name_en' => 'Dispense medicines', 'name_ar' => 'صرف الأدوية', 'for' => $ph],
            ],
        ],

        [
            'key' => 'lab',
            'name_en' => 'Laboratory',
            'name_ar' => 'المختبر',
            'type' => 'clinic',
            'for' => $lab,
            'permissions' => [
                ['name' => 'lab.results.view', 'name_en' => 'View lab results', 'name_ar' => 'عرض نتائج المعمل'],
                ['name' => 'lab.results.create', 'name_en' => 'Create lab results', 'name_ar' => 'إضافة نتائج المعمل'],
                ['name' => 'lab.results.update', 'name_en' => 'Update lab results', 'name_ar' => 'تحديث نتائج المعمل'],
                ['name' => 'lab.results.delete', 'name_en' => 'Delete lab results', 'name_ar' => 'حذف نتائج المعمل'],
            ],
        ],

        [
            'key' => 'supervisors',
            'name_en' => 'Supervisors',
            'name_ar' => 'المشرفون',
            'type' => 'clinic',
            'for' => $managers,
            'permissions' => $crud('supervisors', 'supervisors', 'المشرفين'),
        ],

        [
            'key' => 'staff',
            'name_en' => 'Clinic Staff',
            'name_ar' => 'موظفو العيادة',
            'type' => 'clinic',
            'for' => $managers,
            'permissions' => $crud('staff', 'staff', 'الموظفين'),
        ],

        [
            'key' => 'departments',
            'name_en' => 'Departments',
            'name_ar' => 'الأقسام',
            'type' => 'clinic',
            'for' => $managers,
            'permissions' => $crud('departments', 'departments', 'الأقسام'),
        ],

        [
            'key' => 'clinic_specialties',
            'name_en' => 'Clinic Specialties',
            'name_ar' => 'تخصصات العيادة',
            'type' => 'clinic',
            'for' => $managers,
            'permissions' => $crud('clinic_specialties', 'clinic specialties', 'تخصصات العيادة'),
        ],

        [
            'key' => 'branches',
            'name_en' => 'Branches',
            'name_ar' => 'الفروع',
            'type' => 'clinic',
            'for' => $managers,
            'permissions' => $crud('branches', 'branches', 'الفروع'),
        ],

        [
            'key' => 'offer_requests',
            'name_en' => 'Offer Requests',
            'name_ar' => 'طلبات العروض',
            'type' => 'clinic',
            // Clinic admins and reception (reception sees its clinic's requests).
            'for' => array_values(array_unique(array_merge($managers, $rx))),
            'permissions' => $crud('offer_requests', 'offer requests', 'طلبات العروض'),
        ],

        [
            'key' => 'loyalty_program',
            'name_en' => 'Loyalty Program',
            'name_ar' => 'برنامج الولاء',
            'type' => 'clinic',
            'for' => $loyaltyAudience,
            'permissions' => $crud('loyalty_program', 'loyalty program', 'برنامج الولاء'),
        ],

        [
            'key' => 'doctors_ratings',
            'name_en' => 'Doctors Ratings',
            'name_ar' => 'تقييمات الأطباء',
            'type' => 'clinic',
            'for' => $managers,
            'permissions' => [
                ['name' => 'doctors_ratings.view', 'name_en' => 'View doctors ratings', 'name_ar' => 'عرض تقييمات الأطباء'],
            ],
        ],

        [
            'key' => 'chat',
            'name_en' => 'Chat',
            'name_ar' => 'المحادثات',
            'type' => 'clinic',
            'for' => $chatAudience,
            'permissions' => [
                ['name' => 'chat.view', 'name_en' => 'View chat', 'name_ar' => 'عرض المحادثات'],
            ],
        ],

        [
            'key' => 'activity_logs',
            'name_en' => 'Activity Logs',
            'name_ar' => 'سجل النشاطات',
            'type' => 'admin',
            'for' => array_values(array_unique(array_merge($platform, $managers))),
            'permissions' => [
                ['name' => 'activity_logs.view', 'name_en' => 'View clinic activity logs', 'name_ar' => 'عرض سجل نشاطات العيادة', 'for' => $managers],
                ['name' => 'activity_logs.view_all', 'name_en' => 'View all activity logs', 'name_ar' => 'عرض كل سجلات النشاط', 'for' => $platform],
            ],
        ],

    ],

    'roles' => [
        'super_admin' => [
            'name_ar' => 'مدير المنصة',
            // Platform permissions only (no clinic / reception ones), resolved by authz:bootstrap.
            'permissions' => ['@platform'],
        ],
        'clinic_owner' => [
            'name_ar' => 'مالك العيادة',
            // All permissions available to clinic-admin audience (resolved by authz:bootstrap).
            'permissions' => ['@audience'],
        ],
        'clinic_admin' => [
            'name_ar' => 'أدمن العيادة',
            // Full clinic-admin dashboard audience (1/7/11) — resolved by authz:bootstrap.
            'permissions' => ['@audience'],
        ],
        'branch_manager' => [
            'name_ar' => 'مدير فرع',
            'permissions' => [
                'dashboards.access.clinic',
                'patients.view', 'patients.create', 'patients.update',
                'appointments.view', 'appointments.create', 'appointments.cancel',
                'invoices.view', 'invoices.create',
                'offers.view',
                'offer_requests.view',
                'clinic_deals.view', 'clinic_deals_financial.view',
                'manage_deals.view', 'manage_deals.assign', 'manage_deals.confirm',
                'departments.view', 'departments.create', 'departments.update',
                'clinic_specialties.view', 'clinic_specialties.create', 'clinic_specialties.update',
                'loyalty_program.view',
                'doctors_ratings.view',
                'notifications.view',
                'report_appointments.view', 'report_doctors.view', 'report_patients.view', 'report_reviews.view',
                'complaints.view',
                'staff.view', 'staff.create', 'staff.update',
                'roles.view', 'roles.manage',
                'settings.view',
            ],
        ],
        'receptionist' => [
            'name_ar' => 'استقبال',
            // Full reception dashboard audience (app_type 2) — resolved by authz:bootstrap.
            'permissions' => ['@audience'],
        ],
        'doctor' => [
            'name_ar' => 'طبيب',
            'permissions' => [
                'dashboards.access.doctor',
                'patients.view',
                'appointments.view', 'appointments.complete',
                'prescriptions.view', 'prescriptions.create',
                'chat.view',
            ],
        ],
        'pharmacist' => [
            'name_ar' => 'صيدلي',
            'permissions' => [
                'dashboards.access.pharmacy',
                'prescriptions.view',
                'pharmacy.dispense',
            ],
        ],
        'lab_tech' => [
            'name_ar' => 'فني معمل',
            'permissions' => [
                'dashboards.access.lab',
                'lab.results.view', 'lab.results.update',
            ],
        ],
        'radiology_tech' => [
            'name_ar' => 'فني أشعة',
            'permissions' => [
                'dashboards.access.lab',
                'lab.results.view', 'lab.results.update',
            ],
        ],
        'nurse' => [
            'name_ar' => 'تمريض',
            'permissions' => [
                'dashboards.access.nursing',
                'patients.view',
                'appointments.view',
            ],
        ],
        'accountant' => [
            'name_ar' => 'محاسب',
            'permissions' => [
                'dashboards.access.accounting',
                'invoices.view',
            ],
        ],
        'insurance_officer' => [
            'name_ar' => 'موظف تأمين',
            'permissions' => [
                'dashboards.access.insurance',
                'patients.view',
                'invoices.view',
            ],
        ],
        'employee' => [
            'name_ar' => 'موظف',
            'permissions' => [
                'dashboards.access.clinic',
            ],
        ],
    ],

    /*
    | Default Spatie role assigned by authz:bootstrap / staff create.
    | Bootstrap seeds global super_admin, plus clinic_admin/receptionist
    | copies per org clinic (roles.clinic_id set, unique name clinic_{id}_{role}).
    | other app types keep catalog defaults for future expansion.
    */
    'app_type_default_role' => [
        AppType::PLATFORM_ADMIN => 'super_admin',
        AppType::CLINIC => 'clinic_admin',
        AppType::CLINIC_ADMIN => 'clinic_admin',
        AppType::BRANCH => 'clinic_admin',
        AppType::RECEPTION => 'receptionist',
        AppType::DOCTOR => 'doctor',
        AppType::PHARMACY => 'pharmacist',
        AppType::LAB => 'lab_tech',
        AppType::RAYS => 'radiology_tech',
        AppType::LABS_LEGACY => 'lab_tech',
        AppType::NURSING => 'nurse',
        AppType::ACCOUNTING => 'accountant',
        AppType::INSURANCE => 'insurance_officer',
        AppType::EMPLOYEE => 'employee',
    ],

];