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
use App\Models\StudentAnswer;

class DBController extends Controller
{
    private $items = [
        'users',
        'exam',
        'questions',
        'answeroption',
        'user_group', // Add user_group to the dynamic items
        'examassignment',
        'examattempt',
        'studentanswer',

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
                        'start_time' => 'nullable|date', // Make start_time optional
                        'end_time' => 'nullable|date|after:start_time', // Make end_time optional
                        'max_allowed_mistakes' => 'nullable|integer|min:0',
                    ]);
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

    public function startExam(Request $request)
    {
        try {
            $request->validate([
                'exam_id' => 'required|exists:exam,id',
            ]);

            $user = $request->user();

            $existingAttempt = ExamAttempt::where('exam_id', $request->exam_id)
                ->where('student_id', $user->id)
                ->whereNull('completed_at')
                ->first();

            if ($existingAttempt) {
                return response()->json([
                    'success' => true,
                    'exam_attempt_id' => $existingAttempt->id,
                ]);
            }

            $examAttempt = ExamAttempt::create([
                'student_id' => $user->id,
                'exam_id' => $request->exam_id,
                'is_retake' => false,
            ]);

            return response()->json([
                'success' => true,
                'exam_attempt_id' => $examAttempt->id,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to start exam',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function saveExamResults(Request $request)
    {
        try {
            $request->validate([
                'exam_attempt_id' => 'required|exists:examattempt,id',
                'answers' => 'required|array',
                'answers.*.question_id' => 'required|exists:question,id',
                'answers.*.answer_option_id' => 'required|exists:answeroption,id',
            ]);

            $examAttemptId = $request->input('exam_attempt_id');
            $answers = $request->input('answers');

            $correctAnswers = 0;
            $totalQuestions = count($answers);

            foreach ($answers as $answer) {
                $isCorrect = AnswerOption::where('id', $answer['answer_option_id'])
                    ->where('is_correct', true)
                    ->exists();

                StudentAnswer::create([
                    'exam_attempt_id' => $examAttemptId,
                    'question_id' => $answer['question_id'],
                    'answer_option_id' => $answer['answer_option_id'],
                    'is_correct' => $isCorrect,
                ]);

                if ($isCorrect) {
                    $correctAnswers++;
                }
            }

            $score = ($correctAnswers / $totalQuestions) * 10;

            $examAttempt = ExamAttempt::find($examAttemptId);
            $examAttempt->update([
                'score' => $score,
                'completed_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'correct_answers' => $correctAnswers,
                'total_questions' => $totalQuestions,
                'score' => $score,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save exam results',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
