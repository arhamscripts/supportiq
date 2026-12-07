<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Repositories\Contracts\TicketRepositoryInterface;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Stores ticket files on the private disk and streams them back (NFR-04).
 * Files are saved under a random name; the original name is kept only as
 * metadata and is used as the download filename.
 */
class AttachmentService
{
    public function __construct(private TicketRepositoryInterface $tickets) {}

    public function store(Ticket $ticket, UploadedFile $file, User $uploader, ?TicketComment $comment = null): Attachment
    {
        $path = $file->store("attachments/{$ticket->id}", ['disk' => $this->diskName()]);

        if ($path === false) {
            throw new \RuntimeException('The attachment could not be stored.');
        }

        try {
            return $this->tickets->addAttachment($ticket, [
                'comment_id' => $comment?->id,
                'uploaded_by' => $uploader->id,
                'path' => $path,
                'original_name' => $this->safeName($file->getClientOriginalName()),
                // Detected from the file contents, not the client's claim.
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size_bytes' => $file->getSize(),
            ]);
        } catch (\Throwable $e) {
            // No row points at the file, so nothing else would clean it up.
            $this->disk()->delete($path);

            throw $e;
        }
    }

    /**
     * Delete stored files, e.g. when the surrounding transaction failed.
     *
     * @param  list<string>  $paths
     */
    public function deleteFiles(array $paths): void
    {
        if ($paths !== []) {
            $this->disk()->delete($paths);
        }
    }

    public function download(Attachment $attachment): StreamedResponse
    {
        abort_unless($this->disk()->exists($attachment->path), 404);

        return $this->disk()->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function safeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';

        return Str::limit($name !== '' ? $name : 'attachment', 200, '');
    }

    private function disk(): Filesystem
    {
        return Storage::disk($this->diskName());
    }

    private function diskName(): string
    {
        return config('supportiq.attachments.disk');
    }
}
