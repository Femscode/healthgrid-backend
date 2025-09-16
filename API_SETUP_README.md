# HealthGrid API Setup Guide

This Laravel application provides the backend API for the HealthGrid healthcare chat system. Follow these steps to set up and run the API server.

## Prerequisites

- PHP 8.1 or higher
- Composer
- MySQL database
- XAMPP (if using local MySQL)

## Setup Instructions

### 1. Install Dependencies

```bash
composer install
```

### 2. Database Setup

#### Option A: Using XAMPP MySQL
1. Start XAMPP and ensure MySQL is running
2. Create a new database named `healthgrid` in phpMyAdmin
3. The `.env` file is already configured for XAMPP MySQL

#### Option B: Using Custom MySQL
1. Create a MySQL database named `healthgrid`
2. Update the `.env` file with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=your_host
DB_PORT=3306
DB_DATABASE=healthgrid
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 3. Run Database Migrations

```bash
php artisan migrate
```

This will create the required tables:
- `chat_sessions` - Stores chat session information
- `chat_messages` - Stores individual messages

### 4. Start the Laravel Server

```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

## API Endpoints

All endpoints are documented in `api_set_up.md`. Here's a quick overview:

### Health Check
- `GET /health` - Check system status

### Chat Sessions
- `POST /api/chat/sessions` - Create new chat session
- `GET /api/chat/sessions/{sessionId}/messages` - Get all messages
- `GET /api/chat/sessions/{sessionId}/messages/recent?since={timestamp}` - Get recent messages
- `POST /api/chat/sessions/{sessionId}/ai-chat` - Send message and get AI response
- `POST /api/chat/sessions/{sessionId}/quick-action` - Handle quick actions

## Testing the API

### Option 1: Using the Test Script

```bash
node test-api.js
```

*Note: Requires Node.js 18+ for built-in fetch support*

### Option 2: Using curl

```bash
# Health check
curl http://localhost:8000/health

# Create session
curl -X POST http://localhost:8000/api/chat/sessions \
  -H "Content-Type: application/json" \
  -d '{"language": "en"}'

# Send AI chat message (replace SESSION_ID)
curl -X POST http://localhost:8000/api/chat/sessions/SESSION_ID/ai-chat \
  -H "Content-Type: application/json" \
  -d '{"message": "I have a headache"}'
```

## Configuration

### CORS Settings
CORS is configured to allow all origins for development. For production, update `config/cors.php`:

```php
'allowed_origins' => ['https://your-frontend-domain.com'],
```

### AI Integration
The current implementation includes placeholder AI responses. To integrate with a real AI service:

1. Update the `generateAIResponse()` function in `routes/api.php`
2. Add your AI service credentials to `.env`
3. Install required packages (e.g., OpenAI PHP client)

### Payment Integration
To integrate with Flutterwave:

1. Add Flutterwave credentials to `.env`
2. Update the `generatePaymentLink()` function
3. Install Flutterwave PHP SDK

## Database Schema

### chat_sessions
- `id` (VARCHAR 255, Primary Key)
- `language` (VARCHAR 10)
- `status` (ENUM: active, completed, abandoned)
- `created_at`, `updated_at` (TIMESTAMPS)

### chat_messages
- `id` (VARCHAR 255, Primary Key)
- `session_id` (VARCHAR 255, Foreign Key)
- `content` (TEXT)
- `sender` (ENUM: patient, doctor, ai)
- `timestamp` (TIMESTAMP)
- `language` (VARCHAR 10)
- `created_at`, `updated_at` (TIMESTAMPS)

## Supported Languages

- `en` - English
- `yo` - Yoruba
- `ha` - Hausa
- `ig` - Igbo
- `pcm` - Nigerian Pidgin

## Security Features

- Input validation on all endpoints
- SQL injection protection via Eloquent ORM
- CORS configuration
- Rate limiting ready (can be added to middleware)

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Ensure MySQL is running
   - Check database credentials in `.env`
   - Verify database exists

2. **CORS Errors**
   - Check `config/cors.php` settings
   - Ensure CORS middleware is properly configured

3. **Migration Errors**
   - Run `php artisan migrate:fresh` to reset database
   - Check MySQL user permissions

4. **500 Internal Server Error**
   - Check Laravel logs in `storage/logs/laravel.log`
   - Ensure proper file permissions

### Logs

Check application logs for debugging:

```bash
tail -f storage/logs/laravel.log
```

## Next Steps

1. **Frontend Integration**: Update your frontend's `API_CONFIG.BASE_URL` to point to this server
2. **AI Service**: Integrate with your preferred AI service (OpenAI, Claude, etc.)
3. **Payment Gateway**: Set up Flutterwave or preferred payment processor
4. **Authentication**: Add user authentication if required
5. **Rate Limiting**: Implement rate limiting for production
6. **Monitoring**: Set up logging and monitoring for production use

## Production Deployment

For production deployment:

1. Set `APP_ENV=production` in `.env`
2. Set `APP_DEBUG=false`
3. Configure proper database credentials
4. Set up SSL/HTTPS
5. Configure proper CORS origins
6. Set up proper logging and monitoring
7. Configure caching (Redis recommended)
8. Set up queue workers for background tasks

---

**Your HealthGrid API is now ready to use! 🚀**