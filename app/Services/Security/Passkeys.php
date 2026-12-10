<?php

namespace App\Services\Security;

use App\Models\AdminUser;
use App\Models\Passkey;
use Illuminate\Http\Request;
use lbuchs\WebAuthn\Binary\ByteBuffer;
use lbuchs\WebAuthn\WebAuthn;

/**
 * Passkeys (WebAuthn). The device must verify the person (PIN, fingerprint or face), so a passkey sign-in is already
 * two factors. A passkey belongs to the domain it was created on. Needs HTTPS, or http://localhost while developing.
 */
class Passkeys
{
    public function registrationOptions(Request $request, AdminUser $user): object
    {
        $server = $this->server($request);
        $existing = $user->passkeys->map(fn (Passkey $p) => self::decode($p->credential_id))->all();
        $options = $server->getCreateArgs('admin-'.$user->id, $user->email, $user->name, 60, 'required', 'required', null, $existing);
        $request->session()->put('passkey.challenge', self::encode($server->getChallenge()->getBinaryString()));

        return $options;
    }

    public function register(Request $request, AdminUser $user, string $name, string $clientData, string $attestation): Passkey
    {
        $client = self::decode($clientData);
        $this->checkOrigin($request, $client);
        $data = $this->server($request)->processCreate($client, self::decode($attestation), $this->challenge($request), true, true, false);

        return $user->passkeys()->create([
            'name' => $name,
            'credential_hash' => hash('sha256', $data->credentialId),
            'credential_id' => self::encode($data->credentialId),
            'public_key' => $data->credentialPublicKey,
            'sign_count' => (int) $data->signatureCounter,
        ]);
    }

    public function loginOptions(Request $request): object
    {
        $server = $this->server($request);
        $options = $server->getGetArgs([], 60, true, true, true, true, true, 'required');
        $request->session()->put('passkey.challenge', self::encode($server->getChallenge()->getBinaryString()));

        return $options;
    }

    /** The admin who owns the passkey that signed the challenge. Throws when anything does not check out. */
    public function authenticate(Request $request, string $credentialId, string $clientData, string $authenticatorData, string $signature): AdminUser
    {
        $passkey = Passkey::where('credential_hash', hash('sha256', self::decode($credentialId)))->firstOrFail();
        $client = self::decode($clientData);
        $this->checkOrigin($request, $client);

        $server = $this->server($request);
        $server->processGet($client, self::decode($authenticatorData), self::decode($signature), $passkey->public_key, $this->challenge($request), (int) $passkey->sign_count, true);
        $passkey->update(['sign_count' => (int) $server->getSignatureCounter(), 'last_used_at' => now()]);

        return $passkey->user;
    }

    public static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    public static function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'));
    }

    private function server(Request $request): WebAuthn
    {
        // The last argument makes the library write binary values as base64url strings in the JSON it returns.
        return new WebAuthn(config('gotour.admin_name'), $request->getHost(), ['none'], true);
    }

    /** One challenge, one use. */
    private function challenge(Request $request): ByteBuffer
    {
        $challenge = $request->session()->pull('passkey.challenge');
        abort_if(! $challenge, 422, 'This passkey request has expired. Try again.');

        return new ByteBuffer(self::decode($challenge));
    }

    /** The library only checks that the origin ENDS with our domain, so check the whole origin here. */
    private function checkOrigin(Request $request, string $clientData): void
    {
        $origin = json_decode($clientData)->origin ?? null;
        abort_unless($origin === $request->getSchemeAndHttpHost(), 422, 'This passkey was made for a different address.');
    }
}
