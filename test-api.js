// HealthGrid API Test Script
// Run with: node test-api.js

const API_BASE_URL = 'http://localhost:8000'; // Update this to your Laravel server URL

async function testAPI() {
    console.log('🚀 Testing HealthGrid API Endpoints\n');
    
    try {
        // Test 1: Health Check
        console.log('1. Testing Health Check...');
        const healthResponse = await fetch(`${API_BASE_URL}/health`);
        const healthData = await healthResponse.json();
        console.log('✅ Health Check:', healthData.status);
        console.log('   Database:', healthData.services.database);
        console.log('');
        
        // Test 2: Create Chat Session
        console.log('2. Testing Create Chat Session...');
        const sessionResponse = await fetch(`${API_BASE_URL}/api/chat/sessions`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ language: 'en' })
        });
        const sessionData = await sessionResponse.json();
        
        if (sessionData.success) {
            console.log('✅ Session Created:', sessionData.sessionId);
            const sessionId = sessionData.sessionId;
            
            // Test 3: Send AI Chat Message
            console.log('\n3. Testing AI Chat Message...');
            const chatResponse = await fetch(`${API_BASE_URL}/api/chat/sessions/${sessionId}/ai-chat`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message: 'I have a headache and feel dizzy' })
            });
            const chatData = await chatResponse.json();
            
            if (chatData.success) {
                console.log('✅ AI Response Generated');
                console.log('   Patient Message ID:', chatData.patientMessageId);
                console.log('   AI Message ID:', chatData.aiMessageId);
                console.log('   Urgency Level:', chatData.urgencyLevel);
                console.log('   Needs Doctor:', chatData.needsDoctor);
                
                // Test 4: Get Chat Messages
                console.log('\n4. Testing Get Chat Messages...');
                const messagesResponse = await fetch(`${API_BASE_URL}/api/chat/sessions/${sessionId}/messages`);
                const messagesData = await messagesResponse.json();
                
                if (messagesData.success) {
                    console.log('✅ Messages Retrieved:', messagesData.messages.length, 'messages');
                    messagesData.messages.forEach((msg, index) => {
                        console.log(`   ${index + 1}. [${msg.sender}]: ${msg.content.substring(0, 50)}...`);
                    });
                    
                    // Test 5: Get Recent Messages
                    console.log('\n5. Testing Get Recent Messages...');
                    const since = new Date(Date.now() - 60000).toISOString(); // 1 minute ago
                    const recentResponse = await fetch(`${API_BASE_URL}/api/chat/sessions/${sessionId}/messages/recent?since=${since}`);
                    const recentData = await recentResponse.json();
                    
                    if (recentData.success) {
                        console.log('✅ Recent Messages Retrieved:', recentData.messages.length, 'messages');
                    } else {
                        console.log('❌ Recent Messages Failed:', recentData.error);
                    }
                    
                    // Test 6: Quick Action
                    console.log('\n6. Testing Quick Action (Emergency)...');
                    const actionResponse = await fetch(`${API_BASE_URL}/api/chat/sessions/${sessionId}/quick-action`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ action: 'emergency' })
                    });
                    const actionData = await actionResponse.json();
                    
                    if (actionData.success) {
                        console.log('✅ Quick Action Processed:', actionData.message);
                        console.log('   Emergency Number:', actionData.actionData.emergencyNumber);
                        console.log('   Nearest Hospital:', actionData.actionData.nearestHospital);
                    } else {
                        console.log('❌ Quick Action Failed:', actionData.error);
                    }
                    
                } else {
                    console.log('❌ Get Messages Failed:', messagesData.error);
                }
            } else {
                console.log('❌ AI Chat Failed:', chatData.error);
            }
        } else {
            console.log('❌ Session Creation Failed:', sessionData.error);
        }
        
        console.log('\n🎉 API Testing Complete!');
        
    } catch (error) {
        console.error('❌ Test Error:', error.message);
        console.log('\n💡 Make sure your Laravel server is running on', API_BASE_URL);
        console.log('   Run: php artisan serve');
    }
}

// Check if fetch is available (Node.js 18+)
if (typeof fetch === 'undefined') {
    console.log('❌ This script requires Node.js 18+ or install node-fetch');
    console.log('   Alternative: Use curl commands or Postman to test the API');
    process.exit(1);
}

testAPI();