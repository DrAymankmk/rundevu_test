<?php
// Runs the actual HTTP kernel and configured database; all data changes roll back.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create('http://localhost'));
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
config(['session.driver' => 'array', 'cache.default' => 'array']);
Illuminate\Support\Facades\Http::fake(['api.ultramsg.com/*' => Illuminate\Support\Facades\Http::response(['sent' => 'true'], 200)]);
config(['ultramsg.instance_id' => 'verification', 'ultramsg.token' => 'verification']);
$db = Illuminate\Support\Facades\DB::connection();
$db->beginTransaction();
try {
    $patient = App\Models\User::firstOrFail();
    $offer = App\Models\ClinicOffer::where('status', 1)
        ->where(function ($q) { $q->whereNull('start_date')->orWhereDate('start_date', '<=', today()); })
        ->where(function ($q) { $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()); })
        ->whereHas('clinic', function ($q) { $q->where('app_type', 7); })->first();
    if (!$offer) {
        $clinic = App\Models\Clinic::firstOrFail();
        $db->table('clinics')->where('id', $clinic->id)->update(['app_type' => 7]);
        $clinic->refresh();
        $offer = App\Models\ClinicOffer::create([
            'clinic_id' => $clinic->id, 'specialty_id' => App\Models\Specialty::firstOrFail()->id,
            'title_ar' => 'API verification offer', 'title_en' => 'API verification offer',
            'discount' => 10, 'status' => 1, 'start_date' => today(), 'end_date' => today()->addDay(),
        ]);
    }
    $token = bin2hex(random_bytes(24));
    $db->table('users')->where('id', $patient->id)->update(['jwt_token' => $token]);
    $request = Illuminate\Http\Request::create('/api/user/offers/'.$offer->id.'/request', 'POST', [], [], [],
        ['HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token]);
    $response = $kernel->handle($request);
    $json = json_decode($response->getContent(), true);
    if ($response->getStatusCode() !== 201) {
        throw new RuntimeException('API returned '.$response->getStatusCode());
    }
    $record = App\Models\ClinicOfferRequest::findOrFail($json['data']['id']);
    if ($record->user_id != $patient->id || $record->clinic_id != $offer->clinic_id || $record->whatsapp_status !== 'sent') {
        throw new RuntimeException('Saved request does not match API input');
    }
    Illuminate\Support\Facades\Http::assertSentCount(1);
    echo "API HTTP 201; database record verified; WhatsApp mocked successfully.\n";
    Illuminate\Support\Facades\Auth::guard('web')->setUser($offer->clinic);
    $admin = $kernel->handle(Illuminate\Http\Request::create('/admin/offer-requests', 'GET'));
    if ($admin->getStatusCode() !== 200 || strpos($admin->getContent(), e($record->patient_name)) === false
        || strpos($admin->getContent(), e($record->offer_title)) === false) {
        throw new RuntimeException('Admin page verification failed: HTTP '.$admin->getStatusCode());
    }
    echo "Admin HTTP 200; patient and offer found in rendered HTML.\n";
    $other = App\Models\Clinic::where('id', '!=', $offer->clinic_id)->firstOrFail();
    $other->app_type = 7;
    Illuminate\Support\Facades\Auth::guard('web')->setUser($other);
    $view = (new App\Http\Controllers\AdminPanel\OfferRequestsController())->index();
    if ($view->getData()['requests']->getCollection()->contains('id', $record->id)) {
        throw new RuntimeException('Request leaked to another clinic');
    }
    echo "Other clinic cannot see this request.\n";
} finally {
    $db->rollBack();
    echo "Verification data rolled back; existing user token restored.\n";
}
