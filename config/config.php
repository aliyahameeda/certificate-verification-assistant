<?php
/**
 * Application configuration
 */
define('APP_NAME', 'Certificate Verification Site Visit Assistant');
define('APP_URL', 'http://localhost/certificate-verification-assistant');
define('GOOGLE_MAPS_API_KEY', getenv('GOOGLE_MAPS_API_KEY') ?: 'YOUR_GOOGLE_MAPS_API_KEY');
define('PETROL_RATE_PER_KM', 0.15); // Cost per km (adjust as needed)
define('AVG_FUEL_CONSUMPTION_L_PER_KM', 0.08); // Litres per km (e.g. ~8L/100km)
session_start();
