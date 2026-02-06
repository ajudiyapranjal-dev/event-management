<?php
require_once 'config.php';

// API Documentation Endpoint
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $api_endpoints = [
        'auth' => [
            'POST /api/login.php' => 'User login',
            'POST /api/register.php' => 'User registration',
            'POST /api/logout.php' => 'User logout'
        ],
        'events' => [
            'GET /api/events.php' => 'Get all events',
            'GET /api/event-details.php?id=' => 'Get single event',
            'POST /api/add-event.php' => 'Add new event',
            'POST /api/update-event.php' => 'Update event',
            'POST /api/delete-event.php' => 'Delete event'
        ],
        'bookings' => [
            'POST /api/book-event.php' => 'Book an event',
            'GET /api/my-bookings.php?user_id=' => 'Get user bookings',
            'POST /api/cancel-booking.php' => 'Cancel a booking'
        ],
        'payments' => [
            'POST /api/payment.php' => 'Process payment',
            'GET /api/payment-history.php?user_id=' => 'Get user payment history'
        ],
        'reviews' => [
            'POST /api/add-review.php' => 'Add a review',
            'GET /api/event-reviews.php?event_id=' => 'Get reviews for an event'
        ]
    ];
    
    $response = [
        'message' => 'Event Management System API',
        'version' => '1.0',
        'endpoints' => $api_endpoints
    ];
    
    api_response(true, 'API endpoints', $response);
}
?>