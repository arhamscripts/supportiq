<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Services\AttachmentService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * NFR-04: the only way to read an attachment; checks AttachmentPolicy first.
 */
class AttachmentController extends Controller
{
    public function show(Attachment $attachment, AttachmentService $attachments): StreamedResponse
    {
        $this->authorize('view', $attachment);

        return $attachments->download($attachment);
    }
}
