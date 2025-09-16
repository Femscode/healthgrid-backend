<?php

namespace App\Services;

use App\Models\ChatSession;
use App\Models\ChatMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

class ChatService
{
    private $conversationFlowManager;
    private $aiService;
    
    public function __construct(ConversationFlowManager $conversationFlowManager, AIService $aiService)
    {
        $this->conversationFlowManager = $conversationFlowManager;
        $this->aiService = $aiService;
    }
    
    /**
     * Create a new chat session
     */
    public function createSession($language = 'english')
    {
        try {
            // Create new session
            $session = ChatSession::create([
                'language' => $language,
                'status' => 'active',
                'conversation_state' => json_encode($this->aiService->initializeConversationState($language))
            ]);
            
            // Initialize conversation flow
            $flowResult = $this->conversationFlowManager->initializeFlow($session->id, $language);
            
            if (!$flowResult['success']) {
                throw new Exception('Failed to initialize conversation flow');
            }
            
            return [
                'success' => true,
                'sessionId' => $session->id,
                'language' => $language,
                'greeting' => $flowResult['greeting'],
                'status' => 'active'
            ];
            
        } catch (Exception $e) {
            Log::error('Error creating chat session', [
                'language' => $language,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to create chat session'
            ];
        }
    }
    
    /**
     * Send a message in a chat session
     */
    public function sendMessage($sessionId, $message, $sender = 'patient')
    {
        try {
            $session = ChatSession::find($sessionId);
            if (!$session) {
                throw new Exception('Session not found');
            }
            
            if ($session->status === 'completed') {
                throw new Exception('Session has been completed');
            }
            
            if ($sender === 'patient') {
                // Process user message through conversation flow
                $result = $this->conversationFlowManager->processMessage($sessionId, $message);
                
                if (!$result['success']) {
                    throw new Exception($result['error'] ?? 'Failed to process message');
                }
                
                return [
                    'success' => true,
                    'response' => $result['response'],
                    'messageId' => $result['messageId'],
                    'stage' => $result['stage'],
                    'shouldShowModal' => $result['shouldShowModal'] ?? false,
                    'isEmergency' => $result['isEmergency'] ?? false,
                    'urgencyLevel' => $result['urgencyLevel'] ?? null,
                    'shouldCallEmergency' => $result['shouldCallEmergency'] ?? false
                ];
            } else {
                // Direct AI message (for system messages)
                $aiMessage = ChatMessage::create([
                    'session_id' => $sessionId,
                    'content' => $message,
                    'sender' => 'ai',
                    'metadata' => json_encode([
                        'type' => 'system_message',
                        'timestamp' => now()
                    ])
                ]);
                
                return [
                    'success' => true,
                    'messageId' => $aiMessage->id,
                    'message' => $message
                ];
            }
            
        } catch (Exception $e) {
            Log::error('Error sending message', [
                'sessionId' => $sessionId,
                'message' => $message,
                'sender' => $sender,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get messages for a chat session
     */
    public function getMessages($sessionId, $limit = 50, $offset = 0)
    {
        try {
            $session = ChatSession::find($sessionId);
            if (!$session) {
                throw new Exception('Session not found');
            }
            
            $messages = ChatMessage::where('session_id', $sessionId)
                ->orderBy('created_at', 'asc')
                ->skip($offset)
                ->take($limit)
                ->get()
                ->map(function ($message) {
                    return [
                        'id' => $message->id,
                        'content' => $message->content,
                        'sender' => $message->sender,
                        'timestamp' => $message->created_at->toISOString(),
                        'metadata' => json_decode($message->metadata, true)
                    ];
                });
            
            return [
                'success' => true,
                'messages' => $messages,
                'sessionId' => $sessionId,
                'total' => ChatMessage::where('session_id', $sessionId)->count()
            ];
            
        } catch (Exception $e) {
            Log::error('Error getting messages', [
                'sessionId' => $sessionId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to get messages'
            ];
        }
    }
    
    /**
     * Get recent messages across all sessions
     */
    public function getRecentMessages($limit = 20)
    {
        try {
            $messages = ChatMessage::with('session')
                ->orderBy('created_at', 'desc')
                ->take($limit)
                ->get()
                ->map(function ($message) {
                    return [
                        'id' => $message->id,
                        'sessionId' => $message->session_id,
                        'content' => $message->content,
                        'sender' => $message->sender,
                        'timestamp' => $message->created_at->toISOString(),
                        'language' => $message->session->language ?? 'english',
                        'sessionStatus' => $message->session->status ?? 'unknown',
                        'metadata' => json_decode($message->metadata, true)
                    ];
                });
            
            return [
                'success' => true,
                'messages' => $messages,
                'total' => $messages->count()
            ];
            
        } catch (Exception $e) {
            Log::error('Error getting recent messages', [
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to get recent messages'
            ];
        }
    }
    
    /**
     * Get session information
     */
    public function getSession($sessionId)
    {
        try {
            $session = ChatSession::with('messages')->find($sessionId);
            if (!$session) {
                throw new Exception('Session not found');
            }
            
            $conversationState = json_decode($session->conversation_state, true) ?? [];
            
            return [
                'success' => true,
                'session' => [
                    'id' => $session->id,
                    'language' => $session->language,
                    'status' => $session->status,
                    'createdAt' => $session->created_at->toISOString(),
                    'updatedAt' => $session->updated_at->toISOString(),
                    'messageCount' => $session->messages->count(),
                    'conversationState' => $conversationState
                ]
            ];
            
        } catch (Exception $e) {
            Log::error('Error getting session', [
                'sessionId' => $sessionId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to get session'
            ];
        }
    }
    
    /**
     * Get all active sessions
     */
    public function getActiveSessions($limit = 50)
    {
        try {
            $sessions = ChatSession::where('status', 'active')
                ->orWhere('status', 'awaiting_booking')
                ->orderBy('updated_at', 'desc')
                ->take($limit)
                ->get()
                ->map(function ($session) {
                    $conversationState = json_decode($session->conversation_state, true) ?? [];
                    
                    return [
                        'id' => $session->id,
                        'language' => $session->language,
                        'status' => $session->status,
                        'createdAt' => $session->created_at->toISOString(),
                        'updatedAt' => $session->updated_at->toISOString(),
                        'patientName' => $conversationState['patientName'] ?? null,
                        'currentStage' => $conversationState['stage'] ?? null,
                        'isEmergency' => $conversationState['isEmergency'] ?? false
                    ];
                });
            
            return [
                'success' => true,
                'sessions' => $sessions,
                'total' => $sessions->count()
            ];
            
        } catch (Exception $e) {
            Log::error('Error getting active sessions', [
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to get active sessions'
            ];
        }
    }
    
    /**
     * Update session status
     */
    public function updateSessionStatus($sessionId, $status)
    {
        try {
            $session = ChatSession::find($sessionId);
            if (!$session) {
                throw new Exception('Session not found');
            }
            
            $validStatuses = ['active', 'awaiting_booking', 'completed', 'emergency', 'inactive'];
            if (!in_array($status, $validStatuses)) {
                throw new Exception('Invalid status');
            }
            
            $session->update(['status' => $status]);
            
            return [
                'success' => true,
                'sessionId' => $sessionId,
                'status' => $status
            ];
            
        } catch (Exception $e) {
            Log::error('Error updating session status', [
                'sessionId' => $sessionId,
                'status' => $status,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Complete a session with appointment data
     */
    public function completeSession($sessionId, $appointmentData = null)
    {
        try {
            $result = $this->conversationFlowManager->completeFlow($sessionId, $appointmentData);
            
            if (!$result['success']) {
                throw new Exception($result['error']);
            }
            
            return [
                'success' => true,
                'sessionId' => $sessionId,
                'message' => 'Session completed successfully'
            ];
            
        } catch (Exception $e) {
            Log::error('Error completing session', [
                'sessionId' => $sessionId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get conversation summary
     */
    public function getConversationSummary($sessionId)
    {
        try {
            return $this->conversationFlowManager->getConversationSummary($sessionId);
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
     * Search messages by content
     */
    public function searchMessages($query, $sessionId = null, $limit = 20)
    {
        try {
            $messagesQuery = ChatMessage::where('content', 'LIKE', '%' . $query . '%');
            
            if ($sessionId) {
                $messagesQuery->where('session_id', $sessionId);
            }
            
            $messages = $messagesQuery
                ->with('session')
                ->orderBy('created_at', 'desc')
                ->take($limit)
                ->get()
                ->map(function ($message) {
                    return [
                        'id' => $message->id,
                        'sessionId' => $message->session_id,
                        'content' => $message->content,
                        'sender' => $message->sender,
                        'timestamp' => $message->created_at->toISOString(),
                        'language' => $message->session->language ?? 'english',
                        'metadata' => json_decode($message->metadata, true)
                    ];
                });
            
            return [
                'success' => true,
                'messages' => $messages,
                'query' => $query,
                'total' => $messages->count()
            ];
            
        } catch (Exception $e) {
            Log::error('Error searching messages', [
                'query' => $query,
                'sessionId' => $sessionId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to search messages'
            ];
        }
    }
    
    /**
     * Get session statistics
     */
    public function getSessionStatistics()
    {
        try {
            $totalSessions = ChatSession::count();
            $activeSessions = ChatSession::where('status', 'active')->count();
            $completedSessions = ChatSession::where('status', 'completed')->count();
            $emergencySessions = ChatSession::where('status', 'emergency')->count();
            
            $languageStats = ChatSession::selectRaw('language, COUNT(*) as count')
                ->groupBy('language')
                ->get()
                ->pluck('count', 'language')
                ->toArray();
            
            $totalMessages = ChatMessage::count();
            $userMessages = ChatMessage::where('sender', 'user')->count();
            $aiMessages = ChatMessage::where('sender', 'ai')->count();
            
            return [
                'success' => true,
                'statistics' => [
                    'sessions' => [
                        'total' => $totalSessions,
                        'active' => $activeSessions,
                        'completed' => $completedSessions,
                        'emergency' => $emergencySessions
                    ],
                    'languages' => $languageStats,
                    'messages' => [
                        'total' => $totalMessages,
                        'user' => $userMessages,
                        'ai' => $aiMessages
                    ]
                ]
            ];
            
        } catch (Exception $e) {
            Log::error('Error getting session statistics', [
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to get session statistics'
            ];
        }
    }
}