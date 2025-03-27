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
        'exam',
        'questions',
        'answeroption',
        'user_group',
    ];

    public function getItems(){
        return $this->items;
    }

    public function getItem(Request $request, $item, $id = null)
    {
        if ($item === 'exam') {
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
        if ($item === 'exam') {
            $model = Exam::findOrFail($id);
        } elseif ($item === 'questions') {
            $model = Question::findOrFail($id);
        } elseif ($item === 'answeroption') {
            $model = AnswerOption::findOrFail($id);
        } elseif ($item === 'users') {
            $model = User::findOrFail($id);
        } else {
            return response()->json(['error' => 'Invalid item type'], 400);
        }

        $model->update($request->all());
        return response()->json($model);
    }
    public function postItem(Request $request, $item)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            $data = $request->all();

            // Add validation and additional processing based on item type
            switch ($item) {
                case 'users':
                    if ($user->permissions !== 'admin') {
                        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
                    }
                    $request->validate([
                        'name' => 'required|string|max:45',
                        'email' => 'required|email:rfc|unique:users,email',
                        'password' => 'required|string|min:6',
                    ]);
                    $data['permissions'] = $request->input('permissions', 'teacher');
                    $data['password'] = Hash::make($data['password']);
                    break;

                case 'exam':
                    $request->validate([
                        'title' => 'required|string|max:255',
                        'description' => 'nullable|string',
                    ]);
                    $data['teacher_id'] = $user->id; // Automatically assign the logged-in teacher
                    break;

                case 'questions':
                    $data['order_index'] = Question::where('exam_id', $data['exam_id'])->max('order_index') + 1;
                    break;

            }

            $id = DB::table($item)->insertGetId($data);
            $newItem = DB::table($item)->where('id', $id)->first();
            return response()->json(['success' => true, 'id' => $id, 'item' => $newItem], 200);
        } catch (\Exception $e) {
            Log::error('Failed to add item: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Failed to add item', 'message' => $e->getMessage()], 500);
        }
    }

    public function deleteItem(Request $request, $item, $id)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            switch ($item) {
                case 'users':
                    if ($user->permissions !== 'admin') {
                        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
                    }
            }

            DB::table($item)->where('id', $id)->delete();
            return response()->json(['success' => true], 200);
        } catch (\Exception $e) {
            Log::error('Failed to delete item: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Failed to delete item', 'message' => $e->getMessage()], 500);
        }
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

    public function importStudents(Request $request) {
        try {
            $user = Auth::user();
            if (!$user || $user->permissions !== 'admin') {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            // Validate the uploaded file
            $request->validate([
                'file' => 'required|file|mimes:csv,txt|max:2048',
            ]);

            // Read the uploaded file
            $file = $request->file('file');
            $fileHandle = fopen($file->getRealPath(), 'r');
            if (!$fileHandle) {
                return response()->json(['success' => false, 'error' => 'Failed to read file'], 500);
            }

            $students = [];


            while (($row = fgetcsv($fileHandle, 0, ';')) !== false) {
                if (count($row) < 3) {
                    continue;
                }

                $students[] = [
                    'name' => preg_replace('/^\xEF\xBB\xBF/', '', trim($row[0])),
                    'email' => trim($row[1]),
                    'password' => Hash::make(trim($row[2])), // Hash the password
                    'permissions' => 'student',
                ];
            }
            fclose($fileHandle);

            // Insert students into the database
            DB::table('users')->insert($students);

            return response()->json([
                'success' => true,
                'message' => 'Successfully added ' . count($students) . ' students'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to import students: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Failed to import students', 'message' => $e->getMessage()], 500);
        }
    }

}
