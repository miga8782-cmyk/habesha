<?php
// ============================================================
// Habesha Jobs – Job Seeker Logout
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
logout_seeker();
flash('info', 'You have been signed out.');
redirect_to('login.php');
