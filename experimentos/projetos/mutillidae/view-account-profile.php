<?php

    switch ($_SESSION["security-level"]){
	default: 
        case "0": 
        case "1": 
            
            $lProtectAgainstIDOR = false;
            $lProtectAgainstPasswordLeakage = false;
            $lEncodeOutput = false;
            break;
            
        case "2":
        case "3":
        case "4":
        case "5": 
            



            $lProtectAgainstIDOR = true;
            $lProtectAgainstPasswordLeakage = true;
            $lEncodeOutput = true;
            break;
    }
    
?>

<div class="page-title">View Profile</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<?php

    if($lProtectAgainstIDOR){
        if(isset($_SESSION["uid"])){
           $lUserUID = $_SESSION["uid"];
        }else{
            $lUserUID = null;
        } 
    }else{
        if(isset($_REQUEST['uid'])){
            $lUserUID = $_REQUEST['uid'];
        }else{
            if(isset($_COOKIE['uid'])){
                $lUserUID = $_COOKIE['uid'];
            }else{
                $lUserUID = null;
            } 
        } 
    } 
    
    $lUserLoggedIn = !(is_null($lUserUID));

    $lCID = "";
	$lUsername = "";
    $lPassword = "";
    $lSignature = "";
    $lFirstName = "";
    $lLastName = "";
    $lIsAdmin = "";
    $lClientSecret = "";
    $lClientID = "";
    $lResultsFound = false;
	$lAccountType = "User";
			
    
    if($lUserLoggedIn){
        try {
               $lQueryResult = $SQLQueryHandler->getUserAccountByID($lUserUID);
               $LogHandler->writeToLog("Got account with UID : " . $lUserUID);
               
               if (isset($lQueryResult->num_rows)){
                   $lResultsFound = $lQueryResult->num_rows > 0;
               }

               if($lResultsFound){
                   $row = $lQueryResult->fetch_object();
                   
                    if(!$lEncodeOutput){
                        $lCID = $row->cid;
                        $lUsername = $row->username;
                        if (!$lProtectAgainstPasswordLeakage){
                            $lPassword = $row->password;
                        }
                        $lSignature = $row->mysignature;
                        $lFirstName = $row->firstname;  
                        $lLastName = $row->lastname;    
                        $lIsAdmin = $row->is_admin;     
                        $lClientSecret = $row->client_secret;       
                        $lClientID = $row->client_id;         
                    }else{
                        $lCID = $Encoder->encodeForHTML($row->cid);
                        $lUsername = $Encoder->encodeForHTML($row->username);
                        if (!$lProtectAgainstPasswordLeakage){
                            $lPassword = $Encoder->encodeForHTML($row->password);
                        }
                        $lSignature = $Encoder->encodeForHTML($row->mysignature);
                        $lFirstName = $Encoder->encodeForHTML($row->firstname);  
                        $lLastName = $Encoder->encodeForHTML($row->lastname);    
                        $lIsAdmin = $Encoder->encodeForHTML($row->is_admin);     
                        $lClientSecret = $Encoder->encodeForHTML($row->client_secret);       
                        $lClientID = $Encoder->encodeForHTML($row->client_id);         
                    } 

					$lAccountType = $row->is_admin == 'TRUE' ? "Admin" : "User";
			
                } 
               
        } catch (Exception $e) {
            echo $CustomErrorHandler->FormatError($e, "Failed to get account");
            $LogHandler->writeToLog("Failed to get account with UID : " . $lUserUID);
        }
    } 
?>

<span>
    <a style="text-decoration: none; cursor: pointer;" href="./webservices/rest/ws-user-account.php">
        <img style="vertical-align: middle;" src="./images/ajax_logo-75-79.jpg" height="75px" width="78px" alt="AJAX" />
        <span style="font-weight:bold;">Switch to RESTful Web Service Version of this Page</span>
    </a>
</span>

<div id="id-edit-account-profile-form-div" style="display:hidden;">
    <table>
        <tr><td>&nbsp;</td></tr>
        <tr>
            <td colspan="2" class="form-header" id="user-profile-header">User Profile</td>
        </tr>
        <tr>
            <td class="label">ID</td>
            <td><?php echo $lCID; ?></td>
        </tr>
        <tr>
            <td class="label">First Name</td>
            <td><?php echo $lFirstName; ?></td>
        </tr>
        <tr>
            <td class="label">Last Name</td>
            <td><?php echo $lLastName; ?></td>
        </tr>
        <tr>
            <td class="label">Username</td>
            <td><?php echo $lUsername; ?></td>
        </tr>
        <tr>
            <td class="label">Password</td>
            <td><?php echo $lPassword; ?></td>
        </tr>
        <tr>
            <td class="label">Signature</td>
            <td><?php echo $lSignature; ?></td>
        </tr>
        <tr>
            <td class="label">Account Type</td>
            <td><?php echo $lAccountType; ?></td>
        </tr>
        <tr>
            <td class="label">Client ID</td>
            <td><?php echo $lClientID; ?></td>
        </tr>
        <tr>
            <td class="label">Client Secret</td>
            <td><?php echo $lClientSecret; ?></td>
        </tr>
    </table>
</div>

<div id="id-profile-not-found-div" style="text-align: center; display: none;">
    <table>
        <th>
            <td style="text-align:center;" class="label">User profile not found. You may <a href="index.php?page=login.php">login here</a></td>
        </th>
        <tr><td></td></tr>
        <tr><td></td></tr>
        <tr>
            <td style="text-align:center; font-style: italic;">
                Dont have an account? <a href="index.php?page=register.php">Please register here</a>
            </td>
        </tr>
    </table>
</div>

<script>
    var lResultsFound = <?php echo $lResultsFound?"true":"false"; ?>;
    if (lResultsFound){
        document.getElementById("id-edit-account-profile-form-div").style.display="";
        document.getElementById("id-profile-not-found-div").style.display="none";
    }else{
        document.getElementById("id-edit-account-profile-form-div").style.display="none";
        document.getElementById("id-profile-not-found-div").style.display="";
    }// end if lResultsFound
</script>
