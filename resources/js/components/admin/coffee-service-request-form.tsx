import type { UrlMethodPair } from '@inertiajs/core';
import { useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { LocationAutocomplete } from '@/components/location/location-autocomplete';
import type { LocationSuggestion } from '@/components/location/location-autocomplete';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { savedLeadLocation } from '@/lib/lead-location';
import type { AdminCoffeeServiceRequest } from '@/types/admin';

type CoffeeServiceRequestFormProps = {
    action: UrlMethodPair;
    defaultPrice: number;
    /** The lead being edited. Without it the form creates a new request. */
    lead?: AdminCoffeeServiceRequest;
    onCancel?: () => void;
};

function toCoordinate(value: string | null | undefined): number | null {
    return value === null || value === undefined ? null : Number(value);
}

function submitLabel(processing: boolean, isEditing: boolean): string {
    if (processing) {
        return 'Saving…';
    }

    return isEditing ? 'Save changes' : 'Create request';
}

export function CoffeeServiceRequestForm({
    action,
    defaultPrice,
    lead,
    onCancel,
}: CoffeeServiceRequestFormProps) {
    const isEditing = lead !== undefined;
    const form = useForm(action, {
        business_name: lead?.business_name ?? '',
        zip_code: lead?.zip_code ?? '',
        address: lead?.address ?? (null as string | null),
        city: lead?.city ?? '',
        state: lead?.state ?? '',
        postal_code: lead?.postal_code ?? (null as string | null),
        latitude: toCoordinate(lead?.latitude),
        longitude: toCoordinate(lead?.longitude),
        contact_name: lead?.contact_name ?? '',
        phone: lead?.phone ?? '',
        email: lead?.email ?? '',
        notes: lead?.notes ?? '',
        price: defaultPrice,
    });

    const savedLabel = lead
        ? [lead.address, lead.city, lead.state, lead.postal_code]
              .filter(Boolean)
              .join(', ') || lead.zip_code
        : '';
    const [locationQuery, setLocationQuery] = useState(savedLabel);
    const [selectedLocation, setSelectedLocation] =
        useState<LocationSuggestion | null>(() =>
            savedLeadLocation(lead, savedLabel),
        );

    function applyLocation(suggestion: LocationSuggestion | null) {
        setSelectedLocation(suggestion);
        setLocationQuery(suggestion?.label ?? '');
        form.setData((data) => ({
            ...data,
            // Without a postal code the server fills this from the city and state.
            zip_code: suggestion?.postal_code ?? '',
            address: suggestion?.address ?? null,
            city: suggestion?.city ?? '',
            state: suggestion?.state ?? '',
            postal_code: suggestion?.postal_code ?? null,
            latitude: suggestion?.latitude ?? null,
            longitude: suggestion?.longitude ?? null,
        }));
    }

    function handleSubmit(event: React.FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            notes: data.notes || null,
            // The price of an existing lead is changed on its details page.
            price: isEditing ? undefined : Number(data.price),
        }));
        form.submit({ preserveScroll: true });
    }

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            <div className="grid gap-4 sm:grid-cols-2">
                <div className="grid gap-2 sm:col-span-2">
                    <Label htmlFor="business_name">Business name</Label>
                    <Input
                        id="business_name"
                        value={form.data.business_name}
                        onChange={(e) =>
                            form.setData('business_name', e.target.value)
                        }
                        aria-invalid={form.invalid('business_name')}
                    />
                    <InputError message={form.errors.business_name} />
                </div>

                {isEditing ? null : (
                    <div className="grid gap-2">
                        <Label htmlFor="price">Lead price (USD)</Label>
                        <Input
                            id="price"
                            type="number"
                            min={1}
                            value={form.data.price}
                            onChange={(e) =>
                                form.setData(
                                    'price',
                                    Number(e.target.value) || 0,
                                )
                            }
                            aria-invalid={form.invalid('price')}
                        />
                        <InputError message={form.errors.price} />
                    </div>
                )}

                <div className="grid gap-2 sm:col-span-2">
                    <LocationAutocomplete
                        label="Address"
                        value={locationQuery}
                        selected={selectedLocation}
                        onQueryChange={(value) => {
                            if (selectedLocation) {
                                applyLocation(null);
                            }

                            // After clearing, so the typed text is kept.
                            setLocationQuery(value);
                        }}
                        onSelect={applyLocation}
                        onClearSelection={() => applyLocation(null)}
                        inputClassName="border-input bg-background text-foreground shadow-xs focus-visible:border-ring focus-visible:ring-ring/50"
                        error={
                            form.errors.city ??
                            form.errors.state ??
                            form.errors.latitude ??
                            form.errors.longitude ??
                            form.errors.zip_code ??
                            null
                        }
                    />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="contact_name">Contact name</Label>
                    <Input
                        id="contact_name"
                        value={form.data.contact_name}
                        onChange={(e) =>
                            form.setData('contact_name', e.target.value)
                        }
                        aria-invalid={form.invalid('contact_name')}
                    />
                    <InputError message={form.errors.contact_name} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="phone">Phone</Label>
                    <Input
                        id="phone"
                        value={form.data.phone}
                        onChange={(e) => form.setData('phone', e.target.value)}
                        aria-invalid={form.invalid('phone')}
                    />
                    <InputError message={form.errors.phone} />
                </div>
                <div className="grid gap-2 sm:col-span-2">
                    <Label htmlFor="email">Email</Label>
                    <Input
                        id="email"
                        type="email"
                        value={form.data.email}
                        onChange={(e) => form.setData('email', e.target.value)}
                        aria-invalid={form.invalid('email')}
                    />
                    <InputError message={form.errors.email} />
                </div>
                <div className="grid gap-2 sm:col-span-2">
                    <Label htmlFor="notes">Notes</Label>
                    <Textarea
                        id="notes"
                        value={form.data.notes}
                        onChange={(e) => form.setData('notes', e.target.value)}
                        rows={3}
                    />
                    <InputError message={form.errors.notes} />
                </div>
            </div>

            <div className="flex flex-wrap gap-3">
                <Button type="submit" disabled={form.processing}>
                    <Save className="h-4 w-4" />
                    {submitLabel(form.processing, isEditing)}
                </Button>
                {onCancel ? (
                    <Button type="button" variant="outline" onClick={onCancel}>
                        Cancel
                    </Button>
                ) : null}
            </div>
        </form>
    );
}
