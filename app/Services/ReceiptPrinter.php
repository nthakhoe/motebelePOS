<?php

namespace App\Services;

use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReceiptPrinter
{
    /**
     * Prepare receipt data for printing.
     */
    public function build(Sale $sale): array
    {
        $sale->loadMissing([

            'customer',

            'cashier',

            'items.product',

            'payments.paymentMethod',

            'lekukaReceipt.device',

            'branch',

            'company',

        ]);

        $lekukaReceipt = $sale->lekukaReceipt;
        $lekuka = $this->buildLekukaPrintData($lekukaReceipt);

        return [

            /*
            |--------------------------------------------------------------------------
            | Header
            |--------------------------------------------------------------------------
            */

            'company' => [

                'name' => $sale->company?->company_name
                    ?? $sale->branch?->branch_name,

                'address' => $sale->branch?->address,

                'phone' => $sale->branch?->phone,

                'tin' => $sale->company?->tax_number,

            ],

            /*
            |--------------------------------------------------------------------------
            | Receipt Details
            |--------------------------------------------------------------------------
            */

            'receipt' => [

                'title' => 'FISCAL RECEIPT',

                'sale_number' => $sale->sale_number,

                'receipt_number' => $lekukaReceipt?->receipt_number,

                'receipt_global_no' => $lekukaReceipt?->receipt_global_no,

                'receipt_counter' => $lekukaReceipt?->receipt_counter,

                'fiscal_day_no' => $lekukaReceipt?->fiscal_day_no,

                'date' => $sale->created_at
                    ->format('d/m/Y H:i'),

                'cashier' => $sale->cashier?->name,

                'customer' => $sale->customer
                    ? trim(
                        $sale->customer->first_name .
                        ' ' .
                        $sale->customer->last_name
                    )
                    : 'Walk-In Customer',

            ],

            /*
            |--------------------------------------------------------------------------
            | Items
            |--------------------------------------------------------------------------
            */

            'items' => $sale->items->map(function ($item) {

                return [

                    'name' => $item->product->product_name,

                    'qty' => $item->quantity,

                    'price' => (float) $item->unit_price,

                    'total' => (float) $item->line_total,

                ];

            })->toArray(),

            /*
            |--------------------------------------------------------------------------
            | Totals
            |--------------------------------------------------------------------------
            */

            'totals' => [

                'subtotal' => (float) $sale->subtotal,

                'discount' => (float) $sale->discount,

                'vat' => (float) $sale->tax,

                'total' => (float) $sale->total,

            ],

            /*
            |--------------------------------------------------------------------------
            | Payments
            |--------------------------------------------------------------------------
            */

            'payments' => $sale->payments->map(function ($payment) {

                return [

                    'method' => $payment->paymentMethod->name,

                    'received' => (float) $payment->amount_received,

                    'paid' => (float) $payment->amount_paid,

                    'change' => (float) $payment->change_amount,

                ];

            })->toArray(),

            /*
            |--------------------------------------------------------------------------
            | Lekuka
            |--------------------------------------------------------------------------
            */

            'lekuka' => $lekuka,

            /*
            |--------------------------------------------------------------------------
            | Footer
            |--------------------------------------------------------------------------
            */

            'footer' => [

                'Thank you for shopping with us.',

                'Powered by Motebele POS',

            ],

        ];
    }

    /**
     * Build the Lekuka verification block from the submitted receipt and
     * the QR validation URL saved in the getConfig response.
     */
    protected function buildLekukaPrintData($receipt): array
    {
        $data = [
            'verification_code' => null,
            'qr_data' => null,
            'qr_url' => null,
            'qr_value' => null,
            'qr_image' => null,
            'server_signature' => $receipt?->server_signature,
            'status' => $receipt?->status,
        ];

        if (! $receipt || $receipt->status !== 'SUBMITTED') {
            return $data;
        }

        $requestReceipt = data_get($receipt->request, 'receipt', []);
        $signature = data_get($requestReceipt, 'receiptDeviceSignature.signature');
        $receiptDate = data_get($requestReceipt, 'receiptDate');
        $globalNo = data_get($requestReceipt, 'receiptGlobalNo', $receipt->receipt_global_no);
        $deviceApiId = $receipt->device?->device_id;

        if (! $signature || ! $receiptDate || ! $globalNo || ! $deviceApiId) {
            return $data;
        }

        $configuration = DB::table('lekuka_configurations')
            ->where('device_id', $receipt->device_id)
            ->latest('downloaded_at')
            ->first();

        $rawConfiguration = json_decode($configuration?->raw_response ?? '{}', true);
        $qrUrl = data_get($rawConfiguration, 'qrUrl');

        if (! is_string($qrUrl) || trim($qrUrl) === '') {
            return $data;
        }

        // Lekuka section 11: first 16 hexadecimal characters of MD5
        // calculated from the ReceiptDeviceSignature value.
        $qrData = strtoupper(substr(md5($signature), 0, 16));

        $qrValue = rtrim($qrUrl, '/') . '/'
            . str_pad((string) $deviceApiId, 10, '0', STR_PAD_LEFT)
            . Carbon::parse($receiptDate)->format('dmY')
            . str_pad((string) $globalNo, 10, '0', STR_PAD_LEFT)
            . $qrData;

        $verificationCode = $receipt->verification_code ?: $qrData;
        $verificationCode = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', $verificationCode));
        $formattedVerificationCode = implode('-', str_split($verificationCode, 4));

        $qrImage = null;

        // QR image generation is optional. If Simple QrCode is installed,
        // embed an SVG data URI so printing does not depend on an external service.
        if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
            try {
                $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                    ->size(220)
                    ->margin(1)
                    ->generate($qrValue);

                $qrImage = 'data:image/svg+xml;base64,' . base64_encode($svg);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return [
            'verification_code' => $formattedVerificationCode,
            'qr_data' => $qrData,
            'qr_url' => $qrUrl,
            'qr_value' => $qrValue,
            'qr_image' => $qrImage,
            'server_signature' => $receipt->server_signature,
            'status' => $receipt->status,
        ];
    }

    /**
     * Centre text on thermal paper.
     */
    public function center(
        string $text,
        int $width = 32
    ): string {

        return str_pad(
            $text,
            $width,
            ' ',
            STR_PAD_BOTH
        );
    }

    /**
     * Separator line.
     */
    public function line(
        int $width = 32
    ): string {

        return str_repeat('-', $width);
    }

    /**
     * Format currency.
     */
    public function money(
        float $amount
    ): string {

        return number_format($amount, 2);
    }
}