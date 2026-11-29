<?php

session_start();
require_once __DIR__ . '/functions.php';

//to get user_id if they have logged in
function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

// Prevent guest users from accessing protected pages
function require_login()
{
    if (!is_logged_in()) {
        redirect("/OrphanCare/login.php");
    }
}

//function to get user role to used later
function get_user_role()
{
    if (isset($_SESSION['role'])) {
        return ($_SESSION['role']);
    } else {
        return "guest";
    }
}

//function to check whether user has the right role
function require_role($role)
{
    require_login();

    $current_role = get_user_role();
    if ($current_role !== $role) {
        redirect("/OrphanCare/home.php");
    }
}
    
    session_start();

    if(!isset($_SESSION['user_id']))

?>
