<?php






























require_once '../../includes/constants.php';
require_once '../../classes/SQLQueryHandler.php';
require_once '../includes/ws-constants.php';


$SQLQueryHandler = new SQLQueryHandler(0);


$lSecurityLevel = $SQLQueryHandler->getSecurityLevelFromDB();


try {
    
    header(CORS_ACCESS_CONTROL_ALLOW_ORIGIN);
    header('Access-Control-Allow-Methods: GET, OPTIONS'); 
    header('Access-Control-Allow-Headers: Content-Type, Authorization'); 
    header('Access-Control-Expose-Headers: Authorization'); 
    header(CONTENT_TYPE_JSON);

    
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        header(CORS_ACCESS_CONTROL_MAX_AGE); 
        http_response_code(RESPONSE_CODE_NO_CONTENT);
        exit();
    }

    switch ($lSecurityLevel) {
        default:
        case SECURITY_LEVEL_INSECURE:
            $lRequireAuthentication = false;
            break;
        case SECURITY_LEVEL_MEDIUM:
        case 2:
        case 3:
        case 4:
        case SECURITY_LEVEL_SECURE:
            $lRequireAuthentication = true;
            break;
    }

    
    require_once '../includes/ws-authenticate-jwt-token.php';

    
    if ($lRequireAuthentication) {
        try {
            $lDecodedToken = authenticateJWTToken(); 
        } catch (InvalidTokenException $e) {
            http_response_code(RESPONSE_CODE_UNAUTHORIZED);
            header(CONTENT_TYPE_JSON);
            echo json_encode(['error' => 'Unauthorized', 'details' => $e->getMessage()]);
            exit;
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        
        http_response_code(RESPONSE_CODE_OK); 
        echo json_encode(["code" => RESPONSE_CODE_OK, "status" => "OK", "message" => "Connection succeeded...", 'security-level' => $lSecurityLevel, "timestamp" => date(DATE_TIME_FORMAT)], JSON_PRETTY_PRINT);
    } else {
        
        http_response_code(RESPONSE_CODE_METHOD_NOT_ALLOWED);
        header('Allow: GET, OPTIONS'); 
        echo json_encode(["error" => "Method not allowed. Use GET or OPTIONS request."]);
    }
} catch (Exception $e) {
    
    http_response_code(RESPONSE_CODE_INTERNAL_SERVER_ERROR);
    echo json_encode([
        "error" => "Unable to process the request",
        "details" => $e->getMessage()
    ]);
}
?>
