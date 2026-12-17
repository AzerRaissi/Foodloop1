<?php

namespace App\Message;

final class SendNotificationMessage
{
    public function __construct(
        public readonly int $notificationId,
        public readonly bool $email = false,
        public readonly bool $push = true,
    ) {
    }
}
