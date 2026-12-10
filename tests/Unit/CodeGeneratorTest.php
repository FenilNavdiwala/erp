<?php

namespace Tests\Unit;

use App\Services\CodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_increment_inside_one_transaction_and_continue_after_existing_codes(): void
    {
        $year = date('Y');
        $first = null;
        $second = null;

        DB::transaction(function () use (&$first, &$second) {
            $first = CodeGenerator::next('roles', 'name', 'ROLE');
            $second = CodeGenerator::next('roles', 'name', 'ROLE');
        });

        $this->assertSame("ROLE-{$year}-000001", $first);
        $this->assertSame("ROLE-{$year}-000002", $second);

        DB::table('roles')->insert([
            'name' => "ROLE-{$year}-000008",
            'display_name' => 'Existing',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('code_sequences')->where('sequence_key', "roles.name.ROLE.{$year}")->delete();

        $next = DB::transaction(fn () => CodeGenerator::next('roles', 'name', 'ROLE'));

        $this->assertSame("ROLE-{$year}-000009", $next);
    }
}
