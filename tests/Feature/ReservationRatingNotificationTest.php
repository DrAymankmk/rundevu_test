<?php

namespace Tests\Feature;

use App\Events\UserNotificationEvent;
use App\Http\Resources\NotificationsResource;
use App\Models\Notifications;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReservationRatingNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->integer('type');
            $table->integer('user_id')->nullable();
            $table->integer('receiver_id')->nullable();
        });
        require_once database_path('migrations/2026_10_16_000001_add_reservation_id_to_notifications_table.php');
        (new \AddReservationIdToNotificationsTable())->up();

        Schema::create('reservation_rates', function (Blueprint $table) {
            $table->id();
            $table->integer('reservation_id');
            $table->integer('user_id');
        });
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_notification_reports_current_rating_for_its_reservation_and_patient(): void
    {
        DB::table('notifications')->insert([
            'id' => 1, 'type' => 3, 'user_id' => 10, 'receiver_id' => 10, 'reservation_id' => 50,
        ]);
        DB::table('reservation_rates')->insert([
            ['reservation_id' => 51, 'user_id' => 10],
            ['reservation_id' => 50, 'user_id' => 11],
        ]);

        $data = $this->notificationData();
        $this->assertSame(3, $data['type']);
        $this->assertSame(50, $data['reservation_id']);
        $this->assertFalse($data['is_rated']);

        DB::table('reservation_rates')->insert(['reservation_id' => 50, 'user_id' => 10]);
        $this->assertTrue($this->notificationData()['is_rated']);

        $broadcast = (new UserNotificationEvent(Notifications::find(1)))->broadcastWith()['data'];
        $this->assertSame(50, $broadcast['reservation_id']);
        $this->assertTrue($broadcast['is_rated']);
    }

    public function test_legacy_notification_without_reservation_and_receiver_fallback(): void
    {
        $notification = new Notifications(['type' => 3, 'receiver_id' => 10]);
        $this->assertFalse($notification->is_rated);

        $notification->reservation_id = 50;
        DB::table('reservation_rates')->insert(['reservation_id' => 50, 'user_id' => 10]);
        $this->assertTrue($notification->is_rated);

        $notification->type = 1;
        $this->assertFalse($notification->is_rated);
    }

    private function notificationData(): array
    {
        $notification = Notifications::with('reservationRatings:id,reservation_id,user_id')->findOrFail(1);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $data = (new NotificationsResource($notification))->toArray(Request::create('/'));
        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();

        return $data;
    }
}
