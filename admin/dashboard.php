<?php
// Keep older admin links working by sending them to the main admin dashboard.
header("Location: index.php");
exit();
