<?php
// Admin config wrapper: includes main config.php
$main_config = dirname(__DIR__, 2) . '/includes/config.php';
if (file_exists($main_config)) {
    require_once($main_config);
} else {
    $alt_config = __DIR__ . '/../../includes/config.php';
    if (file_exists($alt_config)) {
        require_once($alt_config);
    }
}
?>
