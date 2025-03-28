<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAssignment extends Model
{
    protected $table = 'examassignment';

    protected $fillable = [
        'exam_id',
        'group_id',
        'student_id',
        'start_time',
        'end_time',
        'max_allowed_mistakes',
        'status',
        'progress',
    ];

    public $timestamps = false;
}
