<?php

class MethodExecutionException extends Exception {}
class CommandExecutionException extends Exception {}


require_once './lib/nusoap.php';
require_once '../includes/ws-constants.php';
require_once '../includes/ws-authenticate-jwt-token.php';

$lServerName = $_SERVER['SERVER_NAME'];


$lDocumentationURL = "http://{$lServerName}/webservices/soap/docs/soap-services.html";


$lSOAPWebService = new soap_server();


$lSOAPWebService->configureWSDL('echowsdl', 'urn:echowsdl');


$lSOAPWebService->register(
    'echoMessage',                     
    array('message' => 'xsd:string'),  
    array('return' => 'tns:EchoMessageResponse'),   
    'urn:echowsdl',                    
    'urn:echowsdl#echoMessage',        
    'rpc',                             
    'encoded',                         
    "Echoes the provided message back to the caller. For detailed documentation, visit: {$lDocumentationURL}"
);


$lSOAPWebService->wsdl->addComplexType(
    'EchoMessageResponse',
    'complexType',
    'struct',
    'all',
    '',
    array(
        'message' => array('name' => 'message', 'type' => 'xsd:string'),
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








function echoMessage($pMessage) {

    try {
        
        require_once '../../includes/constants.php';
        require_once '../../classes/EncodingHandler.php';
        require_once '../../classes/SQLQueryHandler.php';
        require_once '../../classes/LogHandler.php';

        $SQLQueryHandler = new SQLQueryHandler(0);
        $lSecurityLevel = $SQLQueryHandler->getSecurityLevelFromDB();
        $LogHandler = new LogHandler($lSecurityLevel);
        $Encoder = new EncodingHandler();

        
        authenticateRequest($lSecurityLevel);

        
        $lRestrictInput = $lSecurityLevel >= SECURITY_LEVEL_SECURE;
        $lEncodeText = $lRestrictInput;

        
        $lMessage = $lEncodeText ? $Encoder->encodeForHTML($pMessage) : $pMessage;

        
        $lCommand = $lRestrictInput
            ? escapeshellcmd("echo " . escapeshellarg($pMessage))
            : "echo $pMessage";

        
        $lOutput = shell_exec($lCommand);
        if ($lOutput === null) {
            throw new CommandExecutionException("Command execution failed.");
        }

        
        $lTimestamp = date(DATE_TIME_FORMAT);

        
        $lResponse = array(
            'message' => $lMessage,
            'command' => $lCommand,
            'securityLevel' => $lSecurityLevel,
            'timestamp' => $lTimestamp,
            'output' => $lOutput
        );

        $LogHandler->writeToLog("Executed echo on: $lMessage");

        return $lResponse; 

    } catch (Exception $e) {
        $lMessage = "Error executing method echoMessage in webservice ws-echo.php: " . $e->getMessage();
        throw new MethodExecutionException($lMessage);
    }
}


try {
    
    $lSOAPWebService->service(file_get_contents("php://input"));
} catch (Exception $e) {
    
    $lSOAPWebService->fault('Server', "SOAP Service Error: " . htmlspecialchars($e->getMessage()));
}

?>
