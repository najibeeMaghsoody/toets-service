<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;


use App\Models\User;
use App\Models\Exam;
use App\Models\Question;
use App\Models\AnswerOption;
use App\Models\ExamAssignment;
use App\Models\ExamAttempt;
use App\Models\Section; // Add this line
use App\Models\StudentAnswer;

class DBController extends Controller
{
    private $items = [
        'users',
        'exams',
        'exam',
        'questions',
        'answeroption',
        'user_group',
        'examassignment',
        'examattempt',
        'studentanswer',
        'section', // Add this line
    ];

    public function getItems()
    {
        return $this->items;
    }

    public function getItem(Request $request, $item, $id = null)
    {
        Log::info("getItem called", ['item' => $item, 'id' => $id, 'filters' => $request->query('filter')]);

        if ($item === 'exam') {
            $userId = $request->user()->id;
            Log::info("Fetching exams for teacher", ['teacher_id' => $userId]);
            $query = Exam::where('teacher_id', $userId);
        } elseif ($item === 'exams') {
            $query = DB::table('exam');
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
            // check if email is changed and if it is valid as @st.roc.a12.nl
            $request->validate([
                'email' => [
                    'required',
                    'email:rfc',
                    'regex:/^[^@]+@st\.roc\.a12\.nl$/',
                    Rule::unique('users', 'email')->ignore($id),
                ],
            ]);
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
                        'email' => [
                            'email:rfc',
                            'unique:users,email',
                            'regex:/^[^@]+@st\.roc\.a12\.nl$/'
                        ],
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
                        'start_time' => 'required|date',
                        'end_time' => 'required|date|after:start_time',
                        'max_allowed_mistakes' => 'nullable|integer|min:0',
                    ]);

                    // Convert start_time and end_time to proper datetime format
                    $data['start_time'] = date('Y-m-d H:i:s', strtotime($request->input('start_time')));
                    $data['end_time'] = date('Y-m-d H:i:s', strtotime($request->input('end_time')));

                    $assignment = ExamAssignment::create($data);

                    if (!empty($data['student_id'])) {
                        ExamAttempt::create([
                            'student_id' => $data['student_id'],
                            'exam_id' => $data['exam_id'],
                            'is_retake' => false,
                        ]);
                    } elseif (!empty($data['group_id'])) {
                        $students = DB::table('users')
                            ->where('group_id', $data['group_id'])
                            ->get();

                        foreach ($students as $student) {
                            ExamAttempt::create([
                                'student_id' => $student->id,
                                'exam_id' => $data['exam_id'],
                                'is_retake' => false,
                            ]);
                        }
                    }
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

            // Ensure the user has permissions if required (e.g., for specific items)
            switch ($item) {
                case 'users':
                    if ($user->permissions !== 'admin') {
                        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
                    }
                    break;
                // Add additional permission checks if needed
            }

            DB::table($item)->where('id', $id)->delete();
            return response()->json(['success' => true], 200);
        } catch (\Exception $e) {
            Log::error('Failed to delete item: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Failed to delete item', 'message' => $e->getMessage()], 500);
        }
    }

    public function register(Request $request)
    {
        try {
            // Validate the incoming request with stronger email validation
            $request->validate([
                'email' => [
                    'required',
                    'email:rfc',
                    'unique:users,email',
                    'regex:/^[^@]+@st\.roc\.a12\.nl$/'
                ],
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
        $this->updateExamStatuses($studentId);

        $exams = DB::table('examassignment')
            ->join('exam', 'examassignment.exam_id', '=', 'exam.id')
            ->leftJoin('examattempt', function ($join) {
                $join->on('examassignment.exam_id', '=', 'examattempt.exam_id')
                    ->on('examassignment.student_id', '=', 'examattempt.student_id');
            })
            ->where('examassignment.student_id', $studentId)
            ->select(
                'exam.id',
                'exam.title',
                'exam.teacher_id',
                'examassignment.status',
                'examassignment.progress',
                'examassignment.start_time',
                'examassignment.end_time',
                'examattempt.score',
                'examattempt.completed_at'
            )
            ->get()
            ->unique(function ($exam) {
                return $exam->id . '-' . $exam->status;
            })
            ->groupBy('status');

        return response()->json([
            'to_do' => $exams->get('To Do') ? $exams->get('To Do')->sortByDesc('start_time')->values() : [],
            'finished' => $exams->get('Finished') ? $exams->get('Finished')->sortByDesc('completed_at')->values() : [],
            'in_progress' => $exams->get('In Progress') ? $exams->get('In Progress')->sortByDesc('start_time')->values() : [],
            'planned' => $exams->get('Planned') ? $exams->get('Planned')->sortByDesc('start_time')->values() : [],
        ]);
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
                $lastAnsweredQuestion = StudentAnswer::where('exam_attempt_id', $existingAttempt->id)
                    ->orderBy('question_id', 'desc')
                    ->first();

                $nextQuestionId = $lastAnsweredQuestion
                    ? Question::where('exam_id', $request->exam_id)
                    ->where('id', '>', $lastAnsweredQuestion->question_id)
                    ->orderBy('id')
                    ->value('id')
                    : Question::where('exam_id', $request->exam_id)
                    ->orderBy('id')
                    ->value('id');

                return response()->json([
                    'success' => true,
                    'exam_attempt_id' => $existingAttempt->id,
                    'progress' => $existingAttempt->progress,
                    'next_question_id' => $nextQuestionId,
                ]);
            }

            $examAttempt = ExamAttempt::create([
                'student_id' => $user->id,
                'exam_id' => $request->exam_id,
                'is_retake' => false,
            ]);

            $firstQuestionId = Question::where('exam_id', $request->exam_id)
                ->orderBy('id')
                ->value('id');

            return response()->json([
                'success' => true,
                'exam_attempt_id' => $examAttempt->id,
                'progress' => 0,
                'next_question_id' => $firstQuestionId,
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

            ExamAssignment::where('exam_id', $examAttempt->exam_id)
                ->where('student_id', $examAttempt->student_id)
                ->update([
                    'status' => 'Finished',
                    'progress' => 100,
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

    public function saveAnswer(Request $request)
    {
        $request->validate([
            'exam_attempt_id' => 'required|exists:examattempt,id',
            'question_id' => 'required|exists:question,id',
            'answer_option_id' => 'required|exists:answeroption,id',
        ]);

        $examAttempt = ExamAttempt::find($request->exam_attempt_id);

        if (!$examAttempt || $examAttempt->student_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $isCorrect = AnswerOption::where('id', $request->answer_option_id)->value('is_correct');

        StudentAnswer::updateOrCreate(
            [
                'exam_attempt_id' => $request->exam_attempt_id,
                'question_id' => $request->question_id,
            ],
            [
                'answer_option_id' => $request->answer_option_id,
                'is_correct' => $isCorrect,
            ]
        );

        $totalQuestions = Question::where('exam_id', $examAttempt->exam_id)->count();
        $answeredQuestions = StudentAnswer::where('exam_attempt_id', $request->exam_attempt_id)->count();
        $progress = ($answeredQuestions / $totalQuestions) * 100;

        $status = $progress === 100 ? 'Finished' : 'In Progress';

        $examAttempt->update([
            'progress' => $progress,
        ]);

        ExamAssignment::where('exam_id', $examAttempt->exam_id)
            ->where('student_id', $examAttempt->student_id)
            ->update([
                'progress' => $progress,
                'status' => $status,
            ]);

        return response()->json(['success' => true, 'progress' => $progress]);
    }

    public function getExamAttempt($examAttemptId)
    {
        $examAttempt = ExamAttempt::with('studentAnswers')->find($examAttemptId);

        if (!$examAttempt) {
            return response()->json(['error' => 'Exam attempt not found'], 404);
        }

        return response()->json([
            'score' => $examAttempt->score,
        ]);
    }

    public function getExamResults(Request $request, $examId)
    {
        if ($examId === 'undefined' || !is_numeric($examId)) {
            Log::error("Invalid examId provided", ['examId' => $examId]);
            return response()->json(['success' => false, 'message' => 'Invalid exam ID.'], 400);
        }

        $fromDate = $request->query('fromDate');
        $toDate = $request->query('toDate');

        if ($toDate && $fromDate) {
            $result = DB::table('examattempt')
                ->join('examassignment', 'examattempt.exam_id', '=', 'examassignment.exam_id')
                ->join('users', 'examattempt.student_id', '=', 'users.id') // Join users instead
                ->where('examassignment.exam_id', $examId)
                ->whereBetween('examattempt.completed_at', [$fromDate, $toDate])
                ->select(
                    'examattempt.id',
                    'users.name as student_name', // Show student name
                    'examattempt.exam_id',
                    'examattempt.score',
                    'examattempt.is_retake'
                )
                ->get();

        } else {
            $result = $this->getItem($request->merge(['filter' => ['exam_id' => $examId]]), 'examattempt');
        }

        return $result;
    }

    public function getExamQuestions(Request $request, $examId)
    {
        $user = $request->user();

        $exam = Exam::find($examId);

        if (!$exam || $exam->teacher_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $questions = Question::where('exam_id', $examId)
            ->with(['answers' => function ($query) {
                $query->select('id', 'question_id', 'text', 'is_correct');
            }, 'section' => function ($query) {
                $query->select('id', 'exam_id', 'title', 'starts_on_new_page');
            }])
            ->get();

        $sections = Section::where('exam_id', $examId)
            ->select('id', 'exam_id', 'title', 'starts_on_new_page')
            ->get();

        return response()->json([
            'questions' => $questions,
            'sections' => $sections,
        ]);
    }

    public function getExamAttemptQuestions(Request $request, $examAttemptId)
    {
        $user = $request->user();

        $examAttempt = ExamAttempt::find($examAttemptId);

        if (!$examAttempt || $examAttempt->student_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $questions = Question::where('exam_id', $examAttempt->exam_id)
            ->with(['answers' => function ($query) {
                $query->select('id', 'question_id', 'text');
            }])
            ->get();

        $examAssignment = ExamAssignment::where('exam_id', $examAttempt->exam_id)
            ->where('student_id', $examAttempt->student_id)
            ->first();

        $answeredQuestions = StudentAnswer::where('exam_attempt_id', $examAttemptId)
            ->get(['question_id', 'answer_option_id']);

        return response()->json([
            'questions' => $questions,
            'end_time' => $examAssignment->end_time,
            'progress' => $examAttempt->progress,
            'answered_questions' => $answeredQuestions,
        ]);
    }

    public function updateProgress(Request $request)
    {
        $request->validate([
            'exam_attempt_id' => 'required|exists:examattempt,id',
            'progress' => 'required|numeric|min:0|max:100',
        ]);

        $examAttempt = ExamAttempt::find($request->exam_attempt_id);

        if (!$examAttempt || $examAttempt->student_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $examAttempt->update(['progress' => $request->progress]);

        return response()->json(['success' => true]);
    }

    public function updateExamStatuses($studentId) {
        $currentTime = now();

        DB::table('examassignment')
            ->where('student_id', $studentId)
            ->where('start_time', '<=', $currentTime)
            ->where('end_time', '>=', $currentTime)
            ->where('status', '!=', 'Finished')
            ->update(['status' => 'In Progress']);

        DB::table('examassignment')
            ->where('student_id', $studentId)
            ->where('start_time', '>', $currentTime)
            ->where('status', '!=', 'Finished')
            ->update(['status' => 'To Do']);

        DB::table('examassignment')
            ->where('student_id', $studentId)
            ->where('end_time', '<', $currentTime)
            ->where('status', '!=', 'Finished')
            ->update(['status' => 'Finished']);
    }
}
