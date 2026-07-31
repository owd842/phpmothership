<?php
    // http://s1083932807.online-home/upload.php

    // curl -v -X POST -F "file=@test.txt" http://s1083932807.online-home.ca/upload.php?path=/test_me_20260731.txt
    // curl -v -X POST -F "file=@test.txt" http://s1083932807.online-home.ca/upload.php?path=/test/a/b/c/test_me_20260731.txt

    // path --> full path to upload file to server, directory will be created recursively

    function makepath($fullpath) {

        if ( is_file($fullpath) ) {
            $fullpath = dirname($fullpath);
        }

        if (!file_exists($fullpath)) {
            mkdir($fullpath, 0777, true);
        }

        if ( file_exists($fullpath) )
            return $fullpath;

        return "";
    }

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

	function dumpmsg($tlogmsgs) {
		foreach ( $tlogmsgs as $logmsg ) {
			echo $logmsg . "\r\n";
		}
	}
	
	$logmsgs = [];
	
    $root = "/homepages/9/d4299653398/htdocs";

    $path = geturlparam("path");
    $filename = basename($path);

    if  ( isempty($filename) ) {
        header("HTTP/1.1 400 Bad Request");
        echo "\r\n" . "ERROR_EMPTY_FILENAME" . "\r\n";
		dumpmsg($logmsgs);

        exit;
    }
	
    array_push($logmsgs, "\r\n" . "path=" . $path . "\r\n");
    array_push($logmsgs, "\r\n" . "filename=" . $filename . "\r\n");

    $rawBody = "";
    $data_out = "";
	
	if (empty($_FILES)) {
		$rawBody = file_get_contents('php://input') ?? '';
	} else {
		$filekey = array_key_first($_FILES);
		$file = $_FILES[$filekey];
	
	    array_push($logmsgs, "filekey=" . $filekey );

		if ($file['error'] === UPLOAD_ERR_OK) {
			$fileTmpPath = $file['tmp_name'];
			$rawBody = file_get_contents($fileTmpPath);
			$fileName = $file['name'];
			$fileSize = $file['size'];
			$fileType = $file['type'];

			array_push($logmsgs, "fileSize=" . $fileSize );
			array_push($logmsgs, "fileType=" . $fileType );
			array_push($logmsgs, "fileType=" . $fileType );
		}

	}
	    
	$ncount = strlen($rawBody);

    if ( ! $rawBody || strlen($rawBody) <= 0 ) {
		header("HTTP/1.1 400 Bad Request");
        echo "\r\n" . "ERROR_EMPTY_FILE_BODY" . "\r\n";
		dumpmsg($logmsgs);

		exit;
    }
    
    $data_out = $rawBody;
    $md5hash = md5($rawBody);
    
    array_push($logmsgs, "strlen(rawBody)=" . strlen($rawBody));
    array_push($logmsgs, "md5=" . $md5hash);

    $fpath = $root . "/" . $path;

    if ( file_exists($fpath) ) {
        array_push($logmsgs, "WARNING_FILE_EXISTS");
        array_push($logmsgs, "md5=" . md5_file($fpath));
    }
    
    $t_dirpath = dirname($fpath);

    if ( ! file_exists($t_dirpath) ) {
        array_push($logmsgs, "INFO_CREATING_DIR_PATH");

        makepath($t_dirpath);
    }
    
    $data_file = fopen($fpath, "w");
    
    if ( ! $data_file ) {
        header('HTTP/1.1 500 Internal Server Error');
        echo "\r\n" . "ERROR_NOT_ABLE_TO_CREATE_FILE" . "\r\n";
		
		dumpmsg($logmsgs);
		
        exit;
    }

    if ( $data_file ) {
    
        fwrite($data_file, $data_out);

        $meta_data = stream_get_meta_data($data_file);
        $retrieved_path = trim(meta_data['uri']);
        $absolute_path = trim(realpath($retrieved_path));

        if ( $retrieved_path != $absolute_path ) {
            array_push($logmsgs, "WARNING: retrieved_path=" . $retrieved_path . " absolute_path=" . $retrieved_path);
        }
        
        fclose($data_file);
    }
    
    if ( file_exists($fpath) ) {
        $fsize = filesize($fpath);

        array_push($logmsgs, "success, uploaded file: path=$fpath|size=$fsize");
        array_push($logmsgs, "md5=" . md5_file($fpath) );
		
		dumpmsg($logmsgs);
		
		exit;
    } 
	
	header('HTTP/1.1 500 Internal Server Error');
	echo "\r\n" . "ERROR_NOT_ABLE_TO_CREATE_FILE" . "\r\n";

	dumpmsg($logmsgs);

    exit;
?>