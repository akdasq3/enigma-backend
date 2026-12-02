<?php

class Enigma_API_Routes
{
    public function __construct()
    {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes()
    {
        $menu = new Enigma_Menu_Controller();
        $page = new Enigma_Page_Controller();
        $work = new Enigma_Work_Controller();
        $jobs = new Enigma_Jobs_Controller();


        register_rest_route('enigma/v1', '/home/links', [

            'methods' => 'GET',

            'callback' => [$menu, 'home_links'],

            'permission_callback' => [
                'Enigma_API_Security',
                'validate_request'
            ]

        ]);

        register_rest_route('enigma/v1', '/menu/primary', [

            'methods' => 'GET',

            'callback' => [$menu, 'primary'],

            'permission_callback' => [
                'Enigma_API_Security',
                'validate_request'
            ]

        ]);

        register_rest_route('enigma/v1', '/menu/secondary', [

            'methods' => 'GET',

            'callback' => [$menu, 'secondary'],

            'permission_callback' => [
                'Enigma_API_Security',
                'validate_request'
            ]

        ]);

        register_rest_route('enigma/v1', '/page', [

            'methods' => 'GET',

            'callback' => [$page, 'page'],

            'permission_callback' => [
                'Enigma_API_Security',
                'validate_request'
            ]

        ]);

        register_rest_route('enigma/v1', '/banner/sections', [

            'methods' => 'GET',

            'callback' => [$page, 'banner_sections'],

            'permission_callback' => [
                'Enigma_API_Security',
                'validate_request'
            ]

        ]);


        register_rest_route('enigma/v1', '/get_works', [

            'methods' => 'GET',

            'callback' => [$work, 'get_works'],

            'permission_callback' => [
                'Enigma_API_Security',
                'validate_request'
            ]

        ]);

        register_rest_route('enigma/v1', '/get_work_services', [

            'methods' => 'GET',

            'callback' => [$work, 'get_work_services'],

            'permission_callback' => [
                'Enigma_API_Security',
                'validate_request'
            ]

        ]);

        register_rest_route('enigma/v1', '/site-settings', [

            'methods' => 'GET',

            'callback' => [$page, 'site_settings'],

            'permission_callback' => [
                'Enigma_API_Security',
                'validate_request'
            ]

        ]);

        register_rest_route('enigma/v1', '/get_work_details', [

            'methods' => 'GET',

            'callback' => [$work, 'get_work_details'],

            'permission_callback' => [
                'Enigma_API_Security',
                'validate_request'
            ]

        ]);

        register_rest_route('enigma/v1', '/privacy_policy', [

            'methods' => 'GET',

            'callback' => [$page, 'privacy_policy'],

            'permission_callback' => [
                'Enigma_API_Security',
                'validate_request'
            ]

        ]);

    }
}