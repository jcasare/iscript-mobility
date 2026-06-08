<?php

namespace App\Http\Controllers;

use App\Enums\DocumentKind;
use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Enums\VehicleStatus;
use App\Http\Requests\CompleteLeadKycRequest;
use App\Http\Requests\StoreInternalLeadRequest;
use App\Http\Requests\StoreLeadRequest;
use App\Http\Requests\UpdateLeadStatusRequest;
use App\Models\GuarantorDocument;
use App\Models\Lead;
use App\Models\LeadDocument;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\LeadIntakeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends Controller
{
    // ---- Public --------------------------------------------------------

    public function apply(Request $request): Response
    {
        $available = Vehicle::query()
            ->where('status', VehicleStatus::Available->value)
            ->orderBy('make')
            ->orderBy('model')
            ->get(['id', 'slug', 'make', 'model', 'year_made', 'price_minor', 'work_and_pay_price_minor', 'currency_code']);

        $vehicles = $available
            ->map(fn ($v) => [
                'value' => (string) $v->id,
                'slug' => $v->slug,
                'label' => trim("{$v->year_made} {$v->make} {$v->model}"),
            ])
            ->concat([['value' => 'other', 'slug' => null, 'label' => 'Other or not sure yet']])
            ->values()
            ->all();

        $preselectSlug = $request->string('vehicle')->toString();
        $preselected = $preselectSlug !== ''
            ? $available->firstWhere('slug', $preselectSlug)
            : null;

        return Inertia::render('Apply', [
            'leadTypes' => $this->leadTypeOptions(),
            'defaultCurrency' => config('branding.default_currency'),
            'vehicles' => $vehicles,
            'preselectedVehicleId' => $preselected?->id,
        ]);
    }

    public function submitApplication(StoreLeadRequest $request, LeadIntakeService $intake): RedirectResponse
    {
        $lead = $intake->createBasicLead($request->validated());

        if ($lead->lead_type === LeadType::WorkAndPay) {
            return redirect()->to(
                URL::temporarySignedRoute('get-started.continue', now()->addDays(7), ['lead' => $lead->ulid]),
            );
        }

        return redirect()->route('get-started.thanks', ['type' => $lead->lead_type->value]);
    }

    public function continueApplication(Lead $lead): Response|RedirectResponse
    {
        if ($lead->lead_type !== LeadType::WorkAndPay) {
            return redirect()->route('get-started.thanks');
        }

        if ($lead->signed_at !== null) {
            return redirect()->route('get-started.thanks');
        }

        return Inertia::render('ApplyContinue', [
            'lead' => [
                'id' => $lead->id,
                'name' => $lead->name,
                'phone' => $lead->phone,
                'email' => $lead->email,
                'region' => $lead->region,
                'vehicle_preference' => $lead->vehicle_preference,
            ],
            'completeUrl' => URL::temporarySignedRoute(
                'get-started.complete',
                now()->addDays(7),
                ['lead' => $lead->ulid],
            ),
            'documentKinds' => [
                'applicant' => collect(DocumentKind::applicantWorkAndPaySet())
                    ->map(fn (DocumentKind $k) => ['value' => $k->value, 'label' => $k->label()])
                    ->values(),
                'guarantor' => collect(DocumentKind::guarantorSet())
                    ->map(fn (DocumentKind $k) => ['value' => $k->value, 'label' => $k->label()])
                    ->values(),
            ],
            'maxFileKb' => config('uploads.max_file_kb'),
            'acceptedMimes' => config('uploads.mimes'),
        ]);
    }

    public function completeApplication(CompleteLeadKycRequest $request, Lead $lead, LeadIntakeService $intake): RedirectResponse
    {
        if ($lead->lead_type !== LeadType::WorkAndPay) {
            return redirect()->route('get-started.thanks');
        }

        if ($lead->signed_at !== null) {
            return redirect()->route('get-started.thanks');
        }

        $data = $request->validated();

        $documents = collect(DocumentKind::applicantWorkAndPaySet())
            ->mapWithKeys(fn (DocumentKind $k) => [$k->value => $request->file("documents.{$k->value}")])
            ->all();

        $extras = collect($data['extras'] ?? [])
            ->map(fn (array $e, int $i) => [
                'label' => $e['label'] ?? null,
                'file' => $request->file("extras.{$i}.file"),
            ])
            ->all();

        $guarantors = collect($data['guarantors'] ?? [])
            ->map(function (array $g, int $i) use ($request) {
                $files = collect(DocumentKind::guarantorSet())
                    ->mapWithKeys(fn (DocumentKind $k) => [
                        $k->value => $request->file("guarantors.{$i}.documents.{$k->value}"),
                    ])
                    ->all();

                $gExtras = collect($g['extras'] ?? [])
                    ->map(fn (array $e, int $j) => [
                        'label' => $e['label'] ?? null,
                        'file' => $request->file("guarantors.{$i}.extras.{$j}.file"),
                    ])
                    ->all();

                return [
                    'name' => $g['name'],
                    'phone' => $g['phone'],
                    'email' => $g['email'] ?? null,
                    'address' => $g['address'],
                    'occupation' => $g['occupation'] ?? null,
                    'relationship' => $g['relationship'] ?? null,
                    'signature_text' => $g['signature_text'],
                    'documents' => $files,
                    'extras' => $gExtras,
                ];
            })
            ->all();

        $intake->attachKyc($lead, $data, $documents, $extras, $guarantors);

        return redirect()->route('get-started.thanks', ['type' => LeadType::WorkAndPay->value]);
    }

    public function applyThanks(Request $request): Response|RedirectResponse
    {
        $leadType = $request->query('type');
        $valid = array_map(fn (LeadType $t) => $t->value, LeadType::cases());

        if (! is_string($leadType) || ! in_array($leadType, $valid, true)) {
            return redirect()->route('get-started');
        }

        return Inertia::render('ApplyThanks', [
            'leadType' => $leadType,
        ]);
    }

    // ---- Internal ------------------------------------------------------

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $type = $request->string('type')->toString();
        $search = $request->string('q')->toString();

        $allowedSorts = ['id', 'name', 'phone', 'lead_type', 'status', 'region', 'created_at'];
        $sort = $request->string('sort')->toString();
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'created_at';
        }
        $direction = strtolower($request->string('direction')->toString()) === 'asc' ? 'asc' : 'desc';

        $leads = Lead::query()
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($type !== '', fn ($q) => $q->where('lead_type', $type))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")
                    ->orWhere('phone', 'ilike', "%{$search}%");
            }))
            ->with('assignedTo:id,name')
            ->orderBy($sort, $direction)
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Leads/Index', [
            'leads' => $leads,
            'filters' => [
                'status' => $status,
                'type' => $type,
                'q' => $search,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'statuses' => $this->statusOptions(),
            'types' => $this->leadTypeOptions(),
        ]);
    }

    public function downloadLeadDocument(LeadDocument $document): StreamedResponse
    {
        return Storage::disk($document->disk)->download(
            $document->path,
            $document->original_filename ?: basename($document->path),
        );
    }

    public function viewLeadDocument(LeadDocument $document): StreamedResponse
    {
        return Storage::disk($document->disk)->response(
            $document->path,
            $document->original_filename ?: basename($document->path),
            ['Content-Type' => $document->mime ?: 'application/octet-stream'],
        );
    }

    public function downloadGuarantorDocument(GuarantorDocument $document): StreamedResponse
    {
        return Storage::disk($document->disk)->download(
            $document->path,
            $document->original_filename ?: basename($document->path),
        );
    }

    public function viewGuarantorDocument(GuarantorDocument $document): StreamedResponse
    {
        return Storage::disk($document->disk)->response(
            $document->path,
            $document->original_filename ?: basename($document->path),
            ['Content-Type' => $document->mime ?: 'application/octet-stream'],
        );
    }

    public function create(): Response
    {
        $vehicles = Vehicle::query()
            ->where('status', VehicleStatus::Available->value)
            ->orderBy('make')
            ->orderBy('model')
            ->get(['id', 'slug', 'make', 'model', 'year_made'])
            ->map(fn ($v) => [
                'value' => (string) $v->id,
                'slug' => $v->slug,
                'label' => trim("{$v->year_made} {$v->make} {$v->model}"),
            ])
            ->concat([['value' => 'other', 'slug' => null, 'label' => 'Other or not sure yet']])
            ->values()
            ->all();

        return Inertia::render('Leads/Create', [
            'leadTypes' => $this->leadTypeOptions(),
            'statuses' => $this->statusOptions(),
            'assignableUsers' => User::query()
                ->role(['super_admin', 'admin', 'manager', 'agent'])
                ->orderBy('name')
                ->get(['id', 'name']),
            'defaultCurrency' => config('branding.default_currency'),
            'vehicles' => $vehicles,
        ]);
    }

    public function store(StoreInternalLeadRequest $request, LeadIntakeService $intake): RedirectResponse
    {
        $data = $request->validated();

        $lead = $intake->createBasicLead($data);

        if (! empty($data['assigned_to_user_id'])) {
            $lead->update(['assigned_to_user_id' => $data['assigned_to_user_id']]);
        }

        if (! empty($data['status'])) {
            $lead->update(['status' => $data['status']]);
        }

        return redirect()->route('leads.show', $lead);
    }

    public function show(Lead $lead): Response
    {
        $lead->load([
            'assignedTo:id,name',
            'vehicle',
            'vehicle.photos' => fn ($q) => $q->where('is_primary', true)->limit(1),
            'documents' => fn ($q) => $q->orderBy('kind'),
            'guarantors' => fn ($q) => $q->orderBy('position'),
            'guarantors.documents' => fn ($q) => $q->orderBy('kind'),
            'statusChanges' => fn ($q) => $q->orderByDesc('created_at'),
            'statusChanges.changedBy:id,name',
        ]);

        $assignableVehicles = $lead->vehicle_id
            ? collect()
            : Vehicle::query()
                ->where('status', VehicleStatus::Available)
                ->orderBy('year_made', 'desc')
                ->orderBy('make')
                ->limit(50)
                ->get(['ulid', 'year_made', 'make', 'model', 'trim', 'color', 'vin', 'registration_number', 'price_minor', 'work_and_pay_price_minor', 'currency_code'])
                ->map(fn (Vehicle $v) => [
                    'ulid' => $v->ulid,
                    'label' => trim("{$v->year_made} {$v->make} {$v->model} {$v->trim}"),
                    'color' => $v->color,
                    'vin' => $v->vin,
                    'registration_number' => $v->registration_number,
                    'price_minor' => $v->price_minor,
                    'work_and_pay_price_minor' => $v->work_and_pay_price_minor,
                    'price_currency' => $v->currency_code,
                ])
                ->values();

        return Inertia::render('Leads/Show', [
            'lead' => $lead,
            'nextAllowed' => collect($lead->status->nextAllowed())
                ->map(fn (LeadStatus $s) => ['value' => $s->value, 'label' => $s->label()])
                ->values(),
            'assignableVehicles' => $assignableVehicles,
        ]);
    }

    public function assignVehicle(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate([
            'vehicle_ulid' => ['required', 'string', 'exists:vehicles,ulid'],
        ]);

        $vehicle = Vehicle::where('ulid', $data['vehicle_ulid'])->firstOrFail();

        abort_unless($vehicle->status === VehicleStatus::Available, 422, 'Vehicle is not available.');

        $lead->vehicle_id = $vehicle->id;
        $lead->save();

        return redirect()->route('leads.show', $lead);
    }

    public function topUpDownpayment(Request $request, Lead $lead): RedirectResponse
    {
        abort_unless($lead->status !== LeadStatus::Converted, 422, 'Lead is already converted; record top-ups on the contract instead.');

        $data = $request->validate([
            'amount_major' => ['required', 'numeric', 'min:1'],
        ]);

        $amountMinor = (int) round(((float) $data['amount_major']) * 100);

        $lead->downpayment_minor = (int) ($lead->downpayment_minor ?? 0) + $amountMinor;
        if (empty($lead->downpayment_currency)) {
            $lead->downpayment_currency = $lead->monthly_income_currency ?? 'GHS';
        }
        $lead->save();

        return redirect()->route('leads.show', $lead);
    }

    public function unassignVehicle(Lead $lead): RedirectResponse
    {
        abort_unless($lead->status !== LeadStatus::Converted, 422, 'Lead is already converted.');

        $lead->vehicle_id = null;
        $lead->save();

        return redirect()->route('leads.show', $lead);
    }

    public function updateStatus(UpdateLeadStatusRequest $request, Lead $lead): RedirectResponse
    {
        $lead->statusChangeReason = $request->input('reason');

        $next = LeadStatus::from($request->validated('status'));

        $lead->status = $next;

        if ($next === LeadStatus::Converted) {
            $lead->converted_at = now();
        }

        if ($next === LeadStatus::Rejected) {
            $lead->rejected_at = now();
        }

        $lead->save();

        return redirect()->route('leads.show', $lead);
    }

    // ---- Helpers -------------------------------------------------------

    private function leadTypeOptions(): array
    {
        return collect(LeadType::cases())->map(fn (LeadType $t) => [
            'value' => $t->value,
            'label' => $t->label(),
        ])->values()->all();
    }

    private function statusOptions(): array
    {
        return collect(LeadStatus::cases())->map(fn (LeadStatus $s) => [
            'value' => $s->value,
            'label' => $s->label(),
        ])->values()->all();
    }
}
