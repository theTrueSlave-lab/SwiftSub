-- Fix My-G showing under Airtel - My-G and WTF are GLO exclusive
-- Run this in cPanel phpMyAdmin > SQL tab
-- This ensures Airtel social under Airtel, Glo under Glo, MTN under MTN

-- My-G is GLO only
UPDATE services SET network_or_provider='GLO' WHERE category='data' AND (name LIKE '%My-G%' OR name LIKE '%MY-G%' OR name LIKE '%My G%' OR social_label LIKE '%My-G%' OR social_label LIKE '%My G%' OR social_type='MY_G');
UPDATE services SET network_or_provider='GLO' WHERE category='data' AND (name LIKE '%WTF%' OR social_label LIKE '%WTF%' OR social_type='WTF');

-- Verify - should show only GLO for My-G
SELECT id, network_or_provider, name, selling_price, social_label, social_type FROM services WHERE category='data' AND (name LIKE '%My-G%' OR social_label LIKE '%My-G%' OR social_type='MY_G') ORDER BY network_or_provider;

-- Count per network - My-G should be 0 under Airtel after fix
SELECT network_or_provider, COUNT(*) as my_g_count FROM services WHERE category='data' AND (social_type='MY_G' OR social_label LIKE '%My-G%') GROUP BY network_or_provider;

-- Show all social per network to verify correct mapping
SELECT network_or_provider, COUNT(*) as social_count FROM services WHERE is_social=1 GROUP BY network_or_provider ORDER BY network_or_provider;
