<?php

//* Login of a remote user (System > Remote Users) with the functions the examples use
$username = 'admin';
$password = 'admin1234';

//* URL of the JSON endpoint of the ISPConfig panel
$json_url = 'https://192.168.1.100:8080/remote/json.php';

//* false accepts a self-signed certificate of the panel
$verify_ssl = true;

/**
 * Calls a function of the remote API with its parameters (named like in the API documentation)
 * and returns the response; stops with the error message of the API on an error.
 */
function remote_call($function, $params) {
	global $json_url, $verify_ssl;

	$curl = curl_init($json_url . '?' . $function);
	curl_setopt($curl, CURLOPT_POST, true);
	curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($params));
	curl_setopt($curl, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
	curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
	if(!$verify_ssl) {
		curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
	}
	$answer = curl_exec($curl);
	if($answer === false) die('Connection error: ' . curl_error($curl) . "\n");

	$data = json_decode($answer, true);
	if(!is_array($data)) die('Invalid answer: ' . $answer . "\n");
	if($data['code'] != 'ok') die('API error: ' . $data['code'] . ': ' . $data['message'] . "\n");
	return $data['response'];
}
