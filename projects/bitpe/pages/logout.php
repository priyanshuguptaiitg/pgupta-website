<?php
// Bootstrap core.php first so the DB-backed session handler is installed
// before session_start(); otherwise logout destroys a throwaway file session
// and the real DB session survives.
require_once dirname(__DIR__) . '/core.php';
session_unset();
session_destroy();
header("Location: ../index.php");
