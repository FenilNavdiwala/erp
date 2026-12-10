<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JobCard;
use App\Models\Motor;
use App\Models\Role;
use App\Models\User;
use App\Services\RewindingAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RewindingSpecificationsModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_restricts_module_to_superadmin_and_explicitly_permitted_admins(): void
    {
        $superAdminRole = Role::firstOrCreate(['name' => 'superadmin'], ['display_name' => 'Super Administrator']);
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $techRole = Role::firstOrCreate(['name' => 'technician'], ['display_name' => 'Technician']);

        $superAdmin = User::factory()->create(['role_id' => $superAdminRole->id, 'is_active' => true]);
        $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);
        $tech = User::factory()->create(['role_id' => $techRole->id, 'is_active' => true]);

        // Super Admin sees sidebar link and can access
        $this->actingAs($superAdmin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('rewinding-specs.index'), false);

        $this->actingAs($superAdmin)
            ->get('/rewinding-specifications')
            ->assertOk();

        // Technician cannot see sidebar link or access routes
        $this->actingAs($tech)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee(route('rewinding-specs.index'), false);

        $this->actingAs($tech)->get('/rewinding-specifications')->assertForbidden();
        $this->actingAs($tech)->getJson('/api/rewinding-specifications')->assertForbidden();
        $this->actingAs($tech)->get('/rewinding-specifications/export/excel')->assertForbidden();
        $this->actingAs($tech)->get('/rewinding-specifications/export/pdf')->assertForbidden();

        // Admin without explicit permission cannot see sidebar link or access routes
        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee(route('rewinding-specs.index'), false);

        $this->actingAs($admin)->get('/rewinding-specifications')->assertForbidden();
        $this->actingAs($admin)->getJson('/api/rewinding-specifications')->assertForbidden();

        // Admin cannot grant permission to themselves
        $this->actingAs($admin)
            ->patchJson("/api/users/{$admin->id}/rewinding-permission", ['granted' => true])
            ->assertForbidden();

        // Super Admin grants permission to Admin
        $this->actingAs($superAdmin)
            ->patchJson("/api/users/{$admin->id}/rewinding-permission", ['granted' => true])
            ->assertOk();

        $admin = $admin->fresh();
        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('rewinding-specs.index'), false);

        $this->actingAs($admin)->get('/rewinding-specifications')->assertOk();

        // Super Admin revokes permission from Admin
        $this->actingAs($superAdmin)
            ->patchJson("/api/users/{$admin->id}/rewinding-permission", ['granted' => false])
            ->assertOk();

        $this->actingAs($admin->fresh())->get('/rewinding-specifications')->assertForbidden();
    }

    public function test_password_protection_filters_and_excel_pdf_exports(): void
    {
        $superAdminRole = Role::firstOrCreate(['name' => 'superadmin'], ['display_name' => 'Super Administrator']);
        $superAdmin = User::factory()->create(['role_id' => $superAdminRole->id, 'is_active' => true]);

        $custA = Customer::create(['name' => 'Alpha Industries', 'vendor_code' => 'VND-ALPHA']);
        $custB = Customer::create(['name' => 'Beta Motors', 'vendor_code' => 'VND-BETA']);

        $motorA = Motor::create([
            'motor_id' => 'MTR-RW-1',
            'barcode' => 'BC-RW-1',
            'customer_id' => $custA->id,
            'vendor_code' => 'VND-ALPHA',
            'motor_serial_no' => 'SN-ALPHA-99',
            'make' => 'Siemens',
            'frame_size' => '225S',
            'rating_hp' => 50,
            'rating_kw' => 37,
            'rpm' => 1440,
            'job_type' => 'rewinding',
            'complaint' => 'Burnt',
            'status' => 'RECEIVED',
        ]);

        $motorB = Motor::create([
            'motor_id' => 'MTR-RW-2',
            'barcode' => 'BC-RW-2',
            'customer_id' => $custB->id,
            'vendor_code' => 'VND-BETA',
            'motor_serial_no' => 'SN-BETA-11',
            'make' => 'ABB',
            'frame_size' => '132M',
            'rating_hp' => 10,
            'rating_kw' => 7.5,
            'rpm' => 960,
            'job_type' => 'rewinding',
            'complaint' => 'Short',
            'status' => 'RECEIVED',
        ]);

        JobCard::create([
            'job_id' => 'JOB-RW-100',
            'motor_id' => $motorA->id,
            'motor_type' => 'ht_motor',
            'rewinding_required' => true,
            'winding_details' => 'SWG 19 Delta HT Coil',
            'rewinding_data' => [
                'rewind_gauge_size' => 'SWG 19',
                'rewind_connection' => 'Delta',
                'rewind_total_coil_wt' => '18 kg',
            ],
            'status' => 'in_progress',
        ]);

        JobCard::create([
            'job_id' => 'JOB-RW-200',
            'motor_id' => $motorB->id,
            'motor_type' => 'squirrel_cage',
            'rewinding_required' => false,
            'winding_details' => 'SWG 22 Star',
            'rewinding_data' => [
                'rewind_gauge_size' => 'SWG 22',
                'rewind_connection' => 'Star',
            ],
            'status' => 'open',
        ]);

        $this->actingAs($superAdmin);

        // Locked before password verification
        $this->get('/rewinding-specifications')
            ->assertOk()
            ->assertSee('Password Verification Required', false)
            ->assertDontSee('JOB-RW-100', false);

        $this->getJson('/api/rewinding-specifications')->assertStatus(403);
        $this->get('/rewinding-specifications/export/excel')->assertStatus(403);
        $this->get('/rewinding-specifications/export/pdf')->assertStatus(403);

        // Wrong password rejected
        $this->postJson('/rewinding-specifications/verify', ['password' => 'wrong'])
            ->assertStatus(422);

        // Correct password unlocks
        $this->postJson('/rewinding-specifications/verify', [
            'password' => RewindingAccessService::DEFAULT_PASSWORD,
        ])->assertOk()->assertJsonPath('unlocked', true);

        // Combined filters return only matching record
        $filteredUrl = '/rewinding-specifications?' . http_build_query([
            'job_id' => 'JOB-RW-100',
            'motor_type' => 'ht_motor',
            'motor_serial_no' => 'SN-ALPHA-99',
            'customer_id' => $custA->id,
            'vendor_code' => 'VND-ALPHA',
            'rewinding_status' => 'yes',
            'gauge_size' => 'SWG 19',
            'connection' => 'Delta',
            'kw_hp' => '50',
            'rpm' => '1440',
            'make' => 'Siemens',
            'frame' => '225S',
        ]);

        $this->get($filteredUrl)
            ->assertOk()
            ->assertSee('JOB-RW-100', false)
            ->assertDontSee('JOB-RW-200', false);

        // Excel export respects filters
        $excelRes = $this->get('/rewinding-specifications/export/excel?motor_type=ht_motor');
        $excelRes->assertOk();
        $csvContent = $excelRes->streamedContent();
        $this->assertStringContainsString('JOB-RW-100', $csvContent);
        $this->assertStringNotContainsString('JOB-RW-200', $csvContent);

        // PDF export respects filters
        $this->get('/rewinding-specifications/export/pdf?motor_type=ht_motor')
            ->assertOk()
            ->assertSee('JOB-RW-100', false)
            ->assertDontSee('JOB-RW-200', false);

        // Fallback: job card with motor_type = null and motor.job_type = 'sq' matches squirrel_cage
        $motorSq = Motor::create([
            'motor_id' => 'MTR-RW-3',
            'barcode' => 'BC-RW-3',
            'customer_id' => $custA->id,
            'make' => 'Crompton',
            'job_type' => 'sq',
            'complaint' => 'SQ motor',
            'status' => 'RECEIVED',
        ]);
        JobCard::create([
            'job_id' => 'JOB-RW-300',
            'motor_id' => $motorSq->id,
            'motor_type' => null,
            'status' => 'open',
        ]);

        $this->get('/rewinding-specifications?motor_type=squirrel_cage')
            ->assertOk()
            ->assertSee('JOB-RW-200', false)
            ->assertSee('JOB-RW-300', false)
            ->assertDontSee('JOB-RW-100', false);

        // Visiting via sidebar (?lock=1) re-locks the module and prompts for password again
        $this->get('/rewinding-specifications?lock=1')
            ->assertOk()
            ->assertSee('Password Verification Required', false)
            ->assertDontSee('JOB-RW-200', false);
    }

    public function test_job_card_rewinding_pdf_requires_unlock_and_renders_sheet(): void
    {
        $superAdminRole = Role::firstOrCreate(['name' => 'superadmin'], ['display_name' => 'Super Administrator']);
        $superAdmin = User::factory()->create(['role_id' => $superAdminRole->id, 'is_active' => true]);
        $cust = Customer::create(['name' => 'AMNS']);
        $motor = Motor::create([
            'motor_id' => 'MTR-PDF-1',
            'barcode' => 'BC-PDF-1',
            'customer_id' => $cust->id,
            'make' => 'ABB',
            'job_type' => 'rewinding',
            'complaint' => 'Burnt',
            'status' => 'RECEIVED',
        ]);
        $jobCard = JobCard::create([
            'job_id' => 'JOB-PDF-100',
            'motor_id' => $motor->id,
            'motor_type' => 'squirrel_cage',
            'rewinding_data' => ['came_connection' => 'Delta', 'rewind_turns' => '150'],
            'status' => 'open',
        ]);

        $this->actingAs($superAdmin);

        // Locked initially
        $this->get("/job-cards/{$jobCard->id}/rewinding/pdf")->assertStatus(403);

        // Unlock tab for this job card
        $this->postJson("/job-cards/{$jobCard->id}/rewinding/verify", [
            'password' => RewindingAccessService::DEFAULT_PASSWORD,
        ])->assertOk();

        $pdfRes = $this->get("/job-cards/{$jobCard->id}/rewinding/pdf");
        $pdfRes->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            'rewinding_JOB-PDF-100.pdf',
            (string) $pdfRes->headers->get('content-disposition')
        );
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
    }
}
