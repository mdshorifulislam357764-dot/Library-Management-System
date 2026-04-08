<?php
include 'config.php';
requireLogin();
header('Content-Type: application/json');

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    if ($id > 0) {
        $stmt = $conn->prepare("SELECT name FROM member WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            echo json_encode(['success' => true, 'name' => $row['name']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Member not found']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid member ID']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Member ID required']);
}
?>
