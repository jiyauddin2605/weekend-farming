-- ============================================================
--  WEEKEND FARMING — Full Database Schema + Demo Data
--  Import this in phpMyAdmin: Database > Import > Choose File
-- ============================================================

CREATE DATABASE IF NOT EXISTS weekend_farming CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE weekend_farming;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS activities;
DROP TABLE IF EXISTS farms;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ── USERS ──────────────────────────────────────────────────
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    role ENUM('user','farmer','admin') DEFAULT 'user',
    profile_pic VARCHAR(255) DEFAULT 'images/default-avatar.png',
    location VARCHAR(200),
    bio TEXT,
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    is_verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── FARMS ──────────────────────────────────────────────────
CREATE TABLE farms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NOT NULL,
    farm_name VARCHAR(150) NOT NULL,
    description TEXT,
    location VARCHAR(255),
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    farm_size VARCHAR(50),
    crops TEXT,
    farm_image VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── ACTIVITIES ─────────────────────────────────────────────
CREATE TABLE activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farm_id INT NOT NULL,
    farmer_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    activity_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    max_slots INT DEFAULT 10,
    available_slots INT DEFAULT 10,
    price DECIMAL(10,2) DEFAULT 0.00,
    activity_type ENUM('planting','harvesting','irrigation','general','livestock') DEFAULT 'general',
    image VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE CASCADE,
    FOREIGN KEY (farmer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── BOOKINGS ───────────────────────────────────────────────
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    activity_id INT NOT NULL,
    farm_id INT NOT NULL,
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending','approved','rejected','completed','cancelled') DEFAULT 'pending',
    number_of_people INT DEFAULT 1,
    special_requests TEXT,
    farmer_note TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE CASCADE
);

-- ── NOTIFICATIONS ──────────────────────────────────────────
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('booking_request','booking_approved','booking_rejected','reminder','feedback','system') DEFAULT 'system',
    is_read TINYINT(1) DEFAULT 0,
    related_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── FEEDBACK / STORIES ─────────────────────────────────────
CREATE TABLE feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    farm_id INT NOT NULL,
    activity_id INT NOT NULL,
    booking_id INT NOT NULL,
    rating INT CHECK (rating BETWEEN 1 AND 5),
    experience TEXT,
    challenges_learned TEXT,
    farmer_struggles TEXT,
    suggestions TEXT,
    is_published TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE CASCADE,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);


-- ══════════════════════════════════════════════════════════
--  DEMO DATA
-- ══════════════════════════════════════════════════════════

-- All passwords = "password" (bcrypt hashed)
INSERT INTO users (full_name, email, phone, password, role, location, bio, latitude, longitude, is_verified) VALUES
('Admin User',      'admin@weekendfarming.com', '0000000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',  'Guntur, AP',     'Platform Administrator', 16.3067, 80.4365, 1),
('Ravi Kumar',      'ravi@farm.com',            '9876543210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'farmer', 'Guntur, AP',     'Organic farmer with 15 years experience growing rice, sugarcane and vegetables using traditional methods passed down from my grandfather.', 16.3200, 80.4500, 1),
('Lakshmi Devi',    'lakshmi@farm.com',         '9876543211', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'farmer', 'Vijayawada, AP', 'Passionate about sustainable farming and teaching city people about the real challenges of agriculture in modern India.', 16.5062, 80.6480, 1),
('Arjun Reddy',     'arjun@user.com',           '9876543212', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',   'Hyderabad, TS',  'City IT professional who loves to learn about farming on weekends. Visited 3 farms so far!', 17.3850, 78.4867, 1),
('Priya Sharma',    'priya@user.com',            '9876543213', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',   'Bangalore, KA',  'Software engineer curious about sustainable food systems and farmer welfare.', 12.9716, 77.5946, 1),
('Suresh Rao',      'suresh@user.com',           '9876543214', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',   'Chennai, TN',    'Teacher who brings students to farms to learn where food comes from.', 13.0827, 80.2707, 1),
('Venkata Naidu',   'venkata@farm.com',          '9876543215', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'farmer', 'Kurnool, AP',    'Cotton and groundnut farmer. My family has farmed this land for 4 generations. I want the world to understand what farmers go through.', 15.8281, 78.0373, 1);


INSERT INTO farms (farmer_id, farm_name, description, location, latitude, longitude, farm_size, crops, is_active) VALUES
(2, 'Ravi Organic Farm',
 'A beautiful 5-acre organic farm growing rice, vegetables and fruits using traditional methods. We use zero chemical fertilizers. Join us to experience traditional Telugu farming — from seed selection to harvest. Learn how we manage water, deal with pests naturally, and why farming is both a livelihood and a way of life.',
 'Guntur, Andhra Pradesh', 16.3200, 80.4500, '5 acres', 'Rice, Sugarcane, Tomatoes, Brinjal, Chillies', 1),

(3, 'Green Earth Farm',
 'An 8-acre sustainable farm in Krishna district practicing integrated pest management and crop rotation. Experience the joy of planting and harvesting while learning about the challenges faced by modern farmers. We grow cotton, pulses and vegetables for local markets — come see where your food really comes from.',
 'Vijayawada, Andhra Pradesh', 16.5062, 80.6480, '8 acres', 'Cotton, Pulses, Groundnut, Maize, Spinach', 1),

(7, 'Naidu Heritage Farm',
 'A 12-acre traditional farm that has been in our family for four generations. We grow cotton and groundnut using methods my great-grandfather used, combined with modern water-saving techniques. Visitors get a deep understanding of the struggles and beauty of dryland farming in Rayalaseema.',
 'Kurnool, Andhra Pradesh', 15.8281, 78.0373, '12 acres', 'Cotton, Groundnut, Jowar, Sunflower', 1);


-- All activities: price = 0.00 (FREE)
INSERT INTO activities (farm_id, farmer_id, title, description, activity_date, start_time, end_time, max_slots, available_slots, price, activity_type) VALUES

(1, 2, 'Rice Planting Experience',
 'Join us for a traditional rice planting session — one of the most iconic farming experiences in Andhra Pradesh. You will learn how paddy seedlings are grown in nurseries, how fields are prepared with ploughing and levelling, and the technique of transplanting young plants by hand into the flooded field. Understand the significance of water management and why this crop is the backbone of Telugu culture and cuisine. Dress for getting muddy — this is real farming!',
 DATE_ADD(CURDATE(), INTERVAL 7 DAY), '07:00:00', '12:00:00', 15, 13, 0.00, 'planting'),

(1, 2, 'Vegetable Harvest Day',
 'Experience the joy of harvesting fresh vegetables straight from the field. You will pick tomatoes, brinjal, chillies and green vegetables while learning about organic pest control, soil health, and how to judge ripeness. Take home a bag of freshly harvested produce as a reminder of your farming day. Learn how small and marginal farmers struggle to get fair prices for their fresh produce at local mandis.',
 DATE_ADD(CURDATE(), INTERVAL 14 DAY), '06:30:00', '11:00:00', 10, 9, 0.00, 'harvesting'),

(2, 3, 'Cotton Field Walk & Picking',
 'Explore our cotton fields and understand the complete cotton cultivation process from seed selection to harvest. Walk through rows of fluffy white cotton bolls and pick cotton by hand — the way millions of Indian farmers do it every season. Learn about Bt cotton, pesticide dependency, the debt trap it creates, and how farmers are working to break free. A deeply educational and eye-opening experience.',
 DATE_ADD(CURDATE(), INTERVAL 5 DAY), '08:00:00', '13:00:00', 12, 10, 0.00, 'general'),

(2, 3, 'Groundnut Farming Workshop',
 'Hands-on groundnut cultivation workshop covering the full growing cycle. Understand soil preparation, seed selection, planting techniques, water management and mechanical harvesting. Help farmers separate pods from plants and learn why groundnut is called the poor man''s protein. Understand how groundnut prices are fixed and why farmers rarely benefit from high market rates.',
 DATE_ADD(CURDATE(), INTERVAL 10 DAY), '07:30:00', '12:30:00', 8, 7, 0.00, 'planting'),

(3, 7, 'Dryland Farming Experience',
 'Visit one of Kurnool''s traditional dryland farms and experience the unique challenges of farming without reliable irrigation. Learn how farmers depend entirely on monsoon rains, how they select drought-resistant varieties, and what happens when the rains fail. Walk through jowar and sunflower fields, understand intercropping systems, and hear first-hand stories about how climate change is destroying farming calendars that worked for generations.',
 DATE_ADD(CURDATE(), INTERVAL 3 DAY), '07:00:00', '13:00:00', 10, 8, 0.00, 'general'),

(3, 7, 'Sunflower Harvest & Oil Making',
 'Join the sunflower harvest and learn the traditional process of extracting groundnut and sunflower oil. See how large mechanical oil expellers work and understand the economics of oilseed farming. Learn why farmers often earn less than the minimum support price and what it means for their families. This activity includes a demonstration of traditional wooden oil extraction (ghani) — a method that is rapidly disappearing.',
 DATE_ADD(CURDATE(), INTERVAL 21 DAY), '08:00:00', '14:00:00', 10, 9, 0.00, 'harvesting');


-- Sample completed bookings for feedback/stories
INSERT INTO bookings (user_id, activity_id, farm_id, status, number_of_people, special_requests, farmer_note, booking_date) VALUES
(4, 1, 1, 'completed', 2, 'First time farming experience', 'Welcome! Bring old clothes. See you at 7 AM at the farm gate.', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(5, 3, 2, 'completed', 1, 'Interested in sustainable farming', 'Great to have you. We will start in the south cotton field.', DATE_SUB(NOW(), INTERVAL 22 DAY)),
(6, 4, 2, 'completed', 3, 'Bringing family including two teenagers', 'Perfect! Kids will love the groundnut picking. Come ready to learn.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(4, 5, 3, 'approved',  1, '', 'Approved! Looking forward to seeing you at our Kurnool farm.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(5, 2, 1, 'pending',   2, 'Would love to see organic farming methods', '', NOW());


-- Demo stories/feedback (is_published=1 means shows on website)
INSERT INTO feedback (user_id, farm_id, activity_id, booking_id, rating, experience, challenges_learned, farmer_struggles, suggestions, is_published) VALUES

(4, 1, 1, 1, 5,
 'Waking up at 5:30 AM to reach Ravi Kumar''s farm by 7 was worth every minute of lost sleep. The moment I stepped into the flooded paddy field and felt the cool mud between my toes, I understood something that no textbook could ever teach. Transplanting rice seedlings looks simple but is incredibly precise — you have to space them exactly right and push them to the right depth while standing in ankle-deep water for hours. By 10 AM my back was aching. I had done maybe 5% of what Ravi''s family does every single day.',
 'I learned the entire paddy transplanting cycle — nursery preparation, field levelling, irrigation scheduling, and row spacing. Ravi showed me how he tests soil moisture by feel, not instruments. He taught me why transplanting by hand gives better yield than mechanical planting for small plots.',
 'Ravi told me that despite a good harvest last season, he barely broke even after paying for seeds, fertilizer, labour and transport. The local mandi agent quoted him 30% below the MSP. He has two daughters whose education he is trying to fund, and he takes a fresh loan every year before planting season. He said: "The city eats our rice and forgets about us after the plate is empty."',
 'Weekend Farming should partner with local restaurants to sell produce directly from these farms at fair prices. The platform could do so much more to connect city consumers directly with farmers.', 1),

(5, 2, 3, 2, 4,
 'I expected the cotton field to look like the pictures in geography textbooks. What I did not expect was the silence — interrupted only by the sound of cotton bolls being pulled from dry brown plants under a burning midday sun. Lakshmi Devi walked me through her entire 3-acre cotton plot explaining every decision she makes — when to spray, when to withhold water, how she identifies bollworm before it spreads. She has a smartphone app that shows weather forecasts and she refreshes it every morning like checking stock prices.',
 'The economics of cotton shocked me. Bt cotton seeds are expensive and need to be bought every year — farmers cannot save seeds. The approved pesticides cost nearly 40% of total input cost. I learned about Integrated Pest Management and how some farmers are trying to reduce chemical dependency through bio-pesticides and crop rotation.',
 'Lakshmi explained that she took a Rs. 1.5 lakh loan at 24% interest from a private moneylender because the bank loan was delayed. Even with a decent harvest, she paid back more than she earned. She said her biggest fear is not drought — it is the debt. "We are farming for the bank, not for ourselves."',
 'It would be helpful to show visitors the complete input-output ledger of a farm season so people understand the economics. Also having post-visit follow-up sessions online would keep the learning going.', 1),

(6, 2, 4, 3, 5,
 'I brought my two teenage kids expecting them to be bored. Within 20 minutes they were knee-deep in the groundnut field, pulling plants from the earth and shaking off clumps of soil to reveal the pods hidden underneath. My 16-year-old son said afterwards: "Dad, I will never complain about the price of peanut butter again." My daughter was moved to tears listening to the farmer explain how she funds her children''s school fees. This single day changed how my family thinks about food, money and people who grow our meals.',
 'We learned groundnut cultivation from land preparation to drying — including the critical step of curing pods after harvest to prevent mould. The farmer showed us how she grades groundnuts manually, separating premium from market quality by sight and feel. We also learned how groundnut haulms (the leaves and stems) are sold as cattle feed — nothing is wasted.',
 'The farmer''s daughter (same age as mine) has topped her school exam but the farmer is worried about college fees next year. A good harvest is not enough — prices fell 20% at the local mandi this year while input costs rose 15%. She showed us her notebook with every expense tracked to the rupee for the last 3 seasons. The numbers are heartbreaking.',
 'Please add a feature where visitors can make optional donations directly to the farmer or sponsor a child''s education. Many of us want to help beyond just spending a day at the farm.', 1);


-- Demo notifications for Arjun (user_id=4)
INSERT INTO notifications (user_id, title, message, type, is_read, related_id, created_at) VALUES

-- Welcome notification
(4, '🌾 Welcome to Weekend Farming!',
 'Hi Arjun! Welcome to Weekend Farming. Browse farms across Andhra Pradesh, book free visits, and start experiencing real agriculture this weekend.',
 'system', 1, NULL, DATE_SUB(NOW(), INTERVAL 30 DAY)),

-- Booking request sent
(4, '✅ Booking Request Sent — Rice Planting Experience',
 'Your booking request for "Rice Planting Experience" at Ravi Organic Farm on ' || '' || ' has been sent to Farmer Ravi Kumar. You will be notified once he approves.',
 'booking_request', 1, 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),

-- Booking approved notification
(4, '✅ Booking APPROVED — Rice Planting Experience',
 'Great news! Farmer Ravi Kumar has APPROVED your booking for "Rice Planting Experience" at Ravi Organic Farm. Date: Check your bookings. Note from farmer: Welcome! Bring old clothes and be at the farm gate by 6:50 AM.',
 'booking_approved', 1, 1, DATE_SUB(NOW(), INTERVAL 14 DAY)),

-- Reminder
(4, '⏰ Reminder — Rice Planting Tomorrow!',
 'Your farm visit for "Rice Planting Experience" is TOMORROW. Remember to bring: old clothes, rubber shoes, hat, water bottle, sunscreen. Farm: Ravi Organic Farm, Guntur. Arrive by 7:00 AM. Use Navigation in your bookings page for directions.',
 'reminder', 1, 1, DATE_SUB(NOW(), INTERVAL 14 DAY)),

-- Feedback request
(4, '💬 Share Your Story — How was the Rice Planting?',
 'You visited Ravi Organic Farm for the Rice Planting Experience. Please share your experience and what you learned about farming challenges. Your story helps raise awareness and encourages others to visit.',
 'feedback', 1, 1, DATE_SUB(NOW(), INTERVAL 13 DAY)),

-- New activity alert
(4, '🌟 New Activity Near You — Dryland Farming, Kurnool',
 'A new farming activity "Dryland Farming Experience" has been listed at Naidu Heritage Farm in Kurnool — just 3 days away! FREE entry. Only 8 slots available. Book now before it fills up.',
 'system', 0, 5, DATE_SUB(NOW(), INTERVAL 1 DAY)),

-- Upcoming booking approved
(4, '✅ Booking APPROVED — Dryland Farming Experience',
 'Farmer Venkata Naidu has approved your booking for "Dryland Farming Experience" at Naidu Heritage Farm. Date: Coming up in 3 days. Note: "Looking forward to seeing you at our Kurnool farm. I will show you everything."',
 'booking_approved', 0, 4, DATE_SUB(NOW(), INTERVAL 2 DAY));


-- Notifications for Ravi Kumar (farmer, user_id=2)
INSERT INTO notifications (user_id, title, message, type, is_read, related_id, created_at) VALUES

(2, '🌾 New Booking Request — Arjun Reddy',
 'Arjun Reddy from Hyderabad has requested 2 slots for "Rice Planting Experience" on next week. Please review and approve or reject from your dashboard.',
 'booking_request', 1, 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),

(2, '🌾 New Booking Request — Priya Sharma',
 'Priya Sharma from Bangalore has requested 2 slots for "Vegetable Harvest Day". Special request: Would love to see organic farming methods. Please review.',
 'booking_request', 0, 5, DATE_SUB(NOW(), INTERVAL 1 HOUR)),

(2, '⭐ New Feedback Received — 5 Stars!',
 'Arjun Reddy has submitted feedback for "Rice Planting Experience". Rating: 5/5 stars. They wrote about the muddy fields, transplanting technique, and the struggles you shared. Their story has been published on the website.',
 'feedback', 1, 1, DATE_SUB(NOW(), INTERVAL 13 DAY)),

(2, '📊 Your Farm Stats This Month',
 'This month: 5 completed visits, 2 pending bookings, 3 published stories. Your farm has a 4.8 average rating. 12 new visitors discovered your farm profile this week!',
 'system', 1, NULL, DATE_SUB(NOW(), INTERVAL 5 DAY));


-- Notifications for Lakshmi Devi (farmer, user_id=3)
INSERT INTO notifications (user_id, title, message, type, is_read, related_id, created_at) VALUES

(3, '🌾 New Booking — Priya Sharma (Cotton Walk)',
 'Priya Sharma has booked the "Cotton Field Walk & Picking" activity. She is interested in sustainable farming. Please approve or reject.',
 'booking_request', 1, 2, DATE_SUB(NOW(), INTERVAL 22 DAY)),

(3, '⭐ New Story Published — 4 Stars from Priya',
 'Priya Sharma published her story about the Cotton Field Walk. She wrote about the economics of Bt cotton and shared your experiences with debt. Very powerful — it has been viewed 34 times!',
 'feedback', 1, 2, DATE_SUB(NOW(), INTERVAL 20 DAY));
