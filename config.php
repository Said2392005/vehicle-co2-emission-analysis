<?php
/**
 * Configuration File for Vehicle Emission Assessment System
 * Enterprise-Grade Web Application
 */

// ============================================================================
// 1. DATABASE CONFIGURATION
// ============================================================================

define('DB_HOST', 'localhost');          // Database host
define('DB_PORT', 3306);                 // Database port
define('DB_USER', 'root');               // Database user
define('DB_PASS', 'your_password_here'); // Database password - CHANGE THIS!
define('DB_NAME', 'emission_assessment'); // Database name

// ============================================================================
// 2. APPLICATION SETTINGS
// ============================================================================

define('APP_NAME', 'Vehicle Emission Assessment System');
define('APP_VERSION', '2.0');
define('APP_ENV', 'production'); // 'development' or 'production'

// ============================================================================
// 3. SECURITY SETTINGS
// ============================================================================

define('SESSION_TIMEOUT', 3600);        // Session timeout in seconds (1 hour)
define('SESSION_NAME', 'emission_sess');
define('CSRF_TOKEN_LENGTH', 32);

// Password requirements
define('MIN_PASSWORD_LENGTH', 8);
define('REQUIRE_SPECIAL_CHARS', true);
define('REQUIRE_NUMBERS', true);
define('REQUIRE_UPPERCASE', true);

// ============================================================================
// 4. FILE UPLOAD SETTINGS
// ============================================================================

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('REPORT_DIR', __DIR__ . '/reports/');
define('MAX_UPLOAD_SIZE', 50000000); // 50MB in bytes
define('ALLOWED_FILE_TYPES', ['pdf', 'txt', 'csv', 'jpg', 'png', 'doc', 'docx']);

// ============================================================================
// 5. ML API CONFIGURATION (Python Service)
// ============================================================================

define('ML_API_URL', 'http://localhost:5000');      // Python Flask API endpoint
define('ML_API_PREDICT_ENDPOINT', '/api/predict');  // Prediction endpoint
define('ML_API_TIMEOUT', 10);                        // API timeout in seconds

// ============================================================================
// 6. COMPLIANCE STANDARDS THRESHOLDS
// ============================================================================

define('COMPLIANCE_STANDARDS', [
    'CARB_Canada' => [
        'name' => 'Canada CARB Standard',
        'threshold' => 200,
        'unit' => 'g/km',
        'description' => 'Canadian emission standard'
    ],
    'EU6d' => [
        'name' => 'Europe EU6d Standard',
        'threshold' => 250,
        'unit' => 'g/km',
        'description' => 'European emission standard'
    ],
    'EPA_USA' => [
        'name' => 'USA EPA Standard',
        'threshold_low' => 250,
        'threshold_high' => 300,
        'unit' => 'g/km',
        'description' => 'USA EPA emission range'
    ]
]);

// ============================================================================
// 7. RISK CLASSIFICATION THRESHOLDS
// ============================================================================

define('RISK_THRESHOLDS', [
    'Low' => [
        'min' => 0,
        'max' => 200,
        'color' => '#27ae60',
        'icon' => '🟢'
    ],
    'Moderate' => [
        'min' => 200,
        'max' => 300,
        'color' => '#f39c12',
        'icon' => '🟡'
    ],
    'High' => [
        'min' => 300,
        'max' => 9999,
        'color' => '#e74c3c',
        'icon' => '🔴'
    ]
]);

// ============================================================================
// 8. PAGINATION & DISPLAY SETTINGS
// ============================================================================

define('RESULTS_PER_PAGE', 20);
define('MAX_HISTORY_DAYS', 365);
define('CHART_MAX_POINTS', 100);

// ============================================================================
// 9. EMAIL CONFIGURATION (Optional)
// ============================================================================

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your_email@gmail.com');
define('SMTP_PASS', 'your_app_password');
define('MAIL_FROM', 'noreply@emission-lab.local');
define('MAIL_FROM_NAME', 'Emission Assessment System');

// ============================================================================
// 10. LOGGING CONFIGURATION
// ============================================================================

define('LOG_DIR', __DIR__ . '/logs/');
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR
define('LOG_ERRORS', true);
define('LOG_TO_FILE', true);

// ============================================================================
// 11. API DOCUMENTATION ENDPOINTS
// ============================================================================

define('API_DOCS_URL', '/php_app/api/docs');
define('API_KEY_HEADER', 'X-API-Key');

// ============================================================================
// 12. FEATURE FLAGS
// ============================================================================

define('FEATURE_PDF_REPORTS', true);
define('FEATURE_EMAIL_REPORTS', true);
define('FEATURE_DATA_EXPORT', true);
define('FEATURE_BULK_IMPORT', true);
define('FEATURE_ADVANCED_ANALYTICS', true);
define('FEATURE_COMPLIANCE_ALERTS', true);

// ============================================================================
// 13. TIMEZONE SETTINGS
// ============================================================================

date_default_timezone_set('America/Toronto'); // Change to your timezone

// ============================================================================
// 14. ERROR & LOGGING CONSTANTS
// ============================================================================

define('DEBUG_MODE', APP_ENV === 'development');

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
}

// ============================================================================
// 15. APPLICATION PATHS
// ============================================================================

define('APP_ROOT', dirname(__DIR__));
define('PHP_APP_ROOT', __DIR__);
define('CLASSES_DIR', __DIR__ . '/classes/');
define('PAGES_DIR', __DIR__ . '/pages/');
define('CONFIG_DIR', __DIR__ . '/config/');

// ============================================================================
// Helper Functions
// ============================================================================

/**
 * Get configuration value
 */
function config($key, $default = null) {
    $configs = [
        'db.host' => DB_HOST,
        'db.user' => DB_USER,
        'db.pass' => DB_PASS,
        'db.name' => DB_NAME,
        'app.name' => APP_NAME,
        'app.version' => APP_VERSION,
    ];
    
    return $configs[$key] ?? $default;
}

/**
 * Get classified risk with color and icon
 */
function getRiskClassification($co2_value) {
    foreach (RISK_THRESHOLDS as $risk => $threshold) {
        if ($co2_value >= $threshold['min'] && $co2_value <= $threshold['max']) {
            return [
                'risk' => $risk,
                'color' => $threshold['color'],
                'icon' => $threshold['icon'],
                'min' => $threshold['min'],
                'max' => $threshold['max']
            ];
        }
    }
    return RISK_THRESHOLDS['High']; // Default to High if out of range
}

/**
 * Check if value meets compliance standard
 */
function isCompliant($co2_value, $standard) {
    if (!isset(COMPLIANCE_STANDARDS[$standard])) {
        return null;
    }
    
    $standard_info = COMPLIANCE_STANDARDS[$standard];
    
    if (isset($standard_info['threshold'])) {
        return $co2_value < $standard_info['threshold'];
    } elseif (isset($standard_info['threshold_low']) && isset($standard_info['threshold_high'])) {
        return $co2_value >= $standard_info['threshold_low'] && $co2_value <= $standard_info['threshold_high'];
    }
    
    return null;
}

// ============================================================================
// End of Configuration File
// ============================================================================
