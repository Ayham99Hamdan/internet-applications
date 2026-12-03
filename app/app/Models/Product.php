<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Product extends Model implements HasMedia
{

    use InteractsWithMedia;

    protected $fillable = [
        'name',
        'price',
        'price_dollar',
        'category_id',
        'is_active',
        'keys',
    ];

    public $appends = ['file'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function getFileAttribute()
    {
        return $this->getFirstMedia('product');
    }
}
