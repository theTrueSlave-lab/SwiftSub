<?php

namespace App\Http\Controllers;

use App\Services\WebAuthnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WebAuthnController extends Controller
{
    public function __construct(private readonly WebAuthnService $webAuthn) {}

    /** Show fingerprint management page */
    public function index(): View
    {
        $user = Auth::user();
        $credentials = $user->webauthnCredentials()->latest()->get();
        
        return view('profile.webauthn', [
            'credentials' => $credentials,
            'rpId' => $this->webAuthn->getRpId(),
        ]);
    }

    /** Registration options */
    public function registerOptions(Request $request): JsonResponse
    {
        $user = $request->user();
        $options = $this->webAuthn->getRegisterOptions($user);
        
        return response()->json($options);
    }

    /** Verify registration */
    public function registerVerify(Request $request): JsonResponse
    {
        $request->validate([
            'id' => 'required|string',
            'rawId' => 'required|string',
            'response' => 'required|array',
            'type' => 'required|string',
        ]);

        $result = $this->webAuthn->verifyRegistration($request->all(), $request->user());

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /** Login options - can be called without auth (for fingerprint login) */
    public function loginOptions(Request $request): JsonResponse
    {
        $email = $request->input('email');
        $user = null;

        if ($email) {
            $user = \App\Models\User::where('email', $email)->first();
        }

        // If user is already logged in via session, use that
        if (!$user && Auth::check()) {
            $user = Auth::user();
        }

        $options = $this->webAuthn->getLoginOptions($user, $email);

        return response()->json($options);
    }

    /** Verify login */
    public function loginVerify(Request $request): JsonResponse
    {
        $request->validate([
            'id' => 'required|string',
            'rawId' => 'required|string',
            'response' => 'required|array',
            'type' => 'required|string',
        ]);

        $email = $request->input('email');
        $result = $this->webAuthn->verifyLogin($request->all(), $email);

        if ($result['success']) {
            $user = $result['user'];

            // Same trust gates as password login: never authenticate a
            // deactivated account, and require a verified email.
            if (! $user->is_active) {
                return response()->json(['success' => false, 'message' => 'This account has been deactivated. Contact support.'], 403);
            }

            if (! $user->hasVerifiedEmail()) {
                return response()->json(['success' => false, 'message' => 'Verify your email address before signing in.'], 403);
            }

            // Log the user in - no last_login_at column, just login
            Auth::login($user, $request->boolean('remember', true));
            $request->session()->regenerate();

            return response()->json([
                'success' => true,
                'message' => 'Fingerprint verified - welcome back!',
                'redirect' => route('dashboard'),
            ]);
        }

        return response()->json($result, 422);
    }

    /** Delete a credential */
    public function destroy(Request $request, \App\Models\WebAuthnCredential $credential): JsonResponse
    {
        if ($credential->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $credential->delete();

        return response()->json(['success' => true, 'message' => 'Fingerprint removed']);
    }
}
