@extends('layout.app')

@section('title', 'Finished Stock')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Finished Motors Store</h1>
        <p class="page-subtitle">Motors that passed electrical testing, currently staged for customer outward dispatch</p>
    </div>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Motor ID</th>
                    <th>Customer</th>
                    <th>Make & Specs</th>
                    <th>Status</th>
                    <th>Current Bay</th>
                    <th>Passed Date</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($finishedMotors as $motor)
                    <tr>
                        <td class="mono">
                            <a href="{{ url('/motors/' . $motor->id) }}" style="font-weight: 700; color: var(--primary); text-decoration: none;">
                                {{ $motor->motor_id }}
                            </a>
                        </td>
                        <td>{{ $motor->customer->name ?? '—' }}</td>
                        <td>{{ $motor->make }} {{ $motor->model }} • {{ $motor->rating_hp ? $motor->rating_hp . ' HP' : '' }}</td>
                        <td>
                            <span class="badge-status status-{{ $motor->status }}">
                                {{ str_replace('_', ' ', $motor->status) }}
                            </span>
                        </td>
                        <td>{{ $motor->location->name ?? 'Finished Store' }}</td>
                        <td>{{ $motor->testRecords->first()?->tested_at?->format('d/m/Y') ?? '—' }}</td>
                        <td style="text-align: right;">
                            @if($motor->status === 'FINISHED')
                                <form action="{{ route('finished-stock.mark-ready', $motor->id) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="btn-erp btn-erp-primary btn-erp-sm">
                                        <i class="fa-solid fa-check"></i> Mark Ready for Dispatch
                                    </button>
                                </form>
                            @else
                                <a href="{{ url('/dispatch') }}" class="btn-erp btn-erp-secondary btn-erp-sm">
                                    <i class="fa-solid fa-truck-fast"></i> Proceed to Dispatch
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $finishedMotors->links() }}
    </div>
</div>
@endsection
