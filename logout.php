<?php
session_start();
session_unset();
session_destroy();
header("Location: http://localhost/medibook1/index.php");
exit;
?>