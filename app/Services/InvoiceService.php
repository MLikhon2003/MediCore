<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class InvoiceService
{
    public function addLineItem(
        Invoice $invoice,
        string $itemType,
        string $description,
        string|float|int $quantity,
        string|float|int $unitPriceBdt
    ): Invoice {
        return DB::transaction(function () use ($invoice, $itemType, $description, $quantity, $unitPriceBdt): Invoice {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->assertMutable($locked);

            $qty = number_format((float) $quantity, 2, '.', '');
            $unit = number_format((float) $unitPriceBdt, 2, '.', '');
            $lineTotal = bcmul($qty, $unit, 2);

            InvoiceItem::create([
                'invoice_id' => $locked->id,
                'item_type' => $itemType,
                'description' => $description,
                'quantity' => $qty,
                'unit_price_bdt' => $unit,
                'line_total_bdt' => $lineTotal,
            ]);

            return $this->recalculateTotals($locked);
        });
    }

    public function applyDiscount(Invoice $invoice, string|float|int $discountBdt, User $actor): Invoice
    {
        return DB::transaction(function () use ($invoice, $discountBdt, $actor): Invoice {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->assertMutable($locked);

            $discount = number_format((float) $discountBdt, 2, '.', '');
            if (bccomp($discount, '0.00', 2) === -1) {
                throw ValidationException::withMessages([
                    'discount_bdt' => ['Discount cannot be negative.'],
                ]);
            }

            $subtotal = number_format((float) $locked->subtotal_bdt, 2, '.', '');
            if (bccomp($discount, $subtotal, 2) === 1) {
                throw ValidationException::withMessages([
                    'discount_bdt' => ['Discount cannot exceed invoice subtotal.'],
                ]);
            }

            if ($actor->role !== User::ROLE_ADMIN) {
                $tenPercent = bcmul($subtotal, '0.10', 2);
                $cap = bccomp($tenPercent, '500.00', 2) === -1 ? $tenPercent : '500.00';

                if (bccomp($discount, $cap, 2) === 1) {
                    throw ValidationException::withMessages([
                        'discount_bdt' => ["Receptionist discounts are capped at ৳{$cap} BDT (10% of subtotal or 500 BDT max)."],
                    ]);
                }
            }

            $locked->update(['discount_bdt' => $discount]);

            return $this->recalculateTotals($locked);
        });
    }

    public function switchDisplayCurrency(Invoice $invoice, string $currencyCode): Invoice
    {
        return DB::transaction(function () use ($invoice, $currencyCode): Invoice {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->assertMutable($locked);

            $currency = Currency::query()
                ->where('code', strtoupper($currencyCode))
                ->where('is_active', true)
                ->firstOrFail();

            $locked->update([
                'display_currency_code' => $currency->code,
                'exchange_rate_snapshot' => (string) $currency->rate_from_bdt,
            ]);

            return $locked->fresh(['items', 'payments', 'patient']);
        });
    }

    public function recordPayment(
        Invoice $invoice,
        string|float|int $amountInput,
        string $currencyCode,
        string $paymentMethod,
        User $actor,
        ?string $referenceNo = null
    ): Payment {
        return DB::transaction(function () use ($invoice, $amountInput, $currencyCode, $paymentMethod, $actor, $referenceNo): Payment {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->assertMutable($locked);

            $currency = Currency::query()
                ->where('code', strtoupper($currencyCode))
                ->where('is_active', true)
                ->firstOrFail();

            $paidForeign = number_format((float) $amountInput, 2, '.', '');
            if (bccomp($paidForeign, '0.00', 2) !== 1) {
                throw ValidationException::withMessages([
                    'amount' => ['Payment amount must be greater than zero.'],
                ]);
            }

            $rate = (string) $currency->rate_from_bdt;
            $amountBdt = $currency->code === 'BDT'
                ? $paidForeign
                : bcdiv($paidForeign, $rate, 2);

            $remainingBdt = bcsub((string) $locked->total_bdt, (string) $locked->paid_bdt, 2);

            if (bccomp($amountBdt, $remainingBdt, 2) === 1) {
                throw ValidationException::withMessages([
                    'amount' => ["Payment (৳{$amountBdt} BDT) exceeds remaining balance (৳{$remainingBdt} BDT)."],
                ]);
            }

            $payment = Payment::create([
                'invoice_id' => $locked->id,
                'received_by' => $actor->id,
                'amount_bdt' => $amountBdt,
                'paid_currency_code' => $currency->code,
                'paid_amount_foreign' => $paidForeign,
                'payment_method' => $paymentMethod,
                'reference_no' => $referenceNo,
                'paid_at' => now(),
            ]);

            $newPaid = bcadd((string) $locked->paid_bdt, $amountBdt, 2);
            $newStatus = bccomp($newPaid, (string) $locked->total_bdt, 2) >= 0 ? 'paid' : 'partial';

            $locked->update([
                'paid_bdt' => $newPaid,
                'status' => $newStatus,
                'display_currency_code' => $currency->code,
                'exchange_rate_snapshot' => $rate,
            ]);

            return $payment;
        });
    }

    public function convertFromBdt(string|float $bdtAmount, string|float $rateFromBdt): string
    {
        return bcmul(number_format((float) $bdtAmount, 2, '.', ''), (string) $rateFromBdt, 2);
    }

    private function recalculateTotals(Invoice $invoice): Invoice
    {
        $items = InvoiceItem::query()->where('invoice_id', $invoice->id)->get();
        $subtotal = '0.00';

        foreach ($items as $item) {
            $subtotal = bcadd($subtotal, (string) $item->line_total_bdt, 2);
        }

        $discount = number_format((float) $invoice->discount_bdt, 2, '.', '');
        $total = bcsub($subtotal, $discount, 2);
        if (bccomp($total, '0.00', 2) === -1) {
            $total = '0.00';
        }

        $paid = number_format((float) $invoice->paid_bdt, 2, '.', '');
        $status = 'unpaid';
        if (bccomp($paid, $total, 2) >= 0 && bccomp($total, '0.00', 2) === 1) {
            $status = 'paid';
        } elseif (bccomp($paid, '0.00', 2) === 1) {
            $status = 'partial';
        }

        $invoice->update([
            'subtotal_bdt' => $subtotal,
            'total_bdt' => $total,
            'status' => $status,
        ]);

        return $invoice->fresh(['items', 'payments', 'patient']);
    }

    private function assertMutable(Invoice $invoice): void
    {
        if (in_array($invoice->status, ['paid', 'void'], true)) {
            throw new HttpException(403, 'Paid or voided invoices are strictly immutable.');
        }
    }
}
