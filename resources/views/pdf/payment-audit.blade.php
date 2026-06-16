<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('Payment Audit Report') }}</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; margin-bottom: 25px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; vertical-align: top; }
        th { background-color: #f4f4f4; }
        h2 { text-align: center; margin-bottom: 5px; }
        h3 { margin-top: 20px; margin-bottom: 5px; font-size: 14px; }
        .meta { text-align: center; margin-bottom: 20px; color: #666; }
    </style>
</head>
<body>
    <div style="text-align: center; margin-bottom: 20px;">
        <img src="data:image/webp;base64,{{ base64_encode(file_get_contents(public_path('assets/icons/brandmark-vert.webp'))) }}" alt="{{ __('Bourgo Arena Logo') }}" style="height: 48px; margin-bottom: 15px;">
        <h2 style="margin-top: 0;">{{ __('Payment Audit Report') }}</h2>
        <p class="meta">{{ __('Generated on:') }} {{ $generatedAt->format('Y-m-d H:i:s') }}</p>
    </div>

    @forelse($sections as $type => $rows)
        @php
            $label = match ($type) {
                'konnect' => __('Konnect Gateway'),
                'manual' => __('Dashboard Confirmations'),
                'loyalty' => __('Loyalty Points'),
                default => ucfirst($type),
            };
        @endphp

        <h3>{{ $label }} ({{ $rows->count() }})</h3>

        @if($type === 'loyalty')
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Member') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Item') }}</th>
                        <th>{{ __('Amount') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Reference') }}</th>
                        <th>{{ __('Created At') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row->member?->name ?? __('Unknown') }}</td>
                            <td>{{ $row->member?->email ?? '—' }}</td>
                            <td>{{ __(ucfirst($row->type)) }}</td>
                            <td>{{ $row->reservation?->activity?->title ?? $row->subscription?->plan?->name ?? '—' }}</td>
                            <td>{{ number_format((float) $row->amount, 3) }} {{ __('TND') }}</td>
                            <td>{{ __(ucfirst($row->status)) }}</td>
                            <td>{{ $row->payment_reference ?? '—' }}</td>
                            <td>{{ $row->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Transaction ID') }}</th>
                        <th>{{ __('User') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Amount') }}</th>
                        <th>{{ __('Gateway') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Created At') }}</th>
                        <th>{{ __('IP Address') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row->transaction_id }}</td>
                            <td>{{ $row->user?->name ?? __('Guest') }}</td>
                            <td>{{ $row->user?->email ?? '—' }}</td>
                            <td>{{ number_format((float) $row->amount, 3) }} {{ __('TND') }}</td>
                            <td>{{ __($row->payment_gateway) }}</td>
                            <td>{{ __(ucfirst($row->transaction_status)) }}</td>
                            <td>{{ $row->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>{{ $row->ip_address ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @empty
        <p>{{ __('No payment types selected.') }}</p>
    @endforelse
</body>
</html>
