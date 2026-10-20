<?php

namespace Tests\Feature\Web;

use App\Models\LookupType;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookupTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_options_returns_the_active_rows_of_a_group_in_insertion_order(): void
    {
        LookupType::create(['type_group' => 'location', 'type_name' => 'Server Room']);
        LookupType::create(['type_group' => 'location', 'type_name' => 'IT Store Room']);
        LookupType::create(['type_group' => 'location', 'type_name' => 'Old Annex'])->deactivate();
        LookupType::create(['type_group' => 'department', 'type_name' => 'Finance']);

        $this->assertSame(['Server Room', 'IT Store Room'], LookupType::options('location')->pluck('type_name')->all());
    }

    public function test_an_active_name_cannot_be_duplicated_within_a_group(): void
    {
        LookupType::create(['type_group' => 'location', 'type_name' => 'Server Room']);

        $this->expectException(UniqueConstraintViolationException::class);

        LookupType::create(['type_group' => 'location', 'type_name' => 'Server Room']);
    }

    public function test_a_deactivated_name_can_be_reused(): void
    {
        LookupType::create(['type_group' => 'location', 'type_name' => 'Server Room'])->deactivate();
        LookupType::create(['type_group' => 'location', 'type_name' => 'Server Room']);

        $this->assertSame(2, LookupType::query()->where('type_name', 'Server Room')->count());
    }
}
