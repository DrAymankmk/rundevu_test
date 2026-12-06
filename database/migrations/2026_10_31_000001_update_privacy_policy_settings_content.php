<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class UpdatePrivacyPolicySettingsContent extends Migration
{
    public function up()
    {
        $content_ar = <<<'TEXT'
آخر تحديث: 31 أكتوبر 2026

توضح سياسة الخصوصية هذه كيفية جمع واستخدام وحماية بياناتك الشخصية عند استخدامك لتطبيقات وخدمات Randevou (تطبيق المستخدم، وتطبيقات العيادات والأطباء والصيدليات والمعامل ومراكز الأشعة). باستخدامك للخدمة فإنك توافق على ما ورد في هذه السياسة.

1. البيانات التي نجمعها
- بيانات الحساب: الاسم، رقم الجوال، البريد الإلكتروني، الجنس، تاريخ الميلاد، وكلمة المرور (مشفرة).
- بيانات الحجوزات: المواعيد، الطبيب أو الجهة المختارة، والملاحظات التي تضيفها.
- البيانات الصحية التي تقدمها أنت أو مقدم الخدمة مثل التقارير والوصفات ونتائج التحاليل والأشعة، وذلك لغرض تقديم الخدمة فقط.
- بيانات الموقع الجغرافي (عند السماح بذلك) لعرض أقرب العيادات ومقدمي الخدمة.
- بيانات الجهاز مثل نوع الجهاز ونظام التشغيل ورمز الإشعارات، لإرسال التنبيهات وتحسين الأداء.

2. كيف نستخدم بياناتك
- إنشاء حسابك وإدارته.
- تنفيذ الحجوزات وإرسال التأكيدات والتذكيرات.
- تمكين مقدم الخدمة الذي تحجز لديه من الاطلاع على البيانات اللازمة لتقديم الخدمة لك.
- إدارة برنامج النقاط والمكافآت والقسائم.
- التواصل معك بخصوص الدعم الفني والتحديثات المهمة.
- تحسين الخدمة وحمايتها من إساءة الاستخدام.

3. مشاركة البيانات
لا نبيع بياناتك الشخصية. نشارك البيانات فقط مع:
- مقدم الخدمة (العيادة أو الطبيب أو الصيدلية أو المعمل أو مركز الأشعة) الذي تتعامل معه.
- مزودي الخدمات التقنية الذين يساعدوننا في تشغيل الخدمة مثل الاستضافة والإشعارات وبوابات الدفع، مع التزامهم بالحفاظ على سرية البيانات.
- الجهات الرسمية عند وجود طلب قانوني ملزم.

4. حماية البيانات
نستخدم وسائل تقنية وتنظيمية مناسبة لحماية بياناتك، منها تشفير الاتصال وتشفير كلمات المرور وتقييد صلاحيات الوصول. ومع ذلك لا توجد وسيلة نقل أو تخزين إلكتروني آمنة بنسبة 100%.

5. الاحتفاظ بالبيانات
نحتفظ ببياناتك طالما كان حسابك نشطاً أو حسب ما تتطلبه الأنظمة المعمول بها، ويتم حذفها أو إخفاء هويتها بعد انتهاء الحاجة إليها.

6. حقوقك
- الاطلاع على بياناتك وتحديثها من داخل التطبيق.
- طلب حذف حسابك وبياناتك.
- إيقاف الإشعارات أو صلاحية الموقع من إعدادات جهازك في أي وقت.

7. خصوصية الأطفال
الخدمة غير موجهة للأطفال دون 13 عاماً، ويتم حجز مواعيدهم عن طريق ولي الأمر.

8. التعديلات على هذه السياسة
قد نقوم بتحديث هذه السياسة من وقت لآخر، وسيتم نشر النسخة المحدثة على هذه الصفحة مع تعديل تاريخ آخر تحديث.

9. التواصل معنا
لأي استفسار حول سياسة الخصوصية أو لطلب حذف بياناتك، يمكنك التواصل معنا من خلال صفحة "تواصل معنا" أو من داخل التطبيق.
TEXT;

        $content_en = <<<'TEXT'
Last updated: October 31, 2026

This Privacy Policy explains how we collect, use and protect your personal data when you use the Randevou apps and services (the user app and the apps for clinics, doctors, pharmacies, labs and radiology centers). By using the service, you agree to this policy.

1. Data We Collect
- Account data: name, mobile number, email, gender, date of birth and password (stored encrypted).
- Booking data: appointments, the selected doctor or provider, and any notes you add.
- Health data provided by you or your provider, such as reports, prescriptions, lab and radiology results, used only to deliver the service.
- Location data (when you allow it) to show nearby clinics and providers.
- Device data such as device type, operating system and notification token, to send alerts and improve performance.

2. How We Use Your Data
- To create and manage your account.
- To process bookings and send confirmations and reminders.
- To let the provider you book with see the information needed to serve you.
- To run the loyalty points, rewards and coupons program.
- To contact you about support and important updates.
- To improve the service and protect it from misuse.

3. Sharing Your Data
We do not sell your personal data. We share data only with:
- The provider (clinic, doctor, pharmacy, lab or radiology center) you deal with.
- Technical service providers that help us run the service, such as hosting, notifications and payment gateways, who are required to keep your data confidential.
- Authorities, when required by a binding legal request.

4. Data Security
We use appropriate technical and organizational measures to protect your data, including encrypted connections, encrypted passwords and restricted access. However, no method of electronic transmission or storage is 100% secure.

5. Data Retention
We keep your data while your account is active or as required by applicable regulations, and delete or anonymize it once it is no longer needed.

6. Your Rights
- View and update your data from within the app.
- Request deletion of your account and data.
- Turn off notifications or location access from your device settings at any time.

7. Children's Privacy
The service is not directed to children under 13. Their appointments are booked by a parent or guardian.

8. Changes to This Policy
We may update this policy from time to time. The updated version will be posted on this page with a new "last updated" date.

9. Contact Us
For any questions about this Privacy Policy or to request deletion of your data, contact us through the "Contact Us" page or from within the app.
TEXT;

        DB::table('settings')->where('settings_type', 'privacy')->where('app_type', 1)->update([
            'content_ar' => $content_ar,
            'content_en' => $content_en,
            'updated_at' => now(),
        ]);
    }

    public function down()
    {
        //
    }
}
