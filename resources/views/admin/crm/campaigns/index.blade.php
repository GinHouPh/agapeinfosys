@extends('layouts.admin')

@section('title', 'Marketing Campaigns')
@section('heading', 'Marketing Campaigns')

@section('content')
    <div class="mb-6 flex justify-end">
        <a href="{{ route('admin.crm.campaigns.create') }}" class="tag border-accent text-accent">+ New Campaign</a>
    </div>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Campaign</th>
                        <th>Type</th>
                        <th>Budget</th>
                        <th>Leads</th>
                        <th>Qualified</th>
                        <th>Converted</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($campaigns as $campaign)
                        <tr>
                            <td>
                                <span class="text-white">{{ $campaign->name }}</span>
                                <span class="block font-mono text-xs text-muted">{{ $campaign->code }}</span>
                            </td>
                            <td class="text-muted">{{ ucfirst(str_replace('_', ' ', $campaign->type)) }}</td>
                            <td class="text-white">{{ number_format((float) $campaign->budget, 2) }}</td>
                            <td class="text-white">{{ $campaign->leads_count }}</td>
                            <td class="text-white">{{ $campaign->qualified_leads_count }}</td>
                            <td class="text-white">{{ $campaign->converted_leads_count }}</td>
                            <td><span class="badge {{ $campaign->status === 'active' ? 'badge--on' : 'badge--off' }}">{{ ucfirst($campaign->status) }}</span></td>
                            <td class="text-right">
                                <a href="{{ route('admin.crm.campaigns.edit', $campaign) }}" class="text-xs tracking-[0.16em] text-accent uppercase">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-muted">No campaigns yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $campaigns->links('partials.pagination') }}
@endsection
