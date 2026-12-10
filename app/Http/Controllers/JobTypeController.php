<?php

namespace App\Http\Controllers;

use App\Models\JobType;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class JobTypeController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:job_types,name'],
        ]);

        $name = trim($data['name']);
        $code = Str::slug($name, '_');

        if ($code === '') {
            return response()->json([
                'message' => 'Enter a job type name that can be saved.',
                'errors' => ['name' => ['Enter a job type name that can be saved.']],
            ], 422);
        }

        $base = $code;
        $suffix = 2;
        while (JobType::where('code', $code)->exists()) {
            $code = $base . '_' . $suffix;
            $suffix++;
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
}
