<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $table = 'question';

    protected $fillable = [
        'exam_id',
        'section_id',
        'header', // Add header to fillable attributes
        'text',
        'order_index',
    ];

    public $timestamps = false;

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function answers()
    {
        return $this->hasMany(AnswerOption::class, 'question_id')->orderBy('id');
    }
}
