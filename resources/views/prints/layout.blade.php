<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>@yield('title') — {{ config('erp.company_name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; margin: 0; background: #f8fafc; }
        .toolbar { padding: 12px 16px; background: #0f172a; }
        .toolbar a, .toolbar button { background: #fff; border: 0; border-radius: 6px; padding: 8px 12px; font-weight: 700; cursor: pointer; margin-right: 8px; text-decoration: none; color: #0f172a; }
        .sheet { max-width: 800px; margin: 16px auto; background: #fff; padding: 28px; }
        h1 { margin: 0; font-size: 22px; }
        .sub { color: #64748b; font-size: 12px; }
        .row { display: flex; justify-content: space-between; gap: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #e2e8f0; padding: 8px; text-align: left; font-size: 13px; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
        .meta { margin-top: 16px; font-size: 13px; line-height: 1.5; }
        .sign { margin-top: 36px; display: flex; justify-content: space-between; }
        .sign div { width: 40%; border-top: 1px solid #94a3b8; padding-top: 6px; font-size: 12px; }
        @media print { .toolbar { display: none; } body { background: #fff; } .sheet { margin: 0; max-width: none; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print</button>
        <a href="javascript:history.back()">Back</a>
    </div>
    <div class="sheet">
        <div class="row">
            <div>
                <h1>{{ config('erp.company_name') }}</h1>
                <div class="sub">{{ config('erp.company_address') }}</div>
                @if(config('erp.company_phone'))<div class="sub">Phone: {{ config('erp.company_phone') }}</div>@endif
                <div class="sub">GSTIN: {{ config('erp.company_gstin') ?: '—' }}</div>
            </div>
            <div style="text-align:right">
                <div style="font-size:18px;font-weight:800">@yield('doc')</div>
                <div class="sub">@yield('docno')</div>
            </div>
        </div>
        @yield('body')
    </div>
</body>
</html>
