<?php

namespace App\Services\Pms;

use App\Models\Comment;
use App\Models\ProjectSync;
use App\Models\Ticket;
use App\Services\Pms\Dto\PmsEventDTO;
use App\Services\Pms\Dto\PmsStatusDTO;
use App\Services\Pms\Dto\PmsTaskDraft;
use App\Services\Pms\Dto\PmsTaskDTO;
use Illuminate\Http\Request;

interface PmsConnectorInterface
{
    public function provider(): string;

    /**
     * The task content a connector would send by default, shown to the user before sending.
     */
    public function draftTask(Ticket $ticket): PmsTaskDraft;

    public function createTask(Ticket $ticket, ?string $projectId, PmsTaskDraft $draft): PmsTaskDTO;

    public function updateTask(ProjectSync $sync, Ticket $ticket): void;

    public function fetchTaskStatus(ProjectSync $sync): PmsStatusDTO;

    public function postComment(ProjectSync $sync, Comment $comment): void;

    public function parseWebhook(Request $request): PmsEventDTO;
}
