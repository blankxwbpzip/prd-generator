<?php
// Block direct access to data directory
http_response_code(403);
header('Location: /');
exit;
