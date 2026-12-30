<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParentAccount;
use App\Services\ParentPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ParentAuthController extends Controller
{
    /** @var ParentPortalService */
    protected $parentService;

    public function __construct(ParentPortalService $parentService)
    {
        $this->parentService = $parentService;
    }

    /**
     * First-time or recovery login using Registered Parent Mobile + Child DOB or Admission No.
     */
    public function loginVerify(Request $request)
    {
        $validated = $request->validate([
            'mobile' => 'required|string|min:8|max:20',
            'verification_type' => 'nullable|in:dob,admission_no',
            'verification_value' => 'required|string|max:100',
            'device_name' => 'nullable|string|max:100',
        ]);

        $normalizedMobile = $this->parentService->normalizeMobile($validated['mobile']);
        $students = $this->parentService->findLinkedStudents($normalizedMobile);

        if ($students->isEmpty()) {
            return response()->json([
                'message' => 'No active student record is linked to this parent mobile number.',
            ], 404);
        }

        $verificationType = $validated['verification_type'] ?? 'dob';
        $matchedStudent = $this->parentService->matchesVerification(
            $students,
            $verificationType,
            $validated['verification_value']
        );

        if (! $matchedStudent) {
            $label = $verificationType === 'admission_no' ? 'Admission Number' : 'Date of Birth';
            return response()->json([
                'message' => "The entered {$label} does not match any child registered with this mobile number.",
            ], 422);
        }

        $parent = ParentAccount::firstOrNew(['mobile' => $normalizedMobile]);
        if ($parent->exists && ! $parent->is_active) {
            return response()->json([
                'message' => 'Parent account is inactive. Please contact the school office.',
            ], 403);
        }

        $parent->parent_name = $this->parentService->resolveParentName($parent, $students);
        $parent->device_name = $validated['device_name'] ?? $parent->device_name ?? 'Parent Mobile App';
        $parent->last_login_at = now();
        if (! $parent->exists) {
            $parent->is_active = true;
        }
        $parent->save();

        $tokenName = $validated['device_name'] ?? 'parent-mobile';
        $token = $parent->createToken($tokenName, ['parent'])->plainTextToken;

        return response()->json([
            'message' => 'Login verified successfully.',
            'data' => [
                'token' => $token,
                'has_pin' => $parent->hasPin(),
                'parent' => $this->formatParentPayload($parent),
                'children' => $students->map(function ($student) {
                    return $this->parentService->formatStudentCard($student);
                })->values()->all(),
            ],
        ]);
    }

    /**
     * Quick returning-parent login using Registered Mobile + 4-6 digit PIN.
     */
    public function loginWithPin(Request $request)
    {
        $validated = $request->validate([
            'mobile' => 'required|string|min:8|max:20',
            'pin' => 'required|string|regex:/^\d{4,6}$/',
            'device_name' => 'nullable|string|max:100',
        ]);

        $normalizedMobile = $this->parentService->normalizeMobile($validated['mobile']);
        $parent = ParentAccount::where('mobile', $normalizedMobile)->first();

        if (! $parent || ! $parent->hasPin()) {
            return response()->json([
                'message' => 'PIN not set yet. Please sign in using Registered Mobile + Child DOB / Admission No first.',
            ], 422);
        }

        if (! $parent->is_active) {
            return response()->json([
                'message' => 'Parent account is inactive. Please contact the school office.',
            ], 403);
        }

        if (! Hash::check($validated['pin'], $parent->pin_hash)) {
            return response()->json([
                'message' => 'Invalid mobile number or PIN.',
            ], 401);
        }

        $students = $this->parentService->findLinkedStudents($normalizedMobile);
        if ($students->isEmpty()) {
            return response()->json([
                'message' => 'No active students found for this mobile number.',
            ], 404);
        }

        $parent->parent_name = $this->parentService->resolveParentName($parent, $students);
        $parent->device_name = $validated['device_name'] ?? $parent->device_name;
        $parent->last_login_at = now();
        $parent->save();

        $tokenName = $validated['device_name'] ?? 'parent-mobile';
        $token = $parent->createToken($tokenName, ['parent'])->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'data' => [
                'token' => $token,
                'has_pin' => true,
                'parent' => $this->formatParentPayload($parent),
                'children' => $students->map(function ($student) {
                    return $this->parentService->formatStudentCard($student);
                })->values()->all(),
            ],
        ]);
    }

    /**
     * Set or update 4-6 digit app PIN for authenticated parent.
     */
    public function setPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => 'required|string|regex:/^\d{4,6}$/|confirmed',
        ]);

        /** @var ParentAccount $parent */
        $parent = $request->user();
        $parent->pin_hash = Hash::make($validated['pin']);
        $parent->save();

        return response()->json([
            'message' => 'Security PIN updated successfully.',
            'data' => [
                'has_pin' => true,
            ],
        ]);
    }

    /**
     * Return authenticated parent account and linked children.
     */
    public function me(Request $request)
    {
        /** @var ParentAccount $parent */
        $parent = $request->user();
        $students = $this->parentService->findLinkedStudents($parent->mobile);

        return response()->json([
            'data' => [
                'has_pin' => $parent->hasPin(),
                'parent' => $this->formatParentPayload($parent),
                'children' => $students->map(function ($student) {
                    return $this->parentService->formatStudentCard($student);
                })->values()->all(),
            ],
        ]);
    }

    /**
     * Revoke current access token.
     */
    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    protected function formatParentPayload(ParentAccount $parent): array
    {
        return [
            'id' => $parent->id,
            'mobile' => $parent->mobile,
            'parent_name' => $parent->parent_name,
            'has_pin' => $parent->hasPin(),
            'last_login_at' => $parent->last_login_at ? $parent->last_login_at->toIso8601String() : null,
        ];
    }
}
