<?php

namespace App\Http\Controllers\AdminPanel;

use App\Http\Controllers\Controller;
use App\Models\ClinicOfferRequest;
use Illuminate\Http\Request;

class OfferRequestsController extends Controller
{
    public const STATUSES = ['pending', 'sent', 'failed'];

    public function index(Request $request)
    {
        $user = auth()->user();
        // Clinic admins (1, 7, 11) and reception (2); both see their clinic's requests.
        abort_unless(in_array((int) $user->app_type, [1, 7, 11, 2], true), 403);

        $clinicId = $user->organizationClinicId();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:'.implode(',', self::STATUSES)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $base = ClinicOfferRequest::where('clinic_id', $clinicId)
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(function ($q) use ($like) {
                    $q->where('patient_name', 'like', $like)
                        ->orWhere('patient_phone', 'like', $like)
                        ->orWhere('offer_title', 'like', $like);
                });
            })
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to));

        // Counts per status for the summary chips (respect search/date filters, not the status filter).
        $counts = (clone $base)
            ->selectRaw('whatsapp_status, COUNT(*) as aggregate')
            ->groupBy('whatsapp_status')
            ->pluck('aggregate', 'whatsapp_status');
        $statusCounts = collect(self::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)]);
        $totalCount = (int) $counts->sum();

        $requests = (clone $base)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('whatsapp_status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $hasFilters = collect($filters)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();

        return view('offers.requests', compact('requests', 'statusCounts', 'totalCount', 'filters', 'hasFilters'));
    }
}
