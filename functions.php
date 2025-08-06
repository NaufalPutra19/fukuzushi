<?php
    include_once 'configkoneksi.php';
   if (!function_exists('clean_input')) {
    function clean_input($data) {
        // Sanitize the input
        return htmlspecialchars(strip_tags(trim($data)));
    }
}
   ?>
   