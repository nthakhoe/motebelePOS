<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesDocumentSequence extends Model
{
    protected $fillable = ['company_id', 'branch_id', 'document_type', 'next_number'];
    protected $casts = ['branch_id' => 'integer', 'next_number' => 'integer'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
}
