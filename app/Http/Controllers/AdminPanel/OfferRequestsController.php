<?php

namespace App\Http\Controllers\AdminPanel;

use App\Http\Controllers\Controller;
use App\Models\ClinicOfferRequest;

class OfferRequestsController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        abort_unless(in_array((int) $user->app_type, [1, 7, 11], true), 403);
        $requests = ClinicOfferRequest::where('clinic_id', $user->organizationClinicId())->latest('id')->paginate(20);
        return view('offers.requests', compact('requests'));
    }
}
