import { BrandButton } from '@/components/frontend/brand-button';
import { PageHero } from '@/components/frontend/page-hero';
import { SeoHead } from '@/components/frontend/seo-head';
import { Band } from '@/components/frontend/wrap';
import { login, register } from '@/routes';
import leads from '@/routes/leads';

type PublicLead = {
    id: string;
    type: string;
    city: string;
    st: string;
    people: number | null;
    wants: string;
    listed: string;
};

type LeadListingPageProps = {
    lead: PublicLead | null;
    heading: string;
    isSignedIn: boolean;
};

export default function LeadListingPage({
    lead,
    heading,
    isSignedIn,
}: LeadListingPageProps) {
    const details = lead
        ? [
              { label: 'Lead number', value: lead.id },
              { label: 'Location type', value: lead.type },
              { label: 'Employees on site', value: lead.people },
              { label: 'Looking for', value: lead.wants },
              { label: 'Listed', value: lead.listed },
          ].filter((detail) => detail.value !== null && detail.value !== '')
        : [];

    return (
        <>
            <SeoHead title={heading} />

            <PageHero
                title={heading}
                lead={
                    lead
                        ? 'Log in as an operator to buy this lead and get the contact details.'
                        : 'It may have been sold. Log in to see the leads that are available now.'
                }
                actions={
                    isSignedIn ? (
                        <BrandButton href={leads.index().url}>
                            View available leads
                        </BrandButton>
                    ) : (
                        <>
                            <BrandButton href={login().url}>
                                Operator login
                            </BrandButton>
                            <BrandButton href={register().url} variant="ghost">
                                Create account
                            </BrandButton>
                        </>
                    )
                }
            />

            {lead && (
                <Band>
                    <dl className="mx-auto grid max-w-3xl gap-5 sm:grid-cols-2">
                        {details.map((detail) => (
                            <div key={detail.label}>
                                <dt className="text-sm text-brand-muted">
                                    {detail.label}
                                </dt>
                                <dd className="font-display text-xl font-bold text-brand-ink">
                                    {detail.value}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </Band>
            )}
        </>
    );
}
