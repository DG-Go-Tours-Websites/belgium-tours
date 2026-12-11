<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\History\History;
use App\Models\Setting;
use App\Services\GhlClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Admin > GoHighLevel: the Location ID and the Private Integration token (stored encrypted), an on/off switch, a
 * connection test and the one-click creation of the custom fields. Every form on the site shares one enquiry pipeline,
 * so saving valid credentials here connects all of them.
 */
class GhlController extends Controller
{
    public function edit(GhlClient $ghl)
    {
        $token = $ghl->token();

        return view('admin.ghl', [
            'status' => $ghl->enabled() ? 'on' : ($ghl->paused() ? 'paused' : 'off'),
            'source' => $ghl->source(),
            'locationId' => $ghl->locationId(),
            'tokenHint' => $token ? '••••••••'.substr($token, -4) : null,
            'tokenSaved' => filled(Setting::get('ghl_api_token')),
            'sendOn' => ! $ghl->paused(),
            'fieldCount' => count(\App\Services\Ghl\GhlFields::definitions()),
        ]);
    }

    public function update(Request $request, GhlClient $ghl)
    {
        $data = $request->validate(self::rules(), ['location_id.regex' => 'The Location ID can only contain letters, numbers, dashes and underscores.']);

        app(History::class)->track('settings', 'ghl', fn () => $this->persist($request, $data, $ghl));

        return back()->with('status', 'GoHighLevel settings saved.');
    }

    public static function rules(): array
    {
        return [
            'location_id' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]*$/'],
            'api_token' => ['nullable', 'string', 'max:400'],
        ];
    }

    private function persist(Request $request, array $data, GhlClient $ghl): void
    {
        Setting::put('ghl_location_id', preg_replace('/\s+/', '', (string) ($data['location_id'] ?? '')) ?: null);

        if ($request->boolean('token_remove')) {
            Setting::put('ghl_api_token', null);
        } elseif (filled($data['api_token'] ?? null)) {
            Setting::put('ghl_api_token', Crypt::encryptString(self::cleanToken($data['api_token'])));
        }
        // A blank token box keeps the saved one.

        Setting::put('ghl_enabled', $request->boolean('send') ? '1' : '0');
        \Illuminate\Support\Facades\Cache::forget('ghl.field_ids.'.$ghl->locationId());
    }

    /** Pasted tokens often carry a trailing newline, surrounding quotes or a "Bearer " prefix: none of those belong to the token. */
    private static function cleanToken(string $raw): string
    {
        $t = preg_replace('/^\s*(authorization:\s*)?bearer\s+/i', '', trim($raw));

        return preg_replace('/[\s"\'`]+/', '', $t);
    }

    public function test(GhlClient $ghl)
    {
        if (blank($ghl->token()) || blank($ghl->locationId())) {
            return back()->withErrors(['ghl' => 'Add and save both the Location ID and the API token first.']);
        }

        try {
            $check = $ghl->checkConnection();
            if (! $check['ok']) {
                $why = match ($check['status']) {
                    401, 403 => 'GoHighLevel rejected the token (error '.$check['status'].'). Check that it is a Private Integration token created in THIS sub-account (Settings > Private Integrations), pasted whole, and that it has the scopes listed below.',
                    404 => 'GoHighLevel does not know that Location ID (error 404). Check it in GoHighLevel > Settings > Business Profile.',
                    default => 'GoHighLevel answered with error '.$check['status'].'.',
                };

                return back()->withErrors(['ghl' => $why.($check['said'] !== '' ? ' GoHighLevel says: "'.mb_substr($check['said'], 0, 160).'".' : '')]);
            }
            $fields = $ghl->fieldStatus();
        } catch (\Throwable $e) {
            return back()->withErrors(['ghl' => 'Could not reach GoHighLevel: '.mb_substr($e->getMessage(), 0, 160)]);
        }

        $have = $fields['total'] - count($fields['missing']);
        $msg = 'Connected'.($check['name'] ? ' to '.$check['name'] : '').". The token can read and write your custom fields and contacts. $have of {$fields['total']} custom fields exist.";
        if ($fields['missing']) {
            $msg .= ' '.count($fields['missing']).(count($fields['missing']) === 1 ? ' is' : ' are').' missing: press "Create missing custom fields".';
        }

        return back()->with('status', $msg);
    }

    public function setup(GhlClient $ghl)
    {
        if (blank($ghl->token()) || blank($ghl->locationId())) {
            return back()->withErrors(['ghl' => 'Add and save both the Location ID and the API token first.']);
        }

        try {
            $r = $ghl->setupFields();
        } catch (\Throwable $e) {
            return back()->withErrors(['ghl' => 'Could not list the custom fields: '.mb_substr($e->getMessage(), 0, 160).' Check the token permissions (see docs/reference/GHL_INTEGRATION.md).']);
        }

        if ($r['failed']) {
            return back()->withErrors(['ghl' => "Created {$r['created']}, already existed {$r['existing']}, but {$r['failed'][0]}".(count($r['failed']) > 1 ? ' (and '.(count($r['failed']) - 1).' more)' : '')]);
        }

        return back()->with('status', "Custom fields ready: created {$r['created']}, already existed {$r['existing']} (of {$r['total']}).");
    }
}
