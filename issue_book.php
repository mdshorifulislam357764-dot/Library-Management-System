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
        $member_id = intval($_POST['member_id']);
        $book_id = intval($_POST['book_id']);
        $issue_date = $_POST['issue_date'];
        $return_date = $_POST['return_date'];
        
        // Validate inputs
        if ($member_id <= 0 || $book_id <= 0) {
            $message = "Please select valid member and book!";
            $message_type = 'error';
        } elseif (!isValidDate($issue_date) || !isValidDate($return_date)) {
            $message = "Invalid date format!";
            $message_type = 'error';
        } elseif (strtotime($return_date) <= strtotime($issue_date)) {
            $message = "Return date must be after issue date!";
            $message_type = 'error';
        } else {
            if (isset($_POST['add'])) {
                // Check if book is available
                if (!isBookAvailable($conn, $book_id)) {
                    $message = "This book is currently issued to another member and not available!";
                    $message_type = 'error';
                } else {
                    $stmt = $conn->prepare("INSERT INTO issue_book (member_id, book_id, issue_date, return_date) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("iiss", $member_id, $book_id, $issue_date, $return_date);
                    if ($stmt->execute()) {
                        $message = "Book issued successfully!";
                    } else {
                        handleDBError($conn, "Issue book");
                        $message = "Failed to issue book!";
                        $message_type = 'error';
                    }
                }
            } elseif (isset($_POST['edit'])) {
                $id = intval($_POST['id']);
                // Check if book is available (excluding current issue record)
                if (!isBookAvailable($conn, $book_id, $id)) {
                    $message = "This book is currently issued to another member and not available!";
                    $message_type = 'error';
                } else {
                    $stmt = $conn->prepare("UPDATE issue_book SET member_id = ?, book_id = ?, issue_date = ?, return_date = ? WHERE id = ?");
                    $stmt->bind_param("iissi", $member_id, $book_id, $issue_date, $return_date, $id);
                    if ($stmt->execute()) {
                        $message = "Issue record updated successfully!";
                    } else {
                        handleDBError($conn, "Update issue");
                        $message = "Failed to update issue record!";
                        $message_type = 'error';
                    }
                }
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM issue_book WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = "Issue record deleted successfully!";
    } else {
        handleDBError($conn, "Delete issue");
        $message = "Failed to delete issue record!";
        $message_type = 'error';
    }
}

// Handle edit button click
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM issue_book WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
}

// Fetch dropdown data
$members = $conn->query("SELECT * FROM member ORDER BY name");

// Fetch books - if adding new issue, only show available books
if ($edit_id) {
    $books = $conn->query("SELECT * FROM book ORDER BY book_name");
} else {
    // Only show books that are not currently issued
    $books = $conn->query("SELECT b.* FROM book b 
                           WHERE b.id NOT IN (SELECT book_id FROM issue_book WHERE returned = 0)
                           ORDER BY b.book_name");
}

// Fetch all issued books
$issued_books = $conn->query("SELECT ib.*, m.name as member_name, b.book_name 
                               FROM issue_book ib 
                               LEFT JOIN member m ON ib.member_id = m.id 
                               LEFT JOIN book b ON ib.book_id = b.id 
                               WHERE ib.returned = 0
                               ORDER BY ib.id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Issue Book</title>
    <link rel="stylesheet" href="style.css">
    <script>
        function getMemberName(memberId) {
            if (!memberId) return;
            
            fetch('get_member.php?id=' + memberId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('member_name').value = data.name;
                    }
                });
        }
    </script>
</head>
<body>
    <div class="large-container">
        <h1>Issue Book</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo sanitize($message); ?></div>
        <?php endif; ?>
        
        <div class="content-wrapper">
            <div class="form-section">
                <h3>Book</h3>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <?php if ($edit_id): ?>
                        <input type="hidden" name="id" value="<?php echo sanitize($edit_id); ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label>Member</label>
                        <select name="member_id" required>
                            <option value="">Select Member</option>
                            <?php 
                            $members->data_seek(0);
                            while ($member = $members->fetch_assoc()): ?>
                                <option value="<?php echo sanitize($member['id']); ?>" 
                                    <?php echo ($edit_id && $edit_data['member_id'] == $member['id']) ? 'selected' : ''; ?>>
                                    <?php echo sanitize($member['name']) . ' (ID: ' . sanitize($member['id']) . ')'; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Book</label>
                        <select name="book_id" required>
                            <option value="">Select Book</option>
                            <?php 
                            $books->data_seek(0);
                            while ($book = $books->fetch_assoc()): ?>
                                <option value="<?php echo sanitize($book['id']); ?>" 
                                    <?php echo ($edit_id && $edit_data['book_id'] == $book['id']) ? 'selected' : ''; ?>>
                                    <?php echo sanitize($book['book_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" name="issue_date" 
                               value="<?php echo $edit_id ? sanitize($edit_data['issue_date']) : date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Return</label>
                        <input type="date" name="return_date" 
                               value="<?php echo $edit_id ? sanitize($edit_data['return_date']) : ''; ?>" required>
                    </div>
                    
                    <div class="button-group">
                        <button type="submit" name="<?php echo $edit_id ? 'edit' : 'add'; ?>">
                            <?php echo $edit_id ? 'Edit' : 'Add'; ?>
                        </button>
                        <button type="button" onclick="window.location.href='issue_book.php'">Cancel</button>
                    </div>
                </form>
            </div>
            
            <div class="table-section">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Member ID</th>
                            <th>Book</th>
                            <th>Issue Date</th>
                            <th>Return Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $issued_books->fetch_assoc()): ?>
                        <tr id="row-<?php echo sanitize($row['id']); ?>">
                            <td><?php echo sanitize($row['id']); ?></td>
                            <td><?php echo sanitize($row['member_name']); ?></td>
                            <td><?php echo sanitize($row['book_name']); ?></td>
                            <td><?php echo sanitize($row['issue_date']); ?></td>
                            <td><?php echo sanitize($row['return_date']); ?></td>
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
            window.location.href = 'issue_book.php?edit=' + id;
        }
        
        function deleteRow(id) {
            if (confirm('Are you sure you want to delete this issue record?')) {
                window.location.href = 'issue_book.php?delete=' + id;
            }
        }
    </script>
</body>
</html>
