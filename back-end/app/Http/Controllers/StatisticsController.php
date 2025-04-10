<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

use App\Models\User;
use App\Models\Exam;
use App\Models\Question;
use App\Models\AnswerOption;
use App\Models\ExamAttempt;
use App\Models\StudentAnswer;

class StatisticsController extends Controller
{
    public function getStatistics(Request $request)
    {
        $examCount = Exam::count();
        $examsDoneCount = ExamAttempt::whereNotNull('completed_at')->count();
        $examsFailedCount = ExamAttempt::where('score', '<', 5.5)->count();
        $examsPassedCount = ExamAttempt::where('score', '>=', 5.5)->count();

        $incorrectAnswers = StudentAnswer::where('is_correct', false)->count();

        $data = [
            'exam_count' => $examCount,
            'incorrect_answers' => $incorrectAnswers,
            'exams_done_count' => $examsDoneCount,
            'exams_failed_count' => $examsFailedCount,
            'exams_passed_count' => $examsPassedCount,
        ];

        return response()->json($data);
    }
}
