<?php

//* Login of a remote user (System > Remote Users) with the functions the examples use
$username = 'admin';
$password = 'admin1234';

//* URL of the SOAP endpoint of the ISPConfig panel
$soap_location = 'https://192.168.1.100:8080/remote/index.php';
$soap_uri = 'https://192.168.1.100:8080/remote/';

//* false accepts a self-signed certificate of the panel
$verify_ssl = true;

$soap_options = array(
	'location' => $soap_location,
	'uri' => $soap_uri,
	'trace' => 1,
	'exceptions' => 1
);
if(!$verify_ssl) {
	$soap_options['stream_context'] = stream_context_create(array('ssl' => array('verify_peer' => false, 'verify_peer_name' => false)));
}
