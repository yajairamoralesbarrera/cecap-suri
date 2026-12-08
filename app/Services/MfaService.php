<?php

namespace App\Services;

use App\Models\InstitutionSetting;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MfaService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public const PERIOD_SECONDS = 30;

    public const DIGITS = 6;

    /**
     * Determina si un usuario requiere verificación MFA (2FA) según su política individual
     * ('heredar_rol' | 'obligatorio' | 'exento') y los roles parametrizados en Dirección → Tab 5.
     * Por defecto: activo en los 6 roles internos operativos; DESACTIVADO en super_admin y alumna.
     */
    public function userRequiresMfa(User $user): bool
    {
        $settings = InstitutionSetting::current();
        if (! $settings->isMfaEnabled()) {
            return false;
        }

        $policy = (string) ($user->mfa_policy ?: 'heredar_rol');
        if ($policy === 'obligatorio') {
            return true;
        }
        if ($policy === 'exento') {
            return false;
        }

        // Heredar de los roles configurados en Dirección → Tab 5
        $requiredRoles = $settings->mfaRequiredRoles();
        $userRoles = $user->getRoleNames()->all();

        // Si el usuario tiene super_admin y super_admin NO está marcado en mfa_required_roles,
        // respetamos que super_admin quede sin MFA hasta que se solicite explícitamente.
        if (in_array('super_admin', $userRoles, true) && ! in_array('super_admin', $requiredRoles, true)) {
            return false;
        }

        return count(array_intersect($userRoles, $requiredRoles)) > 0;
    }

    public function hasConfirmedMfa(User $user): bool
    {
        return filled($user->mfa_secret) && $user->mfa_confirmed_at !== null;
    }

    /**
     * Genera un secreto TOTP Base32 criptográficamente seguro (160 bits).
     */
    public function generateSecret(int $byteLength = 20): string
    {
        return $this->base32Encode(random_bytes($byteLength));
    }

    /**
     * Asegura que el usuario tenga un secreto TOTP pendiente almacenado cifrado y devuelve el secreto en claro para el QR.
     */
    public function ensurePendingSecret(User $user): string
    {
        if (filled($user->mfa_secret)) {
            try {
                return Crypt::decryptString((string) $user->mfa_secret);
            } catch (\Throwable) {
                // Regenerar si la llave APP_KEY rotó
            }
        }

        $plainSecret = $this->generateSecret();
        $user->update([
            'mfa_secret' => Crypt::encryptString($plainSecret),
        ]);

        return $plainSecret;
    }

    public function decryptSecret(User $user): ?string
    {
        if (! filled($user->mfa_secret)) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $user->mfa_secret);
        } catch (\Throwable) {
            return null;
        }
    }

    public function provisioningUri(User $user, string $plainSecret): string
    {
        $issuer = 'EMGB Campus CeCap SURI';
        $label = rawurlencode($issuer.':'.$user->email);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $label,
            $plainSecret,
            rawurlencode($issuer),
            self::DIGITS,
            self::PERIOD_SECONDS
        );
    }

    public function qrSvgDataUri(User $user, string $plainSecret, int $size = 210): string
    {
        $renderer = new ImageRenderer(new RendererStyle($size, 2), new SvgImageBackEnd);
        $svg = (new Writer($renderer))->writeString($this->provisioningUri($user, $plainSecret));

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Calcula el código TOTP RFC 6238 de 6 dígitos para un secreto Base32 y un timestamp dado.
     */
    public function computeTotp(string $plainSecret, ?int $timestamp = null): string
    {
        $ts = $timestamp ?? time();
        $counter = (int) floor($ts / self::PERIOD_SECONDS);
        $key = $this->base32Decode($plainSecret);

        $binaryCounter = pack('N*', 0).pack('N*', $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        ) % (10 ** self::DIGITS);

        return str_pad((string) $truncated, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Verifica un código TOTP de 6 dígitos con ventana ±$window pasos (30 segundos cada paso).
     */
    public function verifyTotp(string $plainSecret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $clean = preg_replace('/\D+/', '', $code) ?? '';
        if (strlen($clean) !== self::DIGITS) {
            return false;
        }

        $now = $timestamp ?? time();
        for ($step = -$window; $step <= $window; $step++) {
            $expected = $this->computeTotp($plainSecret, $now + ($step * self::PERIOD_SECONDS));
            if (hash_equals($expected, $clean)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Confirma la configuración inicial de MFA de un usuario y genera 8 códigos de respaldo de un solo uso.
     *
     * @return list<string>|null Lista de 8 códigos en claro (solo mostrados una vez), o null si el código falló.
     */
    public function confirmSetup(User $user, string $code): ?array
    {
        $secret = $this->decryptSecret($user);
        if (! $secret || ! $this->verifyTotp($secret, $code)) {
            return null;
        }

        $plainCodes = [];
        $hashedCodes = [];
        for ($i = 0; $i < 8; $i++) {
            $raw = strtoupper(Str::random(4).'-'.Str::random(4));
            $plainCodes[] = $raw;
            $hashedCodes[] = Hash::make($raw);
        }

        $user->update([
            'mfa_confirmed_at' => now(),
            'mfa_recovery_codes' => $hashedCodes,
        ]);

        AuditService::log('auth.mfa_confirmed', 'seguridad', $user, null, ['mfa_confirmed' => true]);

        return $plainCodes;
    }

    /**
     * Verifica un código TOTP o un código de respaldo de un solo uso para un usuario con MFA confirmado.
     */
    public function verifyChallenge(User $user, string $input): bool
    {
        $secret = $this->decryptSecret($user);
        if ($secret && $this->verifyTotp($secret, $input)) {
            return true;
        }

        // Probar contra códigos de respaldo de un solo uso
        $cleanBackup = strtoupper(trim($input));
        $storedHashes = is_array($user->mfa_recovery_codes) ? $user->mfa_recovery_codes : [];
        foreach ($storedHashes as $idx => $hash) {
            if (is_string($hash) && Hash::check($cleanBackup, $hash)) {
                unset($storedHashes[$idx]);
                $user->update(['mfa_recovery_codes' => array_values($storedHashes)]);
                AuditService::log('auth.mfa_recovery_code_used', 'seguridad', $user, null, [
                    'remaining_codes' => count($storedHashes),
                ]);

                return true;
            }
        }

        return false;
    }

    /**
     * Restablece la vinculación MFA de un usuario (ej. cambio o pérdida de celular), obligándole a configurar un nuevo QR.
     */
    public function resetUserMfa(User $actor, User $target, ?string $reason = null): void
    {
        if ($target->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            abort(403, 'Solo un Super Administrador puede modificar o restablecer el MFA de otro Super Administrador.');
        }

        $old = ['mfa_confirmed_at' => $target->mfa_confirmed_at?->toIso8601String()];
        $target->update([
            'mfa_secret' => null,
            'mfa_recovery_codes' => null,
            'mfa_confirmed_at' => null,
            'updated_by' => $actor->id,
        ]);

        AuditService::log(
            event: 'users.mfa_reset',
            module: 'direccion',
            auditable: $target,
            oldValues: $old,
            newValues: ['mfa_confirmed_at' => null],
            reason: $reason ?: 'Restablecimiento administrativo de MFA (2FA)'
        );
    }

    protected function base32Encode(string $binary): string
    {
        $bits = '';
        foreach (str_split($binary) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }
            $encoded .= self::BASE32_ALPHABET[bindec($chunk)];
        }

        return $encoded;
    }

    protected function base32Decode(string $encoded): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z2-7]/', '', $encoded) ?? '');
        $bits = '';
        foreach (str_split($clean) as $char) {
            $pos = strpos(self::BASE32_ALPHABET, $char);
            if ($pos !== false) {
                $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
            }
        }

        $binary = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $binary .= chr(bindec($byte));
            }
        }

        return $binary;
    }
}
