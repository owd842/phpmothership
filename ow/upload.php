<?php
    // upload -- supports clients and batches
    
    // filename
    // batchid
    // clientid
       
    // <root>/ow/clients/clientid_<####!!!!>/uploads/<fname>
    // <root>/ow/clients/clientid_<####!!!!>/uploads/batch_<####!!!!>/<fname>
    // <root>/ow/uploads/<fname>
    // <root>/ow/uploads/batch_<####!!!!>/<fname>
    
    // empty fname --> noname_<ts> (noname_20260624110642)
    // duplicate fname --> fname_n.<txt>
    
    // curl -v -X POST --data-binary "@customers-100.csv" http://s1083932807.online-home.ca/ow/upload.php?filename=customers-100.csv
    // curl -v -T customers-100.csv http://s1083932807.online-home.ca/ow/upload.php?filename=cust.csv

    require_once('utility.php');
    require_once('logger.php');
    require_once('client.php');
    require_once('request.php');

    $root = "/homepages/9/d4299653398/htdocs/ow";
    $uploadpath = "";

    Logger::init();
    Logger::setopts(Logger::LOG_TO_DB | Logger::LOG_TO_RESPONSE);
    
    Request::init();
    Client::init();
    
    $clientid = Client::clientid();

    ########
    $batchid = Request::geturlparam("batchid");
    $t_batchid = "";
            
    $filename = Request::geturlparam("filename");
    
    $msgout = "data upload request: " . "batchid=" . $batchid . " filename=" . $filename . " clientid=" . $clientid;
        
    Logger::logmsg($msgout);

    ########
    
    if ( ! isempty($clientid) ) {

        if ( isempty($batchid) )
            $uploadpath = $root . "/clients/clientid_" . $clientid . "/uploads";        
        else
            $uploadpath = $root . "/clients/clientid_" . $clientid . "/uploads/batch_" . $batchid;
        
    } else {

        if ( isempty($batchid) )
            $uploadpath = $root . "/uploads";
        else
            $uploadpath = $root . "/uploads/batch_" . $batchid;

    }
    
    Logger::logmsg("uploadpath=" . $uploadpath);
        
    if ( isempty($filename) ) {
        $filename = "noname_" . gentimestamp();
    }

    Logger::logmsg("starting upload: filename=" . $filename . " uploadpath=" . $uploadpath . " batchid=" . $batchid . " clientid=" . $clientid);
    
    ######
    
    $rawBody = "";
    $data_out = "";

    $rawBody = file_get_contents('php://input');
        
    $data_out = $rawBody;
    
    Logger::logmsg("rawBody byte count: " . strlen($rawBody));

    ######
    
    
    $fbasename = pathinfo($filename, PATHINFO_FILENAME);
    $ext = pathinfo($filename, PATHINFO_EXTENSION);
    
    if ( ! isempty($ext) ) {
        $ext = "." . $ext;
    }
    
    $filename = genuniquefname($uploadpath, $fbasename, $ext);
    
    $fpath = $uploadpath . "/" . $filename . $ext;
    
    Logger::logmsg("uploading fpath=" . $fpath . "|size=". strlen($data_out));
    
    if ( file_exists($fpath) ) {
        Logger::logmsg("WARNING: overwriting file " . $fpath );
    }
    
    $t_dirpath = dirname($fpath);
    if ( ! file_exists($t_dirpath) )
        makepath($t_dirpath);
    
    $data_file = fopen($fpath, "w");
    
    
    if ( $data_file ) {
    
        fwrite($data_file, $data_out);

        $meta_data = stream_get_meta_data($data_file);
        $retrieved_path = $meta_data['uri'];
        $absolute_path = realpath($retrieved_path);

        if ( $retrieved_path != $absolute_path )
            Logger::logmsg("WARNING: retrieved_path=" . $retrieved_path . " absolute_path=" . $retrieved_path );
        
        fclose($data_file);
    }
    
    if ( file_exists($fpath) ) {
        $fsize = filesize($fpath);

        Logger::logmsg("uploaded file: filename=$fpath|size=$fsize");
    } else {
        Logger::logmsg("ERROR_DATA_UPLOAD_FAILED");
    }

    exit;
?>