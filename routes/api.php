<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Models\ChatSession;
use App\Models\ChatMessage;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/
Route::get('testing', function() {
    return 'working fine';
});

// AI Chat endpoint with full conversation flow
Route::post('/ai-chat', [App\Http\Controllers\ChatController::class, 'aiChat']);

// Create new chat session
Route::post('/chat/session', [App\Http\Controllers\ChatController::class, 'createSession']);

// Get session information
Route::get('/chat/session/{sessionId}', [App\Http\Controllers\ChatController::class, 'getSession']);

// Get conversation summary
Route::get('/chat/session/{sessionId}/summary', [App\Http\Controllers\ChatController::class, 'getConversationSummary']);

// Complete session with appointment data
Route::post('/chat/session/{sessionId}/complete', [App\Http\Controllers\ChatController::class, 'completeSession']);

// Get active sessions
Route::get('/chat/sessions/active', [App\Http\Controllers\ChatController::class, 'getActiveSessions']);

// Search messages
Route::get('/chat/messages/search', [App\Http\Controllers\ChatController::class, 'searchMessages']);

// Get session statistics
Route::get('/chat/statistics', [App\Http\Controllers\ChatController::class, 'getSessionStatistics']);

// Provider matching and appointment booking endpoints

// Match providers based on symptoms and preferences
Route::post('/providers/match', function (Request $request) {
    try {
        $providerService = new \App\Services\ProviderMatchingService();
        
        $symptoms = $request->input('symptoms', []);
        $language = $request->input('language', 'english');
        $location = $request->input('location');
        $specialty = $request->input('specialty');
        
        $result = $providerService->matchProviders($symptoms, $language, $location, $specialty);
        
        return response()->json($result);
    } catch (Exception $e) {
        Log::error('Error matching providers', ['error' => $e->getMessage()]);
        return response()->json([
            'success' => false,
            'error' => 'Failed to match providers'
        ], 500);
    }
});

// Get provider details
Route::get('/providers/{providerId}', function ($providerId) {
    try {
        $providerService = new \App\Services\ProviderMatchingService();
        $result = $providerService->getProviderDetails($providerId);
        
        return response()->json($result);
    } catch (Exception $e) {
        Log::error('Error getting provider details', ['error' => $e->getMessage()]);
        return response()->json([
            'success' => false,
            'error' => 'Provider not found'
        ], 404);
    }
});

// Search providers
Route::get('/providers', function (Request $request) {
    try {
        $providerService = new \App\Services\ProviderMatchingService();
        
        $criteria = [
            'specialty' => $request->input('specialty'),
            'location' => $request->input('location'),
            'language' => $request->input('language'),
            'min_rating' => $request->input('min_rating'),
            'sort_by' => $request->input('sort_by', 'rating'),
            'sort_order' => $request->input('sort_order', 'desc'),
            'limit' => $request->input('limit', 10)
        ];
        
        $result = $providerService->searchProviders($criteria);
        
        return response()->json($result);
    } catch (Exception $e) {
        Log::error('Error searching providers', ['error' => $e->getMessage()]);
        return response()->json([
            'success' => false,
            'error' => 'Failed to search providers'
        ], 500);
    }
});

// Get available appointment slots
Route::get('/providers/{providerId}/slots', function ($providerId, Request $request) {
    try {
        $providerService = new \App\Services\ProviderMatchingService();
        $date = $request->input('date');
        
        $result = $providerService->getAvailableSlots($providerId, $date);
        
        return response()->json($result);
    } catch (Exception $e) {
        Log::error('Error getting available slots', ['error' => $e->getMessage()]);
        return response()->json([
            'success' => false,
            'error' => 'Failed to get available slots'
        ], 500);
    }
});

// Book appointment
Route::post('/appointments', function (Request $request) {
    try {
        $providerService = new \App\Services\ProviderMatchingService();
        
        $appointmentData = [
            'provider_id' => $request->input('provider_id'),
            'patient_name' => $request->input('patient_name'),
            'patient_phone' => $request->input('patient_phone'),
            'patient_email' => $request->input('patient_email'),
            'appointment_datetime' => $request->input('appointment_datetime'),
            'symptoms' => $request->input('symptoms'),
            'consultation_type' => $request->input('consultation_type', 'in_person')
        ];
        
        $result = $providerService->bookAppointment($appointmentData);
        
        if ($result['success']) {
            return response()->json($result, 201);
        } else {
            return response()->json($result, 400);
        }
    } catch (Exception $e) {
        Log::error('Error booking appointment', ['error' => $e->getMessage()]);
        return response()->json([
            'success' => false,
            'error' => 'Failed to book appointment'
        ], 500);
    }
});

// Get appointment details
Route::get('/appointments/{appointmentId}', function ($appointmentId) {
    try {
        $providerService = new \App\Services\ProviderMatchingService();
        $result = $providerService->getAppointment($appointmentId);
        
        return response()->json($result);
    } catch (Exception $e) {
        Log::error('Error getting appointment', ['error' => $e->getMessage()]);
        return response()->json([
            'success' => false,
            'error' => 'Appointment not found'
        ], 404);
    }
});

// Health Check Endpoint
Route::get('/health', function () {
    try {
        // Check database connection
        DB::connection()->getPdo();
        $dbStatus = 'connected';
    } catch (Exception $e) {
        $dbStatus = 'disconnected';
    }

    return response()->json([
        'status' => 'healthy',
        'timestamp' => now()->toISOString(),
        'services' => [
            'database' => $dbStatus,
            'ai_service' => 'operational' // This would be checked against actual AI service
        ]
    ]);
});

// Create Chat Session
Route::post('/chat/sessions', function (Request $request) {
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
});

// Get Chat Messages
Route::get('/chat/sessions/{sessionId}/messages', function ($sessionId) {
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
});

// Get Recent Messages (Polling)
Route::get('/chat/sessions/{sessionId}/messages/recent', function (Request $request, $sessionId) {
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
});

// Send AI Chat Message
Route::post('/chat/sessions/{sessionId}/ai-chat', [App\Http\Controllers\ChatController::class, 'sendAiChatMessage']);

// Quick Actions
Route::post('/chat/sessions/{sessionId}/quick-action', function (Request $request, $sessionId) {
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
        $actionData = handleQuickAction($action, $sessionId);

        return response()->json([
            'success' => true,
            'message' => getActionMessage($action),
            'actionData' => $actionData
        ]);
    } catch (Exception $e) {
        return response()->json([
            'success' => false,
            'error' => 'Failed to process quick action',
            'details' => $e->getMessage()
        ], 500);
    }
});

// Helper Functions
// This function has been replaced by the comprehensive AI service integration
// The AI functionality is now handled by:
// - AIService.php for AI responses
// - ConversationFlowManager.php for conversation flow
// - ChatService.php for session management
// - ProviderMatchingService.php for provider recommendations
// Please use the /api/chat/ai endpoint instead of this legacy function

function determineUrgencyLevel($message) {
    // Simple keyword-based urgency detection
    // Replace with more sophisticated AI-based analysis
    
    $emergencyKeywords = ['chest pain', 'heart attack', 'stroke', 'bleeding', 'unconscious', 'emergency'];
    $highKeywords = ['severe pain', 'difficulty breathing', 'high fever', 'vomiting blood'];
    $mediumKeywords = ['fever', 'headache', 'nausea', 'dizziness'];
    
    $messageLower = strtolower($message);
    
    foreach ($emergencyKeywords as $keyword) {
        if (strpos($messageLower, $keyword) !== false) {
            return 'emergency';
        }
    }
    
    foreach ($highKeywords as $keyword) {
        if (strpos($messageLower, $keyword) !== false) {
            return 'high';
        }
    }
    
    foreach ($mediumKeywords as $keyword) {
        if (strpos($messageLower, $keyword) !== false) {
            return 'medium';
        }
    }
    
    return 'low';
}

function generatePaymentLink($sessionId) {
    // Generate Flutterwave payment link
    // Replace with actual Flutterwave integration
    return "https://payment.flutterwave.com/pay/" . Str::random(10);
}

function handleQuickAction($action, $sessionId) {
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
                'message' => 'No health records available'
            ];
        default:
            return [];
    }
}

function getActionMessage($action) {
    $messages = [
        'emergency' => 'Emergency protocol initiated',
        'appointment' => 'Available appointment slots retrieved',
        'prescriptions' => 'Prescription history accessed',
        'health-records' => 'Health records accessed'
    ];
    
    return $messages[$action] ?? 'Action completed';
}