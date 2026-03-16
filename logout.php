<?php
require_once 'includes/config.php';
session_destroy(); session_start();
flash('success','You have been logged out.'); redirect(SITE_URL.'/login.php');
