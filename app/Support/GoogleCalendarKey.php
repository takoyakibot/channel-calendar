<?php

namespace App\Support;

use App\Models\Setting;

/** The Google service account key (JSON) that owns the public calendars. */
class GoogleCalendarKey
{
    public const SETTING_KEY = 'google_calendar_key';

    /** @return ?array the decoded key, or null when none is registered */
    public function resolve(): ?array
    {
        return self::parse(Setting::get(self::SETTING_KEY));
    }

    /** The service account's address: identifies the key without revealing it. */
    public function email(): ?string
    {
        return $this->resolve()['client_email'] ?? null;
    }

    /** Decode a pasted key; null unless it really is a service account key. */
    public static function parse(?string $json): ?array
    {
        $key = json_decode((string) $json, true);

        return is_array($key)
            && ($key['type'] ?? null) === 'service_account'
            && ! empty($key['client_id'])
            && ! empty($key['client_email'])
            && ! empty($key['private_key'])
                ? $key
                : null;
    }
}
