<?php
namespace EOM\Services;

use Google\Client;

class Google_Auth_Service
{
    public function verify($token)
    {
        $client = new Client(['client_id' => get_option('eom_google_client_id')]);

        $payload = $client->verifyIdToken($token);

        if (!$payload) throw new \Exception('Invalid Google token');

        if (!isset($payload['email_verified']) || !$payload['email_verified'])
            throw new \Exception('Email not verified');

        return [
            'email' => sanitize_email($payload['email']),
            'name'  => sanitize_text_field($payload['name'])
        ];
    }
}