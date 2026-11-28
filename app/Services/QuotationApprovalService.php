<?php

namespace App\Services;

use App\Models\Quotation;
use App\Models\QuotationApproval;
use App\Models\SalesDocumentSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotationApprovalService
{
    /**
     * Submit a draft quotation into the approval workflow.
     * The caller must enforce the relevant Filament/Laravel authorization rules.
     */
    public function submit(Quotation $quotation, User $submittedBy, ?User $reviewer = null): Quotation
    {
        return DB::transaction(function () use ($quotation, $submittedBy, $reviewer) {
            $quotation = Quotation::query()->lockForUpdate()->findOrFail($quotation->id);

            if (! in_array($quotation->status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft or rejected quotations can be submitted for approval.',
                ]);
            }

            if (! $quotation->items()->exists()) {
                throw ValidationException::withMessages([
                    'items' => 'A quotation must contain at least one item before submission.',
                ]);
            }

            $settings = SalesDocumentSetting::firstOrCreate(
                ['company_id' => $quotation->company_id],
                ['quotation_approval_threshold' => 10000]
            );

            $threshold = (float) $settings->quotation_approval_threshold;
            $quotation->approval_threshold_snapshot = $threshold;
            $quotation->submitted_for_approval_by = $submittedBy->id;
            $quotation->submitted_for_approval_at = now();
            $quotation->rejected_by = null;
            $quotation->rejected_at = null;
            $quotation->rejection_reason = null;

            if (! $settings->quotation_approval_enabled || (float) $quotation->total < $threshold) {
                $quotation->status = 'approved';
                $quotation->approved_by = null; // system-approved under the configured threshold
                $quotation->approved_at = now();
                $quotation->save();

                $quotation->approvals()->create([
                    'reviewer_id' => null,
                    'acted_by' => null,
                    'revision_number' => $quotation->revision_number,
                    'decision' => 'approved',
                    'comments' => 'Automatically approved under the company quotation approval settings.',
                    'assigned_at' => now(),
                    'acted_at' => now(),
                ]);

                return $quotation->refresh();
            }

            $quotation->status = 'pending_approval';
            $quotation->approved_by = null;
            $quotation->approved_at = null;
            $quotation->save();

            $quotation->approvals()->create([
                'reviewer_id' => $reviewer?->id,
                'acted_by' => null,
                'revision_number' => $quotation->revision_number,
                'decision' => 'pending',
                'assigned_at' => now(),
            ]);

            return $quotation->refresh();
        });
    }

    /** Approve a quotation that is awaiting manager approval. */
    public function approve(Quotation $quotation, User $approver, ?string $comments = null): Quotation
    {
        return DB::transaction(function () use ($quotation, $approver, $comments) {
            $quotation = Quotation::query()->lockForUpdate()->findOrFail($quotation->id);

            if ($quotation->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'status' => 'This quotation is not awaiting approval.',
                ]);
            }

            $approval = $quotation->approvals()
                ->where('revision_number', $quotation->revision_number)
                ->where('decision', 'pending')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $approval) {
                throw ValidationException::withMessages([
                    'approval' => 'No pending approval record was found for the current quotation revision.',
                ]);
            }

            $approval->update([
                'acted_by' => $approver->id,
                'decision' => 'approved',
                'comments' => $comments,
                'acted_at' => now(),
            ]);

            $quotation->update([
                'status' => 'approved',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'rejected_by' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            return $quotation->refresh();
        });
    }

    /** Reject a quotation that is awaiting manager approval. */
    public function reject(Quotation $quotation, User $reviewer, string $reason): Quotation
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'A rejection reason is required.',
            ]);
        }

        return DB::transaction(function () use ($quotation, $reviewer, $reason) {
            $quotation = Quotation::query()->lockForUpdate()->findOrFail($quotation->id);

            if ($quotation->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'status' => 'This quotation is not awaiting approval.',
                ]);
            }

            $approval = $quotation->approvals()
                ->where('revision_number', $quotation->revision_number)
                ->where('decision', 'pending')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $approval) {
                throw ValidationException::withMessages([
                    'approval' => 'No pending approval record was found for the current quotation revision.',
                ]);
            }

            $approval->update([
                'acted_by' => $reviewer->id,
                'decision' => 'rejected',
                'comments' => $reason,
                'acted_at' => now(),
            ]);

            $quotation->update([
                'status' => 'rejected',
                'rejected_by' => $reviewer->id,
                'rejected_at' => now(),
                'rejection_reason' => $reason,
                'approved_by' => null,
                'approved_at' => null,
            ]);

            return $quotation->refresh();
        });
    }
}
