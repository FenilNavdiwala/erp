<?php

namespace App\Http\Controllers;

use App\Models\JobCard;
use App\Models\Material;
use App\Models\Motor;
use App\Models\ProcessActivity;
use App\Models\Quotation;
use App\Models\StockTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canViewMotors = $this->canViewMotors($user);
        $canViewStock = $this->canViewStock($user);
        $canMaterialInward = $user && $user->hasPermission('materials.inward');

        $stats = $this->calculateStats($user);
        $lowStock = $canViewStock ? $this->getLowStockMaterials() : [];
        $pendingJobs = $canViewMotors ? $this->getPendingJobs() : [];
        $copperStock = $canViewStock ? $this->getCopperStockBySwg() : [];
        $recentMaterialInwards = $canMaterialInward ? $this->getRecentMaterialInwards() : [];

        return view('dashboard.index', compact('stats', 'lowStock', 'pendingJobs', 'copperStock', 'recentMaterialInwards'));
    }

    public function stats(Request $request): JsonResponse
    {
        return response()->json($this->calculateStats($request->user()));
    }

    public function lowStock(Request $request): JsonResponse
    {
        if (!$this->canViewStock($request->user())) {
            return response()->json(['message' => 'Forbidden: Missing stock permission.'], 403);
        }

        return response()->json($this->getLowStockMaterials());
    }

    public function pendingJobs(Request $request): JsonResponse
    {
        if (!$this->canViewMotors($request->user())) {
            return response()->json(['message' => 'Forbidden: Missing motors.view permission.'], 403);
        }

        return response()->json($this->getPendingJobs());
    }

    private function canViewMotors($user): bool
    {
        return (bool) ($user && $user->hasPermission('motors.view'));
    }

    private function canViewStock($user): bool
    {
        return (bool) ($user && $user->hasAnyPermission([
            'materials.manage',
            'materials.view',
            'materials.inward',
            'materials.issue',
            'copper.view',
        ]));
    }

    private function calculateStats($user = null): array
    {
        $canMotors = $this->canViewMotors($user);
        $canJobCards = $user && $user->hasPermission('job_cards.view');
        $canQuotations = $user && $user->hasAnyPermission(['quotations.view', 'quotations.manage']);
        $canInward = $user && $user->hasPermission('motors.inward');
        $canMaterialInward = $user && $user->hasPermission('materials.inward');
        $canDispatch = $user && $user->hasPermission('dispatch.record');

        $totalMotorsInWorkshop = $canMotors ? Motor::whereNotIn('status', ['DISPATCHED', 'CANCELLED'])->count() : 0;
        $underRewinding = $canMotors ? Motor::where('status', 'REWINDING')->count() : 0;
        $underMechanical = $canMotors ? Motor::whereIn('status', ['MECHANICAL_REPAIR', 'MACHINING', 'BALANCING'])->count() : 0;
        $inTesting = $canMotors ? Motor::whereIn('status', ['TESTING', 'REWORK'])->count() : 0;
        $finished = $canMotors ? Motor::where('status', 'FINISHED')->count() : 0;
        $readyForDispatch = $canMotors ? Motor::where('status', 'READY_FOR_DISPATCH')->count() : 0;
        $activeJobCards = $canJobCards ? JobCard::whereNotIn('status', ['closed', 'cancelled'])->count() : 0;
        $totalQuotations = $canQuotations ? Quotation::count() : 0;
        $preRewindingCount = $canJobCards
            ? ProcessActivity::where('status', 'in_progress')
                ->whereHas('process', fn ($q) => $q->where('name', 'Pre Rewinding Process'))
                ->whereHas('jobCard', fn ($q) => $q->whereNotIn('status', ['closed', 'cancelled']))
                ->count()
            : 0;
        $finalAssemblyCount = $canJobCards
            ? ProcessActivity::where('status', 'in_progress')
                ->whereHas('process', fn ($q) => $q->where('name', 'Final Assembly'))
                ->whereHas('jobCard', fn ($q) => $q->whereNotIn('status', ['closed', 'cancelled']))
                ->count()
            : 0;

        $todayInward = $canInward ? Motor::whereDate('received_date', today())->count() : 0;
        $todayDispatch = $canDispatch ? DB::table('dispatches')->whereDate('dispatched_at', today())->count() : 0;
        $todayMaterialInward = $canMaterialInward
            ? StockTransaction::where('type', 'inward')
                ->where('is_cancelled', false)
                ->whereDate('created_at', today())
                ->count()
            : 0;

        return [
            'total_in_workshop' => $totalMotorsInWorkshop,
            'under_rewinding' => $underRewinding,
            'under_mechanical' => $underMechanical,
            'in_testing' => $inTesting,
            'finished' => $finished,
            'ready_for_dispatch' => $readyForDispatch,
            'today_inward' => $todayInward,
            'today_material_inward' => $todayMaterialInward,
            'today_dispatch' => $todayDispatch,
            'active_job_cards' => $activeJobCards,
            'total_quotations' => $totalQuotations,
            'pre_rewinding_process' => $preRewindingCount,
            'final_assembly' => $finalAssemblyCount,
        ];
    }

    private function getRecentMaterialInwards(): array
    {
        return StockTransaction::where('type', 'inward')
            ->where('is_cancelled', false)
            ->with(['material', 'lot', 'performer'])
            ->orderByDesc('id')
            ->take(8)
            ->get()
            ->map(function ($txn) {
                return [
                    'transaction_id' => $txn->transaction_id,
                    'material' => $txn->material?->name ?? 'Unknown',
                    'code' => $txn->material?->code ?? '-',
                    'lot' => $txn->lot?->lot_number ?? '-',
                    'quantity' => (float) $txn->quantity,
                    'unit' => $txn->material?->unit ?? '',
                    'by' => $txn->performer?->name ?? '-',
                    'at' => $txn->created_at?->format('d M Y H:i') ?? '-',
                ];
            })
            ->toArray();
    }

    private function getLowStockMaterials(): array
    {
        return Material::where('is_active', true)
            ->where('reorder_level', '>', 0)
            ->with(['lots', 'category', 'subcategory'])
            ->get()
            ->filter(function ($mat) {
                return $mat->total_stock <= $mat->reorder_level;
            })
            ->map(function ($mat) {
                return [
                    'id' => $mat->id,
                    'code' => $mat->code,
                    'name' => $mat->name,
                    'category' => $mat->categoryLabel(),
                    'unit' => $mat->unit,
                    'swg_gauge' => $mat->swg_gauge,
                    'current_stock' => $mat->total_stock,
                    'reorder_level' => $mat->reorder_level,
                    'deficit' => max(0, $mat->reorder_level - $mat->total_stock),
                ];
            })
            ->values()
            ->toArray();
    }

    private function getPendingJobs(): array
    {
        return Motor::whereNotIn('status', ['DISPATCHED', 'CANCELLED'])
            ->with(['customer', 'jobCard.dismantlingTechnician', 'location', 'jobType'])
            ->orderBy('received_date', 'asc')
            ->take(10)
            ->get()
            ->map(function ($motor) {
                $daysPending = (int) now()->diffInDays($motor->received_date);
                return [
                    'motor_id' => $motor->motor_id,
                    'customer' => $motor->customer?->name,
                    'make' => $motor->make,
                    'rating' => $motor->rating_hp ? "{$motor->rating_hp} HP" : ($motor->rating_kw ? "{$motor->rating_kw} kW" : '-'),
                    'job_type' => $motor->jobTypeLabel(),
                    'status' => $motor->status,
                    'location' => $motor->location?->name ?? 'Unassigned',
                    'days_pending' => $daysPending,
                    'promised_date' => $motor->promised_date?->format('d M Y'),
                    'overdue' => $motor->promised_date ? $motor->promised_date->lt(today()) : $daysPending > 14,
                    'received_date' => $motor->received_date->format('d M Y'),
                ];
            })
            ->toArray();
    }

    private function getCopperStockBySwg(): array
    {
        return Material::copper()
            ->where('is_active', true)
            ->with('lots')
            ->orderBy('swg_gauge')
            ->get()
            ->map(function ($mat) {
                return [
                    'swg' => $mat->swg_gauge ?? $mat->name,
                    'stock' => $mat->total_stock,
                    'unit' => $mat->unit,
                    'reorder' => (float) ($mat->reorder_level ?? 0),
                    'min_stock' => (float) ($mat->min_stock_level ?? 0),
                    'max_stock' => (float) ($mat->max_stock_level ?? 0),
                ];
            })
            ->toArray();
    }
}
