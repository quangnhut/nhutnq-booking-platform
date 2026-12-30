<?php

namespace App\Notifications;

use App\Enums\MemberRole;
use App\Models\Business;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a user they were added to a business, and with which role.
 */
class AddedToBusiness extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Business $business, public MemberRole $role) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('You were added to :business', ['business' => $this->business->name]))
            ->line(__('You can now work in :business as :role.', [
                'business' => $this->business->name,
                'role' => __($this->role->name),
            ]))
            ->action(__('Open the dashboard'), route('dashboard'));
    }
}
