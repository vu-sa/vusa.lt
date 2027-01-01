<?php

namespace App\Http\Requests;

class IndexSurveyRequest extends BaseIndexRequest
{
    #[\Override]
    protected int $defaultPerPage = 15;

    /** @var array<int, array{id: string, desc: bool}> */
    #[\Override]
    protected array $defaultSorting = [['id' => 'created_at', 'desc' => true]];
}
