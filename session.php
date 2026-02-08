<?php
class Session {
    public static function startUserSession($user) {
        if(session_status() == PHP_SESSION_NONE){
            session_start();
        }
        $_SESSION['user_id'] = $user->id;
        $_SESSION['username'] = $user->username;
        $_SESSION['role'] = $user->role;
    }

    public static function logout() {
        if(session_status() == PHP_SESSION_NONE){
            session_start();
        }
        session_unset();
        session_destroy();
    }

    public static function isLoggedIn() {
        if(session_status() == PHP_SESSION_NONE){
            session_start();
        }
        return isset($_SESSION['user_id']);
    }
}
?>
