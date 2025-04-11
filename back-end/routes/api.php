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

date_default_timezone_set('Europe/Amsterdam');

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
Route::middleware('auth:sanctum')->get('/exam-attempt/{examAttemptId}/questions', [DBController::class, 'getExamAttemptQuestions']);

// Teachers fetch and manage questions for exams
Route::middleware('auth:sanctum')->get('/exam/{examId}/questions', [DBController::class, 'getExamQuestions']);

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

Route::middleware('auth:sanctum')->get('/student/{studentId}/exams', [DBController::class, 'getStudentExams']);

Route::middleware('auth:sanctum')->get('/exam/{examId}/results', [DBController::class, 'getExamResults']);

Route::middleware('auth:sanctum')->post('/examassignment', function (Request $request) use ($controller) {
    return $controller->postItem($request, 'examassignment');
});

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return response()->json($request->user());
});

Route::middleware('auth:sanctum')->get('/statistics', function (Request $request) {
    $controller = new StatisticsController();
    return $controller->getStatistics($request);
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/add-groups', [UserGroupController::class, 'createGroup']); //groups aanmaken
    Route::get('/{id}/groups', [UserGroupController::class, 'getGroups']); // Overzicht van groepen
    Route::put('/groups/{id}', [UserGroupController::class, 'updateGroup']);// update en edit groups
    Route::delete('/groups/{id}', [UserGroupController::class, 'deleteGroup']); // delete groups
    Route::post('/groups/{groupId}/add-student', [UserGroupController::class, 'addStudentToGroup']); // Alleen docenten
    Route::delete('/groups/{groupId}/students/{studentId}', [UserGroupController::class, 'deleteStudent']);
    Route::get('/examassignments/{group_id}', [UserGroupController::class, 'getAssignmentsByGroup']);//alle examassignments per group ophalen
    Route::get('/groups/{groupId}/students', [UserGroupController::class, 'getStudentsInGroup']);//alle student per group ophalen
    Route::get('/students', [UserGroupController::class, 'getAllStudents']);// allle students ophalen
});

// Start exam
Route::middleware('auth:sanctum')->post('/exam/start', [DBController::class, 'startExam']);

// Save Exam Results & Calculate Score
Route::middleware('auth:sanctum')->post('/exam/results', [DBController::class, 'saveExamResults']);

// Save Answer during exam taking
Route::middleware('auth:sanctum')->post('/exam/save-answer', [DBController::class, 'saveAnswer']);

Route::middleware('auth:sanctum')->get('/examattempt/{examAttemptId}', [DBController::class, 'getExamAttempt']);

Route::middleware('auth:sanctum')->post('/exam/update-progress', [DBController::class, 'updateProgress']);
