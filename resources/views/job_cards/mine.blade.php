@extends('layout.app')
@section('title', 'My jobs')
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $canSeeAll ? 'Open jobs' : 'My jobs' }}</h1>
        <p class="page-subtitle">{{ $canSeeAll ? 'Assign a lead technician on the job card. Technicians see only jobs assigned to them.' : 'Jobs assigned to you as lead technician, dismantling technician, or process technician.' }}</p>
    </div>
    @if($canSeeAll)
        <a href="{{ route('job-cards.mine', ['mine' => 1]) }}" class="btn-erp btn-erp-secondary">Only my jobs</a>
    @endif
</div>
<div class="erp-card">
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead><tr><th>Job</th><th>Motor</th><th>Customer</th><th>Stage</th><th>Promised</th><th>Assigned to</th></tr></thead>
            @if($jobCards->isNotEmpty())
            <tbody>
                @foreach($jobCards as $job)
                    <tr>
                        <td><a href="{{ route('job-cards.show', $job) }}">{{ $job->job_id }}</a></td>
                        <td>{{ $job->motor?->motor_id }}</td>
                        <td>{{ $job->motor?->customer?->name }}</td>
                        <td>{{ str_replace('_', ' ', $job->motor?->status ?? $job->status) }}</td>
                        <td>{{ $job->motor?->promised_date?->format('d/m/Y') ?: '—' }}</td>
                        <td>{{ $job->assignedTechnician?->name ?: ($job->dismantlingTechnician?->name ?: 'Unassigned') }}</td>
                    </tr>
                @endforeach
            </tbody>
            @endif
        </table>
    </div>
    @if($jobCards->isEmpty())
        <p class="erp-table-empty">No jobs in this queue. A supervisor can set the lead technician on the job card.</p>
    @endif
    <div style="margin-top:16px">{{ $jobCards->links() }}</div>
</div>
@endsection
