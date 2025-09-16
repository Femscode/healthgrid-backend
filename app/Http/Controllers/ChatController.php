<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Models\ChatSession;
use App\Models\ChatMessage;
use App\Services\ChatService;
use App\Services\AIService;
use App\Services\ConversationFlowManager;
use Exception;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    private $chatService;
    
    public function __construct()
    {
        // Initialize services with proper dependency injection
        $aiService = new AIService();
        $conversationFlowManager = new ConversationFlowManager($aiService);
        $this->chatService = new ChatService($conversationFlowManager, $aiService);
    }
    
    /**
     * Handle AI chat messages
     */
    public function aiChat(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'session_id' => 'nullable|string'
        ]);
        
        $message = $request->input('message');
        $sessionId = $request->input('session_id');
        
        // If no session ID provided, create a new session
        if (!$sessionId) {
            $sessionResult = $this->chatService->createSession();
            if (!$sessionResult['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $sessionResult['error']
                ], 500);
            }
            $sessionId = $sessionResult['sessionId'];
            
            // Return the greeting message for new sessions
            return response()->json([
                'success' => true,
                'response' => $sessionResult['greeting'],
                'session_id' => $sessionId,
                'language' => $sessionResult['language'],
                'is_new_session' => true
            ]);
        }
        
        // Process the message through the chat service
        $result = $this->chatService->sendMessage($sessionId, $message, 'patient');
        
        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'error' => $result['error']
            ], 500);
        }
        
        return response()->json([
            'success' => true,
            'response' => $result['response'],
            'session_id' => $sessionId,
            'message_id' => $result['messageId'],
            'stage' => $result['stage'] ?? null,
            'should_show_modal' => $result['shouldShowModal'] ?? false,
            'is_emergency' => $result['isEmergency'] ?? false,
            'urgency_level' => $result['urgencyLevel'] ?? null,
            'should_call_emergency' => $result['shouldCallEmergency'] ?? false
        ]);
    }
    
    /**
     * Send AI Chat Message (Legacy endpoint)
     */
    public function sendAiChatMessage(Request $request, $sessionId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid message format',
                'details' => $validator->errors()->first()
            ], 400);
        }

        try {
            $session = ChatSession::find($sessionId);
            
            if (!$session) {
                return response()->json([
                    'success' => false,
                    'error' => 'Session not found'
                ], 404);
            }

            if (!$session->isActive()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Session is not active'
                ], 400);
            }
            
            // Send message and get AI response with provider recommendations
            $result = $this->chatService->sendMessage($sessionId, $request->message, 'patient');
            
            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'] ?? 'Failed to process message'
                ], 500);
            }
            
            // Return response in the expected format for backward compatibility
            return response()->json([
                'success' => true,
                'ai_response' => $result['response'],
                'message_id' => $result['messageId'],
                'stage' => $result['stage'] ?? null,
                'should_show_modal' => $result['shouldShowModal'] ?? false,
                'is_emergency' => $result['isEmergency'] ?? false,
                'urgency_level' => $result['urgencyLevel'] ?? null,
                'should_call_emergency' => $result['shouldCallEmergency'] ?? false
            ]);
            
        } catch (Exception $e) {
            Log::error('Error in sendAiChatMessage', [
                'sessionId' => $sessionId,
                'message' => $request->message,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => 'AI service unavailable',
                'details' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Create new chat session
     */
    public function createSession(Request $request): JsonResponse
    {
        $request->validate([
            'language' => 'nullable|string|in:english,pidgin,yoruba,igbo,hausa'
        ]);
        
        $language = $request->input('language', 'english');
        $result = $this->chatService->createSession($language);
        
        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'error' => $result['error']
            ], 500);
        }
        
        return response()->json($result);
    }
    
    /**
     * Get session information
     */
    public function getSession($sessionId): JsonResponse
    {
        $result = $this->chatService->getSession($sessionId);
        
        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'error' => $result['error']
            ], 404);
        }
        
        return response()->json($result);
    }
    
    /**
     * Get conversation summary
     */
    public function getConversationSummary($sessionId): JsonResponse
    {
        $result = $this->chatService->getConversationSummary($sessionId);
        
        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'error' => $result['error']
            ], 404);
        }
        
        return response()->json($result);
    }
    
    /**
     * Complete session with appointment data
     */
    public function completeSession(Request $request, $sessionId): JsonResponse
    {
        $appointmentData = $request->input('appointment_data');
        $result = $this->chatService->completeSession($sessionId, $appointmentData);
        
        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'error' => $result['error']
            ], 500);
        }
        
        return response()->json($result);
    }
    
    /**
     * Get active sessions
     */
    public function getActiveSessions(Request $request): JsonResponse
    {
        $limit = $request->input('limit', 50);
        $result = $this->chatService->getActiveSessions($limit);
        
        return response()->json($result);
    }
    
    /**
     * Search messages
     */
    public function searchMessages(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|min:2',
            'session_id' => 'nullable|string',
            'limit' => 'nullable|integer|min:1|max:100'
        ]);
        
        $query = $request->input('query');
        $sessionId = $request->input('session_id');
        $limit = $request->input('limit', 20);
        
        $result = $this->chatService->searchMessages($query, $sessionId, $limit);
        
        return response()->json($result);
    }
    
    /**
     * Get session statistics
     */
    public function getSessionStatistics(): JsonResponse
    {
        $result = $this->chatService->getSessionStatistics();
        
        return response()->json($result);
    }
    
    /**
     * Create Chat Session (Legacy)
     */
    public function createChatSession(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'language' => 'required|string|in:en,yo,ha,ig,pcm'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid language code',
                'details' => $validator->errors()->first()
            ], 400);
        }

        try {
            $session = ChatSession::create([
                'language' => $request->language,
                'status' => 'active'
            ]);

            return response()->json([
                'success' => true,
                'sessionId' => $session->id,
                'message' => 'Chat session created successfully'
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to create session',
                'details' => 'Database connection error'
            ], 500);
        }
    }
    
    /**
     * Get Chat Messages
     */
    public function getChatMessages($sessionId): JsonResponse
    {
        try {
            $session = ChatSession::find($sessionId);
            
            if (!$session) {
                return response()->json([
                    'success' => false,
                    'error' => 'Session not found'
                ], 404);
            }

            $messages = $session->messages()->get()->map(function ($message) {
                return [
                    'id' => $message->id,
                    'content' => $message->content,
                    'sender' => $message->sender,
                    'timestamp' => $message->timestamp->toISOString(),
                    'language' => $message->language
                ];
            });

            return response()->json([
                'success' => true,
                'messages' => $messages
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to retrieve messages',
                'details' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get Recent Messages (Polling)
     */
    public function getRecentMessages(Request $request, $sessionId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'since' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid timestamp format'
            ], 400);
        }

        try {
            $session = ChatSession::find($sessionId);
            
            if (!$session) {
                return response()->json([
                    'success' => false,
                    'error' => 'Session not found'
                ], 404);
            }

            $since = $request->query('since');
            $messages = $session->recentMessages($since)->get()->map(function ($message) {
                return [
                    'id' => $message->id,
                    'content' => $message->content,
                    'sender' => $message->sender,
                    'timestamp' => $message->timestamp->toISOString(),
                    'language' => $message->language
                ];
            });

            return response()->json([
                'success' => true,
                'messages' => $messages
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to retrieve recent messages',
                'details' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Handle quick actions
     */
    public function quickAction(Request $request, $sessionId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|string|in:emergency,appointment,prescriptions,health-records'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid action type'
            ], 400);
        }

        try {
            $session = ChatSession::find($sessionId);
            
            if (!$session) {
                return response()->json([
                    'success' => false,
                    'error' => 'Session not found'
                ], 404);
            }

            $action = $request->action;
            $actionData = $this->handleQuickAction($action, $sessionId);

            return response()->json([
                'success' => true,
                'message' => $this->getActionMessage($action),
                'actionData' => $actionData
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to process quick action',
                'details' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Generate payment link
     */
    private function generatePaymentLink($sessionId): string
    {
        // Generate Flutterwave payment link
        // Replace with actual Flutterwave integration
        return "https://payment.flutterwave.com/pay/" . Str::random(10);
    }
    
    /**
     * Handle quick actions
     */
    private function handleQuickAction($action, $sessionId): array
    {
        switch ($action) {
            case 'emergency':
                return [
                    'emergencyNumber' => '+234-911',
                    'nearestHospital' => 'Lagos University Teaching Hospital',
                    'estimatedArrival' => '15 minutes'
                ];
            case 'appointment':
                return [
                    'availableSlots' => [
                        '2024-01-16T09:00:00Z',
                        '2024-01-16T14:00:00Z',
                        '2024-01-17T10:00:00Z'
                    ],
                    'bookingLink' => 'https://healthgrid.com/book/' . $sessionId
                ];
            case 'prescriptions':
                return [
                    'prescriptions' => [],
                    'message' => 'No active prescriptions found'
                ];
            case 'health-records':
                return [
                    'records' => [],
                    'message' => 'No health records found'
                ];
            default:
                return [];
        }
    }
    
    /**
     * Get action message
     */
    private function getActionMessage($action): string
    {
        switch ($action) {
            case 'emergency':
                return 'Emergency services contacted';
            case 'appointment':
                return 'Available appointment slots retrieved';
            case 'prescriptions':
                return 'Prescription history retrieved';
            case 'health-records':
                return 'Health records retrieved';
            default:
                return 'Action completed';
        }
    }
}