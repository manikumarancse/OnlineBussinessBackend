<?php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$secret_key = "MR_FAMS_SUPER_SECURE_SECRET_KEY_2026_123456789";
$issuer = "localhost";
$audience = "localhost";
$issued_at = time();
$expiration_time = $issued_at + (60 * 60); // 1 hour
