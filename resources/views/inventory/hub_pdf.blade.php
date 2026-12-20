<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Material Inventory Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        p { margin: 0 0 12px; color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        th { background: #0f172a; color: #fff; }
        .low { color: #b45309; font-weight: bold; }
        .out { color: #b91c1c; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Kranti Engineers — Material Inventory</h1>
    <p>Generated {{ $generatedAt }}</p>
    <table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Material</th>
                <th>Specification</th>
                <th>Unit</th>
                <th>Opening</th>
                <th>Received</th>
                <th>Issued</th>
                <th>Available</th>
                <th>Min</th>
                @if($canSeeRates)
                    <th>Unit Price</th>
                    <th>Value</th>
                @endif
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                <tr>
                    <td>{{ $row['code'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['specification'] }}</td>
                    <td>{{ $row['unit'] }}</td>
                    <td>{{ number_format($row['opening_stock'], 3) }}</td>
                    <td>{{ number_format($row['received_quantity'], 3) }}</td>
                    <td>{{ number_format($row['issued_quantity'], 3) }}</td>
                    <td>{{ number_format($row['available_stock'], 3) }}</td>
                    <td>{{ number_format($row['minimum_stock'], 3) }}</td>
                    @if($canSeeRates)
                        <td>{{ number_format((float) $row['unit_price'], 2) }}</td>
                        <td>{{ number_format((float) $row['total_stock_value'], 2) }}</td>
                    @endif
                    <td class="{{ strtolower($row['stock_status']) }}">{{ $row['stock_status'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
