<?php
    // curl -v http://s1083932807.online-home.ca/ow/ping.php?clientid=%clientid%
    // https://phptester.net/
    
    // $file = "/homepages/9/d4299653398/htdocs/ow/" . 'log.txt';
    // $data = $_SERVER['QUERY_STRING'] . "|" . $_SERVER['REMOTE_ADDR'];
    // file_put_contents($file, $data, FILE_APPEND);

    require_once('utility.php');
    require_once('logger.php');
    require_once('client.php');
    require_once('request.php');
    require_once('dbaccess.php');
    
    Client::init();
    Logger::init();
    DbAccess::init();
    
    if ( isempty(Request::clientid()) )
        return;
    
    $reason = "";

    # picks up jobs that have not yet started
    # RetrieveTS and StartTS both have to be empty in jobs table
    $jobs = Client::get_client_new_jobs();     

    if ( $jobs && count($jobs) > 0 ) {
        $job = $jobs[0];

        $rowid = $job["RowID"];

        $jobname = array_key_exists("JobName", $job) ? $job["JobName"] : "";
        $jobcode = array_key_exists("JobCode", $job) ? $job["JobCode"] : "";
        $jobfile = array_key_exists("JobFile", $job) ? $job["JobFile"] : "";
       
        $jobname = strtolower($jobname);
        
        $left = substr($jobname, 0, 5); 

        $jobtype = "cmdlist";

        if ( $left == strtolower("EXEC_") )
            $jobtype = "exec";
        
        $action = $jobtype == "cmdlist" ? "execute_cmdlist" : "";

        $reason = "|client_new_job";        

        if ( $jobtype == "cmdlist" ) {
            if ( ! isempty($jobcode) ) {
                $reason .= "|running_cmdlist";
            } else {
                $reason .= "|waiting_for_retrieve"; 
            }
        } else {
            $reason .= "|running_exec";
            $jobcode = getuniqueid(8);
        }
        
        if ( ! isempty($jobcode) )
            $reason .= "|JobCode=" . $jobcode;
        
        $reason .= "|JobRowID=" . $rowid;
        
        # EXEC_CMD, EXEC_PS1, EXEC_VBS, EXEC_BAT

        if ( $jobtype == "exec" ) {
            
            $jobfilepath = "";
            $jobfilename = "";
            $fsize = -1;
            
            if ( $jobname == strtolower("EXEC_CMD") ) {
                $action = "EXEC_CMD_BEGIN|" . $jobfile . "|EXEC_CMD_END";
            } else {
                $jobfilepath = Client::ROOT . "/clients/clientid_" . Client::$clientid . "/" . "job_files" . "/" . $jobfile;
                
                $fsize = filesize($jobfilepath);
                $jobfilename = basename($jobfilepath);
                $fext = pathinfo($jobfilename, PATHINFO_EXTENSION);

                $scripttext = file_get_contents($jobfilepath);
                
                $new_text = "";
                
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

                $scripttext = $new_text . $scripttext;
                
                $jobname = substr($jobname, 5,3);
                
                if ( ( $jobname == strtolower("PS1") ) || ( $jobname == strtolower("VBS") ) || ( $jobname == strtolower("BAT") ) ) {
                    $action = "EXEC_" . $jobname . "_BEGIN" . "\r\n" . $scripttext . "\r\n" . "EXEC_" . $jobname . "_END";
                }
            }
                        
            $kvp = [ "event"=>"init_jobcode",
                     "jobrowid"=>$rowid, 
                     "jobcode"=>$jobcode, 
                     "clientid"=>Client::$clientid, 
                     "filename"=>$jobfilename, 
                     "fullpath"=>$jobfilepath, 
                     "filesize"=>$fsize ];
    
            Logger::logkvp($kvp);

        }
        
        if ( ! isempty($jobcode) )
            echo "\r\n" . "JOBCODE_BEGIN" . $jobcode . "JOBCODE_END" . "\r\n";
        
        echo "\r\n" . $action . "\r\n";

    }

    Logger::logmsg(Client::$clientstatus . $reason, false, Logger::LOG_TO_DB | Logger::LOG_TO_RESPONSE);
      
    exit();
?>