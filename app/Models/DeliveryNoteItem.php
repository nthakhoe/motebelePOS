<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryNoteItem extends Model
{
    protected $fillable = ['delivery_note_id', 'sale_item_id', 'product_id', 'quantity'];
    protected $casts = ['quantity' => 'decimal:3'];

    public function deliveryNote(): BelongsTo { return $this->belongsTo(DeliveryNote::class); }
    public function saleItem(): BelongsTo { return $this->belongsTo(SaleItem::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
