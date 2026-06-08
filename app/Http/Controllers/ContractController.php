<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\PaymentItemStatus;
use App\Enums\PaymentMethod;
use App\Http\Requests\RecordPaymentRequest;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\PaymentScheduleItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ContractController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $type = $request->string('type')->toString();
        $q = $request->string('q')->toString();

        $contracts = Contract::query()
            ->with(['customer:id,ulid,name', 'vehicle:id,ulid,make,model,year_made', 'driver:id,ulid,full_name'])
            ->when($status !== '', fn ($qb) => $qb->where('status', $status))
            ->when($type !== '', fn ($qb) => $qb->where('type', $type))
            ->when($q !== '', function ($qb) use ($q) {
                $qb->where(function ($w) use ($q) {
                    $w->where('reference', 'ilike', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'ilike', "%{$q}%"))
                        ->orWhereHas('vehicle', fn ($v) => $v->where('make', 'ilike', "%{$q}%")->orWhere('model', 'ilike', "%{$q}%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Contracts/Index', [
            'contracts' => $contracts,
            'filters' => ['status' => $status, 'type' => $type, 'q' => $q],
            'statuses' => $this->options(ContractStatus::class),
            'types' => $this->options(ContractType::class),
        ]);
    }

    public function show(Contract $contract, Request $request): Response
    {
        $contract->load([
            'customer',
            'vehicle.photos' => fn ($q) => $q->where('is_primary', true)->limit(1),
            'driver',
            'lead:id,ulid,name,phone',
            'scheduleItems',
            'payments.recordedBy:id,name',
        ]);

        $paid = $contract->paidToDateMinor();

        return Inertia::render('Contracts/Show', [
            'contract' => $contract,
            'totals' => [
                'paid_minor' => $paid,
                'outstanding_minor' => $contract->outstandingMinor(),
                'paid_pct' => $contract->total_amount_minor > 0 ? round($paid / $contract->total_amount_minor * 100, 1) : 0,
            ],
            'paymentMethods' => $this->options(PaymentMethod::class),
            'canRecordPayment' => $request->user()?->can('payments.record') ?? false,
            'canManage' => $request->user()?->can('contracts.manage') ?? false,
        ]);
    }

    public function recordPayment(RecordPaymentRequest $request, Contract $contract): RedirectResponse
    {
        $data = $request->validated();
        $amountMinor = (int) round(((float) $data['amount_major']) * 100);

        DB::transaction(function () use ($contract, $data, $request, $amountMinor) {
            /** @var PaymentScheduleItem|null $startItem */
            $startItem = isset($data['schedule_item_id'])
                ? $contract->scheduleItems()->find($data['schedule_item_id'])
                : $contract->scheduleItems()
                    ->whereIn('status', [PaymentItemStatus::Pending, PaymentItemStatus::Partial, PaymentItemStatus::Overdue])
                    ->orderBy('position')
                    ->first();

            Payment::create([
                'contract_id' => $contract->id,
                'schedule_item_id' => $startItem?->id,
                'paid_at' => $data['paid_at'],
                'amount_minor' => $amountMinor,
                'currency_code' => $contract->currency_code,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'recorded_by_user_id' => $request->user()?->id,
                'notes' => $data['notes'] ?? null,
            ]);

            // Cascade across schedule items: fill the targeted (or earliest
            // open) installment first, then spill into subsequent open items.
            // This handles "I got a bonus, taking 8 weeks off the schedule" in
            // a single payment row.
            $remaining = $amountMinor;
            $cursor = $startItem;
            while ($remaining > 0 && $cursor !== null) {
                $owed = max(0, (int) $cursor->amount_minor - (int) $cursor->paid_amount_minor);
                if ($owed > 0) {
                    $apply = min($remaining, $owed);
                    $cursor->increment('paid_amount_minor', $apply);
                    $cursor->refresh()->recomputeStatus();
                    $remaining -= $apply;
                }
                if ($remaining <= 0) {
                    break;
                }
                $cursor = $contract->scheduleItems()
                    ->where('position', '>', $cursor->position)
                    ->whereIn('status', [PaymentItemStatus::Pending, PaymentItemStatus::Partial, PaymentItemStatus::Overdue])
                    ->orderBy('position')
                    ->first();
            }

            if ($contract->paidToDateMinor() >= $contract->total_amount_minor) {
                $contract->update(['status' => ContractStatus::Completed]);
            }
        });

        return back()->with('success', 'Payment recorded.');
    }

    public function topUpDownpayment(Request $request, Contract $contract): RedirectResponse
    {
        abort_unless($contract->status === ContractStatus::Active, 422, 'Top-ups only apply to active contracts.');

        $data = $request->validate([
            'amount_major' => ['required', 'numeric', 'min:1'],
            'paid_at' => ['required', 'date'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $amountMinor = (int) round(((float) $data['amount_major']) * 100);

        DB::transaction(function () use ($contract, $data, $request, $amountMinor) {
            $contract->increment('downpayment_minor', $amountMinor);

            Payment::create([
                'contract_id' => $contract->id,
                'schedule_item_id' => null,
                'paid_at' => $data['paid_at'],
                'amount_minor' => $amountMinor,
                'currency_code' => $contract->currency_code,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'recorded_by_user_id' => $request->user()?->id,
                'notes' => trim('Downpayment top-up. '.($data['notes'] ?? '')),
            ]);

            $this->reamortize($contract->fresh());
        });

        return back()->with('success', 'Downpayment top-up recorded and schedule re-amortized.');
    }

    private function reamortize(Contract $contract): void
    {
        $remaining = max(0, (int) $contract->total_amount_minor - $contract->paidToDateMinor());

        $openItems = $contract->scheduleItems()
            ->whereIn('status', [PaymentItemStatus::Pending, PaymentItemStatus::Partial, PaymentItemStatus::Overdue])
            ->orderBy('position')
            ->get();

        if ($openItems->isEmpty()) {
            return;
        }

        // Honor the agreed weekly/biweekly/monthly amount. The top-up shortens
        // the schedule (fewer remaining installments), it does not lower each
        // installment. The last needed installment is trimmed to settle exactly.
        $running = $remaining;

        /** @var PaymentScheduleItem $item */
        foreach ($openItems as $item) {
            $stillOwed = max(0, (int) $item->amount_minor - (int) $item->paid_amount_minor);

            if ($running <= 0) {
                $item->status = PaymentItemStatus::Waived;
                $item->save();

                continue;
            }

            if ($running >= $stillOwed) {
                $running -= $stillOwed;

                continue;
            }

            // Last needed installment: shrink to settle the remainder exactly.
            $item->amount_minor = (int) $item->paid_amount_minor + $running;
            $item->save();
            $item->recomputeStatus();
            $running = 0;
        }

        $contract->installments = $contract->scheduleItems()
            ->where('status', '!=', PaymentItemStatus::Waived)
            ->count();
        $contract->save();
    }

    /**
     * @param  class-string<\BackedEnum>  $enum
     * @return list<array{value:string,label:string}>
     */
    private function options(string $enum): array
    {
        /** @var array<int, \BackedEnum> $cases */
        $cases = $enum::cases();

        return collect($cases)
            ->map(fn (\BackedEnum $c) => [
                'value' => (string) $c->value,
                'label' => method_exists($c, 'label') ? $c->label() : $c->name,
            ])
            ->values()
            ->all();
    }
}
