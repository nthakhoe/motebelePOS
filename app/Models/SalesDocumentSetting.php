<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesDocumentSetting extends Model
{
    protected $fillable = [
        'company_id', 'quotation_approval_threshold', 'quotation_number_prefix',
        'quotation_number_padding', 'quotation_approval_enabled',
        'require_customer_before_quotation', 'default_validity_days', 'default_terms_and_conditions',
    ];

    protected $casts = [
        'quotation_approval_threshold' => 'decimal:2',
        'quotation_number_padding' => 'integer',
        'quotation_approval_enabled' => 'boolean',
        'require_customer_before_quotation' => 'boolean',
        'default_validity_days' => 'integer',
    ];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
}
