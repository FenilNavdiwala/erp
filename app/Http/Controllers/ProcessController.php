<?php

namespace App\Http\Controllers;

use App\Models\Process;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProcessController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Process::orderBy('sequence_order');
        $statusFilter = $request->input('status', 'active');
        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $processes = $query->get();

        if ($request->wantsJson()) {
            return response()->json($processes);
        }

        return view('processes.index', compact('processes'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:processes,name'],
            'sequence_order' => ['nullable', 'integer'],
            'is_active' => ['boolean'],
        ]);

        if (empty($data['sequence_order'])) {
            $data['sequence_order'] = (Process::max('sequence_order') ?? 0) + 1;
        }

        $data['created_by'] = Auth::id();
        $data['is_active'] = $request->boolean('is_active', true);

        $process = Process::create($data);

        AuditService::log(
            action: 'create',
            module: 'processes',
            recordType: Process::class,
            recordId: $process->id,
            newValues: $process->toArray()
        );

        return response()->json([
            'message' => 'Process stage created successfully.',
            'process' => $process,
        ], 201);
    }

    public function update(Request $request, Process $process): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('processes')->ignore($process->id)],
            'sequence_order' => ['nullable', 'integer'],
            'is_active' => ['boolean'],
        ]);

        $oldValues = $process->toArray();
        $process->update($data);

        AuditService::log(
            action: 'update',
            module: 'processes',
            recordType: Process::class,
            recordId: $process->id,
            oldValues: $oldValues,
            newValues: $process->toArray()
        );

        return response()->json([
            'message' => 'Process stage updated successfully.',
            'process' => $process,
        ]);
    }

    public function toggleStatus(Process $process): JsonResponse
    {
        $oldStatus = $process->is_active;
        $process->is_active = !$process->is_active;
        $process->save();

        AuditService::log(
            action: 'toggle_status',
            module: 'processes',
            recordType: Process::class,
            recordId: $process->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $process->is_active]
        );

        return response()->json([
            'message' => 'Process stage status updated successfully.',
            'is_active' => $process->is_active,
        ]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $request->validate([
            'order' => ['required', 'array'],
            'order.*.id' => ['required', 'exists:processes,id'],
            'order.*.sequence_order' => ['required', 'integer'],
        ]);

        foreach ($request->order as $item) {
            Process::where('id', $item['id'])->update(['sequence_order' => $item['sequence_order']]);
        }

        AuditService::log(
            action: 'reorder',
            module: 'processes',
            recordType: Process::class,
            newValues: $request->order
        );

        return response()->json(['message' => 'Processes reordered successfully.']);
    }
}
