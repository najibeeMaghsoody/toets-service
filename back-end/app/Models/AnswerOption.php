<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnswerOption extends Model
{
    protected $table = 'answeroption';

    protected $fillable = [
        'question_id',
        'text',
        'is_correct',
    ];
    public $timestamps = false;
}
