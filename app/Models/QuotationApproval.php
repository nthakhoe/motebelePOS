<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationApproval extends Model
{
    protected $fillable = [
        'quotation_id', 'reviewer_id', 'acted_by', 'revision_number', 'decision',
        'comments', 'assigned_at', 'acted_at',
    ];

    protected $casts = ['assigned_at' => 'datetime', 'acted_at' => 'datetime'];

    public function quotation(): BelongsTo { return $this->belongsTo(Quotation::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewer_id'); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'acted_by'); }
}
