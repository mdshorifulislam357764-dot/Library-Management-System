<?php
include 'config.php';
requireLogin();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Library Management System</h1>
        <a href="category.php" class="menu-button">Category</a>
        <a href="author.php" class="menu-button">Author</a>
        <a href="publisher.php" class="menu-button">Publisher</a>
        <a href="book.php" class="menu-button">Book</a>
        <a href="member.php" class="menu-button">Member</a>
        <a href="issue_book.php" class="menu-button">Issue Book</a>
        <a href="return_book.php" class="menu-button">Return Book</a>
        <a href="logout.php" class="menu-button">Logout</a>
    </div>
</body>
</html>
