<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Services\Crm\CrmImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CrmImportController extends Controller
{
    public function __construct(private readonly CrmImportService $importer) {}

    public function index(): View
    {
        return view('admin.crm.import.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', 'in:leads,contacts'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $result = $this->importer->importCsv($request->file('file'), $validated['target_type']);

        return back()->with('status', "Import complete: {$result['imported']} imported, {$result['skipped']} skipped.");
    }
}
