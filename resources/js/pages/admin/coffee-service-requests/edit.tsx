import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Coffee, Info } from 'lucide-react';
import { AdminPageHeader } from '@/components/admin/admin-page-header';
import { CoffeeServiceRequestForm } from '@/components/admin/coffee-service-request-form';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import coffeeServiceRequests from '@/routes/admin/coffee-service-requests';
import type { AdminCoffeeServiceRequest } from '@/types/admin';

export default function EditCoffeeServiceRequest({
    coffeeServiceRequest,
}: {
    coffeeServiceRequest: AdminCoffeeServiceRequest;
}) {
    const showUrl = coffeeServiceRequests.show(coffeeServiceRequest.id).url;

    return (
        <>
            <Head title={`Edit ${coffeeServiceRequest.business_name}`} />

            <div className="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">
                <AdminPageHeader
                    title="Edit coffee lead"
                    description={coffeeServiceRequest.business_name}
                    icon={Coffee}
                >
                    <Button variant="outline" asChild>
                        <Link href={showUrl}>
                            <ArrowLeft className="h-4 w-4" /> Back
                        </Link>
                    </Button>
                </AdminPageHeader>

                {coffeeServiceRequest.is_held ? (
                    <p className="flex items-start gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm text-amber-800 dark:text-amber-200">
                        <Info className="mt-0.5 h-4 w-4 shrink-0" />
                        {coffeeServiceRequest.is_sold
                            ? 'This lead is sold. The buyer will see the new details.'
                            : 'A member is paying for this lead. They will see the new details.'}{' '}
                        No email is sent.
                    </p>
                ) : null}

                <div className="rounded-xl border bg-card p-6 shadow-sm">
                    <CoffeeServiceRequestForm
                        action={coffeeServiceRequests.details.update(
                            coffeeServiceRequest.id,
                        )}
                        lead={coffeeServiceRequest}
                        defaultPrice={coffeeServiceRequest.price ?? 0}
                        onCancel={() => router.visit(showUrl)}
                    />
                </div>
            </div>
        </>
    );
}

EditCoffeeServiceRequest.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Coffee requests', href: coffeeServiceRequests.index() },
        { title: 'Edit', href: '#' },
    ],
};
