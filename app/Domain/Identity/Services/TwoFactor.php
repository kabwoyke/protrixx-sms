<?php

declare(strict_types=1);

namespace App\Domain\Identity\Services;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Identity\Models\UserTwoFactor;
use App\Domain\Platform\SupportSession;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Time-based one-time passwords (authenticator apps) with single-use recovery codes.
 * A code is accepted once: the accepted time step is stored and never accepted again.
 */
final class TwoFactor
{
    public const RECOVERY_CODE_COUNT = 8;

    public function __construct(private readonly Google2FA $google2fa, private readonly RecordAudit $audit) {}

    /**
     * Starts enrolment: a fresh secret, not yet confirmed. Replaces any unconfirmed attempt.
     *
     * @return array{secret: string, uri: string, qr_svg: string}
     */
    public function beginEnrolment(User $user): array
    {
        SupportSession::forbid();

        $secret = $this->google2fa->generateSecretKey(32);

        UserTwoFactor::query()->updateOrCreate(
            ['user_id' => $user->id],
            ['secret' => $secret, 'recovery_codes' => [], 'confirmed_at' => null, 'last_used_step' => null],
        );

        return ['secret' => $secret, 'uri' => $this->uri($user, $secret), 'qr_svg' => $this->qrSvgFor($user, $secret)];
    }

    public function qrSvgFor(User $user, string $secret): string
    {
        return $this->qrSvg($this->uri($user, $secret));
    }

    /**
     * Confirms enrolment with a first valid code and returns the recovery codes ONCE, in plain
     * text. Only their hashes are kept.
     *
     * @return list<string>|null null when the code is wrong or there is nothing to confirm
     */
    public function confirmEnrolment(User $user, string $code): ?array
    {
        SupportSession::forbid();

        $record = $user->twoFactor()->first();

        if ($record === null || $record->isConfirmed() || ! $this->acceptCode($record, $code)) {
            return null;
        }

        $plain = [];
        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $plain[] = Str::lower(Str::random(5).'-'.Str::random(5));
        }

        $record->forceFill([
            'confirmed_at' => now(),
            'recovery_codes' => array_map(static fn (string $c): string => Hash::make($c), $plain),
        ])->save();

        $this->audit->handle('auth.two_factor_enabled', actor: AuditActor::user($user->id));

        return $plain;
    }

    public function isEnabled(User $user): bool
    {
        return $user->twoFactor()->whereNotNull('confirmed_at')->exists();
    }

    /** Checks a sign-in challenge: an authenticator code, or a recovery code (which is then used up). */
    public function verifyChallenge(User $user, string $input): bool
    {
        $record = $user->twoFactor()->first();

        if ($record === null || ! $record->isConfirmed()) {
            return false;
        }

        $input = trim($input);

        if (preg_match('/^\d{6}$/', $input) === 1) {
            return $this->acceptCode($record, $input);
        }

        $used = $this->consumeRecoveryCode($record, $input);

        if ($used) {
            $this->audit->handle('auth.recovery_code_used', actor: AuditActor::user($user->id));
        }

        return $used;
    }

    public function disable(User $user): void
    {
        SupportSession::forbid();

        UserTwoFactor::query()->where('user_id', $user->id)->delete();

        $this->audit->handle('auth.two_factor_disabled', actor: AuditActor::user($user->id));
    }

    private function uri(User $user, string $secret): string
    {
        return $this->google2fa->getQRCodeUrl((string) config('app.name'), $user->email ?? $user->phone ?? $user->id, $secret);
    }

    private function acceptCode(UserTwoFactor $record, string $code): bool
    {
        // A baseline of 0 (not null) makes the library return the matched step instead of plain true.
        $step = $this->google2fa->verifyKeyNewer($record->secret, trim($code), $record->last_used_step ?? 0, 1, intdiv(now()->getTimestamp(), 30));

        if ($step === false) {
            return false;
        }

        $record->forceFill(['last_used_step' => (int) $step])->save();

        return true;
    }

    private function consumeRecoveryCode(UserTwoFactor $record, string $input): bool
    {
        $input = Str::lower($input);

        foreach ($record->recovery_codes as $index => $hash) {
            if (Hash::check($input, $hash)) {
                $remaining = $record->recovery_codes;
                unset($remaining[$index]);
                $record->forceFill(['recovery_codes' => array_values($remaining)])->save();

                return true;
            }
        }

        return false;
    }

    private function qrSvg(string $uri): string
    {
        return (new Writer(new ImageRenderer(new RendererStyle(192, 1), new SvgImageBackEnd)))->writeString($uri);
    }
}
