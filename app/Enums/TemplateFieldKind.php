<?php

namespace App\Enums;

enum TemplateFieldKind: string
{
    case Select = 'select';
    case Text = 'text';
    case Textarea = 'textarea';
}
