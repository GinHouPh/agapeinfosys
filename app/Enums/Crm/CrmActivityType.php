<?php

namespace App\Enums\Crm;

enum CrmActivityType: string
{
    case Task = 'task';
    case Call = 'call';
    case Meeting = 'meeting';
    case Email = 'email';
    case FollowUp = 'follow_up';
    case Consultation = 'consultation';
    case Reminder = 'reminder';

    public function label(): string
    {
        return match ($this) {
            self::Task => 'Task',
            self::Call => 'Call',
            self::Meeting => 'Meeting',
            self::Email => 'Email',
            self::FollowUp => 'Follow-up',
            self::Consultation => 'Consultation',
            self::Reminder => 'Reminder',
        };
    }
}
