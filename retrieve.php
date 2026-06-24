<?php
    // http://s1083932807.online-home.ca/retrieve.php?path=...
    
    #ini_set('display_errors', '1');
    #ini_set('display_startup_errors', '1');
    #error_reporting(E_ALL);

    function isempty($str) {
        return (empty(trim($str ?? '')));
    }

    function geturlparam($paramname) {
        
        if ( ! $_GET || count($_GET) == 0 )
            return "";
        
        $keys = array_keys($_GET);
        $t_get = [];
        
        foreach ($keys as $key) {
            $t_get[strtolower($key)] = $_GET[$key];
        }
        
        $paramname = strtolower($paramname);
        
        if ( array_key_exists($paramname, $t_get) ) {
            return $t_get[$paramname];
        }

        return "";
    }

    $root = "/homepages/9/d4299653398/htdocs/";
    
    echo "test"."\r\n";
    
    $path = geturlparam("path");
       
    $fullpath = $root . $path;
    
    if ( ! file_exists($fullpath) ) {
        header("HTTP/1.1 404 Not Found");
        echo "\r\n" .$fullpath ."\r\n";
        echo "\r\n" . "FILE_DOES_NOT_EXIST" . "\r\n";
        exit;
    } else if ( ! is_readable($fullpath) ) {
        // header("HTTP/1.1 404 Not Found");
        // http_response_code(500);
        echo "\r\n" . "FILE_IS_NOT_READABLE" . "\r\n";
        exit;
    }
        
    $filename = basename($fullpath);

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Content-Length: ' . filesize($fullpath));

    if (ob_get_length() > 0) {
        ob_clean();
    }
    flush();

    readfile($fullpath);
    
    exit();
?>