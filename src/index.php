<?php
// Block direct access to src directory
http_response_code(403);
header('Location: /');
exit;
