<?php

/*
|--------------------------------------------------------------------------
| What each permission controls (role editor info tooltips)
|--------------------------------------------------------------------------
|
| Shown next to each permission on the clinic and platform role pages.
| Keys per permission (all optional), each ['en' => ..., 'ar' => ...]:
|   sidebar - the sidebar link it shows
|   page    - the page(s) it opens
|   actions - the buttons / actions it allows
|   note    - anything else worth knowing
|
| Keep this in step with routes/web.php and includes_admin/nav.blade.php.
|
*/

$unused = ['en' => 'Not checked anywhere yet: ticking it has no effect.', 'ar' => 'غير مستخدمة حالياً: تفعيلها لا يغيّر شيئاً.'];
$anyEdit = static fn (string $en, string $ar) => [
    'en' => "Add, edit, enable/disable and delete {$en}. Any one of create/update/delete allows all of these.",
    'ar' => "إضافة وتعديل وتفعيل/إيقاف وحذف {$ar}. أي واحدة من (إضافة/تعديل/حذف) تسمح بكل هذه الإجراءات.",
];

return [

    // Dashboards
    'dashboards.access.clinic' => [
        'sidebar' => ['en' => 'Dashboard', 'ar' => 'لوحة التحكم'],
        'page' => ['en' => 'Clinic admin dashboard (home page). Without it, the user lands on their profile after login.', 'ar' => 'لوحة تحكم أدمن العيادة (الصفحة الرئيسية). بدونها ينتقل المستخدم إلى ملفه الشخصي بعد تسجيل الدخول.'],
    ],
    'dashboards.access.reception' => ['note' => $unused],

    // Notifications
    'notifications.view' => [
        'sidebar' => ['en' => 'Notifications', 'ar' => 'الإشعارات'],
        'page' => ['en' => 'Notifications list', 'ar' => 'قائمة الإشعارات'],
    ],
    'notifications.delete' => [
        'actions' => ['en' => 'Clinic/reception: delete the account\'s own notifications (not shared announcements). Platform: Delete button in the notifications list. Needs View.', 'ar' => 'العيادة/الاستقبال: حذف إشعارات الحساب نفسه (وليس الإعلانات العامة). المنصة: زر الحذف في قائمة الإشعارات. تحتاج صلاحية العرض.'],
    ],
    'notifications.create' => [
        'actions' => ['en' => 'Platform: "Create notification" button and form. Needs View.', 'ar' => 'المنصة: زر "إنشاء إشعار" والنموذج. تحتاج صلاحية العرض.'],
    ],
    'notifications.update' => [
        'actions' => ['en' => 'Platform: editing a sent notification (the list has no Edit button). Needs View.', 'ar' => 'المنصة: تعديل إشعار مُرسل (لا يوجد زر تعديل في القائمة). تحتاج صلاحية العرض.'],
    ],

    // Roles & staff
    'roles.view' => [
        'sidebar' => ['en' => 'Roles (clinic roles / platform roles)', 'ar' => 'الأدوار (أدوار العيادة / أدوار المنصة)'],
        'page' => ['en' => 'Roles list and each role\'s permissions (read-only)', 'ar' => 'قائمة الأدوار وصلاحيات كل دور (عرض فقط)'],
        'note' => ['en' => 'Removing it from your own role hides this page from you.', 'ar' => 'إزالتها من دورك تخفي هذه الصفحة عنك.'],
    ],
    'roles.manage' => [
        'actions' => ['en' => 'Clinic: add, rename and delete roles, and save role permissions. Platform: the Save button on a role\'s permissions page.', 'ar' => 'العيادة: إضافة الأدوار وإعادة تسميتها وحذفها وحفظ صلاحياتها. المنصة: زر الحفظ في صفحة صلاحيات الدور.'],
    ],
    'roles.create' => [
        'actions' => ['en' => 'Platform: "New role" button. Needs View.', 'ar' => 'المنصة: زر "دور جديد". تحتاج صلاحية العرض.'],
        'note' => ['en' => 'Clinic roles use Manage role permissions instead.', 'ar' => 'أدوار العيادة تستخدم صلاحية إدارة صلاحيات الأدوار بدلاً منها.'],
    ],
    'roles.update' => [
        'actions' => ['en' => 'Platform: role Edit button (name and status). Needs View.', 'ar' => 'المنصة: زر تعديل الدور (الاسم والحالة). تحتاج صلاحية العرض.'],
        'note' => ['en' => 'Clinic roles use Manage role permissions instead.', 'ar' => 'أدوار العيادة تستخدم صلاحية إدارة صلاحيات الأدوار بدلاً منها.'],
    ],
    'roles.delete' => [
        'actions' => ['en' => 'Platform: role Delete button (custom roles only). Needs View.', 'ar' => 'المنصة: زر حذف الدور (الأدوار المخصصة فقط). تحتاج صلاحية العرض.'],
        'note' => ['en' => 'Clinic roles use Manage role permissions instead.', 'ar' => 'أدوار العيادة تستخدم صلاحية إدارة صلاحيات الأدوار بدلاً منها.'],
    ],

    'staff.view' => [
        'sidebar' => ['en' => 'Clinic staff', 'ar' => 'موظفو العيادة'],
        'page' => ['en' => 'Staff list', 'ar' => 'قائمة الموظفين'],
    ],
    'staff.create' => ['actions' => ['en' => 'Add staff member (form and save).', 'ar' => 'إضافة موظف (النموذج والحفظ).']],
    'staff.update' => ['actions' => ['en' => 'Edit staff member (form and save).', 'ar' => 'تعديل موظف (النموذج والحفظ).']],
    'staff.delete' => ['actions' => ['en' => 'Delete staff member.', 'ar' => 'حذف موظف.']],

    'activity_logs.view' => [
        'sidebar' => ['en' => 'Activity logs', 'ar' => 'سجل النشاط'],
        'page' => ['en' => 'Activity log list and details', 'ar' => 'سجل النشاط وتفاصيله'],
    ],

    // Clinic setup
    'departments.view' => [
        'sidebar' => ['en' => 'Departments', 'ar' => 'الأقسام'],
        'page' => ['en' => 'Departments list', 'ar' => 'قائمة الأقسام'],
    ],
    'departments.create' => ['actions' => $anyEdit('departments', 'الأقسام')],
    'departments.update' => ['actions' => $anyEdit('departments', 'الأقسام')],
    'departments.delete' => ['actions' => $anyEdit('departments', 'الأقسام')],

    'clinic_specialties.view' => [
        'sidebar' => ['en' => 'Manage available specialties', 'ar' => 'إدارة التخصصات المتاحة'],
        'page' => ['en' => 'Clinic specialties list', 'ar' => 'قائمة تخصصات العيادة'],
    ],
    'clinic_specialties.create' => ['actions' => $anyEdit('specialties (including bulk update)', 'التخصصات (ومنها التعديل الجماعي)')],
    'clinic_specialties.update' => ['actions' => $anyEdit('specialties (including bulk update)', 'التخصصات (ومنها التعديل الجماعي)')],
    'clinic_specialties.delete' => ['actions' => $anyEdit('specialties (including bulk update)', 'التخصصات (ومنها التعديل الجماعي)')],

    'branches.view' => [
        'sidebar' => ['en' => 'Manage branch (hidden for branch accounts)', 'ar' => 'إدارة الفروع (مخفية لحسابات الفروع)'],
        'page' => ['en' => 'Branches list', 'ar' => 'قائمة الفروع'],
    ],
    'branches.create' => ['actions' => $anyEdit('branches', 'الفروع')],
    'branches.update' => ['actions' => $anyEdit('branches', 'الفروع')],
    'branches.delete' => ['actions' => $anyEdit('branches', 'الفروع')],

    'supervisors.view' => [
        'sidebar' => ['en' => 'Supervisor management', 'ar' => 'إدارة المشرفين'],
        'page' => ['en' => 'Supervisors list', 'ar' => 'قائمة المشرفين'],
    ],
    'supervisors.create' => ['actions' => ['en' => 'Add supervisor.', 'ar' => 'إضافة مشرف.']],
    'supervisors.update' => ['actions' => ['en' => 'Edit supervisor and enable/disable it.', 'ar' => 'تعديل المشرف وتفعيله/إيقافه.']],
    'supervisors.delete' => ['actions' => ['en' => 'Delete supervisor account.', 'ar' => 'حذف حساب المشرف.']],

    // Marketing
    'offers.view' => [
        'sidebar' => ['en' => 'Clinic offers / Manage offers (reception also needs the Clinic Management module)', 'ar' => 'عروض العيادة / إدارة العروض (الاستقبال يحتاج أيضاً وحدة إدارة العيادة)'],
        'page' => ['en' => 'Offers list', 'ar' => 'قائمة العروض'],
    ],
    'offers.create' => ['actions' => ['en' => '"Add offer" button and save.', 'ar' => 'زر "إضافة عرض" والحفظ.']],
    'offers.update' => ['actions' => ['en' => 'Edit offer and the status switch (greyed out without it).', 'ar' => 'تعديل العرض ومفتاح الحالة (يظهر معطلاً بدونها).']],
    'offers.delete' => ['actions' => ['en' => 'Delete offer button.', 'ar' => 'زر حذف العرض.']],

    'offer_requests.view' => [
        'sidebar' => ['en' => 'Offer requests (clinic admin: Marketing; reception: Marketing, needs the Clinic admin module)', 'ar' => 'طلبات العروض (أدمن العيادة: التسويق؛ الاستقبال: التسويق، ويحتاج وحدة أدمن العيادة)'],
        'page' => ['en' => 'Offer requests list for the clinic, with WhatsApp and call links', 'ar' => 'قائمة طلبات العروض للعيادة مع روابط واتساب والاتصال'],
    ],
    'offer_requests.create' => ['note' => $unused],
    'offer_requests.update' => ['note' => $unused],
    'offer_requests.delete' => ['note' => $unused],

    'loyalty_program.view' => [
        'sidebar' => ['en' => 'Loyalty program (only when the clinic has the Loyalty Points module)', 'ar' => 'برنامج الولاء (فقط إذا كانت وحدة نقاط الولاء مفعلة للعيادة)'],
        'page' => ['en' => 'Loyalty redemptions and coupons', 'ar' => 'استبدالات وكوبونات الولاء'],
    ],
    'loyalty_program.create' => ['actions' => $anyEdit('coupons, plus sending the redemption OTP and confirming redemptions', 'الكوبونات، وإرسال رمز الاستبدال وتأكيد الاستبدال')],
    'loyalty_program.update' => ['actions' => $anyEdit('coupons, plus sending the redemption OTP and confirming redemptions', 'الكوبونات، وإرسال رمز الاستبدال وتأكيد الاستبدال')],
    'loyalty_program.delete' => ['actions' => $anyEdit('coupons, plus sending the redemption OTP and confirming redemptions', 'الكوبونات، وإرسال رمز الاستبدال وتأكيد الاستبدال')],

    // Clinic deals (one per sidebar link)
    'clinic_deals.view' => [
        'sidebar' => ['en' => 'Deals ▸ Clinic deals', 'ar' => 'العروض الخاصة ◂ عروض العيادة'],
        'page' => ['en' => 'Clinic deals list and deal details', 'ar' => 'قائمة عروض العيادة الخاصة وتفاصيلها'],
    ],
    'clinic_deals_financial.view' => [
        'sidebar' => ['en' => 'Deals ▸ Deals financial', 'ar' => 'العروض الخاصة ◂ مالية العروض'],
        'page' => ['en' => 'Deal sales totals, platform commission and clinic dues', 'ar' => 'إجمالي مبيعات العروض وعمولة المنصة ومستحقات العيادة'],
    ],
    'manage_deals.view' => [
        'sidebar' => ['en' => 'Deals ▸ Manage deals', 'ar' => 'العروض الخاصة ◂ إدارة العروض'],
        'page' => ['en' => 'Patients\' deals list and details', 'ar' => 'قائمة عروض المرضى وتفاصيلها'],
    ],
    'manage_deals.assign' => [
        'actions' => ['en' => 'Assign a deal to a patient (form, patient search, save). Needs View manage deals.', 'ar' => 'تعيين عرض لمريض (النموذج والبحث عن المريض والحفظ). تحتاج عرض إدارة العروض.'],
    ],
    'manage_deals.confirm' => [
        'actions' => ['en' => '"Confirm" button that marks a patient\'s deal as used. Needs View manage deals.', 'ar' => 'زر "تأكيد" لتسجيل استخدام المريض للعرض. تحتاج عرض إدارة العروض.'],
    ],

    // Platform deals
    'deals.view' => [
        'sidebar' => ['en' => 'Platform: Deals', 'ar' => 'المنصة: العروض الخاصة'],
        'page' => ['en' => 'Platform deals list', 'ar' => 'قائمة العروض الخاصة في المنصة'],
    ],
    'deals.create' => [
        'actions' => ['en' => '"Add deal" button and form. Needs View.', 'ar' => 'زر "إضافة عرض" والنموذج. تحتاج صلاحية العرض.'],
    ],
    'deals.update' => [
        'actions' => ['en' => 'Edit button and the Active/Inactive switch. Needs View.', 'ar' => 'زر التعديل ومفتاح نشط/غير نشط. تحتاج صلاحية العرض.'],
    ],
    'deals.delete' => [
        'actions' => ['en' => 'Delete button. Needs View.', 'ar' => 'زر الحذف. تحتاج صلاحية العرض.'],
    ],
    'deals.manage' => ['note' => $unused],

    'deals_financial.view' => [
        'sidebar' => ['en' => 'Platform: Deals financial', 'ar' => 'المنصة: مالية العروض الخاصة'],
        'page' => ['en' => 'Deal sales and dues across all clinics', 'ar' => 'مبيعات العروض ومستحقاتها لكل العيادات'],
        'actions' => ['en' => '"Mark settled" for clinic dues.', 'ar' => '"تسوية" مستحقات العيادات.'],
    ],
    'deals_financial.manage' => ['note' => ['en' => 'Not checked: "Mark settled" only needs View deals financial.', 'ar' => 'غير مستخدمة: "التسوية" تحتاج فقط عرض مالية العروض.']],

    // Reports (one per sidebar link)
    'report_appointments.view' => [
        'sidebar' => ['en' => 'Reports ▸ Appointments (and the dashboard reports card)', 'ar' => 'التقارير ◂ المواعيد (وبطاقة التقارير في الرئيسية)'],
        'page' => ['en' => 'Appointments report and its export', 'ar' => 'تقرير المواعيد وتصديره'],
    ],
    'report_doctors.view' => [
        'sidebar' => ['en' => 'Reports ▸ Doctors', 'ar' => 'التقارير ◂ الأطباء'],
        'page' => ['en' => 'Doctors report and its export', 'ar' => 'تقرير الأطباء وتصديره'],
    ],
    'report_patients.view' => [
        'sidebar' => ['en' => 'Reports ▸ Patients', 'ar' => 'التقارير ◂ المرضى'],
        'page' => ['en' => 'Patients report and its export', 'ar' => 'تقرير المرضى وتصديره'],
    ],
    'report_reviews.view' => [
        'sidebar' => ['en' => 'Reports ▸ Reviews', 'ar' => 'التقارير ◂ التقييمات'],
        'page' => ['en' => 'Reviews report and its export', 'ar' => 'تقرير التقييمات وتصديره'],
    ],
    'financial_reports.view' => [
        'sidebar' => ['en' => 'Financial reports (and the dashboard card)', 'ar' => 'التقارير المالية (وبطاقتها في الرئيسية)'],
        'page' => ['en' => 'Financial settlement report (clinic admins see their own clinic only)', 'ar' => 'تقرير التسويات المالية (أدمن العيادة يرى عيادته فقط)'],
    ],
    'reports.view' => [
        'sidebar' => ['en' => 'Platform: Reports', 'ar' => 'المنصة: التقارير'],
        'page' => ['en' => 'Platform reports page', 'ar' => 'صفحة تقارير المنصة'],
    ],

    'doctors_ratings.view' => [
        'sidebar' => ['en' => 'Doctors ratings', 'ar' => 'تقييمات الأطباء'],
        'page' => ['en' => 'Doctors ratings list', 'ar' => 'قائمة تقييمات الأطباء'],
    ],

    'complaints.view' => [
        'sidebar' => ['en' => 'Complaints box (clinic admin, reception, platform)', 'ar' => 'صندوق الشكاوى (أدمن العيادة والاستقبال والمنصة)'],
        'page' => ['en' => 'Complaints list for the clinic and its branches (platform: all complaints)', 'ar' => 'قائمة شكاوى العيادة وفروعها (المنصة: كل الشكاوى)'],
        'note' => ['en' => 'Platform roles are offered only this View permission.', 'ar' => 'أدوار المنصة تُعرض لها صلاحية العرض هذه فقط.'],
    ],
    'complaints.update' => [
        'actions' => ['en' => 'Reply button and sending the reply (own clinic\'s complaints only). Needs View.', 'ar' => 'زر الرد وإرسال الرد (شكاوى العيادة نفسها فقط). تحتاج صلاحية العرض.'],
    ],
    'complaints.delete' => [
        'actions' => ['en' => 'Delete button (own clinic\'s complaints only). Needs View.', 'ar' => 'زر الحذف (شكاوى العيادة نفسها فقط). تحتاج صلاحية العرض.'],
    ],

    // Settings
    'settings.view' => [
        'sidebar' => ['en' => 'About the app, Privacy policy, Terms of use', 'ar' => 'عن التطبيق، سياسة الخصوصية، شروط الاستخدام'],
        'page' => ['en' => 'Those three settings pages', 'ar' => 'صفحات الإعدادات الثلاث'],
    ],
    'settings.update' => ['actions' => ['en' => 'Save changes on the settings pages.', 'ar' => 'حفظ التعديلات في صفحات الإعدادات.']],

    // Reception: patients, appointments, invoices
    'patients.view' => [
        'page' => ['en' => 'Patients list, patient search, services and attachments (no sidebar link)', 'ar' => 'قائمة المرضى والبحث والخدمات والمرفقات (بدون رابط في القائمة)'],
    ],
    'patients.create' => [
        'sidebar' => ['en' => 'Add patient (with View patients)', 'ar' => 'إضافة مريض (مع عرض المرضى)'],
        'actions' => ['en' => 'Add patient form and save.', 'ar' => 'نموذج إضافة مريض والحفظ.'],
    ],
    'patients.update' => ['actions' => ['en' => 'Edit patient.', 'ar' => 'تعديل بيانات المريض.']],
    'patients.delete' => ['note' => $unused],

    'appointments.view' => [
        'sidebar' => ['en' => 'Appointments list (clinic, reception, doctor) and platform: Appointments list', 'ar' => 'قائمة المواعيد (العيادة والاستقبال والطبيب) والمنصة: قائمة المواعيد'],
        'page' => ['en' => 'Appointments list and waiting-list action', 'ar' => 'قائمة المواعيد وإجراء قائمة الانتظار'],
        'note' => ['en' => 'Platform roles: only this View permission is offered (for the platform page); the other permissions of this group are clinic/reception only.', 'ar' => 'أدوار المنصة: تُعرض لها صلاحية العرض هذه فقط (لصفحة المنصة)؛ باقي صلاحيات هذه المجموعة للعيادة/الاستقبال فقط.'],
    ],
    'appointments.create' => [
        'sidebar' => ['en' => 'Add appointment (with View appointments)', 'ar' => 'إضافة موعد (مع عرض المواعيد)'],
        'actions' => ['en' => 'Add appointment form and save.', 'ar' => 'نموذج إضافة موعد والحفظ.'],
    ],
    'appointments.cancel' => ['actions' => ['en' => 'Cancel appointment.', 'ar' => 'إلغاء الموعد.']],
    'appointments.complete' => ['actions' => ['en' => 'Complete appointment.', 'ar' => 'إنهاء الموعد.']],
    'appointments.update' => ['note' => $unused],
    'appointments.delete' => ['note' => $unused],

    'invoices.view' => [
        'page' => ['en' => 'Invoices, invoice view and bonds (no sidebar link)', 'ar' => 'الفواتير وعرض الفاتورة والسندات (بدون رابط في القائمة)'],
        'actions' => ['en' => '"Print" invoice in the appointments row menu.', 'ar' => '"طباعة" الفاتورة في قائمة صف الموعد.'],
    ],
    'invoices.create' => [
        'actions' => ['en' => '"Pay" (create invoice) in the appointments row menu and the create-invoice page. Needs View invoices.', 'ar' => '"دفع" (إنشاء فاتورة) في قائمة صف الموعد وصفحة إنشاء الفاتورة. تحتاج عرض الفواتير.'],
    ],
    'invoices.update' => ['note' => $unused],
    'invoices.delete' => ['note' => $unused],
    'invoices.refund' => ['note' => $unused],

    // Reception: messages & chat
    'patient_messages.view' => [
        'sidebar' => ['en' => 'Patient messages (reception and platform)', 'ar' => 'رسائل المرضى (الاستقبال والمنصة)'],
        'page' => ['en' => 'Patient messages list', 'ar' => 'قائمة رسائل المرضى'],
        'note' => ['en' => 'Platform roles: only this View permission is offered (for the platform page); the other permissions of this group are clinic/reception only.', 'ar' => 'أدوار المنصة: تُعرض لها صلاحية العرض هذه فقط (لصفحة المنصة)؛ باقي صلاحيات هذه المجموعة للعيادة/الاستقبال فقط.'],
    ],
    'patient_messages.update' => ['actions' => ['en' => 'Reply button and sending the reply.', 'ar' => 'زر الرد وإرسال الرد.']],
    'patient_messages.delete' => ['actions' => ['en' => 'Delete message button.', 'ar' => 'زر حذف الرسالة.']],
    'patient_messages.create' => ['note' => $unused],

    'chat.view' => [
        'sidebar' => ['en' => 'Chat list', 'ar' => 'قائمة المحادثات'],
        'page' => ['en' => 'Chat list and booking chats; sending messages', 'ar' => 'قائمة المحادثات ومحادثات الحجوزات وإرسال الرسائل'],
        'actions' => ['en' => '"Chat" in the appointments row menu.', 'ar' => '"محادثة" في قائمة صف الموعد.'],
    ],

    // ── Platform only ─────────────────────────────────────────────────

    // Dashboards for other account types
    'dashboards.access.platform' => [
        'sidebar' => ['en' => 'Platform: Dashboard', 'ar' => 'المنصة: لوحة التحكم'],
        'page' => ['en' => 'Platform dashboard (home page). Without it, the admin lands on their profile after login.', 'ar' => 'لوحة تحكم المنصة (الصفحة الرئيسية). بدونها ينتقل المدير إلى ملفه الشخصي بعد تسجيل الدخول.'],
    ],
    'dashboards.access.doctor' => ['note' => $unused],
    'dashboards.access.pharmacy' => ['note' => $unused],
    'dashboards.access.lab' => ['note' => $unused],
    'dashboards.access.nursing' => ['note' => $unused],
    'dashboards.access.accounting' => ['note' => $unused],
    'dashboards.access.insurance' => ['note' => $unused],

    // Administrators
    'platform_admins.view' => [
        'sidebar' => ['en' => 'Platform: Administrators', 'ar' => 'المنصة: المديرون'],
        'page' => ['en' => 'Administrators list, add and edit forms', 'ar' => 'قائمة المديرين ونماذج الإضافة والتعديل'],
    ],
    'platform_admins.create' => ['actions' => ['en' => 'Save a new or edited administrator (create or update allows both).', 'ar' => 'حفظ مدير جديد أو معدّل (الإضافة أو التعديل تسمح بالاثنين).']],
    'platform_admins.update' => ['actions' => ['en' => 'Save a new or edited administrator (create or update allows both).', 'ar' => 'حفظ مدير جديد أو معدّل (الإضافة أو التعديل تسمح بالاثنين).']],
    'platform_admins.delete' => ['actions' => ['en' => 'Delete administrator.', 'ar' => 'حذف مدير.']],

    // Clinics
    'clinics.view' => [
        'sidebar' => ['en' => 'Platform: Clinics', 'ar' => 'المنصة: العيادات'],
        'page' => ['en' => 'Clinics list, clinic and doctor details, SEO form', 'ar' => 'قائمة العيادات وتفاصيل العيادة والطبيب ونموذج SEO'],
    ],
    'clinics.create' => ['actions' => ['en' => 'Add clinic (form and save). Manage clinics also allows it.', 'ar' => 'إضافة عيادة (النموذج والحفظ). صلاحية إدارة العيادات تسمح بها أيضاً.']],
    'clinics.update' => ['actions' => ['en' => 'Edit clinic, its SEO and enable/disable it. Manage clinics also allows it.', 'ar' => 'تعديل العيادة وSEO الخاص بها وتفعيلها/إيقافها. صلاحية إدارة العيادات تسمح بها أيضاً.']],
    'clinics.delete' => ['actions' => ['en' => 'Delete clinic. Manage clinics also allows it.', 'ar' => 'حذف العيادة. صلاحية إدارة العيادات تسمح بها أيضاً.']],
    'clinics.manage' => ['actions' => ['en' => 'Add, edit, enable/disable and delete clinics (all of the above).', 'ar' => 'إضافة وتعديل وتفعيل/إيقاف وحذف العيادات (كل ما سبق).']],

    // Loyalty (platform)
    'loyalty_organizations.view' => [
        'sidebar' => ['en' => 'Platform: Loyalty organizations', 'ar' => 'المنصة: منظمات الولاء'],
        'page' => ['en' => 'Loyalty organizations and the points list', 'ar' => 'منظمات الولاء وقائمة النقاط'],
    ],
    'loyalty_organizations.create' => [
        'actions' => ['en' => '"Add organization" and "Add point" buttons. Needs View.', 'ar' => 'زرا "إضافة منظمة" و"إضافة نقطة". تحتاج صلاحية العرض.'],
    ],
    'loyalty_organizations.update' => [
        'actions' => ['en' => '"Edit loyalty", "Edit organization", the points switch and editing points. Needs View.', 'ar' => '"تعديل الولاء" و"تعديل المنظمة" ومفتاح النقاط وتعديل النقاط. تحتاج صلاحية العرض.'],
    ],
    'loyalty_organizations.delete' => [
        'actions' => ['en' => 'Delete point button (organizations can\'t be deleted). Needs View.', 'ar' => 'زر حذف النقطة (لا يمكن حذف المنظمات). تحتاج صلاحية العرض.'],
    ],

    'loyalty_point_rules.view' => [
        'sidebar' => ['en' => 'Platform: Loyalty point rules', 'ar' => 'المنصة: قواعد نقاط الولاء'],
        'page' => ['en' => 'Point rules list', 'ar' => 'قائمة قواعد النقاط'],
    ],
    'loyalty_point_rules.create' => [
        'actions' => ['en' => '"Add rule" button. Needs View.', 'ar' => 'زر "إضافة قاعدة". تحتاج صلاحية العرض.'],
    ],
    'loyalty_point_rules.update' => [
        'actions' => ['en' => 'Edit button and the status switch. Needs View.', 'ar' => 'زر التعديل ومفتاح الحالة. تحتاج صلاحية العرض.'],
    ],
    'loyalty_point_rules.delete' => [
        'actions' => ['en' => 'Delete button. Needs View.', 'ar' => 'زر الحذف. تحتاج صلاحية العرض.'],
    ],

    'loyalty_coupons.view' => [
        'sidebar' => ['en' => 'Platform: Loyalty coupons', 'ar' => 'المنصة: كوبونات الولاء'],
        'page' => ['en' => 'Coupons list, coupon patients and sending coupon notifications', 'ar' => 'قائمة الكوبونات ومرضى الكوبون وإرسال إشعارات الكوبون'],
    ],
    'loyalty_coupons.create' => [
        'actions' => ['en' => '"Add coupon" button. Needs View.', 'ar' => 'زر "إضافة كوبون". تحتاج صلاحية العرض.'],
    ],
    'loyalty_coupons.update' => [
        'actions' => ['en' => 'Edit button and the status switch. Needs View.', 'ar' => 'زر التعديل ومفتاح الحالة. تحتاج صلاحية العرض.'],
    ],
    'loyalty_coupons.delete' => [
        'actions' => ['en' => 'Delete button. Needs View.', 'ar' => 'زر الحذف. تحتاج صلاحية العرض.'],
    ],

    'points_exchanges.view' => [
        'sidebar' => ['en' => 'Platform: Points exchanges', 'ar' => 'المنصة: استبدال النقاط'],
        'page' => ['en' => 'Points exchanges list', 'ar' => 'قائمة استبدالات النقاط'],
    ],
    'points_exchanges.create' => [
        'actions' => ['en' => '"Add" button. Needs View.', 'ar' => 'زر "إضافة". تحتاج صلاحية العرض.'],
    ],
    'points_exchanges.update' => [
        'actions' => ['en' => 'Edit button and the status switch. Needs View.', 'ar' => 'زر التعديل ومفتاح الحالة. تحتاج صلاحية العرض.'],
    ],
    'points_exchanges.delete' => [
        'actions' => ['en' => 'Delete button. Needs View.', 'ar' => 'زر الحذف. تحتاج صلاحية العرض.'],
    ],

    // Reference data
    'emergency_hospitals.view' => [
        'sidebar' => ['en' => 'Platform: Emergency hospitals', 'ar' => 'المنصة: مستشفيات الطوارئ'],
        'page' => ['en' => 'Emergency hospitals list', 'ar' => 'قائمة مستشفيات الطوارئ'],
    ],
    'emergency_hospitals.create' => [
        'actions' => ['en' => '"Add" button and form. Needs View.', 'ar' => 'زر "إضافة" والنموذج. تحتاج صلاحية العرض.'],
    ],
    'emergency_hospitals.update' => [
        'actions' => ['en' => 'Edit button and the status switch. Needs View.', 'ar' => 'زر التعديل ومفتاح الحالة. تحتاج صلاحية العرض.'],
    ],
    'emergency_hospitals.delete' => [
        'actions' => ['en' => 'Delete button. Needs View.', 'ar' => 'زر الحذف. تحتاج صلاحية العرض.'],
    ],

    'specialties.view' => [
        'sidebar' => ['en' => 'Platform: Specialties', 'ar' => 'المنصة: التخصصات'],
        'page' => ['en' => 'Main specialties, sub-specialties and SEO form', 'ar' => 'التخصصات الرئيسية والفرعية ونموذج SEO'],
    ],
    'specialties.create' => ['actions' => $anyEdit('main specialties and their SEO', 'التخصصات الرئيسية وSEO الخاص بها')],
    'specialties.update' => ['actions' => $anyEdit('main specialties and their SEO', 'التخصصات الرئيسية وSEO الخاص بها')],
    'specialties.delete' => ['actions' => $anyEdit('main specialties and their SEO', 'التخصصات الرئيسية وSEO الخاص بها')],

    'cities.view' => [
        'sidebar' => ['en' => 'Platform: All cities', 'ar' => 'المنصة: كل المدن'],
        'page' => ['en' => 'Cities list and city search', 'ar' => 'قائمة المدن والبحث عنها'],
    ],
    'cities.create' => ['actions' => $anyEdit('cities', 'المدن')],
    'cities.update' => ['actions' => $anyEdit('cities', 'المدن')],
    'cities.delete' => ['actions' => $anyEdit('cities', 'المدن')],

    'packages.view' => [
        'sidebar' => ['en' => 'Platform: Packages', 'ar' => 'المنصة: الباقات'],
        'page' => ['en' => 'Packages list', 'ar' => 'قائمة الباقات'],
    ],
    'packages.create' => [
        'actions' => ['en' => '"Add package" button. Needs View.', 'ar' => 'زر "إضافة باقة". تحتاج صلاحية العرض.'],
    ],
    'packages.update' => [
        'actions' => ['en' => 'Edit button. Needs View.', 'ar' => 'زر التعديل. تحتاج صلاحية العرض.'],
    ],
    'packages.delete' => [
        'actions' => ['en' => 'Delete button. Needs View.', 'ar' => 'زر الحذف. تحتاج صلاحية العرض.'],
    ],

    // Inbox
    'demo_requests.view' => [
        'sidebar' => ['en' => 'Platform: Demo requests (new layout sidebar)', 'ar' => 'المنصة: طلبات العرض التجريبي (القائمة الجديدة)'],
        'page' => ['en' => 'Book-a-demo requests list', 'ar' => 'قائمة طلبات حجز العرض التجريبي'],
    ],
    'demo_requests.delete' => ['actions' => ['en' => 'Delete demo request button.', 'ar' => 'زر حذف طلب العرض التجريبي.']],
    'demo_requests.create' => ['note' => $unused],
    'demo_requests.update' => ['note' => $unused],

    'contact_us.view' => [
        'sidebar' => ['en' => 'Platform: Contact us messages (new layout sidebar)', 'ar' => 'المنصة: رسائل تواصل معنا (القائمة الجديدة)'],
        'page' => ['en' => 'Website contact messages; mark as read', 'ar' => 'رسائل التواصل من الموقع؛ تعليمها كمقروءة'],
    ],
    'contact_us.update' => [
        'actions' => ['en' => '"Mark as read" button. Needs View.', 'ar' => 'زر "تعليم كمقروء". تحتاج صلاحية العرض.'],
    ],
    'contact_us.delete' => [
        'actions' => ['en' => 'Delete message button. Needs View.', 'ar' => 'زر حذف الرسالة. تحتاج صلاحية العرض.'],
    ],

    'notification_recipients.view' => [
        'sidebar' => ['en' => 'Platform: Notification recipients', 'ar' => 'المنصة: مستلمو الإشعارات'],
        'page' => ['en' => 'Who receives admin email notifications', 'ar' => 'من يستلم إشعارات الإدارة بالبريد'],
    ],
    'notification_recipients.create' => [
        'actions' => ['en' => '"Add recipient" button. Needs View.', 'ar' => 'زر "إضافة مستلم". تحتاج صلاحية العرض.'],
    ],
    'notification_recipients.update' => [
        'actions' => ['en' => 'Edit button. Needs View.', 'ar' => 'زر التعديل. تحتاج صلاحية العرض.'],
    ],
    'notification_recipients.delete' => [
        'actions' => ['en' => 'Delete button. Needs View.', 'ar' => 'زر الحذف. تحتاج صلاحية العرض.'],
    ],

    // Website
    'website_media.view' => [
        'sidebar' => ['en' => 'Platform: Website media', 'ar' => 'المنصة: وسائط الموقع'],
        'page' => ['en' => 'Website images library', 'ar' => 'مكتبة صور الموقع'],
    ],
    'website_media.create' => [
        'note' => ['en' => 'Not checked: website images are fixed slots, so there is nothing to add.', 'ar' => 'غير مستخدمة: صور الموقع أماكن ثابتة، فلا يوجد ما يُضاف.'],
    ],
    'website_media.update' => [
        'actions' => ['en' => '"Update" (replace image) and "Convert to size" buttons. Needs View.', 'ar' => 'زرا "تحديث" (استبدال الصورة) و"تحويل للمقاس". تحتاج صلاحية العرض.'],
    ],
    'website_media.delete' => [
        'note' => ['en' => 'Not checked: website images can only be replaced, not deleted.', 'ar' => 'غير مستخدمة: صور الموقع تُستبدل فقط ولا تُحذف.'],
    ],

    'website_links.view' => [
        'sidebar' => ['en' => 'Platform: Website links', 'ar' => 'المنصة: روابط الموقع'],
        'page' => ['en' => 'Website links list', 'ar' => 'قائمة روابط الموقع'],
    ],
    'website_links.create' => [
        'actions' => ['en' => '"Add store link" and "Add social link" buttons. Needs View.', 'ar' => 'زرا "إضافة رابط متجر" و"إضافة رابط تواصل". تحتاج صلاحية العرض.'],
    ],
    'website_links.update' => [
        'actions' => ['en' => 'Edit button and the Active/Inactive button. Needs View.', 'ar' => 'زر التعديل وزر نشط/غير نشط. تحتاج صلاحية العرض.'],
    ],
    'website_links.delete' => [
        'actions' => ['en' => 'Delete button. Needs View.', 'ar' => 'زر الحذف. تحتاج صلاحية العرض.'],
    ],

    'sitemap_links.view' => [
        'sidebar' => ['en' => 'Platform: Sitemap links', 'ar' => 'المنصة: روابط خريطة الموقع'],
        'page' => ['en' => 'Sitemap links list', 'ar' => 'قائمة روابط خريطة الموقع'],
    ],
    'sitemap_links.create' => [
        'actions' => ['en' => '"Add" button. Needs View.', 'ar' => 'زر "إضافة". تحتاج صلاحية العرض.'],
    ],
    'sitemap_links.update' => [
        'actions' => ['en' => 'Edit button and the Active/Inactive button. Needs View.', 'ar' => 'زر التعديل وزر نشط/غير نشط. تحتاج صلاحية العرض.'],
    ],
    'sitemap_links.delete' => [
        'actions' => ['en' => 'Delete button (group rows can\'t be deleted). Needs View.', 'ar' => 'زر الحذف (لا يمكن حذف صفوف المجموعات). تحتاج صلاحية العرض.'],
    ],

    'website_visit_logs.view' => [
        'sidebar' => ['en' => 'Platform: Website visit logs (new layout sidebar)', 'ar' => 'المنصة: سجل زيارات الموقع (القائمة الجديدة)'],
        'page' => ['en' => 'Visit logs list, stats and details', 'ar' => 'سجل الزيارات والإحصاءات والتفاصيل'],
    ],
    'website_visit_logs.delete' => ['actions' => ['en' => 'Delete one visit log or bulk delete.', 'ar' => 'حذف سجل زيارة أو حذف جماعي.']],

    // CMS
    'cms.view' => [
        'sidebar' => ['en' => 'Platform: CMS pages', 'ar' => 'المنصة: صفحات إدارة المحتوى'],
        'page' => ['en' => 'CMS pages list and page details', 'ar' => 'قائمة صفحات إدارة المحتوى وتفاصيل الصفحة'],
    ],
    'cms.pages.view' => [
        'sidebar' => ['en' => 'Platform: CMS pages', 'ar' => 'المنصة: صفحات إدارة المحتوى'],
        'page' => ['en' => 'CMS pages list and page details (same as View CMS)', 'ar' => 'قائمة صفحات إدارة المحتوى وتفاصيلها (مثل عرض إدارة المحتوى)'],
    ],
    'cms.pages.manage' => [
        'page' => ['en' => 'CMS pages list', 'ar' => 'قائمة صفحات إدارة المحتوى'],
        'actions' => ['en' => 'Add, edit (with SEO and status) and delete CMS pages: all of Create, Update and Delete CMS.', 'ar' => 'إضافة صفحات المحتوى وتعديلها (مع SEO والحالة) وحذفها: كل صلاحيات الإضافة والتعديل والحذف.'],
    ],
    'cms.sections.manage' => [
        'sidebar' => ['en' => 'Platform: CMS sections', 'ar' => 'المنصة: أقسام إدارة المحتوى'],
        'page' => ['en' => 'CMS sections: list, add and edit', 'ar' => 'أقسام إدارة المحتوى: القائمة والإضافة والتعديل'],
    ],
    'cms.items.manage' => [
        'sidebar' => ['en' => 'Platform: CMS items', 'ar' => 'المنصة: عناصر إدارة المحتوى'],
        'page' => ['en' => 'CMS items: list, add and edit', 'ar' => 'عناصر إدارة المحتوى: القائمة والإضافة والتعديل'],
    ],
    'cms.links.manage' => [
        'sidebar' => ['en' => 'Platform: CMS links', 'ar' => 'المنصة: روابط إدارة المحتوى'],
        'page' => ['en' => 'CMS links: list, add, edit and delete', 'ar' => 'روابط إدارة المحتوى: القائمة والإضافة والتعديل والحذف'],
    ],
    'cms.media.manage' => [
        'sidebar' => ['en' => 'Platform: CMS media', 'ar' => 'المنصة: وسائط إدارة المحتوى'],
        'page' => ['en' => 'CMS media: list, upload, edit and delete (including bulk delete)', 'ar' => 'وسائط إدارة المحتوى: القائمة والرفع والتعديل والحذف (ومنه الحذف الجماعي)'],
    ],
    'cms.builder.manage' => [
        'sidebar' => ['en' => 'Platform: Page builder', 'ar' => 'المنصة: منشئ الصفحات'],
        'page' => ['en' => 'Create and edit pages with the page builder', 'ar' => 'إنشاء الصفحات وتعديلها بمنشئ الصفحات'],
        'actions' => ['en' => '"Page builder" buttons on the CMS pages list.', 'ar' => 'أزرار "منشئ الصفحات" في قائمة صفحات المحتوى.'],
    ],
    'cms.create' => [
        'actions' => ['en' => 'CMS pages: "Add page" button. Needs View.', 'ar' => 'صفحات المحتوى: زر "إضافة صفحة". تحتاج صلاحية العرض.'],
    ],
    'cms.update' => [
        'actions' => ['en' => 'CMS pages: Edit and "Edit SEO" buttons and the status switch. Needs View.', 'ar' => 'صفحات المحتوى: زرا التعديل و"تعديل SEO" ومفتاح الحالة. تحتاج صلاحية العرض.'],
    ],
    'cms.delete' => [
        'actions' => ['en' => 'CMS pages: Delete button. Needs View.', 'ar' => 'صفحات المحتوى: زر الحذف. تحتاج صلاحية العرض.'],
    ],

    // Blog
    'blogs.view' => [
        'sidebar' => ['en' => 'Platform: Blog posts', 'ar' => 'المنصة: مقالات المدونة'],
        'page' => ['en' => 'Blog posts list', 'ar' => 'قائمة مقالات المدونة'],
    ],
    'blogs.create' => [
        'actions' => ['en' => '"Add post" button. Needs View.', 'ar' => 'زر "إضافة مقال". تحتاج صلاحية العرض.'],
    ],
    'blogs.update' => [
        'actions' => ['en' => 'Edit button and the status switch. Needs View.', 'ar' => 'زر التعديل ومفتاح الحالة. تحتاج صلاحية العرض.'],
    ],
    'blogs.delete' => [
        'actions' => ['en' => 'Delete button. Needs View.', 'ar' => 'زر الحذف. تحتاج صلاحية العرض.'],
    ],

    'blog_categories.view' => [
        'sidebar' => ['en' => 'Platform: Blog categories', 'ar' => 'المنصة: تصنيفات المدونة'],
        'page' => ['en' => 'Blog categories list', 'ar' => 'قائمة تصنيفات المدونة'],
    ],
    'blog_categories.create' => [
        'actions' => ['en' => '"Add category" button. Needs View.', 'ar' => 'زر "إضافة تصنيف". تحتاج صلاحية العرض.'],
    ],
    'blog_categories.update' => [
        'actions' => ['en' => 'Edit button and the status switch. Needs View.', 'ar' => 'زر التعديل ومفتاح الحالة. تحتاج صلاحية العرض.'],
    ],
    'blog_categories.delete' => [
        'actions' => ['en' => 'Delete button. Needs View.', 'ar' => 'زر الحذف. تحتاج صلاحية العرض.'],
    ],

    // Other dashboards (not wired to routes yet)
    'prescriptions.view' => ['note' => $unused],
    'prescriptions.create' => ['note' => $unused],
    'prescriptions.update' => ['note' => $unused],
    'prescriptions.delete' => ['note' => $unused],
    'pharmacy.dispense' => ['note' => $unused],
    'lab.results.view' => ['note' => $unused],
    'lab.results.create' => ['note' => $unused],
    'lab.results.update' => ['note' => $unused],
    'lab.results.delete' => ['note' => $unused],

    'activity_logs.view_all' => [
        'sidebar' => ['en' => 'Platform: Activity logs (new layout sidebar)', 'ar' => 'المنصة: سجل النشاط (القائمة الجديدة)'],
        'page' => ['en' => 'Activity log of every account, with details', 'ar' => 'سجل نشاط كل الحسابات مع التفاصيل'],
    ],
];
