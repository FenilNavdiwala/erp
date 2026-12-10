@extends('layout.app')

@section('title', 'Test Configuration')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Mandatory Test Configuration</h1>
        <p class="page-subtitle">Configure which electrical/mechanical tests are mandatory for each job type</p>
    </div>
</div>

<form action="{{ route('test-configs.update') }}" method="POST">
    @csrf
    @method('PUT')

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
        @foreach($jobTypes as $jobType)
            <div class="erp-card" style="margin-bottom: 0;">
                <div class="card-header-custom">
                    <div class="card-title-custom">
                        <i class="fa-solid fa-microscope" style="color: var(--primary);"></i>
                        {{ strtoupper($jobType) }} Jobs
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th>Test Parameter</th>
                                <th style="text-align:center;">Mandatory</th>
                                <th style="text-align:center;">Active</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(($configs[$jobType] ?? collect()) as $cfg)
                                <tr>
                                    <td>
                                        <input type="hidden" name="configs[{{ $cfg->id }}][id]" value="{{ $cfg->id }}">
                                        <strong>{{ $cfg->label }}</strong>
                                        <div class="mono" style="font-size: 0.7rem; color: var(--text-muted);">{{ $cfg->field_name }}</div>
                                    </td>
                                    <td style="text-align:center;">
                                        <input type="checkbox" name="configs[{{ $cfg->id }}][is_mandatory]" value="1" {{ $cfg->is_mandatory ? 'checked' : '' }}>
                                    </td>
                                    <td style="text-align:center;">
                                        <input type="checkbox" name="configs[{{ $cfg->id }}][is_active]" value="1" {{ $cfg->is_active ? 'checked' : '' }}>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>

    <div style="margin-top: 20px; display: flex; justify-content: flex-end;">
        <button type="submit" class="btn-erp btn-erp-primary">
            <i class="fa-solid fa-floppy-disk"></i> Save Test Configuration
        </button>
    </div>
</form>
@endsection
