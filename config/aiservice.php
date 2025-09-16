<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Service Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains configuration settings for the HealthGrid AI Service
    | including language support, emergency detection, and API settings.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Groq API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Groq API integration used for AI responses.
    |
    */
    'groq' => [
        'api_key' => env('GROQ_API_KEY', ''),
        'base_url' => env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),
        'model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
        'temperature' => env('GROQ_TEMPERATURE', 0.7),
        'max_tokens' => env('GROQ_MAX_TOKENS', 1000),
        'timeout' => env('GROQ_TIMEOUT', 300), // seconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Supported Languages
    |--------------------------------------------------------------------------
    |
    | List of supported languages for the medical chat system.
    |
    */
    'supported_languages' => [
        'english' => [
            'name' => 'English',
            'code' => 'en',
            'enabled' => true,
        ],
        'pidgin' => [
            'name' => 'Nigerian Pidgin English',
            'code' => 'pcm',
            'enabled' => true,
        ],
        'yoruba' => [
            'name' => 'Yoruba',
            'code' => 'yo',
            'enabled' => true,
        ],
        'igbo' => [
            'name' => 'Igbo',
            'code' => 'ig',
            'enabled' => true,
        ],
        'hausa' => [
            'name' => 'Hausa',
            'code' => 'ha',
            'enabled' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Language
    |--------------------------------------------------------------------------
    |
    | The default language to use when language detection fails or no language
    | is specified.
    |
    */
    'default_language' => env('AI_DEFAULT_LANGUAGE', 'english'),

    /*
    |--------------------------------------------------------------------------
    | Conversation Flow Settings
    |--------------------------------------------------------------------------
    |
    | Settings for managing conversation flow and stages.
    |
    */
    'conversation' => [
        'max_message_length' => env('AI_MAX_MESSAGE_LENGTH', 1000),
        'max_conversation_history' => env('AI_MAX_CONVERSATION_HISTORY', 50),
        'session_timeout' => env('AI_SESSION_TIMEOUT', 3600), // seconds (1 hour)
        'auto_complete_inactive_sessions' => env('AI_AUTO_COMPLETE_INACTIVE', true),
        'min_symptoms_for_diagnosis' => env('AI_MIN_SYMPTOMS_FOR_DIAGNOSIS', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Emergency Detection Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for emergency keyword detection and triage.
    |
    */
    'emergency' => [
        'enabled' => env('AI_EMERGENCY_DETECTION_ENABLED', true),
        'auto_escalate_critical' => env('AI_AUTO_ESCALATE_CRITICAL', true),
        'emergency_contact_number' => env('EMERGENCY_CONTACT_NUMBER', '911'),
        'log_emergency_cases' => env('AI_LOG_EMERGENCY_CASES', true),
        
        // Urgency levels and their thresholds
        'urgency_levels' => [
            'critical' => [
                'keywords' => [
                    'heart attack', 'stroke', 'unconscious', 'dying', 'suicide', 'overdose',
                    'severe bleeding', 'not breathing', 'chest pain severe'
                ],
                'auto_escalate' => true,
                'response_priority' => 1,
            ],
            'high' => [
                'keywords' => [
                    'chest pain', 'difficulty breathing', 'severe pain', 'bleeding',
                    'broken bone', 'accident', 'trauma'
                ],
                'auto_escalate' => false,
                'response_priority' => 2,
            ],
            'medium' => [
                'keywords' => [
                    'emergency', 'urgent', 'pain', 'fever high', 'vomiting blood'
                ],
                'auto_escalate' => false,
                'response_priority' => 3,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Medical Specialties
    |--------------------------------------------------------------------------
    |
    | List of medical specialties for doctor matching and recommendations.
    |
    */
    'medical_specialties' => [
        'general_practice' => 'General Practice',
        'internal_medicine' => 'Internal Medicine',
        'pediatrics' => 'Pediatrics',
        'cardiology' => 'Cardiology',
        'dermatology' => 'Dermatology',
        'orthopedics' => 'Orthopedics',
        'gynecology' => 'Gynecology',
        'psychiatry' => 'Psychiatry',
        'emergency_medicine' => 'Emergency Medicine',
        'surgery' => 'Surgery',
    ],

    /*
    |--------------------------------------------------------------------------
    | Symptom Categories
    |--------------------------------------------------------------------------
    |
    | Categories for organizing and analyzing symptoms.
    |
    */
    'symptom_categories' => [
        'respiratory' => [
            'name' => 'Respiratory',
            'keywords' => ['cough', 'breathing', 'chest', 'lungs', 'shortness of breath'],
            'specialty_recommendation' => 'internal_medicine',
        ],
        'cardiovascular' => [
            'name' => 'Cardiovascular',
            'keywords' => ['heart', 'chest pain', 'palpitations', 'blood pressure'],
            'specialty_recommendation' => 'cardiology',
        ],
        'gastrointestinal' => [
            'name' => 'Gastrointestinal',
            'keywords' => ['stomach', 'nausea', 'vomiting', 'diarrhea', 'abdominal'],
            'specialty_recommendation' => 'internal_medicine',
        ],
        'neurological' => [
            'name' => 'Neurological',
            'keywords' => ['headache', 'dizziness', 'seizure', 'numbness', 'weakness'],
            'specialty_recommendation' => 'internal_medicine',
        ],
        'musculoskeletal' => [
            'name' => 'Musculoskeletal',
            'keywords' => ['joint', 'muscle', 'bone', 'back pain', 'arthritis'],
            'specialty_recommendation' => 'orthopedics',
        ],
        'dermatological' => [
            'name' => 'Dermatological',
            'keywords' => ['skin', 'rash', 'itching', 'acne', 'mole'],
            'specialty_recommendation' => 'dermatology',
        ],
        'mental_health' => [
            'name' => 'Mental Health',
            'keywords' => ['depression', 'anxiety', 'stress', 'mood', 'sleep'],
            'specialty_recommendation' => 'psychiatry',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Response Templates
    |--------------------------------------------------------------------------
    |
    | Templates for common AI responses in different languages.
    |
    */
    'response_templates' => [
        'greeting' => [
            'english' => 'Hello! Welcome to HealthGrid. I\'m your medical assistant. How can I help you today?',
            'pidgin' => 'Hello! Welcome to HealthGrid. I be your medical assistant. How I fit help you today?',
            'yoruba' => 'Bawo! Kaabo si HealthGrid. Emi ni medical assistant yin. Bawo ni mo se le ran yin lowo loni?',
            'igbo' => 'Ndewo! Nno na HealthGrid. Abu m medical assistant gi. Kedu ka m ga-esi nyere gi aka taa?',
            'hausa' => 'Sannu! Maraba zuwa HealthGrid. Ni ne medical assistant ku. Yaya zan iya taimaka muku yau?',
        ],
        'emergency_critical' => [
            'english' => 'This sounds like a medical emergency! Please call 911 or go to the nearest emergency room immediately.',
            'pidgin' => 'This one na serious emergency! Abeg call 911 or go nearest hospital emergency room now now.',
            'yoruba' => 'Eyi dabi emergency to buruju! Jowo pe 911 tabi lo si hospital emergency room to sunmo yin lese kan.',
            'igbo' => 'Nke a di ka emergency di egwu! Biko kpoo 911 ma obu gaa n\'ulo ogwu emergency room kacha nso.',
            'hausa' => 'Wannan kamar gaggawa ce mai tsanani! Don Allah kira 911 ko je asibitin gaggawa mafi kusa.',
        ],
        'appointment_confirmation' => [
            'english' => 'I\'ll help you book an appointment with a doctor. Please fill out the form that will appear.',
            'pidgin' => 'I go help you book appointment with doctor. Abeg fill the form wey go show.',
            'yoruba' => 'Emi yoo ran yin lowo lati book appointment pelu dokita. Jowo fi form ti yoo han kun.',
            'igbo' => 'Aga m enyere gi aka book appointment na dokita. Biko juputa form ga-aputa.',
            'hausa' => 'Zan taimaka muku book appointment da likita. Don Allah cika form da zai bayyana.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging and Monitoring
    |--------------------------------------------------------------------------
    |
    | Settings for logging AI service activities and monitoring.
    |
    */
    'logging' => [
        'enabled' => env('AI_LOGGING_ENABLED', true),
        'log_user_messages' => env('AI_LOG_USER_MESSAGES', true),
        'log_ai_responses' => env('AI_LOG_AI_RESPONSES', true),
        'log_emergency_cases' => env('AI_LOG_EMERGENCY_CASES', true),
        'log_language_detection' => env('AI_LOG_LANGUAGE_DETECTION', false),
        'log_conversation_flow' => env('AI_LOG_CONVERSATION_FLOW', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Rate limiting settings for AI service endpoints.
    |
    */
    'rate_limiting' => [
        'enabled' => env('AI_RATE_LIMITING_ENABLED', true),
        'max_requests_per_minute' => env('AI_MAX_REQUESTS_PER_MINUTE', 60),
        'max_requests_per_hour' => env('AI_MAX_REQUESTS_PER_HOUR', 1000),
        'max_sessions_per_user' => env('AI_MAX_SESSIONS_PER_USER', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Settings
    |--------------------------------------------------------------------------
    |
    | Caching configuration for AI responses and language detection.
    |
    */
    'cache' => [
        'enabled' => env('AI_CACHE_ENABLED', true),
        'ttl' => env('AI_CACHE_TTL', 3600), // seconds
        'cache_responses' => env('AI_CACHE_RESPONSES', false), // Don't cache medical responses
        'cache_language_detection' => env('AI_CACHE_LANGUAGE_DETECTION', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Development and Testing
    |--------------------------------------------------------------------------
    |
    | Settings for development and testing environments.
    |
    */
    'development' => [
        'mock_ai_responses' => env('AI_MOCK_RESPONSES', false),
        'debug_mode' => env('AI_DEBUG_MODE', false),
        'test_mode' => env('AI_TEST_MODE', false),
        'simulate_delays' => env('AI_SIMULATE_DELAYS', false),
    ],
];