<?php

namespace App\Http\Controllers\AdminPanel;

use App\Http\Controllers\Controller;
use App\Models\Notifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Semantic notification categories used by the filters UI.
     */
    private const TYPE_FILTERS = [
        'message' => [
            'titles' => ['New message', 'رسالة جديدة'],
            'title_like' => ['New message', 'رسالة جديدة'],
        ],
        'booking_confirmed' => [
            'titles' => ['New confirmed booking', 'حجز مؤكد جديد'],
        ],
        'booking_pending' => [
            'titles' => [
                'New booking needs confirmation',
                'Booking needs confirmation',
                'حجز جديد يحتاج تأكيد',
                'حجز يحتاج تأكيد',
            ],
            'title_like' => ['needs confirmation', 'يحتاج تأكيد'],
        ],
        'booking_unscheduled' => [
            'titles' => ['New unscheduled booking request', 'طلب حجز معلق'],
        ],
        'complaint' => [
            'titles' => ['New complaint', 'شكوى جديدة'],
        ],
        'general' => [
            'db_type' => 0,
        ],
    ];

    public function index(Request $request)
    {
        $account = Auth::user();
        $lang = $this->lang();

        $query = Notifications::query()
            ->where(function ($query) use ($account) {
                $query->where(function ($query) use ($account) {
                    $query->where('clinic_id', $account->id)
                        ->where('type', '<>', 1);
                })
                    ->orWhere(function ($query) use ($account) {
                        $query->where('receiver_id', $account->id)
                            ->where('app_type', $account->app_type)
                            ->where('type', '<>', 1);
                    })
                    ->orWhere(function ($query) {
                        $query->where('type', 0)
                            ->whereNull('clinic_id');
                    });
            })
            ->orderByDesc('id')
            ->select(
                'id',
                'type',
                'title_' . $lang . ' as title',
                'message_' . $lang . ' as message',
                'title_en',
                'title_ar',
                'flag',
                'url',
                'coupon_status',
                'image',
                'created_at'
            );

        $title = trim((string) $request->get('title', ''));
        if ($title !== '') {
            $query->where(function ($q) use ($title) {
                $q->where('title_en', 'like', '%' . $title . '%')
                    ->orWhere('title_ar', 'like', '%' . $title . '%')
                    ->orWhere('message_en', 'like', '%' . $title . '%')
                    ->orWhere('message_ar', 'like', '%' . $title . '%');
            });
        }

        $typeFilter = trim((string) $request->get('type', ''));
        if ($typeFilter !== '' && isset(self::TYPE_FILTERS[$typeFilter])) {
            $this->applyTypeFilter($query, $typeFilter);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $notifications = $query->paginate(20)->appends($request->query());
        $notificationTypes = $this->notificationTypeOptions();

        // Only the account's own notifications can be deleted (never shared broadcasts).
        $deletableIds = Auth::user()->can('notifications.delete')
            ? $this->ownNotifications($account)
                ->whereIn('id', $notifications->pluck('id'))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        return view('doctors.notifications.index', compact('notifications', 'notificationTypes', 'deletableIds'));
    }

    public function delete_notification($id)
    {
        $account = Auth::user();

        $notification = $this->ownNotifications($account)->whereKey($id)->firstOrFail();
        $notification->delete();

        return redirect()->back()->with('success', __('admin.notification_deleted'));
    }

    /**
     * Notifications that belong to this account alone: sent to its clinic or to it directly.
     * Shared broadcasts (type 0 with no clinic) are excluded, so deleting can't remove them for everyone.
     */
    private function ownNotifications($account)
    {
        return Notifications::query()->where(function ($query) use ($account) {
            $query->where(function ($q) use ($account) {
                $q->where('clinic_id', $account->id)->where('type', '<>', 1);
            })->orWhere(function ($q) use ($account) {
                $q->where('receiver_id', $account->id)
                    ->where('app_type', $account->app_type)
                    ->where('type', '<>', 1);
            });
        });
    }

    private function applyTypeFilter($query, string $typeFilter): void
    {
        $config = self::TYPE_FILTERS[$typeFilter];

        if (array_key_exists('db_type', $config)) {
            $query->where('type', $config['db_type']);
            return;
        }

        $query->where(function ($q) use ($config) {
            foreach ($config['titles'] ?? [] as $exact) {
                $q->orWhere('title_en', $exact)
                    ->orWhere('title_ar', $exact);
            }

            foreach ($config['title_like'] ?? [] as $like) {
                $q->orWhere('title_en', 'like', '%' . $like . '%')
                    ->orWhere('title_ar', 'like', '%' . $like . '%');
            }
        });
    }

    private function notificationTypeOptions(): array
    {
        return [
            '' => trans('admin.notification_type_all'),
            'message' => trans('admin.notification_type_message'),
            'booking_confirmed' => trans('admin.notification_type_booking_confirmed'),
            'booking_pending' => trans('admin.notification_type_booking_pending'),
            'booking_unscheduled' => trans('admin.notification_type_booking_unscheduled'),
            'complaint' => trans('admin.notification_type_complaint'),
            'general' => trans('admin.notification_type_general'),
        ];
    }
}
