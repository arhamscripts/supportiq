<?php

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * NFR-04: attachments are private and served only to people who may see the ticket.
 */
beforeEach(function () {
    Storage::fake('local');
    $this->customer = User::factory()->customer()->create();
    $this->ticket = Ticket::factory()->for($this->customer, 'customer')->create();
    $this->file = Attachment::factory()->for($this->ticket)->create([
        'original_name' => 'receipt.pdf',
        'mime_type' => 'application/pdf',
    ]);
    Storage::disk('local')->put($this->file->path, '%PDF-1.4 test');
});

test('the ticket owner downloads an attachment', function () {
    $response = $this->actingAs($this->customer)->get(route('attachments.show', $this->file));

    $response->assertOk()
        ->assertDownload('receipt.pdf')
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->streamedContent())->toBe('%PDF-1.4 test');
});

test('staff download any attachment', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create())
        ->get(route('attachments.show', $this->file))
        ->assertOk();
})->with(['agent', 'admin']);

test('another customer cannot download it', function () {
    $this->actingAs(User::factory()->customer()->create())
        ->get(route('attachments.show', $this->file))
        ->assertForbidden();
});

test('guests are sent to login', function () {
    $this->get(route('attachments.show', $this->file))->assertRedirect(route('login'));
});

test('files on internal notes are staff only', function () {
    $note = TicketComment::factory()->for($this->ticket)->internal()->create();
    $this->file->update(['comment_id' => $note->id]);

    $this->actingAs($this->customer)->get(route('attachments.show', $this->file))->assertForbidden();
    $this->actingAs(User::factory()->agent()->create())->get(route('attachments.show', $this->file))->assertOk();
});

test('a missing file is a 404', function () {
    Storage::disk('local')->delete($this->file->path);

    $this->actingAs($this->customer)->get(route('attachments.show', $this->file))->assertNotFound();
});
