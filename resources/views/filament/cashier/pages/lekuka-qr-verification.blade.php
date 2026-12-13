<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">Sale 343 — fiscal QR test</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $receipt->receipt_number }}</p>
                </div>
                <span class="rounded-full bg-success-50 px-3 py-1 text-sm font-semibold text-success-700 dark:bg-success-400/10 dark:text-success-400">
                    {{ $receipt->status }}
                </span>
            </div>

            <div class="mt-6 grid gap-6 md:grid-cols-2">
                <div class="flex flex-col items-center justify-center rounded-lg bg-gray-50 p-5 dark:bg-gray-800">
                    <img src="{{ $qrImage }}" alt="Lekuka QR code for Sale 343" class="h-64 w-64 max-w-full bg-white p-2">
                    <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">Scan this QR code using a mobile phone.</p>
                </div>

                <div class="space-y-3 text-sm">
                    <div><span class="text-gray-500">Local receipt ID:</span> <strong>{{ $receipt->id }}</strong></div>
                    <div><span class="text-gray-500">Lekuka receipt ID:</span> <strong>{{ $receipt->ReceiptId }}</strong></div>
                    <div><span class="text-gray-500">Device ID:</span> <strong>1180</strong></div>
                    <div><span class="text-gray-500">Receipt global number:</span> <strong>{{ $receipt->receipt_global_no }}</strong></div>
                    <div><span class="text-gray-500">Receipt counter:</span> <strong>{{ $receipt->receipt_counter }}</strong></div>
                    <div><span class="text-gray-500">Fiscal day:</span> <strong>{{ $receipt->fiscal_day_no }}</strong></div>
                    <div><span class="text-gray-500">QR hash:</span> <code>{{ $qrHash }}</code></div>
                    <div class="border-t border-gray-200 pt-3 dark:border-gray-700">
                        <p class="mb-1 font-semibold">QR verification value</p>
                        <textarea readonly rows="4" class="w-full rounded-lg border-gray-300 bg-gray-50 text-xs dark:border-gray-600 dark:bg-gray-800">{{ $qrValue }}</textarea>
                        <button type="button" onclick="navigator.clipboard.writeText(@js($qrValue))"
                            class="mt-2 rounded-lg bg-primary-600 px-3 py-2 text-sm font-semibold text-white">
                            Copy QR value
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-warning-300 bg-warning-50 p-4 text-sm text-warning-900 dark:border-warning-700 dark:bg-warning-950 dark:text-warning-200">
            <strong>Verification note:</strong> This is a temporary test QR. The hash currently uses the MD5 of the Base64 text in
            <code>receiptDeviceSignature.signature</code>, truncated to 16 uppercase hexadecimal characters. The API specification says
            MD5 of the ReceiptDeviceSignature value but does not explicitly define its byte/string serialization. Confirm that the scanned URL resolves correctly with RSL/Lekuka before adopting this calculation in production.
        </div>
    </div>
</x-filament-panels::page>
