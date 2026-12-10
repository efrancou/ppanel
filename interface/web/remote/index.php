<?php

define('REMOTE_API_CALL', true);

require_once '../../lib/config.inc.php';
$conf['start_session'] = false;
require_once '../../lib/app.inc.php';

if($conf['demo_mode'] == true) $app->error('This function is disabled in demo mode.');

$app->load('remoting_handler_base,soap_handler,getconf');

$security_config = $app->getconf->get_security_config('permissions');
if($security_config['remote_api_allowed'] != 'yes') die('Remote API is disabled in security settings.');

$server = new SoapServer(null, array('uri' => $_SERVER['REQUEST_URI']));
$body = ISPConfigRemotingHandlerBase::read_request_body();
//* SoapServer unpacks compressed requests only when it reads the body itself
$encoding = isset($_SERVER['HTTP_CONTENT_ENCODING']) ? $_SERVER['HTTP_CONTENT_ENCODING'] : '';
if($body !== false && in_array($encoding, array('gzip', 'x-gzip', 'deflate'))) {
	$body = @zlib_decode($body, ISPConfigRemotingHandlerBase::MAX_REQUEST_BODY);
	if($body === false) $server->fault('Client', 'The compressed request is too large or invalid');
}
if($body === false || strlen($body) > ISPConfigRemotingHandlerBase::MAX_REQUEST_BODY) $server->fault('Client', 'The request is too large');
$server->setObject(new ISPConfigSoapHandler());
$server->handle($body);

?>
