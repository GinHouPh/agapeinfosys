<?php

namespace App\Services\Crm;

use App\Enums\Crm\CrmLeadStatus;
use App\Enums\Crm\CrmPriority;
use App\Models\ContactMessage;
use App\Models\Crm\CrmLead;
use App\Models\FormSubmission;
use Illuminate\Http\Request;

class CrmLeadCaptureService
{
    public function __construct(private readonly CrmAutomationService $automation) {}

    public function captureFromContactMessage(ContactMessage $message, ?Request $request = null): CrmLead
    {
        $existing = CrmLead::query()
            ->where('email', $message->email)
            ->whereNotIn('status', [CrmLeadStatus::Converted->value, CrmLeadStatus::Lost->value])
            ->first();

        if ($existing) {
            $existing->update([
                'contact_message_id' => $existing->contact_message_id ?? $message->id,
                'requirements' => trim(($existing->requirements ? $existing->requirements."\n\n" : '')."[Contact Form] {$message->subject}: {$message->message}"),
            ]);

            return $existing;
        }

        [$firstName, $lastName] = $this->splitName($message->name);

        $lead = CrmLead::query()->create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'company_name' => $message->company,
            'email' => $message->email,
            'phone' => $message->phone,
            'source' => 'contact_form',
            'source_details' => $message->subject,
            'status' => CrmLeadStatus::New,
            'priority' => CrmPriority::Medium,
            'score' => 25,
            'contact_message_id' => $message->id,
            'requirements' => $message->message,
            'utm_source' => $request?->query('utm_source'),
            'utm_medium' => $request?->query('utm_medium'),
            'utm_campaign' => $request?->query('utm_campaign'),
            'landing_page' => $request?->headers->get('referer'),
        ]);

        $this->automation->handleLeadCreated($lead);

        return $lead;
    }

    public function captureFromFormSubmission(FormSubmission $submission, ?Request $request = null): ?CrmLead
    {
        $answers = $submission->answers ?? [];
        $email = $this->findFirstValue($answers, ['email', 'work_email', 'contact_email']);
        $name = $this->findFirstValue($answers, ['name', 'full_name', 'contact_name', 'client_name']) ?: 'Website Inquiry';
        $phone = $this->findFirstValue($answers, ['phone', 'mobile', 'whatsapp', 'telephone']);
        $company = $this->findFirstValue($answers, ['company', 'company_name', 'organization']);

        if ($email) {
            $existing = CrmLead::query()
                ->where('email', $email)
                ->whereNotIn('status', [CrmLeadStatus::Converted->value, CrmLeadStatus::Lost->value])
                ->first();

            if ($existing) {
                $existing->update([
                    'form_submission_id' => $existing->form_submission_id ?? $submission->id,
                ]);

                return $existing;
            }
        }

        [$firstName, $lastName] = $this->splitName((string) $name);

        $lead = CrmLead::query()->create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'company_name' => $company,
            'email' => $email,
            'phone' => $phone,
            'source' => 'website_form',
            'source_details' => $submission->form?->title ?? $submission->reference,
            'status' => CrmLeadStatus::New,
            'priority' => CrmPriority::High,
            'score' => 40,
            'form_submission_id' => $submission->id,
            'landing_page' => $submission->page_url,
            'utm_source' => $request?->query('utm_source'),
            'utm_medium' => $request?->query('utm_medium'),
            'utm_campaign' => $request?->query('utm_campaign'),
            'requirements' => "Form Reference: {$submission->reference}",
        ]);

        $this->automation->handleLeadCreated($lead);

        return $lead;
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2);

        return [$parts[0] ?: 'Lead', $parts[1] ?? null];
    }

    /**
     * @param  array<string, mixed>  $answers
     * @param  list<string>  $keys
     */
    private function findFirstValue(array $answers, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (! empty($answers[$key]) && is_scalar($answers[$key])) {
                return (string) $answers[$key];
            }
        }

        foreach ($answers as $k => $v) {
            if (! is_scalar($v) || trim((string) $v) === '') {
                continue;
            }

            foreach ($keys as $needle) {
                if (str_contains(strtolower((string) $k), $needle)) {
                    return (string) $v;
                }
            }
        }

        return null;
    }
}
