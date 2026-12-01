<?php

return [
    'accepted' => 'The :attribute field must be accepted.',
    'confirmed' => 'The :attribute confirmation does not match.',
    'email' => 'The :attribute field must be a valid email address.',
    'image' => 'The :attribute field must be an image.',
    'max' => [
        'string' => 'The :attribute field may not be greater than :max characters.',
        'file' => 'The :attribute field may not be greater than :max kilobytes.',
    ],
    'mimes' => 'The :attribute field must be a file of type: :values.',
    'min' => [
        'string' => 'The :attribute field must be at least :min characters.',
    ],
    'required' => 'The :attribute field is required.',
    'string' => 'The :attribute field must be a string.',
    'unique' => 'The :attribute has already been taken.',
    'attributes' => [
        'name' => 'name',
        'email' => 'email address',
        'password' => 'password',
        'password_confirmation' => 'password confirmation',
        'avatar' => 'profile photo',
        'token' => 'reset token',
    ],
];
