-- Populate room image URLs from the img/ folder
UPDATE rooms SET image_url = '/img/single.jpg' WHERE room_type IN ('Single Room', 'Single Room (Fan)', 'Single Room (Air-conditioned)', 'Short Time - Single');
UPDATE rooms SET image_url = '/img/de%20luxe.jpg' WHERE room_type IN ('De Luxe Room', 'Short Time - Double', 'Short Time - De Luxe');
UPDATE rooms SET image_url = '/img/205%20De%20Luxe.jpg' WHERE room_id = 205;
UPDATE rooms SET image_url = '/img/executive%20suite.jpg' WHERE room_type = 'Executive Suite';
UPDATE rooms SET image_url = '/img/family.jpg' WHERE room_type = 'Family Room';
UPDATE rooms SET image_url = '/img/dormitory.jpg' WHERE room_type = 'Dormitory';
