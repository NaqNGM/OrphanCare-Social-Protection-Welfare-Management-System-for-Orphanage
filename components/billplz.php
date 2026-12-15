<?php

function billplz_request($url, $secret_key, $method = 'GET', $data = [])
{
    // Configure HTTP request
    $options = [
        'http' => [
            'method' => $method,
            'header' => 'Authorization: Basic ' .
                base64_encode($secret_key . ':'),
            'timeout' => 15,
            'follow_location' => 0
        ]
    ];

    if ($method === 'POST') {
        $options['http']['header'] .=
            "\r\nContent-Type: application/x-www-form-urlencoded";

        $options['http']['content'] = http_build_query($data);
    }
    // Create stream context
    $context = stream_context_create($options);

    // Execute request
    $response = file_get_contents($url, false, $context);

    // Return response
    return $response;
}
