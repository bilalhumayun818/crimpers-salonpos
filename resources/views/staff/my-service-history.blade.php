@extends('layouts.app')
@section('title', 'My Service History')

@section('content')
<div style="max-width:1100px;margin:0 auto;">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px;">
        <div>
            <h1 style="margin:0;color:#18181b;font-size:1.5rem;font-weight:800;">My Service History</h1>
            <p style="margin:5px 0 0;color:#64748b;">Services recorded for {{ $staff->name }}.</p>
        </div>
        <a href="{{ route('pos.index') }}" style="padding:10px 14px;border-radius:10px;background:#18181b;color:#fff;text-decoration:none;font-weight:700;">Back to POS</a>
    </div>

    <div style="overflow-x:auto;background:#fff;border:1px solid #e2e8f0;border-radius:14px;">
        @if($serviceHistory->count())
            <table style="width:100%;border-collapse:collapse;min-width:680px;">
                <thead>
                    <tr style="background:#f8fafc;text-align:left;">
                        <th style="padding:12px;">Date</th>
                        <th style="padding:12px;">Invoice</th>
                        <th style="padding:12px;">Customer</th>
                        <th style="padding:12px;">Services</th>
                        <th style="padding:12px;text-align:right;">Service Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($serviceHistory as $invoice)
                        @php
                            $serviceItems = $invoice->items->filter(fn ($item) => in_array(
                                $item->itemizable_type,
                                [\App\Models\Service::class, \App\Models\ServicePackage::class],
                                true
                            ));
                        @endphp
                        <tr style="border-top:1px solid #e2e8f0;vertical-align:top;">
                            <td style="padding:12px;">{{ $invoice->created_at?->format('M d, Y') }}</td>
                            <td style="padding:12px;">{{ $invoice->invoice_no }}</td>
                            <td style="padding:12px;">{{ $invoice->customer?->name ?? $invoice->customer_name ?? 'Walk-in Customer' }}</td>
                            <td style="padding:12px;">
                                @foreach($serviceItems as $item)
                                    <div>
                                        {{ $item->itemizable_type === \App\Models\ServicePackage::class ? 'Package: ' : '' }}
                                        {{ $item->itemizable?->name ?? $item->custom_name ?? 'Service' }}
                                        <span style="color:#64748b;">× {{ $item->quantity }}</span>
                                    </div>
                                @endforeach
                            </td>
                            <td style="padding:12px;text-align:right;white-space:nowrap;">Rs {{ number_format((float) $serviceItems->sum('subtotal'), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div style="padding:12px 16px;">{{ $serviceHistory->links() }}</div>
        @else
            <p style="margin:0;padding:24px;color:#64748b;">No service history recorded for you yet.</p>
        @endif
    </div>
</div>
@endsection
