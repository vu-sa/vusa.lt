<?php

namespace App\States\ReservationResource;

class Created extends ReservationResourceState
{
    public static $name = 'created';

    public function tagType(): string
    {
        return 'info';
    }

    public function description(): string
    {
        return __('reservations.status_description.created');
    }
}
