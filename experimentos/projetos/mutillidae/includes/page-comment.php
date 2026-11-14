<?php










switch ($_SESSION["security-level"]){
case "0": 
	case "1":
		echo '
		<!-- I think the database password is set to blank or perhaps samurai.
			It depends on whether you installed this web app from irongeeks site or
			are using it inside Kevin Johnsons Samurai web testing framework.
			It is ok to put the password in HTML comments because no user will ever see
			this comment. I remember that security instructor saying we should use the
			framework comment symbols (ASP.NET, JAVA, PHP, Etc.)
			rather than HTML comments, but we all know those
			security instructors are just making all this up. -->';
   		break;
	  
   		case "2":
   		case "3":
		case "4":
		case "5": 
		



		break;
}
?>