-- ==============================================================================
-- Online Bike Rental Portal - Cloudflare D1 (SQLite) Database Schema & Seed Data
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `admin` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `UserName` TEXT NOT NULL COLLATE NOCASE,
  `Password` TEXT NOT NULL,
  `updationDate` TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `admin` (`id`, `UserName`, `Password`, `updationDate`) VALUES
(1, 'admin', '5c428d8875d2948607f3e3fe134d71b4', '2017-06-18 12:22:38');

-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tblbooking` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `userEmail` TEXT DEFAULT NULL COLLATE NOCASE,
  `VehicleId` INTEGER DEFAULT NULL,
  `FromDate` TEXT DEFAULT NULL,
  `ToDate` TEXT DEFAULT NULL,
  `message` TEXT DEFAULT NULL,
  `Status` INTEGER DEFAULT NULL,
  `PostingDate` TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `tblbooking` (`id`, `userEmail`, `VehicleId`, `FromDate`, `ToDate`, `message`, `Status`, `PostingDate`) VALUES
(1, 'test@gmail.com', 2, '22/06/2017', '25/06/2017', 'Looking forward to riding the Yamaha R15 V4 for weekend trip.', 1, '2017-06-19 20:15:43'),
(2, 'test@gmail.com', 3, '30/06/2017', '02/07/2017', 'Booking KTM Duke 390 for highway tour.', 2, '2017-06-26 20:15:43'),
(3, 'test@gmail.com', 4, '02/07/2017', '07/07/2017', 'Need Bajaj Pulsar NS200 for city commute.', 0, '2017-06-26 21:10:06');

-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tblbrands` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `BrandName` TEXT NOT NULL COLLATE NOCASE,
  `CreationDate` TEXT DEFAULT CURRENT_TIMESTAMP,
  `UpdationDate` TEXT DEFAULT NULL
);

INSERT OR IGNORE INTO `tblbrands` (`id`, `BrandName`, `CreationDate`, `UpdationDate`) VALUES
(1, 'Royal Enfield', '2023-01-01 10:00:00', NULL),
(2, 'Yamaha', '2023-01-01 10:00:00', NULL),
(3, 'KTM', '2023-01-01 10:00:00', NULL),
(4, 'Bajaj', '2023-01-01 10:00:00', NULL),
(5, 'TVS', '2023-01-01 10:00:00', NULL),
(6, 'Honda', '2023-01-01 10:00:00', NULL),
(7, 'Hero', '2023-01-01 10:00:00', NULL),
(8, 'Suzuki', '2023-01-01 10:00:00', NULL),
(9, 'Jawa', '2023-01-01 10:00:00', NULL),
(10, 'Kawasaki', '2023-01-01 10:00:00', NULL);

-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tblcontactusinfo` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Address` TEXT DEFAULT NULL,
  `EmailId` TEXT DEFAULT NULL COLLATE NOCASE,
  `ContactNo` TEXT DEFAULT NULL
);

INSERT OR IGNORE INTO `tblcontactusinfo` (`id`, `Address`, `EmailId`, `ContactNo`) VALUES
(1, 'Near City Center, Indore, MP, India', 'pankaj.dixit9070@gmail.com', '8962121111');

-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tblcontactusquery` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT DEFAULT NULL,
  `EmailId` TEXT DEFAULT NULL COLLATE NOCASE,
  `ContactNumber` TEXT DEFAULT NULL,
  `Message` TEXT DEFAULT NULL,
  `PostingDate` TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` INTEGER DEFAULT NULL
);

INSERT OR IGNORE INTO `tblcontactusquery` (`id`, `name`, `EmailId`, `ContactNumber`, `Message`, `PostingDate`, `status`) VALUES
(1, 'Harry Den', 'webhostingamigo@gmail.com', '8962121111', 'Interested in renting Royal Enfield Classic 350 for a 5-day road trip.', '2017-06-18 10:03:07', 1);

-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tblpages` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `PageName` TEXT DEFAULT NULL,
  `type` TEXT NOT NULL DEFAULT '' COLLATE NOCASE,
  `detail` TEXT NOT NULL
);

INSERT OR IGNORE INTO `tblpages` (`id`, `PageName`, `type`, `detail`) VALUES
(1, 'Terms and Conditions', 'terms', '<p align="justify"><strong>(1) ACCEPTANCE OF TERMS</strong><br><br>Please read these Terms and Conditions carefully before using the Online Bike Rental Portal service. By accessing or using our website and renting a bike, you agree to carry a valid driving license, follow traffic rules, wear a helmet at all times, and return the vehicle in good condition on time.</p>'),
(2, 'Privacy Policy', 'privacy', '<p align="justify">We respect your privacy and protect your personal details including your name, contact number, email address, and booking records. Your information is used strictly to confirm bookings, provide customer support, and improve your bike rental experience.</p>'),
(3, 'About Us', 'aboutus', 'Welcome to Online Bike Rental Portal. We offer a varied and premium fleet of well-maintained Indian motorcycles and scooters, ranging from iconic cruisers like Royal Enfield Classic 350 to high-performance supersport machines like Yamaha R15 V4, KTM Duke 390, and reliable daily commuters like Hero Splendor and Bajaj Pulsar. Every bike in our fleet undergoes strict safety inspections and routine servicing before handover. Our mission is to provide affordable, transparent, and hassle-free self-drive bike rental solutions across India for daily commuters, weekend travelers, and motorcycle enthusiasts.'),
(11, 'FAQs', 'faqs', '<p align="justify"><strong>How do I book a bike?</strong><br>Browse Bike Listing, choose your bike, log in with your customer account, select From Date and To Date, and submit your booking.<br><br><strong>What documents are required?</strong><br>A valid two-wheeler driving license and government-issued photo ID are required at pickup.<br><br><strong>Helmet &amp; Safety:</strong><br>A complimentary ISI-certified helmet is provided with every bike rental.</p>');

-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tblsubscribers` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `SubscriberEmail` TEXT DEFAULT NULL COLLATE NOCASE,
  `PostingDate` TEXT DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `tblsubscribers` (`id`, `SubscriberEmail`, `PostingDate`) VALUES
(1, 'anuj.lpu1@gmail.com', '2017-06-22 16:35:32');

-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tbltestimonial` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `UserEmail` TEXT NOT NULL COLLATE NOCASE,
  `Testimonial` TEXT NOT NULL,
  `PostingDate` TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` INTEGER DEFAULT NULL
);

INSERT OR IGNORE INTO `tbltestimonial` (`id`, `UserEmail`, `Testimonial`, `PostingDate`, `status`) VALUES
(1, 'test@gmail.com', 'This is amazing! Really great bikes for rent at an affordable price. Smooth pickup and well maintained!', '2017-06-18 07:44:31', 1),
(2, 'demo@gmail.com', 'One of the best bike rental portals! 5-Stars from me - Full satisfaction and well-serviced motorcycles.', '2017-06-18 07:46:05', 1);

-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tblusers` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `FullName` TEXT DEFAULT NULL,
  `EmailId` TEXT DEFAULT NULL COLLATE NOCASE,
  `Password` TEXT DEFAULT NULL,
  `ContactNo` TEXT DEFAULT NULL,
  `dob` TEXT DEFAULT NULL,
  `Address` TEXT DEFAULT NULL,
  `City` TEXT DEFAULT NULL,
  `Country` TEXT DEFAULT NULL,
  `RegDate` TEXT DEFAULT CURRENT_TIMESTAMP,
  `UpdationDate` TEXT DEFAULT NULL
);

INSERT OR IGNORE INTO `tblusers` (`id`, `FullName`, `EmailId`, `Password`, `ContactNo`, `dob`, `Address`, `City`, `Country`, `RegDate`, `UpdationDate`) VALUES
(1, 'Harry Den', 'demo@gmail.com', 'f925916e2754e5e03f75dd58a5733251', '2147483647', NULL, NULL, NULL, NULL, '2017-06-17 19:59:27', '2017-06-26 21:02:58'),
(2, 'AK', 'anuj@gmail.com', 'f925916e2754e5e03f75dd58a5733251', '8285703354', NULL, NULL, NULL, NULL, '2017-06-17 20:00:49', '2017-06-26 21:03:09'),
(3, 'Mark K', 'webhostingamigo@gmail.com', 'f09df7868d52e12bba658982dbd79821', '09999857868', '03/02/1990', 'PKL', 'PKL', 'PKL', '2017-06-17 20:01:43', '2017-06-17 21:07:41'),
(4, 'Tom K', 'test@gmail.com', '5c428d8875d2948607f3e3fe134d71b4', '9999857868', '', 'PKL', 'XYZ', 'XYZ', '2017-06-17 20:03:36', '2017-06-26 19:18:14'),
(5, 'Pankaj Dixit', 'pankaj.dixit9070@gmail.com', '5c428d8875d2948607f3e3fe134d71b4', '8962121111', '', 'Indore', 'Indore', 'India', '2026-11-28 10:00:00', NULL);

-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tblvehicles` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `VehiclesTitle` TEXT DEFAULT NULL,
  `VehiclesBrand` INTEGER DEFAULT NULL,
  `VehiclesOverview` TEXT DEFAULT NULL,
  `PricePerDay` INTEGER DEFAULT NULL,
  `FuelType` TEXT DEFAULT NULL COLLATE NOCASE,
  `ModelYear` INTEGER DEFAULT NULL,
  `SeatingCapacity` INTEGER DEFAULT NULL,
  `Vimage1` TEXT DEFAULT NULL,
  `Vimage2` TEXT DEFAULT NULL,
  `Vimage3` TEXT DEFAULT NULL,
  `Vimage4` TEXT DEFAULT NULL,
  `Vimage5` TEXT DEFAULT NULL,
  `AirConditioner` INTEGER DEFAULT NULL,
  `PowerDoorLocks` INTEGER DEFAULT NULL,
  `AntiLockBrakingSystem` INTEGER DEFAULT NULL,
  `BrakeAssist` INTEGER DEFAULT NULL,
  `PowerSteering` INTEGER DEFAULT NULL,
  `DriverAirbag` INTEGER DEFAULT NULL,
  `PassengerAirbag` INTEGER DEFAULT NULL,
  `PowerWindows` INTEGER DEFAULT NULL,
  `CDPlayer` INTEGER DEFAULT NULL,
  `CentralLocking` INTEGER DEFAULT NULL,
  `CrashSensor` INTEGER DEFAULT NULL,
  `LeatherSeats` INTEGER DEFAULT NULL,
  `RegDate` TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `UpdationDate` TEXT DEFAULT NULL
);

INSERT OR IGNORE INTO `tblvehicles` (`id`, `VehiclesTitle`, `VehiclesBrand`, `VehiclesOverview`, `PricePerDay`, `FuelType`, `ModelYear`, `SeatingCapacity`, `Vimage1`, `Vimage2`, `Vimage3`, `Vimage4`, `Vimage5`, `AirConditioner`, `PowerDoorLocks`, `AntiLockBrakingSystem`, `BrakeAssist`, `PowerSteering`, `DriverAirbag`, `PassengerAirbag`, `PowerWindows`, `CDPlayer`, `CentralLocking`, `CrashSensor`, `LeatherSeats`, `RegDate`, `UpdationDate`) VALUES
(1, 'Classic 350', 1, 'The Royal Enfield Classic 350 is a timeless cruiser motorcycle featuring a 349cc air-oil cooled J-series engine, smooth torque, iconic thump, dual-channel ABS, and supreme riding comfort for both city commutes and long highway tours.', 900, 'Petrol', 2023, 2, 'bike_enfield350.jpg', 'bike_enfield350.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-10 10:00:00', '2023-01-15 12:00:00'),
(2, 'YZF R15 V4', 2, 'The Yamaha YZF R15 V4 is a track-bred supersport machine powered by a 155cc liquid-cooled engine with Variable Valve Actuation (VVA), Assist and Slipper Clutch, Quick Shifter, and aerodynamic fairing designed for exhilarating riding.', 850, 'Petrol', 2023, 2, 'bike_r15v4.jpg', 'bike_r15v4.jpg', 'bikes_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-11 11:00:00', '2023-01-15 12:00:00'),
(3, 'Duke 390', 3, 'The KTM 390 Duke breathes pure adrenaline with a punchy 398cc single-cylinder engine, trellis frame, WP Apex suspension, cornering ABS, and Supermoto mode engineered for high performance on twists and city tracks.', 1200, 'Petrol', 2024, 2, 'bike_duke390.jpg', 'bike_duke390.jpg', 'featured-img-3000.jpg', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-12 12:00:00', '2023-01-15 12:00:00'),
(4, 'Pulsar NS200', 4, 'The Bajaj Pulsar NS200 is an aggressive streetfighter equipped with a 199.5cc triple-spark 4-valve DTS-i engine, perimeter frame, dual-channel ABS, and muscular road presence built for pure speed and street agility.', 600, 'Petrol', 2023, 2, 'bike_pulsarns200.jpg', 'bike_pulsarns200.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-13 13:00:00', '2023-01-15 12:00:00'),
(5, 'Apache RTR 160 4V', 5, 'The TVS Apache RTR 160 4V delivers race-tuned fuel injection (RT-Fi) with multiple ride modes (Urban, Rain, Sport), Glide Through Technology (GTT), LED headlamp, and sharp racing dynamics for daily city commute.', 500, 'Petrol', 2023, 2, 'bike_apachertr160.jpg', 'bike_apachertr160.jpg', 'backbikes.jpg', 'front-image.jpg', 'bike_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-14 14:00:00', '2023-01-15 12:00:00'),
(6, 'CB350 Hness', 6, 'The Honda CB350 Hness combines classic retro charm with Japanese refinement, featuring a 348cc engine with Honda Selectable Torque Control (HSTC), assist slipper clutch, dual-channel ABS, and a rich, throaty exhaust note.', 800, 'Petrol', 2023, 2, 'bike_hondacb350.jpg', 'bike_hondacb350.jpg', 'front-image.jpg', 'backbikes.jpg', 'bike_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-15 15:00:00', '2023-01-15 12:00:00'),
(7, 'Splendor Plus XTEC', 7, 'The Hero Splendor Plus XTEC is India most loved, ultra-reliable commuter motorcycle, delivering class-leading mileage (70+ kmpl), digital console with Bluetooth, i3S technology, and utmost economy for day-to-day rides.', 350, 'Petrol', 2023, 2, 'bike_splendorplus.jpg', 'bike_splendorplus.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-16 16:00:00', '2023-01-15 12:00:00'),
(8, 'Gixxer SF 250', 8, 'The Suzuki Gixxer SF 250 features the innovative Suzuki Oil Cooling System (SOCS) with a 249cc fuel-injected engine, aerodynamic clip-on styling, dual-channel ABS, and comfortable sport touring ergonomics.', 750, 'Petrol', 2023, 2, 'bike_gixxersf250.jpg', 'bike_gixxersf250.jpg', 'featured-img-300.jpg', 'front-image.jpg', 'bikes_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-17 17:00:00', '2023-01-15 12:00:00'),
(9, '42 Bobber', 9, 'The Jawa 42 Bobber is an eye-catching modern-classic factory custom motorcycle featuring a chopped rear fender, floating single seat, bar-end mirrors, 334cc liquid-cooled engine, and a low-slung, head-turning posture.', 950, 'Petrol', 2023, 1, 'bike_jawa42.jpg', 'bike_jawa42.jpg', 'bckgrdbike.jpg', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-18 18:00:00', '2023-01-15 12:00:00'),
(10, 'Ninja 300', 10, 'The Kawasaki Ninja 300 is a legendary twin-cylinder supersport motorcycle delivering silky-smooth high-RPM power delivery, Assist and Slipper clutch, race-derived chassis, and razor-sharp highway performance.', 1400, 'Petrol', 2023, 2, 'bike_ninja300.jpg', 'bike_ninja300.jpg', 'bikes_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-19 19:00:00', '2023-01-15 12:00:00');
