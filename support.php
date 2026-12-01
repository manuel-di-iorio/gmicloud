<?php
$params = $_GET;
$params["tab"] = "support";
header("Location: /admin.php?" . http_build_query($params), true, 302);
exit;
