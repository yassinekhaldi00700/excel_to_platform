<?php

return [
    'required' => 'Le champ :attribute est obligatoire.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'unique' => 'La valeur du champ :attribute est déjà utilisée.',
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'integer' => 'Le champ :attribute doit être un entier.',
    'string' => 'Le champ :attribute doit être un texte.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'in' => 'La valeur du champ :attribute est invalide.',
    'file' => 'Le champ :attribute doit être un fichier.',
    'mimes' => 'Le champ :attribute doit être un fichier de type : :values.',
    'between' => ['numeric' => 'Le champ :attribute doit être entre :min et :max.'],
    'max' => ['string' => 'Le champ :attribute ne doit pas dépasser :max caractères.', 'file' => 'Le fichier :attribute ne doit pas dépasser :max Ko.', 'numeric' => 'Le champ :attribute ne doit pas dépasser :max.'],
    'min' => ['string' => 'Le champ :attribute doit contenir au moins :min caractères.', 'numeric' => 'Le champ :attribute doit être au moins :min.'],
    'current_password' => 'Le mot de passe est incorrect.',
    'password' => [
        'letters' => 'Le champ :attribute doit contenir au moins une lettre.',
        'mixed' => 'Le champ :attribute doit contenir au moins une majuscule et une minuscule.',
        'numbers' => 'Le champ :attribute doit contenir au moins un chiffre.',
        'symbols' => 'Le champ :attribute doit contenir au moins un symbole.',
        'uncompromised' => 'Ce :attribute apparaît dans une fuite de données. Choisissez-en un autre.',
    ],
    'attributes' => [
        'password' => 'mot de passe',
        'current_password' => 'mot de passe actuel',
        'name' => 'nom',
    ],
];
