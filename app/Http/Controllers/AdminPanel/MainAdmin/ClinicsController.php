<?php

namespace App\Http\Controllers\AdminPanel\MainAdmin;

use App\Http\Controllers\Controller;
use App\Models\AppType;
use App\Models\City;
use App\Models\Clinic;
use App\Models\CmsLanguage;
use App\Models\ClinicContract;
use App\Models\ClinicOffer;
use App\Models\ClinicRating;
use App\Models\ClinicSpecialist;
use App\Models\ComplaintBox;
use App\Models\InsuranceClasses;
use App\Models\Package;
use App\Models\Reservations;
use App\Models\Specialty;
use App\Models\SubscriptionsPackageClinic;
use App\Services\Seo\SeoSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ClinicsController extends Controller
{
    // get all clinics
    public function index(Request $request)
    {

        $query = Clinic::where('app_type', 1)
            ->with('contract')
            ->withCount(['clinic_points', 'doctors'])
            ->latest();

        if ($request->date_from && $request->date_to) {
            $query->whereBetween('created_at', [$request->date_from, $request->date_to]);
        } elseif ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        } elseif ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->name) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->status !== null) {
            $query->where('status', $request->status);
        }

        $clinics = $query->paginate(20);

        return view('main_admin.clinics.index', compact('clinics'));
    }

    // get clinic details
    function clinic_details($clinic_id)
    {
        $clinic = Clinic::with([
            'doctors' => function ($query) {
                $query->withCount('reservations');
            },
            'specialties',
            'currentPackage',
            'contract',
            'seoMeta.translations',
        ])
            ->withCount(['clinic_points', 'posts', 'doctors', 'branches', 'receptions', 'complaints'])
            ->whereId($clinic_id)
            ->firstOrFail();

        $app_types = AppType::whereIn('id', [2, 3])->get();

        $ratingsQuery = ClinicRating::where('clinic_id', $clinic_id);
        $data['rating'] = (clone $ratingsQuery)->whereNotNull('comment')->where('comment', '!=', '')->avg('rate_value');
        $data['ratings_count'] = (clone $ratingsQuery)->count();

        $reservationsBase = Reservations::where('clinic_id', $clinic_id);
        $stats = [
            'doctors' => $clinic->doctors_count,
            'receptionists' => $clinic->receptions_count,
            'branches' => $clinic->branches_count,
            'specialties' => ClinicSpecialist::where('clinic_id', $clinic_id)->where('type', 1)->count(),
            'offers' => ClinicOffer::where('clinic_id', $clinic_id)->count(),
            'appointments' => (clone $reservationsBase)->count(),
            'today_appointments' => (clone $reservationsBase)->whereDate('date', Carbon::today())->count(),
            'completed_appointments' => (clone $reservationsBase)->where('status_id', 6)->count(),
            'patients' => (clone $reservationsBase)->whereNotNull('user_id')->distinct('user_id')->count('user_id'),
            'complaints' => $clinic->complaints_count,
            'points' => $clinic->clinic_points_count,
            'posts' => $clinic->posts_count,
            'avg_rating' => round((float) ($data['rating'] ?? 0), 1),
            'ratings_count' => $data['ratings_count'],
        ];

        $languages = CmsLanguage::active()->ordered()->get();

        return view('main_admin.clinics.details', compact('clinic', 'data', 'app_types', 'languages', 'stats'));
    }

    // doctor details
    function doctor_details($doctor_id)
    {
        $doctor = Clinic::with(['specialties', 'seoMeta.translations'])->withCount('complaints','reservations_done','reservations_cancel','condition')->whereId($doctor_id)->first();
        $groupedReservations = $doctor->reservations->groupBy('status_id'); // Or name_en based on locale
        $languages = CmsLanguage::active()->ordered()->get();

        return view('main_admin.clinics.doctor_details', compact('doctor','groupedReservations', 'languages'));
    }

    public function update_clinic($id, Request $request)
    {
        $edit_clinic = clinic::where('id', $id)->first();
        $validator = $this->contractValidator($request);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $request->validate($this->locationRules());

        $data = $request->except(array_merge(['_token'], $this->contractFields()));
        $data['lat'] = $request->filled('lat') ? $request->lat : null;
        $data['lng'] = $request->filled('lng') ? $request->lng : null;
        $data['created_by'] = Auth::user()->id;
        $edit_clinic->update($data);
        $this->syncContract($edit_clinic, $request);
        session()->flash('success', trans('messages.updated'));
        return redirect()->back();
    }

    public function update_clinic_seo($id, Request $request, SeoSyncService $seoSync)
    {
        $clinic = Clinic::findOrFail($id);

        $request->validate(array_merge(SeoSyncService::validationRules(), [
            'seo.slugs.ar' => ['nullable', 'string', 'max:255'],
            'seo.slugs.en' => ['nullable', 'string', 'max:255'],
        ]));

        $this->syncEntitySlugs($clinic, $request->input('seo.slugs', []));
        $seoSync->sync($clinic, $request);

        session()->flash('success', trans('messages.updated'));

        return redirect()->back();
    }

    public function doctor_seo_form($id)
    {
        $doctor = Clinic::with('seoMeta.translations')
            ->where('app_type', 3)
            ->findOrFail($id);

        $languages = CmsLanguage::active()->ordered()->get();

        return view('components.seo-form', [
            'languages' => $languages,
            'seo' => $doctor->seoMeta,
            'entity' => $doctor,
            'showEntitySlugs' => true,
            'instanceId' => 'doctor_seo_' . $doctor->id,
            'formAction' => route('update-clinic-seo', $doctor->id),
            'asCard' => false,
        ]);
    }

    private function syncEntitySlugs(Clinic $clinic, array $slugs): void
    {
        if ($slugs === []) {
            return;
        }

        $updates = [];

        if (array_key_exists('ar', $slugs)) {
            $raw = trim((string) $slugs['ar']);
            $updates['slug'] = $raw !== ''
                ? Clinic::uniqueSlug($raw, $clinic->id, 'ar')
                : Clinic::uniqueSlug((string) ($clinic->name ?: 'clinic-'.$clinic->id), $clinic->id, 'ar');
        }

        if (array_key_exists('en', $slugs)) {
            $raw = trim((string) $slugs['en']);
            $updates['slug_en'] = $raw !== ''
                ? Clinic::uniqueSlug($raw, $clinic->id, 'en')
                : Clinic::uniqueSlug((string) ($clinic->name ?: 'clinic-'.$clinic->id), $clinic->id, 'en');
        }

        if ($updates !== []) {
            $clinic->forceFill($updates)->save();
        }
    }




    public function update_status_clinic($id, $status)
    {
        $status_clinic = Clinic::where('id', $id)->first();
        $status_clinic->status = $status;
        $status_clinic->save();
        return response()->json([
            'status' => 1,
            'type' => 'success',
            'title' => trans('admin.Successfully'),
            'message' => trans('admin.update_status'),
            'route' => route('clinics')
        ]);
    }

    // delete clinic
    function destroy_clinic(Request $request, $id)
    {
        $clinic = Clinic::find($id);
        if (!$clinic) {
            return $this->deleteResponse($request, false, __('Clinic not found'), 404);
            return response()->json(['status' => false, 'message' => 'العيادة غير موجود'], 404);
        }
        // تنفيذ الحذف
        if ($clinic->doctors()->exists()) {
            return $this->deleteResponse(
                $request,
                false,
                __('Cannot delete this clinic because it has doctors.'),
                422
            );
        }

        try {
            $clinic->delete();
        } catch (QueryException $e) {
            return $this->deleteResponse(
                $request,
                false,
                __('Cannot delete this clinic because it is linked to other data.'),
                422
            );
        }

        return $this->deleteResponse($request, true, trans('messages.deleted'));
    }

    private function deleteResponse(Request $request, bool $status, string $message, int $code = 200)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => $status,
                'message' => $message,
            ], $code);
        }

        session()->flash($status ? 'success' : 'error', $message);
        return redirect()->back();
    }



    public function loadTabContent($id, $clinic_id)
    {
        $type = AppType::findOrFail($id);
        $accounts = Clinic::where('app_type', $id)->where('parent_id',$clinic_id)->latest()->get();
        return view('main_admin.partials.accounts_clinics_table', compact('type', 'accounts'))->render();
    }

    function app_types($id)
    {
        $type = AppType::whereId($id)->select('id','name_'.app()->getLocale().' as name')->first();
        $accounts = Clinic::where('app_type', $id)->latest()->get();
        return view('main_admin.app_types', compact('type', 'accounts'));
    }



    public function getAll()
    {
        $clinics = Clinic::where('app_type',1)->select('id', 'name')->get();
        return response()->json($clinics);
    }






    function add_clinic()
    {
        $specialties = Specialty::where('parent_id', null)->where('status', 1)->orderBy('id', 'desc')->get();
        $cities = City::where('status', 1)->get();
        $packages = Package::where('status', 1)->get();
        return view('main_admin.clinics.create', compact('cities', 'specialties','packages'));
    }

    public function create_clinic(Request $request)
    {
        // التحقق من وجود حساب مسبق
        $check_account = Clinic::where('phone', $request->phone)->orWhere('email', $request->email)->first();
        if ($check_account) {
            session()->flash('error', __('main.email_or_phone_exists'));
            return redirect()->back()->withInput();
        }

        // التحقق من وجود الباقة
        $package = Package::find($request->package_id);
        if (!$package) {
            session()->flash('error', __('main.package_not_found'));
            return redirect()->back()->withInput();
        }

        $validator = $this->contractValidator($request);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $request->validate($this->locationRules());

        $data = $request->except(array_merge(['_token', 'specialty_id'], $this->contractFields()));
        $data['lat'] = $request->filled('lat') ? $request->lat : null;
        $data['lng'] = $request->filled('lng') ? $request->lng : null;
        // إعداد البيانات
        $data['password'] = Hash::make($request->password);
        $data['jwt_token'] = Str::random(75);
        $data['app_type'] = 1;
        $data['package_end_date'] = Carbon::now()->addDays($package->duration);

        // إنشاء العيادة
        $create_clinic = Clinic::create($data);

        if ($create_clinic) {
            $this->syncContract($create_clinic, $request);

            // إنشاء اشتراك الباقة
            SubscriptionsPackageClinic::create([
                'clinic_id'  => $create_clinic->id,
                'package_id' => $package->id,
                'start_date' => now(),
                'end_date'   => Carbon::now()->addDays($package->duration),
                'status'     => 1,
            ]);

            // إضافة التخصصات
            if ($request->specialty_id && is_array($request->specialty_id)) {
                foreach ($request->specialty_id as $specialty) {
                    if (!empty($specialty)) {
                        ClinicSpecialist::create([
                            'clinic_id' => $create_clinic->id,
                            'specialty_id' => $specialty,
                            'type' => 1,
                        ]);
                    }
                }
            }

            session()->flash('success', __('main.clinic_registered_successfully'));
        } else {
            session()->flash('error', __('main.registration_failed'));
        }

        return redirect()->back();
    }

    private function contractFields(): array
    {
        return [
            'contract_model',
            'commission_rate',
            'minimum_consultation_commission',
            'annual_subscription_amount',
            'annual_subscription_starts_at',
            'annual_subscription_ends_at',
            'rendezvous_badge_enabled',
            'payment_method',
            'deal_revenue_type',
            'deal_revenue_amount',
        ];
    }

    private function locationRules(): array
    {
        return [
            'address' => ['nullable', 'string', 'max:255'],
            'address_en' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    private function contractValidator(Request $request)
    {
        return Validator::make($request->all(), [
            'contract_model' => ['nullable', Rule::in([
                ClinicContract::ANNUAL_SUBSCRIPTION,
                ClinicContract::ONLINE_PAYMENT_COMMISSION,
                ClinicContract::CASH_COMMISSION,
            ])],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'minimum_consultation_commission' => ['nullable', 'numeric', 'min:0'],
            'annual_subscription_amount' => ['nullable', 'numeric', 'min:0'],
            'annual_subscription_starts_at' => ['nullable', 'date_format:Y-m-d'],
            'annual_subscription_ends_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:annual_subscription_starts_at'],
            'trial_ends_at' => ['nullable', 'date_format:Y-m-d'],
            'rendezvous_badge_enabled' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', Rule::in([
                ClinicContract::PAYMENT_CASH,
                ClinicContract::PAYMENT_ONLINE,
            ])],
            'deal_revenue_type' => ['nullable', Rule::in([
                ClinicContract::DEAL_REVENUE_PERCENTAGE,
                ClinicContract::DEAL_REVENUE_FIXED,
            ])],
            'deal_revenue_amount' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    private function syncContract(Clinic $clinic, Request $request): ClinicContract
    {
        $contractModel = $request->input('contract_model', ClinicContract::CASH_COMMISSION);
        $paymentMethod = $request->input('payment_method', ClinicContract::PAYMENT_CASH);

        if ($contractModel === ClinicContract::ONLINE_PAYMENT_COMMISSION) {
            $paymentMethod = ClinicContract::PAYMENT_ONLINE;
        } elseif ($contractModel === ClinicContract::CASH_COMMISSION) {
            $paymentMethod = ClinicContract::PAYMENT_CASH;
        }

        return ClinicContract::updateOrCreate(
            ['clinic_id' => $clinic->id],
            [
                'contract_model' => $contractModel,
                'commission_rate' => $contractModel === ClinicContract::ANNUAL_SUBSCRIPTION
                    ? 0
                    : (float) $request->input('commission_rate', 0),
                'minimum_consultation_commission' => $contractModel === ClinicContract::ANNUAL_SUBSCRIPTION
                    ? 0
                    : (float) $request->input('minimum_consultation_commission', 0),
                'annual_subscription_amount' => $contractModel === ClinicContract::ANNUAL_SUBSCRIPTION
                    ? $request->input('annual_subscription_amount')
                    : null,
                'annual_subscription_starts_at' => $contractModel === ClinicContract::ANNUAL_SUBSCRIPTION
                    ? $request->input('annual_subscription_starts_at')
                    : null,
                'annual_subscription_ends_at' => $contractModel === ClinicContract::ANNUAL_SUBSCRIPTION
                    ? $request->input('annual_subscription_ends_at')
                    : null,
                'rendezvous_badge_enabled' => (bool) $request->input('rendezvous_badge_enabled'),
                'payment_method' => $paymentMethod,
                'deal_revenue_type' => $request->input('deal_revenue_type') ?: null,
                'deal_revenue_amount' => (float) $request->input('deal_revenue_amount', 0),
            ]
        );
    }

}
