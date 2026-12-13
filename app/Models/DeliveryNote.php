<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryNote extends Model
{
    protected $fillable = [
        'company_id', 'branch_id', 'sale_id', 'created_by', 'confirmed_by',
        'delivery_note_number', 'delivery_date', 'status', 'delivery_address',
        'recipient_name', 'recipient_phone', 'notes', 'confirmed_at',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'confirmed_at' => 'datetime',
    ];

    public function sale(): BelongsTo { return $this->belongsTo(Sale::class); }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function confirmer(): BelongsTo { return $this->belongsTo(User::class, 'confirmed_by'); }
    public function items(): HasMany { return $this->hasMany(DeliveryNoteItem::class); }
}
