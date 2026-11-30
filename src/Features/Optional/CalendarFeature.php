<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class CalendarFeature extends Feature
{
    public function configure(): void
    {
        $this->name('calendar')
            ->description('Calendarios con FullCalendar')
            ->requiresNpmDev('fullcalendar', '^7.1.3');
    }
}
