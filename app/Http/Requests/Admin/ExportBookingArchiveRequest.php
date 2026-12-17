<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use LogicException;

class ExportBookingArchiveRequest extends ExportBookingRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'format' => ['required', 'string', Rule::in(['pdf', 'xlsx', 'csv'])],
            'include_documentation' => ['required', 'boolean'],
            'include_meeting_minutes' => ['required', 'boolean'],
            'booking_index' => ['required', 'file', 'max:5120'],
            'attachment_index' => ['required', 'file', 'max:5120'],
        ];
    }

    public function exportFormat(): string
    {
        return $this->string('format')->toString();
    }

    public function bookingIndexFile(): UploadedFile
    {
        $file = $this->file('booking_index');

        if (! $file instanceof UploadedFile) {
            throw new LogicException('Indeks informasi peminjaman tidak ditemukan setelah validasi.');
        }

        return $file;
    }

    public function attachmentIndexFile(): UploadedFile
    {
        $file = $this->file('attachment_index');

        if (! $file instanceof UploadedFile) {
            throw new LogicException('Indeks lampiran tidak ditemukan setelah validasi.');
        }

        return $file;
    }
}
