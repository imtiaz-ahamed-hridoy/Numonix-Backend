<?php

// Check if we can execute logic here
echo json_encode([
    'status' => 'success',
    'message' => 'PHP script executed successfully via HTTP!',
    'env' => config('app.env', 'unknown')
]);
