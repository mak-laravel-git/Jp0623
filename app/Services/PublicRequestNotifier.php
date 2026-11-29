<?php

namespace App\Services;

use App\Mail\Notices\AdminNewRequestMail;
use App\Mail\Notices\RequestReceivedMail;
use App\Models\CoffeeServiceRequest;
use App\Models\ContactMessage;
use App\Models\VendingRequest;
use Illuminate\Support\Str;

/**
 * Emails for the three public website forms: a confirmation to the sender and a notice to the admins.
 * Requests an admin types in the dashboard do not go through here.
 */
class PublicRequestNotifier
{
    public function __construct(private NotificationMailer $mailer) {}

    public function vendingRequest(VendingRequest $request): void
    {
        $this->mailer->toPublicSender($request->email, new RequestReceivedMail(RequestReceivedMail::VENDING));
        $this->mailer->toAdmins(new AdminNewRequestMail(
            title: "New vending request: {$request->business_name}",
            fields: [
                'Business' => $request->business_name,
                'Contact' => $request->contact_name,
                'Email' => $request->email,
                'Phone' => $request->phone,
                'Location' => $this->place($request->city, $request->state),
            ],
            adminUrl: route('admin.vending-requests.show', $request),
        ));
    }

    public function coffeeRequest(CoffeeServiceRequest $request): void
    {
        $this->mailer->toPublicSender($request->email, new RequestReceivedMail(RequestReceivedMail::COFFEE));
        $this->mailer->toAdmins(new AdminNewRequestMail(
            title: "New office coffee request: {$request->business_name}",
            fields: [
                'Business' => $request->business_name,
                'Contact' => $request->contact_name,
                'Email' => $request->email,
                'Phone' => $request->phone,
                'Location' => $this->place($request->city, $request->state),
            ],
            adminUrl: route('admin.coffee-service-requests.show', $request),
        ));
    }

    public function contactMessage(ContactMessage $message): void
    {
        $this->mailer->toPublicSender($message->email, new RequestReceivedMail(RequestReceivedMail::CONTACT));
        $this->mailer->toAdmins(new AdminNewRequestMail(
            title: "New contact message from {$message->name}",
            fields: [
                'Name' => $message->name,
                'Company' => $message->company,
                'Email' => $message->email,
                'Phone' => $message->phone,
                'Topic' => $message->topic,
                'Message' => Str::limit((string) $message->message, 1000),
            ],
            adminUrl: route('admin.contact-messages.show', $message),
        ));
    }

    private function place(?string $city, ?string $state): string
    {
        return implode(', ', array_filter([$city, $state]));
    }
}
