<?php

namespace App\Enums;

/** What falls over a background: nothing, the chosen city's real rain and snow, or snow without a break. */
enum AppPrecipitation: string
{
    case OFF = 'off';
    case WEATHER = 'weather';
    case SNOW = 'snow';
}
