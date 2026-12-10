<?php

namespace Tests\Feature;

use App\Models\Cabinet;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class CabinetScopeFailClosedTest extends TestCase
{
    use RefreshDatabase;

    public function test_queries_fail_closed_and_return_empty_when_no_cabinet_determined(): void
    {
        $cabinet = Cabinet::factory()->create();
        Patient::create([
            'cabinet_id' => $cabinet->id,
            'first_name' => 'Sara',
            'last_name' => 'El Mansouri',
        ]);

        // Unauthenticated, no current_cabinet set
        $this->assertFalse(auth()->check());
        $this->assertFalse(app()->bound('current_cabinet'));

        $this->assertEquals(0, Patient::count());
        $this->assertEmpty(Patient::all());
    }

    public function test_creating_tenant_model_without_cabinet_id_throws_exception_when_no_active_cabinet(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Fail-closed');

        Patient::create([
            'first_name' => 'Orphelin',
            'last_name' => 'SansCabinet',
        ]);
    }

    public function test_cabinet_run_as_allows_scoped_execution(): void
    {
        $cabinetA = Cabinet::factory()->create();
        $cabinetB = Cabinet::factory()->create();

        $patientA = Patient::create([
            'cabinet_id' => $cabinetA->id,
            'first_name' => 'PatientA',
            'last_name' => 'Test',
        ]);

        $patientB = Patient::create([
            'cabinet_id' => $cabinetB->id,
            'first_name' => 'PatientB',
            'last_name' => 'Test',
        ]);

        // When inside runAs for Cabinet A
        $resultA = Cabinet::runAs($cabinetA, function () use ($patientA, $patientB) {
            $patients = Patient::all();
            $this->assertEquals(1, $patients->count());
            $this->assertTrue($patients->contains($patientA));
            $this->assertFalse($patients->contains($patientB));
            return $patients->count();
        });

        $this->assertEquals(1, $resultA);

        // After runAs, fail-closed is restored
        $this->assertEquals(0, Patient::count());
    }

    public function test_without_global_scopes_bypasses_fail_closed_when_explicitly_needed(): void
    {
        $cabinet = Cabinet::factory()->create();
        Patient::create([
            'cabinet_id' => $cabinet->id,
            'first_name' => 'Sara',
            'last_name' => 'El Mansouri',
        ]);

        $this->assertEquals(1, Patient::withoutGlobalScopes()->count());
    }
}
