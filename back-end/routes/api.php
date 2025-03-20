<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\DBController;
use App\Models\User;
use App\Models\Exam;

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

Route::get('/exams', function () {
    $exams = Exam::all();
    return response()->json($exams);
});
Route::middleware('auth:sanctum')->get('/{item}/{id?}', function (Request $request, $item, $id = null) use ($controller) {
    return $controller->getItem($request, $item, $id);
})->where('item', implode('|', $controller->getItems()));

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');
