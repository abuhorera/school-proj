<?php

namespace Tests\Feature\Fees;

use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Phase 0: the fee module can be built from migrations alone.
 */
class FeeSetupTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    public function test_fee_pos_support_tables_are_created_by_migrations()
    {
        foreach (['cashier_shifts', 'fee_payment_splits', 'fee_receipt_deliveries'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
        }
    }

    public function test_get_sections_returns_only_sections_of_the_class()
    {
        $this->actingAsAdmin();
        [$class5, $a] = $this->makeClassWithSection('Class 5', 'A');
        Section::create(['class_id' => $class5->id, 'name' => 'B']);
        [$class6] = $this->makeClassWithSection('Class 6', 'C');

        $response = $this->getJson("/school/get-sections/{$class5->id}")->assertOk();

        $this->assertEqualsCanonicalizing(['A', 'B'], collect($response->json())->pluck('name')->all());

        $this->getJson("/school/get-sections/{$class6->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'C');
    }

    public function test_get_sections_for_unknown_class_is_empty()
    {
        $this->actingAsAdmin();

        $this->getJson('/school/get-sections/9999')->assertOk()->assertExactJson([]);
    }
}
