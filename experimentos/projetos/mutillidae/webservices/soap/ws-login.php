<?php

require_once './lib/nusoap.php';
require_once '../../classes/SQLQueryHandler.php';
require_once '../../classes/JWT.php';
require_once '../includes/ws-constants.php';

$lServerName = $_SERVER['SERVER_NAME'];


$lDocumentationURL = "http://{$lServerName}/webservices/soap/docs/soap-services.html";


$lSOAPWebService = new soap_server();


$lSOAPWebService->configureWSDL('ws-login', 'urn:ws-login');


$lSOAPWebService->register(
    'login',
    array(
        'client_id' => 'xsd:string',        
        'client_secret' => 'xsd:string',    
        'audience' => 'xsd:string'
    ),
    array('return' => 'xsd:string'),
    'urn:ws-login',
    'urn:ws-login#login',
    'rpc',
    'literal',
    'Authenticates a client and returns a JWT token if successful.'
);


function login($pClientID, $pClientSecret, $pAudience) {
    try {
        
        $SQLQueryHandler = new SQLQueryHandler(SECURITY_LEVEL_INSECURE);
        $lSecurityLevel = $SQLQueryHandler->getSecurityLevelFromDB();
        $SQLQueryHandler->setSecurityLevel($lSecurityLevel);

        
        if (!isset($pClientID) || !preg_match('/^[a-f0-9]{32}$/', $pClientID)) {
            return new soap_fault("ClientError", "", "Invalid Client ID format.");
        }

        if (!isset($pClientSecret) || !preg_match('/^[a-f0-9]{64}$/', $pClientSecret)) {
            return new soap_fault("ClientError", "", "Invalid Client Secret format.");
        }

        if (!isset($pAudience) || !filter_var($pAudience, FILTER_VALIDATE_URL)) {
            return new soap_fault("ClientError", "", "Invalid Audience format.");
        }

        
        if (!in_array($pAudience, JWT_VALID_AUDIENCES)) {
            return new soap_fault("ClientError", "", "Invalid audience specified.");
        }

        
        session_start();
        $lFailedAttemptsKey = "failed_attempts_" . $_SERVER['REMOTE_ADDR'];
        if (!isset($_SESSION[$lFailedAttemptsKey])) {
            $_SESSION[$lFailedAttemptsKey] = 0;
        }

        
        if ($_SESSION[$lFailedAttemptsKey] >= MAX_FAILED_ATTEMPTS) {
            return new soap_fault("ClientError", "", "Too many failed attempts. Please try again later.");
        }

        
        $lIsValid = $SQLQueryHandler->authenticateByClientCredentials($pClientID, $pClientSecret);
        if (!$lIsValid) {
            $_SESSION[$lFailedAttemptsKey]++;
            return new soap_fault("AuthenticationError", "", "Authentication failed.");
        } else {
            
            $_SESSION[$lFailedAttemptsKey] = 0;
        }

        
        $lPayload = [
            'iss' => JWT_BASE_URL,
            'aud' => $pAudience,
            'iat' => time(),
            'nbf' => time(),
            'exp' => time() + JWT_EXPIRATION_TIME,
            'sub' => $pClientID,
            'scope' => 'execute:method',
            'jti' => bin2hex(random_bytes(16))
        ];

        
        $lJwt = JWT::encode($lPayload, JWT_SECRET_KEY, JWT_EXPECTED_ALGORITHM);

        
        $responseXML = "<response>
            <access_token>{$lJwt}</access_token>
            <token_type>bearer</token_type>
            <expires_in>" . JWT_EXPIRATION_TIME . "</expires_in>
            <timestamp>" . date(DATE_TIME_FORMAT) . "</timestamp>
        </response>";

        
        return new soapval('return', 'xsd:any', $responseXML);

    } catch (Exception $e) {
        
        return new soap_fault("ServerError", "", $e->getMessage());
    }
}


$HTTP_RAW_POST_DATA = isset($HTTP_RAW_POST_DATA) ? $HTTP_RAW_POST_DATA : file_get_contents("php://input");
$lSOAPWebService->service($HTTP_RAW_POST_DATA);
?>
