<?php

namespace App\States\ReservationResource;

use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class ReservationResourceState extends State
{
    abstract public function tagType(): string;

    abstract public function description(): string;

    // transition events are handled in the listener
    #[\Override]
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Created::class)
            ->allowTransitions([
                [Created::class, Reserved::class],
                [Reserved::class, Lent::class],
                [Lent::class, Returned::class],
                [Returned::class, Lent::class],
                [Lent::class, Reserved::class],
                [Reserved::class, Created::class],
            ])
            ->allowTransition(Created::class, Rejected::class)
            ->allowTransition([Created::class, Reserved::class], Cancelled::class);
    }
}
