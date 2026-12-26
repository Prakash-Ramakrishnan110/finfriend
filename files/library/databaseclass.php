<?php
require_once __DIR__ . '/config.php';

//Start -- Database connection class *********************************************
class DatabaseClass{

private $host;
private $port;
private $username;
private $password;
private $dbname;
private ?mysqli $lazyMysqli = null;
public $db;
public ?PDO $pdo = null;


// Start -- DB Connection Create (lazy mysqli so PDO-only requests don't open 2 DB connections)
function __construct()
{
	$this->host = ff_env('DB_HOST', 'localhost');
	$this->port = (int)ff_env('DB_PORT', '3306');
	$this->username = ff_env('DB_USER', '');
	$this->password = ff_env('DB_PASS', '');
	$this->dbname = ff_env('DB_NAME', '');
	$this->db = $this->dbname;
}

public function __get(string $name)
{
	if ($name === 'connection') {
		if ($this->lazyMysqli === null) {
			$conn = new mysqli($this->host, $this->username, $this->password, $this->dbname, $this->port);
			if ($conn->connect_error) {
				error_log("DB connection failed: " . $conn->connect_error);
				die("Database connection unavailable.");
			}
			$conn->set_charset("utf8mb4");
			$this->lazyMysqli = $conn;
		}
		return $this->lazyMysqli;
	}
	return null;
}
//End -- DB Connection create

/**
 * Get a shared PDO instance with prepared statements and exceptions enabled.
 */
public function getPdo(): PDO
{
	if ($this->pdo === null) {
		$dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4";
		$this->pdo = new PDO($dsn, $this->username, $this->password, [
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::ATTR_EMULATE_PREPARES => false,
			PDO::ATTR_PERSISTENT => true,
		]);
	}
	return $this->pdo;
}

public function prepareAndExecute(string $sql, array $params = []): PDOStatement
{
	$stmt = $this->getPdo()->prepare($sql);
	$stmt->execute($params);
	return $stmt;
}

public function fetchAllPrepared(string $sql, array $params = []): array
{
	return $this->prepareAndExecute($sql, $params)->fetchAll();
}

public function lastInsertId(): string
{
	return $this->getPdo()->lastInsertId();
}

public function fetchOnePrepared(string $sql, array $params = []): ?array
{
	$row = $this->prepareAndExecute($sql, $params)->fetch();
	return $row === false ? null : $row;
}

public function beginTransaction(): bool
{
	return $this->getPdo()->beginTransaction();
}

public function commit(): bool
{
	return $this->getPdo()->commit();
}

public function rollback(): bool
{
	$pdo = $this->getPdo();
	return $pdo->inTransaction() ? $pdo->rollBack() : false;
}

/**
 * Verify password against either modern password_hash() or legacy md5().
 */
public static function verifyPassword(string $plain, string $storedHash): bool
{
	if ($storedHash === '') {
		return false;
	}
	if (str_starts_with($storedHash, '$2y$') || str_starts_with($storedHash, '$argon2')) {
		return password_verify($plain, $storedHash);
	}
	return hash_equals(strtolower($storedHash), md5($plain));
}

public static function needsPasswordRehash(string $storedHash): bool
{
	if (str_starts_with($storedHash, '$2y$') || str_starts_with($storedHash, '$argon2')) {
		return password_needs_rehash($storedHash, PASSWORD_DEFAULT);
	}
	return true;
}

public static function hashPassword(string $plain): string
{
	return password_hash($plain, PASSWORD_DEFAULT);
}

public function resolveHashedId(string $table, string $pkCol, string $hashOrId): int
{
	$hashOrId = trim($hashOrId);
	if ($hashOrId === '') {
		return 0;
	}
	if (ctype_digit($hashOrId)) {
		return (int)$hashOrId;
	}
	$rows = $this->fetchAllPrepared("SELECT `{$pkCol}` FROM `{$table}`");
	foreach ($rows as $r) {
		if (md5((string)$r[$pkCol]) === $hashOrId) {
			return (int)$r[$pkCol];
		}
	}
	return 0;
}

//Start -- For multi rows fetch 
function fetchdata_array($input_query)
{
	if(empty($input_query)){
		die("Invalid input query")	;
	}else{
		try{
			if($results=$this->connection->query($input_query)){
				if(!$results){
					die("Database exception while performing query result processing.Please try again")	;
				}else{
					$count=0;
					$data=array();
					while($rows=$results->fetch_array()){
						$data[$count]=$rows;
						$count++;
					}
					return $data;								
				}
			}else{
				throw new Exception("Database exception while performing query result processing.Please try again");
			}
		}catch(Exception $e){
				$errormsg=$e->getMessage();
				die("Database exception while performing query result processing.Please try again")	;							
		}
	}
}
//End -- for multi rows fetch

//Start -- For single row fetch 
function fetchdata_row($input_query)
{
	if(empty($input_query)){
		die("Invalid input query")	;
	}else{
		try{
			if($results=$this->connection->query($input_query)){
				if(!$results){
					die("Database exception while performing query result processing.Please try again")	;
				}else{
					$rows=$results->fetch_row();
					return $rows;	
				}					
			}else{
				throw new Exception("Database exception while performing query result processing.Please try again");
			}
		}catch(Exception $e){
				$errormsg=$e->getMessage();
				//return ['0',$errormsg];	
				die($errormsg)	;			
		}
	}
}
// End -- For single row fetch

//Start -- For num of rows fetch 
function fetch_numof_rows($input_query)
{

	if(empty($input_query)){
		die("Invalid input query")	;
	}else{
		try{
			if($results=$this->connection->query($input_query)){
				if(!$results){
					die("Database exception while performing query result processing.Please try again")	;
				}else{
					$data= $results->num_rows;
					return $data;								
				}
			}else{
				throw new Exception("Database exception while performing query result processing.Please try again");
			}
		}catch(Exception $e){
				$errormsg=$e->getMessage();
				die("Database exception while performing query result processing.Please try again")	;							
		}
	}
}
//End -- For num of rows fetch

//Start -- For insert 
function insertquery($input_query)
{
	if(empty($input_query)){
		die("Invalid input query")	;
	}else{
		try{
			if($results=$this->connection->query($input_query)){
				if(!$results){
					die("Database exception while performing query result processing.Please try again")	;
				}else{
					return true;	
				}					
			}else{
				throw new Exception("Database exception while performing query result processing.Please try again");
			}
		}catch(Exception $e){
				$errormsg=$e->getMessage();
				//return ['0',$errormsg];	
				die($errormsg)	;			
		}
	}
}
// End -- For insert


//Start -- For update 
function updatequery($input_query)
{
	if(empty($input_query)){
		die("Invalid input query")	;
	}else{
		try{
			if($results=$this->connection->query($input_query)){
				if(!$results){
					die("Database exception while performing query result processing.Please try again")	;
				}else{
					return true;	
				}					
			}else{
				throw new Exception("Database exception while performing query result processing.Please try again");
			}
		}catch(Exception $e){
				$errormsg=$e->getMessage();
				//return ['0',$errormsg];	
				die($errormsg)	;			
		}
	}
}
// End -- For update
//Start -- For Delete 
function deletequery($input_query)
{
	if(empty($input_query)){
		die("Invalid input query")	;
	}else{
		try{
			if($results=$this->connection->query($input_query)){
				if(!$results){
					die("Database exception while performing query result processing.Please try again")	;
				}else{
					return true;	
				}					
			}else{
				throw new Exception("Database exception while performing query result processing.Please try again");
			}
		}catch(Exception $e){
				$errormsg=$e->getMessage();
				//return ['0',$errormsg];	
				die($errormsg)	;			
		}
	}
}
// End -- For Delete

//Start -- Db Connection close	
public function __destruct() 
{
    if ($this->lazyMysqli !== null) {
        $this->lazyMysqli->close();
        $this->lazyMysqli = null;
    }
}
function dbclose() 
{
    if ($this->lazyMysqli !== null) {
        $this->lazyMysqli->close();
        $this->lazyMysqli = null;
    }
}
//End -- Db Connection close

}
//End -- Database connection class**********************************************






//Start -- String related functions class***************************************
class DataValidation_Class{
private ?mysqli $sharedConn = null;

//Start -- For escapes special characters in a string
function PrepSQL($value)
{
	if ($this->sharedConn === null) {
		$db_class = new DatabaseClass();
		$this->sharedConn = $db_class->connection;
	}
	return mysqli_real_escape_string($this->sharedConn, (string)$value);
}
//End -- escapes special characters in a string
	
//Start -- Test Input Function
function test_input($data) 
{
   $data = trim($data);
   $data = stripslashes($data);
   $data = htmlspecialchars($data);
   return $data;
}
//End -- Test Input Function
}
//End -- String related functions class *****************************************


//Start -- User Privilege class *********************************************
class User_privilege{
	public $pri_array=array();
	public $user_array=array();
	public $db_class;
	public $array_1=array();
	public $array1=array();

// Start -- Constructor
function __construct()
{
	
	require_once "databaseclass.php";
	$this->db_class=new DatabaseClass();				//Call DatabaseClass
	include(__DIR__ . "/confic.php");	//DB Connection, Close function file include
        	$config_class=new Privileges_Heading_DB();			
            $this->array_1=$config_class->mainheading;
			$this->array1=$config_class->subheading;
	
	$value = array();
	$res="select * from privilege_main";
	$row=$this->db_class->fetchdata_array($res);
	
	for($i=0; $i<count($row);$i++)
    {
		$main_id=$row[$i][0];
		$main_name=$row[$i][1];
		$res1="select * from privilege_sub where privilege_main_heading_id='$main_id'";
		$row1=$this->db_class->fetchdata_array($res1);
		for($j=0; $j<count($row1);$j++)
			{
				$value[] = array(
				"main_head_name"=> $row[$i][1],
				"sub_head_name" => $row1[$j][2],
				"sub_head_id" => $row1[$j][0]
				);
			}
	
	}
	$this->pri_array=$value;
	
	
}
// End -- Constructor

function check_privilege($main,$sub,$uid)
{
		
	if(empty($main) || empty($sub)){
		die("Invalid Value")	;
	}else{
		try{
			//Get DB Stored headings name from config
	
            $value=array_search($main,$this->array_1,true);
           
            
            
            $value1=array_search($sub,$this->array1,true);
          
			
			//For Get Sub Heading
			$value_test = '';
			foreach ($this->pri_array as $row) {
				if (($row["main_head_name"] === $value)&&($row["sub_head_name"]==$value1)) {
					$value_test = $row["sub_head_id"];
					break;
					}
				}
			if ($value_test === '') {
				return '';
			}
			//Check user privilege for this user
			$row2 = $this->db_class->fetchOnePrepared(
				"SELECT user_privilege_sub_heading_id FROM user_privilege WHERE user_id = ? AND user_privilege_active_sts = 'Y' AND user_privilege_sub_heading_id = ? LIMIT 1",
				[$uid, $value_test]
			);
			return $row2 !== null ? $value_test : '';
			
		}catch(Exception $e){
				$errormsg=$e->getMessage();
				die("Database exception while performing query result processing.Please try again")	;							
		}
	}
	
}
}
		

            

//End -- User Privilege class *********************************************

	
?>
