<?php
session_start();
$_SESSION['hide_shipped_notification'] = true;
echo json_encode(['status' => 'success']);
?>