import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Inbox, Info } from 'lucide-react';
import { AdminPageHeader } from '@/components/admin/admin-page-header';
import { VendingRequestForm } from '@/components/admin/vending-request-form';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import vendingRequests from '@/routes/admin/vending-requests';
import type { AdminVendingRequest } from '@/types/admin';

export default function EditVendingRequest({
    vendingRequest,
    locationTypes,
    placements,
    machineInterests,
    machineCounts,
    existingVending,
    yesNoOptions,
}: {
    vendingRequest: AdminVendingRequest;
    locationTypes: string[];
    placements: string[];
    machineInterests: string[];
    machineCounts: string[];
    existingVending: string[];
    yesNoOptions: string[];
}) {
    const showUrl = vendingRequests.show(vendingRequest.id).url;

    return (
        <>
            <Head title={`Edit ${vendingRequest.business_name}`} />

            <div className="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">
                <AdminPageHeader
                    title="Edit vending lead"
                    description={vendingRequest.business_name}
                    icon={Inbox}
                >
                    <Button variant="outline" asChild>
                        <Link href={showUrl}>
                            <ArrowLeft className="h-4 w-4" /> Back
                        </Link>
                    </Button>
                </AdminPageHeader>

                {vendingRequest.is_held ? (
                    <p className="flex items-start gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm text-amber-800 dark:text-amber-200">
                        <Info className="mt-0.5 h-4 w-4 shrink-0" />
                        {vendingRequest.is_sold
                            ? 'This lead is sold. The buyer will see the new details.'
                            : 'A member is paying for this lead. They will see the new details.'}{' '}
                        No email is sent.
                    </p>
                ) : null}

                <div className="rounded-xl border bg-card p-6 shadow-sm">
                    <VendingRequestForm
                        action={vendingRequests.details.update(
                            vendingRequest.id,
                        )}
                        lead={vendingRequest}
                        defaultPrice={vendingRequest.price ?? 0}
                        locationTypes={locationTypes}
                        placements={placements}
                        machineInterests={machineInterests}
                        machineCounts={machineCounts}
                        existingVending={existingVending}
                        yesNoOptions={yesNoOptions}
                        onCancel={() => router.visit(showUrl)}
                    />
                </div>
            </div>
        </>
    );
}

EditVendingRequest.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Vending requests', href: vendingRequests.index() },
        { title: 'Edit', href: '#' },
    ],
};
