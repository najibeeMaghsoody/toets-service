<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    use HasFactory;

    protected $table = 'examattempt';

    public $timestamps = false;

    protected $fillable = [
        'student_id',
        'exam_id',
        'score',
        'completed_at',
        'is_retake',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function studentAnswers()
    {
        return $this->hasMany(StudentAnswer::class, 'exam_attempt_id');
    }
}
