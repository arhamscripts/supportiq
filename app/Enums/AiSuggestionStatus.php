<?php

namespace App\Enums;

enum AiSuggestionStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Edited = 'edited';
    case Rejected = 'rejected';
    case Failed = 'failed';
}
