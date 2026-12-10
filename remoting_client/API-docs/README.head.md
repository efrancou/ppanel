# ISPConfig remote API

The remote API lets other programs manage ISPConfig: clients, websites, email, DNS, databases and the server
settings. Every function of the API has a page with its parameters, its return value and a SOAP and a JSON example.

## Access

- Create a remote user under System > Remote Users and enable the functions it may use. "Remote Access" with a
  list of addresses limits where it may log in from.
- The API is part of the ISPConfig panel, by default on port 8080:
  - SOAP: `https://<server>:8080/remote/index.php`
  - JSON: `https://<server>:8080/remote/json.php?<function>` with the parameters as a JSON object in the body of a
    POST request, named like on the function pages. The answer is a JSON object with `code` (`ok` or an error
    code), `message` (the error message) and `response` (the result).
- Every session starts with [login](login.md), which returns the session ID for the other calls, and ends with
  [logout](logout.md).
- Errors are SOAP faults, or a JSON answer with an error `code`. Values that the panel form refuses are refused
  with `data_processing_error` and the message of the field.
- Remote users act with the rights of the administrator for the functions they may use. The `client_id`
  parameter of the add functions sets the client that owns the new record.
- The update functions take only the fields to change; the other fields keep their stored values.

## Examples

The folder [`remoting_client/examples`](../examples) has a runnable example for every function: `<function>.php`
uses SOAP, `json/<function>.php` uses JSON. Set the URL and the login of your remote user in `soap_config.php`
and `json/json_config.php` (`$verify_ssl = false` accepts a self-signed certificate of the panel) and run an
example with `php <function>.php`. The add examples create records named `example.com`; the IDs in the examples
(e.g. client 1, website 1) have to be changed to records of your server.

The changes of the API in each ISPConfig version are listed in
[`docs/Remote_API_changes.md`](../../docs/Remote_API_changes.md).

These pages are generated from the examples with `php build.php` in this folder; change the examples, not the
pages.
