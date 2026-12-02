<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Decides which addresses must never be emailed: demo and fake accounts whose mail would only bounce.
 *
 * Configured in `config/notifications.php` (`blocked_domains`, `blocked_addresses`).
 */
class MailRecipientFilter
{
    public static function isBlocked(string $address): bool
    {
        $address = Str::lower(trim($address));

        if ($address === '') {
            return false;
        }

        if (in_array($address, self::list('blocked_addresses'), true)) {
            return true;
        }

        $domain = Str::afterLast($address, '@');

        foreach (self::list('blocked_domains') as $blocked) {
            $blocked = ltrim($blocked, '.@');

            // The domain itself, a subdomain of it, or a reserved top-level name such as ".test".
            if ($domain === $blocked || str_ends_with($domain, '.'.$blocked)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Only the addresses that may be emailed.
     *
     * @param  list<string>  $addresses
     * @return list<string>
     */
    public static function keep(array $addresses): array
    {
        return array_values(array_filter($addresses, fn (string $address): bool => ! self::isBlocked($address)));
    }

    /**
     * @return list<string>
     */
    private static function list(string $key): array
    {
        $value = config("notifications.{$key}");

        if (! is_string($value)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (string $item): string => Str::lower(trim($item)),
            explode(',', $value),
        )));
    }
}
