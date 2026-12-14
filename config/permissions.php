<?php

return [
    [
        'name' => 'Trevora Chatbot',
        'flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'trevora-chatbot.create',
        'parent_flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'trevora-chatbot.edit',
        'parent_flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'trevora-chatbot.destroy',
        'parent_flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Chatbot Leads',
        'flag' => 'trevora-chatbot.leads',
        'parent_flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Unanswered Questions',
        'flag' => 'trevora-chatbot.unanswered',
        'parent_flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Chatbot Analytics',
        'flag' => 'trevora-chatbot.analytics',
        'parent_flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Chatbot Bookings',
        'flag' => 'trevora-chatbot.bookings',
        'parent_flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Chatbot Handovers',
        'flag' => 'trevora-chatbot.handovers',
        'parent_flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Chatbot Greetings',
        'flag' => 'trevora-chatbot.greetings',
        'parent_flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Chatbot Qualification',
        'flag' => 'trevora-chatbot.qualification',
        'parent_flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Chatbot Quote Items',
        'flag' => 'trevora-chatbot.quote',
        'parent_flag' => 'trevora-chatbot.index',
    ],
    [
        'name' => 'Trevora Chatbot',
        'flag' => 'trevora-chatbot.settings',
        'parent_flag' => 'settings.others',
    ],
];
