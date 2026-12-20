<?php

namespace App\Http\Controllers;

use App\Models\JobType;
use App\Models\TestConfig;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobTypeController extends Controller
{
    public function index(Request $request): View
    {
        $query = JobType::query()->withCount('motors')->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($jobTypeQuery) use ($search) {
                $jobTypeQuery->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%');
            });
        }

        $statusFilter = $request->input('status', 'all');
        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $jobTypes = $query->paginate(25)->withQueryString();

        return view('job_types.index', compact('jobTypes'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:job_types,name'],
        ]);

        $name = trim($data['name']);
        $code = $this->uniqueCode($name);

        if ($code === '') {
            return response()->json([
                'message' => 'Enter a job type name that can be saved.',
                'errors' => ['name' => ['Enter a job type name that can be saved.']],
            ], 422);
        }

        $jobType = JobType::create([
            'code' => $code,
            'name' => $name,
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        AuditService::log(
            action: 'create',
            module: 'motors',
            recordType: JobType::class,
            recordId: $jobType->id,
            newValues: $jobType->toArray()
        );

        return response()->json([
            'message' => 'Job type added.',
            'job_type' => $jobType,
        ], 201);
    }

    public function update(Request $request, JobType $jobType): JsonResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('job_types', 'name')->ignore($jobType->id),
            ],
        ]);

        $name = trim($data['name']);
        if ($name === '') {
            return response()->json([
                'message' => 'Enter a job type name that can be saved.',
                'errors' => ['name' => ['Enter a job type name that can be saved.']],
            ], 422);
        }

        $oldValues = $jobType->toArray();
        $jobType->update(['name' => $name]);

        AuditService::log(
            action: 'update',
            module: 'motors',
            recordType: JobType::class,
            recordId: $jobType->id,
            oldValues: $oldValues,
            newValues: $jobType->toArray()
        );

        return response()->json([
            'message' => 'Job type updated successfully.',
            'job_type' => $jobType,
        ]);
    }

    public function destroy(JobType $jobType): JsonResponse
    {
        if ($jobType->motors()->exists()) {
            return response()->json([
                'message' => 'This job type is used on motors and cannot be deleted.',
            ], 422);
        }

        if (JobType::count() <= 1) {
            return response()->json([
                'message' => 'At least one job type must remain available for motor inward.',
            ], 422);
        }

        $oldValues = $jobType->toArray();
        $jobTypeId = $jobType->id;
        $code = $jobType->code;

        TestConfig::where('job_type', $code)->delete();
        $jobType->delete();

        AuditService::log(
            action: 'delete',
            module: 'motors',
            recordType: JobType::class,
            recordId: $jobTypeId,
            oldValues: $oldValues
        );

        return response()->json([
            'message' => 'Job type deleted successfully.',
        ]);
    }

    private function uniqueCode(string $name): string
    {
        $code = Str::slug($name, '_');
        if ($code === '') {
            return '';
        }

        $base = $code;
        $suffix = 2;
        while (JobType::where('code', $code)->exists()) {
            $code = $base.'_'.$suffix;
            $suffix++;
        }

        return $code;
    }
}
