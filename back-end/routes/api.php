<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\DBController;
use App\Models\User;
use App\Models\Exam;
use App\Models\Question;
use App\Models\AnswerOption;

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

Route::middleware('auth:sanctum')->get('/{item}/{id?}', function (Request $request, $item, $id = null) use ($controller) {
    return $controller->getItem($request, $item, $id);
})->where('item', implode('|', $controller->getItems()));

Route::middleware('auth:sanctum')->get('/exams', function () {
    $exams = Exam::all();
    return response()->json($exams);
});

Route::middleware('auth:sanctum')->get('/exams/{examId}/questions', function ($examId) {
    $questions = Question::where('exam_id', $examId)->get();
    return response()->json($questions);
});

Route::middleware('auth:sanctum')->get('/questions/{questionId}/answers', function ($questionId) {
    $answers = AnswerOption::where('question_id', $questionId)->get();
    return response()->json($answers);
});

Route::middleware('auth:sanctum')->put('/exams/{examId}', function (Request $request, $examId) {
    $exam = Exam::findOrFail($examId);
    $exam->update($request->all());
    return response()->json($exam);
});

Route::middleware('auth:sanctum')->put('/questions/{questionId}', function (Request $request, $questionId) use ($controller) {
    return $controller->updateItem($request, 'questions', $questionId);
});

Route::middleware('auth:sanctum')->put('/answers/{answerId}', function (Request $request, $answerId) {
    $answer = AnswerOption::findOrFail($answerId);
    $answer->update($request->all());
    return response()->json($answer);
});

Route::middleware('auth:sanctum')->delete('/exams/{examId}', function ($examId) {
    $exam = Exam::findOrFail($examId);
    $exam->questions()->each(function ($question) {
        $question->answers()->delete();
        $question->delete();
    });
    $exam->delete();
    return response()->json(['message' => 'Exam and related questions and answers deleted successfully']);
});

Route::middleware('auth:sanctum')->post('/questions', function (Request $request) {
    $question = Question::create($request->all());
    return response()->json($question);
});

Route::middleware('auth:sanctum')->post('/answers', function (Request $request) {
    $answer = AnswerOption::create($request->all());
    return response()->json($answer);
});

Route::middleware('auth:sanctum')->post('/{item}', function (Request $request, $item) use ($controller) {
    return $controller->postItem($request, $item);
})->where('item', implode('|', $controller->getItems()));

Route::middleware('auth:sanctum')->delete('/{item}/{id}', function (Request $request, $item, $id) use ($controller) {
    return $controller->deleteItem($request, $item, $id);
})->where('item', implode('|', $controller->getItems()));

Route::middleware('auth:sanctum')->put('/{item}/{id}', function (Request $request, $item, $id) use ($controller) {
    return $controller->updateItem($request, $item, $id);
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