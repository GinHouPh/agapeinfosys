@extends('layouts.admin')

@section('title', 'Email Templates')
@section('heading', 'CRM Email Templates')

@section('content')
    <form action="{{ route('admin.crm.email-templates.store') }}" method="POST" class="admin-card mb-6 space-y-4">
        @csrf
        <h2 class="text-lg text-white">New Email Template</h2>
        <div class="grid gap-3 sm:grid-cols-3">
            <input type="text" name="name" required placeholder="Template Name" class="input">
            <input type="text" name="category" required placeholder="Category (leads, invoices…)" value="general" class="input">
            <input type="text" name="subject" required placeholder="Email Subject" class="input">
        </div>
        <textarea name="body" rows="4" required placeholder="Template body…" class="input"></textarea>
        <button type="submit" class="tag border-accent text-accent">+ Save Template</button>
    </form>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Subject</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($templates as $template)
                        <tr>
                            <td class="text-white">{{ $template->name }}</td>
                            <td class="text-muted">{{ $template->category }}</td>
                            <td class="text-body">{{ $template->subject }}</td>
                            <td class="text-right">
                                <form action="{{ route('admin.crm.email-templates.destroy', $template) }}" method="POST" onsubmit="return confirm('Delete template?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-muted uppercase hover:text-accent">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-10 text-center text-muted">No templates yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
