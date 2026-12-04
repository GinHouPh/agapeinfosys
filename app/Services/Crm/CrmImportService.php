<?php

namespace App\Services\Crm;

use App\Enums\Crm\CrmLeadStatus;
use App\Enums\Crm\CrmPriority;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmLead;
use Illuminate\Http\UploadedFile;

class CrmImportService
{
    /**
     * @return array{imported: int, skipped: int}
     */
    public function importCsv(UploadedFile $file, string $targetType): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (! $handle) {
            return ['imported' => 0, 'skipped' => 0];
        }

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);

            return ['imported' => 0, 'skipped' => 0];
        }

        $columns = array_map(fn ($col): string => strtolower(trim((string) $col)), $header);
        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($columns)) {
                $skipped++;

                continue;
            }

            $data = array_combine($columns, $row);
            $firstName = trim((string) ($data['first_name'] ?? $data['name'] ?? ''));
            $email = trim((string) ($data['email'] ?? ''));

            if ($firstName === '' && $email === '') {
                $skipped++;

                continue;
            }

            if ($targetType === 'contacts') {
                if ($email !== '' && CrmContact::query()->where('email', $email)->exists()) {
                    $skipped++;

                    continue;
                }

                CrmContact::query()->create([
                    'first_name' => $firstName ?: 'Contact',
                    'last_name' => trim((string) ($data['last_name'] ?? '')) ?: null,
                    'email' => $email ?: null,
                    'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
                    'designation' => trim((string) ($data['designation'] ?? '')) ?: null,
                    'contact_type' => 'prospect',
                    'status' => 'active',
                ]);
                $imported++;
            } else {
                if ($email !== '' && CrmLead::query()->where('email', $email)->exists()) {
                    $skipped++;

                    continue;
                }

                CrmLead::query()->create([
                    'first_name' => $firstName ?: 'Lead',
                    'last_name' => trim((string) ($data['last_name'] ?? '')) ?: null,
                    'company_name' => trim((string) ($data['company_name'] ?? $data['company'] ?? '')) ?: null,
                    'email' => $email ?: null,
                    'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
                    'source' => trim((string) ($data['source'] ?? 'csv_import')) ?: 'csv_import',
                    'interested_service' => trim((string) ($data['interested_service'] ?? $data['service'] ?? '')) ?: null,
                    'status' => CrmLeadStatus::New,
                    'priority' => CrmPriority::Medium,
                ]);
                $imported++;
            }
        }

        fclose($handle);

        return ['imported' => $imported, 'skipped' => $skipped];
    }
}
