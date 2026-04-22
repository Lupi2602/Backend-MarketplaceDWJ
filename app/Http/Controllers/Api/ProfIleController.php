<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    // GET PROFILE
    public function show(Request $request)
    {
        return response()->json([
            'status' => true,
            'data' => $request->user()
        ]);
    }

    // UPDATE PROFILE
    public function update(Request $request)
    {
        $user = $request->user();

        // Validasi data yang boleh diubah user
        $validated = $request->validate([
            'name'    => 'string|max:255',
            'email'   => 'email|unique:users,email,' . $user->id,
            'no_hp'   => 'nullable|string|max:20',
            'alamat'  => 'nullable|string',
            'password' => 'nullable|min:6',
        ]);

        // Jika password dikirim → hash
        if ($request->filled('password')) {
            $validated['password'] = Hash::make($request->password);
        } else {
            unset($validated['password']);
        }

        // Update profil
        $user->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Profil berhasil diperbarui',
            'data' => $user,
        ]);
    }
}
