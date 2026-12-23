<?php

namespace App\Services\AdminNavigation;

/**
 * One entry of a workspace's menu (section tabs, workspace picker, phone menu) holding one or more
 * of its sections. It opens the first one the user may see.
 */
final readonly class MenuItem
{
    /** @param  list<string>  $sectionKeys */
    public function __construct(
        public string $key,
        public string $labelKey,
        public array $sectionKeys,
    ) {}
}
