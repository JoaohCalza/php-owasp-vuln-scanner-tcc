<?php


class CommandExecutionException extends Exception {}
class ValidationException extends Exception {}
class LookupException extends Exception {}


require_once './lib/nusoap.php';
require_once '../includes/ws-constants.php';

$lServerName = $_SERVER['SERVER_NAME'];


$lDocumentationURL = "http://{$lServerName}/webservices/soap/docs/soap-services.html";


$lSOAPWebService = new soap_server();


$lSOAPWebService->configureWSDL('commandinjwsdl', 'urn:commandinjwsdl');


$lSOAPWebService->register(
    'lookupDNS',                           
    array('targetHost' => 'xsd:string'),   
    array('return' => 'tns:LookupDNSResponse'),  
    'urn:commandinjwsdl',                  
    'urn:commandinjwsdl#lookupDNS',        
    'rpc',                                 
    'encoded',                             
    "Executes a DNS lookup for the specified host and returns the result."
);


$lSOAPWebService->wsdl->addComplexType(
    'LookupDNSResponse',
    'complexType',
    'struct',
    'all',
    '',
    array(
        'host' => array('name' => 'host', 'type' => 'xsd:string'),
        'command' => array('name' => 'command', 'type' => 'xsd:string'),
        'securityLevel' => array('name' => 'securityLevel', 'type' => 'xsd:string'),
        'timestamp' => array('name' => 'timestamp', 'type' => 'xsd:string'),
        'output' => array('name' => 'output', 'type' => 'xsd:string')
    )
);








function authenticateRequest($lSecurityLevel) {

    
    header(CORS_ACCESS_CONTROL_ALLOW_ORIGIN);
    header('Access-Control-Allow-Methods: POST, OPTIONS'); 
    header('Access-Control-Allow-Headers: Content-Type, Authorization'); 
    header('Access-Control-Expose-Headers: Authorization'); 
    header(CONTENT_TYPE_XML); 

    
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        header(CORS_ACCESS_CONTROL_MAX_AGE); 
        http_response_code(RESPONSE_CODE_NO_CONTENT); 
        exit();
    }

    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(RESPONSE_CODE_METHOD_NOT_ALLOWED);
        header(CONTENT_TYPE_XML);
        echo ERROR_MESSAGE_METHOD_NOT_ALLOWED;
        exit();
    }

    
    require_once '../includes/ws-authenticate-jwt-token.php';

    
    if ($lSecurityLevel >= SECURITY_LEVEL_MEDIUM) {
        try {
            $lDecodedToken = authenticateJWTToken(); 
        } catch (InvalidTokenException $e) {
            http_response_code(RESPONSE_CODE_UNAUTHORIZED);
            header(CONTENT_TYPE_XML);
            echo ERROR_MESSAGE_UNAUTHORIZED_PREFIX . 'Unauthorized: ' . htmlspecialchars($e->getMessage()) . ERROR_MESSAGE_UNAUTHORIZED_SUFFIX;
            exit();
        }
    }
}








function lookupDNS($pTargetHost) {

    
    require_once '../../includes/constants.php';
    require_once '../../classes/LogHandler.php';
    require_once '../../classes/EncodingHandler.php';
    require_once '../../classes/SQLQueryHandler.php';

    try {
        
        $SQLQueryHandler = new SQLQueryHandler(0);
        $lSecurityLevel = $SQLQueryHandler->getSecurityLevelFromDB();
        $LogHandler = new LogHandler($lSecurityLevel);
        $Encoder = new EncodingHandler();

        
        authenticateRequest($lSecurityLevel);

        
        $lEncodeText = ($lSecurityLevel >= SECURITY_LEVEL_SECURE);
        $lRestrictInput = $lEncodeText;

        if ($lRestrictInput) {
            $lTargetHostValidated = preg_match(IPV4_REGEX_PATTERN, $pTargetHost) ||
                                    preg_match(DOMAIN_NAME_REGEX_PATTERN, $pTargetHost) ||
                                    preg_match(IPV6_REGEX_PATTERN, $pTargetHost);
            if (!$lTargetHostValidated) {
                throw new ValidationException("Invalid target host: " . $pTargetHost);
            }
        }

        
        $lTargetHost = $lEncodeText
            ? $Encoder->encodeForHTML($pTargetHost)
            : $pTargetHost;

        
        $lCommand = $lRestrictInput
            ? escapeshellcmd("nslookup " . escapeshellarg($pTargetHost))
            : "nslookup $pTargetHost";

        
        $lOutput = shell_exec($lCommand);
        if ($lOutput === null) {
            throw new CommandExecutionException("Command execution failed.");
        }

        
        $lTimestamp = date(DATE_TIME_FORMAT);

        
        $response = array(
            'host' => $lTargetHost,
            'command' => $lCommand,
            'securityLevel' => $lSecurityLevel,
            'timestamp' => $lTimestamp,
            'output' => $lOutput
        );

        $LogHandler->writeToLog("Executed nslookup on: $lTargetHost");

        return $response; 

    } catch (Exception $e) {
        throw new LookupException("Error in method lookupDNS: " . $e->getMessage());
    }
}

try {
    
    $lSOAPWebService->service(file_get_contents("php://input"));
} catch (Exception $e) {
    
    $lSOAPWebService->fault('Server', "SOAP Service Error: " . htmlspecialchars($e->getMessage()));
}

?>
