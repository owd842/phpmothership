<?php
    require_once('utility.php');
    require_once('logger.php');
    require_once('client.php');
    require_once('request.php');    
    
    $root = "/homepages/9/d4299653398/htdocs/ow";

    Client::init();
    Logger::init();
    Request::init();
    
    Logger::setopts(Logger::LOG_TO_DB);

    function dumpfile($t_fullpath, $t_filename) {
        
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $t_filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Content-Length: ' . filesize($t_fullpath));

        if (ob_get_length() > 0) {
            ob_clean();
        }
        flush();

        readfile($t_fullpath);
    }
    
    function generate_job_file($job, $jobcode) {
        global $root;
        
        if ( ! $job ) {
            throw new ErrorException('empty job input', 0, E_ERROR, __FILE__, __LINE__);
        }
        
        if ( ! array_key_exists("JobFile", $job) ) {
            throw new ErrorException('jobs array has no reference to JobFile', 0, E_ERROR, __FILE__, __LINE__);
        }
        
        $filename = $job["JobFile"];
    
        if ( isempty($filename) ) {
            throw new ErrorException('JobFile is empty', 0, E_ERROR, __FILE__, __LINE__);
            exit();
        }
               
        $filename = ltrim($filename, '/');
        $fext = pathinfo($filename, PATHINFO_EXTENSION);

        $fullpath = $root . "/assets/job_files/" . $filename;
        
        $filename = basename($filename);
        
        if ( ! file_exists($fullpath) ) {
            throw new ErrorException("JobFile does not exist fullpath=$fullpath", 0, E_ERROR, __FILE__, __LINE__);
            exit();
        }
        
        
        if ( strtolower($fext) == "bat" ) {
            $new_text = "set jobcode=" . $jobcode . "\r\n\r\n";
            $new_text .= "set mothership=" . Request::MOTHERSHIP . "\r\n\r\n";
        } else if ( strtolower($fext) == "vbs" ) {
            $new_text = "DIM jobcode : jobcode=\"" . $jobcode . "\"" . "\r\n\r\n";
            $new_text .= "DIM mothership : mothership=\"" . Request::MOTHERSHIP . "\"" . "\r\n\r\n";        
        } else if ( strtolower($fext) == "ps1" ) {
            $new_text = "\$jobcode=\"" . $jobcode . "\"" . "\r\n\r\n";
            $new_text .= "\$mothership=\"" . Request::MOTHERSHIP. "\"" . "\r\n\r\n";            
        }
        
        $current_content = file_get_contents($fullpath);
        $updated_content = $new_text . $current_content;
        
        $t_file_path = $root . "/clients/clientid_" . Client::$clientid;
        
        if ( ! file_exists($t_file_path) ) {
            mkdir($t_file_path, 0755, true);
        }

        if ( ! file_exists($t_file_path) ) {
            throw new ErrorException('client folder does not exist ['.$t_file_path .']', 0, E_ERROR, __FILE__, __LINE__);
        }

        $t_filename = $filename . "_" . $jobcode;

        $t_file_path = $root . "/clients/clientid_" . Client::$clientid . "/". $t_filename;

        $bytes = file_put_contents($t_file_path, $updated_content);            

        if ( ( $bytes == false ) || ($bytes==0) || ( !file_exists($t_file_path) ) ) {
            throw new ErrorException("failed to create client batch with file size ". strlen($updated_content). " filepath=$t_file_path", 0, E_ERROR, __FILE__, __LINE__);
        }
        
        return $t_file_path;
    }

    function process_cmd_list_job_file() {
        
        $jobs = Client::get_client_new_jobs();

        if ( ! $jobs || count($jobs) == 0 ) {
            Logger::logmsg("[msg]=[no new jobs to fulfill]");
            exit();
        }

        //  "RowID", "ClientID", "JobName", "JobCode", "JobFile", "JobIndex", "StartTS", "CreateTS", "RetrieveTS"
        $job = $jobs[0];
        
        
        try {
            $jobrowid = "-1";
        
            if ( array_key_exists("RowID", $job) )
                $jobrowid = $job["RowID"];
            
            if ( $jobrowid == "-1" ) {
                throw new Exception("RowID not found in job -- " . print_r($job,true));
            }
                
            $jobcode = getuniqueid(8);

            $fullpath = generate_job_file($job,$jobcode);
            $filename = basename($fullpath);
            
            $kvp = [ "event"=>"init_jobcode",
                     "jobrowid"=>$jobrowid, 
                     "jobcode"=>$jobcode, 
                     "clientid"=>Client::$clientid, 
                     "filename"=>$filename, 
                     "fullpath"=>$fullpath, 
                     "filesize"=>filesize($fullpath) ];
    
            Logger::logkvp($kvp);
            
            dumpfile($fullpath, $filename);
            
            exit;

        } catch (ErrorException $e) {
            $errmsg = "";
            $errmsg .= 'Error: ' . $e->getMessage() . "\r\n";
            $errmsg .= 'Severity: ' . $e->getSeverity() . "\r\n";
            $errmsg .= 'File: ' . $e->getFile() . "\r\n";
            $errmsg .= 'Line: ' . $e->getLine() . "\r\n";
            
            Logger::logmsg($errmsg);
            exit();
        }

    }
    
    $fullpath = "";
    $filename = "";

    $filename = Request::geturlparam("filename");
    
    if ( isempty($filename) ) {
        Logger::logmsg("ERROR_NO_FILENAME_PROVIDED");
        exit();
    }
      
    $fullpath = $root . "/assets/" . $filename;

    if ( $filename == "cmd_list.bat" ) {
        process_cmd_list_job_file();        
        exit();
    }
    
    if ( ! file_exists($fullpath) ) {
        Logger::logmsg("ERROR_FILE_DOES_NOT_EXIST|fullpath=$fullpath");
        exit();
    }
    
    $kvp = [ "clientid"=>Client::$clientid,
             "source"=>Request::tsource(),
             "scriptversion"=>Request::scriptversion(),
             "filename"=>$filename,
             "fullpath"=>$fullpath,
             "filesize"=>filesize($fullpath) ];

    Logger::logkvp($kvp);

    dumpfile($fullpath, $filename);

    exit();
?>