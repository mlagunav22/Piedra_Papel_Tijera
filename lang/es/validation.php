<?php

return [
    'between' => [
        'numeric' => ':attribute debe estar entre :min y :max.',
        'string' => ':attribute debe tener entre :min y :max caracteres.',
    ],
    'in' => ':attribute no es válido.',
    'integer' => ':attribute debe ser un número entero.',
    'max' => [
        'numeric' => ':attribute no puede ser mayor que :max.',
        'string' => ':attribute no puede tener más de :max caracteres.',
    ],
    'min' => [
        'numeric' => ':attribute debe ser al menos :min.',
        'string' => ':attribute debe tener al menos :min caracteres.',
    ],
    'required' => ':attribute es obligatorio.',
    'string' => ':attribute debe ser texto.',
    'unique' => ':attribute ya está en uso.',

    'attributes' => [
        'nombre' => 'El nombre',
        'password' => 'La contraseña',
        'rol' => 'El rol',
        'movimiento' => 'El movimiento',
        'rondas' => 'El número de rondas',
    ],
];
