<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public function isAdminBooking(): bool
    {
        return $this->user()?->isAdmin() && $this->routeIs('admin.bookings.store');
    }

    protected function prepareForValidation(): void
    {
        if ($this->isAdminBooking() && $this->filled('status')) {
            $this->merge(['status' => strtoupper($this->string('status')->toString())]);
        }
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isAdmin = $this->isAdminBooking();
        $dateRules = ['required', 'date'];

        if (! $isAdmin) {
            $dateRules[] = 'after_or_equal:today';
        }

        return [
            'room_id' => ['required', 'exists:rooms,id'],
            'date' => $dateRules,
            ...BookingTimeRules::RULES,
            'title' => ['required', 'string', 'max:255'],
            'participants' => ['required', 'integer', 'min:1'],
            'request' => ['nullable', 'string'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'user_id' => $isAdmin
                ? [
                    'required',
                    'integer',
                    Rule::exists('users', 'id')->where(fn ($query) => $query
                        ->whereIn('role_id', Role::select('id')->whereIn('code', ['user', 'admin', 'super_admin']))
                        ->whereNull('deleted_at')),
                ]
                : ['prohibited'],
            'status' => $isAdmin
                ? ['required', 'string', Rule::exists('booking_statuses', 'code')]
                : ['prohibited'],
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return $this->isAdminBooking() ? [] : [
            fn (Validator $validator) => BookingTimeRules::validateFutureStart($validator),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $banner = $this->file('banner');

        return [
            ...BookingTimeRules::MESSAGES,
            'banner.max' => 'Ukuran banner melebihi 5 MB. Kompres gambar atau pilih file yang lebih kecil.',
            'banner.image' => 'Pilih gambar banner berformat JPG atau PNG.',
            'banner.mimes' => 'Pilih gambar banner berformat JPG atau PNG.',
            'banner.uploaded' => match ($banner instanceof UploadedFile ? $banner->getError() : null) {
                UPLOAD_ERR_INI_SIZE => 'Ukuran banner melebihi batas unggahan server ('.ini_get('upload_max_filesize').'). Pilih file yang lebih kecil.',
                UPLOAD_ERR_FORM_SIZE => 'Ukuran banner melebihi batas unggahan formulir. Pilih file yang lebih kecil.',
                UPLOAD_ERR_PARTIAL => 'Banner hanya terunggah sebagian. Coba unggah kembali.',
                default => 'Server gagal menerima banner. Coba lagi atau hubungi admin jika masalah berulang.',
            },
        ];
    }
}
