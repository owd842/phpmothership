<?php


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
    
    function generateTree($path,$txtmode) {
        
        if ( ! is_dir($path) ) 
            return "Directory not found.";

        $directory = new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS);
        $iterator = new RecursiveIteratorIterator($directory, RecursiveIteratorIterator::SELF_FIRST);

        
        foreach ($iterator as $fileinfo) {
            
            $indent = str_repeat('&nbsp;&nbsp;', $iterator->getDepth());
            $filePath = $fileinfo->getPathname();
            $fileName = $fileinfo->getFilename();
            $fileExt = pathinfo($fileName, PATHINFO_EXTENSION);

            if ( strtolower($fileExt) != 'php' ) {
                $link = "<a href='{$filePath}'>{$filePath}</a>";
            } else {
                $link = "<a href='http://s1083932807.online-home.ca/retrieve.php?path={$filePath}'>{$filePath}</a>";
            }
            
            $fileSize = $fileinfo->getSize();
            $modifiedDate = date('Y-m-d H:i:s', $fileinfo->getMTime());
            
            if ( $txtmode ) {
                echo ( $fileinfo->isDir() ? "[directory]|" : "[file]|" ) . $filePath . "|" . strval($fileSize) . "|" . $modifiedDate . "\r\n";
            } else {
                echo "<tr>" . "\r\n";

                echo "<td>" . ( $fileinfo->isDir() ? "<b>[directory]|{$filePath}</b>" : $link ) . "</td>" . "\r\n";
                echo "<td>" . strval($fileSize) . "</td>" . "\r\n";
                echo "<td>" . $modifiedDate . "</td>" . "\r\n";

                echo "</tr>" . "\r\n";
            }
        }
        
    }
   
    if (isset($_GET['textmode'])) {
        header('Content-Type: text/plain; charset=utf-8');
        generateTree('.',true);
        exit;
    }

    echo "<html>" . "\r\n";
    echo "<head>" . "\r\n";
    echo "<style>" . "\r\n";
    echo "body { font-family: \"Courier New\", Courier, monospace; }" . "\r\n";
    echo "</style>" . "\r\n";
    echo "</head>" . "\r\n";
    echo "<body>" . "\r\n";

    echo "<table>" . "\r\n";
    
    generateTree('.',false);

    echo "</table>" . "\r\n";

    echo "</body>" . "\r\n";
    echo "</html>" . "\r\n";

?>