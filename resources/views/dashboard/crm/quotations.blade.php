@extends('layouts.app')

@section('title', 'My Quotations')

@section('content')
    @include('dashboard.partials.nav', [
        'title' => 'My Quotations',
        'lead' => 'Review service quotations prepared for your account and accept or decline them online.',
    ])

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Quotation #</th>
                        <th>Date</th>
                        <th>Valid Until</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($quotations as $quotation)
                        <tr>
                            <td class="font-mono text-white">{{ $quotation->quotation_number }}</td>
                            <td class="text-muted">{{ $quotation->quotation_date->format('d M Y') }}</td>
                            <td class="text-muted">{{ $quotation->valid_until?->format('d M Y') ?? '—' }}</td>
                            <td class="text-white">{{ $quotation->currency }} {{ number_format((float) $quotation->total, 2) }}</td>
                            <td><span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span></td>
                            <td class="text-right"><a href="{{ route('dashboard.crm.quotations.show', $quotation) }}" class="text-xs text-accent uppercase">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-muted">No quotations found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $quotations->links('partials.pagination') }}
    </div>
@endsection
