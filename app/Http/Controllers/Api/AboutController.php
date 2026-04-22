<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\Team;

class AboutController extends Controller
{
    public function index()
    {
        $story = Profile::where('tipe', 'story')->first();

        $mission = Profile::where('tipe', 'mission')->first();

        $team = Team::all();

        return response()->json([
            'story' => $story,
            'mission' => $mission,
            'team' => $team
        ], 200);
    }
}
