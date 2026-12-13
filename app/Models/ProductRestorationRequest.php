<?php

namespace App\Models;

use Database\Factories\ProductRestorationRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'request_letter', 'restoration_terms', 'status', 'admin_note', 'reviewed_by', 'reviewed_at'])]
class ProductRestorationRequest extends Model
{
    /** @use HasFactory<ProductRestorationRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
