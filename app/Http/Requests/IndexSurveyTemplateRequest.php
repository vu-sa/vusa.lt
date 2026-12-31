<?php

namespace App\Http\Requests;

class IndexSurveyTemplateRequest extends BaseIndexRequest
{
    /** @var array<int, array{id: string, desc: bool}> */
    #[\Override]
    protected array $defaultSorting = [['id' => 'created_at', 'desc' => true]];
}
