<?php

return [
    'ai_enabled' => (bool) env('AI_ENABLED', false),
    'ollama_url' => env('OLLAMA_URL', 'http://ollama:11434'),
];
