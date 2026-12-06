<?php

namespace App\Http\Requests\UserApp\Clinics;

use App\Http\Requests\Request;
use App\Models\Clinic;

class ClinicRequest extends Request
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'id' => [
                'nullable',
                'string',
                function ($attribute, $value, $fail) {
                    $exists = Clinic::query()
                        ->where(function ($query) use ($value) {
                            $query->where('slug', $value)
                                ->orWhere('slug_en', $value);

                            if (ctype_digit((string) $value)) {
                                $query->orWhere('id', (int) $value);
                            }
                        })
                        ->exists();

                    if (! $exists) {
                        $fail(trans('validation.exists', ['attribute' => $attribute]));
                    }
                },
            ],
        ];
    }

    public function messages()
    {
        return [
            'id.required' => trans('user.userApp.clinic.id'),
        ];
    }


}
