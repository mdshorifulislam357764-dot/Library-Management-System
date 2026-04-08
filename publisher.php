<?php
include 'config.php';
requireLogin();

$message = '';
$message_type = 'success';
$edit_id = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $message = "Invalid request. Please try again.";
        $message_type = 'error';
    } else {
        $name = trim($_POST['name']);
        $address = trim($_POST['address']);
        $phone = trim($_POST['phone']);
        
        if (empty($name)) {
            $message = "Publisher name is required!";
            $message_type = 'error';
        } else {
            if (isset($_POST['add'])) {
                $stmt = $conn->prepare("INSERT INTO publisher (name, address, phone) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $name, $address, $phone);
                if ($stmt->execute()) {
                    $message = "Publisher added successfully!";
                } else {
                    handleDBError($conn, "Add publisher");
                    $message = "Failed to add publisher!";
                    $message_type = 'error';
                }
            } elseif (isset($_POST['edit'])) {
                $id = intval($_POST['id']);
                $stmt = $conn->prepare("UPDATE publisher SET name = ?, address = ?, phone = ? WHERE id = ?");
                $stmt->bind_param("sssi", $name, $address, $phone, $id);
                if ($stmt->execute()) {
                    $message = "Publisher updated successfully!";
                } else {
                    handleDBError($conn, "Update publisher");
                    $message = "Failed to update publisher!";
                    $message_type = 'error';
                }
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Check if publisher is used by any books
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM book WHERE publisher_id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $result = $check_stmt->get_result()->fetch_assoc();
    
    if ($result['count'] > 0) {
        $message = "Cannot delete publisher! It is being used by " . $result['count'] . " book(s).";
        $message_type = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM publisher WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = "Publisher deleted successfully!";
        } else {
            handleDBError($conn, "Delete publisher");
            $message = "Failed to delete publisher!";
            $message_type = 'error';
        }
    }
}

// Handle edit button click
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM publisher WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
}

// Fetch all publishers
$publishers = $conn->query("SELECT * FROM publisher ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Publisher Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="large-container">
        <h1>Publisher</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo sanitize($message); ?></div>
        <?php endif; ?>
        
        <div class="content-wrapper">
            <div class="form-section">
                <h3>Publisher</h3>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <?php if ($edit_id): ?>
                        <input type="hidden" name="id" value="<?php echo sanitize($edit_id); ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" value="<?php echo $edit_id ? sanitize($edit_data['name']) : ''; ?>" required maxlength="100">
                    </div>
                    
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address"><?php echo $edit_id ? sanitize($edit_data['address']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" value="<?php echo $edit_id ? sanitize($edit_data['phone']) : ''; ?>" maxlength="20">
                    </div>
                    
                    <div class="button-group">
                        <button type="submit" name="<?php echo $edit_id ? 'edit' : 'add'; ?>">
                            <?php echo $edit_id ? 'Edit' : 'Add'; ?>
                        </button>
                        <button type="button" onclick="window.location.href='publisher.php'">Cancel</button>
                    </div>
                </form>
            </div>
            
            <div class="table-section">
                <table>
                    <thead>
                        <tr>
                            <th>Id</th>
                            <th>Name</th>
                            <th>Address</th>
                            <th>Phone</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $publishers->fetch_assoc()): ?>
                        <tr id="row-<?php echo sanitize($row['id']); ?>">
                            <td><?php echo sanitize($row['id']); ?></td>
                            <td><?php echo sanitize($row['name']); ?></td>
                            <td><?php echo sanitize($row['address']); ?></td>
                            <td><?php echo sanitize($row['phone']); ?></td>
                            <td>
                                <button onclick="editRow(<?php echo $row['id']; ?>); event.stopPropagation();" style="padding: 8px 20px; margin: 0 5px;">Edit</button>
                                <button onclick="deleteRow(<?php echo $row['id']; ?>); event.stopPropagation();" style="padding: 8px 20px; margin: 0 5px; background-color: #ff6b6b; color: white;">Delete</button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 20px;">
            <button onclick="window.location.href='dashboard.php'">Back to Dashboard</button>
        </div>
    </div>
    
    <script>
        function editRow(id) {
            window.location.href = 'publisher.php?edit=' + id;
        }
        
        function deleteRow(id) {
            if (confirm('Are you sure you want to delete this publisher?')) {
                window.location.href = 'publisher.php?delete=' + id;
            }
        }
    </script>
</body>
</html>
