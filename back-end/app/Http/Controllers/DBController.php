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

class DBController extends Controller
{
    private $items = [
        'users',
        'exams',
        'questions',
        'answers',

    ];

    public function getItems(){
        return $this->items;
    }

    public function getItem(Request $request, $item, $id = null)
    {
        if ($item === 'exams') {
            $userId = $request->user()->id;
            $query = Exam::where('teacher_id', $userId);
        } else {
            $query = DB::table($item);
        }

        if ($id) {
            $query->where('id', $id);
            $result = $query->first();
        } else {
            $filters = $request->query('filter');
            if ($filters) {
                foreach ($filters as $key => $value) {
                    $query->where($key, $value);
                }
            }

            if ($item === 'devices') {
                $roomId = $request->query('rooms_id');
                if ($roomId) {
                    $query->where('rooms_id', $roomId);
                }
            }

            $countQuery = clone $query;
            $totalRows = $countQuery->count();

            $query->limit($request->query('limit', 10));
            $query->offset($request->query('offset', 0));

            $result = [
                'success' => true,
                'total' => $totalRows,
                'rows' => $query->get()
            ];
        }

        return response()->json($result);
    }

    public function updateItem(Request $request, $item, $id)
    {
        if ($item === 'exams') {
            $model = Exam::findOrFail($id);
        } elseif ($item === 'questions') {
            $model = Question::findOrFail($id);
        } elseif ($item === 'answers') {
            $model = AnswerOption::findOrFail($id);
        } else {
            return response()->json(['error' => 'Invalid item type'], 400);
        }

        $model->update($request->all());
        return response()->json($model);
    }

    public function register(Request $request) {
        try {
            // Validate the incoming request with stronger email validation
            $request->validate([
                'email' => 'required|email:rfc|unique:users,email', // Stronger email validation
                'password' => 'required|string|min:6',
                'name' => 'required|string',
            ]);

            // Hash password
            $hashedPassword = Hash::make($request->password);

            // Create user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $hashedPassword,
                'permissions' => 'student',
            ]);

            // Generate API token
            $token = $user->createToken('API Token')->plainTextToken;

            return response()->json([
                'loggedIn' => true,
                'token' => $token,
                'user' => $user,
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to register user',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

}
