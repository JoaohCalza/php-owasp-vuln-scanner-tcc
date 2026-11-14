<?php

    if (session_status() == PHP_SESSION_NONE){
        session_start();
    }

    if(isset($_SESSION["security-level"])){
        $lSecurityLevel = $_SESSION["security-level"];
    }else{
        $lSecurityLevel = 0;
    }

    
    require_once 'classes/CustomErrorHandler.php';
    if (!isset($CustomErrorHandler)){
        $CustomErrorHandler = new CustomErrorHandler($lSecurityLevel);
    }

    require_once 'classes/MySQLHandler.php';
    $MySQLHandler = new MySQLHandler($lSecurityLevel);
    
	function format($pMessage, $pLevel) {
		$styles = [
			"I" => "database-informative-message",
			"S" => "database-success-message",
			"F" => "database-failure-message",
			"W" => "database-warning-message"
		];
	
		
		$lStyle = $styles[$pLevel] ?? "database-informative-message";
	
		return "<div class=\"".$lStyle."\">" . htmlspecialchars($pMessage) . "</div>";
	}

	$lErrorDetected = false;
?>

    <!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/1999/REC-html401-19991224/loose.dtd">
	<html lang="en" xml:lang="en">
		<head>
			<title>Set Up Database</title>
			<link rel="shortcut icon" href="./images/favicon.ico" type="image/x-icon" />
    		<link rel="stylesheet" type="text/css" href="./styles/global-styles.css" />
    	</head>
    	<body>
    		<div>&nbsp;</div>
    		<div class="page-title">Setting up the database...</div><br /><br />
    		<div class="label" style="text-align: center;">If you see no error messages, it should be done.</div>
    		<div>&nbsp;</div>
    		<div class="label" style="text-align: center;"><a href="index.php">Continue back to the frontpage.</a></div>
    		<br />
    		<script>
    			try{
    				window.sessionStorage.clear();
    				window.localStorage.clear();
    			}catch(e){
    				alert("Error clearing HTML 5 Local and Session Storage" + e.toString());
    			};
    		</script>
    		<div class="database-success-message">HTML 5 Local and Session Storage cleared unless error popped-up already.</div>
<?php

    try{
    	echo format("Attempting to connect to MySQL server on host " . MySQLHandler::$mMySQLDatabaseHost . " with user name " . MySQLHandler::$mMySQLDatabaseUsername,"I");
    	$MySQLHandler->openDatabaseConnection();
    	echo format("Connected to MySQL server at " . MySQLHandler::$mMySQLDatabaseHost . " as " . MySQLHandler::$mMySQLDatabaseUsername,"I");

    	try{
    		echo format("Preparing to drop database " . MySQLHandler::$mMySQLDatabaseName,"I");
    		$lQueryString = "DROP DATABASE IF EXISTS " . MySQLHandler::$mMySQLDatabaseName;
    		$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    		if (!$lQueryResult) {
    			$lErrorDetected = true;
    			echo format("Was not able to drop database " . MySQLHandler::$mMySQLDatabaseName,"F");
    		}else{
    			echo format("Executed query 'DROP DATABASE IF EXISTS' for database " . MySQLHandler::$mMySQLDatabaseName . " with result ".$lQueryResult,"S");
    		}
    	}catch(Exception $e){
    		
    		echo format("Error was reported while attempting to drop database " . MySQLHandler::$mMySQLDatabaseName,"F");
    		echo format("MySQL sometimes throws errors attempting to drop databases. Here is error in case the error is serious.","I");
    		echo $CustomErrorHandler->FormatError($e, $lQueryString);
    	}

    	echo format("Preparing to create database " . MySQLHandler::$mMySQLDatabaseName,"I");
    	$lQueryString = "CREATE DATABASE " . MySQLHandler::$mMySQLDatabaseName;
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
    		echo format("Was not able to create database " . MySQLHandler::$mMySQLDatabaseName,"F");
    	}else{
    		echo format("Executed query 'CREATE DATABASE' for database " . MySQLHandler::$mMySQLDatabaseName . " with result ".$lQueryResult,"S");
    	}

    	echo format("Switching to use database " . MySQLHandler::$mMySQLDatabaseName,"I");
    	$lQueryString = "USE " . MySQLHandler::$mMySQLDatabaseName;
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
    		echo format("Was not able to use database " . MySQLHandler::$mMySQLDatabaseName,"F");
    	}else{
    		echo format("Executed query 'USE DATABASE' " . MySQLHandler::$mMySQLDatabaseName . " with result ".$lQueryResult,"I");
    	}

		$lQueryString = "
			CREATE TABLE IF NOT EXISTS security_level (
				id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
				level INT NOT NULL DEFAULT 0
			);
		";
		
		$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
		
		if (!$lQueryResult) {
			$lErrorDetected = true;
			echo format("Failed to create 'security_level' table.", "F");
		} else {
			echo format("Successfully created 'security_level' table.", "S");
		
			
			$lAutoIncrementQuery = "ALTER TABLE security_level AUTO_INCREMENT = 1;";
			$lAutoIncrementResult = $MySQLHandler->executeQuery($lAutoIncrementQuery);
		
			if (!$lAutoIncrementResult) {
				$lErrorDetected = true;
				echo format("Failed to set AUTO_INCREMENT to 1.", "F");
			} else {
				echo format("AUTO_INCREMENT set to start at 1.", "S");
			}
		}
		
		
		$lInsertQuery = "INSERT INTO security_level (level) VALUES (0)";
		$lInsertResult = $MySQLHandler->executeQuery($lInsertQuery);
		
		if (!$lInsertResult) {
			$lErrorDetected = true;
			echo format("Failed to insert initial security level.", "F");
		} else {
			echo format("Initial security level set to 0.", "S");
		}

    	$lQueryString = 'CREATE TABLE user_poll_results( '.
    			'cid INT NOT NULL AUTO_INCREMENT, '.
    			'tool_name TEXT, '.
    			'username TEXT, '.
    			'date DATETIME, '.
    			'PRIMARY KEY(cid))';
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'user_poll_results' table.", "F");
    	}else{
			echo format("Successfully created 'user_poll_results' table.", "S");
    	}

    	$lQueryString = 'CREATE TABLE blogs_table( '.
    			 'cid INT NOT NULL AUTO_INCREMENT, '.
    	         'blogger_name TEXT, '.
    	         'comment TEXT, '.
    			 'date DATETIME, '.
    			 'PRIMARY KEY(cid))';
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'blogs_table' table.", "F");
    	}else{
			echo format("Successfully created 'blogs_table' table.", "S");
    	}

		$lQueryString = 'CREATE TABLE accounts (
				cid INT NOT NULL AUTO_INCREMENT,
				username VARCHAR(255) NOT NULL UNIQUE,
				password VARCHAR(255) NOT NULL,
				mysignature TEXT,
				is_admin BOOLEAN DEFAULT FALSE,
				firstname VARCHAR(255),
				lastname VARCHAR(255),
				client_id CHAR(32) NOT NULL UNIQUE,
				client_secret VARCHAR(64) NOT NULL UNIQUE,
				created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY(cid)
			)';
		$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'accounts' table.", "F");
    	}else{
			echo format("Successfully created 'accounts' table.", "S");
    	}

    	$lQueryString = 'CREATE TABLE hitlog( '.
    			 'cid INT NOT NULL AUTO_INCREMENT, '.
    	         'hostname TEXT, '.
    	         'ip TEXT, '.
    			 'browser TEXT, '.
    			 'referer TEXT, '.
    			 'date DATETIME, '.
    			 'PRIMARY KEY(cid))';
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'hitlog' table.", "F");
    	}else{
			echo format("Successfully created 'hitlog' table.", "S");
    	}

		$lQueryString = 'INSERT INTO accounts (username, password, mysignature, is_admin, firstname, lastname, client_id, client_secret) VALUES
			("admin", "adminpass", "g0t r00t?", true, "System", "Administrator", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("adrian", "somepassword", "Zombie Films Rock!", true, "Adrian", "Crenshaw", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("patches", "tortoise", "meow", false, "Patches", "Pester", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("jeremy", "password", "d1373 1337 speak", false, "Jeremy", "Druin", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("bryce", "password", "I Love SANS", false, "Bryce", "Galbraith", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("samurai", "samurai", "Carving fools", false, "Samurai", "WTF", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("dodgerjim", "password", "Rome is burning", false, "Jim", "Rome", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("bobby", "password", "Hank is my dad", false, "Bobby", "Hill", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("simba", "password", "I am a super-cat", false, "Simba", "Lion", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("dreveil", "password", "Preparation H", false, "Dr.", "Evil", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("scotty", "password", "Scotty do", false, "Scotty", "Evil", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("cal", "password", "C-A-T-S Cats Cats Cats", false, "John", "Calipari", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("john", "password", "Do the Duggie!", false, "John", "Wall", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("kevin", "42", "Doug Adams rocks", false, "Kevin", "Johnson", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("dave", "set", "Bet on S.E.T. FTW", false, "Dave", "Kennedy", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("rocky", "stripes", "treats?", false, "Rocky", "Paws", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("tim", "lanmaster53", "Because reconnaissance is hard to spell", false, "Tim", "Tomes", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("ABaker", "SoSecret", "Muffin tops only", true, "Aaron", "Baker", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("PPan", "NotTelling", "Where is Tinker?", false, "Peter", "Pan", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("CHook", "JollyRoger", "Gator-hater", false, "Captain", "Hook", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("james", "i<3devs", "Occupation: Researcher", false, "James", "Jardine", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("ed", "pentest", "Commandline KungFu anyone?", false, "Ed", "Skoudis", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("joe", "holly", "Off by one error", false, "Joe", "Holly", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("peter", "initech123", "I dont like my job", false, "Peter", "Gibbons", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("milton", "stapler", "Wheres my stapler?", false, "Milton", "Waddams", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("bill", "tpsreports", "Did you get the memo?", true, "Bill", "Lumbergh", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("samir", "nojoke123", "No one can pronounce my last name", false, "Samir", "Nagheenanajar", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("michael_b", "michael123", "We fixed the glitch", false, "Michael", "Bolton", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("michael_s", "worldsbestboss", "Worlds Best Boss", true, "Michael", "Scott", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("jim", "bearsbeatsbattlestar", "Pranking Dwight", false, "Jim", "Halpert", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("dwight", "assistant_to_the_regional_manager", "Bears. Beets. Battlestar Galactica.", false, "Dwight", "Schrute", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("pam", "pammy123", "Dunder Mifflin", false, "Pam", "Beesly", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("ryan", "temp123", "I am the temp", false, "Ryan", "Howard", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("derek", "bluestrike", "Im pretty sure theres more to life than being really, really ridiculously good looking", false, "Derek", "Zoolander", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("hansel", "hansel123", "Hansel. Hes so hot right now.", false, "Hansel", "", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("mugatu", "mugatu123", "I invented the piano key necktie!", true, "Jacobim", "Mugatu", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("matilda", "journalist123", "Investigative reporter", false, "Matilda", "Jeffries", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("stackhawk", "Kaakaww", "Swooping in for security", false, "Stack", "Hawk", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("zoolander", "zoolander123", "I am really, really, really, ridiculously good looking", false, "Derek", "Zoolander", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '"),
			("maury", "maury123", "Youre the guy who cant turn left", false, "Maury", "Ballstein", "' . bin2hex(random_bytes(16)) . '", "' . bin2hex(random_bytes(32)) . '");';
		$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
		if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to insert data into 'accounts' table.", "F");
    	}else{
			echo format("Successfully inserted data into 'accounts' table.", "S");
    	}

		$lQueryString = "INSERT INTO `blogs_table` (`cid`, `blogger_name`, `comment`, `date`) VALUES
			(1, 'adrian', 'Welcome to my crappy blog software. :)', '2009-03-01 22:26:12'),
			(2, 'adrian', 'Looks like I got a lot more work to do. Fun, Fun, Fun!!!', '2009-03-01 22:26:54'),
			(3, 'anonymous', 'An anonymous blog? Huh?', '2009-03-01 22:27:11'),
			(4, 'ed', 'I love me some Netcat!!!', '2009-03-01 22:27:48'),
			(5, 'john', 'Listen to Pauldotcom!', '2009-03-01 22:29:04'),
			(6, 'jeremy', 'Mutillidae is fun', '2009-03-01 22:29:49'),
			(7, 'john', 'Chocolate is GOOD!!!', '2009-03-01 22:30:06'),
			(8, 'admin', 'Fear me, for I am ROOT!', '2009-03-01 22:31:13'),
			(9, 'dave', 'Social Engineering is woot-tastic', '2009-03-01 22:31:13'),
			(10, 'kevin', 'Read more Douglas Adams', '2009-03-01 22:31:13'),
			(11, 'jim', 'Bears eat beets', '2009-03-01 22:31:13'),
			(12, 'michael_s', 'I declare BANKRUPTCY!', '2024-10-07 09:00:00'),
			(13, 'jim', 'Just pulled off the ultimate prank on Dwight.', '2024-10-07 09:05:00'),
			(14, 'pam', 'Art school has been really fulfilling.', '2024-10-07 09:10:00'),
			(15, 'dwight', 'Bears. Beets. Battlestar Galactica.', '2024-10-07 09:15:00'),
			(16, 'ryan', 'Starting my new tech venture.', '2024-10-07 09:20:00'),
			(17, 'peter', 'Today, I didnt really do much work. Feels great.', '2024-10-07 09:25:00'),
			(18, 'milton', 'They took my stapler again...', '2024-10-07 09:30:00'),
			(19, 'bill', 'Did you get the memo?', '2024-10-07 09:35:00'),
			(20, 'samir', 'No one can still pronounce my last name...', '2024-10-07 09:40:00'),
			(21, 'michael_b', 'Its not that Michael Bolton!', '2024-10-07 09:45:00'),
			(22, 'mugatu', 'The Derelicte campaign is going great!', '2024-10-07 09:50:00'),
			(23, 'derek', 'Being ridiculously good looking has its perks.', '2024-10-07 09:55:00')";
		$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to insert data into 'blogs_table' table.", "F");
    	}else{
			echo format("Successfully inserted data into 'blogs_table' table.", "S");
    	}

    	$lQueryString = 'CREATE TABLE credit_cards( '.
    			 'ccid INT NOT NULL AUTO_INCREMENT, '.
    	         'ccnumber TEXT, '.
    	         'ccv TEXT, '.
    			 'expiration DATE, '.
    			 'PRIMARY KEY(ccid))';
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'credit_cards' table.", "F");
    	}else{
			echo format("Successfully created 'credit_cards' table.", "S");
    	}

		$lQueryString = "INSERT INTO `credit_cards` (`ccid`, `ccnumber`, `ccv`, `expiration`) VALUES
			(1, '4111111111111111', '123', '2024-10-01 10:01:12'), -- Visa Test Card
			(2, '5555555555554444', '321', '2025-04-01 07:00:12'), -- Mastercard Test Card
			(3, '378282246310005', '231', '2026-03-01 11:55:12'), -- American Express Test Card
			(4, '6011111111111117', '456', '2027-06-01 04:33:12'), -- Discover Test Card
			(5, '4222222222222', '789', '2028-11-01 13:31:13'), -- Visa Short Test Card
			(6, '4000002760003184', '123', '2025-08-01 12:00:00'), -- Visa Debit Test Card
			(7, '2223000048400011', '234', '2026-09-01 09:30:45'), -- Mastercard Debit Test Card
			(8, '6011000990139424', '345', '2027-02-01 15:45:30'), -- Discover Debit Test Card
			(9, '4000000000000002', '456', '2025-05-01 08:15:00'), -- Visa Credit Test Card
			(10, '3566002020360505', '567', '2024-12-01 18:20:10'), -- JCB Test Card
			(11, '5038370200000000', '678', '2026-07-01 11:00:00') -- Maestro Test Card";
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to insert data into 'credit_cards' table.", "F");
    	}else{
			echo format("Successfully inserted data into 'credit_cards' table.", "S");
    	}

    	$lQueryString =
    			'CREATE TABLE pen_test_tools('.
    			'tool_id INT NOT NULL AUTO_INCREMENT, '.
    	        'tool_name TEXT, '.
    	        'phase_to_use TEXT, '.
    			'tool_type TEXT, '.
    			'comment TEXT, '.
    			'PRIMARY KEY(tool_id))';
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'pen_test_tools' table.", "F");
    	}else{
			echo format("Successfully created 'pen_test_tools' table.", "S");
    	}

		$lQueryString = "
		INSERT INTO `pen_test_tools` (`tool_id`, `tool_name`, `phase_to_use`, `tool_type`, `comment`) VALUES
		(1, 'Burp Suite Professional', 'Discovery', 'Interception Proxy', 'Advanced manual testing with automated scanning capabilities.'),
		(2, 'OWASP ZAP', 'Discovery', 'Interception Proxy', 'Free, open-source alternative to Burp Suite with active and passive scanning.'),
		(3, 'Nmap', 'Reconnaissance', 'Network Scanner', 'Highly versatile tool for network discovery and security auditing.'),
		(4, 'Nuclei', 'Discovery', 'Scanner', 'Automated scanner powered by custom templates.'),
		(5, 'SQLMap', 'Exploitation', 'Database Tool', 'Automates database testing.'),
		(6, 'Metasploit Framework', 'Exploitation', 'Exploitation Framework', 'Comprehensive platform for developing, testing, and using exploits.'),
		(7, 'Recon-ng', 'Reconnaissance', 'Framework', 'Web reconnaissance framework with modular structure.'),
		(8, 'Amass', 'Reconnaissance', 'DNS Enumeration Tool', 'Performs subdomain enumeration and DNS reconnaissance.'),
		(9, 'Shodan', 'Discovery', 'Search Engine', 'Search engine for Internet-connected devices.'),
		(10, 'Aquatone', 'Discovery', 'Visual Reconnaissance Tool', 'Captures screenshots of websites for quick inspection.'),
		(11, 'Sublist3r', 'Reconnaissance', 'DNS Enumeration Tool', 'Finds subdomains across multiple sources.'),
		(12, 'Dirsearch', 'Discovery', 'Directory Brute-forcing Tool', 'Brute-forces web directories to discover hidden content.'),
		(13, 'Hydra', 'Exploitation', 'Password Cracking Tool', 'Performs brute force attacks on various services like SSH, FTP, etc.'),
		(14, 'John the Ripper', 'Exploitation', 'Password Cracker', 'Advanced password cracking tool with modular capabilities.'),
		(15, 'Hashcat', 'Exploitation', 'Password Cracker', 'GPU-based password cracking tool for large hash sets.'),
		(16, 'Responder', 'Exploitation', 'Network Attack Tool', 'Intercepts and relays authentication traffic on the network.'),
		(17, 'Aircrack-ng', 'Exploitation', 'Wireless Attack Tool', 'Suite for auditing Wi-Fi networks by capturing and cracking keys.'),
		(18, 'Wireshark', 'Reconnaissance', 'Network Protocol Analyzer', 'Captures and analyzes network traffic.'),
		(19, 'PwnCat', 'Exploitation', 'Post-Exploitation Tool', 'Advanced backdoor framework for remote access.'),
		(20, 'Cobalt Strike', 'Exploitation', 'Red Teaming Tool', 'Commercial tool for advanced adversary simulations.'),
		(21, 'BloodHound', 'Discovery', 'Active Directory Tool', 'Maps out Active Directory relationships for attack path discovery.'),
		(22, 'PowerShell Empire', 'Exploitation', 'Post-Exploitation Tool', 'Framework for managing agents and post-exploitation operations.'),
		(23, 'Ffuf', 'Discovery', 'Fuzzer', 'Fast web fuzzer written in Go. Useful for directory and parameter brute-forcing.'),
		(24, 'Ghidra', 'Analysis', 'Reverse Engineering Tool', 'Open-source reverse engineering suite from NSA.'),
		(25, 'Radare2', 'Analysis', 'Reverse Engineering Tool', 'Powerful command-line framework for binary analysis and exploitation.'),
		(26, 'LinPEAS', 'Discovery', 'Privilege Escalation Tool', 'Searches for potential privilege escalation vectors on Linux systems.'),
		(27, 'Windows Exploit Suggester', 'Discovery', 'Privilege Escalation Tool', 'Suggests exploits based on missing patches.'),
		(28, 'Maltego', 'Reconnaissance', 'OSINT Tool', 'Graphs and correlates public data for OSINT investigations.'),
		(29, 'TheHarvester', 'Reconnaissance', 'OSINT Tool', 'Collects emails, subdomains, and names from public sources.'),
		(30, 'Censys', 'Discovery', 'Search Engine', 'Search engine for Internet-connected devices and services.');";
	
		$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
		
		if (!$lQueryResult) {
			$lErrorDetected = true;
			echo format("Failed to populate 'pen_test_tools' table.", "F");
		} else {
			echo format("Successfully populated 'pen_test_tools' table.", "S");
		}
	
    	$lQueryString =
    			'CREATE TABLE captured_data('.
    				'data_id INT NOT NULL AUTO_INCREMENT, '.
    				'ip_address TEXT, '.
    				'hostname TEXT, '.
    				'port TEXT, '.
    				'user_agent_string TEXT, '.
    				'referrer TEXT, '.
    				'data TEXT, '.
    			 	'capture_date DATETIME, '.
    				'PRIMARY KEY(data_id)'.
    			')';
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'captured_data' table.", "F");
    	}else{
			echo format("Successfully created 'captured_data' table.", "S");
    	}

    	$lQueryString =
    			'CREATE TABLE page_hints('.
    				'page_name VARCHAR(64) NOT NULL, '.
    				'hint_key INT, '.
    				'hint TEXT, '.
    				'PRIMARY KEY(page_name, hint_key)'.
    			')';
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'page_hints' table.", "F");
    	}else{
			echo format("Successfully created 'page_hints' table.", "S");
    	}

    	$lQueryString =
    			'CREATE TABLE page_help('.
    				'page_name VARCHAR(64) NOT NULL, '.
    				'help_text_key INT, '.
    				'order_preference INT, '.
    				'PRIMARY KEY(page_name, help_text_key)'.
    			')';
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'page_help' table.", "F");
    	}else{
			echo format("Successfully created 'page_help' table.", "S");
    	}

    	$lQueryString ="INSERT INTO `page_help` (`page_name`, `help_text_key`, `order_preference`) VALUES
    			('home.php', 0, 5),
    			('home.php', 1, 5),
    			('home.php', 2, 5),
    			('home.php', 3, 5),
    			('home.php', 4, 5),
    			('home.php', 5, 5),
    			('home.php', 6, 5),
    			('home.php', 7, 0),
    			('home.php', 9, 5),
    			('home.php', 24, 5),
    			('home.php', 39, 5),
    			('home.php', 40, 5),
    			('home.php', 57, 5),
    			('home.php', 56, 5),
    			('home.php', 59, 5),
    			('home.php', 60, 0),
    			('home.php', 61, 3),
    			('home.php', 62, 1),
    			('home.php', 64, 4),
    			('add-to-your-blog.php', 8, 0),
    			('add-to-your-blog.php', 10, 2),
    			('add-to-your-blog.php', 53, 2),
    			('add-to-your-blog.php', 11, 3),
    			('add-to-your-blog.php', 55, 3),
    			('add-to-your-blog.php', 12, 1),
    			('add-to-your-blog.php', 13, 1),
    			('add-to-your-blog.php', 14, 1),
    			('add-to-your-blog.php', 30, 1),
    			('add-to-your-blog.php', 48, 1),
    			('add-to-your-blog.php', 54, 1),
    			('add-to-your-blog.php', 56, 1),
    			('add-to-your-blog.php', 59, 1),
    			('page-a.php', 11, 3),
    			('page-a.php', 55, 3),
    			('page-a.php', 12, 1),
    			('page-a.php', 15, 0),
    			('page-a.php', 16, 1),
    			('page-a.php', 17, 1),
    			('page-a.php', 39, 1),
    			('page-a.php', 40, 1),
    			('page-a.php', 56, 1),
    			('page-a.php', 59, 1),
    			('back-button-discussion.php', 11, 3),
    			('back-button-discussion.php', 55, 3),
    			('back-button-discussion.php', 12, 1),
    			('back-button-discussion.php', 18, 1),
    			('back-button-discussion.php', 19, 1),
    			('back-button-discussion.php', 56, 1),
    			('back-button-discussion.php', 59, 1),
    			('browser-info.php', 11, 3),
    			('browser-info.php', 55, 3),
    			('browser-info.php', 12, 1),
    			('browser-info.php', 18, 1),
    			('browser-info.php', 56, 1),
    			('browser-info.php', 59, 1),
    			('capture-data.php', 1, 1),
    			('capture-data.php', 10, 2),
    			('capture-data.php', 53, 2),
    			('capture-data.php', 11, 3),
    			('capture-data.php', 55, 3),
    			('capture-data.php', 12, 1),
    			('capture-data.php', 48, 1),
    			('captured-data.php', 11, 3),
    			('captured-data.php', 55, 3),
    			('captured-data.php', 12, 1),
    			('captured-data.php', 56, 1),
    			('captured-data.php', 59, 1),
    			('client-side-comments.php', 57, 1),
    			('client-side-comments.php', 56, 1),
    			('client-side-comments.php', 59, 1),
    			('form-controls.php', 11, 3),
    			('form-controls.php', 55, 3),
    			('form-controls.php', 12, 1),
    			('form-controls.php', 13, 1),
    			('form-controls.php', 30, 1),
    			('form-controls.php', 51, 1),
    			('form-controls.php', 56, 1),
    			('form-controls.php', 59, 1),
    			('conference-room-lookup.php', 29, 1),
    			('conference-room-lookup.php', 30, 1),
    			('conference-room-lookup.php', 56, 1),
    			('conference-room-lookup.php', 59, 1),
    			('conference-room-lookup.php', 63, 1),
    			('conference-room-lookup.php', 64, 1),
    			('content-security-policy.php', 11, 3),
    			('content-security-policy.php', 55, 3),
    			('content-security-policy.php', 12, 1),
    			('content-security-policy.php', 13, 1),
    			('content-security-policy.php', 20, 1),
    			('content-security-policy.php', 30, 1),
    			('content-security-policy.php', 48, 1),
    			('content-security-policy.php', 56, 1),
    			('content-security-policy.php', 59, 1),
    			('content-security-policy.php', 65, 1),
    			('cors.php', 11, 3),
    			('cors.php', 55, 3),
    			('cors.php', 12, 1),
    			('cors.php', 13, 1),
    			('cors.php', 20, 1),
    			('cors.php', 30, 1),
    			('cors.php', 48, 1),
    			('cors.php', 56, 1),
    			('cors.php', 59, 1),
    			('cors.php', 67, 1),
    			('credits.php', 19, 1),
    			('credits.php', 56, 1),
    			('credits.php', 59, 1),
    			('directory-browsing.php', 9, 1),
    			('directory-browsing.php', 56, 1),
    			('directory-browsing.php', 59, 1),
    			('dns-lookup.php', 11, 3),
    			('dns-lookup.php', 55, 3),
    			('dns-lookup.php', 12, 1),
    			('dns-lookup.php', 13, 1),
    			('dns-lookup.php', 20, 1),
    			('dns-lookup.php', 30, 1),
    			('dns-lookup.php', 48, 1),
    			('dns-lookup.php', 56, 1),
    			('dns-lookup.php', 59, 1),
    			('document-viewer.php', 11, 3),
    			('document-viewer.php', 55, 3),
    			('document-viewer.php', 12, 1),
    			('document-viewer.php', 21, 1),
    			('document-viewer.php', 30, 1),
    			('document-viewer.php', 41, 1),
    			('document-viewer.php', 48, 1),
    			('document-viewer.php', 56, 1),
    			('document-viewer.php', 59, 1),
    			('echo.php', 11, 3),
    			('echo.php', 55, 3),
    			('echo.php', 12, 1),
    			('echo.php', 13, 1),
    			('echo.php', 20, 1),
    			('echo.php', 30, 1),
    			('echo.php', 48, 1),
    			('echo.php', 56, 1),
    			('echo.php', 59, 1),
    			('edit-account-profile.php', 10, 2),
    			('edit-account-profile.php', 11, 3),
    			('edit-account-profile.php', 12, 1),
    			('edit-account-profile.php', 14, 1),
    			('edit-account-profile.php', 16, 3),
    			('edit-account-profile.php', 30, 1),
    			('edit-account-profile.php', 48, 1),
    			('edit-account-profile.php', 53, 2),
    			('edit-account-profile.php', 54, 1),
    			('edit-account-profile.php', 55, 3),
    			('edit-account-profile.php', 56, 1),
    			('edit-account-profile.php', 59, 1),
    			('framing.php', 22, 1),
    			('framing.php', 56, 1),
    			('framing.php', 59, 1),
    			('html5-storage.php', 12, 1),
    			('html5-storage.php', 23, 1),
    			('html5-storage.php', 42, 1),
    			('html5-storage.php', 56, 1),
    			('html5-storage.php', 59, 1),
    			('labs/lab-1.php', 68, 1),
    			('labs/lab-2.php', 69, 1),
    			('labs/lab-3.php', 70, 1),
    			('labs/lab-4.php', 71, 1),
    			('labs/lab-5.php', 72, 1),
    			('labs/lab-6.php', 10, 1),
    			('labs/lab-6.php', 53, 1),
    			('labs/lab-6.php', 73, 1),
    			('labs/lab-7.php', 10, 1),
    			('labs/lab-7.php', 53, 1),
    			('labs/lab-7.php', 74, 1),
    			('labs/lab-8.php', 10, 1),
    			('labs/lab-8.php', 53, 1),
    			('labs/lab-8.php', 75, 1),
    			('labs/lab-9.php', 10, 1),
    			('labs/lab-9.php', 53, 1),
    			('labs/lab-9.php', 76, 1),
    			('labs/lab-10.php', 10, 1),
    			('labs/lab-10.php', 53, 1),
    			('labs/lab-10.php', 77, 1),
    			('labs/lab-11.php', 10, 1),
    			('labs/lab-11.php', 53, 1),
    			('labs/lab-11.php', 78, 1),
    			('labs/lab-12.php', 79, 1),
    			('labs/lab-13.php', 80, 1),
    			('labs/lab-14.php', 81, 1),
    			('labs/lab-15.php', 82, 1),
    			('labs/lab-16.php', 83, 1),
    			('labs/lab-17.php', 84, 1),
    			('labs/lab-18.php', 85, 1),
    			('labs/lab-19.php', 86, 1),
    			('labs/lab-20.php', 87, 1),
    			('labs/lab-21.php', 88, 1),
    			('labs/lab-22.php', 89, 1),
    			('labs/lab-23.php', 90, 1),
    			('labs/lab-24.php', 91, 1),
    			('labs/lab-25.php', 92, 1),
    			('labs/lab-26.php', 93, 1),
    			('labs/lab-27.php', 94, 1),
    			('labs/lab-28.php', 95, 1),
    			('labs/lab-29.php', 96, 1),
    			('labs/lab-30.php', 97, 1),
    			('labs/lab-31.php', 98, 1),
    			('labs/lab-32.php', 99, 1),
    			('labs/lab-33.php', 100, 1),
    			('labs/lab-34.php', 101, 1),
    			('labs/lab-35.php', 102, 1),
    			('labs/lab-36.php', 103, 1),
    			('labs/lab-37.php', 104, 1),
    			('labs/lab-38.php', 105, 1),
    			('labs/lab-39.php', 106, 1),
    			('labs/lab-40.php', 107, 1),
    			('labs/lab-41.php', 108, 1),
    			('labs/lab-42.php', 109, 1),
    			('labs/lab-43.php', 110, 1),
    			('labs/lab-44.php', 111, 1),
    			('labs/lab-45.php', 112, 1),
    			('labs/lab-46.php', 113, 1),
    			('labs/lab-47.php', 114, 1),
    			('labs/lab-48.php', 115, 1),
    			('labs/lab-49.php', 116, 1),
    			('labs/lab-50.php', 117, 1),
    			('labs/lab-51.php', 118, 1),
    			('labs/lab-52.php', 119, 1),
    			('labs/lab-53.php', 120, 1),
    			('labs/lab-54.php', 121, 1),
    			('labs/lab-55.php', 122, 1),
    			('labs/lab-56.php', 123, 1),
    			('labs/lab-57.php', 124, 1),
    			('labs/lab-58.php', 125, 1),
    			('labs/lab-59.php', 126, 1),
    			('labs/lab-60.php', 127, 1),
    			('labs/lab-61.php', 128, 1),
    			('labs/lab-62.php', 129, 1),
    			('labs/lab-63.php', 130, 1),
    			('login.php', 1, 1),
    			('login.php', 10, 2),
    			('login.php', 53, 2),
    			('login.php', 11, 3),
    			('login.php', 55, 3),
    			('login.php', 12, 1),
    			('login.php', 13, 1),
    			('login.php', 25, 1),
    			('login.php', 47, 1),
    			('login.php', 48, 1),
    			('login.php', 54, 1),
    			('login.php', 56, 1),
    			('login.php', 59, 1),
    			('login.php', 60, 1),
    			('password-generator.php', 1, 1),
    			('password-generator.php', 11, 3),
    			('password-generator.php', 55, 3),
    			('password-generator.php', 12, 1),
    			('password-generator.php', 18, 1),
    			('password-generator.php', 56, 1),
    			('password-generator.php', 59, 1),
    			('pen-test-tool-lookup.php', 26, 1),
    			('pen-test-tool-lookup-ajax.php', 26, 1),
    			('pen-test-tool-lookup-ajax.php', 56, 1),
    			('pen-test-tool-lookup-ajax.php', 59, 1),
    			('phpinfo.php', 27, 1),
    			('phpinfo.php', 28, 1),
    			('phpinfo.php', 29, 1),
    			('phpinfo.php', 56, 1),
    			('phpinfo.php', 59, 1),
    			('register.php', 10, 2),
    			('register.php', 11, 3),
    			('register.php', 12, 1),
    			('register.php', 14, 1),
    			('register.php', 30, 1),
    			('register.php', 48, 1),
    			('register.php', 53, 2),
    			('register.php', 54, 1),
    			('register.php', 55, 3),
    			('register.php', 56, 1),
    			('register.php', 59, 1),
    			('rene-magritte.php', 22, 1),
    			('rene-magritte.php', 56, 1),
    			('rene-magritte.php', 59, 1),
    			('robots-txt.php', 9, 1),
    			('robots-txt.php', 29, 1),
    			('robots-txt.php', 43, 1),
    			('robots-txt.php', 56, 1),
    			('robots-txt.php', 59, 1),
    			('repeater.php', 11, 3),
    			('repeater.php', 55, 3),
    			('repeater.php', 12, 1),
    			('repeater.php', 13, 1),
    			('repeater.php', 31, 1),
    			('repeater.php', 32, 1),
    			('repeater.php', 56, 1),
    			('repeater.php', 59, 1),
    			('secret-administrative-pages.php', 6, 1),
    			('secret-administrative-pages.php', 27, 1),
    			('secret-administrative-pages.php', 28, 1),
    			('secret-administrative-pages.php', 29, 1),
    			('secret-administrative-pages.php', 44, 1),
    			('secret-administrative-pages.php', 56, 1),
    			('secret-administrative-pages.php', 59, 1),
    			('set-background-color.php', 11, 3),
    			('set-background-color.php', 55, 3),
    			('set-background-color.php', 12, 1),
    			('set-background-color.php', 33, 1),
    			('set-background-color.php', 56, 1),
    			('set-background-color.php', 59, 1),
    			('show-log.php', 11, 3),
    			('show-log.php', 55, 3),
    			('show-log.php', 12, 1),
    			('show-log.php', 34, 1),
    			('show-log.php', 56, 1),
    			('show-log.php', 59, 1),
    			('page-c.php', 11, 3),
    			('page-c.php', 55, 3),
    			('page-c.php', 12, 1),
    			('page-c.php', 56, 1),
    			('page-c.php', 59, 1),
    			('source-viewer.php', 11, 3),
    			('source-viewer.php', 55, 3),
    			('source-viewer.php', 12, 1),
    			('source-viewer.php', 15, 1),
    			('source-viewer.php', 16, 1),
    			('source-viewer.php', 39, 1),
    			('source-viewer.php', 40, 1),
    			('source-viewer.php', 48, 1),
    			('source-viewer.php', 56, 1),
    			('source-viewer.php', 59, 1),
    			('styling-frame.php', 11, 3),
    			('styling-frame.php', 55, 3),
    			('styling-frame.php', 12, 1),
    			('styling-frame.php', 16, 1),
    			('styling-frame.php', 39, 1),
    			('styling-frame.php', 40, 1),
    			('styling-frame.php', 41, 1),
    			('styling-frame.php', 48, 1),
    			('styling-frame.php', 50, 1),
    			('styling-frame.php', 56, 1),
    			('styling-frame.php', 59, 1),
    			('page-b.php', 10, 2),
    			('page-b.php', 53, 2),
    			('page-b.php', 56, 1),
    			('page-b.php', 59, 1),
    			('ssl-misconfiguration.php', 1, 1),
    			('ssl-misconfiguration.php', 56, 1),
    			('ssl-misconfiguration.php', 59, 1),
    			('ssl-misconfiguration.php', 60, 1),
    			('test-connectivity.php', 11, 3),
    			('test-connectivity.php', 55, 3),
    			('test-connectivity.php', 12, 1),
    			('test-connectivity.php', 13, 1),
    			('test-connectivity.php', 20, 1),
    			('test-connectivity.php', 30, 1),
    			('test-connectivity.php', 48, 1),
    			('test-connectivity.php', 56, 1),
    			('test-connectivity.php', 59, 1),
    			('test-connectivity.php', 131, 1),
    			('text-file-viewer.php', 11, 3),
    			('text-file-viewer.php', 55, 3),
    			('text-file-viewer.php', 12, 1),
    			('text-file-viewer.php', 15, 1),
    			('text-file-viewer.php', 16, 1),
    			('text-file-viewer.php', 30, 1),
    			('text-file-viewer.php', 35, 1),
    			('text-file-viewer.php', 39, 1),
    			('text-file-viewer.php', 40, 1),
    			('text-file-viewer.php', 56, 1),
    			('text-file-viewer.php', 59, 1),
    			('upload-file.php', 46, 1),
    			('upload-file.php', 11, 2),
    			('upload-file.php', 55, 2),
    			('upload-file.php', 12, 2),
    			('upload-file.php', 54, 2),
    			('upload-file.php', 56, 1),
    			('upload-file.php', 59, 1),
    			('user-agent-impersonation.php', 11, 3),
    			('user-agent-impersonation.php', 55, 3),
    			('user-agent-impersonation.php', 18, 1),
    			('user-agent-impersonation.php', 45, 1),
    			('user-agent-impersonation.php', 56, 1),
    			('user-agent-impersonation.php', 59, 1),
    			('user-info.php', 1, 1),
    			('user-info.php', 10, 2),
    			('user-info.php', 53, 2),
    			('user-info.php', 11, 3),
    			('user-info.php', 55, 3),
    			('user-info.php', 12, 1),
    			('user-info.php', 13, 1),
    			('user-info.php', 30, 1),
    			('user-info.php', 54, 1),
    			('user-info.php', 56, 1),
    			('user-info.php', 59, 1),
    			('user-info-xpath.php', 1, 1),
    			('user-info-xpath.php', 11, 3),
    			('user-info-xpath.php', 55, 3),
    			('user-info-xpath.php', 12, 1),
    			('user-info-xpath.php', 13, 1),
    			('user-info-xpath.php', 30, 1),
    			('user-info-xpath.php', 49, 1),
    			('user-info-xpath.php', 54, 1),
    			('user-info-xpath.php', 58, 1),
    			('user-info-xpath.php', 56, 1),
    			('user-info-xpath.php', 59, 1),
    			('user-poll.php', 10, 2),
    			('user-poll.php', 53, 2),
    			('user-poll.php', 11, 3),
    			('user-poll.php', 55, 3),
    			('user-poll.php', 12, 1),
    			('user-poll.php', 14, 1),
    			('user-poll.php', 21, 1),
    			('user-poll.php', 30, 1),
    			('user-poll.php', 54, 1),
    			('user-poll.php', 56, 1),
    			('user-poll.php', 59, 1),
    			('view-someones-blog.php', 11, 3),
    			('view-someones-blog.php', 55, 3),
    			('view-someones-blog.php', 12, 1),
    			('view-someones-blog.php', 14, 1),
    			('view-someones-blog.php', 30, 1),
    			('view-someones-blog.php', 54, 1),
    			('view-someones-blog.php', 56, 1),
    			('view-someones-blog.php', 59, 1),
    			('view-user-privilege-level.php', 11, 3),
    			('view-user-privilege-level.php', 55, 3),
    			('view-user-privilege-level.php', 12, 1),
    			('view-user-privilege-level.php', 25, 1),
    			('view-user-privilege-level.php', 31, 1),
    			('view-user-privilege-level.php', 38, 1),
    			('view-user-privilege-level.php', 56, 1),
    			('view-user-privilege-level.php', 59, 1),
    			('xml-validator.php', 11, 3),
    			('xml-validator.php', 55, 3),
    			('xml-validator.php', 12, 2),
    			('xml-validator.php', 15, 2),
    			('xml-validator.php', 36, 2),
    			('xml-validator.php', 58, 1),
    			('xml-validator.php', 56, 1),
    			('xml-validator.php', 59, 1),
    			('jwt.php', 66, 1)
    			;";

    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to insert data into 'page_help' table.", "F");
    	}else{
			echo format("Successfully inserted data into 'page_help' table.", "S");
    	}

    	$lQueryString =
    		'CREATE TABLE level_1_help_include_files('.
    			'level_1_help_include_file_key INT, '.
    			'level_1_help_include_file_description TEXT, '.
    			'level_1_help_include_file TEXT, '.
    			'PRIMARY KEY(level_1_help_include_file_key)'.
    		')';
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'level_1_help_include_files' table.", "F");
    	}else{
			echo format("Successfully created 'level_1_help_include_files' table.", "S");
    	}

    	



    	$lQueryString ="
    		INSERT INTO level_1_help_include_files (
    			level_1_help_include_file_key,
    			level_1_help_include_file_description,
    			level_1_help_include_file
    		) VALUES
    		(1, 'Topic 1', 'topic-1.inc'),
    		(9, 'Topic 9', 'topic-9.inc'),
    		(10, 'Topic 10', 'topic-10.inc'),
    		(11, 'Topic 11', 'topic-11.inc'),
    		(12, 'Topic 12', 'topic-12.inc'),
    		(13, 'Topic 13', 'topic-13.inc'),
    		(14, 'Topic 14', 'topic-14.inc'),
    		(16, 'Topic 16', 'topic-16.inc'),
    		(18, 'Topic 18', 'topic-18.inc'),
    		(19, 'Topic 19', 'topic-19.inc'),
    		(20, 'Topic 20', 'topic-20.inc'),
    		(21, 'Topic 21', 'topic-21.inc'),
    		(22, 'Topic 22', 'topic-22.inc'),
    		(23, 'Topic 23', 'topic-23.inc'),
    		(25, 'Topic 25', 'topic-25.inc'),
    		(26, 'Topic 26', 'topic-26.inc'),
    		(27, 'Topic 27', 'topic-27.inc'),
    		(28, 'Topic 28', 'topic-28.inc'),
    		(29, 'Topic 29', 'topic-29.inc'),
    		(30, 'Topic 30', 'topic-30.inc'),
    		(31, 'Topic 31', 'topic-31.inc'),
    		(32, 'Topic 32', 'topic-32.inc'),
    		(33, 'Topic 33', 'topic-33.inc'),
    		(36, 'Topic 36', 'topic-36.inc'),
    		(38, 'Topic 38', 'topic-38.inc'),
    		(39, 'Topic 39', 'topic-39.inc'),
    		(40, 'Topic 40', 'topic-40.inc'),
    		(41, 'Topic 41', 'topic-41.inc'),
    		(42, 'Topic 42', 'topic-42.inc'),
    		(43, 'Topic 43', 'topic-43.inc'),
    		(44, 'Topic 44', 'topic-44.inc'),
    		(45, 'Topic 45', 'topic-45.inc'),
    		(46, 'Topic 46', 'topic-46.inc'),
    		(48, 'Topic 48', 'topic-48.inc'),
    		(49, 'Topic 49', 'topic-49.inc'),
    		(50, 'Topic 50', 'topic-50.inc'),
    		(51, 'Topic 51', 'topic-51.inc'),
    		(53, 'Topic 53', 'topic-53.inc'),
    		(54, 'Topic 54', 'topic-54.inc'),
    		(55, 'Topic 55', 'topic-55.inc'),
    		(56, 'Topic 56', 'topic-56.inc'),
    		(57, 'Topic 57', 'topic-57.inc'),
    		(58, 'Topic 58', 'topic-58.inc'),
    		(59, 'Topic 59', 'topic-59.inc'),
    		(60, 'Topic 60', 'topic-60.inc'),
    		(61, 'Topic 61', 'topic-61.inc'),
    		(62, 'Topic 62', 'topic-62.inc'),
    		(63, 'Topic 63', 'topic-63.inc'),
    		(64, 'Topic 64', 'topic-64.inc'),
    		(65, 'Topic 65', 'topic-65.inc'),
    		(66, 'Topic 66', 'topic-66.inc'),
    		(67, 'Topic 67', 'topic-67.inc'),
    		(68, 'Topic 68', 'topic-68.inc'),
    		(69, 'Topic 69', 'topic-69.inc'),
    		(70, 'Topic 70', 'topic-70.inc'),
    		(71, 'Topic 71', 'topic-71.inc'),
    		(72, 'Topic 72', 'topic-72.inc'),
    		(73, 'Topic 73', 'topic-73.inc'),
    		(74, 'Topic 74', 'topic-74.inc'),
    		(75, 'Topic 75', 'topic-75.inc'),
    		(76, 'Topic 76', 'topic-76.inc'),
    		(77, 'Topic 77', 'topic-77.inc'),
    		(78, 'Topic 78', 'topic-78.inc'),
    		(79, 'Topic 79', 'topic-79.inc'),
    		(80, 'Topic 80', 'topic-80.inc'),
    		(81, 'Topic 81', 'topic-81.inc'),
    		(82, 'Topic 82', 'topic-82.inc'),
    		(83, 'Topic 83', 'topic-83.inc'),
    		(84, 'Topic 84', 'topic-84.inc'),
    		(85, 'Topic 85', 'topic-85.inc'),
    		(86, 'Topic 86', 'topic-86.inc'),
    		(87, 'Topic 87', 'topic-87.inc'),
    		(88, 'Topic 88', 'topic-88.inc'),
    		(89, 'Topic 89', 'topic-89.inc'),
    		(90, 'Topic 90', 'topic-90.inc'),
    		(91, 'Topic 91', 'topic-91.inc'),
    		(92, 'Topic 92', 'topic-92.inc'),
    		(93, 'Topic 93', 'topic-93.inc'),
    		(94, 'Topic 94', 'topic-94.inc'),
    		(95, 'Topic 95', 'topic-95.inc'),
    		(96, 'Topic 96', 'topic-96.inc'),
    		(97, 'Topic 97', 'topic-97.inc'),
    		(98, 'Topic 98', 'topic-98.inc'),
    		(99, 'Topic 99', 'topic-99.inc'),
    		(100, 'Topic 100', 'topic-100.inc'),
    		(101, 'Topic 101', 'topic-101.inc'),
    		(102, 'Topic 102', 'topic-102.inc'),
    		(103, 'Topic 103', 'topic-103.inc'),
    		(104, 'Topic 104', 'topic-104.inc'),
    		(105, 'Topic 105', 'topic-105.inc'),
    		(106, 'Topic 106', 'topic-106.inc'),
    		(107, 'Topic 107', 'topic-107.inc'),
    		(108, 'Topic 108', 'topic-108.inc'),
    		(109, 'Topic 109', 'topic-109.inc'),
    		(110, 'Topic 110', 'topic-110.inc'),
    		(111, 'Topic 111', 'topic-111.inc'),
    		(112, 'Topic 112', 'topic-112.inc'),
    		(113, 'Topic 113', 'topic-113.inc'),
    		(114, 'Topic 114', 'topic-114.inc'),
    		(115, 'Topic 115', 'topic-115.inc'),
    		(116, 'Topic 116', 'topic-116.inc'),
    		(117, 'Topic 117', 'topic-117.inc'),
    		(118, 'Topic 118', 'topic-118.inc'),
    		(119, 'Topic 119', 'topic-119.inc'),
    		(120, 'Topic 120', 'topic-120.inc'),
    		(121, 'Topic 121', 'topic-121.inc'),
    		(122, 'Topic 122', 'topic-122.inc'),
    		(123, 'Topic 123', 'topic-123.inc'),
    		(124, 'Topic 124', 'topic-124.inc'),
    		(125, 'Topic 125', 'topic-125.inc'),
    		(126, 'Topic 126', 'topic-126.inc'),
    		(127, 'Topic 127', 'topic-127.inc'),
    		(128, 'Topic 128', 'topic-128.inc'),
    		(129, 'Topic 129', 'topic-129.inc'),
    		(130, 'Topic 130', 'topic-130.inc'),
    		(131, 'Topic 131', 'topic-131.inc'),
    		(999, 'Topic 999', 'topic-999.inc')";

    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to insert data into 'level_1_help_include_files' table.", "F");
    	}else{
			echo format("Successfully inserted data into 'level_1_help_include_files' table.", "S");
    	}

    	$lQueryString =
    			'CREATE TABLE help_texts('.
    				'help_text_key INT, '.
    				'help_text TEXT, '.
    				'PRIMARY KEY(help_text_key)'.
    			')';
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'help_texts' table.", "F");
    	}else{
			echo format("Successfully created 'help_texts' table.", "S");
    	}

    	



    	$lQueryString ="INSERT INTO help_texts (help_text_key, help_text) VALUES
    		(0, 'Help text 0.'),
    		(1, 'Help text 1.'),
    		(2, 'Help text 2.'),
    		(3, 'Help text 3.'),
    		(4, 'Help text 4.'),
    		(5, 'Help text 5.'),
    		(6, 'Help text 6.'),
    		(7, 'Help text 7.'),
    		(8, 'Help text 8.'),
    		(9, 'Help text 9.'),
    		(10, 'Help text 10.'),
    		(11, 'Help text 11.'),
    		(12, 'Help text 12.'),
    		(13, 'Help text 13.'),
    		(14, 'Help text 14.'),
    		(15, 'Help text 15.'),
    		(16, 'Help text 16.'),
    		(17, 'Help text 17.'),
    		(18, 'Help text 18.'),
    		(19, 'Help text 19.'),
    		(20, 'Help text 20.'),
    		(21, 'Help text 21.'),
    		(22, 'Help text 22.'),
    		(23, 'Help text 23.'),
    		(24, 'Help text 24.'),
    		(25, 'Help text 25.'),
    		(26, 'Help text 26.'),
    		(27, 'Help text 27.'),
    		(28, 'Help text 28.'),
    		(29, 'Help text 29.'),
    		(30, 'Help text 30.'),
    		(31, 'Help text 31.'),
    		(32, 'Help text 32.'),
    		(33, 'Help text 33.'),
    		(34, 'Help text 34.'),
    		(35, 'Help text 35.'),
    		(36, 'Help text 36.'),
    		(38, 'Help text 38.'),
    		(39, 'Help text 39.'),
    		(40, 'Help text 40.'),
    		(41, 'Help text 41.'),
    		(42, 'Help text 42.'),
    		(43, 'Help text 43.'),
    		(44, 'Help text 44.'),
    		(45, 'Help text 45.'),
    		(46, 'Help text 46.'),
    		(47, 'Help text 47.'),
    		(48, 'Help text 48.'),
    		(49, 'Help text 49.'),
    		(50, 'Help text 50.'),
    		(51, 'Help text 51.'),
    		(53, 'Help text 53.'),
    		(54, 'Help text 54.'),
    		(55, 'Help text 55.'),
            (63, 'Help text 63.'),
    	    (66, 'Help text 66.'),
    	    (67, 'Help text 67.'),
    	    (131, 'Help text 131.')";

    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to insert data into 'help_texts' table.", "F");
    	}else{
			echo format("Successfully inserted data into 'help_texts' table.", "S");
    	}

    	$lQueryString = 'CREATE TABLE youTubeVideos( '.
    			'recordIndetifier INT NOT NULL, '.
    			'identificationToken VARCHAR(32), '.
    			'title VARCHAR(128),
    			PRIMARY KEY (recordIndetifier),
    			UNIQUE KEY (identificationToken))';
    	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);
    	if (!$lQueryResult) {
    		$lErrorDetected = true;
			echo format("Failed to create 'youTubeVideos' table.", "F");
    	}else{
			echo format("Successfully created 'youTubeVideos' table.", "S");
    	}

    	$lQueryString = "INSERT INTO youTubeVideos(recordIndetifier, identificationToken, title)
    		VALUES
    			(1, 'TQGblhhk-64', 'Video 1'),
    			(2, 'iZPoBXcSYww', 'Video 2'),
    			(3, 'UAb0YZn6WjM', 'Video 3'),
    			(4, 'f-v70H9xgFI', 'Video 4'),
    			(5, 'plv4ilIJbYo', 'Video 5'),
    			(6, 'JST-9GmWA2s', 'Video 6'),
    			(7, 'eGXCK3YieaI', 'Video 7'),
    			(8, 'Mv7wpCIAdp4', 'Video 8'),
                (9, 'DF22sTpcE6w', 'Video 9'),
                (10, 'X47ZkdYnGZI', 'Video 10'),
                (11, '1a652-fvQLA', 'Video 11'),
                (12, 'kSVv0AxlTVk', 'Video 12'),
    			(13, 'la5hTlSDKWg', 'Video 13'),
    			(14, 'YoNlia7B5F0', 'Video 14'),
    			(15, 'yN6hjtNvhMo', 'Video 15'),
    			(16, 'i0nOTA2NNDY', 'Video 16'),
    			(17, 'V3xCPCaaH4s', 'Video 17'),
    			(18, 'eQxIPjasZqA', 'Video 18'),
    			(19, 'UUbeaJiVBAw', 'Video 19'),
    			(99, '7vWTEbOfa-8', 'Video 99'),
    	        (100, 't0uMReqs8Ng', 'Video 100'),
                (137, 'Cazzls2sZVk', 'Video 137'),
    	        (138, '8VCeFRwRmRU', 'Video 138'),
    	        (139, '33CAgRKztqU', 'Video 139'),
    	        (140, 'cZtkVOHRYts', 'Video 140'),
    	        (141, 'Z6IhGGxJidM', 'Video 141'),
    	        (142, 'PsfuaRySts4', 'Video 142'),
    	        (143, 'yHCUd_5A8vo', 'Video 143'),
    	        (144, 'TcUOaeL5SJU', 'Video 144'),
    	        (145, 'e37RtQEnUhU', 'Video 145'),
    	        (146, 'ZNAmmiEQuCM', 'Video 146'),
    	        (147, '0wIUci7s3gM', 'Video 147'),
    	        (148, 'TcgeRab7ayM', 'Video 148'),
    	        (149, 'sJd0ir9-jSc', 'Video 149'),
    	        (150, '79mOiU3GfnQ', 'Video 150'),
                (163, 'MB_96xLh4As', 'Video 163'),
                (164, 'ItUvwGu4Lo4', 'Video 164'),
                (165, 'lUDrlP9x6hA', 'Video 165'),
                (166, '7ePmWhypzBI', 'Video 166'),
                (167, 'tsZdiuRNWRg', 'Video 167'),
                (168, 'l18nZpYiQZM', 'Video 168'),
                (169, 'K_92lb0k9FU', 'Video 169'),
                (170, 'AsZqWHk7_bw', 'Video 170'),
                (171, '9SL9968PgUk', 'Video 171'),
                (172, 'k0U47sS2o8g', 'Video 172'),
                (173, '5ZpM1gQ5PuQ', 'Video 173'),
                (174, 'QLDk5zI2cdM', 'Video 174'),
                (175, 'NPVddIPYn6M', 'Video 175'),
                (176, 'iG7003AC8ys', 'Video 176'),
                (177, 'ehGsDQbMXn8', 'Video 177'),
                (178, 'lT56Z54K-Jo', 'Video 178'),
                (179, 'KlWZ5pKg-PM', 'Video 179'),
                (180, 'C03EUbgRLNE', 'Video 180'),
                (181, 'ISb60TrNp8U', 'Video 181'),
                (182, 'abqyFbeFIq4', 'Video 182'),
                (183, 'fJYyfZNNk5A', 'Video 183'),
                (184, 'bPr8yO_3kOg', 'Video 184'),
                (185, 'a6_TprVx7LE', 'Video 185'),
                (186, 'MpuFW_mkJ3M', 'Video 186'),
                (187, '1lblqC2Favk', 'Video 187'),
                (188, 'jHGNLvSpaLs', 'Video 188'),
                (189, 'ICPqz1Al9fk', 'Video 189'),
                (190, 'fa5LAfXmwoo', 'Video 190'),
                (191, 'pGCBivHNRn8', 'Video 191'),
                (192, 'b6IR2KgiOcw', 'Video 192'),
                (193, 'H2tKdwMcKnk', 'Video 193'),
                (194, 'uSfGeyJKIVA', 'Video 194'),
                (195, 'tBXX_GAK7BU', 'Video 195'),
                (196, 'K6qwqMt_Ldc', 'Video 196'),
                (197, 'KeSUiCr-WGo', 'Video 197'),
                (198, 'RVzs8aCnpHw', 'Video 198'),
                (199, 'ySzxNgQ6Qpk', 'Video 199'),
                (200, 'dId4FS_Gyn4', 'Video 200'),
                (201, '1CJB8BtW0pQ', 'Video 201'),
    	        (202, 'ZSGE8EAHOdA', 'Video 202'),
    	        (203, 'qkkFc_6Gr1k', 'Video 203'),
    	        (204, 'Eqfe_HYX7MU', 'Video 204'),
                (205, 'Hz29n-Swx1w', 'Video 205'),
                (206, 'TpNa09xn34I', 'Video 206'),
                (207, 'inD4iQGGjb8', 'Video 207'),
                (208, 'IgOLBR9bHhE', 'Video 208'),
                (209, 'TO7pmkMh1Tg', 'Video 209'),
                (210, 'HMm5GC6bcYs', 'Video 210'),
                (211, 'leiGAuCgYY0', 'Video 211'),
                (212, 'ot-dSAIEkK8', 'Video 212'),
                (213, 'xV5o3G9wilU', 'Video 213'),
                (214, 'T86igOlSJBM', 'Video 214'),
                (215, 'ixy7Fr0s9Fk', 'Video 215'),
                (216, '7O391fuNZMk', 'Video 216'),
                (217, 'Df8l_epP38k', 'Video 217'),
                (218, 'fXu8KWIrnK4', 'Video 218'),
                (219, '81A_cAxusTM', 'Video 219'),
                (220, 'd8liHExs5tc', 'Video 220'),
                (221, 'ZSUGfIy1ds8', 'Video 221'),
                (222, 'brNL_bvUCck', 'Video 222'),
                (223, 'JrSFc_KeNzc', 'Video 223'),
                (224, 'zaHznZL9SuA', 'Video 224'),
                (225, 'lCmiYKgq-o8', 'Video 225'),
                (226, 'l7WFXv5cXzA', 'Video 226'),
                (227, 'lKX1MIIxFCg', 'Video 227'),
                (228, 'DDbwrMrwOFc', 'Video 228'),
                (229, 'zUwPhHigi_M', 'Video 229'),
                (234, '2-U2s0akMqE', 'Video 234'),
                (235, 'JlLVhdlqe1Q', 'Video 235'),
                (236, '2uWAZsCm-W8', 'Video 236'),
            	(237, 'QDIppL_j6Vo', 'Video 237'),
            	(238, 'CxFuAcThKPA', 'Video 238'),
            	(239, 'qHhceEVLZvg', 'Video 239'),
            	(240, 'xczzcxL6WY0', 'Video 240'),
            	(241, 'Ry884U5YTcs', 'Video 241'),
            	(242, 'eCOkyuLxhl8', 'Video 242'),
            	(243, 'PcXZqUqBJeg', 'Video 243'),
                (244, 'lvi_NM1n5vw', 'Video 244'),
    	        (245, 'zneRNme9h3U', 'Video 245'),
    	        (246, 'oy9Ya7NxDUQ', 'Video 246'),
            	(247, 'akhB55S86kE', 'Video 247'),
            	(248, 'AIQVNlI_A20', 'Video 248'),
            	(249, 'Gdmz3jtqjMM', 'Video 249'),
            	(250, 'bSHfehhCxZI', 'Video 250'),
            	(251, '9bRoL-BOzr0', 'Video 251'),
    	        (252, 'ijsThXgSfHE', 'Video 252'),
    	        (253, 'CUZgNTpJmJ4', 'Video 253'),
    	        (254, '3yCX0MWV820', 'Video 254'),
    	        (255, 'lU_fu-B5QtI', 'Video 255'),
    	        (256, '6FXeO3Wx5wc', 'Video 256'),
    	        (257, 'V_CsaO6RkvM', 'Video 257'),
    	        (258, 'fVv39I0oXHE', 'Video 258'),
    	        (259, 'KqoL60jtBWU', 'Video 259'),
    	        (260, '8', 'Video 260'),
    	        (261, '9', 'Video 261'),
    	        (262, '10', 'Video 262'),
    	        (263, '11', 'Video 263'),
    	        (264, '12', 'Video 264'),
    	        (265, '13', 'Video 265'),
    	        (266, '14', 'Video 266'),
    	        (267, 'UjEblUrWvb4', 'Video 267'),
    	        (268, 'J2kq8EzhnCE', 'Video 268'),
    	        (269, 'QSsLONLS5bk', 'Video 269'),
    	        (270, 'PyHiBzfl0hI', 'Video 270'),
    	        (271, 'NDITrGT9IqM', 'Video 271'),
    	        (272, 'u8z7S1HlCHM', 'Video 272'),
    	        (273, 'MfSKEtbMAjw', 'Video 273'),
    	        (274, 'ydRZoXfZL9k', 'Video 274'),
    	        (275, 'L0FvIGx0Co0', 'Video 275'),
    	        (276, 'TzhKue6jmN0', 'Video 276'),
    	        (277, 'lvVMnPQX8tE', 'Video 277'),
    	        (278, 'UJunZ3Vadsc', 'Video 278'),
    	        (279, 'BT6LrYLKE4A', 'Video 279'),
    	        (280, 'rt-GoLEs6L4', 'Video 280'),
    	        (281, 'OvDnbPbborM', 'Video 281'),
                (282, 'y9vhp0llgNc', 'Video 282'),
                (283, 'BlwFGkj79vk', 'Video 283'),
                (284, 'ERhowYml8Ms', 'Video 284'),
                (285, '6y5jl0y8Ukc', 'Video 285'),
                (286, 'y1EDT6UTvqA', 'Video 286'),
                (287, 'qIT-Hc_RJZI', 'Video 287'),
                (288, 'NtkXw02MsQ4', 'Video 288'),
                (289, '37', 'Video 289'),
                (290, '38', 'Video 290'),
                (291, '39', 'Video 291'),
                (292, 'fyVmA7nlSVo', 'Video 292'),
                (293, 'kr4KD9RJ-hA', 'Video 293'),
                (294, 'ETK7l27eZTs', 'Video 294'),
                (295, 'THnZOa93SOs', 'Video 295'),
                (296, 'LkH_qRqcJzo', 'Video 296'),
                (297, 'ICXErYUJ3sU', 'Video 297'),
                (298, '46', 'Video 298'),
                (299, 'Ddnid67vqq4', 'Video 299'),
                (300, 'px40hbprIOM', 'Video 300'),
                (301, 'DGYVXsrZrug', 'Video 301'),
                (302, 'JJOqPu_oyi8', 'Video 302'),
                (303, 'Gxm1_bkYcZ4', 'Video 303'),
                (304, 'NF8dxs_CQA0', 'Video 304'),
                (305, 'x7ibzMx4c3c', 'Video 305'),
                (306, '54', 'Video 306'),
                (307, '55', 'Video 307'),
                (308, '56', 'Video 308'),
                (309, '57', 'Video 309'),
    	        (310, 'sVgXHH9GSyk', 'Video 310'),
    	        (311, '6BIdjAYCyKc', 'Video 311'),
    	        (312, 'z0USLZLCPPE', 'Video 312'),
    	    	(313, '2fQfma45UMc', 'Video 313'),
                (314, 'Y4TWdPZp2eA', 'Video 314'),
				(315, 'kNSAhKiXctA', 'Video 315')";

    $lQueryResult = $MySQLHandler->executeQuery($lQueryString);
	if (!$lQueryResult) {
		$lErrorDetected = true;
		echo format("Failed to insert data into 'youTubeVideos' table.", "F");
	}else{
		echo format("Successfully inserted data into 'youTubeVideos' table.", "S");
	}

	


	$lAccountXMLFilePath="data/accounts.xml";
	$lPasswordFilePath="passwords/accounts.txt";

	echo format("Trying to build XML version of accounts table to update accounts XML ".$lAccountXMLFilePath,"I");
	echo format("Do not worry. A default version of the file is included if this does not work.","I");

	echo format("Trying to build text version of accounts table to update password text file ".$lPasswordFilePath,"I");
	echo format("Do not worry. A default version of the file is included if this does not work.","I");

	$lAccountsXML = "";
	$lAccountsText = "";
	$lQueryString = "SELECT * FROM accounts;";
	$lQueryResult = $MySQLHandler->executeQuery($lQueryString);

	if (isset($lQueryResult->num_rows) && $lQueryResult->num_rows > 0) {
		$lResultsFound = true;
		$lRecordsFound = $lQueryResult->num_rows;
	}

	if ($lResultsFound){

		echo format("Executed query 'SELECT * FROM accounts'. Found ".$lRecordsFound." records.","S");

		$lAccountsXML = '<?xml version="1.0" encoding="utf-8"?>'.PHP_EOL;
		$lAccountsXML .= "<Accounts>".PHP_EOL;
		$lCounter = 1;
		$cTAB = CHR(9);
		
		$lAccountsText = "CID,Username,Password,Signature,Type,FirstName,LastName,ClientID,ClientSecret".PHP_EOL; 
		
		while($row = $lQueryResult->fetch_object()){
			$lAccountType = $row->is_admin == 'TRUE' ? "Admin" : "User";
			
			
			$lAccountsXML .= $cTAB.'<Account ID="'.$lCounter.'">'.PHP_EOL;
			$lAccountsXML .= $cTAB.$cTAB.'<CID>'.htmlspecialchars($row->cid).'</CID>'.PHP_EOL;
			$lAccountsXML .= $cTAB.$cTAB.'<UserName>'.htmlspecialchars($row->username).'</UserName>'.PHP_EOL;
			$lAccountsXML .= $cTAB.$cTAB.'<Password>'.htmlspecialchars($row->password).'</Password>'.PHP_EOL;
			$lAccountsXML .= $cTAB.$cTAB.'<Signature>'.htmlspecialchars($row->mysignature).'</Signature>'.PHP_EOL;
			$lAccountsXML .= $cTAB.$cTAB.'<Type>'.htmlspecialchars($lAccountType).'</Type>'.PHP_EOL;
			$lAccountsXML .= $cTAB.$cTAB.'<FirstName>'.htmlspecialchars($row->firstname).'</FirstName>'.PHP_EOL;
			$lAccountsXML .= $cTAB.$cTAB.'<LastName>'.htmlspecialchars($row->lastname).'</LastName>'.PHP_EOL;
			$lAccountsXML .= $cTAB.$cTAB.'<ClientID>'.htmlspecialchars($row->client_id).'</ClientID>'.PHP_EOL;
			$lAccountsXML .= $cTAB.$cTAB.'<ClientSecret>'.htmlspecialchars($row->client_secret).'</ClientSecret>'.PHP_EOL;
			$lAccountsXML .= $cTAB.'</Account>'.PHP_EOL;
		
			
			$lAccountsText .= $row->cid.","
						   . $row->username.","
						   . $row->password.","
						   . $row->mysignature.","
						   . $lAccountType.","
						   . $row->firstname.","
						   . $row->lastname.","
						   . $row->client_id.","
						   . $row->client_secret.PHP_EOL;
		
			$lCounter += 1;
		}
		
		$lAccountsXML .= "</Accounts>".PHP_EOL;
		
		try {
			
			if (!is_dir(pathinfo($lAccountXMLFilePath, PATHINFO_DIRNAME))) {
				echo format("Oh no. Trying to create an XML version of the accounts file did not work out. The directory " . $lAccountXMLFilePath . " does not exist.","F");
			}
			if (!is_dir(pathinfo($lPasswordFilePath, PATHINFO_DIRNAME))) {
				echo format("Oh no. Trying to create a text version of the accounts file did not work out. The directory " . $lPasswordFilePath . " does not exist.","F");
			}
			if (!is_writable(pathinfo($lAccountXMLFilePath, PATHINFO_DIRNAME))) {
				echo format("Oh no. Trying to create an XML version of the accounts file did not work out. The directory " . $lAccountXMLFilePath . " is not writable.","F");
			}
			if (!is_writable(pathinfo($lPasswordFilePath, PATHINFO_DIRNAME))) {
				echo format("Oh no. Trying to create a text version of the accounts file did not work out. The directory " . $lPasswordFilePath . " is not writable.","F");
			}

			
			try {
				if (is_writable(pathinfo($lAccountXMLFilePath, PATHINFO_DIRNAME))) {
					file_put_contents($lAccountXMLFilePath, $lAccountsXML);
					echo format("Wrote accounts to " . $lAccountXMLFilePath, "S");
				}else{
					echo format("Could not write accounts XML to " . $lAccountXMLFilePath . " - Directory not writable", "W");
					echo format("Using default version of accounts.xml", "W");
				}
			} catch (Exception $e) {
				echo format("Could not write accounts XML to " . $lAccountXMLFilePath . " - " . $e->getMessage(), "W");
				echo format("Using default version of accounts.xml", "W");
			}
		
			
			try {
				if (is_writable(pathinfo($lPasswordFilePath, PATHINFO_DIRNAME))) {
					file_put_contents($lPasswordFilePath, $lAccountsText);
					echo format("Wrote accounts to " . $lPasswordFilePath, "S");
				}else{
					echo format("Could not write accounts text to " . $lPasswordFilePath . " - Directory not writable", "W");
					echo format("Using default version of accounts.txt", "W");
				}
			} catch (Exception $e) {
				echo format("Could not write accounts text to " . $lPasswordFilePath . " - " . $e->getMessage(), "W");
				echo format("Using default version of accounts.txt", "W");
			}
		
		} catch (Exception $e) {
			$lErrorDetected = true;
			echo $CustomErrorHandler->FormatError($e, $lQueryString);
		}
		
	} else {
		$lErrorDetected = true;
		echo format("Warning: No records found when trying to build XML and text version of accounts table ".$lQueryResult,"W");
	}

	$MySQLHandler->closeDatabaseConnection();

} catch (Exception $e) {
	$lErrorDetected = true;
	echo $CustomErrorHandler->FormatError($e, $lQueryString);
}

if (!$lErrorDetected) {
    
    $lHTTPReferer = $_SERVER["HTTP_REFERER"] ?? "";

    
    $lReferredFromOfflinePage = strpos($lHTTPReferer, "database-offline.php") !== false;

    
    if ($lReferredFromOfflinePage) {
        $lRedirectLocation = "index.php?page=home.php&popUpNotificationCode=SUD1";
    } else {
        $lRedirectLocation = "index.php?page=home.php";
    }

    
    echo "<script>
        if (confirm('Database reset successful. Click OK to continue to the home page. Click Cancel to stay on this page.')) {
            window.location.href = '$lRedirectLocation';
        }
    </script>";
}

$CustomErrorHandler = null;
?>
	</body>
</html>