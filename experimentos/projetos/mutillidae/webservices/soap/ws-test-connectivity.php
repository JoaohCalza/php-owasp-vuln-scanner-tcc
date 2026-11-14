<?php

class TestConnectionException extends Exception {
    public $faultcode;
    public $detail;

    public function __construct($message, $faultcode = 'Server', $detail = null) {
        parent::__construct($message);
        $this->faultcode = $faultcode;
        $this->detail = $detail;
    }
}


require_once './lib/nusoap.php';
require_once '../includes/ws-constants.php';
require_once '../includes/ws-authenticate-jwt-token.php';

$lServerName = $_SERVER['SERVER_NAME'];


$lDocumentationURL = "http://{$lServerName}/webservices/soap/docs/soap-services.html";


$lSOAPWebService = new soap_server();


$lSOAPWebService->configureWSDL('connectivitywsdl', 'urn:connectivitywsdl');


$lSOAPWebService->register(
    'testConnectivity',                
    array(),                           
    array('return' => 'tns:TestConnectivityResponse'),   
    'urn:connectivitywsdl',            
    'urn:connectivitywsdl#testConnectivity', 
    'rpc',                             
    'encoded',                         
    "Returns a simple message to confirm connectivity. For detailed documentation, visit: {$lDocumentationURL}"
);


$lSOAPWebService->wsdl->addComplexType(
    'TestConnectivityResponse',
    'complexType',
    'struct',
    'all',
    '',
    array(
        'successMessage' => array('name' => 'successMessage', 'type' => 'xsd:string'),
        'securityLevel' => array('name' => 'securityLevel', 'type' => 'xsd:string'),
        'timestamp' => array('name' => 'timestamp', 'type' => 'xsd:string')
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







function testConnectivity() {
    try {
        
        require_once '../../includes/constants.php';
        require_once '../../classes/SQLQueryHandler.php';

        $SQLQueryHandler = new SQLQueryHandler(SECURITY_LEVEL_INSECURE);
        $lSecurityLevel = $SQLQueryHandler->getSecurityLevelFromDB();

        
        authenticateRequest($lSecurityLevel);

        
        $lTimestamp = date(DATE_TIME_FORMAT);

        
        return array(
            'successMessage' => 'Connection successful...',
            'securityLevel' => $lSecurityLevel,
            'timestamp' => $lTimestamp
        );

    } catch (Exception $e) {
        
        throw new TestConnectionException(
            "Error executing method testConnectivity in webservice ws-connectivity.php: " . $e->getMessage(),
            'Server',
            array('method' => 'testConnectivity', 'details' => $e->getMessage())
        );
    }
}


try {
    
    $lSOAPWebService->service(file_get_contents("php://input"));
} catch (TestConnectionException $e) {
    
    $detail = $e->detail ? json_encode($e->detail) : null;
    $lSOAPWebService->fault($e->faultcode, $e->getMessage(), '', $detail);
} catch (Exception $e) {
    
    $lSOAPWebService->fault('Server', "Unexpected SOAP Service Error: " . $e->getMessage());
}
?>
