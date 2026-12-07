<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;

/**
 * NFR-04: a file is downloadable by whoever may see where it was posted.
 */
class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        if (! $user->can('view', $attachment->ticket)) {
            return false;
        }

        // Files on an internal note are as private as the note.
        return ! ($attachment->comment?->is_internal ?? false) || $user->isStaff();
    }
}
