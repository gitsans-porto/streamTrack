<?php

namespace App\Http\Requests;

use App\Platform;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class ImportReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'platform' => ['required', 'string', Rule::in(Platform::values())],
            'report_file' => [
                'required',
                'file',
                'max:5120',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        $fail('File laporan tidak valid.');

                        return;
                    }

                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, ['csv', 'txt', 'xls', 'xlsx'], true)) {
                        $fail('Format file harus .csv, .txt, .xls, atau .xlsx.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'platform.required' => 'Pilih platform sumber laporan terlebih dahulu.',
            'platform.in' => 'Platform harus berupa Saweria atau SociaBuzz.',
            'report_file.required' => 'Pilih file laporan untuk diunggah.',
            'report_file.file' => 'Unggahan harus berupa file yang valid.',
            'report_file.max' => 'Ukuran file maksimal adalah 5 MB.',
        ];
    }
}
