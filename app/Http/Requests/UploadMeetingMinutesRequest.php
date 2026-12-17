<?php

namespace App\Http\Requests;

class UploadMeetingMinutesRequest extends BookingResultLinkRequest
{
    protected function urlField(): string
    {
        return 'meeting_minutes_url';
    }

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'meeting_minutes' => ['required_without:meeting_minutes_url', 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'meeting_minutes_url' => ['nullable', 'url:http,https', 'max:2048'],
        ];
    }
}
