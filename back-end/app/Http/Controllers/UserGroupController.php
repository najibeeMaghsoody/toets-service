<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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

    // Teacher gets all their groups
  
public function getGroups(Request $request, $userId = null)
{
    // If no user ID is provided
    $userId = $userId ?? $request->user()->id;

    try {
        // Haal de groepen op van de opgegeven gebruiker
        $groups = DB::table('user_group')
                    ->where('user_id', $userId)
                    ->get();

        return response()->json([
            'success' => true,
            'groups' => $groups
        ]);
    } catch (\Exception $e) {
        Log::error('Fout bij het ophalen van groepen: ' . $e->getMessage());
        return response()->json(['error' => 'Er is een fout opgetreden bij het ophalen van de groepen.'], 500);
    }
}

public function updateGroup(Request $request, $groupId)
{
    if ($request->user()->permissions !== 'teacher') {
        return response()->json(['success' => false, 'message' => 'Geen toegang.'], 403);
    }

    $group = DB::table('user_group')->where('id', $groupId)->first();

    if (!$group || $group->user_id !== $request->user()->id) {
        return response()->json(['success' => false, 'message' => 'Je bent niet de eigenaar van deze groep.'], 403);
    }

    DB::table('user_group')
        ->where('id', $groupId)
        ->update(['name' => $request->input('name')]);

    return response()->json(['success' => true, 'message' => 'Groep succesvol bijgewerkt.']);
}



    // Teacher deletes their own group
    public function deleteGroup(Request $request, $groupId)
    {
        if ($request->user()->permissions !== 'teacher') {
            return response()->json(['success' => false, 'message' => 'Geen toegang, alleen docenten mogen dit doen.'], 403);
        }

        // Controleer of de docent de eigenaar is van de groep
        $group = DB::table('user_group')->where('id', $groupId)->first();
        if (!$group || $group->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Je kunt deze groep niet verwijderen, omdat je niet de eigenaar bent.'], 403);
        }

        $deleted = DB::table('user_group')->where('id', $groupId)->delete();

        if ($deleted) {
            return response()->json(['success' => true, 'message' => 'Groep succesvol verwijderd.']);
        } else {
            return response()->json(['success' => false, 'message' => 'Groep niet gevonden.'], 404);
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
                'email' => 'required|email|exists:users,email',
            ]);
    
            $student = User::where('email', $request->email)->first();
            if (!$student) {
                return response()->json(['success' => false, 'message' => 'Student niet gevonden.'], 404);
            }
    
            $group = DB::table('user_group')->where('id', $groupId)->first();
            if (!$group || $group->user_id !== $request->user()->id) {
                return response()->json(['success' => false, 'message' => 'Je kunt deze student niet aan deze groep toevoegen.'], 403);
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
    
            return response()->json(['success' => true, 'message' => 'Student toegevoegd aan de groep.']);
    
        } catch (\Exception $e) {
            Log::error('Fout bij het toevoegen van een student aan een groep: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Er is een fout opgetreden bij het toevoegen van de student aan de groep.'], 500);
        }
    }
    

    // Teacher removes student from their group
    public function removeStudentFromGroup(Request $request, $groupId, $userId)
    {
        if ($request->user()->permissions !== 'teacher') {
            return response()->json(['success' => false, 'message' => 'Geen toegang, alleen docenten mogen dit doen.'], 403);
        }

        // Controleer of de docent de eigenaar is van de groep
        $group = DB::table('user_group')->where('id', $groupId)->first();
        if (!$group || $group->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Je kunt deze student niet verwijderen uit deze groep.'], 403);
        }

        $deleted = DB::table('studentGroup')
            ->where('group_id', $groupId)
            ->where('user_id', $userId)
            ->delete();

        if ($deleted) {
            return response()->json(['success' => true, 'message' => 'Student verwijderd uit de groep.'],200);
        } else {
            return response()->json(['success' => false, 'message' => 'Student of groep niet gevonden.'], 404);
        }
    }
}