<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmContract;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmDocument;
use App\Models\Crm\CrmProject;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrmDocumentController extends Controller
{
    public function index(Request $request): View
    {
        $category = trim((string) $request->query('category', ''));

        $documents = CrmDocument::query()
            ->with(['company', 'project', 'uploader'])
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.crm.documents.index', [
            'documents' => $documents,
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'projects' => CrmProject::query()->orderByDesc('id')->get(['id', 'name', 'project_code']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title', 'deal_code']),
            'contracts' => CrmContract::query()->orderByDesc('id')->get(['id', 'title', 'contract_number']),
            'category' => $category,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:60'],
            'visibility' => ['required', 'in:internal,client_shared'],
            'company_id' => ['nullable', 'exists:crm_companies,id'],
            'contact_id' => ['nullable', 'exists:crm_contacts,id'],
            'project_id' => ['nullable', 'exists:crm_projects,id'],
            'deal_id' => ['nullable', 'exists:crm_deals,id'],
            'contract_id' => ['nullable', 'exists:crm_contracts,id'],
            'file' => [
                'required',
                'file',
                'max:20480',
                'mimes:pdf,doc,docx,xls,xlsx,csv,txt,png,jpg,jpeg,webp,zip',
            ],
        ]);

        $file = $request->file('file');
        $path = $file->store('crm/documents', 'local');

        CrmDocument::query()->create([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'visibility' => $validated['visibility'],
            'company_id' => $validated['company_id'] ?? null,
            'contact_id' => $validated['contact_id'] ?? null,
            'project_id' => $validated['project_id'] ?? null,
            'deal_id' => $validated['deal_id'] ?? null,
            'contract_id' => $validated['contract_id'] ?? null,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'uploaded_by' => auth()->id(),
        ]);

        return back()->with('status', 'Document uploaded.');
    }

    public function download(CrmDocument $document): StreamedResponse
    {
        $disk = Storage::disk('local')->exists($document->file_path) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($document->file_path), 404);

        return Storage::disk($disk)->download($document->file_path, $document->file_name);
    }

    public function destroy(CrmDocument $document): RedirectResponse
    {
        Storage::disk('local')->delete($document->file_path);
        Storage::disk('public')->delete($document->file_path);
        $document->delete();

        return back()->with('status', 'Document deleted.');
    }
}
