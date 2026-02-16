<?php
session_start();

if (!isset($_SESSION['test'])) {
    $_SESSION['test'] = 1;
    echo "Session Created";
} else {
    echo "Session Value: " . $_SESSION['test'];
}
