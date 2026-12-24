<?php

namespace App\Scheduler;

use App\Message\TraiterTachesPlanifieesMessage;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

/**
 * Lancer le worker : php bin/console messenger:consume scheduler_default async -vv.
 */
#[AsSchedule('default')]
final class MainSchedule implements ScheduleProviderInterface
{
    public function getSchedule(): Schedule
    {
        return (new Schedule())->add(
            RecurringMessage::every('1 minute', new TraiterTachesPlanifieesMessage()),
        );
    }
}
