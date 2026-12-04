<?php


header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: OPTIONS,GET,POST,PUT,DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");



$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
//echo $uri;exit;
$uri = explode( '/', $uri );



// all of our endpoints start with /send
// everything else results in a 404 Not Found
//if ($uri[4] !== 'send') {
//	header("HTTP/1.1 404 Not Found");
//	exit();
//}




// the user id is, of course, optional and must be a number:
//$userId = null;
//if (isset($uri[2])) {
//	$userId = (int) $uri[2];
//}

$requestMethod = $_SERVER["REQUEST_METHOD"];

$controller = new SMSController( $requestMethod);
$controller->processRequest();



class SMSController {

	private $requestMethod;

	public function __construct( $requestMethod ) {
		$this->requestMethod = $requestMethod;
	}

	public function processRequest() {
		switch ( $this->requestMethod ) {
			case 'GET':
				$response = null;
				break;
			case 'POST':
				$response = $this->sendMessage();
				break;
			default:
				$response = $this->notFoundResponse();
				break;
		}
		header( $response['status_code_header'] );
		if ( $response['body'] ) {
			echo $response['body'];
		}
	}


	private function sendMessage() {
		$input    = (array) json_decode( file_get_contents( 'php://input' ), true );
		$client   = new SoapClient( "https://sms.tezlabs.com/webservice/service.asmx?wsdl", array(
			'connection_timeout' => 50,
			'encoding'           => 'UTF-8',
			'exceptions'         => true,
			'cache_wsdl'         => WSDL_CACHE_NONE,
			'compression'        => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE,
		) );
		$randomID = time() . rand( 111, 999 );
		$result   = $client->SendSms(
			array(
				'cUserName'     => $input['username'],
				'cPassword'     => $input['password'],
				'cGetid'        => $randomID,
				'nCMessage'     => 1,
				'nTypeSent'     => 1,
				'm_SchedulDate' => null,
				'cDomainname'   => 'tezlabs',
				'cFromNumber'   => '3000610610',
				'cSmsnumber'    => $input['number'],
				'cBody'         => $input['message'],
				'nSpeedsms'     => 0,
				'nPeriodmin'    => 0
			)
		);

		$response['status_code_header'] = 'HTTP/1.1 201 Created';
		$response['body']               = json_encode( $result );

		return $response;
	}


	private function notFoundResponse() {
		$response['status_code_header'] = 'HTTP/1.1 404 Not Found';
		$response['body']               = null;

		return $response;
	}
}