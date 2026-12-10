<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Modal (AJAX) requests get JSON back, normal requests get a redirect with a flash message.
     */
    protected function respond(Request $request, string $message, string $redirectTo): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect($redirectTo)->with('success', $message);
    }
}
