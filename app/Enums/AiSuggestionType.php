<?php

namespace App\Enums;

enum AiSuggestionType: string
{
    case Triage = 'triage';
    case Reply = 'reply';
}
