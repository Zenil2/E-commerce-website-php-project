<?php
     //start session if it has not ready started.

     if(session_status() === PHP_SESSION_NONE){
        session_start();
     }

     //check whether the customer is logged in.
     function is_logged_in():bool{
        return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
     }

     //Get the currently logged-in customer`s ID.
     function current_user_id():?int{
        if (!is_logged_in()){
            return null;
        }
        return (int)$_SESSION['user_id'];
     }

     //Protect pages tha require customer login.
     function require_login(): void{
        if(!is_logged_in()){
            header("Location: login.php");
            exit;
        }
     }

?>