<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Country;
use App\Models\Customer;
use App\Models\State;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Customer::with(['country', 'stateRelation', 'cityRelation'])->orderByDesc('id');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
                    ->orWhere('contact_person', 'like', "%{$s}%")
                    ->orWhere('gst_number', 'like', "%{$s}%")
                    ->orWhere('vendor_code', 'like', "%{$s}%")
                    ->orWhereHas('cityRelation', function ($cq) use ($s) {
                        $cq->where('name', 'like', "%{$s}%");
                    })
                    ->orWhereHas('stateRelation', function ($sq) use ($s) {
                        $sq->where('name', 'like', "%{$s}%");
                    })
                    ->orWhereHas('country', function ($coq) use ($s) {
                        $coq->where('name', 'like', "%{$s}%");
                    });
            });
        }

        $statusFilter = $request->input('status', 'active');
        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }
        // if $statusFilter === 'all', no condition applied

        $customers = $query->paginate(25);
        $countries = Country::orderBy('name')->get();

        if ($request->wantsJson()) {
            return response()->json($customers);
        }

        return view('customers.index', compact('customers', 'countries'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'state_id' => ['nullable', 'exists:states,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'vendor_code' => ['nullable', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ]);

        // Auto-generate Code: CUST-0001
        $latestId = Customer::max('id') ?? 0;
        $data['code'] = 'CUST-' . str_pad($latestId + 1, 4, '0', STR_PAD_LEFT);
        $data['created_by'] = Auth::id();
        $data['is_active'] = $request->boolean('is_active', true);

        $customer = Customer::create($data);

        AuditService::log(
            action: 'create',
            module: 'customers',
            recordType: Customer::class,
            recordId: $customer->id,
            newValues: $customer->toArray()
        );

        return response()->json([
            'message' => 'Customer created successfully.',
            'customer' => $customer->load('country', 'stateRelation', 'cityRelation'),
        ], 201);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'state_id' => ['nullable', 'exists:states,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'vendor_code' => ['nullable', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ]);

        $oldValues = $customer->toArray();
        $customer->update($data);

        AuditService::log(
            action: 'update',
            module: 'customers',
            recordType: Customer::class,
            recordId: $customer->id,
            oldValues: $oldValues,
            newValues: $customer->toArray()
        );

        return response()->json([
            'message' => 'Customer updated successfully.',
            'customer' => $customer->load('country', 'stateRelation', 'cityRelation'),
        ]);
    }

    public function toggleStatus(Customer $customer): JsonResponse
    {
        $oldStatus = $customer->is_active;
        $customer->is_active = !$customer->is_active;
        $customer->save();

        AuditService::log(
            action: 'toggle_status',
            module: 'customers',
            recordType: Customer::class,
            recordId: $customer->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $customer->is_active]
        );

        return response()->json([
            'message' => 'Customer status updated successfully.',
            'is_active' => $customer->is_active,
        ]);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        if ($customer->motors()->exists() || $customer->quotations()->exists() || $customer->invoices()->exists()) {
            return response()->json([
                'message' => 'This customer has motors, quotations, or invoices and cannot be deleted.',
            ], 422);
        }

        $oldValues = $customer->toArray();
        $customerId = $customer->id;
        $customer->delete();

        AuditService::log(
            action: 'delete',
            module: 'customers',
            recordType: Customer::class,
            recordId: $customerId,
            oldValues: $oldValues
        );

        return response()->json([
            'message' => 'Customer deleted successfully.',
        ]);
    }

    public function print(Customer $customer): View
    {
        $customer->load(['country', 'stateRelation', 'cityRelation']);

        return view('prints.customer', compact('customer'));
    }

    public function history(Customer $customer): View
    {
        $customer->load(['motors.jobCard', 'motors.dispatch', 'quotations', 'invoices.payments']);
        $motors = $customer->motors()->with(['jobCard', 'dispatch'])->orderByDesc('id')->get();
        $invoices = $customer->invoices()->with('payments')->orderByDesc('id')->get();
        $outstanding = round($invoices->where('status', '!=', 'cancelled')->sum(fn ($invoice) => $invoice->balance()), 2);

        return view('customers.history', compact('customer', 'motors', 'invoices', 'outstanding'));
    }
}
