<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Category extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'name',
        'is_active'
    ];

    public $appends = ['file'];


    public function products() : HasMany
    {
        return $this->hasMany(Product::class ,'category_id');
    }

    public function getFileAttribute()
    {
        return $this->getFirstMedia('category');
    }
}
