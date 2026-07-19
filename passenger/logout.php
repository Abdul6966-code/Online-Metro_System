<?php
session_start();
session_destroy();
header('Location: /OnlineMetroSystem/passenger/login.php');
exit;
