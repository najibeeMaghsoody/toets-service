<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    protected $table = 'section';

    protected $fillable = [
        'exam_id',
        'title',
        'starts_on_new_page',
    ];

    protected $casts = [
        'starts_on_new_page' => 'boolean',
    ];

    public $timestamps = false;

    public function questions()
    {
        return $this->hasMany(Question::class, 'section_id')->orderBy('order_index');
    }
}
