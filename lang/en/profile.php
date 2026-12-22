<?php

declare(strict_types=1);

// Keeper profile (/profile) and its edit form (/profile/edit).
return [
    'pageTitle' => 'Your profile | KOMOREBI',
    'private' => 'For now, only you can see this profile.',
    'photoAlt' => 'Profile photo: {name}',
    'editLink' => 'Edit profile',
    'saved' => 'Profile saved.',
    'years' => [
        'one' => '{count} year with bonsai',
        'other' => '{count} years with bonsai',
    ],
    'firstYear' => 'First year with bonsai',
    'rings' => 'Each ring around the portrait is one year.',
    'labels' => [
        'name' => 'First name',
        'location' => 'From',
        'since' => 'Bonsai since',
        'bio' => 'About me',
        'level' => 'Experience',
        'species' => 'Species',
        'photo' => 'Photo',
    ],
    'missing' => [
        'lead' => 'You can still add: {items}.',
        'photo' => 'a photo',
        'location' => 'where you are from',
        'since' => 'when you started bonsai',
        'bio' => 'a few sentences about yourself',
    ],
    'trees' => [
        'title' => 'My trees',
        'lead' => 'Oldest first.',
        'all' => 'Whole collection',
        'empty' => 'There are no trees in the collection yet. Trees you add will appear here with a photo and age.',
        'add' => 'Add a tree',
    ],
    'edit' => [
        'pageTitle' => 'Edit profile | KOMOREBI',
        'topbar' => 'Profile',
        'title' => 'Edit profile',
        'lead' => 'Your login, email and password stay the same.',
        'back' => 'Back to profile',
        'optional' => '(optional)',
        'photoHint' => 'JPG, PNG or WebP. We shrink large photos before sending (limit 2 MB).',
        'photoPreview' => 'Preview of the chosen photo',
        'photoDiscard' => 'Undo photo choice',
        'photoRemove' => 'Remove current photo',
        'locationHint' => 'City or region, not your exact address.',
        'locationPlaceholder' => 'e.g. Kraków',
        'sincePlaceholder' => 'e.g. 2018',
        'bioPlaceholder' => 'e.g. how your collection started and what you are shaping now',
        'notSaved' => 'The changes were not saved.',
        'fix' => ['one' => 'Fix one field:', 'other' => 'Fix {count} fields:'],
        'photoNote' => 'If you had chosen a new photo, pick it again.',
        'submit' => 'Save profile',
        'cancel' => 'Cancel',
    ],
    'errors' => [
        'location' => 'The place can have up to 60 characters.',
        'since' => 'Enter a year from {min} to {max} or leave the field empty.',
        'bio' => 'The description can have up to 300 characters.',
        'level' => 'Choose an experience level from the list.',
    ],
];
