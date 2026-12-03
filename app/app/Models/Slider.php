<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Slider extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = ['order'];

    public $appends = ['file'];

    public function getFileAttribute()
    {
        return $this->getFirstMedia('slider');
    }

}
