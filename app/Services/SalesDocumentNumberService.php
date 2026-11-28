<?php

namespace App\Services;

use App\Models\SalesDocumentSequence;
use App\Models\SalesDocumentSetting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SalesDocumentNumberService
{
    /**
     * Allocate a unique quotation number. Call from the transaction that creates the quotation.
     * Sequence rows are locked, so concurrent quotation creation cannot reuse a number.
     */
    public function nextQuotationNumber(int $companyId, ?int $branchId = null): string
    {
        return DB::transaction(function () use ($companyId, $branchId) {
            $settings = SalesDocumentSetting::firstOrCreate(
                ['company_id' => $companyId],
                ['quotation_approval_threshold' => 10000, 'quotation_number_prefix' => 'QUO', 'quotation_number_padding' => 6]
            );

            $sequenceBranchId = $branchId ?? 0;

            DB::table('sales_document_sequences')->insertOrIgnore([
                'company_id' => $companyId,
                'branch_id' => $sequenceBranchId,
                'document_type' => 'quotation',
                'next_number' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = SalesDocumentSequence::query()
                ->where('company_id', $companyId)
                ->where('branch_id', $sequenceBranchId)
                ->where('document_type', 'quotation')
                ->lockForUpdate()
                ->firstOrFail();

            $number = $sequence->next_number;
            $sequence->next_number = $number + 1;
            $sequence->save();

            $prefix = trim((string) $settings->quotation_number_prefix);
            if ($prefix === '') {
                throw new InvalidArgumentException('The quotation number prefix cannot be empty.');
            }

            $padding = max(1, min(12, (int) $settings->quotation_number_padding));

            return sprintf('%s-%s', $prefix, str_pad((string) $number, $padding, '0', STR_PAD_LEFT));
        });
    }
}
