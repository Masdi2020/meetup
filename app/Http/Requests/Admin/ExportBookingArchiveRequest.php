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
            'index' => ['required', 'file', 'max:5120'],
        ];
    }

    public function exportFormat(): string
    {
        return $this->string('format')->toString();
    }

    public function indexFile(): UploadedFile
    {
        $file = $this->file('index');

        if (! $file instanceof UploadedFile) {
            throw new LogicException('File indeks ekspor tidak ditemukan setelah validasi.');
        }

        return $file;
    }
}
