<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quotation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id', 'branch_id', 'customer_id', 'created_by', 'quotation_number',
        'status', 'quotation_date', 'valid_until', 'subtotal', 'discount', 'tax', 'total',
        'customer_notes', 'terms_and_conditions', 'internal_notes',
        'approval_threshold_snapshot', 'submitted_for_approval_by', 'submitted_for_approval_at',
        'approved_by', 'approved_at', 'rejected_by', 'rejected_at', 'rejection_reason',
        'sent_at', 'accepted_at', 'accepted_by_name', 'acceptance_notes', 'converted_at',
        'converted_sale_id', 'revision_number',
    ];

    protected $casts = [
        'quotation_date' => 'date',
        'valid_until' => 'date',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'approval_threshold_snapshot' => 'decimal:2',
        'submitted_for_approval_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'sent_at' => 'datetime',
        'accepted_at' => 'datetime',
        'converted_at' => 'datetime',
    ];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function items(): HasMany { return $this->hasMany(QuotationItem::class); }
    public function approvals(): HasMany { return $this->hasMany(QuotationApproval::class); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function convertedSale(): BelongsTo { return $this->belongsTo(Sale::class, 'converted_sale_id'); }

    public function requiresApproval(): bool
    {
        return (float) $this->total >= (float) $this->approval_threshold_snapshot;
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'rejected'], true);
    }
}
