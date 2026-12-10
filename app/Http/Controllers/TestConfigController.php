<?php

namespace App\Http\Controllers;

use App\Models\TestConfig;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestConfigController extends Controller
{
    public function index(): View
    {
        $fields = TestConfig::fields();
        $jobTypes = ['rewinding', 'repair', 'overhaul'];

        $configs = TestConfig::orderBy('job_type')->orderBy('sort_order')->get()
            ->groupBy('job_type');

        // Ensure every field exists for every job type (seed gaps)
        foreach ($jobTypes as $jobType) {
            $order = 1;
            foreach ($fields as $field => $label) {
                TestConfig::firstOrCreate(
                    ['job_type' => $jobType, 'field_name' => $field],
                    [
                        'label' => $label,
                        'is_mandatory' => false,
                        'sort_order' => $order++,
                        'is_active' => true,
                    ]
                );
            }
        }

        $configs = TestConfig::orderBy('job_type')->orderBy('sort_order')->get()
            ->groupBy('job_type');

        return view('test_configs.index', compact('configs', 'jobTypes', 'fields'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'configs' => ['required', 'array'],
            'configs.*.id' => ['required', 'exists:test_configs,id'],
            'configs.*.is_mandatory' => ['nullable', 'boolean'],
            'configs.*.is_active' => ['nullable', 'boolean'],
        ]);

        foreach ($data['configs'] as $row) {
            $config = TestConfig::find($row['id']);
            if (!$config) {
                continue;
            }

            $old = $config->only(['is_mandatory', 'is_active']);
            $config->is_mandatory = !empty($row['is_mandatory']);
            $config->is_active = array_key_exists('is_active', $row) ? !empty($row['is_active']) : true;
            $config->save();

            if ($old['is_mandatory'] !== $config->is_mandatory || $old['is_active'] !== $config->is_active) {
                AuditService::log(
                    action: 'test_config_update',
                    module: 'testing',
                    recordType: TestConfig::class,
                    recordId: $config->id,
                    oldValues: $old,
                    newValues: $config->only(['is_mandatory', 'is_active', 'job_type', 'field_name'])
                );
            }
        }

        return redirect()->route('test-configs.index')
            ->with('success', 'Mandatory test configuration updated for all job types.');
    }
}
