<?php

namespace App\Http\Controllers\AdminPanel\Reception;

use App\Events\UserNotificationEvent;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Clinic;
use App\Models\ClinicContract;
use App\Models\ClinicSpecialist;
use App\Models\Country;
use App\Models\Notifications;
use App\Models\Reservations;
use App\Models\Specialty;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AppointmentsController extends Controller
{
    // appointments
    public function appointments(Request $request, $patient_id = null)
    {
        $data['receptions'] = Clinic::where('parent_id', auth()->user()->parent_id)
            ->where('app_type', 2)
            ->pluck('id');

        $data['doctors'] = Clinic::where('parent_id', auth()->user()->parent_id)
            ->where('app_type', 3)
            ->get();

        $doctorIds = $data['doctors']->pluck('id');

        $data['patients'] = User::orderByDesc('id')->get();

        $query = Reservations::with(['doctor.specialties.specialties', 'user', 'reservation_status', 'invoice'])
            ->where(function ($q) use ($doctorIds, $data) {
                $q->whereIn('doctor_id', $doctorIds)
                    ->orWhereIn('reception_id', $data['receptions']);
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('phone', 'LIKE', "%{$search}%")
                    ->orWhere('name', 'LIKE', "%{$search}%");
            });
        }

        if ($patient_id) {
            $query->where('user_id', $patient_id);
        }

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        if ($request->filled('patient_id')) {
            $query->where('user_id', $request->patient_id);
        }

        $dateFrom = $this->normalizeFilterDate($request->date_from);
        $dateTo = $this->normalizeFilterDate($request->date_to);

        if ($dateFrom && $dateTo) {
            if ($dateFrom > $dateTo) {
                [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
            }

            $query->whereBetween('date', [$dateFrom, $dateTo]);
        } elseif ($dateFrom) {
            $query->whereDate('date', '>=', $dateFrom);
        } elseif ($dateTo) {
            $query->whereDate('date', '<=', $dateTo);
        } else {
            if (!$patient_id && !$request->anyFilled(['patient_id', 'doctor_id', 'search'])) {
                $query->whereDate('date', now()->toDateString());
            }
        }

        $data['specialists'] = Specialty::where('status', 1)
            ->select('id', 'name_' . $this->lang() . ' as name')
            ->get();

        $data['reservations'] = $query->latest()->get();
        $data['patient_id'] = $patient_id ?? null;

        return view('reception.appointments', compact('data'));
    }

    private function normalizeFilterDate($date): ?string
    {
        if (!$date) {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, trim($date))->format('Y-m-d');
            } catch (\Throwable $exception) {
                //
            }
        }

        try {
            return Carbon::parse($date)->format('Y-m-d');
        } catch (\Throwable $exception) {
            return null;
        }
    }

    function cancel_reservation($id)
    {
        $cancel_reservation = Reservations::where('id', $id)->first();
        $cancel_reservation->reception_id = auth()->user()->id;
        $cancel_reservation->status_id = 4;
        $cancel_reservation->save();
        $this->notifyReservationUser($cancel_reservation, 'rejected');
        $message = trans('admin.cancel_reservation');
        return response()->json($message);
    }

    // waitingList_reservation

    function waitingList_reservation($id)
    {
        $waiting_list_reservation = Reservations::where('id', $id)->first();
        $check_last_waiting_list_reservation = Reservations::where('doctor_id', $waiting_list_reservation->doctor_id)
            ->whereDate('date',date('Y-m-d'))->where('id','!=',$id)->orderBy('waiting_list', 'desc')->first();
        $waiting_list_reservation->reception_id = auth()->user()->id;
        $waiting_list_reservation->waiting_list = $check_last_waiting_list_reservation ? $check_last_waiting_list_reservation->waiting_list + 1 : 1;
        $waiting_list_reservation->status_id = 1;
        $waiting_list_reservation->save();
        $this->notifyReservationUser($waiting_list_reservation, 'waiting');
        $message = trans('admin.confirm_waitingList_reservation');
        return response()->json($message);
    }


    function add_appointment()
    {
        $clinic_id = auth()->user()->parent_id;
        $data['doctors'] = Clinic::where('parent_id', auth()->user()->parent_id)->where('app_type', 3)->get();
        $data['patients'] = User::orderBy('id', 'desc')->get();
        $data['specializations'] = ClinicSpecialist::with('specialties')->where('clinic_id', $clinic_id)->where('type', 1)->where('status', 1)->get();
        $data['cities'] = City::where('status', 1)->select('id', 'name_' . $this->lang() . ' as name')->get();
        $data['nationality'] = Country::where('status', 1)->select('id', 'name_' . $this->lang() . ' as name')->get();
        return view('reception.add_appointment', compact('data'));
    }

    public function getDoctorsFromSpecialists(Request $request)
    {
        $getDoctor_ids = ClinicSpecialist::where('specialty_id', $request->specialist_id)->where('type',1)->pluck('clinic_id');
        $getdoctors = Clinic::whereIn('id',$getDoctor_ids)->where(['parent_id'=>auth()->user()->parent_id,'app_type'=>3,'status'=>1])->get();
        return response()->json([
            'doctors_count' => count($getdoctors),
            'data' => $getdoctors,
        ]);
    }
    // getQrCodeUser
    function getQrCodeUser (Request $request)
    {
        $patient = User::with('company')->where('id',$request->patient_id)->first();
        if ($patient->expired_date <= date('Y-m-d')) {
           $status = 'invalid';
        } else {
            $status = 'valid';
        }
        return response()->json([
            'status' => $status,
            'patient' => $patient,
        ]);
    }

    // add_appointment
    function create_appointment(Request $request)
    {
        $appointmentTime = trim($request->appointment_time);

        $patient = User::where('id', $request->patient_id)
            ->select('id', 'parent_id')
            ->first();


        $exists = Reservations::blocksAppointmentSlot(
            $request->doctor_id,
            $request->date,
            $appointmentTime,
            auth()->user()->parent_id
        )
            ->exists();

        if ($exists) {

            session()->flash('error', 'هذا الموعد محجوز بالفعل لهذا الطبيب');
            return redirect()->back();
        }
        $data = $request->all();
        $patient = User::where('id', $request->patient_id)->select('id', 'parent_id')->first();
        $data['booking_number'] = rand(111111111, 999999999);
        $data['clinic_id'] = auth()->user()->parent_id;
        $data['reception_id'] = auth()->user()->id;
        $data['doctor_id'] = $request->doctor_id;
        $data['user_id'] = $request->patient_id;
        $data['parent_id'] = $patient->parent_id ?? $patient->id;
        $data['appointment'] = $appointmentTime;
        $data['status_id'] = 1;
        $data['booking_flow'] = 'instant';

        $clinic = Clinic::with('contract')->find(auth()->user()->parent_id);
        $contract = $clinic && $clinic->contract
            ? $clinic->contract
            : new ClinicContract(ClinicContract::defaultAttributes());
        $price = (float) ($request->price ?? 0);
        $isCommissionContract = in_array($contract->contract_model, [ClinicContract::ONLINE_PAYMENT_COMMISSION, ClinicContract::CASH_COMMISSION], true);
        $percentageCommission = round($price * ((float) $contract->commission_rate / 100), 2);
        $commissionAmount = $isCommissionContract
            ? max($percentageCommission, (float) $contract->minimum_consultation_commission)
            : 0;

        $data['payment_method'] = $contract->payment_method ?? ClinicContract::PAYMENT_CASH;
        $data['payment_status'] = 1;
        $data['platform_commission_rate'] = (float) $contract->commission_rate;
        $data['platform_commission_amount'] = $commissionAmount;
        $data['clinic_net_amount'] = max($price - $commissionAmount, 0);
        $data['settlement_direction'] = $this->settlementDirection($contract->contract_model);
        $data['financial_cycle_date'] = now()->startOfMonth()->toDateString();
        $create_reservation = Reservations::create($data);
        if ($create_reservation) {
            User::where('id', $request->patient_id)->update([
                'nationality_id' => $request->filled('nationality_id') ? $request->nationality_id : null,
                'city_id' => $request->filled('city_id') ? $request->city_id : null,
                'region_id' => $request->filled('region_id') ? $request->region_id : null,
            ]);

            Reservations::generate_qrCode($create_reservation->booking_number);
            session()->flash('success', __(trans('admin.success_reservation')));
            return redirect()->back();
        } else {
            return redirect()->back();
        }
    }

    private function settlementDirection($contractModel)
    {
        if ($contractModel === ClinicContract::ONLINE_PAYMENT_COMMISSION) {
            return 'platform_pays_clinic';
        }

        if ($contractModel === ClinicContract::CASH_COMMISSION) {
            return 'clinic_pays_platform';
        }

        return 'annual_subscription_only';
    }




    public function completeReservation($id)
    {
        try {
            $reservation = Reservations::findOrFail($id);

            // الحالات المسموح بإنهائها: 1=مؤكد, 2=في الانتظار, 3=قيد التنفيذ
            $allowedStatuses = [1];

//            if (!in_array($reservation->status_id, $allowedStatuses)) {
//                return response()->json([
//                    'message' => trans('messages.reservation.cannot_complete')
//                ], 400);
//            }

            // تحديث حالة الحجز إلى "منتهي" (افترض أن 4=منتهي)
            $reservation->update([
                'status_id' => 6,
            ]);

            if ($reservation->user) {
                app(\App\Services\LoyaltyPointsService::class)->award($reservation->user, 'completed_visit', [
                    'clinic_id' => $reservation->clinic_id,
                    'reservation_id' => $reservation->id,
                    'source_type' => Reservations::class,
                    'source_id' => $reservation->id,
                ]);
            }

            $notification = Notifications::create([
                'clinic_id' => $reservation->clinic_id,
                'user_id' => $this->reservationNotificationUserId($reservation),
                'receiver_id' => $this->reservationNotificationUserId($reservation),
                'type' => Notifications::TYPE_RESERVATION_RATING,
                'reservation_id' => $reservation->id,
                'app_type' => 1,
                'title_ar' => 'قيّم حجزك',
                'title_en' => 'Rate your booking',
                'message_ar' => 'تم إنهاء الحجز رقم ' . $reservation->booking_number . '. يمكنك تقييم التجربة الآن.',
                'message_en' => 'Booking #' . $reservation->booking_number . ' is completed. You can rate it now.',
            ]);

            broadcast(new UserNotificationEvent($notification))->toOthers();

            return response()->json([
                'message' => trans('messages.reservation.completed_success')
            ]);

        } catch (\Exception $e) {
            \Log::error('Error completing reservation: ' . $e->getMessage());
            return response()->json([
                'message' => trans('messages.something_went_wrong')
            ], 500);
        }
    }

    private function notifyReservationUser(Reservations $reservation, $status)
    {
        $reservation->loadMissing('user');

        if ($status === 'waiting') {
            $titleAr = 'تمت إضافتك لقائمة الانتظار';
            $titleEn = 'Added to waiting list';
            $messageAr = 'تمت إضافة الحجز رقم ' . $reservation->booking_number . ' إلى قائمة الانتظار، دورك رقم ' . $reservation->waiting_list;
            $messageEn = 'Booking #' . $reservation->booking_number . ' has been added to the waiting list. Your turn is #' . $reservation->waiting_list . '.';
        } else {
            $isApproved = $status === 'approved';
            $titleAr = $isApproved ? 'تم تأكيد الحجز' : 'تم إلغاء الحجز';
            $titleEn = $isApproved ? 'Booking approved' : 'Booking cancelled';
            $messageAr = ($isApproved ? 'تم تأكيد' : 'تم إلغاء') . ' الحجز رقم ' . $reservation->booking_number;
            $messageEn = 'Booking #' . $reservation->booking_number . ' has been ' . ($isApproved ? 'approved.' : 'cancelled.');
        }

        $notification = Notifications::create([
            'clinic_id' => $reservation->clinic_id,
            'user_id' => $this->reservationNotificationUserId($reservation),
            'receiver_id' => $this->reservationNotificationUserId($reservation),
            'type' => 1,
            'app_type' => 1,
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'message_ar' => $messageAr,
            'message_en' => $messageEn,
        ]);

        broadcast(new UserNotificationEvent($notification))->toOthers();

        if ($reservation->user && $reservation->user->email) {
            try {
                Mail::raw($messageEn, function ($mail) use ($reservation, $titleEn) {
                    $mail->to($reservation->user->email)->subject($titleEn);
                });
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }

    private function reservationNotificationUserId(Reservations $reservation)
    {
        return $reservation->parent_id ?: $reservation->user_id;
    }
}
