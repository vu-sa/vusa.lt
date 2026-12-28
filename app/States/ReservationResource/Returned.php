<?php

namespace App\States\ReservationResource;

class Returned extends ReservationResourceState
{
    public static $name = 'returned';

    public function tagType(): string
    {
        return 'success';
    }

    public function description(): string
    {
        return __('reservations.status_description.returned');
    }
}
