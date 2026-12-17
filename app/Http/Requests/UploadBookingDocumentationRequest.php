<?php

namespace App\Http\Requests;

class UploadBookingDocumentationRequest extends BookingResultLinkRequest
{
    protected function urlField(): string
    {
        return 'documentation_url';
    }

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'documentation' => $this->filled('documentation_url')
                ? ['nullable', 'array', 'max:3']
                : ['required', 'array', 'min:1', 'max:3'],
            'documentation.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'documentation_url' => ['nullable', 'url:http,https', 'max:2048'],
        ];
    }
}
