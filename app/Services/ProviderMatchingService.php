<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Exception;

class ProviderMatchingService
{
    // Mock provider data - in production, this would come from a database
    private $providers = [
        [
            'id' => 'dr-001',
            'name' => 'Dr. Adebayo Ogundimu',
            'specialty' => 'general_practice',
            'languages' => ['english', 'yoruba'],
            'location' => 'Lagos',
            'rating' => 4.8,
            'experience_years' => 15,
            'availability' => [
                'monday' => ['09:00', '17:00'],
                'tuesday' => ['09:00', '17:00'],
                'wednesday' => ['09:00', '17:00'],
                'thursday' => ['09:00', '17:00'],
                'friday' => ['09:00', '17:00']
            ],
            'consultation_fee' => 5000,
            'hospital' => 'Lagos University Teaching Hospital'
        ],
        [
            'id' => 'dr-002',
            'name' => 'Dr. Fatima Abdullahi',
            'specialty' => 'pediatrics',
            'languages' => ['english', 'hausa'],
            'location' => 'Abuja',
            'rating' => 4.9,
            'experience_years' => 12,
            'availability' => [
                'monday' => ['08:00', '16:00'],
                'tuesday' => ['08:00', '16:00'],
                'wednesday' => ['08:00', '16:00'],
                'thursday' => ['08:00', '16:00'],
                'friday' => ['08:00', '14:00']
            ],
            'consultation_fee' => 6000,
            'hospital' => 'National Hospital Abuja'
        ],
        [
            'id' => 'dr-003',
            'name' => 'Dr. Chukwuma Okafor',
            'specialty' => 'cardiology',
            'languages' => ['english', 'igbo'],
            'location' => 'Port Harcourt',
            'rating' => 4.7,
            'experience_years' => 20,
            'availability' => [
                'monday' => ['10:00', '18:00'],
                'tuesday' => ['10:00', '18:00'],
                'wednesday' => ['10:00', '18:00'],
                'thursday' => ['10:00', '18:00'],
                'friday' => ['10:00', '16:00']
            ],
            'consultation_fee' => 8000,
            'hospital' => 'University of Port Harcourt Teaching Hospital'
        ],
        [
            'id' => 'dr-004',
            'name' => 'Dr. Amina Hassan',
            'specialty' => 'internal_medicine',
            'languages' => ['english', 'hausa', 'pidgin'],
            'location' => 'Kano',
            'rating' => 4.6,
            'experience_years' => 18,
            'availability' => [
                'monday' => ['09:00', '17:00'],
                'tuesday' => ['09:00', '17:00'],
                'wednesday' => ['09:00', '17:00'],
                'thursday' => ['09:00', '17:00'],
                'friday' => ['09:00', '15:00']
            ],
            'consultation_fee' => 7000,
            'hospital' => 'Aminu Kano Teaching Hospital'
        ],
        [
            'id' => 'dr-005',
            'name' => 'Dr. Olumide Adeyemi',
            'specialty' => 'dermatology',
            'languages' => ['english', 'yoruba', 'pidgin'],
            'location' => 'Ibadan',
            'rating' => 4.8,
            'experience_years' => 14,
            'availability' => [
                'monday' => ['08:30', '16:30'],
                'tuesday' => ['08:30', '16:30'],
                'wednesday' => ['08:30', '16:30'],
                'thursday' => ['08:30', '16:30'],
                'friday' => ['08:30', '14:30']
            ],
            'consultation_fee' => 6500,
            'hospital' => 'University College Hospital Ibadan'
        ],
        [
            'id' => 'dr-006',
            'name' => 'Dr. Grace Okwu',
            'specialty' => 'gynecology',
            'languages' => ['english', 'igbo', 'pidgin'],
            'location' => 'Enugu',
            'rating' => 4.9,
            'experience_years' => 16,
            'availability' => [
                'monday' => ['09:00', '17:00'],
                'tuesday' => ['09:00', '17:00'],
                'wednesday' => ['09:00', '17:00'],
                'thursday' => ['09:00', '17:00'],
                'friday' => ['09:00', '15:00']
            ],
            'consultation_fee' => 7500,
            'hospital' => 'University of Nigeria Teaching Hospital'
        ]
    ];

    /**
     * Match providers based on symptoms and patient preferences
     */
    public function matchProviders($symptoms, $patientLanguage = 'english', $location = null, $specialty = null)
    {
        try {
            // Determine recommended specialty based on symptoms
            $recommendedSpecialty = $this->determineSpecialtyFromSymptoms($symptoms);
            
            // Filter providers based on criteria
            $matchedProviders = collect($this->providers)->filter(function ($provider) use ($patientLanguage, $location, $specialty, $recommendedSpecialty) {
                // Language match
                $languageMatch = in_array($patientLanguage, $provider['languages']);
                
                // Location match (if specified)
                $locationMatch = !$location || stripos($provider['location'], $location) !== false;
                
                // Specialty match
                $specialtyMatch = !$specialty || $provider['specialty'] === $specialty || 
                                $provider['specialty'] === $recommendedSpecialty || 
                                $provider['specialty'] === 'general_practice';
                
                return $languageMatch && $locationMatch && $specialtyMatch;
            });
            
            // Sort by rating and experience
            $sortedProviders = $matchedProviders->sortByDesc(function ($provider) {
                return ($provider['rating'] * 0.6) + ($provider['experience_years'] * 0.04);
            })->take(5)->values();
            
            return [
                'success' => true,
                'providers' => $sortedProviders->toArray(),
                'recommendedSpecialty' => $recommendedSpecialty,
                'matchCriteria' => [
                    'language' => $patientLanguage,
                    'location' => $location,
                    'specialty' => $specialty ?? $recommendedSpecialty
                ]
            ];
            
        } catch (Exception $e) {
            Log::error('Error matching providers', [
                'symptoms' => $symptoms,
                'language' => $patientLanguage,
                'location' => $location,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to match providers'
            ];
        }
    }
    
    /**
     * Determine medical specialty based on symptoms
     */
    private function determineSpecialtyFromSymptoms($symptoms)
    {
        $symptomCategories = config('aiservice.symptom_categories', []);
        $symptomText = is_array($symptoms) ? implode(' ', $symptoms) : $symptoms;
        $lowerSymptomText = strtolower($symptomText);
        
        $categoryScores = [];
        
        foreach ($symptomCategories as $category => $config) {
            $score = 0;
            foreach ($config['keywords'] as $keyword) {
                if (strpos($lowerSymptomText, strtolower($keyword)) !== false) {
                    $score++;
                }
            }
            if ($score > 0) {
                $categoryScores[$category] = $score;
            }
        }
        
        if (empty($categoryScores)) {
            return 'general_practice';
        }
        
        // Get category with highest score
        $topCategory = array_keys($categoryScores, max($categoryScores))[0];
        
        return $symptomCategories[$topCategory]['specialty_recommendation'] ?? 'general_practice';
    }
    
    /**
     * Get available appointment slots for a provider
     */
    public function getAvailableSlots($providerId, $date = null)
    {
        try {
            $provider = collect($this->providers)->firstWhere('id', $providerId);
            
            if (!$provider) {
                throw new Exception('Provider not found');
            }
            
            $targetDate = $date ? \Carbon\Carbon::parse($date) : \Carbon\Carbon::now()->addDay();
            $dayOfWeek = strtolower($targetDate->format('l'));
            
            if (!isset($provider['availability'][$dayOfWeek])) {
                return [
                    'success' => true,
                    'slots' => [],
                    'message' => 'No availability on this day'
                ];
            }
            
            $availability = $provider['availability'][$dayOfWeek];
            $startTime = \Carbon\Carbon::parse($targetDate->format('Y-m-d') . ' ' . $availability[0]);
            $endTime = \Carbon\Carbon::parse($targetDate->format('Y-m-d') . ' ' . $availability[1]);
            
            // Generate 30-minute slots
            $slots = [];
            $currentSlot = $startTime->copy();
            
            while ($currentSlot->lt($endTime)) {
                // Mock some slots as booked (in production, check against actual bookings)
                $isBooked = rand(1, 4) === 1; // 25% chance of being booked
                
                $slots[] = [
                    'time' => $currentSlot->format('H:i'),
                    'datetime' => $currentSlot->toISOString(),
                    'available' => !$isBooked
                ];
                
                $currentSlot->addMinutes(30);
            }
            
            return [
                'success' => true,
                'providerId' => $providerId,
                'providerName' => $provider['name'],
                'date' => $targetDate->format('Y-m-d'),
                'slots' => $slots
            ];
            
        } catch (Exception $e) {
            Log::error('Error getting available slots', [
                'providerId' => $providerId,
                'date' => $date,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to get available slots'
            ];
        }
    }
    
    /**
     * Book an appointment
     */
    public function bookAppointment($appointmentData)
    {
        try {
            // Validate required fields
            $required = ['provider_id', 'patient_name', 'patient_phone', 'appointment_datetime', 'symptoms'];
            foreach ($required as $field) {
                if (!isset($appointmentData[$field]) || empty($appointmentData[$field])) {
                    throw new Exception("Missing required field: {$field}");
                }
            }
            
            $provider = collect($this->providers)->firstWhere('id', $appointmentData['provider_id']);
            if (!$provider) {
                throw new Exception('Provider not found');
            }
            
            // Generate appointment ID
            $appointmentId = 'APT-' . strtoupper(uniqid());
            
            // In production, save to database
            $appointment = [
                'id' => $appointmentId,
                'provider_id' => $appointmentData['provider_id'],
                'provider_name' => $provider['name'],
                'patient_name' => $appointmentData['patient_name'],
                'patient_phone' => $appointmentData['patient_phone'],
                'patient_email' => $appointmentData['patient_email'] ?? null,
                'appointment_datetime' => $appointmentData['appointment_datetime'],
                'symptoms' => $appointmentData['symptoms'],
                'consultation_type' => $appointmentData['consultation_type'] ?? 'in_person',
                'consultation_fee' => $provider['consultation_fee'],
                'status' => 'confirmed',
                'created_at' => now()->toISOString(),
                'hospital' => $provider['hospital'],
                'location' => $provider['location']
            ];
            
            // Send confirmation (mock)
            $this->sendAppointmentConfirmation($appointment);
            
            return [
                'success' => true,
                'appointment' => $appointment,
                'message' => 'Appointment booked successfully'
            ];
            
        } catch (Exception $e) {
            Log::error('Error booking appointment', [
                'appointmentData' => $appointmentData,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send appointment confirmation (mock implementation)
     */
    private function sendAppointmentConfirmation($appointment)
    {
        // In production, integrate with SMS/Email service
        Log::info('Appointment confirmation sent', [
            'appointmentId' => $appointment['id'],
            'patientPhone' => $appointment['patient_phone'],
            'appointmentTime' => $appointment['appointment_datetime']
        ]);
        
        // Mock SMS content
        $smsContent = "HealthGrid: Your appointment with {$appointment['provider_name']} is confirmed for " .
                     \Carbon\Carbon::parse($appointment['appointment_datetime'])->format('M j, Y \\a\\t g:i A') .
                     ". Appointment ID: {$appointment['id']}. Location: {$appointment['hospital']}.";
        
        return true;
    }
    
    /**
     * Get provider details
     */
    public function getProviderDetails($providerId)
    {
        try {
            $provider = collect($this->providers)->firstWhere('id', $providerId);
            
            if (!$provider) {
                throw new Exception('Provider not found');
            }
            
            return [
                'success' => true,
                'provider' => $provider
            ];
            
        } catch (Exception $e) {
            Log::error('Error getting provider details', [
                'providerId' => $providerId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Provider not found'
            ];
        }
    }
    
    /**
     * Search providers by criteria
     */
    public function searchProviders($criteria = [])
    {
        try {
            $providers = collect($this->providers);
            
            // Filter by specialty
            if (!empty($criteria['specialty'])) {
                $providers = $providers->where('specialty', $criteria['specialty']);
            }
            
            // Filter by location
            if (!empty($criteria['location'])) {
                $providers = $providers->filter(function ($provider) use ($criteria) {
                    return stripos($provider['location'], $criteria['location']) !== false;
                });
            }
            
            // Filter by language
            if (!empty($criteria['language'])) {
                $providers = $providers->filter(function ($provider) use ($criteria) {
                    return in_array($criteria['language'], $provider['languages']);
                });
            }
            
            // Filter by rating
            if (!empty($criteria['min_rating'])) {
                $providers = $providers->where('rating', '>=', $criteria['min_rating']);
            }
            
            // Sort results
            $sortBy = $criteria['sort_by'] ?? 'rating';
            $sortOrder = $criteria['sort_order'] ?? 'desc';
            
            if ($sortOrder === 'desc') {
                $providers = $providers->sortByDesc($sortBy);
            } else {
                $providers = $providers->sortBy($sortBy);
            }
            
            // Limit results
            $limit = $criteria['limit'] ?? 10;
            $providers = $providers->take($limit)->values();
            
            return [
                'success' => true,
                'providers' => $providers->toArray(),
                'total' => $providers->count(),
                'criteria' => $criteria
            ];
            
        } catch (Exception $e) {
            Log::error('Error searching providers', [
                'criteria' => $criteria,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Failed to search providers'
            ];
        }
    }
    
    /**
     * Get appointment by ID (mock)
     */
    public function getAppointment($appointmentId)
    {
        // In production, fetch from database
        // For now, return mock data
        return [
            'success' => true,
            'appointment' => [
                'id' => $appointmentId,
                'status' => 'confirmed',
                'message' => 'This is a mock appointment. In production, this would fetch real appointment data.'
            ]
        ];
    }
}