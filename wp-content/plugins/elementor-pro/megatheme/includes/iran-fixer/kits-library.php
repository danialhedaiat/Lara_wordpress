<?php
add_filter('pre_http_request',function($data,$parsed_args, $url){
    $endpoint = [
        'https://my.elementor.com/api/v1/kits-library/kits/plugin-version/'.ELEMENTOR_VERSION,
        'https://ms-8874.elementor.com/api/v1/kits-library/kits/plugin-version/'.ELEMENTOR_VERSION,
        'https://my.elementor.com/api/v1/kits-library/taxonomies',
        'https://ms-8874.elementor.com/api/v1/kits-library/taxonomies',
        'https://cloud-library.prod.builder.elementor.red/api/v1/cloud-library/quota/kits',
    ];
    if (in_array($url,$endpoint)){
        $endpoint_data=checkAccessToEndpoint($url);
        if (empty($endpoint_data)){
            $location=array_search($url,$endpoint);
            switch ($location) {
                case 0:
                    $file_data = file_get_contents( __DIR__."/online-data/kits-plugin-version.json" );
                    break;
                case 1:
                    $file_data = file_get_contents( __DIR__."/online-data/kits-ms-plugin-version.json" );
                    break;
                case 2:
                    $file_data = file_get_contents( __DIR__."/online-data/kits-library-taxonomies.json" );
                    break;
                case 3:
                    $file_data = file_get_contents( __DIR__."/online-data/kits-ms-library-taxonomies.json" );
                    break;
                default:
                    $file_data = json_encode([]);
            }
            $endpoint_data=$file_data;
        }
        $data=[ 'response' => [ 'code' => 200, 'message' => 'OK' ]];
        $data['body'] = $endpoint_data;
    }
    return $data;
},10,3);