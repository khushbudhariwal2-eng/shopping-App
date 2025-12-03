<?php
session_start();
require_once 'config.php';

// actions: remove, update, clear
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    if ($action === 'clear') {
        $_SESSION['cart'] = [];
    } elseif ($action === 'remove' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        unset($_SESSION['cart'][$id]);
    } elseif ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($_POST['qty'] as $pid => $q) {
            $p = intval($pid);
            $q = max(0, intval($q));
            if ($q === 0) {
                unset($_SESSION['cart'][$p]);
            } else {
                $_SESSION['cart'][$p] = $q;
            }
        }
    }
}
header("Location: index.php");
exit;
