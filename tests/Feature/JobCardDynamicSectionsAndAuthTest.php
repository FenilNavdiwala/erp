<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JobCard;
use App\Models\Location;
use App\Models\Motor;
use App\Models\User;
use App\Services\JwtService;
use App\Services\RepairWorkDetailsConfig;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobCardDynamicSectionsAndAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_authenticated_user_can_access_api_job_cards_without_bearer_jwt(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $admin = User::where('email', 'admin@krantierp.com')->firstOrFail();

        // Unauthenticated API request still returns 401 with the JWT error message
        $this->getJson('/api/job-cards')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated. Valid JWT token is required.');

        // Browser session authenticated (e.g. via Remember Me or pre-JWT session) without Bearer token succeeds
        $this->actingAs($admin, 'web');

        $this->getJson('/api/job-cards')
            ->assertOk()
            ->assertJsonPath('status', true);

        // Visiting the web page succeeds for the authenticated user
        $this->get('/job-cards')->assertOk();
    }

    public function test_job_card_sections_b_to_g_save_multiple_custom_entries_and_quotation_items(): void
    {
        $this->signInAdmin();

        $customer = Customer::create([
            'name' => 'Dynamic Test Customer',
            'phone' => '9876543210',
        ]);
        $location = Location::create([
            'name' => 'Bay 1',
            'code' => 'BAY-1',
        ]);
        $motor = Motor::create([
            'motor_id' => 'MTR-DYN-001',
            'barcode' => 'BC-DYN-001',
            'customer_id' => $customer->id,
            'location_id' => $location->id,
            'make' => 'Siemens',
            'rating_kw' => 45,
            'job_type' => 'rewinding',
            'complaint' => 'Bearing noise',
            'status' => 'INWARD',
        ]);
        $jobCard = JobCard::create([
            'job_id' => 'JC-DYN-001',
            'motor_id' => $motor->id,
            'status' => 'open',
        ]);

        $payload = [
            'repair_report' => [
                'visual_inspection' => [
                    'custom' => [
                        [
                            'label' => 'Eye Bolt',
                            'condition' => 'Missing',
                            'observation' => 'Top lifting eye bolt missing',
                            'for_quotation' => '1',
                        ],
                        [
                            'label' => 'Nameplate',
                            'condition' => 'Damage',
                            'observation' => 'Scratched',
                        ],
                    ],
                ],
                'electrical_tests' => [
                    'custom' => [
                        [
                            'test_name' => 'Tan Delta Test',
                            'instrument' => 'Megger Delta 4000',
                            'readings' => '0.45%',
                            'limit' => '< 1.0%',
                            'result' => 'Pass',
                            'remarks' => 'Within limit',
                        ],
                    ],
                ],
                'core_test' => [
                    'core_loop_test' => 'Yes',
                    'reading_a' => '12.5',
                    'result' => 'Pass',
                    'custom' => [
                        [
                            'test_name' => 'Hot Spot Check (NDE)',
                            'reading_a' => '11.8',
                            'result' => 'Pass',
                            'remarks' => 'Uniform temp',
                        ],
                    ],
                ],
                'dismantling_mechanical' => [
                    'custom' => [
                        [
                            'label' => 'Grease Nipple',
                            'condition' => 'Damage',
                            'observation' => 'DE grease nipple broken',
                            'for_quotation' => '1',
                        ],
                    ],
                ],
                'mechanical_measurements' => [
                    'custom' => [
                        [
                            'label' => 'Grease Seal Dia (mm)',
                            'de' => '65.02',
                            'nde' => '60.01',
                            'limit' => '65.00 ± 0.05',
                        ],
                    ],
                ],
                'shaft_repair_scope' => [
                    'items' => [],
                    'custom' => [
                        [
                            'checked' => '1',
                            'label' => 'Spider Arm Re-machining',
                            'for_quotation' => '1',
                        ],
                    ],
                ],
            ],
        ];

        $this->put("/job-cards/{$jobCard->id}", $payload)->assertRedirect();

        $jobCard->refresh();
        $report = $jobCard->repair_report_data;

        $this->assertCount(2, $report['visual_inspection']['custom']);
        $this->assertSame('Eye Bolt', $report['visual_inspection']['custom'][0]['label']);
        $this->assertCount(1, $report['electrical_tests']['custom']);
        $this->assertSame('Tan Delta Test', $report['electrical_tests']['custom'][0]['test_name']);
        $this->assertCount(1, $report['core_test']['custom']);
        $this->assertSame('Hot Spot Check (NDE)', $report['core_test']['custom'][0]['test_name']);
        $this->assertCount(1, $report['dismantling_mechanical']['custom']);
        $this->assertSame('Grease Nipple', $report['dismantling_mechanical']['custom'][0]['label']);
        $this->assertCount(1, $report['mechanical_measurements']['custom']);
        $this->assertSame('Grease Seal Dia (mm)', $report['mechanical_measurements']['custom'][0]['label']);
        $this->assertCount(1, $report['shaft_repair_scope']['custom']);
        $this->assertSame('Spider Arm Re-machining', $report['shaft_repair_scope']['custom'][0]['label']);

        // Verify quotation builder picks up custom items marked for quotation
        $quoteItems = RepairWorkDetailsConfig::buildQuotationItemsFromJobCard($jobCard);
        $descriptions = array_column($quoteItems, 'description');
        $this->assertContains('Eye Bolt', $descriptions);
        $this->assertContains('Grease Nipple Repair / Replacement', $descriptions);
        $this->assertContains('Spider Arm Re-machining', $descriptions);

        // Verify the rendered Job Card page displays all saved custom entries and Plus buttons
        $view = $this->get("/job-cards/{$jobCard->id}");
        $view->assertOk();
        $view->assertSee('Eye Bolt', false);
        $view->assertSee('Tan Delta Test', false);
        $view->assertSee('Hot Spot Check (NDE)', false);
        $view->assertSee('Grease Nipple', false);
        $view->assertSee('Grease Seal Dia (mm)', false);
        $view->assertSee('Spider Arm Re-machining', false);
        $view->assertSee('rwAddVisualRow()', false);
        $view->assertSee('rwAddElectricalRow()', false);
        $view->assertSee('rwAddCoreTestRow()', false);
        $view->assertSee('rwAddDismantlingRow()', false);
        $view->assertSee('rwAddMeasurementRow()', false);
        $view->assertSee('rwAddShaftScopeRow()', false);

        // Verify removing custom rows clears them on save
        $this->put("/job-cards/{$jobCard->id}", [
            'repair_report' => [
                'visual_inspection' => [],
                'electrical_tests' => [],
                'core_test' => ['core_loop_test' => 'Yes'],
                'dismantling_mechanical' => [],
                'mechanical_measurements' => [],
                'shaft_repair_scope' => ['items' => []],
            ],
        ])->assertRedirect();

        $jobCard->refresh();
        $this->assertSame([], $jobCard->repair_report_data['visual_inspection']['custom'] ?? []);
        $this->assertSame([], $jobCard->repair_report_data['electrical_tests']['custom'] ?? []);
        $this->assertSame([], $jobCard->repair_report_data['core_test']['custom'] ?? []);
        $this->assertSame([], $jobCard->repair_report_data['dismantling_mechanical']['custom'] ?? []);
        $this->assertSame([], $jobCard->repair_report_data['mechanical_measurements']['custom'] ?? []);
        $this->assertSame([], $jobCard->repair_report_data['shaft_repair_scope']['custom'] ?? []);
    }
}
