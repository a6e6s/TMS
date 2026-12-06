<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CommentAuthorType;
use App\Enums\UserType;
use App\Exceptions\ApiProblemException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreClientCommentRequest;
use App\Models\Comment;
use App\Models\SourceApp;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lets a connected host app show its signed-in users their own tickets, without tracking tokens.
 * Every lookup is scoped to the calling SourceApp and to the user_id the host sent at creation.
 */
class SourceTicketController extends Controller
{
    private const PAGE_SIZE = 20;

    public function index(Request $request): JsonResponse
    {
        $sourceApp = $this->sourceApp($request);
        $userId = $this->userId($request);

        $tickets = $this->ownedTickets($sourceApp, $userId)
            ->latest('updated_at')
            ->paginate(self::PAGE_SIZE);

        return response()->json([
            'data' => $tickets->getCollection()->map(fn (Ticket $ticket): array => $this->summary($ticket))->values(),
            'current_page' => $tickets->currentPage(),
            'last_page' => $tickets->lastPage(),
            'total' => $tickets->total(),
        ]);
    }

    public function show(Request $request, string $ticketNumber): JsonResponse
    {
        $ticket = $this->findOwnedTicket($request, $ticketNumber);

        $ticket->load(['projectSyncs', 'comments' => fn ($query) => $query->public()->oldest()]);

        return response()->json([
            ...$this->summary($ticket),
            'page_url' => $ticket->page_url,
            'sync' => $ticket->projectSyncs->map(fn ($sync): array => [
                'state' => $sync->sync_status->value,
            ])->values(),
            'comments' => $ticket->comments->map(fn (Comment $comment): array => [
                'body' => $comment->body,
                'author' => $comment->author_type->value,
                'created_at' => $comment->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    /**
     * A user replies on their own ticket. The reply is public and queued for the PMS task.
     */
    public function reply(StoreClientCommentRequest $request, string $ticketNumber): JsonResponse
    {
        $ticket = $this->findOwnedTicket($request, $ticketNumber);

        $comment = Comment::query()->create([
            'ticket_id' => $ticket->getKey(),
            'author_type' => CommentAuthorType::Client,
            'body' => $request->validated('body'),
            'is_internal' => false,
        ]);

        return response()->json([
            'status' => 'queued',
            'comment_id' => $comment->getKey(),
        ], 202);
    }

    private function findOwnedTicket(Request $request, string $ticketNumber): Ticket
    {
        $ticket = $this->ownedTickets($this->sourceApp($request), $this->userId($request))
            ->where('ticket_number', $ticketNumber)
            ->first();

        if ($ticket === null) {
            throw new ApiProblemException(404, 'Not Found', 'Ticket not found.');
        }

        return $ticket;
    }

    /**
     * @return Builder<Ticket>
     */
    private function ownedTickets(SourceApp $sourceApp, string $userId)
    {
        return Ticket::query()
            ->where('source_app_id', $sourceApp->getKey())
            ->where('device_metadata->user_id', $userId);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Ticket $ticket): array
    {
        return [
            'ticket_number' => $ticket->ticket_number,
            'title' => $ticket->title,
            'status' => $ticket->status->value,
            'priority' => $ticket->priority->value,
            'created_at' => $ticket->created_at?->toIso8601String(),
            'updated_at' => $ticket->updated_at?->toIso8601String(),
        ];
    }

    private function sourceApp(Request $request): SourceApp
    {
        $user = $request->user();

        if (! $user instanceof User || $user->user_type !== UserType::Service || ! $user->tokenCan('tickets:create')) {
            throw new ApiProblemException(403, 'Forbidden', 'This token cannot access source tickets.');
        }

        $sourceApp = $user->sourceApp;

        if ($sourceApp === null || ! $sourceApp->is_active) {
            throw new ApiProblemException(403, 'Forbidden', 'The source app is inactive.');
        }

        return $sourceApp;
    }

    private function userId(Request $request): string
    {
        $userId = $request->input('user_id');

        if (! is_string($userId) || $userId === '' || mb_strlen($userId) > 255) {
            throw new ApiProblemException(422, 'Unprocessable Entity', 'A valid user_id is required.');
        }

        return $userId;
    }
}
