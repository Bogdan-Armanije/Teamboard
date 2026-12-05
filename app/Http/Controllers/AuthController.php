<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use function Pest\Laravel\json;

class AuthController extends Controller
{

    public function register(Request $request){
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255','min:3'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8','max:255','confirmed'],
        ]);

       $user = User::create($validated);
       $token = $user->createToken('authToken')->plainTextToken;

        return response()->json([
            'user' => $user,
            'access_token' => $token,
        ],201);

    }


    public function login(Request $request){
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'exists:users'],
            'password' => ['required', 'string', 'min:8','max:255'],
        ]);

        $user = User::where('email', $request->email)->first();

        if(!$user ||  !\Hash::check($request->password, $user->password)){
            return response()->json(['error' => 'login credentials are not good'],422);
        }

        $token = $user->createToken('authToken')->plainTextToken;
        return response()->json([
            'user' => $user,
            'access_token' => $token,
        ]);

    }


    public function logout(Request $request){
        $request->user()->currentAccessToken()->delete();
        return response()->noContent();
    }

}
