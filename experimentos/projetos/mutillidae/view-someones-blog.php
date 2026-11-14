<?php
	switch ($_SESSION["security-level"]){
		default: 
   		case "0": 
   			
   			$lEnableHTMLControls = false;
   			$lEncodeOutput = false;
   			$lTokenizeAllowedMarkup = false;
   			$lProtectAgainstMethodTampering = false;
   		break;
   		
   		case "1": 
   			
			$lEnableHTMLControls = true;
   			$lEncodeOutput = false;
			$lTokenizeAllowedMarkup = false;
			$lProtectAgainstMethodTampering = false;
		break;
	    		
		case "2":
		case "3":
		case "4":
		case "5": 
			$lEnableHTMLControls = true;
				
  			











   			
   			
			$lEncodeOutput = true;
			
			













			$lTokenizeAllowedMarkup = true;
			
			
			$lProtectAgainstMethodTampering = true;
   		break;
   	}

   	if ($lEnableHTMLControls) {
   		$lHTMLControlAttributes='required="required"';
   	}else{
   		$lHTMLControlAttributes="";
   	}
?>

<div class="page-title">View Blogs</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<fieldset>
	<legend>View Blog Entries</legend>
	<span>
		<a href="./index.php?page=add-to-your-blog.php" style=" text-decoration: none;">
		<img style="vertical-align: middle;" src="./images/add-icon-32-32.png" alt="Add Icon" />
		<span style="font-weight:bold;">&nbsp;Add To Your Blog</span>
		</a>
	</span>
	<form action="index.php?page=view-someones-blog.php" method="post" enctype="application/x-www-form-urlencoded">
		<table>
			<tr id="id-bad-blog-entry-tr" style="display: none;">
				<td class="error-message">
					Validation Error: Please choose blog entries to view
				</td>
			</tr>
			<tr><td></td></tr>
			<tr>
				<td id="id-blog-form-header-td" class="form-header">Select Author and Click to View Blog</td>
			</tr>
			<tr><td></td></tr>
			<tr>
				<td>
					<select name="author" id="id_author_select" autofocus="autofocus" <?php echo $lHTMLControlAttributes ?>>
						<option value="53241E83-76EC-4920-AD6D-503DD2A6BA68">&nbsp;&nbsp;&nbsp;Please Choose Author&nbsp;&nbsp;&nbsp;</option>
						<option value="6C57C4B5-B341-4539-977B-7ACB9D42985A">Show All</option>
						<?php
							try {
								$lQueryResult = $SQLQueryHandler->getUsernames();
								
							    while($row = $lQueryResult->fetch_object()){

									if(!$lEncodeOutput){
										$lUsername = $row->username;
									}else{
										$lUsername = $Encoder->encodeForHTML($row->username);
									}
									
								    echo '<option value="' . $lUsername . '">' . $lUsername . '</option>\n';
									
								}
							} catch (Exception $e) {
								echo $CustomErrorHandler->FormatError($e, $lQueryString);
							}
						?>
					</select>
					<input name="view-someones-blog-php-submit-button" class="button" type="submit" value="View Blog Entries" />
				</td>
			</tr>
			<tr><td></td></tr>
		</table>
	</form>
</fieldset>

<?php
	




	if(isset($_POST["view-someones-blog-php-submit-button"])){
		try {

			






			if($lProtectAgainstMethodTampering){
				$lAuthor = $_POST["author"];
			}else{
				$lAuthor = $_REQUEST["author"];
			}

			if ($lAuthor == "53241E83-76EC-4920-AD6D-503DD2A6BA68" || strlen($lAuthor) == 0){
				echo '<script>document.getElementById("id-bad-blog-entry-tr").style.display="";</script>';
			}else{
				if ($lAuthor == "6C57C4B5-B341-4539-977B-7ACB9D42985A"){
					$lAuthor = "%";
				}

				$lQueryResult = $SQLQueryHandler->getBlogRecord($lAuthor);
				$LogHandler->writeToLog("User viewed blog for {$lAuthor}");
				
				
				echo '<div>&nbsp;</div>';
				echo '<table border="1px" width="90%" class="results-table">';
			    echo '
			    	<tr class="report-header">
			    		<td colspan="4">'.$lQueryResult->num_rows.' Current Blog Entries</td>
			    	</tr>
			    	<tr class="report-header">
			    		<td>&nbsp;</td>
					    <td>Name</td>
					    <td>Date</td>
					    <td>Comment</td>
				    </tr>';

			    $lRowNumber = 0;
			    while($row = $lQueryResult->fetch_object()){
			    	
			    	$lRowNumber++;
			    			    	
			    	


					if(!$lEncodeOutput){
						$lBloggerName = $row->blogger_name;
						$lDate = $row->date;
						$lComment = $row->comment;
					}else{
						$lBloggerName = $Encoder->encodeForHTML($row->blogger_name);
						$lDate = $Encoder->encodeForHTML($row->date);
						$lComment = $Encoder->encodeForHTML($row->comment);
					}
			    	
					







					$lComment = str_ireplace(BOLD_STARTING_TAG, '<span style="font-weight:bold;">', $lComment);
					$lComment = str_ireplace(BOLD_ENDING_TAG, '</span>', $lComment);
					$lComment = str_ireplace(ITALIC_STARTING_TAG, '<span style="font-style: italic;">', $lComment);
					$lComment = str_ireplace(ITALIC_ENDING_TAG, '</span>', $lComment);
					$lComment = str_ireplace(UNDERLINE_STARTING_TAG, '<span style="border-bottom: 1px solid #000000;">', $lComment);
					$lComment = str_ireplace(UNDERLINE_ENDING_TAG, '</span>', $lComment);
										
					echo "<tr>
						<td>{$lRowNumber}</td>
						<td>{$lBloggerName}</td>
						<td>{$lDate}</td>
						<td>{$lComment}</td>
					</tr>\n";
				}
				echo "</table>";
			    		
			}

		} catch (Exception $e) {
			echo $CustomErrorHandler->FormatError($e, $lQueryString);
		}
	}
?>