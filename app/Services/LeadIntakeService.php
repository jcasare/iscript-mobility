<?php

namespace App\Services;

use App\Enums\DocumentKind;
use App\Enums\LeadStatus;
use App\Models\Guarantor;
use App\Models\Lead;
use App\Models\LeadDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LeadIntakeService
{
    private readonly string $disk;

    public function __construct(?string $disk = null)
    {
        $this->disk = $disk ?? (string) config('uploads.documents_disk', 'local');
    }

    public static function default(): self
    {
        return new self;
    }

    /**
     * Create a bare lead from the public /apply form.
     *
     * @param  array<string, mixed>  $payload  Validated input.
     */
    public function createBasicLead(array $payload): Lead
    {
        $defaultCurrency = (string) config('branding.default_currency');

        return Lead::create([
            'name' => $payload['name'],
            'email' => $payload['email'] ?? null,
            'phone' => $payload['phone'],
            'lead_type' => $payload['lead_type'],
            'status' => LeadStatus::New->value,
            'source' => $payload['source'] ?? 'web',
            'region' => $payload['region'] ?? null,
            'occupation' => $payload['occupation'] ?? null,
            'monthly_income_minor' => $payload['monthly_income_minor'] ?? null,
            'monthly_income_currency' => $payload['monthly_income_currency'] ?? $defaultCurrency,
            'downpayment_minor' => $payload['downpayment_minor'] ?? null,
            'downpayment_currency' => $payload['downpayment_currency'] ?? $defaultCurrency,
            'emergency_contact_name' => $payload['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $payload['emergency_contact_phone'] ?? null,
            'vehicle_preference' => $payload['vehicle_preference'] ?? null,
            'vehicle_id' => $payload['vehicle_id'] ?? null,
            'notes' => $payload['notes'] ?? null,
        ]);
    }

    /**
     * Attach KYC artefacts to an existing lead. Also captures optional applicant occupation/income.
     *
     * @param  array{ signature_text: string, occupation?: ?string, monthly_income_minor?: ?int, downpayment_minor?: ?int, emergency_contact_name?: ?string, emergency_contact_phone?: ?string }  $payload
     * @param  array<string, UploadedFile|null>  $documents
     * @param  array<int, array{ label: string, file: UploadedFile|null }>  $extras
     * @param  array<int, array{
     *     name: string,
     *     phone: string,
     *     email?: ?string,
     *     address: string,
     *     occupation?: ?string,
     *     relationship?: ?string,
     *     signature_text: string,
     *     documents: array<string, UploadedFile|null>,
     *     extras?: array<int, array{ label: string, file: UploadedFile|null }>,
     * }>  $guarantors
     */
    public function attachKyc(Lead $lead, array $payload, array $documents, array $extras, array $guarantors): Lead
    {
        return DB::transaction(function () use ($lead, $payload, $documents, $extras, $guarantors) {
            $updates = [
                'signature_text' => $payload['signature_text'],
                'signed_at' => now(),
            ];
            if (! empty($payload['occupation'])) {
                $updates['occupation'] = $payload['occupation'];
            }
            if (isset($payload['monthly_income_minor']) && $payload['monthly_income_minor'] !== null && $payload['monthly_income_minor'] !== '') {
                $updates['monthly_income_minor'] = (int) $payload['monthly_income_minor'];
                $updates['monthly_income_currency'] = (string) config('branding.default_currency');
            }
            if (isset($payload['downpayment_minor']) && $payload['downpayment_minor'] !== null && $payload['downpayment_minor'] !== '') {
                $updates['downpayment_minor'] = (int) $payload['downpayment_minor'];
                $updates['downpayment_currency'] = (string) config('branding.default_currency');
            }
            if (! empty($payload['emergency_contact_name'])) {
                $updates['emergency_contact_name'] = $payload['emergency_contact_name'];
            }
            if (! empty($payload['emergency_contact_phone'])) {
                $updates['emergency_contact_phone'] = $payload['emergency_contact_phone'];
            }
            $lead->update($updates);

            foreach ($documents as $kind => $file) {
                if ($file instanceof UploadedFile) {
                    $stored = $this->storeFile($file, "leads/{$lead->id}/applicant/{$kind}");
                    LeadDocument::updateOrCreate(
                        ['lead_id' => $lead->id, 'kind' => $kind],
                        [
                            'disk' => $this->disk,
                            'path' => $stored['path'],
                            'original_filename' => $stored['original'],
                            'mime' => $stored['mime'],
                            'size_bytes' => $stored['size'],
                        ],
                    );
                }
            }

            foreach ($extras as $extra) {
                if (! ($extra['file'] ?? null) instanceof UploadedFile) {
                    continue;
                }
                $stored = $this->storeFile($extra['file'], "leads/{$lead->id}/applicant/extras");
                LeadDocument::create([
                    'lead_id' => $lead->id,
                    'kind' => DocumentKind::Other->value,
                    'description' => $extra['label'] ?? null,
                    'disk' => $this->disk,
                    'path' => $stored['path'],
                    'original_filename' => $stored['original'],
                    'mime' => $stored['mime'],
                    'size_bytes' => $stored['size'],
                ]);
            }

            foreach ($guarantors as $position => $g) {
                $guarantor = Guarantor::updateOrCreate(
                    ['lead_id' => $lead->id, 'position' => $position + 1],
                    [
                        'name' => $g['name'],
                        'phone' => $g['phone'],
                        'email' => $g['email'] ?? null,
                        'address' => $g['address'],
                        'occupation' => $g['occupation'] ?? null,
                        'relationship' => $g['relationship'] ?? null,
                        'signature_text' => $g['signature_text'],
                        'signed_at' => now(),
                    ],
                );

                foreach ($g['documents'] ?? [] as $kind => $file) {
                    if ($file instanceof UploadedFile) {
                        $stored = $this->storeFile($file, "leads/{$lead->id}/guarantor-{$guarantor->position}/{$kind}");
                        $guarantor->documents()->updateOrCreate(
                            ['kind' => $kind],
                            [
                                'disk' => $this->disk,
                                'path' => $stored['path'],
                                'original_filename' => $stored['original'],
                                'mime' => $stored['mime'],
                                'size_bytes' => $stored['size'],
                            ],
                        );
                    }
                }

                foreach (($g['extras'] ?? []) as $extra) {
                    if (! ($extra['file'] ?? null) instanceof UploadedFile) {
                        continue;
                    }
                    $stored = $this->storeFile($extra['file'], "leads/{$lead->id}/guarantor-{$guarantor->position}/extras");
                    $guarantor->documents()->create([
                        'kind' => DocumentKind::Other->value,
                        'description' => $extra['label'] ?? null,
                        'disk' => $this->disk,
                        'path' => $stored['path'],
                        'original_filename' => $stored['original'],
                        'mime' => $stored['mime'],
                        'size_bytes' => $stored['size'],
                    ]);
                }
            }

            return $lead->fresh(['documents', 'guarantors.documents']);
        });
    }

    /**
     * @return array{path: string, original: ?string, mime: ?string, size: int}
     */
    private function storeFile(UploadedFile $file, string $directory): array
    {
        $extension = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin';
        $filename = Str::ulid()->toBase32().'.'.$extension;
        $path = Storage::disk($this->disk)->putFileAs($directory, $file, $filename);

        return [
            'path' => $path,
            'original' => $file->getClientOriginalName() ?: null,
            'mime' => $file->getMimeType() ?: null,
            'size' => $file->getSize() ?: 0,
        ];
    }

    public static function kindFor(string $value): DocumentKind
    {
        return DocumentKind::from($value);
    }
}
