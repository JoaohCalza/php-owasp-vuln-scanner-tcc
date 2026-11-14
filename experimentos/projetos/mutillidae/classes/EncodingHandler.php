<?php

class EncodingHandler {

    


    protected const cHTML = "HTML";
    protected const cXML = "XML";
    protected const cLDAP = "LDAP";
    protected const cCSS = "CSS";
    protected const cJS = "JS";
    protected const cURL = "URL";

    protected const cBACKSLASH = "\\";
    protected const cPERCENT = "%";
    protected const cJAVASCRIPTHEXENCPREFIX = "\\x";
    protected const cXMLHEXENCPREFIX = "&#x";
    protected const cSEMICOLON = ";";

    


    public function __construct(){

    }

    



    


    private function encode( $pString, $pType) {
        
        if (!is_string($pString) || empty($pString)) {
            return ""; 
        }

         $lStrLen = strlen($pString);
         $lEncodedString = "";
        
        for ($i = 0; $i < $lStrLen; $i++){
            if (ctype_alnum($pString[$i])) {
                $lEncodedString .= $pString[$i];
            } else {
                
                switch ($pType) {
                    case self::cHTML:
                    case self::cXML:
                        $lEncodedString .= self::cXMLHEXENCPREFIX . strval(bin2hex($pString[$i])) . self::cSEMICOLON;
                        break;
                    case self::cURL:
                        $lEncodedString .= self::cPERCENT . strval(bin2hex($pString[$i]));
                        break;
                    case self::cCSS:
                    case self::cLDAP:
                        $lEncodedString .= self::cBACKSLASH . strval(bin2hex($pString[$i]));
                        break;
                    case self::cJS:
                        $lEncodedString .= self::cJAVASCRIPTHEXENCPREFIX . strval(bin2hex($pString[$i]));
                        break;
                    default:
                        
                        throw new Exception("Unsupported encoding type: $pType");
                }
            }
        }

        return $lEncodedString;
    }

    public function encodeForLDAP( $pString) {
        return $this->encode($pString, self::cLDAP);
    }

    public function encodeForCSS( $pString) {
        return $this->encode($pString, self::cCSS);
    }

    public function encodeForHTML( $pString) {
        return $this->encode($pString, self::cHTML);
    }

    public function encodeForXML( $pString) {
        return $this->encode($pString, self::cXML);
    }

    public function encodeForXPath( $pString) {
        return $this->encode($pString, self::cXML);
    }

    public function encodeForJavaScript( $pString) {
        return $this->encode($pString, self::cJS);
    }

    public function encodeForURL( $pString) {
        return $this->encode($pString, self::cURL);
    }

}
