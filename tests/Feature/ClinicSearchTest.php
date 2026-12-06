<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Support\ClinicSearch;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClinicSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'name_en', 'address', 'address_en', 'info', 'info_ar'] as $field) {
                $table->string($field)->nullable();
            }
            $table->integer('parent_id')->nullable();
            $table->integer('app_type')->default(1);
            $table->integer('status')->default(1);
        });
        Schema::create('specialties', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->integer('status')->default(1);
            $table->softDeletes();
        });
        Schema::create('clinic_specialists', function (Blueprint $table) {
            $table->id();
            $table->integer('clinic_id');
            $table->integer('specialty_id');
            $table->integer('type')->default(1);
        });
        DB::table('clinics')->insert([
            ['id' => 1, 'name' => 'مركز النور', 'app_type' => 1, 'parent_id' => null, 'status' => 1],
            ['id' => 2, 'name' => 'مركز السلام', 'app_type' => 1, 'parent_id' => null, 'status' => 1],
            ['id' => 3, 'name' => 'طبيب', 'app_type' => 3, 'parent_id' => 2, 'status' => 1],
            ['id' => 4, 'name' => 'مركز آخر', 'app_type' => 1, 'parent_id' => null, 'status' => 1],
        ]);
        DB::table('specialties')->insert(['id' => 1, 'name_ar' => 'طب الأَسْنان', 'name_en' => 'Dentistry']);
        DB::table('clinic_specialists')->insert([
            ['clinic_id' => 1, 'specialty_id' => 1],
            ['clinic_id' => 3, 'specialty_id' => 1],
        ]);
    }

    public function test_spelling_variants_find_centers_by_their_own_and_doctor_specialties(): void
    {
        foreach (['اسنان', 'أسنان', 'إسنان', 'آسنان', 'أَسْنان', 'Dentistry'] as $search) {
            $this->assertSame([1, 2], $this->results($search), $search);
        }
        $this->assertSame([1], $this->results('اسنان النور'));
        $this->assertSame([], $this->results('جلدية'));
        $this->assertSame([], $this->results('%'));
        DB::table('clinics')->where('id', 3)->update(['status' => 0]);
        $this->assertSame([1], $this->results('اسنان'));
    }

    public function test_api_doctor_search_normalizes_hamza_and_matches_specialties(): void
    {
        $controller = (new \ReflectionClass(\App\Http\Controllers\API\User\Clinics\ClinicsController::class))
            ->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($controller, 'doctorBaseQuery');
        $method->setAccessible(true);
        foreach (['اسنان', 'أسنان', 'أَسْنان'] as $search) {
            $request = \Illuminate\Http\Request::create('/api/user/clinics', 'GET', ['q' => $search]);
            $query = $method->invoke($controller, $request);
            $this->assertSame([3], $query->select('clinics.id')->pluck('clinics.id')->all());
        }
    }

    public function test_api_does_not_replace_empty_search_results_with_random_doctors(): void
    {
        Schema::create('doctor_degrees', function (Blueprint $table) {
            $table->id();
        });
        // These columns are selected by the API doctor query.
        Schema::table('clinics', function (Blueprint $table) {
            foreach (['image', 'phone', 'consultation_price', 'degree_id', 'created_at'] as $field) {
                $table->string($field)->nullable();
            }
        });
        $controller = (new \ReflectionClass(\App\Http\Controllers\API\User\Clinics\ClinicsController::class))
            ->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($controller, 'doctorsList');
        $method->setAccessible(true);
        $request = \Illuminate\Http\Request::create('/api/user/clinics', 'GET', ['q' => 'UnmatchedSpecialty']);
        $base = new \ReflectionMethod($controller, 'doctorBaseQuery');
        $base->setAccessible(true);
        $query = $base->invoke($controller, $request);
        $this->assertSame([], $query->select('clinics.id')->pluck('clinics.id')->all(), $query->toSql());
        $this->assertCount(0, $method->invoke($controller, $request, 'latest'));
    }

    private function results(string $search): array
    {
        $query = Clinic::query()->where('app_type', 1)->where('status', 1);
        ClinicSearch::apply($query, $search, true);

        return $query->orderBy('id')->pluck('id')->all();
    }
}
