<?php

class Enigma_API_Security
{
    /**
     * Generate API Key
     */
    public static function generate_api_key()
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Validate Security
     */
    public static function validate_request(WP_REST_Request $request)
    {
        // API Key
        $apiKey = $request->get_header('X-API-Key');

        $validApiKey = get_option('enigma_api_key');

        if (empty($apiKey) || !hash_equals($validApiKey, $apiKey)) {

            return new WP_Error(
                'invalid_api_key',
                'Invalid API Key',
                ['status' => 401]
            );
        }

        // IP Whitelist
        //Uncomment this code
        $allowedIps = API_ALLOWED_IPS;

        $clientIp = $_SERVER['REMOTE_ADDR'];

        if (!in_array($clientIp, $allowedIps)) {

            return new WP_Error(
                'invalid_ip',
                'IP Not Allowed',
                ['status' => 403]
            );
        }

        return true;
    }

}