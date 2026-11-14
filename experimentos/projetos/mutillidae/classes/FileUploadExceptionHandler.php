<?php
class FileUploadExceptionHandler extends Exception{
	
	










	const UPLOAD_ERR_TYPE = 1009;
	const UPLOAD_ERR_SIZE = 1010;
	
    public function __construct($pUploadErrorCode) {
        $lMessage = $this->codeToMessage($pUploadErrorCode);
        parent::__construct($lMessage, $pUploadErrorCode);
    }

    private function codeToMessage($pUploadErrorCode){
        switch ($pUploadErrorCode) {
            case UPLOAD_ERR_INI_SIZE:
                $lMessage = "The uploaded file exceeds the upload_max_filesize directive in php.ini";
                break;
            case UPLOAD_ERR_FORM_SIZE:
                $lMessage = "The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form";
                break;
            case UPLOAD_ERR_PARTIAL:
                $lMessage = "The uploaded file was only partially uploaded";
                break;
            case UPLOAD_ERR_NO_FILE:
                $lMessage = "No file was uploaded";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $lMessage = "Missing a temporary folder";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $lMessage = "Failed to write file to disk";
                break;
            case UPLOAD_ERR_EXTENSION:
                $lMessage = "File upload stopped by extension";
                break;
            case UPLOAD_ERR_TYPE:
                $lMessage = "File upload stopped by extension";
                break;
			case UPLOAD_ERR_TYPE:
                $lMessage = "File upload stopped by extension";
                break;
			case UPLOAD_ERR_SIZE:
                $lMessage = "File upload stopped by extension";
                break;
            default:
                $lMessage = "Unknown upload error";
                break;
        }
        return $lMessage;
    }
    
}
?>