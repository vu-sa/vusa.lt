<?php

namespace App\Enums;

/** The picture behind Mano VU SA. Each case but `AUTO` has an entry in `Features/Admin/Appearance/backgrounds.ts`. */
enum AppBackground: string
{
    case AUTO = 'auto';
    case PLAIN = 'plain';
    case WINTER = 'winter';
}
