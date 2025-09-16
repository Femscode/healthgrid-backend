<?php

namespace App\Services;

use App\Models\ChatSession;
use App\Models\ChatMessage;
use Illuminate\Support\Facades\Log;
use Exception;

class ConversationFlowManager
{
    private $aiService;
    
    // Flow states
    const FLOW_INITIAL = 'initial';
    const FLOW_GREETING = 'greeting';
    const FLOW_NAME_COLLECTION = 'name_collection';
    const FLOW_PHONE_COLLECTION = 'phone_collection';
    const FLOW_SYMPTOM_INQUIRY = 'symptom_inquiry';
    const FLOW_SYMPTOM_CLARIFICATION = 'symptom_clarification';
    const FLOW_DIAGNOSIS = 'diagnosis';
    const FLOW_DOCTOR_CONFIRMATION = 'doctor_confirmation';
    const FLOW_APPOINTMENT_BOOKING = 'appointment_booking';
    const FLOW_COMPLETED = 'completed';
    
    // Emergency keywords for triage
    private $emergencyKeywords = [
        'english' => [
            'chest pain', 'heart attack', 'stroke', 'bleeding', 'unconscious', 
            'difficulty breathing', 'severe pain', 'emergency', 'urgent', 'dying',
            'suicide', 'overdose', 'accident', 'trauma', 'broken bone'
        ],
        'pidgin' => [
            'chest dey pain me', 'heart attack', 'stroke', 'blood dey comot', 
            'person no dey conscious', 'i no fit breathe', 'serious pain', 
            'emergency', 'urgent', 'person dey die', 'suicide', 'overdose'
        ],
        'yoruba' => [
            'okan mi n dun mi', 'heart attack', 'stroke', 'eje n jade', 
            'ko si consciousness', 'mi o le mi', 'irora nla', 'emergency', 
            'urgent', 'iku', 'suicide', 'overdose'
        ],
        'igbo' => [
            'obi m na-eme m ihe', 'heart attack', 'stroke', 'obara na-apu', 
            'onye ahuru anya', 'enweghim ike iku ume', 'nnukwu ihe mgbu', 
            'emergency', 'urgent', 'onwu', 'suicide', 'overdose'
        ],
        'hausa' => [
            'zuciya tana mini zafi', 'heart attack', 'stroke', 'jini yana fitowa', 
            'ba shi da hankali', 'ba zan iya numfashi ba', 'zafi mai tsanani', 
            'emergency', 'urgent', 'mutuwa', 'suicide', 'overdose'
        ]
    ];
    
    public function __construct(AIService $aiService)
    {
        $this->aiService = $aiService;
    }
    
    /**
     * Initialize a new conversation flow
     */
    public function initializeFlow($sessionId, $language = 'english')
    {
        try {
            $session = ChatSession::find($sessionId);
            if (!$session) {
                throw new Exception('Session not found');
            }
            
            // Initialize conversation state
            $conversationState = $this->aiService->initializeConversationState($language);
            
            // Update session with initial state
            $session->update([
                'language' => $language,
                'status' => 'active',
                'conversation_state' => json_encode($conversationState)
            ]);
            
            // Generate initial greeting
            $greeting = $this->generateInitialGreeting($language);
            
            // Save greeting message
            ChatMessage::create([
                'session_id' => $sessionId,
                'content' => $greeting,
                'sender' => 'ai',
                'metadata' => json_encode([
                    'stage' => AIService::STAGE_GREETING,
                    'language' => $language
                ])
            ]);
            
            return [
                'success' => true,
                'greeting' => $greeting,
                'sessionId' => $sessionId,
                'language' => $language
            ];
            
        } catch (Exception $e) {
            Log::error('Error initializing conversation flow', [
                'sessionId' => $sessionId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to initialize conversation'
            ];
        }
    }
    
    /**
     * Process user message through the conversation flow
     */
    public function processMessage($sessionId, $userMessage)
    {
        try {
            $session = ChatSession::find($sessionId);
            if (!$session) {
                throw new Exception('Session not found');
            }
            
            // Get current conversation state
            $conversationState = json_decode($session->conversation_state, true) ?? 
                                $this->aiService->initializeConversationState();
            
            // Check for emergency keywords first
            $emergencyCheck = $this->checkForEmergency($userMessage, $conversationState['language']);
            if ($emergencyCheck['isEmergency']) {
                return $this->handleEmergency($sessionId, $userMessage, $emergencyCheck);
            }
            
            // Save user message
            ChatMessage::create([
                'session_id' => $sessionId,
                'content' => $userMessage,
                'sender' => 'patient',
                'metadata' => json_encode([
                    'stage' => $conversationState['stage'],
                    'language' => $conversationState['language']
                ])
            ]);
            
            // Process conversation with AI service
            $result = $this->aiService->processConversation($userMessage, $conversationState);
            
            // Save AI response
            $aiMessage = ChatMessage::create([
                'session_id' => $sessionId,
                'content' => $result['response'],
                'sender' => 'ai',
                'metadata' => json_encode([
                    'stage' => $result['newState']['stage'],
                    'language' => $result['newState']['language'],
                    'shouldShowModal' => $result['shouldShowModal'] ?? false
                ])
            ]);
            
            // Update session with new state
            $session->update([
                'conversation_state' => json_encode($result['newState']),
                'language' => $result['newState']['language'],
                'status' => $result['shouldShowModal'] ? 'awaiting_booking' : 'active'
            ]);
            
            return [
                'success' => true,
                'response' => $result['response'],
                'messageId' => $aiMessage->id,
                'stage' => $result['newState']['stage'],
                'shouldShowModal' => $result['shouldShowModal'] ?? false,
                'conversationState' => $result['newState']
            ];
            
        } catch (Exception $e) {
            Log::error('Error processing message in conversation flow', [
                'sessionId' => $sessionId,
                'message' => $userMessage,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to process message'
            ];
        }
    }
    
    /**
     * Check if user message contains emergency keywords
     */
    private function checkForEmergency($message, $language = 'english')
    {
        $lowerMessage = strtolower($message);
        $keywords = $this->emergencyKeywords[$language] ?? $this->emergencyKeywords['english'];
        
        foreach ($keywords as $keyword) {
            if (strpos($lowerMessage, strtolower($keyword)) !== false) {
                return [
                    'isEmergency' => true,
                    'keyword' => $keyword,
                    'urgencyLevel' => $this->getUrgencyLevel($keyword)
                ];
            }
        }
        
        return ['isEmergency' => false];
    }
    
    /**
     * Get urgency level for emergency keyword
     */
    private function getUrgencyLevel($keyword)
    {
        $criticalKeywords = ['heart attack', 'stroke', 'unconscious', 'dying', 'suicide', 'overdose'];
        $highKeywords = ['chest pain', 'difficulty breathing', 'severe pain', 'bleeding'];
        
        if (in_array(strtolower($keyword), $criticalKeywords)) {
            return 'critical';
        } elseif (in_array(strtolower($keyword), $highKeywords)) {
            return 'high';
        }
        
        return 'medium';
    }
    
    /**
     * Handle emergency situations
     */
    private function handleEmergency($sessionId, $userMessage, $emergencyCheck)
    {
        try {
            $session = ChatSession::find($sessionId);
            $conversationState = json_decode($session->conversation_state, true);
            $language = $conversationState['language'] ?? 'english';
            
            // Generate emergency response based on language and urgency
            $emergencyResponse = $this->generateEmergencyResponse($language, $emergencyCheck['urgencyLevel']);
            
            // Save user message
            ChatMessage::create([
                'session_id' => $sessionId,
                'content' => $userMessage,
                'sender' => 'patient',
                'metadata' => json_encode([
                    'isEmergency' => true,
                    'urgencyLevel' => $emergencyCheck['urgencyLevel'],
                    'keyword' => $emergencyCheck['keyword']
                ])
            ]);
            
            // Save emergency response
            $aiMessage = ChatMessage::create([
                'session_id' => $sessionId,
                'content' => $emergencyResponse,
                'sender' => 'ai',
                'metadata' => json_encode([
                    'isEmergencyResponse' => true,
                    'urgencyLevel' => $emergencyCheck['urgencyLevel']
                ])
            ]);
            
            // Update session status
            $session->update([
                'status' => 'emergency',
                'conversation_state' => json_encode(array_merge($conversationState, [
                    'isEmergency' => true,
                    'urgencyLevel' => $emergencyCheck['urgencyLevel']
                ]))
            ]);
            
            return [
                'success' => true,
                'response' => $emergencyResponse,
                'messageId' => $aiMessage->id,
                'isEmergency' => true,
                'urgencyLevel' => $emergencyCheck['urgencyLevel'],
                'shouldCallEmergency' => $emergencyCheck['urgencyLevel'] === 'critical'
            ];
            
        } catch (Exception $e) {
            Log::error('Error handling emergency', [
                'sessionId' => $sessionId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to handle emergency'
            ];
        }
    }
    
    /**
     * Generate emergency response based on language and urgency
     */
    private function generateEmergencyResponse($language, $urgencyLevel)
    {
        $responses = [
            'critical' => [
                'english' => 'This sounds like a medical emergency! Please call 911 or go to the nearest emergency room immediately. Do not wait for an appointment.',
                'pidgin' => 'This one na serious emergency! Abeg call 911 or go nearest hospital emergency room now now. No wait for appointment.',
                'yoruba' => 'Eyi dabi emergency to buruju! Jowo pe 911 tabi lo si hospital emergency room to sunmo yin lese kan. Ma duro fun appointment.',
                'igbo' => 'Nke a di ka emergency di egwu! Biko kpoo 911 ma obu gaa n\'ulo ogwu emergency room kacha nso. Echerola appointment.',
                'hausa' => 'Wannan kamar gaggawa ce mai tsanani! Don Allah kira 911 ko je asibitin gaggawa mafi kusa. Kada ka jira appointment.'
            ],
            'high' => [
                'english' => 'Your symptoms sound serious. I recommend seeking immediate medical attention at an urgent care center or emergency room.',
                'pidgin' => 'Your symptoms serious o. I recommend make you go urgent care center or emergency room sharp sharp.',
                'yoruba' => 'Awon ami aisan yin dabi eyi to buruju. Mo gba niyanju pe ki e lo si urgent care center tabi emergency room.',
                'igbo' => 'Ihe mgbaama gi di ka ihe di egwu. Ana m akwado ka i gaa urgent care center ma obu emergency room.',
                'hausa' => 'Alamun cutarku sun yi kamar mai tsanani. Ina ba da shawarar ku je urgent care center ko emergency room.'
            ],
            'medium' => [
                'english' => 'I understand you\'re concerned about your symptoms. While this may need medical attention, you can book an appointment with a doctor.',
                'pidgin' => 'I understand say you dey worry about your symptoms. Even though e fit need medical attention, you fit book appointment with doctor.',
                'yoruba' => 'Mo ye mi pe e n saniyan nipa awon ami aisan yin. Botileje pe o le nilo itoju dokita, e le book appointment pelu dokita.',
                'igbo' => 'Aghotalara m na i na-echegbu onwe gi maka ihe mgbaama gi. N\'agbanyeghi na o nwere ike ichoro nlekota ahuru ike, i nwere ike book appointment na dokita.',
                'hausa' => 'Na fahimci cewa kuna damuwa game da alamun cutarku. Ko da yake wannan na iya bukatar kulawar likita, za ku iya book appointment da likita.'
            ]
        ];
        
        return $responses[$urgencyLevel][$language] ?? $responses[$urgencyLevel]['english'];
    }
    
    /**
     * Generate initial greeting based on language
     */
    private function generateInitialGreeting($language)
    {
        $greetings = [
            'english' => 'Hello! Welcome to HealthGrid. I\'m your medical assistant. How can I help you today?',
            'pidgin' => 'Hello! Welcome to HealthGrid. I be your medical assistant. How I fit help you today?',
            'yoruba' => 'Bawo! Kaabo si HealthGrid. Emi ni medical assistant yin. Bawo ni mo se le ran yin lowo loni?',
            'igbo' => 'Ndewo! Nno na HealthGrid. Abu m medical assistant gi. Kedu ka m ga-esi nyere gi aka taa?',
            'hausa' => 'Sannu! Maraba zuwa HealthGrid. Ni ne medical assistant ku. Yaya zan iya taimaka muku yau?'
        ];
        
        return $greetings[$language] ?? $greetings['english'];
    }
    
    /**
     * Get conversation summary for a session
     */
    public function getConversationSummary($sessionId)
    {
        try {
            $session = ChatSession::with('messages')->find($sessionId);
            if (!$session) {
                throw new Exception('Session not found');
            }
            
            $conversationState = json_decode($session->conversation_state, true) ?? [];
            
            return [
                'success' => true,
                'sessionId' => $sessionId,
                'language' => $session->language,
                'status' => $session->status,
                'patientName' => $conversationState['patientName'] ?? null,
                'phoneNumber' => $conversationState['phoneNumber'] ?? null,
                'symptoms' => $conversationState['symptoms'] ?? [],
                'currentStage' => $conversationState['stage'] ?? null,
                'messageCount' => $session->messages->count(),
                'isEmergency' => $conversationState['isEmergency'] ?? false,
                'urgencyLevel' => $conversationState['urgencyLevel'] ?? null
            ];
            
        } catch (Exception $e) {
            Log::error('Error getting conversation summary', [
                'sessionId' => $sessionId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to get conversation summary'
            ];
        }
    }
    
    /**
     * Complete conversation flow
     */
    public function completeFlow($sessionId, $appointmentData = null)
    {
        try {
            $session = ChatSession::find($sessionId);
            if (!$session) {
                throw new Exception('Session not found');
            }
            
            $conversationState = json_decode($session->conversation_state, true) ?? [];
            
            // Update conversation state
            $conversationState['stage'] = self::FLOW_COMPLETED;
            $conversationState['appointmentData'] = $appointmentData;
            
            // Update session
            $session->update([
                'status' => 'completed',
                'conversation_state' => json_encode($conversationState)
            ]);
            
            return [
                'success' => true,
                'message' => 'Conversation completed successfully'
            ];
            
        } catch (Exception $e) {
            Log::error('Error completing conversation flow', [
                'sessionId' => $sessionId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to complete conversation'
            ];
        }
    }
}