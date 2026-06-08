<?php

namespace App\Services;

use App\Enums\ContractFrequency;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\CustomerKind;
use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Enums\PaymentItemStatus;
use App\Enums\VehicleStatus;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\FleetCustomer;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\PaymentScheduleItem;
use App\Models\RentalAgreement;
use App\Models\User;
use App\Models\VehicleSale;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Branches on lead_type when a lead is converted and creates the right
 * downstream artifacts (customer, driver, contract + schedule, sale,
 * rental, fleet record) inside one transaction.
 *
 * Only Work & Pay generates a full installment plan in this iteration;
 * outright / rental / fleet branches create the parent records so the
 * deal is captured, with full UIs to follow on later branches.
 */
class LeadConversionService
{
    /**
     * Run the conversion flow for a lead.
     *
     * @param  array<string,mixed>  $options  W&P only: frequency (weekly|biweekly|monthly), installments (int)
     * @return Contract|VehicleSale|RentalAgreement|FleetCustomer
     */
    public function convert(Lead $lead, User $actor, array $options = [])
    {
        if ($lead->vehicle_id === null) {
            throw new InvalidArgumentException('Lead must have a vehicle assigned before conversion.');
        }

        return DB::transaction(function () use ($lead, $actor, $options) {
            $customer = $this->ensureCustomer($lead);

            $result = match ($lead->lead_type) {
                LeadType::WorkAndPay => $this->convertWorkAndPay($lead, $customer, $actor, $options),
                LeadType::Buyer => $this->convertBuyer($lead, $customer, $actor),
                LeadType::Renter => $this->convertRenter($lead, $customer, $actor),
                LeadType::FleetCustomer => $this->convertFleet($lead, $customer),
            };

            $lead->statusChangeReason = 'Converted via conversion pipeline.';
            $lead->update([
                'status' => LeadStatus::Converted,
                'converted_at' => now(),
            ]);

            return $result;
        });
    }

    private function ensureCustomer(Lead $lead): Customer
    {
        if ($lead->customer_id !== null && $lead->customer) {
            return $lead->customer;
        }

        $customer = Customer::create([
            'lead_id' => $lead->id,
            'kind' => $lead->lead_type === LeadType::FleetCustomer ? CustomerKind::Corporate : CustomerKind::Individual,
            'name' => $lead->name,
            'email' => $lead->email,
            'phone' => $lead->phone,
            'region' => $lead->region,
        ]);

        $lead->update(['customer_id' => $customer->id]);

        return $customer;
    }

    /**
     * @param  array<string,mixed>  $options
     */
    private function convertWorkAndPay(Lead $lead, Customer $customer, User $actor, array $options): Contract
    {
        $vehicle = $lead->vehicle;
        if ($vehicle === null) {
            throw new RuntimeException('Vehicle missing for Work & Pay conversion.');
        }
        if ($vehicle->work_and_pay_price_minor === null) {
            throw new RuntimeException('Vehicle has no Work & Pay price configured.');
        }

        $frequency = ContractFrequency::from((string) ($options['frequency'] ?? ContractFrequency::Weekly->value));

        // Allow the staffer to override the downpayment at conversion time
        // (top-ups paid between KYC and contract sign-off).
        if (isset($options['downpayment_major']) && $options['downpayment_major'] !== null) {
            $lead->downpayment_minor = (int) round(((float) $options['downpayment_major']) * 100);
            $lead->save();
        }

        $downpayment = (int) ($lead->downpayment_minor ?? 0);
        $remaining = max(0, $vehicle->work_and_pay_price_minor - $downpayment);

        // Prefer amount-driven sizing: staff enter the periodic installment and
        // we derive the count. Fall back to count-driven sizing if no amount.
        $amountMajor = isset($options['installment_amount_major']) ? (float) $options['installment_amount_major'] : null;
        if ($amountMajor !== null && $amountMajor > 0) {
            $perInstallment = (int) round($amountMajor * 100);
            $installments = $remaining > 0 ? (int) ceil($remaining / $perInstallment) : 1;
        } else {
            $installments = max(1, (int) ($options['installments'] ?? 156));
            $perInstallment = (int) ceil($remaining / $installments);
        }

        $installments = max(1, min(520, $installments));

        $driver = Driver::firstOrCreate(
            ['lead_id' => $lead->id],
            [
                'customer_id' => $customer->id,
                'full_name' => $lead->name,
                'phone' => $lead->phone,
                'emergency_contact_name' => $lead->emergency_contact_name,
                'emergency_contact_phone' => $lead->emergency_contact_phone,
                'status' => 'active',
            ],
        );

        $contract = Contract::create([
            'reference' => $this->generateReference('WP'),
            'lead_id' => $lead->id,
            'vehicle_id' => $vehicle->id,
            'customer_id' => $customer->id,
            'driver_id' => $driver->id,
            'type' => ContractType::WorkAndPay,
            'total_amount_minor' => $vehicle->work_and_pay_price_minor,
            'downpayment_minor' => $downpayment,
            'currency_code' => $vehicle->currency_code,
            'frequency' => $frequency,
            'installments' => $installments,
            'installment_amount_minor' => $perInstallment,
            'start_date' => now()->toDateString(),
            'status' => ContractStatus::Active,
            'created_by_user_id' => $actor->id,
        ]);

        $this->generateSchedule($contract, $perInstallment, $frequency, $installments);

        // Record the downpayment as the first Payment so paidToDate reflects
        // it in the contract dashboard alongside future installment payments.
        if ($downpayment > 0) {
            Payment::create([
                'contract_id' => $contract->id,
                'schedule_item_id' => null,
                'paid_at' => now()->toDateString(),
                'amount_minor' => $downpayment,
                'currency_code' => $vehicle->currency_code,
                'method' => 'cash',
                'reference' => null,
                'recorded_by_user_id' => $actor->id,
                'notes' => 'Initial downpayment.',
            ]);
        }

        $vehicle->update(['status' => VehicleStatus::Assigned]);

        return $contract;
    }

    private function convertBuyer(Lead $lead, Customer $customer, User $actor): VehicleSale
    {
        $vehicle = $lead->vehicle;
        if ($vehicle === null || $vehicle->price_minor === null) {
            throw new RuntimeException('Outright sale requires a vehicle with a price.');
        }

        $sale = VehicleSale::create([
            'lead_id' => $lead->id,
            'vehicle_id' => $vehicle->id,
            'customer_id' => $customer->id,
            'sold_at' => now(),
            'sale_price_minor' => $vehicle->price_minor,
            'currency_code' => $vehicle->currency_code,
            'recorded_by_user_id' => $actor->id,
        ]);

        $vehicle->update(['status' => VehicleStatus::Sold]);

        return $sale;
    }

    private function convertRenter(Lead $lead, Customer $customer, User $actor): RentalAgreement
    {
        $vehicle = $lead->vehicle;
        if ($vehicle === null) {
            throw new RuntimeException('Rental requires a vehicle.');
        }

        $rental = RentalAgreement::create([
            'lead_id' => $lead->id,
            'vehicle_id' => $vehicle->id,
            'customer_id' => $customer->id,
            'start_date' => now()->toDateString(),
            'rate_minor' => $vehicle->price_minor ?? 0,
            'frequency' => 'monthly',
            'currency_code' => $vehicle->currency_code,
            'status' => 'active',
        ]);

        $vehicle->update(['status' => VehicleStatus::Rented]);

        return $rental;
    }

    private function convertFleet(Lead $lead, Customer $customer): FleetCustomer
    {
        return FleetCustomer::firstOrCreate(
            ['customer_id' => $customer->id],
            [
                'lead_id' => $lead->id,
                'status' => 'prospect',
            ],
        );
    }

    private function generateSchedule(Contract $contract, int $perInstallment, ContractFrequency $frequency, int $installments): void
    {
        $start = CarbonImmutable::parse($contract->start_date);
        $days = $frequency->daysBetween();

        for ($i = 1; $i <= $installments; $i++) {
            PaymentScheduleItem::create([
                'contract_id' => $contract->id,
                'position' => $i,
                'due_date' => $start->addDays($days * $i)->toDateString(),
                'amount_minor' => $perInstallment,
                'currency_code' => $contract->currency_code,
                'status' => PaymentItemStatus::Pending,
            ]);
        }
    }

    private function generateReference(string $prefix): string
    {
        $stamp = now()->format('ymd');
        $rand = strtoupper(Str::random(5));

        return "{$prefix}-{$stamp}-{$rand}";
    }
}
