<?php
session_start();
session_destroy();
header("Location: index.php?msg=Anda+telah+logout");
exit();
?>