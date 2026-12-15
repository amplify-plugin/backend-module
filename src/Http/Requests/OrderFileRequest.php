<?php

namespace Amplify\System\Backend\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class OrderFileRequest extends FormRequest
{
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
        return [
            'file' => ['required', 'file', 'mimes:csv,txt,xls,xlsx', 'max:2048'],
        ];
    }

    public function storedFileName(): string
    {
        $file = $this->file('file');
        $extension = strtolower((string) $file?->extension());

        if (! in_array($extension, ['csv', 'txt', 'xls', 'xlsx'], true)) {
            $extension = 'csv';
        }

        $original = pathinfo((string) $file?->getClientOriginalName(), PATHINFO_FILENAME);
        $original = str_replace("\0", '', $original);
        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '-', $original) ?? '';
        $safeName = trim((string) $safeName, '-_.');
        $safeName = substr($safeName, 0, 80);

        if ($safeName === '') {
            $safeName = 'order-file';
        }

        return $safeName.'-'.time().'.'.$extension;
    }
}
