<?php

use GuzzleHttp\HandlerStack;
use GuzzleHttp\Subscriber\Oauth\Oauth1 ;

if (!function_exists('unicheck_get_client')) {
    /**
     * @return mixed
     */
    function unicheck_get_client(): mixed {

        $stack = HandlerStack::create();
        
        $middleware = new Oauth1([
            'consumer_key'      => env('UNICHECK_API_KEY'),
            'consumer_secret'   => env('UNICHECK_API_SECRET'),
            'token_secret'      => '',
            'token'             => ''
        ]);

        $stack->push($middleware);
        $client = new \GuzzleHttp\Client([
            'base_uri' => 'https://corpapi.unicheck.com/api/v2/',
            'handler' => $stack,
            'auth' => 'oauth'
        ]);

        return $client;

    }
}

if (!function_exists('unicheck_file_upload')) {
    /**
     * @return mixed
     */
    function unicheck_file_upload($file, $extention,$original_name): mixed {

        $client = unicheck_get_client();

        $response = $client->post('file/upload', [ //send HTTP POST request
            'multipart' => [
                [
                    'name' => 'file',
                    'contents' => fopen($file, 'r') //resource will be automatically encoded by guzzle
                ],
                [
                    'name' => 'format',
                    'contents' => $extention //specify format of file
                ],
                [
                    'name' => 'name',
                    'contents' => $original_name //optional parameter name
                ]
            ],
            'headers' => [
                'Accept' => 'application/json' ,// Force unicheck to give response in JSON
                'U-Async-Mode' => false // Use this for async file upload, you should set to "true" as default "false"
            ]
        ]);

        return $response;
    }
}

    if (!function_exists('unicheck_create_check')) {
        /**
         * @return mixed
         */
        function unicheck_create_check($file_id): mixed {
    
            $client = unicheck_get_client();
    
            $response = $client->request('POST', 'check/create', [ // Send HTTP POST request
                'form_params' => [
                    'type'=>'web',
                    'file_id'=>$file_id,
                 ],
                'headers' => [
                    'Accept' => 'application/json' // Force unicheck to give response in JSON
                ]
          ]);
    
            return $response;
        }
}

if (!function_exists('unicheck_get_check_info')) {
    /**
     * @return mixed
     */
    function unicheck_get_check_info($check_id): mixed {

        $client = unicheck_get_client(); 

        $response = $client->request('get', 'check/get?id='.$check_id, [ // Send HTTP POST request
            
            'headers' => [
                'Accept' => 'application/json' // Force unicheck to give response in JSON
            ]
      ]);
        return $response;
    }
}