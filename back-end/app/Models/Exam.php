<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    protected $table = 'exam';

    protected $fillable = [
        'title',
        'description',
        'teacher_id',
    ];
}
