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
        'name' => 'Trevora Chatbot',
        'flag' => 'trevora-chatbot.settings',
        'parent_flag' => 'settings.others',
    ],
];
