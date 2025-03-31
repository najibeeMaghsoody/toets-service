<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\DBController;
use App\Http\Controllers\StatisticsController;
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

Route::middleware('auth:sanctum')->get('/exam/{examId}/questions', function ($examId) {
    $user = Auth::user();

    $questions = Question::where('exam_id', $examId)
        ->with(['answers' => function ($query) use ($user) {
            if ($user->permissions === 'student') {
                $query->select('id', 'question_id', 'text');
            } else {
                $query->select('id', 'question_id', 'text', 'is_correct');
            }
        }])
        ->get();

    return response()->json($questions);
});

Route::middleware('auth:sanctum')->get('/statistics', function (Request $request) {
    $controller = new StatisticsController();
    return $controller->getStatistics($request);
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

Route::middleware('auth:sanctum')->post('/examassignment', function (Request $request) use ($controller) {
    return $controller->postItem($request, 'examassignment');
});
