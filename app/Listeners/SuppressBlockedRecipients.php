<?php

namespace App\Listeners;

use App\Support\MailRecipientFilter;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * The last check before any email leaves the app, whatever sent it (our mailables, Fortify's password
 * reset, a queued job): fake and demo addresses are dropped from the message, and a message left with
 * nobody to send to is cancelled. The event is found by Laravel's event discovery.
 */
class SuppressBlockedRecipients
{
    public function handle(MessageSending $event): ?bool
    {
        $message = $event->message;
        $dropped = [];

        foreach (['To' => 'to', 'Cc' => 'cc', 'Bcc' => 'bcc'] as $header => $setter) {
            $current = $this->addresses($message, $header);
            $kept = array_values(array_filter(
                $current,
                fn (Address $address): bool => ! MailRecipientFilter::isBlocked($address->getAddress()),
            ));

            if (count($kept) === count($current)) {
                continue;
            }

            $dropped = [...$dropped, ...array_diff(
                array_map(fn (Address $address): string => $address->getAddress(), $current),
                array_map(fn (Address $address): string => $address->getAddress(), $kept),
            )];

            $message->getHeaders()->remove($header);

            if ($kept !== []) {
                $message->{$setter}(...$kept);
            }
        }

        if ($dropped === []) {
            return null;
        }

        Log::info('Email not sent to a blocked (fake or test) address.', [
            'blocked' => $dropped,
            'subject' => $message->getSubject(),
        ]);

        $hasRecipient = $message->getTo() !== [] || $message->getCc() !== [] || $message->getBcc() !== [];

        return $hasRecipient ? null : false;
    }

    /**
     * @return list<Address>
     */
    private function addresses(Email $message, string $header): array
    {
        return match ($header) {
            'To' => $message->getTo(),
            'Cc' => $message->getCc(),
            default => $message->getBcc(),
        };
    }
}
