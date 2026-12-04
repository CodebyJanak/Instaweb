<?php

namespace App\Http\Requests;

use App\Support\LinkClassifier;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = (int) config('instaweb.max_upload_kb');

        return [
            'business_name' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'links' => ['nullable', 'string', 'max:5000'],
            'gbp_url' => ['nullable', 'string', 'max:800'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'max:'.$maxKb, 'mimes:pdf,jpg,jpeg,png,webp,csv,txt'],
        ];
    }

    public function messages(): array
    {
        return [
            'files.*.mimes' => 'Files must be PDF, JPG, PNG, WEBP, CSV or TXT.',
            'files.*.max' => 'Each file must be under '.round(config('instaweb.max_upload_kb') / 1024).' MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $hasAny = filled($this->input('business_name'))
                || filled($this->input('links'))
                || filled($this->input('gbp_url'))
                || $this->hasFile('files');

            if (! $hasAny) {
                $v->errors()->add('business_name', 'Share at least one thing: a business name, a link, or a file.');

                return;
            }

            foreach ($this->linkList() as $raw) {
                if (LinkClassifier::normalize($raw) === null) {
                    $v->errors()->add('links', "This doesn't look like a valid link: {$raw}");
                }
            }

            if (filled($this->input('gbp_url')) && LinkClassifier::normalize($this->input('gbp_url')) === null) {
                $v->errors()->add('gbp_url', "This doesn't look like a valid link.");
            }
        });
    }

    /** Links pasted one per line (or separated by spaces). */
    public function linkList(): array
    {
        $text = trim((string) $this->input('links', ''));
        if ($text === '') {
            return [];
        }

        return array_values(array_filter(preg_split('/\s+/', $text) ?: []));
    }
}
