<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Identity\Actions\AuthenticateUser;
use App\Domain\Identity\Actions\VerifyTwoFactorChallenge;
use App\Domain\Identity\Services\TwoFactor;
use App\Http\Api\ApiError;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IssueTokenRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthTokenController extends Controller
{
    /**
     * Signs in and returns a token that works for THIS school only (the school is the host the
     * request was sent to). Wrong details, an unknown account and a non-member all answer the same.
     */
    public function store(
        IssueTokenRequest $request,
        AuthenticateUser $authenticate,
        TwoFactor $twoFactor,
        VerifyTwoFactorChallenge $challenge,
        RecordAudit $audit,
    ): JsonResponse {
        $user = $authenticate->handle($request->string('identifier')->toString(), $request->string('password')->toString(), $request->ip());

        if ($user === null) {
            throw new ApiError(401, 'invalid_credentials');
        }

        if ($twoFactor->isEnabled($user)) {
            $code = $request->string('two_factor_code')->toString();

            if ($code === '') {
                throw new ApiError(401, 'two_factor_required');
            }

            if (! $challenge->handle($user, $code)) {
                throw new ApiError(401, 'invalid_credentials');
            }
        }

        $token = $user->createToken($request->string('device_name')->toString());
        $audit->handle('auth.token_issued', actor: AuditActor::user($user->id));

        return response()->json(['data' => [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
        ]], 201);
    }

    /** Ends the token that made this request. */
    public function destroy(Request $request, RecordAudit $audit): JsonResponse
    {
        // The token (sanctum) is what authenticated this request, so ask for the request's own user.
        $user = $request->user();

        if ($user instanceof User) {
            $user->currentAccessToken()->delete();
            $audit->handle('auth.token_revoked', actor: AuditActor::user($user->id));
        }

        return response()->json(null, 204);
    }
}
