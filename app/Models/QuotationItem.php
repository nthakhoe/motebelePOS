<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    protected $fillable = [
        'quotation_id', 'product_id', 'unit_id', 'description', 'quantity', 'unit_price',
        'discount', 'tax_rate', 'lekuka_tax_id', 'lekuka_tax_type', 'lekuka_tax_code',
        'lekuka_additional_tax_id', 'lekuka_additional_tax_type', 'lekuka_additional_tax_code',
        'lekuka_additional_tax_rate', 'tax_amount', 'line_total', 'cost_price', 'remarks', 'sort_order',
    ];

    protected $casts = [
        'quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'discount' => 'decimal:2',
        'tax_rate' => 'decimal:2', 'lekuka_additional_tax_rate' => 'decimal:4',
        'tax_amount' => 'decimal:2', 'line_total' => 'decimal:2', 'cost_price' => 'decimal:2',
    ];

    public function quotation(): BelongsTo { return $this->belongsTo(Quotation::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
}
