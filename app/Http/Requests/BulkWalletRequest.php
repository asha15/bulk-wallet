<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkWalletRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user != null && $user->tokenCan('create');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'campaign_name' => 'required|string',
            'credits' => 'required|array|max:100000',
            'credits.*.username' => 'required|string',
            'credits.*.amount' => 'required|numeric|min:1',
        ];
    }

    /**
     * Customize the response for unauthorized requests.
     */
    protected function failedAuthorization()
    {
        abort(response()->json([
            'error' => 'Forbidden - Insufficient permissions'
        ], 403));
    }
}
