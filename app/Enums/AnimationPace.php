<?php

namespace App\Enums;

/** How often decoration that never ends, such as falling snow, is drawn. */
enum AnimationPace: string
{
    case SAVING = 'saving';
    case SMOOTH = 'smooth';
}
