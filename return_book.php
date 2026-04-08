<?php
include 'config.php';
requireLogin();

$message = '';
$message_type = 'success';
$member_name = '';
$book_name = '';
$days_elapsed = 0;
$fine = 0;
$member_id = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['return'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $message = "Invalid request. Please try again.";
        $message_type = 'error';
    } else {
        $member_id = intval($_POST['member_id']);
        $return_date = $_POST['return_date'];
        $fine = floatval($_POST['fine']);
        
        if ($member_id <= 0) {
            $message = "Invalid member ID!";
            $message_type = 'error';
        } elseif (!isValidDate($return_date)) {
            $message = "Invalid return date!";
            $message_type = 'error';
        } else {
            // Get the issue record
            $stmt = $conn->prepare("SELECT * FROM issue_book WHERE member_id = ? AND returned = 0 LIMIT 1");
            $stmt->bind_param("i", $member_id);
            $stmt->execute();
            $issue = $stmt->get_result()->fetch_assoc();
            
            if ($issue) {
                // Validate return date is not before issue date
                if (strtotime($return_date) < strtotime($issue['issue_date'])) {
                    $message = "Return date cannot be before issue date!";
                    $message_type = 'error';
                } else {
                    // Update the issue record
                    $stmt = $conn->prepare("UPDATE issue_book SET returned = 1, actual_return_date = ?, fine = ? WHERE id = ?");
                    $stmt->bind_param("sdi", $return_date, $fine, $issue['id']);
                    if ($stmt->execute()) {
                        $message = "Book returned successfully!";
                        // Clear the form
                        $member_name = '';
                        $book_name = '';
                        $days_elapsed = 0;
                        $fine = 0;
                        $member_id = null;
                    } else {
                        handleDBError($conn, "Return book");
                        $message = "Failed to return book!";
                        $message_type = 'error';
                    }
                }
            } else {
                $message = "No issued book found for this member!";
                $message_type = 'error';
            }
        }
    }
}

// Handle member ID input
if ((isset($_POST['member_id']) && !isset($_POST['return'])) || isset($_GET['member_id'])) {
    $member_id = isset($_POST['member_id']) ? intval($_POST['member_id']) : intval($_GET['member_id']);
    
    if ($member_id > 0) {
        // Get member details
        $stmt = $conn->prepare("SELECT name FROM member WHERE id = ?");
        $stmt->bind_param("i", $member_id);
        $stmt->execute();
        $member_result = $stmt->get_result();
        if ($member_result->num_rows > 0) {
            $member_name = $member_result->fetch_assoc()['name'];
        } else {
            $message = "Member not found!";
            $message_type = 'error';
        }
        
        // Get issued book details
        $stmt = $conn->prepare("SELECT ib.*, b.book_name, ib.return_date 
                                FROM issue_book ib 
                                LEFT JOIN book b ON ib.book_id = b.id 
                                WHERE ib.member_id = ? AND ib.returned = 0 
                                LIMIT 1");
        $stmt->bind_param("i", $member_id);
        $stmt->execute();
        $book_result = $stmt->get_result();
        if ($book_result->num_rows > 0) {
            $book_data = $book_result->fetch_assoc();
            $book_name = $book_data['book_name'];
            
            // Calculate days elapsed
            $return_date_obj = new DateTime($book_data['return_date']);
            $current_date = new DateTime();
            $interval = $return_date_obj->diff($current_date);
            
            // If current date is after return date, calculate fine
            if ($current_date > $return_date_obj) {
                $days_elapsed = $interval->days;
                $fine = $days_elapsed * 10; // 10 per day fine
            } else {
                $days_elapsed = 0;
                $fine = 0;
            }
        } else {
            $message = "No unreturned book found for this member!";
            $message_type = 'error';
        }
    }
}

// Fetch all return records
$returns = $conn->query("SELECT ib.*, m.name as member_name, b.book_name 
                         FROM issue_book ib 
                         LEFT JOIN member m ON ib.member_id = m.id 
                         LEFT JOIN book b ON ib.book_id = b.id 
                         WHERE ib.returned = 1
                         ORDER BY ib.actual_return_date DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Return Book</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="large-container">
        <h1>Return</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo sanitize($message); ?></div>
        <?php endif; ?>
        
        <div class="content-wrapper">
            <div class="form-section">
                <h3>Return</h3>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <div class="form-group">
                        <label>Member ID</label>
                        <input type="number" name="member_id" id="member_id" 
                               value="<?php echo isset($member_id) ? sanitize($member_id) : ''; ?>" 
                               onchange="this.form.submit()" required min="1">
                    </div>
                    
                    <div class="form-group">
                        <label>Member Name</label>
                        <div style="flex: 1; padding: 8px; background-color: #e9e9e9;">
                            <?php echo sanitize($member_name); ?>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Book</label>
                        <div style="flex: 1; padding: 8px; background-color: #e9e9e9;">
                            <?php echo sanitize($book_name); ?>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Return Date</label>
                        <input type="date" name="return_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Days Elapsed</label>
                        <input type="text" name="days_elapsed" class="readonly-field" 
                               value="<?php echo sanitize($days_elapsed); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>Fine</label>
                        <input type="text" name="fine" value="<?php echo sanitize($fine); ?>" readonly>
                    </div>
                    
                    <div class="button-group">
                        <button type="submit" name="return">Return</button>
                        <button type="button" onclick="window.location.href='return_book.php'">Cancel</button>
                    </div>
                </form>
            </div>
            
            <div class="table-section">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Member ID</th>
                            <th>Member Name</th>
                            <th>Book</th>
                            <th>Return Date</th>
                            <th>Days Elp</th>
                            <th>Fine</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $returns->fetch_assoc()): 
                            $return_date_obj = new DateTime($row['return_date']);
                            $actual_return_date_obj = new DateTime($row['actual_return_date']);
                            $interval = $return_date_obj->diff($actual_return_date_obj);
                            $days = $interval->days;
                        ?>
                        <tr>
                            <td><?php echo sanitize($row['id']); ?></td>
                            <td><?php echo sanitize($row['member_id']); ?></td>
                            <td><?php echo sanitize($row['member_name']); ?></td>
                            <td><?php echo sanitize($row['book_name']); ?></td>
                            <td><?php echo sanitize($row['actual_return_date']); ?></td>
                            <td><?php echo sanitize($days); ?></td>
                            <td><?php echo sanitize($row['fine']); ?></td>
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
</body>
</html>
