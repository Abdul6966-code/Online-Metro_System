<?php
session_start();
session_destroy();
header('Location: /OnlineMetroSystem/admin/login.php');
exit;
