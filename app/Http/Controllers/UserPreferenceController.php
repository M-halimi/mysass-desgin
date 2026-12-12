<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserPreferenceController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'locale' => ['sometimes', 'required', 'string', 'in:en,fr,ar'],
            'theme' => ['sometimes', 'required', 'string', 'in:light,dark'],
        ]);

        $request->user()->fill($validated)->save();

        return response()->json([
            'locale' => $request->user()->locale,
            'theme' => $request->user()->theme,
        ]);
    }
}
