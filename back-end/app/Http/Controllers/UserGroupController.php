<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use App\Models\Group;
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
  // Teacher gets all their groups or groups for a specific user
public function getGroups(Request $request, $userId = null)
{
    // If no user ID is provided, fetch the groups of the currently authenticated user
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
    public function addStudentToGroup(Request $request)
    {
        if ($request->user()->permissions !== 'teacher') {
            return response()->json(['success' => false, 'message' => 'Geen toegang, alleen docenten mogen dit doen.'], 403);
        }

        $request->validate([
            'group_id' => 'required|exists:user_group,id',
            'user_id' => 'required|exists:users,id',
        ]);

        // Controleer of de docent de eigenaar is van de groep
        $group = DB::table('user_group')->where('id', $request->group_id)->first();
        if (!$group || $group->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Je kunt deze student niet aan deze groep toevoegen.'], 403);
        }

        // Controleer of de gebruiker al in de groep zit
        $exists = DB::table('studentGroup')
            ->where('group_id', $request->group_id)
            ->where('user_id', $request->user_id)
            ->exists();

        if ($exists) {
            return response()->json(['success' => false, 'message' => 'Student zit al in de groep.'], 400);
        }

        // Voeg student toe aan de groep
        DB::table('studentGroup')->insert([
            'group_id' => $request->group_id,
            'user_id' => $request->user_id,
        ]);

        return response()->json(['success' => true, 'message' => 'Student toegevoegd aan de groep.']);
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
            return response()->json(['success' => true, 'message' => 'Student verwijderd uit de groep.']);
        } else {
            return response()->json(['success' => false, 'message' => 'Student of groep niet gevonden.'], 404);
        }
    }
}