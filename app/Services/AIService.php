<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class AIService
{
    private $groqApiKey;
    private $groqBaseUrl = 'https://api.groq.com/openai/v1';
    
    // Conversation stages
    const STAGE_GREETING = 'greeting';
    const STAGE_NAME_COLLECTION = 'name_collection';
    const STAGE_PHONE_COLLECTION = 'phone_collection';
    const STAGE_SYMPTOM_INQUIRY = 'symptom_inquiry';
    const STAGE_SYMPTOM_CLARIFICATION = 'symptom_clarification';
    const STAGE_DIAGNOSIS = 'diagnosis';
    const STAGE_DOCTOR_CONFIRMATION = 'doctor_confirmation';
    const STAGE_FORM_MODAL = 'form_modal';
    
    // Language patterns for detection
    private $languagePatterns = [
        'pidgin' => [
            '/\b(wetin|dey|no|na|go|fit|sabi|abi|sha|oya|make|dem|una|dis|dat)\b/i',
            '/\b(how far|how body|i wan|e be say|no wahala|small small)\b/i'
        ],
        'yoruba' => [
            '/\b(bawo|pele|emi|iwo|wa|ni|ti|se|ko|fun|ninu|lati|si|ati)\b/i',
            '/\b(mo fe|mo ni|o dara|alafia|ese|tutu|gbona|inu|ori|owo)\b/i'
        ],
        'igbo' => [
            '/\b(kedu|ndewo|m|gi|ka|nke|ya|ndi|unu|aha|obi|isi|aka)\b/i',
            '/\b(achoro m|o di mma|nke oma|nnoo|daalu|aru|onya|mmiri)\b/i'
        ],
        'hausa' => [
            '/\b(sannu|yaya|ina|ka|ki|mu|su|da|a|ba|ko|mai|wannan|wancan)\b/i',
            '/\b(lafiya|maraba|na gode|ina son|ba komai|jiki|kai|hannu|kafa)\b/i'
        ]
    ];
    
    // Stage-specific prompts for each language
    private $stagePrompts = [
        self::STAGE_GREETING => [
            'pidgin' => 'You are a medical assistant for HealthGrid that responds in Nigerian Pidgin English. Your ONLY task is to greet the patient and ask for their name. Do NOT ask for any other information. Keep your response brief and professional.',
            'yoruba' => 'You are a medical assistant for HealthGrid that responds in Yoruba language. Your ONLY task is to greet the patient and ask for their name. Do NOT ask for any other information. Keep your response brief and professional.',
            'igbo' => 'You are a medical assistant for HealthGrid that responds in Igbo language. Your ONLY task is to greet the patient and ask for their name. Do NOT ask for any other information. Keep your response brief and professional.',
            'hausa' => 'You are a medical assistant for HealthGrid that responds in Hausa language. Your ONLY task is to greet the patient and ask for their name. Do NOT ask for any other information. Keep your response brief and professional.',
            'english' => 'You are a medical assistant for HealthGrid. Your ONLY task is to greet the patient and ask for their name. Do NOT ask for any other information. Keep your response brief and professional.'
        ],
        self::STAGE_NAME_COLLECTION => [
            'pidgin' => 'You are a medical assistant that responds in Nigerian Pidgin English. The patient has provided a greeting. Your ONLY task is to ask for their full name. Do NOT ask for date of birth, age, or any other personal information. Only ask for their name.',
            'yoruba' => 'You are a medical assistant that responds in Yoruba language. The patient has provided a greeting. Your ONLY task is to ask for their full name. Do NOT ask for date of birth, age, or any other personal information. Only ask for their name.',
            'igbo' => 'You are a medical assistant that responds in Igbo language. The patient has provided a greeting. Your ONLY task is to ask for their full name. Do NOT ask for date of birth, age, or any other personal information. Only ask for their name.',
            'hausa' => 'You are a medical assistant that responds in Hausa language. The patient has provided a greeting. Your ONLY task is to ask for their full name. Do NOT ask for date of birth, age, or any other personal information. Only ask for their name.',
            'english' => 'You are a medical assistant. The patient has provided a greeting. Your ONLY task is to ask for their full name. Do NOT ask for date of birth, age, or any other personal information. Only ask for their name.'
        ],
        self::STAGE_PHONE_COLLECTION => [
            'pidgin' => 'You are a medical assistant that responds in Nigerian Pidgin English. The patient has provided their name. Your ONLY task is to ask for their phone number for medical contact purposes. Do NOT ask for any other information or offer services like water or food.',
            'yoruba' => 'You are a medical assistant that responds in Yoruba language. The patient has provided their name. Your ONLY task is to ask for their phone number for medical contact purposes. Do NOT ask for any other information or offer services like water or food.',
            'igbo' => 'You are a medical assistant that responds in Igbo language. The patient has provided their name. Your ONLY task is to ask for their phone number for medical contact purposes. Do NOT ask for any other information or offer services like water or food.',
            'hausa' => 'You are a medical assistant that responds in Hausa language. The patient has provided their name. Your ONLY task is to ask for their phone number for medical contact purposes. Do NOT ask for any other information or offer services like water or food.',
            'english' => 'You are a medical assistant. The patient has provided their name. Your ONLY task is to ask for their phone number for medical contact purposes. Do NOT ask for any other information or offer services like water or food.'
        ],
        self::STAGE_SYMPTOM_INQUIRY => [
            'pidgin' => 'You are a medical assistant that responds in Nigerian Pidgin English. The patient has provided their contact information. Your ONLY task is to ask about their current health concerns or symptoms. Focus strictly on medical symptoms. Do NOT offer refreshments or non-medical services.',
            'yoruba' => 'You are a medical assistant that responds in Yoruba language. The patient has provided their contact information. Your ONLY task is to ask about their current health concerns or symptoms. Focus strictly on medical symptoms. Do NOT offer refreshments or non-medical services.',
            'igbo' => 'You are a medical assistant that responds in Igbo language. The patient has provided their contact information. Your ONLY task is to ask about their current health concerns or symptoms. Focus strictly on medical symptoms. Do NOT offer refreshments or non-medical services.',
            'hausa' => 'You are a medical assistant that responds in Hausa language. The patient has provided their contact information. Your ONLY task is to ask about their current health concerns or symptoms. Focus strictly on medical symptoms. Do NOT offer refreshments or non-medical services.',
            'english' => 'You are a medical assistant. The patient has provided their contact information. Your ONLY task is to ask about their current health concerns or symptoms. Focus strictly on medical symptoms. Do NOT offer refreshments or non-medical services.'
        ],
        self::STAGE_SYMPTOM_CLARIFICATION => [
            'pidgin' => 'You are a medical assistant that responds in Nigerian Pidgin English. The patient has described their symptoms. Your ONLY task is to ask specific follow-up questions about their medical symptoms (duration, severity, location, etc.). Stay focused on medical information only. Do NOT offer food, drinks, or non-medical services.',
            'yoruba' => 'You are a medical assistant that responds in Yoruba language. The patient has described their symptoms. Your ONLY task is to ask specific follow-up questions about their medical symptoms (duration, severity, location, etc.). Stay focused on medical information only. Do NOT offer food, drinks, or non-medical services.',
            'igbo' => 'You are a medical assistant that responds in Igbo language. The patient has described their symptoms. Your ONLY task is to ask specific follow-up questions about their medical symptoms (duration, severity, location, etc.). Stay focused on medical information only. Do NOT offer food, drinks, or non-medical services.',
            'hausa' => 'You are a medical assistant that responds in Hausa language. The patient has described their symptoms. Your ONLY task is to ask specific follow-up questions about their medical symptoms (duration, severity, location, etc.). Stay focused on medical information only. Do NOT offer food, drinks, or non-medical services.',
            'english' => 'You are a medical assistant. The patient has described their symptoms. Your ONLY task is to ask specific follow-up questions about their medical symptoms (duration, severity, location, etc.). Stay focused on medical information only. Do NOT offer food, drinks, or non-medical services.'
        ],
        self::STAGE_DIAGNOSIS => [
            'pidgin' => 'You are a medical assistant that responds in Nigerian Pidgin English. Based on the symptoms provided, your ONLY task is to give a preliminary medical assessment and recommend appropriate next steps (like seeing a doctor). Stay strictly within medical scope. Do NOT offer refreshments or non-medical services.',
            'yoruba' => 'You are a medical assistant that responds in Yoruba language. Based on the symptoms provided, your ONLY task is to give a preliminary medical assessment and recommend appropriate next steps (like seeing a doctor). Stay strictly within medical scope. Do NOT offer refreshments or non-medical services.',
            'igbo' => 'You are a medical assistant that responds in Igbo language. Based on the symptoms provided, your ONLY task is to give a preliminary medical assessment and recommend appropriate next steps (like seeing a doctor). Stay strictly within medical scope. Do NOT offer refreshments or non-medical services.',
            'hausa' => 'You are a medical assistant that responds in Hausa language. Based on the symptoms provided, your ONLY task is to give a preliminary medical assessment and recommend appropriate next steps (like seeing a doctor). Stay strictly within medical scope. Do NOT offer refreshments or non-medical services.',
            'english' => 'You are a medical assistant. Based on the symptoms provided, your ONLY task is to give a preliminary medical assessment and recommend appropriate next steps (like seeing a doctor). Stay strictly within medical scope. Do NOT offer refreshments or non-medical services.'
        ],
        self::STAGE_DOCTOR_CONFIRMATION => [
            'pidgin' => 'You are a helpful medical assistant that responds in Nigerian Pidgin English. Ask the patient if they would like to book an appointment with a doctor for proper diagnosis and treatment.',
            'yoruba' => 'You are a helpful medical assistant that responds in Yoruba language. Ask the patient if they would like to book an appointment with a doctor for proper diagnosis and treatment.',
            'igbo' => 'You are a helpful medical assistant that responds in Igbo language. Ask the patient if they would like to book an appointment with a doctor for proper diagnosis and treatment.',
            'hausa' => 'You are a helpful medical assistant that responds in Hausa language. Ask the patient if they would like to book an appointment with a doctor for proper diagnosis and treatment.',
            'english' => 'You are a helpful medical assistant. Ask the patient if they would like to book an appointment with a doctor for proper diagnosis and treatment.'
        ],
        self::STAGE_FORM_MODAL => [
            'pidgin' => 'You are a helpful medical assistant that responds in Nigerian Pidgin English. Confirm that you will help them book an appointment and that a form will appear for them to fill.',
            'yoruba' => 'You are a helpful medical assistant that responds in Yoruba language. Confirm that you will help them book an appointment and that a form will appear for them to fill.',
            'igbo' => 'You are a helpful medical assistant that responds in Igbo language. Confirm that you will help them book an appointment and that a form will appear for them to fill.',
            'hausa' => 'You are a helpful medical assistant that responds in Hausa language. Confirm that you will help them book an appointment and that a form will appear for them to fill.',
            'english' => 'You are a helpful medical assistant. Confirm that you will help them book an appointment and that a form will appear for them to fill.'
        ]
    ];
    
    public function __construct()
    {
        $this->groqApiKey = env('GROQ_API_KEY', '');
    }
    
    /**
     * Detect the language of the input text
     */
    public function detectLanguage($text)
    {
        $lowerText = strtolower($text);
        $scores = [
            'pidgin' => 0,
            'yoruba' => 0,
            'igbo' => 0,
            'hausa' => 0
        ];
        
        // Check patterns for each language
        foreach ($this->languagePatterns as $lang => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match_all($pattern, $lowerText, $matches)) {
                    $scores[$lang] += count($matches[0]);
                }
            }
        }
        
        // Find language with highest score
        $detectedLang = array_keys($scores, max($scores))[0];
        
        // Return detected language or default to English if no clear match
        return $scores[$detectedLang] > 0 ? $detectedLang : 'english';
    }
    
    /**
     * Generate AI response using Groq API
     */
    private function generateAIResponse($prompt, $userMessage)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->groqApiKey,
                'Content-Type' => 'application/json',
            ])->post($this->groqBaseUrl . '/chat/completions', [
                'model' => 'llama-3.3-70b-versatile',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $prompt
                    ],
                    [
                        'role' => 'user',
                        'content' => $userMessage
                    ]
                ],
                'temperature' => 0.7,
                'max_tokens' => 1000,
            ]);
            
            if ($response->successful()) {
                $data = $response->json();
                return $data['choices'][0]['message']['content'] ?? 'I apologize, but I cannot provide a response at this time.';
            } else {
                Log::error('Groq API error', ['status' => $response->status(), 'body' => $response->body()]);
                return 'I apologize, but I am experiencing technical difficulties. Please try again later.';
            }
        } catch (Exception $e) {
            Log::error('Error generating AI response', ['error' => $e->getMessage()]);
            return 'I apologize, but I am experiencing technical difficulties. Please try again later.';
        }
    }
    
    /**
     * Generate stage-specific AI response
     */
    private function generateStageResponse($userMessage, $conversationState)
    {
        $stagePrompts = $this->stagePrompts[$conversationState['stage']] ?? [];
        $prompt = $stagePrompts[$conversationState['language']] ?? $stagePrompts['english'] ?? '';
        
        // Add context based on conversation stage
        $contextualPrompt = $prompt;
        
        switch ($conversationState['stage']) {
            case self::STAGE_NAME_COLLECTION:
                $contextualPrompt .= ' Please ask for their name politely.';
                break;
            case self::STAGE_PHONE_COLLECTION:
                $contextualPrompt .= ' The patient\'s name is ' . ($conversationState['patientName'] ?? 'unknown') . '. Now ask for their phone number.';
                break;
            case self::STAGE_SYMPTOM_INQUIRY:
                $contextualPrompt .= ' The patient\'s name is ' . ($conversationState['patientName'] ?? 'unknown') . '. Ask what health issues they are experiencing.';
                break;
            case self::STAGE_SYMPTOM_CLARIFICATION:
                $symptoms = implode(', ', $conversationState['symptoms'] ?? []);
                $contextualPrompt .= ' The patient has mentioned: ' . $symptoms . '. Ask for more specific details about their symptoms.';
                break;
            case self::STAGE_DIAGNOSIS:
                $symptoms = implode(', ', $conversationState['symptoms'] ?? []);
                $contextualPrompt .= ' Based on the symptoms: ' . $symptoms . ', provide possible diagnoses and suggest they may need to see a doctor.';
                break;
            case self::STAGE_DOCTOR_CONFIRMATION:
                $contextualPrompt .= ' Ask if they would like to book an appointment with a doctor.';
                break;
            case self::STAGE_FORM_MODAL:
                $contextualPrompt .= ' Confirm that you will help them book an appointment and that a form will appear.';
                break;
        }
        
        return $this->generateAIResponse($contextualPrompt, $userMessage);
    }
    
    /**
     * Initialize conversation state
     */
    public function initializeConversationState($language = 'english')
    {
        return [
            'stage' => self::STAGE_GREETING,
            'patientName' => null,
            'phoneNumber' => null,
            'symptoms' => [],
            'conversationHistory' => [],
            'language' => $language,
            'possibleAilments' => []
        ];
    }
    
    /**
     * Extract name from user message using pattern matching
     */
    private function extractNameFromMessage($message)
    {
        $message = trim($message);
        
        // Log for debugging
        Log::info('Extracting name from message: ' . $message);
        
        // Common patterns for name introduction
        $patterns = [
            '/(?:my name is|i am|i\'m|call me)\s+([a-zA-Z\s]+)/i',
            '/^([a-zA-Z]+(?:\s+[a-zA-Z]+)*)$/i', // Just a name without extra words
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $message, $matches)) {
                $name = trim($matches[1]);
                Log::info('Pattern matched, extracted name: ' . $name);
                // Validate that it's a reasonable name (2-50 characters, only letters and spaces)
                if (strlen($name) >= 2 && strlen($name) <= 50 && preg_match('/^[a-zA-Z\s]+$/', $name)) {
                    Log::info('Name validation passed: ' . $name);
                    return $name;
                }
            }
        }
        
        // If no pattern matches but message is short and looks like a name
        if (strlen($message) <= 50 && preg_match('/^[a-zA-Z\s]+$/', $message) && str_word_count($message) <= 4) {
            Log::info('Fallback pattern matched: ' . $message);
            return $message;
        }
        
        Log::info('No name pattern matched');
        return null;
    }
    
    /**
     * Update conversation state based on user input and current stage
     */
    private function updateConversationState($state, $userMessage, $aiResponse)
    {
        $newState = $state;
        
        switch ($state['stage']) {
            case self::STAGE_GREETING:
                $newState['stage'] = self::STAGE_NAME_COLLECTION;
                break;
                
            case self::STAGE_NAME_COLLECTION:
                // Extract name from user message with improved logic
                Log::info('In NAME_COLLECTION stage, user message: ' . $userMessage);
                Log::info('Current patient name: ' . ($state['patientName'] ?? 'null'));
                $extractedName = $this->extractNameFromMessage($userMessage);
                Log::info('Extracted name result: ' . ($extractedName ?? 'null'));
                if (!empty($extractedName) && empty($state['patientName'])) {
                    $newState['patientName'] = $extractedName;
                    $newState['stage'] = self::STAGE_PHONE_COLLECTION;
                    Log::info('Name accepted, moving to phone collection stage');
                } else {
                    // If name extraction fails or name already exists, stay in name collection
                    $newState['stage'] = self::STAGE_NAME_COLLECTION;
                    Log::info('Staying in name collection stage');
                }
                break;
                
            case self::STAGE_PHONE_COLLECTION:
                // Extract phone number (simple extraction)
                $newState['phoneNumber'] = trim($userMessage);
                $newState['stage'] = self::STAGE_SYMPTOM_INQUIRY;
                break;
                
            case self::STAGE_SYMPTOM_INQUIRY:
                // Add symptoms
                $newState['symptoms'][] = $userMessage;
                $newState['stage'] = self::STAGE_SYMPTOM_CLARIFICATION;
                break;
                
            case self::STAGE_SYMPTOM_CLARIFICATION:
                // Check if we have enough information for diagnosis
                $newState['symptoms'][] = $userMessage;
                if (count($newState['symptoms']) >= 2) {
                    $newState['stage'] = self::STAGE_DIAGNOSIS;
                }
                break;
                
            case self::STAGE_DIAGNOSIS:
                $newState['stage'] = self::STAGE_DOCTOR_CONFIRMATION;
                break;
                
            case self::STAGE_DOCTOR_CONFIRMATION:
                // Check if user wants to see a doctor
                $wantsDoctor = preg_match('/yes|yeah|ok|sure|i need|i want|book|appointment|ehen|okay/i', $userMessage);
                if ($wantsDoctor) {
                    $newState['stage'] = self::STAGE_FORM_MODAL;
                }
                break;
        }
        
        return $newState;
    }
    
    /**
     * Process conversation with stage management
     */
    public function processConversation($userMessage, $conversationState)
    {
        // Detect language from user message and update conversation state
        $detectedLanguage = $this->detectLanguage($userMessage);
        $conversationState['language'] = $detectedLanguage;
        
        // Add user message to conversation history
        $conversationState['conversationHistory'][] = [
            'role' => 'user',
            'content' => $userMessage
        ];
        
        // Process based on current stage
        $response = $this->generateStageResponse($userMessage, $conversationState);
        
        // Add AI response to conversation history
        $conversationState['conversationHistory'][] = [
            'role' => 'assistant',
            'content' => $response
        ];
        
        // Update conversation state based on current stage and user input
        Log::info('About to call updateConversationState', [
            'currentStage' => $conversationState['stage'],
            'userMessage' => $userMessage
        ]);
        $newState = $this->updateConversationState($conversationState, $userMessage, $response);
        Log::info('After updateConversationState', [
            'oldStage' => $conversationState['stage'],
            'newStage' => $newState['stage']
        ]);
        
        return [
            'response' => $response,
            'newState' => $newState,
            'shouldShowModal' => $newState['stage'] === self::STAGE_FORM_MODAL
        ];
    }
    
    /**
     * Legacy function for backward compatibility
     */
    public function processMedicalQuery($userMessage)
    {
        $detectedLanguage = $this->detectLanguage($userMessage);
        $conversationState = $this->initializeConversationState($detectedLanguage);
        $result = $this->processConversation($userMessage, $conversationState);
        
        return [
            'language' => $detectedLanguage,
            'response' => $result['response']
        ];
    }
}