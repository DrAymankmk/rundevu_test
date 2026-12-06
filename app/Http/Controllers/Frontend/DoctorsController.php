<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Clinic;
use App\Models\ReservationRate;
use App\Models\Specialty;
use App\Services\Frontend\FrontendContentCache;
use App\Services\Seo\SeoResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DoctorsController extends Controller
{
    private const PER_PAGE = 16;

    public function __construct(private SeoResolver $seoResolver)
    {
    }

    public function index(Request $request)
    {
        return $this->renderIndex($request, null);
    }

    private function renderIndex(Request $request, ?Specialty $activeSpecialty)
    {
        $locale = app()->getLocale();
        $search = trim((string) $request->get('q', ''));
        $cityId = (int) $request->get('city_id', 0);
        $specialtyId = $activeSpecialty
            ? (int) $activeSpecialty->id
            : (int) $request->get('specialty_id', 0);
        if (! $activeSpecialty && $specialtyId > 0) {
            $activeSpecialty = Specialty::query()
                ->where('status', 1)
                ->whereNull('parent_id')
                ->find($specialtyId);
        }
        $clinicId = (int) $request->get('clinic_id', 0);

        $doctors = $this->filteredDoctorsQuery($search, $cityId, $specialtyId, $clinicId)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $doctors->getCollection()->transform(function (Clinic $doctor) {
            return $this->decorateDoctor($doctor);
        });

        $cities = City::query()
            ->where('status', 1)
            ->orderBy($locale === 'en' ? 'name_en' : 'name_ar')
            ->get();

        $specialties = FrontendContentCache::specialties();

        if ($activeSpecialty) {
            $activeSpecialty->loadMissing('seoMeta.translations');
            $activeSpecialty->setAttribute(
                'frontend_slug',
                Specialty::frontendSlugMap()[(int) $activeSpecialty->id] ?? $activeSpecialty->frontend_slug
            );
        }

        $clinics = Clinic::query()
            ->where('app_type', 1)
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name']);

        $specialtyName = $activeSpecialty ? $activeSpecialty->localizedName($locale) : '';
        $listTitle = $specialtyName !== ''
            ? __('doctors.specialty_doctors_title', ['specialty' => $specialtyName])
            : __('doctors.page_title');
        $listDescription = $specialtyName !== ''
            ? __('doctors.specialty_list_description', ['specialty' => $specialtyName])
            : __('doctors.frontend_list_description');
        $canonical = $activeSpecialty && filled($activeSpecialty->frontend_slug ?? null)
            ? frontend_route('frontend.doctors.show', $activeSpecialty->frontend_slug)
            : frontend_route('frontend.doctors');

        $specialtySeo = $this->specialtySeoContent($activeSpecialty, $locale);
        if ($specialtySeo['description'] !== '') {
            $listDescription = strip_tags($specialtySeo['description']);
        }

        if ($activeSpecialty) {
            $seo = $this->seoResolver->resolve($activeSpecialty, $locale, [
                'title' => $listTitle,
                'description' => $listDescription,
                'keywords' => $specialtySeo['keywords'],
                'canonical' => $canonical,
                'lcp_image' => $specialtySeo['image'] ?: frontend_breadcrumb_image('doctors'),
                'image' => $specialtySeo['image'] ?: null,
                'hreflang_overrides' => filled($activeSpecialty->frontend_slug ?? null)
                    ? [
                        'en' => frontend_route('frontend.doctors.show', $activeSpecialty->frontend_slug, true, 'en'),
                        'ar' => frontend_route('frontend.doctors.show', $activeSpecialty->frontend_slug, true, 'ar'),
                    ]
                    : [],
            ]);
        } else {
            $seo = $this->seoResolver->resolveForCmsSlug(
                'doctors',
                'frontend.doctors',
                $listTitle
            );
            $seo['description'] = $seo['description'] !== ''
                ? $seo['description']
                : $listDescription;
            $seo['og']['description'] = $seo['og']['description'] ?? $seo['description'];
            $seo['twitter']['description'] = $seo['twitter']['description'] ?? $seo['description'];
        }

        return view('frontend.pages.doctors.index', compact(
            'doctors',
            'cities',
            'specialties',
            'clinics',
            'search',
            'cityId',
            'specialtyId',
            'clinicId',
            'seo',
            'activeSpecialty',
            'specialtyName',
            'listTitle',
            'specialtySeo'
        ));
    }

    /**
     * Visible SEO copy for a specialty doctors page.
     *
     * @return array{title: string, description: string, module_description: string, keywords: string, image: ?string}
     */
    private function specialtySeoContent(?Specialty $specialty, string $locale): array
    {
        $empty = [
            'title' => '',
            'description' => '',
            'module_description' => '',
            'keywords' => '',
            'image' => null,
        ];

        $seo = $specialty?->seoMeta;
        if (! $seo || ! $seo->is_active) {
            return $empty;
        }

        $translations = $seo->relationLoaded('translations')
            ? $seo->translations
            : $seo->translations()->get();

        $pick = function (string $field) use ($translations, $locale): string {
            $preferred = [
                $translations->firstWhere('locale', $locale),
                $translations->firstWhere('locale', config('app.fallback_locale', 'en')),
            ];

            foreach (array_filter($preferred) as $row) {
                $value = trim((string) ($row->{$field} ?? ''));
                if ($value !== '') {
                    return $value;
                }
            }

            foreach ($translations as $row) {
                $value = trim((string) ($row->{$field} ?? ''));
                if ($value !== '') {
                    return $value;
                }
            }

            return '';
        };

        $image = $seo->getFirstMediaUrl('og_image') ?: null;

        return [
            'title' => $pick('meta_title') ?: $pick('og_title'),
            'description' => $pick('meta_description') ?: $pick('og_description'),
            'module_description' => $pick('module_description'),
            'keywords' => $pick('meta_keywords'),
            'image' => filled($image) ? $image : null,
        ];
    }

    public function show(string $doctor)
    {
        $specialty = Specialty::findByFrontendSlug($doctor);
        if ($specialty) {
            return $this->renderIndex(request(), $specialty);
        }

        $model = Clinic::findByLocalizedSlug($doctor);
        if (! $model && ctype_digit($doctor)) {
            $model = Clinic::query()->find((int) $doctor);
        }

        abort_unless($model, 404);

        return $this->renderDoctor($model);
    }

    private function renderDoctor(Clinic $doctor)
    {
        $locale = app()->getLocale();

        abort_unless((int) $doctor->app_type === 3 && (int) $doctor->status === 1, 404);

        $doctor->load([
            'owner.city',
            'city',
            'degree',
            'specialties.specialties',
            'sub_specialties.specialties',
            'seoMeta.translations',
        ]);

        abort_unless(
            $doctor->owner
            && (int) $doctor->owner->app_type === 1
            && (int) $doctor->owner->status === 1,
            404
        );

        $this->decorateDoctor($doctor);

        $info = $locale === 'ar' && filled($doctor->info_ar)
            ? $doctor->info_ar
            : ($doctor->info ?? '');

        $visitorRatings = ReservationRate::with('users')
            ->where('doctor_id', $doctor->id)
            ->whereNotNull('comment')
            ->where('comment', '!=', '')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $specialtyIds = $doctor->specialties->pluck('specialty_id')->filter()->unique()->values()->all();

        $relatedDoctors = collect();
        if ($specialtyIds !== []) {
            $relatedDoctors = Clinic::query()
                ->where('app_type', 3)
                ->where('status', 1)
                ->where('id', '!=', $doctor->id)
                ->whereHas('owner', function (Builder $q) {
                    $q->where('app_type', 1)->where('status', 1);
                })
                ->whereHas('specialties', function (Builder $q) use ($specialtyIds) {
                    $q->whereIn('specialty_id', $specialtyIds);
                })
                ->with(['owner', 'degree', 'specialties.specialties'])
                ->orderByDesc('id')
                ->limit(4)
                ->get()
                ->each(function (Clinic $related) {
                    $this->decorateDoctor($related);
                });
        }

        $seo = $this->seoResolver->resolve($doctor, $locale, [
            'title' => $doctor->name,
            'description' => \Illuminate\Support\Str::limit(strip_tags((string) $info), 160),
            'image' => $doctor->image,
            'canonical' => frontend_route('frontend.doctors.show', $doctor, true, $locale),
            'lcp_image' => frontend_breadcrumb_image('doctor_details'),
            'hreflang_overrides' => [
                'en' => frontend_route('frontend.doctors.show', $doctor, true, 'en'),
                'ar' => frontend_route('frontend.doctors.show', $doctor, true, 'ar'),
            ],
        ]);

        return view('frontend.pages.doctors.show', compact(
            'doctor',
            'info',
            'visitorRatings',
            'relatedDoctors',
            'seo'
        ));
    }

    private function filteredDoctorsQuery(string $search, int $cityId, int $specialtyId, int $clinicId): Builder
    {
        $query = Clinic::query()
            ->where('app_type', 3)
            ->where('status', 1)
            ->whereHas('owner', function (Builder $q) {
                $q->where('app_type', 1)->where('status', 1);
            })
            ->with(['owner.city', 'city', 'degree', 'specialties.specialties'])
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('info', 'like', "%{$search}%")
                    ->orWhere('info_ar', 'like', "%{$search}%")
                    ->orWhereHas('owner', function (Builder $ownerQuery) use ($search) {
                        $ownerQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($cityId > 0) {
            $query->where(function (Builder $q) use ($cityId) {
                $q->where('city_id', $cityId)
                    ->orWhereHas('owner', function (Builder $ownerQuery) use ($cityId) {
                        $ownerQuery->where('city_id', $cityId);
                    });
            });
        }

        if ($specialtyId > 0) {
            $specialtyIds = Specialty::query()
                ->where('status', 1)
                ->where(function (Builder $q) use ($specialtyId) {
                    $q->where('id', $specialtyId)
                        ->orWhere('parent_id', $specialtyId);
                })
                ->pluck('id')
                ->all();

            $query->whereHas('specialties', function (Builder $q) use ($specialtyIds) {
                $q->whereIn('specialty_id', $specialtyIds !== [] ? $specialtyIds : [0]);
            });
        }

        if ($clinicId > 0) {
            $query->where('parent_id', $clinicId);
        }

        return $query;
    }

    private function decorateDoctor(Clinic $doctor): Clinic
    {
        $doctor->rate = $this->doctorRate($doctor->id);
        $doctor->rates_count = ReservationRate::where('doctor_id', $doctor->id)
            ->whereNotNull('comment')
            ->where('comment', '!=', '')
            ->count();
        $doctor->specialty_names = $this->specialtyNames($doctor);
        $doctor->degree_name = $this->degreeName($doctor);

        return $doctor;
    }

    private function doctorRate(int $doctorId): string
    {
        $avg = ReservationRate::where('doctor_id', $doctorId)->avg('rate_value');

        return $avg !== null ? (string) round((float) $avg, 1) : '0';
    }

    private function specialtyNames(Clinic $doctor): string
    {
        $locale = app()->getLocale();

        return $doctor->specialties
            ->map(function ($row) use ($locale) {
                $specialty = $row->specialties;
                if (!$specialty) {
                    return null;
                }

                return $locale === 'en'
                    ? ($specialty->name_en ?: $specialty->name_ar)
                    : ($specialty->name_ar ?: $specialty->name_en);
            })
            ->filter()
            ->unique()
            ->implode(', ');
    }

    private function degreeName(Clinic $doctor): string
    {
        if (!$doctor->degree) {
            return '';
        }

        $locale = app()->getLocale();

        return $locale === 'en'
            ? ($doctor->degree->name_en ?: $doctor->degree->name_ar ?: '')
            : ($doctor->degree->name_ar ?: $doctor->degree->name_en ?: '');
    }
}
