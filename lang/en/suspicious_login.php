<?php

return [
    'subject' => 'New sign-in to your :app account',
    'greeting' => 'Hello :name,',
    'intro' => 'Your account was signed in to from a new device or location.',
    'details' => 'Time: :time. IP address: :ip. Country: :country. Browser: :browser.',
    'action' => 'This wasn\'t me',
    'warning' => 'If this was you, ignore this email. If not, use the button above (it works for 7 days), then reset your password.',
    'report' => [
        'title' => 'Was this sign-in not you?',
        'summary' => 'Signed in on :time from IP address :ip (:country).',
        'explain' => 'Confirming signs that session out, cancels "remember me" and blocks the IP address for :hours hours.',
        'own_ip' => 'This is the network you are on now: confirming will block it for you too.',
        'confirm' => 'Yes, this was not me',
        'done' => 'That session is signed out and its IP address is blocked.',
        'reset' => 'Whoever signed in knows your password. Reset it now.',
        'reset_button' => 'Reset password',
    ],
];
