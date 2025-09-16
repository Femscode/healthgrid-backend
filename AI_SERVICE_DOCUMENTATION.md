# HealthGrid AI Service Integration Documentation

## Overview

The HealthGrid AI Service is a comprehensive healthcare chatbot system that provides intelligent medical assistance, provider matching, and appointment booking capabilities. Built with Laravel and integrated with Groq AI, it supports multiple Nigerian languages and follows medical conversation flows.

## Architecture

### Core Components

1. **AIService** - Handles AI conversations and medical responses
2. **ConversationFlowManager** - Manages patient journey and conversation states
3. **ChatService** - Orchestrates chat sessions and message handling
4. **ProviderMatchingService** - Matches patients with healthcare providers

### Key Features

- 🤖 **AI-Powered Medical Conversations** - Intelligent responses using Groq API
- 🌍 **Multi-Language Support** - English, Yoruba, Hausa, Igbo, and Pidgin
- 🏥 **Provider Matching** - Smart doctor recommendations based on symptoms
- 📅 **Appointment Booking** - Seamless appointment scheduling
- 🚨 **Emergency Detection** - Automatic identification of urgent medical situations
- 📊 **Conversation Analytics** - Session tracking and statistics

## API Endpoints

### Chat Endpoints

#### Create Chat Session
```http
POST /api/chat/sessions
Content-Type: application/json

{
  "patient_name": "John Doe",
  "language": "english"
}
```

**Response:**
```json
{
  "success": true,
  "session": {
    "id": "session-uuid",
    "patient_name": "John Doe",
    "language": "english",
    "status": "active",
    "created_at": "2024-01-01T00:00:00Z"
  }
}
```

#### Send AI Chat Message
```http
POST /api/chat/ai
Content-Type: application/json

{
  "session_id": "session-uuid",
  "message": "I have a headache and fever",
  "language": "english"
}
```

**Response:**
```json
{
  "success": true,
  "ai_response": "I understand you're experiencing headache and fever...",
  "conversation_stage": "symptom_gathering",
  "providers": [
    {
      "id": "dr-001",
      "name": "Dr. Adebayo Ogundimu",
      "specialty": "general_practice",
      "rating": 4.8
    }
  ],
  "emergency_detected": false
}
```

#### Get Chat Messages
```http
GET /api/chat/sessions/{sessionId}/messages?limit=20&offset=0
```

#### Get Conversation Summary
```http
GET /api/chat/sessions/{sessionId}/summary
```

### Provider Endpoints

#### Match Providers
```http
POST /api/providers/match
Content-Type: application/json

{
  "symptoms": ["headache", "fever", "body aches"],
  "language": "english",
  "location": "Lagos",
  "specialty": "general_practice"
}
```

**Response:**
```json
{
  "success": true,
  "providers": [
    {
      "id": "dr-001",
      "name": "Dr. Adebayo Ogundimu",
      "specialty": "general_practice",
      "languages": ["english", "yoruba"],
      "location": "Lagos",
      "rating": 4.8,
      "experience_years": 15,
      "consultation_fee": 5000,
      "hospital": "Lagos University Teaching Hospital"
    }
  ],
  "recommendedSpecialty": "general_practice"
}
```

#### Search Providers
```http
GET /api/providers?specialty=cardiology&location=Lagos&language=english&min_rating=4.5&limit=10
```

#### Get Provider Details
```http
GET /api/providers/{providerId}
```

#### Get Available Slots
```http
GET /api/providers/{providerId}/slots?date=2024-01-15
```

**Response:**
```json
{
  "success": true,
  "providerId": "dr-001",
  "providerName": "Dr. Adebayo Ogundimu",
  "date": "2024-01-15",
  "slots": [
    {
      "time": "09:00",
      "datetime": "2024-01-15T09:00:00Z",
      "available": true
    },
    {
      "time": "09:30",
      "datetime": "2024-01-15T09:30:00Z",
      "available": false
    }
  ]
}
```

### Appointment Endpoints

#### Book Appointment
```http
POST /api/appointments
Content-Type: application/json

{
  "provider_id": "dr-001",
  "patient_name": "John Doe",
  "patient_phone": "+234-801-234-5678",
  "patient_email": "john@example.com",
  "appointment_datetime": "2024-01-15T09:00:00Z",
  "symptoms": "headache, fever, body aches",
  "consultation_type": "in_person"
}
```

**Response:**
```json
{
  "success": true,
  "appointment": {
    "id": "APT-ABC123",
    "provider_name": "Dr. Adebayo Ogundimu",
    "patient_name": "John Doe",
    "appointment_datetime": "2024-01-15T09:00:00Z",
    "consultation_fee": 5000,
    "status": "confirmed",
    "hospital": "Lagos University Teaching Hospital"
  },
  "message": "Appointment booked successfully"
}
```

#### Get Appointment Details
```http
GET /api/appointments/{appointmentId}
```

## Configuration

### Environment Variables

Add these to your `.env` file:

```env
# Groq AI Configuration
GROQ_API_KEY=your_groq_api_key_here
GROQ_MODEL=mixtral-8x7b-32768

# AI Service Settings
AI_SERVICE_ENABLED=true
AI_SERVICE_DEBUG=false
AI_SERVICE_TIMEOUT=30

# Emergency Detection
EMERGENCY_DETECTION_ENABLED=true
EMERGENCY_PHONE_NUMBER=+234-911

# Rate Limiting
AI_RATE_LIMIT_PER_MINUTE=10
AI_RATE_LIMIT_PER_HOUR=100
```

### AI Service Configuration

The AI service configuration is located in `config/aiservice.php`:

```php
return [
    'groq' => [
        'api_key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL', 'mixtral-8x7b-32768'),
        'max_tokens' => 1000,
        'temperature' => 0.7,
    ],
    
    'supported_languages' => [
        'english' => 'English',
        'yoruba' => 'Yorùbá',
        'hausa' => 'Hausa',
        'igbo' => 'Igbo',
        'pidgin' => 'Nigerian Pidgin'
    ],
    
    'conversation_flow' => [
        'max_messages_per_session' => 50,
        'session_timeout_minutes' => 30,
        'auto_provider_recommendation' => true,
    ],
    
    'emergency_detection' => [
        'enabled' => true,
        'keywords' => [
            'emergency', 'urgent', 'chest pain', 'difficulty breathing',
            'severe bleeding', 'unconscious', 'heart attack', 'stroke'
        ],
        'emergency_contact' => '+234-911'
    ]
];
```

## Conversation Flow

The AI service follows a structured conversation flow:

### 1. Greeting Stage
- Welcome message
- Language detection/confirmation
- Initial symptom inquiry

### 2. Symptom Gathering
- Detailed symptom collection
- Severity assessment
- Duration and context questions

### 3. Assessment
- Symptom analysis
- Risk evaluation
- Emergency detection

### 4. Recommendation
- Provider matching
- Treatment suggestions
- Appointment booking options

### 5. Booking
- Provider selection
- Appointment scheduling
- Confirmation and follow-up

## Language Support

The system supports multiple Nigerian languages with automatic detection:

- **English** - Primary language for medical terminology
- **Yoruba** - Native language support for Southwest Nigeria
- **Hausa** - Native language support for Northern Nigeria
- **Igbo** - Native language support for Southeast Nigeria
- **Pidgin** - Widely understood across Nigeria

### Language Detection

The AI service automatically detects the patient's preferred language based on:
1. Explicit language selection
2. Message content analysis
3. Previous conversation history
4. Default fallback to English

## Provider Matching Algorithm

The provider matching system uses multiple criteria:

### Matching Factors
1. **Symptom-based specialty recommendation**
2. **Language compatibility**
3. **Geographic location**
4. **Provider rating and experience**
5. **Availability and scheduling**

### Specialty Mapping
```php
'symptom_categories' => [
    'general' => [
        'keywords' => ['headache', 'fever', 'cold', 'cough'],
        'specialty_recommendation' => 'general_practice'
    ],
    'cardiac' => [
        'keywords' => ['chest pain', 'heart', 'palpitations'],
        'specialty_recommendation' => 'cardiology'
    ],
    'pediatric' => [
        'keywords' => ['child', 'baby', 'infant', 'vaccination'],
        'specialty_recommendation' => 'pediatrics'
    ]
]
```

## Emergency Detection

The system includes automatic emergency detection:

### Emergency Keywords
- Chest pain
- Difficulty breathing
- Severe bleeding
- Loss of consciousness
- Heart attack symptoms
- Stroke symptoms

### Emergency Response
1. Immediate alert to patient
2. Emergency contact information
3. Nearest emergency facility
4. Priority provider matching

## Testing

### Running Tests

```bash
# Run the comprehensive test suite
node test-ai-integration.js

# Run specific test categories
node -e "require('./test-ai-integration.js').testChatFlow()"
node -e "require('./test-ai-integration.js').testProviderMatching()"
```

### Test Coverage

The test suite covers:
- ✅ Health check endpoint
- ✅ Chat session creation
- ✅ AI conversation flow
- ✅ Provider matching
- ✅ Appointment booking
- ✅ Emergency detection
- ✅ Multi-language support

## Security Considerations

### API Security
1. **Rate Limiting** - Prevent API abuse
2. **Input Validation** - Sanitize all user inputs
3. **Authentication** - Implement proper API authentication
4. **HTTPS Only** - Encrypt all communications
5. **Data Privacy** - Comply with healthcare data regulations

### Medical Data Handling
1. **HIPAA Compliance** - Follow healthcare data standards
2. **Data Encryption** - Encrypt sensitive medical information
3. **Audit Logging** - Track all medical consultations
4. **Consent Management** - Obtain proper patient consent

## Performance Optimization

### Caching Strategy
```php
'cache' => [
    'provider_data_ttl' => 3600, // 1 hour
    'ai_responses_ttl' => 1800,  // 30 minutes
    'session_data_ttl' => 7200,  // 2 hours
]
```

### Database Optimization
- Index frequently queried fields
- Implement connection pooling
- Use read replicas for analytics
- Archive old conversation data

## Monitoring and Analytics

### Key Metrics
1. **Response Time** - AI response latency
2. **Success Rate** - Successful conversation completion
3. **Provider Match Rate** - Successful provider recommendations
4. **Appointment Booking Rate** - Conversion to appointments
5. **User Satisfaction** - Feedback and ratings

### Logging
```php
'logging' => [
    'enabled' => true,
    'level' => 'info',
    'channels' => ['daily', 'slack'],
    'include_ai_responses' => false, // Privacy consideration
]
```

## Deployment

### Production Checklist

- [ ] Configure production database
- [ ] Set up Groq API key
- [ ] Enable HTTPS/SSL
- [ ] Configure rate limiting
- [ ] Set up monitoring
- [ ] Implement backup strategy
- [ ] Configure error reporting
- [ ] Set up log rotation
- [ ] Test emergency workflows
- [ ] Validate multi-language support

### Environment Setup

```bash
# Install dependencies
composer install --no-dev --optimize-autoloader

# Run migrations
php artisan migrate --force

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Start the server
php artisan serve --host=0.0.0.0 --port=8000
```

## Troubleshooting

### Common Issues

#### AI Service Not Responding
```bash
# Check Groq API key
php artisan tinker
>>> config('aiservice.groq.api_key')

# Test API connectivity
curl -H "Authorization: Bearer YOUR_API_KEY" https://api.groq.com/openai/v1/models
```

#### Database Connection Issues
```bash
# Test database connection
php artisan migrate:status

# Check database configuration
php artisan config:show database
```

#### Provider Matching Not Working
```bash
# Check symptom categories configuration
php artisan tinker
>>> config('aiservice.symptom_categories')

# Test provider matching service
>>> $service = new \App\Services\ProviderMatchingService();
>>> $service->matchProviders(['headache', 'fever']);
```

### Debug Mode

Enable debug mode for detailed logging:

```env
AI_SERVICE_DEBUG=true
LOG_LEVEL=debug
```

## API Rate Limits

| Endpoint | Rate Limit | Burst Limit |
|----------|------------|-------------|
| `/chat/ai` | 10/min | 20/min |
| `/providers/match` | 20/min | 40/min |
| `/appointments` | 5/min | 10/min |
| Other endpoints | 60/min | 120/min |

## Support and Maintenance

### Regular Maintenance Tasks
1. **Update AI model** - Keep Groq model current
2. **Provider data sync** - Update provider information
3. **Performance monitoring** - Track response times
4. **Security updates** - Apply Laravel security patches
5. **Database cleanup** - Archive old conversations

### Getting Help

- **Documentation**: This file and inline code comments
- **Logs**: Check `storage/logs/laravel.log`
- **Testing**: Run the test suite for diagnostics
- **Configuration**: Review `config/aiservice.php`

---

**Last Updated**: January 2024  
**Version**: 1.0.0  
**Maintainer**: HealthGrid Development Team