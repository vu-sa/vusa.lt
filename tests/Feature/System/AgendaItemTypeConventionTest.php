<?php

use Tests\Fixtures\AppSource;

test('agenda item types are referenced through their enum cases', function (): void {
    $offenders = AppSource::matches(
        '/([\'"])(?:informational|withdrawn)\1/',
        // The enum defines the stored values.
        ['app/Enums/AgendaItemType.php'],
    );

    expect($offenders)->toBeEmpty("Use AgendaItemType::Informational or AgendaItemType::Withdrawn.\n".implode("\n", $offenders));
});
