<?php










require_once '../../classes/JWT.php'; 


if (!defined('JWT_SECRET_KEY')) {
    
    define('JWT_SECRET_KEY', getenv('JWT_SECRET_KEY') ?: 'snowman');
}

if (!defined('JWT_EXPECTED_ISSUER')) {
    
    define('JWT_EXPECTED_ISSUER', 'http://mutillidae.localhost');
}

if (!defined('EXPECTED_AUDIENCE')) {
    



    $lAudienceUrl = 'http://' . $_SERVER['HTTP_HOST'] . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    define('EXPECTED_AUDIENCE', $lAudienceUrl);
}




class InvalidTokenException extends Exception {}














function authenticateJWTToken() {
    
    $lAuthHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $lToken = str_replace('Bearer ', '', $lAuthHeader);

    
    if (empty($lToken)) {
        throw new InvalidTokenException("Authentication token required.");
    }

    try {
        
        $lDecodedToken = JWT::decode($lToken, JWT_SECRET_KEY, [JWT_EXPECTED_ALGORITHM]);

        
        if ($lDecodedToken->iss !== JWT_EXPECTED_ISSUER) {
            throw new InvalidTokenException("Invalid token issuer.");
        }

        
        if (is_array($lDecodedToken->aud)) {
            
            if (!in_array(EXPECTED_AUDIENCE, $lDecodedToken->aud)) {
                throw new InvalidTokenException("Invalid token audience. Received: [" . implode(", ", $lDecodedToken->aud) . "]. Expected: " . EXPECTED_AUDIENCE);
            }
        } elseif ($lDecodedToken->aud !== EXPECTED_AUDIENCE) {
            
            throw new InvalidTokenException("Invalid token audience. Received: " . $lDecodedToken->aud . ". Expected: " . EXPECTED_AUDIENCE);
        }

        
        if ($lDecodedToken->exp < time()) {
            throw new InvalidTokenException("Token has expired.");
        }

    } catch (Exception $e) {
        
        throw new InvalidTokenException("Invalid or expired token: " . $e->getMessage());
    }

    
    return $lDecodedToken;
}
?>
