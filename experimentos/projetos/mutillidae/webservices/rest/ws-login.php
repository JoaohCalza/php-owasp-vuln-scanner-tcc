<?php

require_once '../../includes/constants.php';
require_once '../../classes/JWT.php';
require_once '../../classes/SQLQueryHandler.php';
require_once '../includes/ws-constants.php';


$lSQLQueryHandler = new SQLQueryHandler(0);


if (!in_array(CORS_REQUEST_ORIGIN, CORS_TRUSTED_ORIGINS)) {
    http_response_code(RESPONSE_CODE_NOT_FOUND);
    echo json_encode(["error" => "Origin not allowed."]);
    exit();
}


header(CORS_ACCESS_CONTROL_ALLOW_ORIGIN);
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header(CONTENT_TYPE_JSON);


if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header(CORS_ACCESS_CONTROL_ALLOW_ORIGIN);
    header(CORS_ACCESS_CONTROL_MAX_AGE);
    http_response_code(RESPONSE_CODE_NO_CONTENT);
    exit();
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(RESPONSE_CODE_METHOD_NOT_ALLOWED);
    echo json_encode(["error" => "Method not allowed. Use POST."]);
    exit();
}


$lData = json_decode(file_get_contents('php://input'), true);
$lClientId = $lData['client_id'] ?? null;
$lClientSecret = $lData['client_secret'] ?? null;
$lAudience = $lData['audience'] ?? null;


if (!isset($lClientId) || !preg_match('/^[a-f0-9]{32}$/', $lClientId)) {
    http_response_code(RESPONSE_CODE_BAD_REQUEST);
    echo json_encode(["error" => "Invalid Client ID format."]);
    exit();
}

if (!isset($lClientSecret) || !preg_match('/^[a-f0-9]{64}$/', $lClientSecret)) {
    http_response_code(RESPONSE_CODE_BAD_REQUEST);
    echo json_encode(["error" => "Invalid Client Secret format."]);
    exit();
}

if (!isset($lAudience) || !filter_var($lAudience, FILTER_VALIDATE_URL)) {
    http_response_code(RESPONSE_CODE_BAD_REQUEST);
    echo json_encode(["error" => "Invalid Audience format."]);
    exit();
}


if (!in_array($lAudience, JWT_VALID_AUDIENCES)) {
    http_response_code(RESPONSE_CODE_NOT_FOUND);
    echo json_encode(["error" => "Invalid audience specified."]);
    exit();
}


session_start();
$lFailedAttemptsKey = "failed_attempts_" . $_SERVER['REMOTE_ADDR'];
if (!isset($_SESSION[$lFailedAttemptsKey])) {
    $_SESSION[$lFailedAttemptsKey] = 0;
}


if ($_SESSION[$lFailedAttemptsKey] >= MAX_FAILED_ATTEMPTS) {
    http_response_code(RESPONSE_CODE_TOO_MANY_REQUESTS);
    echo json_encode(["error" => "Too many failed attempts. Please try again later."]);
    exit();
}


$lIsValid = $lSQLQueryHandler->authenticateByClientCredentials($lClientId, $lClientSecret);
if (!$lIsValid) {
    $_SESSION[$lFailedAttemptsKey]++;
    http_response_code(RESPONSE_CODE_UNAUTHORIZED);
    echo json_encode(["error" => "Authentication failed."]);
    exit();
} else {
    
    $_SESSION[$lFailedAttemptsKey] = 0;
}


$lPayload = [
    'iss' => JWT_BASE_URL,                      
    'aud' => $lAudience,                    
    'iat' => time(),                        
    'nbf' => time(),                        
    'exp' => time() + JWT_EXPIRATION_TIME,  
    'sub' => $lClientId,                    
    'scope' => 'execute:method',            
    'jti' => bin2hex(random_bytes(16))      
];


$lJwt = JWT::encode($lPayload, JWT_SECRET_KEY, JWT_EXPECTED_ALGORITHM); 


http_response_code(RESPONSE_CODE_OK);
echo json_encode([
    'access_token' => $lJwt,
    'token_type' => 'bearer',
    'expires_in' => JWT_EXPIRATION_TIME,
    'timestamp' => date(DATE_TIME_FORMAT)
]);

?>
