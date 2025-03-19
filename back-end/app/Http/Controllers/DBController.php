<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

use App\Models\User;

class DBController extends Controller
{
    private $items = [
        'users',
        
    ];

    public function getItems(){
        return $this->items;
    }

    public function getItem(Request $request, $item, $id = null)
    {
        $query = DB::table($item);

        if ($id) {
            $query->where('id', $id);
            $result = $query->first();
        } else {
            $filters = $request->query('filter');
            if ($filters) {
                foreach ($filters as $key => $value) {
                    // if ($key == 'building_id') {
                    //     if (!CheckService::checkBuildingUser($value)){
                    //         return response()->json([
                    //             'error' => 'Unauthorized',
                    //             'message' => 'Not your building',
                    //         ], 403);
                    //     }
                    // }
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
