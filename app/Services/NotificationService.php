<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\User;

class NotificationService
{
    public function notify(User $user, ?Shipment $shipment, string $type, string $title, ?string $message = null): AppNotification
    {
        return AppNotification::create([
            'user_id' => $user->id,
            'shipment_id' => $shipment?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }

    /** Notify the customer who owns the shipment. */
    public function notifyCustomer(Shipment $shipment, string $type, string $title, ?string $message = null): void
    {
        if ($shipment->customer) {
            $this->notify($shipment->customer, $shipment, $type, $title, $message);
        }
    }

    public function notifyAdmins(Shipment $shipment, string $type, string $title, ?string $message = null): void
    {
        User::where('role', Role::Admin->value)->get()
            ->each(fn (User $u) => $this->notify($u, $shipment, $type, $title, $message));
    }
}
