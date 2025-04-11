<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\ExamAssignment;
class UserGroupController extends Controller

{
    // Teacher creates a new group
    public function createGroup(Request $request)
    {
        if ($request->user()->permissions !== 'teacher') {
            return response()->json(['success' => false, 'message' => 'Geen toegang, alleen docenten mogen dit doen.'], 403);
        }

        $request->validate([
            'name' => 'required|string|unique:user_group,name',
        ]);

        try {
            // Voeg de user_id toe aan de groep
            $group = DB::table('user_group')->insertGetId([
                'name' => $request->name,
                'user_id' => $request->user()->id, // Koppel de groep aan de docent
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Groep succesvol aangemaakt',
                'group_id' => $group
             
            ]);
            
        } catch (\Exception $e) {

            Log::error('Fout bij het aanmaken van de groep: ' . $e->getMessage());
            return response()->json(['error' => 'Er is een fout opgetreden bij het aanmaken van de groep.'], 500);
        }
    }

   

public function getGroups(Request $request, $userId = null)
{
   
    $userId = $userId ?? $request->user()->id;

    try {
       
        $groups = DB::table('user_group')
                    ->leftJoin('studentGroup', 'user_group.id', '=', 'studentGroup.group_id') 
                    ->leftJoin('users', 'studentGroup.user_id', '=', 'users.id')
                    ->select('user_group.id as group_id', 'user_group.name as group_name', 'users.id as user_id', 'users.name as user_name', 'users.email as user_email')
                    ->get();

        $groupData = $groups->groupBy('group_id')->map(function ($group) {
            $groupInfo = $group->first();
            $users = $group->filter(function ($item) {
                return $item->user_id != null; 
            })->map(function ($item) {
                return [
                    'user_id' => $item->user_id,
                    'user_name' => $item->user_name,
                    'user_email' => $item->user_email,
                ];
            });

            return [
                'group_id' => $groupInfo->group_id,
                'group_name' => $groupInfo->group_name,
                'users' => $users,
            ];
        });

        return response()->json([
            'success' => true,
            'groups' => $groupData
        ]);
    } catch (\Exception $e) {
        Log::error('Error fetching groups: ' . $e->getMessage());
        return response()->json(['error' => 'An error occurred while fetching the groups.'], 500);
    }
}



// public function updateGroup(Request $request, $groupId)
// {
//     if ($request->user()->permissions !== 'teacher') {
//         return response()->json(['success' => false, 'message' => 'Geen toegang.'], 403);
//     }

//     $group = DB::table('user_group')->where('id', $groupId)->first();

//     if (!$group || $group->user_id !== $request->user()->id) {
//         return response()->json(['success' => false, 'message' => 'Je bent niet de eigenaar van deze groep.'], 403);
//     }

//     DB::table('user_group')
//         ->where('id', $groupId)
//         ->update(['name' => $request->input('name')]);

//     return response()->json(['success' => true, 'message' => 'Groep succesvol bijgewerkt.']);
// }

public function updateGroup(Request $request, $groupId)
{
  
    if ($request->user()->permissions !== 'teacher') {
        return response()->json([
            'success' => false, 
            'message' => 'Unauthorized access. Only teachers can perform this action.'
        ], 403);
    }

    $request->validate([
        'name' => 'required|string|max:255'
    ]);

 
    $group = DB::table('user_group')
        ->where('id', $groupId)
        ->where('user_id', $request->user()->id)
        ->first();

    if (!$group) {
        return response()->json([
            'success' => false,
            'message' => 'Group not found or you are not the owner.'
        ], 404);
    }

    // Perform the update
    $updated = DB::table('user_group')
        ->where('id', $groupId)
        ->update(['name' => $request->input('name')]);

    return response()->json([
        'success' => (bool)$updated,
        'message' => $updated ? 'Group updated successfully.' : 'Failed to update group.'
    ]);
}

    // Teacher deletes their own group
    public function deleteGroup(Request $request, $groupId)
    {
        $currentUserId = $request->user()->id;
        Log::info("Delete group attempt", [
            'user_id' => $currentUserId,
            'group_id' => $groupId
        ]);
    
        $group = DB::table('user_group')->where('id', $groupId)->first();
    
        if (!$group) {
            Log::warning("Group not found", ['group_id' => $groupId]);
            return response()->json(['success' => false, 'message' => 'Group not found.'], 404);
        }
    
        Log::info("Group ownership check", [
            'group_owner_id' => $group->user_id,
            'current_user_id' => $currentUserId
        ]);
    
        if ($group->user_id !== $currentUserId) {
            Log::warning("Ownership mismatch", [
                'group_owner_id' => $group->user_id,
                'current_user_id' => $currentUserId
            ]);
            return response()->json(['success' => false, 'message' => 'You are not the owner of this group.'], 403);
        }
    
        try {
            DB::beginTransaction();
            
            DB::table('studentGroup')->where('group_id', $groupId)->delete();
         
            DB::table('user_group')->where('id', $groupId)->delete();
            
            DB::commit();
            
            return response()->json(['success' => true, 'message' => 'Group deleted successfully.']);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting group: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to delete group.'], 500);
        }
    }

    // Teacher adds student to their group
   
    public function addStudentToGroup(Request $request, $groupId)
    {
        try {
           
            if ($request->user()->permissions !== 'teacher') {
                return response()->json(['success' => false, 'message' => 'Geen toegang, alleen docenten mogen dit doen.'], 403);
            }
    
           
            $request->validate([
                'name' => 'required|string',
                'email' => 'required|email',
            ]);
    
           
            $student = User::where('email', $request->email)->first();
    
           
            if (!$student) {
                return response()->json(['success' => false, 'message' => 'Student bestaat niet. Voeg eerst de student toe.'], 404);
            }
    
            if ($student->name !== $request->name) {
                return response()->json(['success' => false, 'message' => 'Naam komt niet overeen met de student in het systeem.'], 400);
            }
    
           
            $group = DB::table('user_group')->where('id', $groupId)->first();
            if (!$group || $group->user_id !== $request->user()->id) {
                return response()->json(['success' => false, 'message' => 'Je hebt geen rechten voor deze groep.'], 403);
            }
    
        
            $exists = DB::table('studentGroup')
                ->where('group_id', $groupId)
                ->where('user_id', $student->id)
                ->exists();
    
            if ($exists) {
                return response()->json(['success' => false, 'message' => 'Student zit al in de groep.'], 400);
            }
    

            DB::table('studentGroup')->insert([
                'group_id' => $groupId,
                'user_id' => $student->id,
            ]);
    
            return response()->json(['success' => true, 'message' => 'Student succesvol toegevoegd aan de groep.']);
    
        } catch (\Exception $e) {
            Log::error('Fout bij toevoegen student aan groep: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Er is iets misgegaan bij het toevoegen van de student.'], 500);
        }
    }
    
   ///dalete the stutent from group 
   public function deleteStudent(Request $request, $groupId, $studentId)
   {
       // Verify user is teacher
       if ($request->user()->permissions !== 'teacher') {
           return response()->json([
               'success' => false,
               'message' => 'Unauthorized. Only teachers can perform this action.'
           ], 403);
       }
   
       // Verify group exists and belongs to teacher
       $group = DB::table('user_group')
           ->where('id', $groupId)
           ->where('user_id', $request->user()->id)
           ->first();
   
       if (!$group) {
           return response()->json([
               'success' => false,
               'message' => 'Group not found or you are not the owner.'
           ], 404);
       }
   
       // Verify student exists in group
       $exists = DB::table('studentGroup')
           ->where('group_id', $groupId)
           ->where('user_id', $studentId)
           ->exists();
   
       if (!$exists) {
           return response()->json([
               'success' => false,
               'message' => 'Student is not in this group.'
           ], 404);
       }
   
       try {
           DB::table('studentGroup')
               ->where('group_id', $groupId)
               ->where('user_id', $studentId)
               ->delete();
   
           return response()->json([
               'success' => true,
               'message' => 'Student successfully removed from group.'
           ]);
   
       } catch (\Exception $e) {
           return response()->json([
               'success' => false,
               'message' => 'Failed to delete student: ' . $e->getMessage()
           ], 500);
       }
   }
    ///edit student
    public function updateStudent(Request $request, $groupId, $studentId)
    {
        try {
            if ($request->user()->permissions !== 'teacher') {
                return response()->json(['success' => false, 'message' => 'Geen toegang, alleen docenten mogen dit doen.'], 403);
            }
    
            $request->validate([
                'name' => 'required|string',
                'email' => 'required|email',
            ]);
  
            $student = User::find($studentId);
            if (!$student) {
                return response()->json(['success' => false, 'message' => 'Student niet gevonden.'], 404);
            }

            $group = DB::table('user_group')->where('id', $groupId)->first();
            if (!$group || $group->user_id !== $request->user()->id) {
                return response()->json(['success' => false, 'message' => 'Je kunt deze student niet bewerken.'], 403);
            }
    

            $student->name = $request->input('name');
            $student->email = $request->input('email');
            $student->save();
    
            return response()->json(['success' => true, 'message' => 'Student succesvol bijgewerkt.']);
        } catch (\Exception $e) {
            Log::error('Fout bij het bijwerken van een student: ' . $e->getMessage());
            return response()->json(['error' => 'Er is een fout opgetreden bij het bijwerken van de student.'], 500);
        }
    }
 


    public function getAssignmentsByGroup($group_id)
    {
        Log::info("Fetching assignments for group: " . $group_id);
    
        if (!is_numeric($group_id)) {
            Log::error("Invalid group_id: " . $group_id);
            return response()->json(['error' => 'Invalid group_id'], 400);
        }
    
        $assignments = ExamAssignment::where('group_id', $group_id)
            ->join('exam', 'examassignment.exam_id', '=', 'exam.id')
            ->select('examassignment.*', 'exam.title as exam_name') 
            ->get();
    
        return response()->json($assignments);
    }

    
    public function getAllStudents(Request $request)
    {
        try {
            // Retrieve all users with the 'student' role
            $students = DB::table('users')
                          ->where('permissions', 'student')
                          ->select('id', 'name', 'email')
                          ->get();
    
            return response()->json(['success' => true, 'students' => $students]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error fetching students'], 500);
        }
    }
    
    public function getStudentsInGroup(Request $request, $groupId)
    {
        try {
            $students = DB::table('studentGroup')
                ->join('users', 'studentGroup.user_id', '=', 'users.id')
                ->where('studentGroup.group_id', $groupId)
                ->select('users.id', 'users.name', 'users.email')
                ->get();
    
            // Als er geen studenten zijn, geef een lege lijst terug met succes
            if ($students->isEmpty()) {
                return response()->json(['success' => true, 'students' => []]); // Lege lijst i.p.v. 404
            }
    
            return response()->json(['success' => true, 'students' => $students]);
        } catch (\Exception $e) {
            Log::error('Error fetching students for group ' . $groupId . ': ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error fetching students'], 500);
        }
    }
    
}