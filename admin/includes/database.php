<?php
class Database {
    /*
     * Create variables for credentials to MySQL database
     * The variables have been declared as private. This
     * means that they will only be available with the
     * Database class
     */

    private $db_host = "127.0.0.1";
    private $db_user = "root";
    private $db_pass = "";
    private $db_name = "food_website"; // Kept for compatibility with the supplied SQL schema.
    private $debug = false;

    public function __construct() {
        // Local credentials belong in config.local.php (never commit that file).
        $configPath = dirname(__DIR__, 2) . "/config.local.php";
        $config = is_file($configPath) ? require $configPath : [];

        if (!is_array($config)) {
            $config = [];
        }

        $this->db_host = getenv("DB_HOST") !== false ? getenv("DB_HOST") : ($config["db_host"] ?? $this->db_host);
        $this->db_user = getenv("DB_USER") !== false ? getenv("DB_USER") : ($config["db_user"] ?? $this->db_user);
        $this->db_pass = getenv("DB_PASS") !== false ? getenv("DB_PASS") : ($config["db_pass"] ?? $this->db_pass);
        $this->db_name = getenv("DB_NAME") !== false ? getenv("DB_NAME") : ($config["db_name"] ?? $this->db_name);

        $debugSetting = getenv("APP_DEBUG");
        if ($debugSetting === false) {
            $debugSetting = $config["app_debug"] ?? false;
        }
        $this->debug = filter_var($debugSetting, FILTER_VALIDATE_BOOLEAN);
    }

    /*
     * Extra variables that are required by other function such as boolean con variable
     */
    private $con = false; // Check to see if the connection is active
    private $myconn = null; // This will be our mysqli object
    private $result = array(); // Any results from a query will be stored here
    private $myQuery = ""; // used for debugging process with SQL return
    private $numResults = ""; // used for returning the number of rows

    // Function to make connection to database

    // Debug log function
    private function logDebug($message, $data = null) {
        if ($this->debug) {
            $logFile = 'database_debug.log';
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[$timestamp] $message";
            if ($data !== null) {
                $logMessage .= " Data: " . print_r($data, true);
            }
            file_put_contents($logFile, $logMessage . "\n", FILE_APPEND);
        }
    }
    
    public function connect() {
        $this->logDebug("Attempting database connection");
        if (!$this->con) {
            try {
                $this->logDebug("Creating new connection");
                $this->myconn = new mysqli($this->db_host, $this->db_user, $this->db_pass, $this->db_name);  // mysql_connect() with variables defined at the start of Database class
                if (is_object($this->myconn) && $this->myconn->connect_errno > 0) {
                    $error = $this->myconn->connect_error;
                    $this->logDebug("Connection error: $error");
                    array_push($this->result, $error);
                    return false; // Problem selecting database return FALSE
                } else {
                    $this->con = true;
                    $this->logDebug("Connection successful");
                    return true; // Connection has been made return TRUE
                }
            } catch (Exception $e) {
                $error = "Connection failed: " . $e->getMessage();
                $this->logDebug($error);
                array_push($this->result, $error);
                return false;
            }
        } else {
            if (!$this->myconn) {
                // Connection flag is true but connection object is missing, recreate it
                $this->logDebug("Connection flag true but connection object missing, recreating");
                try {
                    $this->myconn = new mysqli($this->db_host, $this->db_user, $this->db_pass, $this->db_name);
                    if ($this->myconn->connect_errno > 0) {
                        $error = $this->myconn->connect_error;
                        $this->logDebug("Reconnection error: $error");
                        array_push($this->result, $error);
                        $this->con = false;
                        return false;
                    }
                } catch (Exception $e) {
                    array_push($this->result, "Connection failed: " . $e->getMessage());
                    $this->con = false;
                    return false;
                }
            }
            return true; // Connection has already been made return TRUE
        }
    }

    // Function to disconnect from the database
    public function disconnect() {
        // If there is a connection to the database
        if ($this->con) {
            // We have found a connection, try to close it
            if ($this->myconn->close()) {
                // We have successfully closed the connection, set the connection variable to false
                $this->con = false;
                // Return true that we have closed the connection
                return true;
            } else {
                // We could not close the connection, return false
                return false;
            }
        }
    }

    public function sql($sql) {
        if (!$this->con) {
            if (!$this->connect()) {
                array_push($this->result, "No database connection");
                return false;
            }
        }
        
        if (!$this->myconn) {
            if (!$this->connect()) {
                array_push($this->result, "Failed to establish database connection");
                return false;
            }
        }
        
        try {
            $this->result = array(); // Reset the result array before populating it
            $query = $this->myconn->query($sql);
            $this->myQuery = $sql; // Pass back the SQL
            
            if ($query) {
                // If the query returns >= 1 assign the number of rows to numResults
                $this->numResults = 0;
                if (isset($query->num_rows) && ($query->num_rows > 0)) {
                    $this->numResults = $query->num_rows;
                }
                
                // Loop through the query results by the number of rows returned
                for ($i = 0; $i < $this->numResults; $i++) {
                    $r = $query->fetch_array();
                    $key = array_keys($r);
                    for ($x = 0; $x < count($key); $x++) {
                        // Sanitizes keys so only alphavalues are allowed
                        if (!is_int($key[$x])) {
                            if ($query->num_rows >= 1) {
                                $this->result[$i][$key[$x]] = $r[$key[$x]];
                            } else {
                                $this->result[$i][$key[$x]] = null;
                            }
                        }
                    }
                }
                return true; // Query was successful
            } else {
                array_push($this->result, $this->myconn->error);
                return false; // No rows where returned
            }
        } catch (Exception $e) {
            array_push($this->result, "Query execution failed: " . $e->getMessage());
            return false;
        }
    }

    // Function to SELECT from the database
    public function select($table, $rows = '*', $join = null, $where = null, $order = null, $limit = null) {
        // Debug log
        $this->logDebug("SELECT operation started for table: $table", array(
            'rows' => $rows,
            'join' => $join,
            'where' => $where,
            'order' => $order,
            'limit' => $limit
        ));
        
        // Check if connection exists
        if (!$this->con) {
            $error = "No database connection";
            $this->logDebug($error);
            array_push($this->result, $error);
            return false;
        }
        
        if (!$this->myconn) {
            $this->logDebug("Connection object missing, attempting to connect");
            if (!$this->connect()) {
                $error = "Failed to establish database connection";
                $this->logDebug($error);
                array_push($this->result, $error);
                return false;
            }
        }
        
        // Create query from the variables passed to the function
        $q = 'SELECT ' . $rows . ' FROM ' . $table;
        if ($join != null) {
            $q .= ' LEFT JOIN ' . $join;
        }
        if ($where != null) {
            $q .= ' WHERE ' . $where;
        }
        if ($order != null) {
            $q .= ' ORDER BY ' . $order;
        }
        if ($limit != null) {
            $q .= ' LIMIT ' . $limit;
        }
        
        $this->logDebug("SQL query: $q");
        $this->myQuery = $q; // Pass back the SQL
        
        // Check to see if the table exists
        if ($this->tableExists($table)) {
            $this->logDebug("Table $table exists, proceeding with select");
            
            // The table exists, run the query
            $query = $this->myconn->query($q);
            $this->result = array(); // Reset the result array before populating it
            
            if ($query) {
                // If the query returns >= 1 assign the number of rows to numResults
                $this->numResults = $query->num_rows;
                $this->logDebug("Query successful, rows returned: {$this->numResults}");
                
                // Loop through the query results by the number of rows returned
                for ($i = 0; $i < $this->numResults; $i++) {
                    $r = $query->fetch_array();
                    $key = array_keys($r);
                    for ($x = 0; $x < count($key); $x++) {
                        // Sanitizes keys so only alphavalues are allowed
                        if (!is_int($key[$x])) {
                            if ($query->num_rows >= 1) {
                                $this->result[$i][$key[$x]] = $r[$key[$x]];
                            } else {
                                $this->result[$i][$key[$x]] = null;
                            }
                        }
                    }
                }
                $this->logDebug("Query result processed successfully", $this->result);
                return true; // Query was successful
            } else {
                $error = $this->myconn->error;
                $this->logDebug("Query failed: $error");
                array_push($this->result, $error);
                return false; // No rows where returned
            }
        } else {
            $this->logDebug("Table $table does not exist");
            return false; // Table does not exist
        }
    }

    // Function to insert into the database
    public function insert($table, $params = array()) {
        $this->logDebug("Insert operation started for table: $table", $params);
        
        // Check if connection exists
        if (!$this->con) {
            $error = "No database connection";
            $this->logDebug($error);
            array_push($this->result, $error);
            return false;
        }
        
        if (!$this->myconn) {
            $this->logDebug("Connection object missing, attempting to connect");
            if (!$this->connect()) {
                $error = "Failed to establish database connection";
                $this->logDebug($error);
                array_push($this->result, $error);
                return false;
            }
        }
        
        // Check to see if the table exists
        if ($this->tableExists($table)) {
            $this->logDebug("Table $table exists, proceeding with insert");
            
            // Sanitize parameters to prevent SQL injection
            $sanitizedParams = array();
            foreach ($params as $key => $value) {
                $sanitizedParams[$key] = $this->escapeString($value);
            }
            
            $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', array_keys($sanitizedParams)) . '`) VALUES (\'' . implode('\', \'', $sanitizedParams) . '\')';            
            $this->myQuery = $sql; // Pass back the SQL
            $this->logDebug("SQL query: $sql");
            
            // Make the query to insert to the database
            if ($ins = $this->myconn->query($sql)) {
                $insert_id = $this->myconn->insert_id;
                $this->logDebug("Insert successful, ID: $insert_id");
                $this->result = array(); // Reset the result array
                array_push($this->result, $insert_id);
                return true; // The data has been inserted
            } else {
                $error = $this->myconn->error;
                $this->logDebug("Insert failed: $error");
                array_push($this->result, $error);
                return false; // The data has not been inserted
            }
        } else {
            $this->logDebug("Table $table does not exist");
            return false; // Table does not exist
        }
    }

    // Function to delete table or row(s) from database
    public function delete($table, $where = null) {
        // Check if connection exists
        if (!$this->con) {
            array_push($this->result, "No database connection");
            return false;
        }
        
        if (!$this->myconn) {
            if (!$this->connect()) {
                array_push($this->result, "Failed to establish database connection");
                return false;
            }
        }
        
        // Check to see if table exists
        if ($this->tableExists($table)) {
            // The table exists check to see if we are deleting rows or table
            if ($where == null) {
                $delete = 'DROP TABLE ' . $table; // Create query to delete table
            } else {
                $delete = 'DELETE FROM ' . $table . ' WHERE ' . $where; // Create query to delete rows
            }
            // Submit query to database
            if ($del = $this->myconn->query($delete)) {
                $this->result = array(); // Reset the result array
                array_push($this->result, $this->myconn->affected_rows);
                $this->myQuery = $delete; // Pass back the SQL
                return true; // The query executed correctly
            } else {
                array_push($this->result, $this->myconn->error);
                return false; // The query did not execute correctly
            }
        } else {
            return false; // The table does not exist
        }
    }

    // Function to update row in database
    public function update($table, $where, $params = array()) {
        // Check if connection exists
        if (!$this->con) {
            array_push($this->result, "No database connection");
            return false;
        }
        
        if (!$this->myconn) {
            if (!$this->connect()) {
                array_push($this->result, "Failed to establish database connection");
                return false;
            }
        }
        
        // Check to see if table exists
        if ($this->tableExists($table)) {
            // Create Array to hold all the columns to update
            $args = array();
            foreach ($params as $field => $value) {
                // Sanitize values to prevent SQL injection
                $sanitizedValue = $this->escapeString($value);
                // Separate each column out with it's corresponding value
                $args[] = $field . '="' . $sanitizedValue . '"';
            }
            // Create the query
            $sql = 'UPDATE ' . $table . ' SET ' . implode(',', $args) . ' WHERE ' . $where;
            // Log the SQL query for debugging
            error_log("SQL Query: " . $sql);
            // Make query to database
            $this->myQuery = $sql; // Pass back the SQL
            if ($query = $this->myconn->query($sql)) {
                $this->result = array(); // Reset the result array
                array_push($this->result, $this->myconn->affected_rows);
                error_log("SQL Update successful. Affected rows: " . $this->myconn->affected_rows);
                return true; // Update has been successful
            } else {
                $error = $this->myconn->error;
                error_log("SQL Update failed. Error: " . $error);
                array_push($this->result, $error);
                return false; // Update has not been successful
            }
        } else {
            return false; // The table does not exist
        }
    }

    // Private function to check if table exists for use with queries
    private function tableExists($table) {
        $this->logDebug("Checking if table exists: $table");
        
        // Handle table aliases (e.g., "users u")
        $tableName = explode(' ', trim($table))[0];
        if ($tableName != $table) {
            $this->logDebug("Extracted table name '$tableName' from '$table'");
        }
        
        // Check if connection exists
        if (!$this->con) {
            $this->logDebug("No connection flag set, attempting to connect");
            if (!$this->connect()) {
                $error = "No database connection";
                $this->logDebug($error);
                array_push($this->result, $error);
                return false;
            }
        }
        
        if (!$this->myconn) {
            $this->logDebug("Connection object missing, attempting to connect");
            if (!$this->connect()) {
                $error = "Failed to establish database connection";
                $this->logDebug($error);
                array_push($this->result, $error);
                return false;
            }
        }
        
        try {
            $query = 'SHOW TABLES FROM ' . $this->db_name . ' LIKE "' . $tableName . '"';
            $this->logDebug("Table check query: $query");
            
            $tablesInDb = $this->myconn->query($query);
            if ($tablesInDb) {
                if ($tablesInDb->num_rows == 1) {
                    $this->logDebug("Table $tableName exists");
                    return true; // The table exists
                } else {
                    $error = $tableName . " does not exist in this database";
                    $this->logDebug($error);
                    array_push($this->result, $error);
                    return false; // The table does not exist
                }
            }
            $error = "Database query failed";
            $this->logDebug($error);
            array_push($this->result, $error);
            return false; // Query failed
        } catch (Exception $e) {
            $error = "Table check failed: " . $e->getMessage();
            $this->logDebug($error);
            array_push($this->result, $error);
            return false;
        }
    }

    // Public function to return the data to the user
    public function getResult() {
        $val = $this->result;
        $this->result = array();
        // Ensure we always return an array
        return is_array($val) ? $val : array();
    }

    //Pass the SQL back for debugging
    public function getSql() {
        $val = $this->myQuery;
        $this->myQuery = "";
        return $val;
    }

    //Pass the number of rows back
    public function numRows() {
        $val = $this->numResults;
        $this->numResults = 0;
        return $val;
    }

    // Escape your string
    public function escapeString($data) {
        // Check if connection exists
        if (!$this->con) {
            if (!$this->connect()) {
                return $data; // Return original data if connection fails
            }
        }
        
        if (!$this->myconn) {
            if (!$this->connect()) {
                return $data; // Return original data if connection fails
            }
        }
        
        // Ensure we have a valid connection object before using it
        if ($this->myconn) {
            return $this->myconn->real_escape_string($data);
        } else {
            return $data; // Return original data if connection object is not available
        }
    }
}