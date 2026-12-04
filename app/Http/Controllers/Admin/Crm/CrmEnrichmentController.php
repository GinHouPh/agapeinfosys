<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmLead;
use App\Services\Crm\CrmEnrichmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CrmEnrichmentController extends Controller
{
    public function __construct(private readonly CrmEnrichmentService $enrichment) {}

    public function enrich(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject_kind' => ['required', 'in:lead,company'],
            'subject_id' => ['required', 'integer'],
        ]);

        $record = $validated['subject_kind'] === 'lead'
            ? CrmLead::query()->findOrFail($validated['subject_id'])
            : CrmCompany::query()->findOrFail($validated['subject_id']);

        if (empty($record->website)) {
            return back()->with('error', 'Add a website URL before enriching.');
        }

        try {
            $meta = $this->enrichment->fetchWebsiteMetadata($record->website);
        } catch (\Throwable $e) {
            return back()->with('error', 'Website enrichment failed: '.$e->getMessage());
        }

        $summary = collect([
            $meta['title'] ? "Site Title: {$meta['title']}" : null,
            $meta['description'] ? "Description: {$meta['description']}" : null,
        ])->filter()->implode("\n");

        if ($summary !== '') {
            $record->update([
                'website' => $meta['url'],
                'notes' => trim(($record->notes ? $record->notes."\n\n" : '')."[Enriched]\n{$summary}"),
            ]);
        }

        return back()->with('status', 'Record enriched from website.');
    }
}
