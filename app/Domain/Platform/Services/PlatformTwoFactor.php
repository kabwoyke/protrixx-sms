<?php

declare(strict_types=1);

namespace App\Domain\Platform\Services;

use App\Domain\Platform\Models\PlatformAdmin;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Authenticator-app codes and single-use recovery codes for Protrixx staff. Mandatory: an admin
 * without it can never reach the console. A code is accepted once (its time step is remembered).
 */
final class PlatformTwoFactor
{
    public const RECOVERY_CODE_COUNT = 8;

    public function __construct(private readonly Google2FA $google2fa) {}

    /**
     * Starts (or restarts) enrolment with a fresh, unconfirmed secret. Refuses once confirmed, so
     * a signed-in session can never silently swap the second factor.
     *
     * @return array{secret: string, qr_svg: string}|null null if already enrolled
     */
    public function begin(PlatformAdmin $admin): ?array
    {
        if ($admin->hasTwoFactor()) {
            return null;
        }

        $secret = $this->google2fa->generateSecretKey(32);
        $admin->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => [], 'two_factor_last_step' => null])->save();

        return $this->display($admin);
    }

    /**
     * @return array{secret: string, qr_svg: string}|null
     */
    public function display(PlatformAdmin $admin): ?array
    {
        if ($admin->two_factor_secret === null || $admin->hasTwoFactor()) {
            return null;
        }

        $uri = $this->google2fa->getQRCodeUrl((string) config('app.name').' console', $admin->email, $admin->two_factor_secret);

        return [
            'secret' => $admin->two_factor_secret,
            'qr_svg' => (new Writer(new ImageRenderer(new RendererStyle(192, 1), new SvgImageBackEnd)))->writeString($uri),
        ];
    }

    /**
     * @return list<string>|null the recovery codes, shown once; null when the code is wrong
     */
    public function confirm(PlatformAdmin $admin, string $code): ?array
    {
        if ($admin->hasTwoFactor() || $admin->two_factor_secret === null || ! $this->acceptCode($admin, $code)) {
            return null;
        }

        $plain = [];
        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $plain[] = Str::lower(Str::random(5).'-'.Str::random(5));
        }

        $admin->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => array_map(static fn (string $c): string => Hash::make($c), $plain),
        ])->save();

        return $plain;
    }

    /**
     * @return 'code'|'recovery'|null which kind of credential was accepted
     */
    public function verify(PlatformAdmin $admin, string $input): ?string
    {
        if (! $admin->hasTwoFactor()) {
            return null;
        }

        $input = trim($input);

        if (preg_match('/^\d{6}$/', $input) === 1) {
            return $this->acceptCode($admin, $input) ? 'code' : null;
        }

        return $this->consumeRecoveryCode($admin, $input) ? 'recovery' : null;
    }

    private function acceptCode(PlatformAdmin $admin, string $code): bool
    {
        $step = $this->google2fa->verifyKeyNewer((string) $admin->two_factor_secret, trim($code), $admin->two_factor_last_step ?? 0, 1, intdiv(now()->getTimestamp(), 30));

        if ($step === false) {
            return false;
        }

        $admin->forceFill(['two_factor_last_step' => (int) $step])->save();

        return true;
    }

    private function consumeRecoveryCode(PlatformAdmin $admin, string $input): bool
    {
        $input = Str::lower($input);
        $codes = $admin->two_factor_recovery_codes ?? [];

        foreach ($codes as $index => $hash) {
            if (Hash::check($input, $hash)) {
                unset($codes[$index]);
                $admin->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }
}
