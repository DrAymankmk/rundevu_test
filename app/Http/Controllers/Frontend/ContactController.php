<?php

namespace App\Http\Controllers\Frontend;

use App\Events\SystemNotifications\DemoRequested;
use App\Http\Controllers\Controller;
use App\Rules\NoLinksOrCode;
use Illuminate\Http\Request;
use App\Models\CmsPage;
use App\Models\ContactUs;
use App\Models\DemoRequest;
use App\Services\Seo\SeoResolver;

class ContactController extends Controller
{
    public function __construct(private SeoResolver $seoResolver)
    {
    }

	public function index()
    {
        $cmsPage = CmsPage::query()
            ->where('slug', 'contact')
            ->where('is_active', true)
            ->with(['seoMeta.translations', 'translations'])
            ->first();

        $cmsPageSections = collect();
        if ($cmsPage) {
            $cmsPageSections = $cmsPage->sections()
                ->active()
                ->ordered()
                ->with([
                    'translations',
                    'links' => static function ($q) {
                        $q->active()->ordered()->with('translations');
                    },
                    'items' => static function ($q) {
                        $q->active()->ordered()->with([
                            'translations',
                            'links' => static function ($lq) {
                                $lq->active()->ordered()->with('translations');
                            },
                        ]);
                    },
                ])
                ->get();
        }

        $seo = $this->seoResolver->resolveForCmsSlug('contact', 'frontend.contact', __('main.contact_us'));

        return view('frontend.pages.contact.index', compact('cmsPage', 'cmsPageSections', 'seo'));
    }

    public function bookDemo(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'clinic_name' => ['required', 'string', 'max:255', new NoLinksOrCode()],
            'name' => ['required', 'string', 'max:255', new NoLinksOrCode()],
            'email' => ['required', 'email', 'max:255', new NoLinksOrCode(true)],
            'phone' => ['required', 'string', 'max:50', new NoLinksOrCode()],
        ], [
            'clinic_name.required' => __('main.frontend_validation_required', ['field' => __('main.clinic_name')]),
            'name.required' => __('main.frontend_validation_required', ['field' => __('main.name')]),
            'email.required' => __('main.frontend_validation_required', ['field' => __('main.email')]),
            'email.email' => __('main.frontend_validation_email', ['field' => __('main.email')]),
            'phone.required' => __('main.frontend_validation_required', ['field' => __('main.phone_number')]),
        ]);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'bookDemo')->withInput();
        }

        $demoRequest = DemoRequest::create($validator->validated());

        event(new DemoRequested($demoRequest));

        return redirect()->back()->with('book_demo_submitted', __('main.book_demo_success'));
    }

    public function submitContact(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'number' => 'required|string|max:50',
            'message' => 'required|string|max:5000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'contactForm')->withInput();
        }

        ContactUs::create([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'phone' => $request->input('number'),
            'message' => $request->input('message'),
            'is_read' => false,
        ]);

        return redirect()->back()->with('contact_us_submitted', __('main.contact_us_submitted'));
    }
}