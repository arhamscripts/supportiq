<?php

use App\Enums\TicketStatus;
use App\Events\TicketCreated;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\TicketRepositoryInterface;
use App\Repositories\Eloquent\EloquentTicketRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * FR-10, FR-11, T-03: raising a ticket with attachments.
 */
/**
 * A real upload, not UploadedFile::fake(): fakes report a MIME type from the
 * file name, while real uploads are sniffed from their contents.
 */
function upload(string $name, string $contents): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'siq');
    file_put_contents($path, $contents);

    return new UploadedFile($path, $name, null, null, test: true);
}

function pngFile(string $name = 'screenshot.png'): UploadedFile
{
    // A 1x1 PNG built by hand (the CI image has no GD).
    return upload($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
}

function pdfFile(string $name = 'invoice.pdf'): UploadedFile
{
    return upload($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

beforeEach(function () {
    Storage::fake('local');
    $this->customer = User::factory()->customer()->create();
    $this->category = Category::factory()->create();
});

function validTicket(array $overrides = []): array
{
    return array_merge([
        'subject' => 'I was charged twice',
        'description' => 'My card shows two charges for the March invoice.',
        'category_id' => test()->category->id,
    ], $overrides);
}

test('the new ticket form lists categories and the upload limits', function () {
    $this->actingAs($this->customer)
        ->get(route('tickets.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Customer/Tickets/Create')
            ->has('categories', 1)
            ->where('categories.0.id', $this->category->id)
            ->where('limits.max_files', 5)
            ->where('limits.max_kilobytes', 5120));
});

test('a customer raises a ticket with attachments', function () {
    Event::fake([TicketCreated::class]);

    $response = $this->actingAs($this->customer)->post(route('tickets.store'), validTicket([
        'subject' => '   I was charged twice   ',
        'attachments' => [pngFile(), pdfFile()],
    ]));

    $ticket = Ticket::sole();

    $response->assertRedirect(route('tickets.show', $ticket))
        ->assertSessionHas('success');

    expect($ticket)
        ->customer_id->toBe($this->customer->id)
        ->category_id->toBe($this->category->id)
        ->subject->toBe('I was charged twice')
        ->status->toBe(TicketStatus::Open)
        ->reference->toStartWith('SIQ-');

    $files = Attachment::orderBy('id')->get();
    expect($files)->toHaveCount(2)
        ->and($files->pluck('original_name')->all())->toBe(['screenshot.png', 'invoice.pdf'])
        ->and($files->pluck('mime_type')->all())->toBe(['image/png', 'application/pdf'])
        ->and($files->every(fn ($f) => $f->comment_id === null && $f->uploaded_by === $this->customer->id))->toBeTrue();

    foreach ($files as $file) {
        // Stored under a random name, never the client's file name.
        expect($file->path)->toStartWith("attachments/{$ticket->id}/")->not->toContain('screenshot');
        Storage::disk('local')->assertExists($file->path);
    }

    Event::assertDispatched(TicketCreated::class, fn ($e) => $e->ticket->is($ticket));
});

test('a ticket can be raised without attachments', function () {
    $this->actingAs($this->customer)
        ->post(route('tickets.store'), validTicket())
        ->assertSessionHasNoErrors();

    expect(Ticket::count())->toBe(1)->and(Attachment::count())->toBe(0);
});

test('invalid tickets are rejected', function (array $input, array $errors) {
    $this->actingAs($this->customer)
        ->from(route('tickets.create'))
        ->post(route('tickets.store'), validTicket($input))
        ->assertRedirect(route('tickets.create'))
        ->assertSessionHasErrors($errors);

    expect(Ticket::count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'missing fields' => [['subject' => '', 'description' => '', 'category_id' => ''], ['subject', 'description', 'category_id']],
    'subject too short' => [['subject' => '  Hi  '], ['subject']],
    'description too long' => [['description' => str_repeat('a', 10001)], ['description']],
    'unknown category' => [['category_id' => 999999], ['category_id']],
    'too many files' => [fn () => ['attachments' => array_map(fn ($i) => pngFile("shot{$i}.png"), range(1, 6))], ['attachments']],
    'file too large' => [fn () => ['attachments' => [UploadedFile::fake()->create('big.pdf', 5121, 'application/pdf')]], ['attachments.0']],
    'executable' => [fn () => ['attachments' => [upload('setup.exe', 'MZ'.str_repeat("\0", 64))]], ['attachments.0']],
    'script disguised as an image' => [fn () => ['attachments' => [upload('cat.png', '<?php echo "hi"; ?>')]], ['attachments.0']],
    'image renamed to a blocked extension' => [fn () => ['attachments' => [pngFile('shot.svg')]], ['attachments.0']],
    'image with the wrong image extension' => [fn () => ['attachments' => [pngFile('photo.jpg')]], ['attachments.0']],
    'failed upload' => [fn () => ['attachments' => [new UploadedFile(__FILE__, 'notes.txt', null, UPLOAD_ERR_PARTIAL, true)]], ['attachments.0']],
]);

test('staff cannot use the customer ticket form', function () {
    $this->actingAs(User::factory()->agent()->create())
        ->post(route('tickets.store'), validTicket())
        ->assertForbidden();

    expect(Ticket::count())->toBe(0);
});

test('a failed save rolls back the ticket and deletes every stored file', function () {
    // The second attachment row fails to save, after its file was written.
    $this->mock(TicketRepositoryInterface::class, function ($mock) {
        $real = app(EloquentTicketRepository::class);
        $calls = 0;

        $mock->shouldReceive('create')->andReturnUsing(fn ($data) => $real->create($data));
        $mock->shouldReceive('addAttachment')->andReturnUsing(function ($ticket, $data) use ($real, &$calls) {
            if (++$calls === 2) {
                throw new RuntimeException('Insert failed');
            }

            return $real->addAttachment($ticket, $data);
        });
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($this->customer)->post(route('tickets.store'), validTicket([
        'attachments' => [pngFile(), pdfFile()],
    ])))->toThrow(RuntimeException::class, 'Insert failed');

    expect(Ticket::count())->toBe(0)
        ->and(Attachment::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('any plain-text file is accepted as .txt, even if it looks like CSV or JSON', function () {
    $this->actingAs($this->customer)
        ->post(route('tickets.store'), validTicket([
            'attachments' => [
                upload('export.txt', "row,count\n1,2\n"),
                upload('payload.txt', '{"error":"timeout"}'),
                upload('notes.txt', "Steps:\n1. Open the report\n"),
            ],
        ]))
        ->assertSessionHasNoErrors();

    expect(Attachment::pluck('mime_type')->all())->toBe(['text/csv', 'application/json', 'text/plain']);
});
