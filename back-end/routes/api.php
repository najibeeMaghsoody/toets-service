<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\DBController;
use App\Http\Controllers\UserGroupController;
use App\Models\User;
use App\Models\Exam;
use App\Models\Question;
use App\Models\AnswerOption;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\StatisticsController;

$controller = new DBController();
$item = $controller->getItems();

Route::post('/login', function (Request $request) {
    // Validate the request data
    $validator = Validator::make($request->all(), [
        'email' => 'required|email',
        'password' => 'required|string|min:6',
    ]);

    // If validation fails, return error response
    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $validator->errors(),
        ], 422);
    }

    // Find the user by email
    $user = User::where('email', $request->email)->first();

    // Check if user exists and password is correct
    if ($user && Hash::check($request->password, $user->password)) {
        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'loggedIn' => true,
            'token' => $token,
            'user' => $user,
        ]);
    } else {
        return response()->json([
            'loggedIn' => false,
            'message' => 'Invalid email or password',
        ], 401);
    }
});

Route::post('/register', function (Request $request) use ($controller) {
    return $controller->register($request);
});

// Students fetch questions for their exam attempt
Route::middleware('auth:sanctum')->get('/exam-attempt/{examAttemptId}/questions', function ($examAttemptId) {
    $user = Auth::user();

    $examAttempt = \App\Models\ExamAttempt::find($examAttemptId);

    if (!$examAttempt || $examAttempt->student_id !== $user->id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $questions = \App\Models\Question::where('exam_id', $examAttempt->exam_id)
        ->with(['answers' => function ($query) {
            $query->select('id', 'question_id', 'text');
        }])
        ->get();

    return response()->json($questions);
});

// Teachers fetch and manage questions for exams
Route::middleware('auth:sanctum')->get('/exam/{examId}/questions', function ($examId) {
    $user = Auth::user();

    $exam = \App\Models\Exam::find($examId);

    if (!$exam || $exam->teacher_id !== $user->id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $questions = \App\Models\Question::where('exam_id', $examId)
        ->with(['answers' => function ($query) {
            $query->select('id', 'question_id', 'text', 'is_correct');
        }])
        ->get();

    return response()->json($questions);
});

Route::middleware('auth:sanctum')->get('/student/{studentId}/exams', function ($studentId) use ($controller) {
    return $controller->getStudentExams($studentId);
});

Route::middleware('auth:sanctum')->get('/questions/{questionId}/answeroption', function ($questionId) {
    $answers = AnswerOption::where('question_id', $questionId)->get();
    return response()->json($answers);
});

Route::middleware('auth:sanctum')->post('/question', function (Request $request) use ($controller) {
    return $controller->postItem($request, 'question');
});

Route::middleware('auth:sanctum')->get('/{item}/{id?}', function (Request $request, $item, $id = null) use ($controller) {
    return $controller->getItem($request, $item, $id);
})->where('item', implode('|', $controller->getItems()) . '|user_group');

Route::middleware('auth:sanctum')->post('/{item}', function (Request $request, $item) use ($controller) {
    return $controller->postItem($request, $item);
})->where('item', implode('|', $controller->getItems()));

Route::middleware('auth:sanctum')->put('/{item}/{id}', function (Request $request, $item, $id) use ($controller) {
    return $controller->updateItem($request, $item, $id);
})->where('item', implode('|', $controller->getItems()));

Route::middleware('auth:sanctum')->delete('/{item}/{id}', function (Request $request, $item, $id) use ($controller) {
    return $controller->deleteItem($request, $item, $id);
})->where('item', implode('|', $controller->getItems()));

Route::middleware('auth:sanctum')->get('/student/{studentId}/exams', function ($studentId) {
    $exams = DB::table('examassignment')
        ->join('exam', 'examassignment.exam_id', '=', 'exam.id')
        ->leftJoin('examattempt', function ($join) use ($studentId) {
            $join->on('exam.id', '=', 'examattempt.exam_id')
                ->where('examattempt.student_id', '=', $studentId);
        })
        ->where('examassignment.student_id', $studentId)
        ->select('exam.*', 'examassignment.*', 'examattempt.*')
        ->get();
    return response()->json($exams);
});

Route::middleware('auth:sanctum')->get('/exam/{examId}/results', function (Request $request, $examId) use ($controller) {
    if ($examId === 'undefined' || !is_numeric($examId)) {
        Log::error("Invalid examId provided", ['examId' => $examId]);
        return response()->json(['success' => false, 'message' => 'Invalid exam ID.'], 400);
    }

    Log::info("Fetching results for examId", ['examId' => $examId]);
    $response = $controller->getItem($request->merge(['filter' => ['exam_id' => $examId]]), 'examattempt');
    Log::info("Response from getItem", ['response' => $response]);
    return $response;
});
Route::middleware('auth:sanctum')->post('/examassignment', function (Request $request) use ($controller) {
    return $controller->postItem($request, 'examassignment');
}); // <-- Gesloten haakje toegevoegd hier

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return response()->json($request->user());
});

Route::middleware('auth:sanctum')->get('/statistics', function (Request $request) {
    $controller = new StatisticsController();
    return $controller->getStatistics($request);
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/add-groups', [UserGroupController::class, 'createGroup']); // Alleen docenten
    Route::get('/{id}/groups', [UserGroupController::class, 'getGroups']); // Overzicht van groepen
    Route::put('/groups/{id}', [UserGroupController::class, 'updateGroup']);
    Route::delete('/groups/{id}', [UserGroupController::class, 'deleteGroup']); // Alleen docenten
    Route::post('/groups/add-student', [UserGroupController::class, 'addStudentToGroup']); // Alleen docenten
    Route::delete('/groups/{groupId}/delete/{studentId}', [UserGroupController::class, 'deleteStudent']);
    Route::get('/examassignments/{group_id}', [UserGroupController::class, 'getAssignmentsByGroup']);
    Route::get('/groups/{groupId}/students', [UserGroupController::class, 'getStudentsInGroup']);
});

// Start exam
Route::middleware('auth:sanctum')->post('/exam/start', [DBController::class, 'startExam']);

// Save Exam Results & Calculate Score
Route::middleware('auth:sanctum')->post('/exam/results', [DBController::class, 'saveExamResults']);

// Save Answer during exam taking
Route::middleware('auth:sanctum')->post('/exam/save-answer', [DBController::class, 'saveAnswer']);

Route::middleware('auth:sanctum')->get('/examattempt/{examAttemptId}', function ($examAttemptId) {
    $examAttempt = \App\Models\ExamAttempt::with('studentAnswers')->find($examAttemptId);

    if (!$examAttempt) {
        return response()->json(['error' => 'Exam attempt not found'], 404);
    }

    // Calculate total questions and correct answers
    $totalQuestions = $examAttempt->studentAnswers->count();
    $correctAnswers = $examAttempt->studentAnswers->where('is_correct', true)->count();

    return response()->json([
        'score' => $examAttempt->score,
        'total_questions' => $totalQuestions,
        'correct_answers' => $correctAnswers,
    ]);
});
