# Event Management System

A complete Event Management System built with PHP and MySQLi, featuring an admin panel and REST APIs.

## Features

- **Admin Panel**: Complete dashboard with event, user, booking, payment, and review management
- **REST APIs**: Full API endpoints for mobile and web applications
- **User Management**: Registration, login, and profile management
- **Event Management**: Create, edit, delete events with categories
- **Booking System**: Event booking with seat management
- **Payment Processing**: Integration ready for payment gateways
- **Review System**: User reviews and ratings for events
- **Notification System**: Admin and user notifications
- **CMS Pages**: Manage About Us, Contact Us, Terms & Conditions, Privacy Policy
- **Settings**: Complete system configuration

## Tech Stack

- **Backend**: Core PHP (Procedural/MySQLi)
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript, AJAX
- **Authentication**: PHP Sessions
- **API Response**: JSON

## Installation

1. Clone or download this project to your web server
2. Create a MySQL database named `event_management_system`
3. Import the `database.sql` file to create tables and sample data
4. Update the database credentials in `config.php` if needed
5. Access the admin panel at `/admin/auth/login.php`

## Default Credentials

- **Username**: admin
- **Password**: admin123

## API Endpoints

### Authentication
- `POST /api/login.php` - User login
- `POST /api/register.php` - User registration
- `POST /api/logout.php` - User logout

### Events
- `GET /api/events.php` - Get all events
- `GET /api/event-details.php?id=` - Get single event
- `POST /api/add-event.php` - Add new event
- `POST /api/update-event.php` - Update event
- `POST /api/delete-event.php` - Delete event

### Bookings
- `POST /api/book-event.php` - Book an event
- `GET /api/my-bookings.php?user_id=` - Get user bookings
- `POST /api/cancel-booking.php` - Cancel a booking

### Payments
- `POST /api/payment.php` - Process payment
- `GET /api/payment-history.php?user_id=` - Get user payment history

### Reviews
- `POST /api/add-review.php` - Add a review
- `GET /api/event-reviews.php?event_id=` - Get reviews for an event

## Directory Structure

```
event_management/
├── admin/
│   ├── auth/           # Authentication pages
│   ├── events/         # Event management
│   ├── users/          # User management
│   ├── bookings/       # Booking management
│   ├── payments/       # Payment management
│   ├── reviews/        # Review management
│   ├── notifications/  # Notification management
│   ├── cms/            # CMS pages
│   ├── settings/       # System settings
│   └── dashboard.php   # Admin dashboard
├── api/                # API endpoints
├── assets/             # CSS, JS, Images
├── uploads/            # File uploads
├── config.php          # Database configuration
├── auth.php            # Authentication functions
├── database.sql        # Database schema
└── test.php            # System test page
```

## Security Features

- SQL Injection protection using `mysqli_real_escape_string`
- Password hashing using `password_hash()`
- Session-based authentication
- Server-side validation
- File upload validation

## Admin Panel Modules

- **Dashboard**: Overview with statistics and charts
- **Events**: Manage all events with CRUD operations
- **Categories**: Manage event categories
- **Users**: Manage registered users
- **Bookings**: View and manage event bookings
- **Payments**: View and manage payments
- **Reviews**: Approve/reject user reviews
- **Notifications**: Send notifications to users/admins
- **CMS**: Manage static pages
- **Settings**: Configure system settings

## API Documentation

All API endpoints return JSON responses in the format:
```json
{
  "success": true/false,
  "message": "Response message",
  "data": { ... } // Optional
}
```

## Development Notes

- The system uses Core PHP with MySQLi (no frameworks)
- All database operations use prepared statements
- Input validation is performed on both client and server side
- Responsive design using Bootstrap 5
- AJAX for dynamic content loading
- Chart.js for dashboard statistics

## Testing

Run the test page at `/test.php` to verify all system components are working correctly.

## Support

For support, please create an issue in the repository or contact the development team.