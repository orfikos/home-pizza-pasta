# Home Pizza & Pasta

A full-stack restaurant website and management system developed for **Home Pizza & Pasta**, a family-owned restaurant in Antiparos, Greece.

The project combines a customer-facing bilingual website with a custom **PHP and MySQL administration system**, allowing restaurant staff to manage menu content, reservations, tables, opening hours, announcements, and other website information without modifying the source code.

A major component of the project is a custom **table-aware reservation system**, which calculates availability based on the restaurant's actual table configuration, reservation duration, opening rules, and predefined table combinations.

## Key Features

### Customer Website

- Responsive restaurant website
- Greek and English content
- Dynamic menu with categories and pricing
- Photo gallery
- Restaurant information and story
- Contact information and location
- Google Maps integration
- Social media links
- Online reservations
- Dynamic opening status
- Restaurant announcements
- Mobile-friendly navigation

### Reservation System

Customers can submit reservation requests by providing:

- Date and time
- Number of guests
- Full name
- Phone number
- Email (optional)
- Additional notes (optional)

The backend determines whether an appropriate table configuration is available and handles table assignment automatically.

The reservation engine supports:

- Individual restaurant tables
- Different table capacities
- Predefined mergeable table combinations
- Automatic table allocation
- Configurable reservation duration
- Configurable reservation intervals
- First and last reservation times
- Date and time blocking
- Prevention of overlapping table assignments

For larger parties, the system can allocate predefined combinations of neighboring tables when an individual table is not suitable.

Customers do not select tables manually. Table assignment is handled entirely by the backend.

### Reservation Rules

Online reservation availability is managed independently from the restaurant's opening hours.

The system supports:

- Configurable reservation hours
- Configurable reservation duration
- Configurable time-slot intervals
- Daily reservation cut-off times
- Special-date rules
- Blocking individual dates or time slots
- Temporarily disabling online reservations
- Stopping reservations for the current day

This allows the restaurant to stop accepting online bookings during peak walk-in hours while remaining open normally.

## Administration Panel

The custom administration panel provides centralized control over the website and reservation system.

### Reservation Management

Administrators can:

- View today's reservations
- View tomorrow's reservations
- View upcoming reservations
- Add manual reservations from phone or in-person bookings
- View assigned tables
- View customer information and notes
- Update reservation status

Reservation statuses include:

```text
Confirmed
Arrived
Completed
Cancelled
No-show
```

Manual and online reservations use the same reservation system, providing a single source of truth for table availability.

### Menu Management

Administrators can manage:

- Menu categories
- Menu items
- Prices
- Descriptions
- Images
- Item availability
- Labels and allergens

Menu changes can therefore be published without editing the website source code.

### Content Management

The administration interface also supports management of:

- Website content
- Restaurant information
- Gallery images
- Announcements
- Opening hours
- Reservation settings
- Tables and table combinations
- Contact information
- Social media links

## Table-Aware Availability

Restaurant tables are stored and managed individually.

The system supports predefined relationships between tables that can be joined for larger reservations.

A simplified table combination could be represented as:

```text
Table 5 ──┐
          ├── Combined table
Table 6 ──┘
```

The allocation engine attempts to use an appropriate individual table before allocating a larger or merged configuration, helping preserve seating capacity for future reservations.

## Reservation Engine

Instead of checking availability against a simple maximum number of guests per time slot, the system calculates availability using the restaurant's actual seating resources.

```text
Reservation Request
        |
        v
Validate Date & Time
        |
        v
Check Reservation Rules
        |
        v
Find Available Tables
        |
        v
Check Existing Reservations
        |
        v
Try Individual Table
        |
        +---- Available ----> Allocate
        |
        v
Try Valid Table Combination
        |
        +---- Available ----> Allocate
        |
        v
No Availability
```

This approach makes reservation availability reflect the restaurant's actual seating situation rather than an arbitrary booking limit.

## Opening Hours and Reservation Hours

The system intentionally separates restaurant opening hours from online reservation availability.

For example:

```text
Restaurant open:       18:00 - 00:00
Online reservations:   18:00 - 19:00
After 19:00:           Walk-ins only
```

These rules can be adjusted through the administration system instead of being hard-coded into the public website.

## Architecture

```text
Customer / Administrator
          |
          v
      Web Browser
          |
          v
     PHP Application
          |
     +----+----+
     |         |
     v         v
Public Site  Admin Panel
     |         |
     +----+----+
          |
          v
   Application Logic
          |
     +----+----+
     |         |
     v         v
Reservation  Content /
  Engine     Menu Logic
     |         |
     +----+----+
          |
          v
    MySQL / MariaDB
```

## Technologies

| Layer | Technologies |
| --- | --- |
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Backend | PHP 8.x |
| Database | MySQL / MariaDB |
| Database Access | PDO |
| Authentication | PHP Sessions |
| Development Environment | XAMPP |
| Dependency Management | Composer |

## Project Structure

```text
home-pizza-pasta/
├── admin/              # Administration panel
├── api/                # API endpoints
├── config/             # Application configuration
├── database/           # Database schema and setup
├── public/             # Public-facing assets and pages
├── src/                # Core application logic and services
├── .env.example        # Environment configuration template
├── .gitignore
├── composer.json
├── composer.lock
├── index.php
├── test-availability.php
├── test-reservation-rules.php
├── test-reservation-service.php
├── test-table-allocator.php
└── README.md
```

## Testing

The project includes dedicated test scripts for important reservation components:

```text
test-availability.php
test-reservation-rules.php
test-reservation-service.php
test-table-allocator.php
```

These are used to verify reservation rules, table allocation behavior, and availability calculations.

## Security

The backend is designed with standard web application security practices including:

- PDO prepared statements
- Password hashing
- Administrator authentication
- Session-based access control
- CSRF protection
- Output escaping and XSS prevention
- Server-side validation
- File upload validation
- Environment-based configuration
- Separation of sensitive credentials from version control

The local `.env` file is excluded from Git.

## Business Context

Home Pizza & Pasta is a family-owned restaurant in **Antiparos, Greece**, specializing in handmade pizza and fresh pasta.

The application was designed around real operational requirements rather than as a generic restaurant template. These requirements influenced several architectural decisions, including table-aware reservation allocation, support for physically mergeable tables, separate opening and reservation hours, evening reservation cut-offs, manual reservations, and centralized menu and content management.

The objective is to provide the restaurant with a single system for managing its online presence and reservation workflow while keeping day-to-day administration accessible to non-technical staff.

## Status

The project is currently under active development.

Core functionality includes the public restaurant website, administration system, menu management, reservation rules, availability calculation, and table allocation logic.

## Developer

Developed by **Orfeas Galanos**.

BSc Informatics — Aristotle University of Thessaloniki.
