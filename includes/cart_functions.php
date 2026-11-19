<?php
    //start session before any html output

    if(session_status() === PHP_SESSION_NONE){
        session_start();
    }
    
    function cart_csrf_token(){
        if(empty($_SESSION['cart_csrf_token'])){
            $_SESSION['cart_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['cart_csrf_token'];
    }

    function cart_verify_csrf(){
        $submittedToken = $_POST['csrf_token'] ?? '';
        return isset($_SESSION['cart_csrf_token']) && is_string($submittedToken) && hash_equals($_SESSION['cart_csrf_token'],
        $submittedToken);   
    }

    function cart_item_count(){
        $count = 0;
        foreach($_SESSION['cart'] ?? [] as $quatity){
            $count += (int)$quatity;
        }
        return $count;
    }

?>