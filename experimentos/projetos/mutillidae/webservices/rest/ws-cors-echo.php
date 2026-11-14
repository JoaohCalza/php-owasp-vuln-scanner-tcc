<?php

    require_once '../includes/ws-constants.php';
    
    class UnsupportedHttpMethodException extends Exception {
        public function __construct($message) {
            parent::__construct($message);
        }
    }

    class UnauthorizedOriginException extends Exception {
        public function __construct($message) {
            parent::__construct($message);
        }
    }

    function generateTransactionID() {
        
        return bin2hex(random_bytes(16)); 
    }

    function populatePOSTSuperGlobal() {
        $lParameters = [];
        parse_str(file_get_contents('php://input'), $lParameters);
        $_POST = $lParameters + $_POST;
    }

    try {
        $lVerb = $_SERVER['REQUEST_METHOD'];
        $lDomain = $_SERVER['SERVER_NAME'];
        $lDomainParts = array_reverse(explode('.', $lDomain));
        $lParentDomain = $lDomainParts[1] . '.' . $lDomainParts[0];
        $lReturnData = true;

        
        $lOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if (!in_array($lOrigin, CORS_TRUSTED_ORIGINS)) {
            throw new UnauthorizedOriginException("Unauthorized Origin: $lOrigin");
        }

        
        if (in_array($lVerb, ["PUT", "PATCH", "DELETE"])) {
            populatePOSTSuperGlobal();
        }

        
        $lMaxAge = $_GET['acma'] ?? $_POST['acma'] ?? 600;

        
        $lMessageReceived = $_GET['message'] ?? $_POST['message'] ?? 'Hello';

        
        $lMethodMessage = '';
        switch ($lVerb) {
            case "OPTIONS":
                $lReturnData = false;
                break;
            case "GET":
                $lMethodMessage = "GET request received";
                break;
            case "POST":
                $lMethodMessage = "POST request processed";
                break;
            case "PUT":
                $lMethodMessage = "PUT request - resource created or updated";
                break;
            case "PATCH":
                $lMethodMessage = "PATCH request - partial update successful";
                break;
            case "DELETE":
                $lMethodMessage = "DELETE request - resource removed";
                break;
            default:
                throw new UnsupportedHttpMethodException("Unsupported HTTP method: $lVerb");
        }

        
        $lMessageText = "Message received: " . $lMessageReceived . ". " . $lMethodMessage . ".";

        
        if ($lVerb == "OPTIONS" ||
            ($_GET['acao'] ?? '') == "True" || ($_POST['acao'] ?? '') == "True") {
            header("Access-Control-Allow-Origin: {$_SERVER['REQUEST_SCHEME']}://{$lParentDomain}");
        }

        if ($lVerb == "OPTIONS" ||
            ($_GET['acam'] ?? '') == "True" || ($_POST['acam'] ?? '') == "True") {
            header("Access-Control-Allow-Methods: OPTIONS, GET, POST, PUT, PATCH, DELETE");
        }

        
        if ($lVerb == "OPTIONS") {
            header("Access-Control-Max-Age: $lMaxAge");
            header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
        }

        
        if ($lReturnData) {
            header(CONTENT_TYPE_JSON);
            echo json_encode([
                "TransactionID" => generateTransactionID(),
                "Message" => $lMessageText,
                "Method" => $lVerb,
                "Parameters" => [
                    "GET" => $_GET,
                    "POST" => $_POST
                ],
                "Max-Age" => $lMaxAge,
                "Timestamp" => date(DATE_TIME_FORMAT)
            ], JSON_PRETTY_PRINT);
        }
    } catch (Exception $e) {
        header(CONTENT_TYPE_JSON);
        header("Access-Control-Allow-Origin: {$_SERVER['REQUEST_SCHEME']}://{$lParentDomain}");
        echo json_encode([
            "TransactionID" => generateTransactionID(),
            "Error" => $e->getMessage(),
            "Method" => $lVerb,
            "Parameters" => [
                "GET" => $_GET,
                "POST" => $_POST
            ],
            "Timestamp" => date(DATE_TIME_FORMAT)
        ], JSON_PRETTY_PRINT);
    }
?>
