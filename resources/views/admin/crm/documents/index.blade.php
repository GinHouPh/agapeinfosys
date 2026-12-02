@extends('layouts.admin')

@section('title', 'CRM Documents')
@section('heading', 'Document Repository')

@section('content')
    <form action="{{ route('admin.crm.documents.store') }}" method="POST" enctype="multipart/form-data" class="admin-card mb-6 space-y-4">
        @csrf
        <h2 class="text-lg text-white">Upload Document</h2>
        <div class="grid gap-3 sm:grid-cols-5">
            <input type="text" name="title" required placeholder="Document title" class="input">
            <select name="category" class="input">
                @foreach (['client_document', 'contract', 'proposal', 'quotation', 'invoice', 'project_document', 'internal'] as $opt)
                    <option value="{{ $opt }}">{{ ucfirst(str_replace('_', ' ', $opt)) }}</option>
                @endforeach
            </select>
            <select name="visibility" class="input">
                <option value="internal">Internal Only</option>
                <option value="client_shared">Client Shared</option>
            </select>
            <select name="company_id" class="input">
                <option value="">Company (optional)</option>
                @foreach ($companies as $company)
                    <option value="{{ $company->id }}">{{ $company->name }}</option>
                @endforeach
            </select>
            <input type="file" name="file" required class="input">
        </div>
        <button type="submit" class="tag border-accent text-accent">+ Upload Document</button>
    </form>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th>Category</th>
                        <th>Company / Project</th>
                        <th>Visibility</th>
                        <th>Size</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $doc)
                        <tr>
                            <td>
                                <span class="text-white">{{ $doc->title }}</span>
                                <span class="block text-xs text-muted">{{ $doc->file_name }}</span>
                            </td>
                            <td class="text-muted">{{ ucfirst(str_replace('_', ' ', $doc->category)) }}</td>
                            <td class="text-muted">{{ $doc->company?->name ?? $doc->project?->name ?? '—' }}</td>
                            <td><span class="tag">{{ ucfirst(str_replace('_', ' ', $doc->visibility)) }}</span></td>
                            <td class="text-muted">{{ number_format($doc->file_size / 1024, 1) }} KB</td>
                            <td class="text-right">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('admin.crm.documents.download', $doc) }}" class="text-xs text-accent uppercase">Download</a>
                                    <form action="{{ route('admin.crm.documents.destroy', $doc) }}" method="POST" onsubmit="return confirm('Delete document?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs text-muted uppercase hover:text-accent">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-muted">No documents uploaded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $documents->links('partials.pagination') }}
@endsection
