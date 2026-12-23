<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Motor;
use App\Models\MotorMovement;
use App\Models\Reason;
use App\Models\Supplier;
use App\Models\VendorWorkPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MotorInwardAndJobCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_motor_inward_creates_unique_id_job_card_and_barcode(): void
    {
        $customer = Customer::create([
            'name' => 'Tata Steel Jamshedpur',
            'phone' => '9835012345',
        ]);
        $location = Location::create([
            'name' => 'Inward Receiving Bay',
            'code' => 'BAY-INW',
        ]);

        $inwardData = [
            'customer_id' => $customer->id,
            'customer_serial_no' => 'KENG-01',
            'make' => 'ABB',
            'model' => 'M2BAX 280SMB',
            'rating_kw' => 90.0,
            'rating_hp' => 120.0,
            'rpm' => 1485,
            'voltage' => '415 V',
            'current' => '155 A',
            'frame_size' => '280S',
            'job_type' => 'rewinding',
            'complaint' => 'Phase to earth flashover in stator winding',
            'location_id' => $location->id,
            'remarks' => 'Urgent priority shutdown job',
        ];

        $response = $this->postJson('/motors/inward', $inwardData);
        $response->assertStatus(201);

        $motor = Motor::where('customer_serial_no', 'KENG-01')->first();
        $this->assertNotNull($motor);
        $this->assertStringStartsWith('MTR-', $motor->motor_id);
        $this->assertStringStartsWith('BC-MTR-', $motor->barcode);
        $this->assertEquals('RECEIVED', $motor->status);
        $this->assertNull($motor->location_id);

        // Verify Job Card was automatically created
        $this->assertNotNull($motor->jobCard);
        $this->assertEquals($motor->id, $motor->jobCard->motor_id);
        $this->assertEquals($customer->id, $motor->customer_id);

        $this->get('/job-cards/'.$motor->jobCard->id)
            ->assertOk()
            ->assertSee('openQuickReasonModal(', false)
            ->assertSee('/api/reasons', false);

        // Verify initial movement logged
        $this->assertDatabaseHas('motor_movements', [
            'motor_id' => $motor->id,
            'to_status' => 'RECEIVED',
            'to_location_id' => null,
        ]);
    }

    public function test_motor_inward_validates_required_fields(): void
    {
        $response = $this->postJson('/motors/inward', []);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['customer_id', 'make', 'job_type', 'complaint']);
    }

    public function test_motor_status_transition_logs_movement_history(): void
    {
        $customer = Customer::create(['name' => 'JSW Energy']);
        $storeLoc = Location::create(['name' => 'Store', 'code' => 'LOC-STORE']);
        $rewindLoc = Location::create(['name' => 'Rewinding Bay', 'code' => 'LOC-REWIND']);

        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000001',
            'barcode' => 'BC-MTR-2026-000001',
            'customer_id' => $customer->id,
            'make' => 'Siemens',
            'rating_kw' => 55.0,
            'job_type' => 'rewinding',
            'complaint' => 'Overheating',
            'status' => 'RECEIVED',
            'location_id' => $storeLoc->id,
            'received_date' => now(),
        ]);

        $transitionResponse = $this->postJson("/motors/{$motor->id}/move", [
            'status' => 'REWINDING',
            'location_id' => $rewindLoc->id,
            'remarks' => 'Stator stripped, started coil rewinding',
        ]);

        $transitionResponse->assertStatus(200);

        $motor->refresh();
        $this->assertEquals('REWINDING', $motor->status);
        $this->assertEquals($rewindLoc->id, $motor->location_id);

        $this->assertDatabaseHas('motor_movements', [
            'motor_id' => $motor->id,
            'from_status' => 'RECEIVED',
            'to_status' => 'REWINDING',
            'from_location_id' => $storeLoc->id,
            'to_location_id' => $rewindLoc->id,
        ]);
    }

    public function test_rework_and_cancellation_require_a_reason_that_the_form_can_send(): void
    {
        $this->get('/motors/movement')
            ->assertOk()
            ->assertSee('id="movement-reason"', false)
            ->assertSee('reason_id: needsReason ? reasonId : null', false);

        $customer = Customer::create(['name' => 'Rework Customer']);
        $motor = Motor::create([
            'motor_id' => 'MTR-REWORK-1',
            'barcode' => 'BC-REWORK-1',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'rating_hp' => 5,
            'job_type' => 'repair',
            'complaint' => 'Noise',
            'status' => 'TESTING',
            'received_date' => now(),
        ]);

        $this->postJson("/motors/{$motor->id}/move", [
            'status' => 'REWORK',
            'reason_id' => null,
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Reason code is mandatory when moving a motor to REWORK status.');

        $reason = Reason::create([
            'type' => 'rework',
            'description' => 'Failed no-load test',
            'is_active' => true,
        ]);

        $this->postJson("/motors/{$motor->id}/move", [
            'status' => 'REWORK',
            'reason_id' => $reason->id,
            'remarks' => 'Returned from testing',
        ])->assertOk();

        $this->assertSame('REWORK', $motor->fresh()->status);
        $this->assertDatabaseHas('motor_movements', [
            'motor_id' => $motor->id,
            'to_status' => 'REWORK',
            'reason_id' => $reason->id,
        ]);
    }

    public function test_inward_page_can_add_a_customer_with_the_existing_api(): void
    {
        $response = $this->get('/motors/inward');
        $response->assertOk();
        $response->assertSee('openInwardCustomerModal()', false);
        $response->assertSee('/api/customers', false);
        $response->assertSee('id="add-accessory"', false);
        $response->assertSee('Add item');
        $response->assertDontSee('Initial Workshop Bay', false);
        $response->assertDontSee('openQuickLocationModal(', false);
        $response->assertSee('KENG-01', false);
        $response->assertSee('openQuickJobTypeModal(', false);
        $response->assertSee('/api/job-types', false);
        $response->assertSee(route('job-types.index'), false);
        $response->assertSee('Rewinding');
        $response->assertDontSee('id="vendor_number"', false);
        $response->assertSee('0.7457', false);
        $response->assertSee('1.341', false);
    }

    public function test_inward_can_add_a_job_type(): void
    {
        $response = $this->postJson('/api/job-types', ['name' => 'Balancing']);
        $response->assertCreated();
        $response->assertJsonPath('data.job_type.code', 'balancing');
        $response->assertJsonPath('data.job_type.name', 'Balancing');

        $this->assertDatabaseHas('job_types', [
            'code' => 'balancing',
            'name' => 'Balancing',
        ]);
    }

    public function test_job_type_list_page_shows_existing_types(): void
    {
        $response = $this->get('/job-types');
        $response->assertOk();
        $response->assertSee('Job Type List');
        $response->assertSee('Rewinding');
        $response->assertSee('Mechanical Repair');
        $response->assertSee('editJobType(', false);
        $response->assertSee('deleteJobType(', false);
    }

    public function test_job_type_can_be_updated(): void
    {
        $jobType = \App\Models\JobType::where('code', 'repair')->firstOrFail();

        $response = $this->putJson('/api/job-types/'.$jobType->id, [
            'name' => 'Mechanical Repair & Service',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.job_type.name', 'Mechanical Repair & Service');
        $response->assertJsonPath('data.job_type.code', 'repair');
        $this->assertDatabaseHas('job_types', [
            'id' => $jobType->id,
            'code' => 'repair',
            'name' => 'Mechanical Repair & Service',
        ]);
    }

    public function test_unused_job_type_can_be_deleted(): void
    {
        $this->postJson('/api/job-types', ['name' => 'Balancing'])->assertCreated();
        $jobType = \App\Models\JobType::where('code', 'balancing')->firstOrFail();

        $response = $this->deleteJson('/api/job-types/'.$jobType->id);
        $response->assertOk();
        $this->assertDatabaseMissing('job_types', ['id' => $jobType->id]);
    }

    public function test_job_type_used_on_a_motor_cannot_be_deleted(): void
    {
        $customer = Customer::create(['name' => 'Job Type Delete Customer']);
        Motor::create([
            'motor_id' => 'MTR-JT-1',
            'barcode' => 'BC-JT-1',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'job_type' => 'rewinding',
            'complaint' => 'Noise',
            'status' => 'RECEIVED',
        ]);

        $jobType = \App\Models\JobType::where('code', 'rewinding')->firstOrFail();
        $response = $this->deleteJson('/api/job-types/'.$jobType->id);
        $response->assertStatus(422);
        $this->assertDatabaseHas('job_types', ['id' => $jobType->id, 'code' => 'rewinding']);
    }

    public function test_motor_edit_page_can_add_a_customer_with_the_existing_api(): void
    {
        $customer = Customer::create(['name' => 'Edit Page Customer']);
        $motor = Motor::create([
            'motor_id' => 'MTR-EDIT-1',
            'barcode' => 'BC-EDIT-1',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'job_type' => 'repair',
            'complaint' => 'Bearing noise',
            'status' => 'RECEIVED',
        ]);

        $response = $this->get('/motors/'.$motor->id.'/edit');
        $response->assertOk();
        $response->assertSee('openInwardCustomerModal()', false);
        $response->assertSee('/api/customers', false);
        $response->assertSee('openQuickLocationModal(', false);
        $response->assertSee('/api/locations', false);
        $response->assertSee('id="rating_hp"', false);
        $response->assertSee('id="rating_kw"', false);
        $response->assertSee('0.7457', false);
        $response->assertSee('1.341', false);

        $this->get('/motors/movement')
            ->assertOk()
            ->assertSee('openQuickLocationModal(', false)
            ->assertSee('/api/locations', false);
    }

    public function test_inward_page_shows_scan_and_reuse_barcode_option_first(): void
    {
        $response = $this->get('/motors/inward');
        $response->assertOk();
        $response->assertSee('Barcode / Tag Option', false);
        $response->assertSee('id="barcode_mode_reuse" checked', false);
        $response->assertSee('id="existing-barcode-panel" style="display: block;"', false);
        $response->assertSee('barcode_mode_auto', false);
        $response->assertSee("openCameraScanner('existing_barcode'", false);

        $content = $response->getContent();
        $barcodePos = strpos($content, 'Barcode / Tag Option');
        $customerPos = strpos($content, 'Customer Information');
        $this->assertNotFalse($barcodePos);
        $this->assertNotFalse($customerPos);
        $this->assertLessThan($customerPos, $barcodePos);
    }

    public function test_motor_inward_can_reuse_existing_barcode_and_rejects_duplicate(): void
    {
        $customer = Customer::create(['name' => 'Barcode Reuse Customer']);

        $response = $this->postJson('/motors/inward', [
            'customer_id' => $customer->id,
            'existing_barcode' => 'TAG-REUSE-001',
            'make' => 'Crompton',
            'rating_kw' => 15.0,
            'job_type' => 'rewinding',
            'complaint' => 'Stator burnt',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('motors', [
            'barcode' => 'TAG-REUSE-001',
            'make' => 'Crompton',
        ]);

        $duplicate = $this->postJson('/motors/inward', [
            'customer_id' => $customer->id,
            'existing_barcode' => 'TAG-REUSE-001',
            'make' => 'Siemens',
            'rating_kw' => 22.0,
            'job_type' => 'rewinding',
            'complaint' => 'Bearing noise',
        ]);

        $duplicate->assertStatus(422);
        $duplicate->assertJsonValidationErrors(['existing_barcode']);
    }

    public function test_reuse_mode_requires_a_barcode_and_auto_mode_generates_one(): void
    {
        $customer = Customer::create(['name' => 'Barcode Mode Customer']);

        $missing = $this->postJson('/motors/inward', [
            'customer_id' => $customer->id,
            'barcode_mode' => 'reuse',
            'make' => 'ABB',
            'rating_kw' => 11.0,
            'job_type' => 'rewinding',
            'complaint' => 'No tag scanned',
        ]);
        $missing->assertStatus(422);
        $missing->assertJsonValidationErrors(['existing_barcode']);

        $generated = $this->postJson('/motors/inward', [
            'customer_id' => $customer->id,
            'barcode_mode' => 'auto',
            'existing_barcode' => 'IGNORED-TAG',
            'make' => 'ABB',
            'rating_kw' => 11.0,
            'job_type' => 'rewinding',
            'complaint' => 'Generate a fresh tag',
        ]);
        $generated->assertStatus(201);
        $motor = Motor::where('make', 'ABB')->where('complaint', 'Generate a fresh tag')->first();
        $this->assertNotNull($motor);
        $this->assertStringStartsWith('BC-MTR-', $motor->barcode);
        $this->assertDatabaseMissing('motors', ['barcode' => 'IGNORED-TAG']);
    }

    public function test_inward_records_reference_fields_and_field_level_history(): void
    {
        $user = auth()->user();
        $customer = Customer::create(['name' => 'History Customer', 'vendor_code' => 'KR-VND-9']);

        $this->get('/motors/inward')
            ->assertOk()
            ->assertDontSee('Vendor Number', false)
            ->assertSee('Gate Pass Number', false)
            ->assertSee('Plant / Area', false)
            ->assertSee('Vendor Code (Kranti Vendor Code)', false)
            ->assertDontSee('name="vendor_code"', false)
            ->assertSee('Work Order Number', false)
            ->assertSee('Work Order Date', false)
            ->assertSee('Gate Pass Date', false)
            ->assertSee('Extra Details', false)
            ->assertSee('Motor Sr. No.', false)
            ->assertSee('Party Item Code', false)
            ->assertSee('Bearing Number (DE)', false)
            ->assertSee('Bearing Number (NDE)', false)
            ->assertSee('Bearing Type', false)
            ->assertSee('Technical Specifications', false)
            ->assertSee('Insulation Class', false)
            ->assertSee('Item Code', false);

        $created = $this->postJson('/motors/inward', [
            'customer_id' => $customer->id,
            'barcode_mode' => 'auto',
            'vendor_number' => 'V-100',
            'gate_pass_number' => 'GP-22',
            'plant_area' => 'Bay 4',
            'vendor_code' => 'KR-VND-9',
            'work_order_number' => 'WO-77',
            'work_order_date' => '2026-11-01',
            'gate_pass_date' => '2026-11-02',
            'extra_details' => 'Received at night shift',
            'make' => 'Siemens',
            'motor_serial_no' => 'SN-OLD',
            'party_item_code' => 'PIC-10',
            'bearing_number' => '6312',
            'bearing_number_nde' => '6310',
            'bearing_type' => 'Ball',
            'technical_specifications' => 'TEFC, continuous duty',
            'insulation_class' => 'F',
            'rating_kw' => 7.5,
            'job_type' => 'rewinding',
            'complaint' => 'Burnt winding',
            'accessories' => [
                ['item_code' => 'PUL-1', 'name' => 'Pulley', 'quantity' => '1'],
            ],
        ]);
        $created->assertCreated();

        $motor = Motor::where('motor_serial_no', 'SN-OLD')->first();
        $this->assertNotNull($motor);
        $this->assertSame('KR-VND-9', $motor->vendor_code);
        $this->assertSame('PUL-1', $motor->accessories[0]['item_code']);
        $this->assertSame('6312', $motor->bearing_number);
        $this->assertSame('6310', $motor->bearing_number_nde);
        $this->assertSame('2026-11-01', $motor->work_order_date?->format('Y-m-d'));
        $this->assertSame('2026-11-02', $motor->gate_pass_date?->format('Y-m-d'));
        $this->assertSame('TEFC, continuous duty', $motor->technical_specifications);
        $this->assertDatabaseHas('motor_change_histories', [
            'motor_id' => $motor->id,
            'section' => 'nameplate',
            'field_name' => 'Motor Sr. No.',
            'previous_value' => null,
            'updated_value' => 'SN-OLD',
            'changed_by' => $user->id,
        ]);

        $this->put('/motors/'.$motor->id, [
            'customer_id' => $customer->id,
            'vendor_number' => 'V-200',
            'gate_pass_number' => 'GP-22',
            'plant_area' => 'Bay 4',
            'vendor_code' => 'KR-VND-9',
            'work_order_number' => 'WO-77',
            'work_order_date' => '2026-11-01',
            'gate_pass_date' => '2026-11-02',
            'extra_details' => 'Collected from the gate the next morning',
            'make' => 'Siemens',
            'motor_serial_no' => 'SN-NEW',
            'party_item_code' => 'PIC-10',
            'bearing_number' => '6312',
            'bearing_number_nde' => '6309',
            'bearing_type' => 'Ball',
            'technical_specifications' => 'TEFC, continuous duty',
            'insulation_class' => 'H',
            'rating_kw' => 7.5,
            'job_type' => 'rewinding',
            'complaint' => 'Burnt winding',
            'accessories' => [
                ['item_code' => 'PUL-2', 'name' => 'Pulley', 'quantity' => '2'],
            ],
        ])->assertRedirect();

        $motor->refresh();
        $this->assertSame('SN-NEW', $motor->motor_serial_no);
        $this->assertSame('V-200', $motor->vendor_number);

        $serialChange = $motor->changeHistories()
            ->where('field_name', 'Motor Sr. No.')
            ->where('updated_value', 'SN-NEW')
            ->first();
        $this->assertNotNull($serialChange);
        $this->assertSame('SN-OLD', $serialChange->previous_value);
        $this->assertSame($user->id, $serialChange->changed_by);
        $this->assertNotNull($serialChange->changed_at);

        $this->assertDatabaseHas('motor_change_histories', [
            'motor_id' => $motor->id,
            'field_name' => 'Extra Details',
            'previous_value' => 'Received at night shift',
            'updated_value' => 'Collected from the gate the next morning',
            'changed_by' => $user->id,
        ]);
        $this->assertDatabaseHas('motor_change_histories', [
            'motor_id' => $motor->id,
            'field_name' => 'Insulation Class',
            'previous_value' => 'F',
            'updated_value' => 'H',
            'changed_by' => $user->id,
        ]);
        $this->assertDatabaseHas('motor_change_histories', [
            'motor_id' => $motor->id,
            'field_name' => 'Bearing Number (NDE)',
            'previous_value' => '6310',
            'updated_value' => '6309',
            'changed_by' => $user->id,
        ]);
        $this->assertDatabaseHas('motor_change_histories', [
            'motor_id' => $motor->id,
            'field_name' => 'Accessory 1 · Item code',
            'previous_value' => 'PUL-1',
            'updated_value' => 'PUL-2',
            'changed_by' => $user->id,
        ]);

        $this->get('/motors/'.$motor->id)
            ->assertOk()
            ->assertSee('Detail Change History', false)
            ->assertSee('SN-OLD', false)
            ->assertSee('SN-NEW', false)
            ->assertSee($user->name, false);
    }

    public function test_job_card_repair_and_work_details_support_section_image_uploads(): void
    {
        Storage::fake('public');

        $customer = Customer::create(['name' => 'Job Card Photo Customer']);
        $motor = Motor::create([
            'motor_id' => 'MTR-JC-PHOTO-1',
            'barcode' => 'BC-JC-PHOTO-1',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'job_type' => 'rewinding',
            'complaint' => 'Burnt stator',
            'status' => 'RECEIVED',
        ]);
        $jobCard = \App\Models\JobCard::create([
            'job_id' => 'JOB-JC-PHOTO-1',
            'motor_id' => $motor->id,
            'status' => 'open',
        ]);

        $this->get('/job-cards/'.$jobCard->id)
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="initial_inspection_photos[]"', false)
            ->assertSee('name="dismantling_photos[]"', false)
            ->assertSee('name="winding_photos[]"', false)
            ->assertSee('name="mechanical_photos[]"', false);

        $response = $this->put('/job-cards/'.$jobCard->id, [
            'initial_condition' => 'Burnt stator',
            'initial_inspection_done' => '1',
            'dismantling_required' => '1',
            'rewinding_required' => '0',
            'mechanical_repair_required' => '1',
            'initial_inspection_photos' => [UploadedFile::fake()->image('initial.jpg')],
            'dismantling_photos' => [UploadedFile::fake()->image('dismantle.jpg')],
            'winding_photos' => [UploadedFile::fake()->image('winding.jpg')],
            'mechanical_photos' => [UploadedFile::fake()->image('mechanical.jpg')],
        ]);

        $response->assertRedirect(route('job-cards.index'));

        $jobCard->refresh();
        $this->assertTrue($jobCard->initial_inspection_done);
        $this->assertTrue($jobCard->dismantling_required);
        $this->assertFalse($jobCard->rewinding_required);
        $this->assertTrue($jobCard->mechanical_repair_required);
        $this->assertCount(1, $jobCard->initial_inspection_photos ?? []);
        $this->assertCount(1, $jobCard->dismantling_photos ?? []);
        $this->assertCount(1, $jobCard->winding_photos ?? []);
        $this->assertCount(1, $jobCard->mechanical_photos ?? []);

        $this->get('/job-cards/'.$jobCard->id)
            ->assertOk()
            ->assertSee('name="initial_inspection_done" value="1" checked', false)
            ->assertSee('name="dismantling_required" value="1" checked', false)
            ->assertSee('name="rewinding_required" value="0" checked', false)
            ->assertSee('name="mechanical_repair_required" value="1" checked', false);
    }

    public function test_job_card_supports_all_11_motor_types_dynamic_checklists_and_history(): void
    {
        Storage::fake('public');

        $motorTypes = \App\Services\MotorChecklistConfig::motorTypes();
        $this->assertCount(12, $motorTypes);

        $customer = Customer::create(['name' => 'Checklist History Customer']);
        $motor = Motor::create([
            'motor_id' => 'MTR-CHK-1',
            'barcode' => 'BC-CHK-1',
            'customer_id' => $customer->id,
            'make' => 'Siemens',
            'job_type' => 'rewinding',
            'complaint' => 'Insulation failure',
            'status' => 'RECEIVED',
        ]);
        $jobCard = \App\Models\JobCard::create([
            'job_id' => 'JOB-CHK-1',
            'motor_id' => $motor->id,
            'status' => 'open',
        ]);

        $page = $this->get('/job-cards/'.$jobCard->id);
        $page->assertOk();
        $page->assertSee('select2.min.css', false);
        $page->assertSee('select2.min.js', false);
        $page->assertSee("jQuery('#jc-motor-type')", false);
        foreach ($motorTypes as $code => $label) {
            $page->assertSee($label, false);
            $this->assertCount(4, \App\Services\MotorChecklistConfig::forMotorType($code));
        }

        $this->put('/job-cards/'.$jobCard->id, [
            'motor_type' => 'ht_motor',
            'rewinding_required' => '1',
            'section_checklist' => [
                'initial_inspection' => ['ht_terminal_box_stress_cone' => '1'],
                'dismantling' => ['stator_form_coils_fault' => '1'],
                'rewinding' => ['ht_form_coil_rewinding' => '1'],
                'mechanical' => ['precision_dynamic_balancing' => '0'],
            ],
            'winding_photos' => [UploadedFile::fake()->image('ht-coil.jpg')],
        ])->assertRedirect(route('job-cards.index'));

        $verifyRes = $this->postJson('/job-cards/'.$jobCard->id.'/rewinding/verify', [
            'password' => \App\Services\RewindingAccessService::DEFAULT_PASSWORD,
        ])->assertOk();
        $verifyRes->assertSee('KRANTI ENGINEERS', false)
            ->assertSee('MOTOR CAME DATA', false)
            ->assertSee('MOTOR REWINDING DATA', false)
            ->assertDontSee('name="winding_photos[]"', false);

        $this->put('/job-cards/'.$jobCard->id.'/rewinding', [
            'winding_details' => '6.6kV Form Coil',
            'rewinding_data' => [
                'came_old_scrap_weight' => '14.5 kg',
                'rewind_total_coil_wt' => '15.2 kg',
                'amp_r_star' => '12.4',
            ],
        ])->assertRedirect(route('job-cards.show', ['jobCard' => $jobCard->id, 'tab' => 'rewinding']));

        $jobCard->refresh();
        $this->assertSame('ht_motor', $jobCard->motor_type);
        $this->assertSame('1', $jobCard->section_checklist['initial_inspection']['ht_terminal_box_stress_cone'] ?? null);
        $this->assertSame('1', $jobCard->section_checklist['rewinding']['ht_form_coil_rewinding'] ?? null);
        $this->assertSame('0', $jobCard->section_checklist['mechanical']['precision_dynamic_balancing'] ?? null);
        $this->assertSame('14.5 kg', $jobCard->rewinding_data['came_old_scrap_weight'] ?? null);
        $this->assertSame('15.2 kg', $jobCard->rewinding_data['rewind_total_coil_wt'] ?? null);
        $this->assertCount(1, $jobCard->winding_photos ?? []);

        $this->assertDatabaseHas('motor_change_histories', [
            'motor_id' => $motor->id,
            'section' => 'job_card_rewinding',
            'field_name' => 'Motor Came · Old Scrap Weight',
            'updated_value' => '14.5 kg',
        ]);

        $this->assertDatabaseHas('motor_change_histories', [
            'motor_id' => $motor->id,
            'section' => 'job_card_general',
            'field_name' => 'Motor Type',
            'updated_value' => 'HT Motors (High-Tension Motors)',
        ]);
        $this->assertDatabaseHas('motor_change_histories', [
            'motor_id' => $motor->id,
            'section' => 'job_card_rewinding',
            'field_name' => 'HT Form-Coil Rewinding (3.3kV/6.6kV/11kV)',
            'updated_value' => 'Yes',
        ]);

        $this->get('/job-cards/'.$jobCard->id)
            ->assertOk()
            ->assertSee('Repair &amp; Checklist Change History', false)
            ->assertSee('HT Form-Coil Rewinding (3.3kV/6.6kV/11kV)', false);
    }

    public function test_rewinding_specifications_tab_is_password_protected_and_cannot_be_bypassed(): void
    {
        $customer = Customer::create(['name' => 'Protected Rewinding Customer']);
        $motor = Motor::create([
            'motor_id' => 'MTR-SEC-1',
            'barcode' => 'BC-SEC-1',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'job_type' => 'rewinding',
            'complaint' => 'Burnt',
            'status' => 'RECEIVED',
        ]);
        $jobCard = \App\Models\JobCard::create([
            'job_id' => 'JOB-SEC-1',
            'motor_id' => $motor->id,
            'motor_type' => 'squirrel_cage',
            'winding_details' => 'Secret 36-slot SWG 21 data',
            'status' => 'open',
        ]);

        // Tab appears immediately after Repair & Work Details and data is hidden while locked
        $html = $this->get('/job-cards/'.$jobCard->id)->assertOk()->getContent();
        $workTabPos = strpos($html, 'Repair & Work Details');
        $rewindTabPos = strpos($html, 'Rewinding Specifications');
        $processTabPos = strpos($html, 'Process Activities');
        $this->assertNotFalse($workTabPos);
        $this->assertNotFalse($rewindTabPos);
        $this->assertNotFalse($processTabPos);
        $this->assertLessThan($rewindTabPos, $workTabPos);
        $this->assertLessThan($processTabPos, $rewindTabPos);
        $this->assertStringNotContainsString('Secret 36-slot SWG 21 data', $html);
        $this->assertStringContainsString('lockRewindingTab()', $html);
        $this->assertStringContainsString('Rewinding Password', $html);
        $this->assertStringNotContainsString('> Change Password', $html);

        // Print view and JSON API also redact rewinding data while locked
        $this->get('/job-cards/'.$jobCard->id.'/print')
            ->assertOk()
            ->assertDontSee('Secret 36-slot SWG 21 data', false);

        $this->getJson('/job-cards/'.$jobCard->id)
            ->assertOk()
            ->assertJsonPath('rewinding_locked', true)
            ->assertJsonPath('job_card.winding_details', null);

        // Direct URL / API access to rewinding endpoints is blocked with 403
        $this->getJson('/job-cards/'.$jobCard->id.'/rewinding')->assertStatus(403);
        $this->putJson('/job-cards/'.$jobCard->id.'/rewinding', ['winding_details' => 'Bypassed'])->assertStatus(403);

        // Main job card update cannot overwrite rewinding data
        $this->put('/job-cards/'.$jobCard->id, [
            'initial_condition' => 'Updated complaint',
            'winding_details' => 'Bypass attempt',
        ])->assertRedirect();
        $this->assertSame('Secret 36-slot SWG 21 data', $jobCard->fresh()->winding_details);

        // Wrong password fails
        $this->postJson('/job-cards/'.$jobCard->id.'/rewinding/verify', ['password' => 'wrong-pass'])
            ->assertStatus(422);

        // Correct password unlocks and returns rewinding data
        $verify = $this->postJson('/job-cards/'.$jobCard->id.'/rewinding/verify', [
            'password' => \App\Services\RewindingAccessService::DEFAULT_PASSWORD,
        ]);
        $verify->assertOk()->assertJsonPath('winding_details', 'Secret 36-slot SWG 21 data');

        $this->getJson('/job-cards/'.$jobCard->id.'/rewinding')
            ->assertOk()
            ->assertJsonPath('winding_details', 'Secret 36-slot SWG 21 data');

        // Unauthorized user (non-admin) cannot change password
        $techRole = \App\Models\Role::firstOrCreate(['name' => 'technician'], ['label' => 'Technician']);
        $techUser = \App\Models\User::factory()->create(['role_id' => $techRole->id]);
        $this->actingAs($techUser)
            ->postJson('/job-cards/rewinding/change-password', [
                'current_password' => \App\Services\RewindingAccessService::DEFAULT_PASSWORD,
                'new_password' => 'newpass123',
                'new_password_confirmation' => 'newpass123',
            ])
            ->assertStatus(403);

        // Admin can change password, which hashes it and invalidates old unlocks
        $this->signInAdmin();
        $this->postJson('/job-cards/rewinding/change-password', [
            'current_password' => \App\Services\RewindingAccessService::DEFAULT_PASSWORD,
            'new_password' => 'newpass123',
            'new_password_confirmation' => 'newpass123',
        ])->assertOk();

        $storedHash = \App\Models\AppSetting::where('key', 'rewinding_tab_password')->value('value');
        $this->assertNotSame('newpass123', $storedHash);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newpass123', $storedHash));

        // Previous unlock is invalidated after password change
        $this->getJson('/job-cards/'.$jobCard->id.'/rewinding')->assertStatus(403);

        // New password unlocks successfully
        $this->postJson('/job-cards/'.$jobCard->id.'/rewinding/verify', ['password' => 'newpass123'])
            ->assertOk()
            ->assertJsonPath('winding_details', 'Secret 36-slot SWG 21 data');
    }

    public function test_repair_work_details_report_saves_and_syncs_process_stages(): void
    {
        $customer = Customer::create(['name' => 'AMNS Hazira']);
        $motor = Motor::create([
            'motor_id' => 'MTR-RW-SYNC-1',
            'barcode' => 'BC-RW-SYNC-1',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'job_type' => 'rewinding',
            'complaint' => 'Bearing noise',
            'status' => 'RECEIVED',
        ]);
        $jobCard = \App\Models\JobCard::create([
            'job_id' => 'JOB-SYNC-100',
            'motor_id' => $motor->id,
            'status' => 'open',
        ]);

        $visual = \App\Models\Process::updateOrCreate(['name' => 'Visual Inspection'], ['sequence_order' => 1, 'is_active' => true]);
        $coil = \App\Models\Process::updateOrCreate(['name' => 'Coil Winding & Insertion'], ['sequence_order' => 4, 'is_active' => true]);
        $balancing = \App\Models\Process::updateOrCreate(['name' => 'Rotor Balancing'], ['sequence_order' => 9, 'is_active' => true]);
        $complete = \App\Models\Process::updateOrCreate(['name' => 'Complete'], ['sequence_order' => 13, 'is_active' => true]);

        // Render show page with new Repair & Work Details sections A-J
        $this->get("/job-cards/{$jobCard->id}")
            ->assertOk()
            ->assertSee('A. Motor &amp; Job Details', false)
            ->assertSee('E. Inspection After Dismantling', false)
            ->assertSee('J. Recommended Action &amp; Disposition', false)
            ->assertSee('K. Quotation Integration', false);

        // Save Repair & Work Details with Overhauling only (no rewinding) and Balancing = Pass
        $this->put("/job-cards/{$jobCard->id}", [
            'motor_type' => 'squirrel_cage',
            'repair_report' => [
                'motor_details' => [
                    'customer_id' => $customer->id,
                    'work_order_number' => 'WO-999',
                    'reported_problem' => 'Bearing jam',
                    'job_scope' => ['overhauling'],
                ],
                'visual_inspection' => [
                    'motor_body' => ['condition' => 'OK', 'observation' => ''],
                ],
                'rotor_balancing' => [
                    'balancing_required' => 'Yes',
                    'balancing_result' => 'Pass',
                ],
                'approval' => [
                    'recommended_action' => 'Overhaul',
                    'overall_disposition' => 'Repairable',
                ],
            ],
        ])->assertRedirect(route('job-cards.index'));

        $jobCard->refresh();
        $this->assertEquals('WO-999', $motor->fresh()->work_order_number);
        $this->assertEquals('Overhaul', $jobCard->repair_report_data['approval']['recommended_action'] ?? null);

        // Visual Inspection and Rotor Balancing are recorded; overhauling keeps Coil Winding active.
        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $visual->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $coil->id,
        ]);
        $this->assertNotSame(
            'skipped',
            \App\Models\ProcessActivity::where('job_card_id', $jobCard->id)->where('process_id', $coil->id)->value('status')
        );
        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $balancing->id,
            'status' => 'completed',
        ]);

        // Completing the "Complete" stage marks Job Card completed
        $this->post("/job-cards/{$jobCard->id}/activity", [
            'process_id' => $complete->id,
            'status' => 'completed',
        ])->assertRedirect();

        $this->assertEquals('completed', $jobCard->fresh()->status);
    }

    public function test_fir_generates_quotation_from_selected_items_and_updates_rates(): void
    {
        $customer = Customer::create(['name' => 'AMNS India']);
        $motor = Motor::create([
            'motor_id' => 'MTR-QT-1',
            'barcode' => 'BC-QT-1',
            'customer_id' => $customer->id,
            'work_order_number' => '4400215092',
            'make' => 'Siemens',
            'rating_kw' => 45,
            'job_type' => 'rewinding',
            'complaint' => 'Motor not running - Winding blast',
            'status' => 'RECEIVED',
        ]);
        $jobCard = \App\Models\JobCard::create([
            'job_id' => 'JOB-QT-100',
            'motor_id' => $motor->id,
            'status' => 'open',
        ]);
        $supplier = Supplier::create(['name' => 'Approved Rewinding Vendor']);
        $prices = collect([
            ['category' => 'Rewinding', 'description' => 'Stator Rewinding (Complete)', 'work_type' => 'Rewinding', 'quantity' => 1, 'unit' => 'Job', 'rate' => 48000],
            ['category' => 'Replacement', 'description' => 'Cooling Fan (Blower)', 'work_type' => 'Replacement', 'quantity' => 1, 'unit' => 'Nos', 'rate' => 850],
            ['category' => 'Machining', 'description' => 'Shaft Machining & Restoration', 'work_type' => 'Machining', 'quantity' => 1, 'unit' => 'Job', 'rate' => 2500],
            ['category' => 'Service', 'description' => 'Dynamic Balancing of Rotor', 'work_type' => 'Service', 'quantity' => 1, 'unit' => 'Job', 'rate' => 1200],
        ])->map(fn (array $price) => VendorWorkPrice::create([
            ...$price,
            'supplier_id' => $supplier->id,
            'is_active' => true,
        ]));

        $res = $this->post("/job-cards/{$jobCard->id}/generate-quotation", [
            'supplier_id' => $supplier->id,
            'motor_type' => 'squirrel_cage',
            'repair_report' => [
                'motor_details' => [
                    'customer_id' => $customer->id,
                    'job_scope' => ['rewinding'],
                ],
                'visual_inspection' => [
                    'cooling_fan' => ['condition' => 'Damage', 'observation' => 'Fan blower broken', 'for_quotation' => '1'],
                ],
                'dismantling_mechanical' => [
                    'stator_winding' => ['condition' => 'Blast', 'observation' => 'Stator winding blast', 'for_quotation' => '1'],
                ],
                'shaft_repair_scope' => [
                    'items' => ['shaft_machining'],
                    'for_quotation' => ['shaft_machining' => '1'],
                ],
                'rotor_balancing' => [
                    'balancing_required' => 'Yes',
                ],
            ],
        ]);

        $quotation = \App\Models\Quotation::where('job_card_id', $jobCard->id)->firstOrFail();
        $res->assertRedirect(route('quotations.show', $quotation));

        $this->assertDatabaseHas('quotation_items', [
            'quotation_id' => $quotation->id,
            'category' => 'Rewinding',
            'description' => 'Stator Rewinding (Complete)',
        ]);
        $this->assertDatabaseHas('quotation_items', [
            'quotation_id' => $quotation->id,
            'category' => 'Replacement',
            'description' => 'Cooling Fan (Blower)',
        ]);
        $this->assertDatabaseHas('quotation_items', [
            'quotation_id' => $quotation->id,
            'category' => 'Machining',
            'description' => 'Shaft Machining & Restoration',
        ]);
        $this->assertDatabaseHas('quotation_items', [
            'quotation_id' => $quotation->id,
            'category' => 'Service',
            'description' => 'Dynamic Balancing of Rotor',
        ]);
        $this->assertCount(4, $quotation->items);
        $this->assertEmpty($quotation->items->firstWhere('description', 'Stator Rewinding (Complete)')?->remarks);
        $statorPrice = $prices->firstWhere('description', 'Stator Rewinding (Complete)');
        $statorItem = $quotation->items->firstWhere('description', 'Stator Rewinding (Complete)');
        $this->assertSame($statorPrice->id, $statorItem->vendor_work_price_id);
        $this->assertSame(1.0, (float) $statorItem->quantity);
        $this->assertSame(48000.0, (float) $statorItem->rate);

        // Vendor-linked lines ignore manual rates and retain the pre-listed source.
        $this->put("/quotations/{$quotation->id}", [
            'quotation_date' => now()->toDateString(),
            'gst_percent' => 18,
            'lines' => [
                [
                    'vendor_work_price_id' => $statorPrice->id,
                    'category' => 'Rewinding',
                    'description' => 'Stator Rewinding (Complete)',
                    'fir_observation' => 'Stator winding blast',
                    'work_type' => 'Rewinding',
                    'quantity' => 100,
                    'unit' => 'Job',
                    'rate' => 1,
                ],
            ],
        ])->assertRedirect(route('quotations.index', [], false));

        $quotation->refresh();
        $this->assertEquals(48000.00, (float) $quotation->taxable_amount);
        $this->assertEquals(56640.00, (float) $quotation->total);
        $this->assertSame(48000.0, (float) $quotation->items()->firstOrFail()->rate);
        $this->assertSame(1.0, (float) $quotation->items()->firstOrFail()->quantity);

        $this->put("/vendor-work-prices/{$statorPrice->id}", [
            'supplier_id' => $supplier->id,
            'category' => 'Rewinding',
            'description' => 'Stator Rewinding (Complete)',
            'work_type' => 'Rewinding',
            'quantity' => 1,
            'unit' => 'Job',
            'rate' => 49500,
            'is_active' => 1,
        ])->assertRedirect(route('vendor-work-prices.index'));
        $this->assertSame(49500.0, (float) $quotation->items()->firstOrFail()->fresh()->rate);

        $this->get("/quotations/{$quotation->id}")->assertOk()->assertSee('Scope of Work &amp; Quotation', false);
        $this->get("/quotations/{$quotation->id}/print")->assertOk()->assertSee('Stator Rewinding (Complete)', false);
        $quotationPdf = $this->get("/quotations/{$quotation->id}/pdf");
        $quotationPdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $quotationPdf->getContent());
        $this->assertStringContainsString($quotation->quotation_no . '.pdf', (string) $quotationPdf->headers->get('content-disposition'));

        // Regenerating quotation even with the same quotation_no ref_no updates draft without duplicate key error
        $statorPrice->update(['quantity' => 2, 'rate' => 52000]);
        $regen = $this->post("/job-cards/{$jobCard->id}/generate-quotation", [
            'supplier_id' => $supplier->id,
            'motor_type' => 'squirrel_cage',
            'repair_report' => [
                'quotation' => ['ref_no' => $quotation->quotation_no],
                'dismantling_mechanical' => [
                    'stator_winding' => ['condition' => 'Blast', 'observation' => 'Stator winding blast', 'for_quotation' => '1'],
                ],
            ],
        ]);
        $regen->assertRedirect(route('quotations.show', $quotation));
        $this->assertSame(2.0, (float) $quotation->items()->firstOrFail()->quantity);
        $this->assertSame(52000.0, (float) $quotation->items()->firstOrFail()->rate);
    }

    public function test_automatic_process_activities_sync_and_respect_manual_override(): void
    {
        $customer = Customer::create(['name' => 'Auto Sync Customer']);
        $visual = \App\Models\Process::updateOrCreate(['name' => 'Visual Inspection'], ['sequence_order' => 1, 'is_active' => true]);
        $dismantling = \App\Models\Process::updateOrCreate(['name' => 'Dismantling'], ['sequence_order' => 2, 'is_active' => true]);
        $finalTest = \App\Models\Process::updateOrCreate(['name' => 'Final Testing (No Load, HV, IR)'], ['sequence_order' => 11, 'is_active' => true]);
        $complete = \App\Models\Process::updateOrCreate(['name' => 'Complete'], ['sequence_order' => 13, 'is_active' => true]);

        // 1. Motor Inward auto-initializes process activities
        $this->postJson('/motors/inward', [
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'rating_kw' => 15,
            'job_type' => 'rewinding',
            'complaint' => 'Bearing noise',
        ])->assertStatus(201);

        $motor = Motor::latest('id')->firstOrFail();
        $jobCard = $motor->jobCard;

        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $visual->id,
            'status' => 'pending',
            'is_manual_override' => 0,
        ]);

        // 2. Saving FIR completes Visual Inspection; unrelated stages remain pending rather than skipped.
        $this->put("/job-cards/{$jobCard->id}", [
            'motor_type' => 'squirrel_cage',
            'repair_report' => [
                'visual_inspection' => ['motor_body' => ['condition' => 'OK', 'observation' => '']],
            ],
        ])->assertRedirect(route('job-cards.index'));

        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $visual->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $dismantling->id,
            'status' => 'pending',
        ]);

        $preRewind = \App\Models\Process::updateOrCreate(['name' => 'Pre Rewinding Process'], ['is_active' => true]);
        \App\Services\RepairWorkDetailsConfig::syncProcessActivities($jobCard->fresh());
        $preRewindStatus = \App\Models\ProcessActivity::where('job_card_id', $jobCard->id)
            ->where('process_id', $preRewind->id)
            ->value('status');
        $this->assertContains($preRewindStatus, ['pending', 'in_progress']);

        // 3. User manually overrides Dismantling to 'skipped'
        $this->post("/job-cards/{$jobCard->id}/activity", [
            'process_id' => $dismantling->id,
            'status' => 'skipped',
            'remarks' => 'Customer requested skip',
        ])->assertRedirect();

        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $dismantling->id,
            'status' => 'skipped',
            'is_manual_override' => 1,
        ]);

        // 4. Moving Motor to FINISHED auto-completes Final Testing & Complete, while preserving manual override on Dismantling
        $this->postJson("/motors/{$motor->id}/move", [
            'status' => 'FINISHED',
        ])->assertOk();

        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $finalTest->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $complete->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $dismantling->id,
            'status' => 'skipped',
            'is_manual_override' => 1,
        ]);
    }

    public function test_rewinding_specifications_stages_sync_with_process_activities_and_progress(): void
    {
        $customer = Customer::create(['name' => 'Rewind Stage Customer']);
        $motor = Motor::create([
            'motor_id' => 'MTR-RWS-1',
            'barcode' => 'BC-RWS-1',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'job_type' => 'rewinding',
            'complaint' => 'Burnt',
            'status' => 'RECEIVED',
        ]);
        $jobCard = \App\Models\JobCard::create([
            'job_id' => 'JOB-RWS-1',
            'motor_id' => $motor->id,
            'rewinding_required' => true,
            'status' => 'open',
        ]);

        $p1 = \App\Models\Process::updateOrCreate(['name' => 'Pre Rewinding Process'], ['sequence_order' => 3, 'is_active' => true]);
        $p2 = \App\Models\Process::updateOrCreate(['name' => 'Coil Winding & Insertion'], ['sequence_order' => 4, 'is_active' => true]);
        $p3 = \App\Models\Process::updateOrCreate(['name' => 'Connection & Lacing'], ['sequence_order' => 5, 'is_active' => true]);

        // Unlock Rewinding Specifications
        $this->postJson("/job-cards/{$jobCard->id}/rewinding/verify", [
            'password' => \App\Services\RewindingAccessService::DEFAULT_PASSWORD,
        ])->assertOk();

        // Save Rewinding Specifications with stage statuses
        $this->put("/job-cards/{$jobCard->id}/rewinding", [
            'rewinding_data' => [
                'stage_stripping' => 'completed',
                'stage_coil_winding' => 'in_progress',
                'stage_connection_lacing' => 'in_progress',
            ],
        ])->assertRedirect(route('job-cards.show', ['jobCard' => $jobCard->id, 'tab' => 'rewinding']));

        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $p1->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $p2->id,
            'status' => 'in_progress',
        ]);
        $this->assertDatabaseHas('process_activities', [
            'job_card_id' => $jobCard->id,
            'process_id' => $p3->id,
            'status' => 'in_progress',
        ]);

        $this->get("/job-cards/{$jobCard->id}?tab=rewinding")
            ->assertOk()
            ->assertSee('Rewinding Process Stages', false)
            ->assertSee('Rewinding Progress: 1 / 3 (33%)', false);
    }
}
