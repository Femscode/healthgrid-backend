/**
 * HealthGrid AI Service Integration Test Suite
 * 
 * This comprehensive test script validates all AI service endpoints
 * including chat functionality, provider matching, and appointment booking.
 * 
 * Usage:
 *   node test-ai-integration.js
 * 
 * Prerequisites:
 *   - Laravel server running on http://localhost:8000
 *   - Database migrations completed
 *   - Node.js installed
 */

const https = require('https');
const http = require('http');
const { URL } = require('url');

// Configuration
const BASE_URL = 'http://localhost:8000/api';
const COLORS = {
    GREEN: '\x1b[32m',
    RED: '\x1b[31m',
    YELLOW: '\x1b[33m',
    BLUE: '\x1b[34m',
    RESET: '\x1b[0m',
    BOLD: '\x1b[1m'
};

// Test data
const testData = {
    patient: {
        name: 'John Doe',
        phone: '+234-801-234-5678',
        email: 'john.doe@example.com',
        language: 'english'
    },
    symptoms: [
        'headache',
        'fever',
        'body aches',
        'fatigue'
    ],
    chatMessages: [
        'Hello, I need medical help',
        'I have been having headaches for 3 days',
        'The pain is getting worse',
        'I also have fever and body aches',
        'Can you recommend a doctor?'
    ]
};

// HTTP request helper
function makeRequest(method, endpoint, data = null) {
    return new Promise((resolve, reject) => {
        const url = new URL(endpoint, BASE_URL);
        const options = {
            hostname: url.hostname,
            port: url.port || (url.protocol === 'https:' ? 443 : 80),
            path: url.pathname + url.search,
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        };

        if (data) {
            const jsonData = JSON.stringify(data);
            options.headers['Content-Length'] = Buffer.byteLength(jsonData);
        }

        const client = url.protocol === 'https:' ? https : http;
        const req = client.request(options, (res) => {
            let responseData = '';
            
            res.on('data', (chunk) => {
                responseData += chunk;
            });
            
            res.on('end', () => {
                try {
                    const parsedData = JSON.parse(responseData);
                    resolve({
                        statusCode: res.statusCode,
                        data: parsedData,
                        headers: res.headers
                    });
                } catch (e) {
                    resolve({
                        statusCode: res.statusCode,
                        data: responseData,
                        headers: res.headers
                    });
                }
            });
        });

        req.on('error', (error) => {
            reject(error);
        });

        if (data) {
            req.write(JSON.stringify(data));
        }
        
        req.end();
    });
}

// Logging helpers
function log(message, color = COLORS.RESET) {
    console.log(`${color}${message}${COLORS.RESET}`);
}

function logSuccess(message) {
    log(`✓ ${message}`, COLORS.GREEN);
}

function logError(message) {
    log(`✗ ${message}`, COLORS.RED);
}

function logInfo(message) {
    log(`ℹ ${message}`, COLORS.BLUE);
}

function logWarning(message) {
    log(`⚠ ${message}`, COLORS.YELLOW);
}

// Test functions
async function testHealthCheck() {
    log('\n=== Testing Health Check ===', COLORS.BOLD);
    
    try {
        const response = await makeRequest('GET', '/health');
        
        if (response.statusCode === 200 && response.data.status === 'OK') {
            logSuccess('Health check passed');
            return true;
        } else {
            logError(`Health check failed: ${JSON.stringify(response.data)}`);
            return false;
        }
    } catch (error) {
        logError(`Health check error: ${error.message}`);
        return false;
    }
}

async function testChatFlow() {
    log('\n=== Testing AI Chat Flow ===', COLORS.BOLD);
    
    try {
        // Create chat session
        logInfo('Creating chat session...');
        const sessionResponse = await makeRequest('POST', '/chat/sessions', {
            patient_name: testData.patient.name,
            language: testData.patient.language
        });
        
        if (sessionResponse.statusCode !== 201) {
            logError(`Failed to create session: ${JSON.stringify(sessionResponse.data)}`);
            return false;
        }
        
        const sessionId = sessionResponse.data.session.id;
        logSuccess(`Chat session created: ${sessionId}`);
        
        // Send messages and test AI responses
        for (let i = 0; i < testData.chatMessages.length; i++) {
            const message = testData.chatMessages[i];
            logInfo(`Sending message ${i + 1}: "${message}"`);
            
            const messageResponse = await makeRequest('POST', '/chat/ai', {
                session_id: sessionId,
                message: message,
                language: testData.patient.language
            });
            
            if (messageResponse.statusCode === 200 && messageResponse.data.success) {
                logSuccess(`AI responded: "${messageResponse.data.ai_response.substring(0, 50)}..."`);
                
                // Check if providers are recommended
                if (messageResponse.data.providers && messageResponse.data.providers.length > 0) {
                    logSuccess(`${messageResponse.data.providers.length} providers recommended`);
                }
            } else {
                logError(`AI chat failed: ${JSON.stringify(messageResponse.data)}`);
            }
            
            // Small delay between messages
            await new Promise(resolve => setTimeout(resolve, 1000));
        }
        
        // Get conversation summary
        logInfo('Getting conversation summary...');
        const summaryResponse = await makeRequest('GET', `/chat/sessions/${sessionId}/summary`);
        
        if (summaryResponse.statusCode === 200) {
            logSuccess('Conversation summary retrieved');
            logInfo(`Summary: ${summaryResponse.data.summary.substring(0, 100)}...`);
        }
        
        return true;
        
    } catch (error) {
        logError(`Chat flow error: ${error.message}`);
        return false;
    }
}

async function testProviderMatching() {
    log('\n=== Testing Provider Matching ===', COLORS.BOLD);
    
    try {
        // Test provider matching
        logInfo('Matching providers based on symptoms...');
        const matchResponse = await makeRequest('POST', '/providers/match', {
            symptoms: testData.symptoms,
            language: testData.patient.language,
            location: 'Lagos'
        });
        
        if (matchResponse.statusCode === 200 && matchResponse.data.success) {
            const providers = matchResponse.data.providers;
            logSuccess(`Found ${providers.length} matching providers`);
            
            if (providers.length > 0) {
                const provider = providers[0];
                logInfo(`Top provider: ${provider.name} (${provider.specialty})`);
                
                // Test getting provider details
                logInfo('Getting provider details...');
                const detailsResponse = await makeRequest('GET', `/providers/${provider.id}`);
                
                if (detailsResponse.statusCode === 200) {
                    logSuccess('Provider details retrieved');
                }
                
                // Test getting available slots
                logInfo('Getting available appointment slots...');
                const slotsResponse = await makeRequest('GET', `/providers/${provider.id}/slots?date=2024-01-15`);
                
                if (slotsResponse.statusCode === 200 && slotsResponse.data.success) {
                    const availableSlots = slotsResponse.data.slots.filter(slot => slot.available);
                    logSuccess(`Found ${availableSlots.length} available slots`);
                    
                    return { provider, availableSlots };
                }
            }
        } else {
            logError(`Provider matching failed: ${JSON.stringify(matchResponse.data)}`);
        }
        
        return null;
        
    } catch (error) {
        logError(`Provider matching error: ${error.message}`);
        return null;
    }
}

async function testAppointmentBooking(providerData) {
    log('\n=== Testing Appointment Booking ===', COLORS.BOLD);
    
    if (!providerData || !providerData.provider || !providerData.availableSlots.length) {
        logWarning('Skipping appointment booking - no provider data available');
        return false;
    }
    
    try {
        const provider = providerData.provider;
        const slot = providerData.availableSlots[0];
        
        logInfo(`Booking appointment with ${provider.name}...`);
        
        const bookingResponse = await makeRequest('POST', '/appointments', {
            provider_id: provider.id,
            patient_name: testData.patient.name,
            patient_phone: testData.patient.phone,
            patient_email: testData.patient.email,
            appointment_datetime: slot.datetime,
            symptoms: testData.symptoms.join(', '),
            consultation_type: 'in_person'
        });
        
        if (bookingResponse.statusCode === 201 && bookingResponse.data.success) {
            const appointment = bookingResponse.data.appointment;
            logSuccess(`Appointment booked successfully: ${appointment.id}`);
            logInfo(`Appointment time: ${appointment.appointment_datetime}`);
            logInfo(`Consultation fee: ₦${appointment.consultation_fee}`);
            
            // Test getting appointment details
            logInfo('Retrieving appointment details...');
            const appointmentResponse = await makeRequest('GET', `/appointments/${appointment.id}`);
            
            if (appointmentResponse.statusCode === 200) {
                logSuccess('Appointment details retrieved');
            }
            
            return true;
        } else {
            logError(`Appointment booking failed: ${JSON.stringify(bookingResponse.data)}`);
            return false;
        }
        
    } catch (error) {
        logError(`Appointment booking error: ${error.message}`);
        return false;
    }
}

async function testProviderSearch() {
    log('\n=== Testing Provider Search ===', COLORS.BOLD);
    
    try {
        // Test general search
        logInfo('Searching all providers...');
        const searchResponse = await makeRequest('GET', '/providers?limit=5');
        
        if (searchResponse.statusCode === 200 && searchResponse.data.success) {
            logSuccess(`Found ${searchResponse.data.providers.length} providers`);
        }
        
        // Test filtered search
        logInfo('Searching providers by specialty...');
        const specialtyResponse = await makeRequest('GET', '/providers?specialty=general_practice&language=english');
        
        if (specialtyResponse.statusCode === 200 && specialtyResponse.data.success) {
            logSuccess(`Found ${specialtyResponse.data.providers.length} general practitioners`);
        }
        
        return true;
        
    } catch (error) {
        logError(`Provider search error: ${error.message}`);
        return false;
    }
}

async function testQuickActions() {
    log('\n=== Testing Quick Actions ===', COLORS.BOLD);
    
    try {
        // Test recent messages
        logInfo('Getting recent messages...');
        const recentResponse = await makeRequest('GET', '/chat/messages/recent?limit=5');
        
        if (recentResponse.statusCode === 200) {
            logSuccess(`Retrieved ${recentResponse.data.messages ? recentResponse.data.messages.length : 0} recent messages`);
        }
        
        // Test active sessions
        logInfo('Getting active sessions...');
        const activeResponse = await makeRequest('GET', '/chat/sessions/active');
        
        if (activeResponse.statusCode === 200) {
            logSuccess(`Found ${activeResponse.data.sessions ? activeResponse.data.sessions.length : 0} active sessions`);
        }
        
        // Test session statistics
        logInfo('Getting session statistics...');
        const statsResponse = await makeRequest('GET', '/chat/sessions/stats');
        
        if (statsResponse.statusCode === 200) {
            logSuccess('Session statistics retrieved');
        }
        
        return true;
        
    } catch (error) {
        logError(`Quick actions error: ${error.message}`);
        return false;
    }
}

// Main test runner
async function runAllTests() {
    log(`${COLORS.BOLD}${COLORS.BLUE}🏥 HealthGrid AI Service Integration Tests${COLORS.RESET}`);
    log(`${COLORS.BLUE}Testing against: ${BASE_URL}${COLORS.RESET}`);
    log(`${COLORS.BLUE}Timestamp: ${new Date().toISOString()}${COLORS.RESET}`);
    
    const results = {
        total: 0,
        passed: 0,
        failed: 0
    };
    
    // Run tests in sequence
    const tests = [
        { name: 'Health Check', fn: testHealthCheck },
        { name: 'Chat Flow', fn: testChatFlow },
        { name: 'Provider Search', fn: testProviderSearch },
        { name: 'Quick Actions', fn: testQuickActions }
    ];
    
    let providerData = null;
    
    for (const test of tests) {
        results.total++;
        
        try {
            const result = await test.fn();
            if (result) {
                results.passed++;
                if (test.name === 'Provider Matching') {
                    providerData = result;
                }
            } else {
                results.failed++;
            }
        } catch (error) {
            logError(`Test '${test.name}' threw an error: ${error.message}`);
            results.failed++;
        }
    }
    
    // Test provider matching and appointment booking
    results.total++;
    providerData = await testProviderMatching();
    if (providerData) {
        results.passed++;
    } else {
        results.failed++;
    }
    
    results.total++;
    const appointmentResult = await testAppointmentBooking(providerData);
    if (appointmentResult) {
        results.passed++;
    } else {
        results.failed++;
    }
    
    // Print summary
    log('\n' + '='.repeat(50), COLORS.BOLD);
    log(`${COLORS.BOLD}TEST SUMMARY${COLORS.RESET}`);
    log('='.repeat(50), COLORS.BOLD);
    log(`Total Tests: ${results.total}`);
    log(`Passed: ${results.passed}`, results.passed > 0 ? COLORS.GREEN : COLORS.RESET);
    log(`Failed: ${results.failed}`, results.failed > 0 ? COLORS.RED : COLORS.RESET);
    log(`Success Rate: ${((results.passed / results.total) * 100).toFixed(1)}%`);
    
    if (results.failed === 0) {
        log('\n🎉 All tests passed! The AI service integration is working correctly.', COLORS.GREEN);
    } else {
        log('\n⚠️  Some tests failed. Please check the Laravel server and database configuration.', COLORS.YELLOW);
    }
    
    log('\n📋 Next Steps:');
    log('1. Start the Laravel development server: php artisan serve');
    log('2. Run database migrations: php artisan migrate');
    log('3. Configure your .env file with proper database settings');
    log('4. Test the frontend integration with these endpoints');
    log('5. Set up proper API authentication for production use');
}

// Run tests if this file is executed directly
if (require.main === module) {
    runAllTests().catch(error => {
        logError(`Test runner error: ${error.message}`);
        process.exit(1);
    });
}

module.exports = {
    runAllTests,
    testHealthCheck,
    testChatFlow,
    testProviderMatching,
    testAppointmentBooking,
    testProviderSearch,
    testQuickActions
};