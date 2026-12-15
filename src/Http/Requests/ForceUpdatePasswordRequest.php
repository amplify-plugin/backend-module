<?php

namespace Amplify\System\Backend\Http\Requests;

use Amplify\System\Backend\Models\User;
use Amplify\System\Helpers\SecurityHelper;
use Illuminate\Foundation\Http\FormRequest;

class ForceUpdatePasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        $user = $this->route('user');
        $currentUser = backpack_user();

        return $currentUser
            && $user instanceof User
            && (int) $user->id === (int) $currentUser->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $passLength = SecurityHelper::passwordLength();

        return [
            'password' => "required|confirmed|min:$passLength",
        ];
    }

    /**
     * Get the validation attributes that apply to the request.
     *
     * @return array
     */
    public function attributes()
    {
        return [
            //
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array
     */
    public function messages()
    {
        $passLength = SecurityHelper::passwordLength();

        return [
            'password.confirmed' => 'Passwords did not match !',
            'password.min' => "Password must be at least $passLength characters long!",
            'password.required' => 'The password field is required!',
        ];
    }
}
