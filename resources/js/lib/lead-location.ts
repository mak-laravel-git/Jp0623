import type { LocationSuggestion } from '@/components/location/location-autocomplete';

type SavedLead = {
    address: string | null;
    city: string | null;
    state: string | null;
    postal_code: string | null;
    latitude: string | null;
    longitude: string | null;
};

/**
 * A lead's saved address as the location picker's selected value. Null when the lead has no map
 * position yet, so the picker shows the saved text without claiming it is on the map.
 */
export function savedLeadLocation(
    lead: SavedLead | undefined,
    label: string | undefined,
): LocationSuggestion | null {
    if (!lead?.city || !lead.state || !lead.latitude || !lead.longitude) {
        return null;
    }

    return {
        label: label || `${lead.city}, ${lead.state}`,
        address: lead.address,
        city: lead.city,
        state: lead.state,
        postal_code: lead.postal_code,
        latitude: Number(lead.latitude),
        longitude: Number(lead.longitude),
    };
}
