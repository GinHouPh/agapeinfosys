<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmEmailTemplate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CrmEmailTemplateController extends Controller
{
    public function index(): View
    {
        $templates = CrmEmailTemplate::query()->orderBy('name')->paginate(20);

        return view('admin.crm.email-templates.index', compact('templates'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:60'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        CrmEmailTemplate::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'category' => $validated['category'],
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', 'Email template created.');
    }

    public function destroy(CrmEmailTemplate $template): RedirectResponse
    {
        $template->delete();

        return back()->with('status', 'Email template deleted.');
    }
}
