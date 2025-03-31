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
        $examsDoneCount = ExamAttempt::count();

        $correctAnswers = StudentAnswer::where('is_correct', true)->count();
        $incorrectAnswers = StudentAnswer::where('is_correct', false)->count();

        $data = [
            'exam_count' => $examCount,
            'correct_to_incorrect_ratio' => [
                'correct' => $correctAnswers,
                'incorrect' => $incorrectAnswers,
            ],
        ];

        return response()->json($data);
    }
}
