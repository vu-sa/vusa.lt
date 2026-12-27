<?php

use Tests\Fixtures\AppSource;

test('end dates are compared with calendar dates', function (): void {
    $pattern = <<<'REGEX'
        ~
        (?:->|::)\s*(?:or)?where(?:date|day|month|year|time|between|notbetween)?\s*\(\s*(?:\[\s*\[\s*)?
        (['"])(?:\w+\.)?end_date\1\s*,\s*
        (?:['"][^'"]+['"]\s*,\s*|\[\s*(?:[^,\[\]]+,\s*)?)?
        \\?now\s*\([^()]*\)\s*(?=[,)\]])
        ~ix
        REGEX;
    $offenders = AppSource::matches($pattern);

    expect($offenders)->toBeEmpty("Compare end_date using today() or a date string such as now()->toDateString().\n".implode("\n", $offenders));
});
