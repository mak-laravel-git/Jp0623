<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\Notices\AdminNewMemberMail;
use App\Mail\Notices\WelcomeMemberMail;
use App\Services\NotificationMailer;
use App\Support\RegisterOtp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RegisterOtpVerifyController extends Controller
{
    public function store(Request $request, NotificationMailer $mailer): JsonResponse
    {
        $validated = $request->validate([
            'email_otp' => ['required', 'digits:6'],
        ]);

        $user = $request->user();
        $email = strtolower(trim($user->email));

        if (! RegisterOtp::verify($email, $validated['email_otp'])) {
            throw ValidationException::withMessages([
                'email_otp' => __('The verification code is invalid or has expired.'),
            ]);
        }

        RegisterOtp::forget($email);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $profile = $user->operatorProfile;
        // Only the very first confirmation is a new member; later ones follow an email change.
        $isNewMember = $profile !== null && $profile->email_code_confirmed_at === null;

        $profile?->update([
            'email_code_confirmed_at' => now(),
        ]);

        if ($isNewMember) {
            $mailer->toUser($user->email, new WelcomeMemberMail((string) $profile->first_name));
            $mailer->toAdmins(new AdminNewMemberMail(
                userId: $user->id,
                memberName: $user->name,
                memberEmail: $user->email,
                company: $profile->company_name,
                city: $profile->primary_city,
            ));
        }

        return response()->json([
            'message' => 'Email verified.',
        ]);
    }
}
