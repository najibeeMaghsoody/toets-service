<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $table = 'question';

    protected $fillable = [
        'exam_id',
        'section_id',
        'text',
        'order_index',
    ];

    public $timestamps = false;

    public function answers()
    {
        return $this->hasMany(AnswerOption::class, 'question_id')->orderBy('id');
    }
}
