<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->email === null) {
            return response()->json([
                'status' => 'email_verification_unavailable',
                'message' => __('messages.email_required_for_verification'),
            ], 409);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'status' => 'email_already_verified',
                'message' => __('messages.email_already_verified'),
            ]);
        }

        $user->sendEmailVerificationNotification();

        return response()->json([
            'status' => 'verification_link_sent',
            'message' => __('messages.verification_link_sent'),
        ]);
    }
}
