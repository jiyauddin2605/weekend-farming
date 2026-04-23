# 🌾 Weekend Farming — Final Year Project

## Project Overview
Weekend Farming is a full-stack web platform connecting city people with local farmers 
for weekend farming experiences. Visitors book slots, visit farms, learn farming skills, 
and share stories. Farmers receive bookings, approve/reject requests, and interact with visitors.

---

## Tech Stack
| Layer      | Technology                          |
|------------|-------------------------------------|
| Frontend   | HTML5, CSS3, Bootstrap 5.3, JS (ES6)|
| Backend    | PHP 8.x                             |
| Database   | MySQL 5.7+ / MariaDB                |
| Maps       | Google Maps JavaScript API          |
| Icons      | Font Awesome 6.4                    |
| Fonts      | Google Fonts (Playfair Display, DM Sans) |

---

## Features
✅ User & Farmer Registration / Login  
✅ Discover Farms with Map View  
✅ Browse & Filter Activities  
✅ Slot Booking System  
✅ Real-time Notifications (Booking Request → Farmer Approve/Reject → User Notified)  
✅ Google Maps Directions (User → Farm)  
✅ Farmer Dashboard (Approve / Reject bookings)  
✅ User Dashboard (Track bookings)  
✅ Feedback & Story Collection  
✅ Farmer Struggles Data Collection & Display  
✅ Stories Public Page  
✅ Profile Management  

---

## Installation Instructions

### Step 1: Setup XAMPP / WAMP / LAMP
- Install XAMPP from https://www.apachefriends.org/
- Start Apache and MySQL services

### Step 2: Place Project Files
```
Copy the "weekend-farming" folder to:
C:\xampp\htdocs\weekend-farming      (Windows)
/opt/lampp/htdocs/weekend-farming    (Linux)
```

### Step 3: Import Database
1. Open phpMyAdmin → http://localhost/phpmyadmin
2. Click "New" and create database: `weekend_farming`
3. Click "Import" → Choose file: `sql/weekend_farming.sql`
4. Click "Go"

### Step 4: Configure Database
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // your MySQL username
define('DB_PASS', '');           // your MySQL password
define('DB_NAME', 'weekend_farming');
define('SITE_URL', 'http://localhost/weekend-farming');
define('GOOGLE_MAPS_API_KEY', 'YOUR_API_KEY_HERE');
```

### Step 5: Google Maps API Key
1. Go to https://console.cloud.google.com/
2. Create a new project
3. Enable: Maps JavaScript API, Directions API, Geocoding API
4. Create API credentials → API Key
5. Paste in config.php

### Step 6: Add Default Avatar
1. Download any avatar image
2. Save as: `images/default-avatar.png`
   OR use online service: https://ui-avatars.com/api/?name=User&background=2d8f48&color=fff&size=150

### Step 7: Access the Site
Open browser → http://localhost/weekend-farming

---

## Demo Credentials
| Role    | Email               | Password  |
|---------|---------------------|-----------|
| Farmer  | ravi@farm.com       | password  |
| Farmer  | lakshmi@farm.com    | password  |
| Visitor | arjun@user.com      | password  |
| Admin   | admin@weekendfarming.com | password |

---

## Folder Structure
```
weekend-farming/
├── index.php              # Home page
├── register.php           # Registration
├── login.php              # Login
├── discover.php           # Discover farms + map
├── activities.php         # Browse activities
├── activity-detail.php    # Activity detail + booking
├── farm-detail.php        # Farm profile page
├── dashboard.php          # User dashboard + bookings
├── farmer-dashboard.php   # Farmer dashboard + approvals
├── add-farm.php           # Farmer: add farm
├── add-activity.php       # Farmer: add activity
├── navigate.php           # Google Maps directions to farm
├── feedback.php           # Post-visit feedback & data
├── stories.php            # Public stories + farmer challenges data
├── notifications.php      # Notification center
├── profile.php            # User profile management
├── my-bookings.php        # Bookings redirect
│
├── includes/
│   ├── config.php         # DB config + helper functions
│   ├── header.php         # Navbar + HTML head
│   └── footer.php         # Footer + scripts
│
├── php/
│   ├── logout.php         # Session destroy + redirect
│   └── cancel-booking.php # Cancel pending booking
│
├── css/
│   └── style.css          # Main stylesheet
│
├── js/
│   └── main.js            # Frontend JS + maps helpers
│
├── images/                # Uploaded farm/activity images
│   └── README.txt
│
└── sql/
    └── weekend_farming.sql  # Full database schema + demo data
```

---

## Workflow
```
1. VISITOR registers → logs in
2. Discovers farms on Discover page (with map)
3. Clicks activity → views detail → books slot
4. FARMER receives notification → goes to dashboard
5. Farmer reviews booking → Approves or Rejects
6. VISITOR gets notification of approval/rejection
7. If APPROVED: visitor sees "Navigate" button
8. Google Maps shows directions from visitor to farm
9. Visitor travels, participates in activity
10. After activity (marked completed): visitor submits feedback
11. Feedback published → shows on Stories page
12. Farmer struggles data collected and visualized on Stories page
```

---

## Academic Details
- **Project Title:** Weekend Farming
- **Domain:** Web Development / AgriTech
- **Stack:** LAMP (Linux/Windows, Apache, MySQL, PHP)
- **APIs Used:** Google Maps JavaScript API, Directions API
- **Built with Bootstrap 5.3 + PHP 8 + MySQL**

---

## Developer Notes
- Replace `YOUR_GOOGLE_MAPS_API_KEY_HERE` with a real API key for maps to work
- All passwords in demo data are hashed using bcrypt (PHP password_hash)
- The platform is designed for educational and awareness purposes
- Feedback data collected helps document real farmer struggles for research

---
© 2025 Weekend Farming — Final Year Project
