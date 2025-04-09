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
use App\Models\ExamAssignment;
use App\Models\ExamAttempt;

class DBController extends Controller
{
    private $items = [
        'users',
        'exam',
        'questions',
        'answeroption',
        'user_group',
        'examassignment',
        'examattempt',
        'studentanswer',

    ];

    public function getItems(){
        return $this->items;
    }

    public function getItem(Request $request, $item, $id = null)
    {
        Log::info("getItem called", ['item' => $item, 'id' => $id, 'filters' => $request->query('filter')]);

        if ($item === 'exam') {
            $userId = $request->user()->id;
            Log::info("Fetching exams for teacher", ['teacher_id' => $userId]);
            $query = Exam::where('teacher_id', $userId);
        } elseif ($item === 'examattempt') {
            Log::info("Fetching exam attempts with student relationship");
            $query = ExamAttempt::with('student');
        } else {
            Log::info("Fetching from table", ['table' => $item]);
            $query = DB::table($item);
        }

        if ($id) {
            Log::info("Fetching specific record", ['id' => $id]);
            $query->where('id', $id);
            $result = $query->first();
            Log::info("Fetched record", ['result' => $result]);
        } else {
            $filters = $request->query('filter');
            if ($filters) {
                foreach ($filters as $key => $value) {
                    Log::info("Applying filter", ['key' => $key, 'value' => $value]);
                    $query->where($key, $value);
                }
            }

            $countQuery = clone $query;
            $totalRows = $countQuery->count();
            Log::info("Total rows found", ['total' => $totalRows]);

            $query->limit($request->query('limit', 10));
            $query->offset($request->query('offset', 0));

            $rows = $query->get();
            Log::info("Fetched rows", ['rows' => $rows]);

            // Ensure proper formatting for `examattempt`
            if ($item === 'examattempt') {
                $rows = $rows->map(function ($attempt) {
                    return [
                        'id' => $attempt->id,
                        'student_name' => $attempt->student->name ?? 'Unknown',
                        'score' => $attempt->score,
                        'completed_at' => $attempt->completed_at,
                        'is_retake' => $attempt->is_retake ? 'Yes' : 'No',
                    ];
                });
                Log::info("Formatted exam attempts", ['rows' => $rows]);
            }

            $result = [
                'success' => true,
                'total' => $totalRows,
                'rows' => $rows,
            ];
        }

        Log::info("Returning result", ['result' => $result]);
        return response()->json($result);
    }

    public function updateItem(Request $request, $item, $id)
    {
        if ($item === 'exam') {
            $model = Exam::findOrFail($id);
        } elseif ($item === 'questions') {
            $model = Question::findOrFail($id);

            // Handle order_index update for questions
            if ($request->has('order_index')) {
                $newOrderIndex = $request->input('order_index');
                $examId = $model->exam_id;

                Question::where('exam_id', $examId)
                    ->where('id', '!=', $id)
                    ->where('order_index', $newOrderIndex)
                    ->update(['order_index' => $model->order_index]);
            }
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

                case 'answeroption':
                    // Remove 'order_index' if it exists in the request
                    unset($data['order_index']);
                    break;

                case 'examassignment':
                    $request->validate([
                        'exam_id' => 'required|exists:exam,id',
                        'group_id' => 'nullable|exists:user_group,id',
                        'student_id' => 'nullable|exists:users,id',
                        'start_time' => 'nullable|date', // Ensure start_time is a valid date
                        'end_time' => 'nullable|date|after_or_equal:start_time', // Ensure end_time is after start_time
                        'max_allowed_mistakes' => 'nullable|integer|min:0',
                    ]);

                    // Convert start_time and end_time to proper datetime format
                    $data['start_time'] = $request->input('start_time') ? date('Y-m-d H:i:s', strtotime($request->input('start_time'))) : null;
                    $data['end_time'] = $request->input('end_time') ? date('Y-m-d H:i:s', strtotime($request->input('end_time'))) : null;

                    $assignment = ExamAssignment::create($data);
                    return response()->json(['success' => true, 'item' => $assignment], 200);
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

    public function getStudentExams($studentId)
    {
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
    }

}
