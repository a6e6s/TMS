<?php

namespace App\Http\Requests\Api;

class ReplySourceTicketRequest extends SourceTicketRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'body' => ['required', 'string', 'max:10000'],
            'attachments' => ['nullable', 'array', 'max:0'],
        ];
    }
}
