<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

abstract class BookingResultLinkRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $field = $this->urlField();
        $url = $this->input($field);

        if (! is_string($url) || trim($url) === '') {
            return;
        }

        $url = trim($url);

        if (! preg_match('/^[a-z][a-z0-9+.-]*:\/\//i', $url)) {
            $url = 'https://'.$url;
        }

        $this->merge([$field => $url]);
    }

    /** @return array<int, \Closure> */
    public function after(): array
    {
        $field = $this->urlField();

        return [
            function (Validator $validator) use ($field): void {
                if ($validator->errors()->has($field)) {
                    return;
                }

                $url = $this->input($field);

                if (! is_string($url) || $url === '') {
                    return;
                }

                $host = parse_url($url, PHP_URL_HOST);
                $labels = is_string($host) ? explode('.', $host) : [];
                $topLevelDomain = end($labels);
                $isIpAddress = is_string($host)
                    && filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false;
                $hasCompleteDomain = count($labels) > 1
                    && ! in_array('', $labels, true)
                    && is_string($topLevelDomain)
                    && strlen($topLevelDomain) >= 2;

                if (! $isIpAddress && ! $hasCompleteDomain) {
                    $validator->errors()->add(
                        $field,
                        'Masukkan domain lengkap, misalnya google.com.',
                    );
                }
            },
        ];
    }

    abstract protected function urlField(): string;
}
