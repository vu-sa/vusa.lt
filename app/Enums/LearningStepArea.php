<?php

namespace App\Enums;

/** What a step is about: setting up the platform, or representing students. */
enum LearningStepArea: string
{
    case Platform = 'platform';
    case Representation = 'representation';
}
