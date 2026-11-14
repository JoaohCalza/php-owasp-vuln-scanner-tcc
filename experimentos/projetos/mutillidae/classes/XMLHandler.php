<?php
class XMLHandler {

	
	private $mSecurityLevel = 0;
	private $mXMLDataSourcePath = "";
	private $mSimpleXMLElement = null;

	
	private function doSetSecurityLevel($pSecurityLevel){
		$this->mSecurityLevel = $pSecurityLevel;

		switch ($this->mSecurityLevel){
			case "0": 
			case "1": 
				break;

			case "2":
			case "3":
			case "4":
			case "5": 
				break;
		};
	}

	
	private function doWarpAttributes($attributes) {
		$ret = '';
		foreach($attributes as $a => $b) {
			$ret .= ' '.$a.'="'.$b.'"';
		};
		return $ret;
	}

	
	private function doPrettyPrintXML( SimpleXMLElement $han, $prefix = "") {
		if( count( $han->children() ) < 1 ) {
			return $prefix . "&lt;" . $han->getName() . $this->doWarpAttributes($han->attributes()) . "&gt;" . $han . "&lt;/" . $han->getName() . "&gt;<br />";
		};
		$ret = $prefix . "&lt;" . $han->getName() . $this->doWarpAttributes($han->attributes()) . "&gt;<br />";
		foreach( $han->children() as $key => $child ) {
			$ret .= $this->doPrettyPrintXML($child, $prefix . "    " );
		};
		$ret .= $prefix . "&lt;/" . $han->getName() . "&gt;<br />";
		return $ret;
	}

	private function doParseXMLErrors($lXMLErrors, $lFormat){

		$lLineTerminator = "";
		switch ($lFormat) {
			case "TEXT":$lLineTerminator = "\n";break;
			case "HTML":$lLineTerminator = "<br/>";break;
		}

		foreach ($lXMLErrors as $lXMLError) {

			$lErrorString = $lLineTerminator . $lLineTerminator;

			switch ($lXMLError->level) {
				case LIBXML_ERR_WARNING:$lErrorString .= "Warning ". $lXMLError->code . ": ";break;
				case LIBXML_ERR_ERROR:$lErrorString .= "Error " . $lXMLError->code . ": ";break;
				case LIBXML_ERR_FATAL:$lErrorString .= "Fatal Error " . $lXMLError->code . ": ";break;
			}

			$lErrorString .= trim($lXMLError->message) .
			$lLineTerminator . "  Line: $lXMLError->line" .
			$lLineTerminator . "  Column: $lXMLError->column";

			if ($lXMLError->file) {
				$lErrorString .= $lLineTerminator . "  File: " . $lXMLError->file;
			}

			return $lErrorString;

		}

	}

	
	
	public function __construct($pSecurityLevel){
		libxml_use_internal_errors(TRUE);
		$this->doSetSecurityLevel($pSecurityLevel);
	}

	public function GetDataSourcePath(){
		return $this->mXMLDataSourcePath;
	}

	public function SetDataSource($pDataSourcePath){
		$this->mXMLDataSourcePath = $pDataSourcePath;
		libxml_clear_errors();
		$this->mSimpleXMLElement = simplexml_load_file($this->mXMLDataSourcePath);

		$lXMLErrors = libxml_get_errors();
		if(count($lXMLErrors)){
			$lErrorString = $this->doParseXMLErrors($lXMLErrors, "HTML");
			throw new Exception('XML datasource not loaded. This may be caused by failing to set XML datasource with call to SetDataSourcePath(), reserved XML characters in XML data or malformed XML input. '.$lErrorString);
		}
	}

	public function ExecuteXPATHQuery($pXPathQueryString){

		$lPrettyXML = "";
		$lXMLQueryResults = null;
		if($this->mSimpleXMLElement){
			$lXMLQueryResults = $this->mSimpleXMLElement->xpath($pXPathQueryString);
		}else{
			throw new Exception('XML datasource not parsed using XPath query string '.$pXPathQueryString.'. This may be caused by failing to set XML datasource with call to SetDataSourcePath().');
		}

		foreach ($lXMLQueryResults as $lXMLQueryResult) {
			$lPrettyXML .= $this->doPrettyPrintXML($lXMLQueryResult);
		}

		return $lPrettyXML;

	}

}
?>
