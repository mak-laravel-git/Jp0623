<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Whether an edit leaves a lead's map location exactly as it was saved.
 *
 * Older leads may have no coordinates; leaving the address alone must not force an admin to pick a
 * new one before saving other fields, and must not rewrite what is stored.
 */
trait ComparesLeadLocation
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function locationIsUnchanged(Model $lead, array $data): bool
    {
        foreach (['address', 'city', 'state', 'postal_code'] as $field) {
            if (trim((string) ($data[$field] ?? '')) !== trim((string) $lead->getAttribute($field))) {
                return false;
            }
        }

        foreach (['latitude', 'longitude'] as $field) {
            $submitted = $data[$field] ?? null;
            $saved = $lead->getAttribute($field);

            if (blank($submitted) || $saved === null) {
                if (! (blank($submitted) && $saved === null)) {
                    return false;
                }

                continue;
            }

            if (! is_numeric($submitted) || abs((float) $submitted - (float) $saved) > 0.0000001) {
                return false;
            }
        }

        return true;
    }
}
