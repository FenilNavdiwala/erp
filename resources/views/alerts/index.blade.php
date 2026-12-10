@extends('layout.app')
@section('title', 'Alerts')
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Workshop alerts</h1>
        <p class="page-subtitle">Low stock, missed promised dates, and motors ready for dispatch. Email is sent with each new alert. SMS is sent when SMS_WEBHOOK_URL is set.</p>
    </div>
    <form method="POST" action="{{ route('alerts.read-all') }}">@csrf<button class="btn-erp btn-erp-secondary" type="submit">Mark all read</button></form>
</div>
<div class="erp-card">
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead><tr><th>When</th><th>Alert</th><th></th></tr></thead>
            <tbody>
                @forelse($alerts as $alert)
                    <tr>
                        <td>{{ $alert->created_at?->format('d/m/Y H:i') }}</td>
                        <td>
                            <strong>{{ $alert->title }}</strong>
                            @if(!$alert->read_at)<span class="badge-status status-REWORK">New</span>@endif
                            <div style="color:#64748b;font-size:0.85rem;">{{ $alert->body }}</div>
                        </td>
                        <td>
                            @if(!$alert->read_at)
                                <form method="POST" action="{{ route('alerts.read', $alert) }}">@csrf<button class="btn-erp btn-erp-secondary btn-erp-sm" type="submit">Open</button></form>
                            @elseif($alert->link)
                                <a href="{{ $alert->link }}">View</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3">No alerts.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px">{{ $alerts->links() }}</div>
</div>
@endsection
