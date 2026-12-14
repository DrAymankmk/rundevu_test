<?php

namespace App\Support;

/**
 * Staff dashboard discriminators stored on clinics.app_type.
 * Use these constants instead of magic numbers.
 */
final class AppType
{
    public const CLINIC = 1;
    public const RECEPTION = 2;
    public const DOCTOR = 3;
    public const LABS_LEGACY = 4;
    public const PHARMACY = 5;
    public const PLATFORM_ADMIN = 6;
    public const BRANCH = 7;
    public const NURSING = 8;
    public const ACCOUNTING = 9;
    public const INSURANCE = 10;
    public const CLINIC_ADMIN = 11;
    public const LAB = 25;
    public const RAYS = 26;
    public const EMPLOYEE = 27;

    public static function labels(): array
    {
        return [
            self::CLINIC => ['en' => 'Clinics', 'ar' => 'عيادات'],
            self::RECEPTION => ['en' => 'Reception', 'ar' => 'الاستقبال'],
            self::DOCTOR => ['en' => 'Doctors', 'ar' => 'الأطباء'],
            self::LABS_LEGACY => ['en' => 'Labs', 'ar' => 'المعامل'],
            self::PHARMACY => ['en' => 'Pharmacy', 'ar' => 'صيدلية'],
            self::PLATFORM_ADMIN => ['en' => 'Platform Admin', 'ar' => 'الادمن'],
            self::BRANCH => ['en' => 'Branches', 'ar' => 'فروع العيادة'],
            self::NURSING => ['en' => 'Nursing', 'ar' => 'تمريض'],
            self::ACCOUNTING => ['en' => 'Accounting', 'ar' => 'الحسابات'],
            self::INSURANCE => ['en' => 'Insurances', 'ar' => 'التامينات'],
            self::CLINIC_ADMIN => ['en' => 'Clinic Admin', 'ar' => 'ادمن العيادة'],
            self::LAB => ['en' => 'Lab', 'ar' => 'معمل'],
            self::RAYS => ['en' => 'Rays', 'ar' => 'أشعة'],
            self::EMPLOYEE => ['en' => 'Employee', 'ar' => 'الموظفين'],
        ];
    }

    public static function clinicAdminTypes(): array
    {
        return [self::CLINIC, self::BRANCH, self::CLINIC_ADMIN];
    }

    public static function isClinicAdminType(int $appType): bool
    {
        return in_array($appType, self::clinicAdminTypes(), true);
    }

    /**
     * Canonical role/permission audience for clinic managers (1, 7, 11 → 11).
     */
    public static function canonicalizeClinicAdminType(int $appType): int
    {
        return self::isClinicAdminType($appType) ? self::CLINIC_ADMIN : $appType;
    }

    public static function labTypes(): array
    {
        return [self::LABS_LEGACY, self::LAB, self::RAYS];
    }

    public static function isValid(int $appType): bool
    {
        return array_key_exists($appType, self::labels());
    }
}
