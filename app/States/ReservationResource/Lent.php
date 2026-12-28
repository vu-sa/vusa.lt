<?php

namespace App\States\ReservationResource;

class Lent extends ReservationResourceState
{
    public static $name = 'lent';

    public function tagType(): string
    {
        return 'warning';
    }

    public function description(): string
    {
        return __('reservations.status_description.lent');
    }
}
