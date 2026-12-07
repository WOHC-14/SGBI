<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

/**
 * Almacena un mensaje flash en la sesión.
 * @param string 
 * @param string 
 */
function set_flash_message($message, $type = 'success') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
}


function display_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        $type = $flash['type'];
        $message = htmlspecialchars($flash['message']);
        
        
        $icon = 'fa-check-circle'; 
        if ($type === 'danger') {
            $icon = 'fa-exclamation-triangle';
        } elseif ($type === 'warning') {
            $icon = 'fa-exclamation-circle';
        }

        echo "<div class='alert alert-{$type}' role='alert'>";
        echo "<i class='fas {$icon}'></i> " . $message;
        echo "</div>";
        

        unset($_SESSION['flash_message']);
    }
}
?>