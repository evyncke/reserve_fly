<?php
// Stubs for the PEAR packages installed on the server only, so that Intelephense knows them.
// Never included at runtime: do not upload this directory.

const PEAR_ERROR_RETURN = 1;
const PEAR_ERROR_PRINT = 2;
const PEAR_ERROR_TRIGGER = 4;
const PEAR_ERROR_DIE = 8;
const PEAR_ERROR_CALLBACK = 16;
const PEAR_ERROR_EXCEPTION = 32;

class PEAR_Error {
	/** @return string */
	public function getMessage() {}
	/** @return int */
	public function getCode() {}
}

class PEAR {
	/**
	 * @param mixed $data
	 * @return bool
	 */
	public static function isError($data, $code = null) {}
	/**
	 * @param int $mode
	 * @param mixed $options
	 */
	public static function setErrorHandling($mode = null, $options = null) {}
}

class Mail {
	/**
	 * @param string $driver 'smtp', 'mail', 'sendmail'
	 * @param array $params
	 * @return Mail|PEAR_Error
	 */
	public static function factory($driver, $params = []) {}
	/**
	 * @param string|array $recipients
	 * @param array $headers
	 * @param string $body
	 * @return true|PEAR_Error
	 */
	public function send($recipients, $headers, $body) {}
}

class Mail_mime {
	/** @param array|string $params */
	public function __construct($params = []) {}
	/** @return true|PEAR_Error */
	public function setTXTBody($data, $isfile = false, $append = false) {}
	/** @return true|PEAR_Error */
	public function setHTMLBody($data, $isfile = true) {}
	/** @return true|PEAR_Error */
	public function addAttachment($file, $c_type = 'application/octet-stream', $name = '', $isfile = true, $encoding = 'base64', $disposition = 'attachment', $charset = '', $language = '', $location = '', $n_encoding = null, $f_encoding = null, $description = '', $h_charset = null, $add_headers = []) {}
	/** @return string|PEAR_Error */
	public function get($build_params = null) {}
	/** @return array */
	public function headers($xtra_headers = null, $overwrite = false, $skip_content = false) {}
}
