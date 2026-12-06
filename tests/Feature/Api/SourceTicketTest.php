<?php

use App\Enums\CommentAuthorType;
use App\Enums\TicketStatus;
use App\Models\Comment;
use App\Models\SourceApp;
use App\Models\Ticket;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

function sourceTicketToken(SourceApp $app, array $abilities = ['tickets:create']): string
{
    return $app->serviceUser->createToken('test', $abilities)->plainTextToken;
}

function ownedTicket(SourceApp $app, string $userId, array $overrides = []): Ticket
{
    return Ticket::factory()->create([
        'source_app_id' => $app->getKey(),
        'device_metadata' => ['user_id' => $userId],
        ...$overrides,
    ]);
}

it('lists only the signed-in user tickets from the calling app, including closed ones', function () {
    $app = SourceApp::factory()->create();
    $other = SourceApp::factory()->create();
    $mine = ownedTicket($app, '7', ['status' => TicketStatus::Closed]);
    $open = ownedTicket($app, '7', ['status' => TicketStatus::Open]);
    ownedTicket($app, '8');
    ownedTicket($other, '7');

    $response = getJson('/api/v1/source/tickets?user_id=7', ['Authorization' => 'Bearer '.sourceTicketToken($app)])
        ->assertOk()
        ->assertJsonPath('total', 2);

    expect(collect($response->json('data'))->pluck('ticket_number')->all())
        ->toEqualCanonicalizing([$mine->ticket_number, $open->ticket_number]);
});

it('shows a owned ticket with public comments only', function () {
    $app = SourceApp::factory()->create();
    $ticket = ownedTicket($app, '7');
    Comment::query()->create(['ticket_id' => $ticket->id, 'author_type' => CommentAuthorType::Staff, 'body' => 'Public reply', 'is_internal' => false]);
    Comment::query()->create(['ticket_id' => $ticket->id, 'author_type' => CommentAuthorType::Staff, 'body' => 'Secret note', 'is_internal' => true]);

    getJson('/api/v1/source/tickets/'.$ticket->ticket_number.'?user_id=7', ['Authorization' => 'Bearer '.sourceTicketToken($app)])
        ->assertOk()
        ->assertJsonPath('ticket_number', $ticket->ticket_number)
        ->assertJsonCount(1, 'comments')
        ->assertJsonPath('comments.0.body', 'Public reply');
});

it('returns 404 for another user ticket or a ticket from another app', function () {
    $app = SourceApp::factory()->create();
    $other = SourceApp::factory()->create();
    $strangers = ownedTicket($app, '8');
    $foreignApp = ownedTicket($other, '7');
    $headers = ['Authorization' => 'Bearer '.sourceTicketToken($app)];

    getJson('/api/v1/source/tickets/'.$strangers->ticket_number.'?user_id=7', $headers)->assertNotFound();
    getJson('/api/v1/source/tickets/'.$foreignApp->ticket_number.'?user_id=7', $headers)->assertNotFound();
    postJson('/api/v1/source/tickets/'.$strangers->ticket_number.'/comments', ['body' => 'Hi', 'user_id' => '7'], $headers)
        ->assertNotFound();
    expect($strangers->comments()->count())->toBe(0);
});

it('stores a reply from the user as a public client comment and queues it', function () {
    Queue::fake();
    $app = SourceApp::factory()->create();
    $ticket = ownedTicket($app, '7');

    postJson('/api/v1/source/tickets/'.$ticket->ticket_number.'/comments', ['body' => 'Still broken', 'user_id' => '7'], ['Authorization' => 'Bearer '.sourceTicketToken($app)])
        ->assertStatus(202)
        ->assertJsonPath('status', 'queued');

    $comment = $ticket->comments()->sole();
    expect($comment->author_type)->toBe(CommentAuthorType::Client)
        ->and($comment->is_internal)->toBeFalse()
        ->and($comment->body)->toBe('Still broken');
});

it('requires a user_id', function () {
    $app = SourceApp::factory()->create();

    getJson('/api/v1/source/tickets', ['Authorization' => 'Bearer '.sourceTicketToken($app)])->assertUnprocessable();
});

it('rejects a token without the tickets:create ability', function () {
    $app = SourceApp::factory()->create();

    getJson('/api/v1/source/tickets?user_id=7', ['Authorization' => 'Bearer '.sourceTicketToken($app, ['other:ability'])])
        ->assertForbidden();
});

it('rejects requests without a bearer token', function () {
    $app = SourceApp::factory()->create();
    $ticket = ownedTicket($app, '7');

    getJson('/api/v1/source/tickets/'.$ticket->ticket_number.'?user_id=7')->assertUnauthorized();
});
