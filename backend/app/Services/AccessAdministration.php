<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccessAdministration
{
    public static function addressKey(?string $address): ?string
    {
        $binary = $address !== null ? @inet_pton($address) : false;
        if (is_string($binary) && strlen($binary) === 16 && substr($binary, 0, 12) === str_repeat("\x00", 10)."\xFF\xFF") {
            $binary = substr($binary, 12);
        }

        return $binary === false ? null : bin2hex($binary);
    }

    public static function assertAddressAllowed(Request $request): void
    {
        $key = self::addressKey($request->ip());
        if ($key !== null) {
            abort_if(DB::table('blocked_addresses')->where('address_key', $key)->exists(), 403, 'Access is unavailable from this address.');
        }
    }

    public static function audit(Request $request, string $event, string|int $subject): void
    {
        DB::table('administrative_audits')->insert([
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'event' => $event,
            'subject' => (string) $subject,
            'created_at' => now(),
        ]);
    }
}
