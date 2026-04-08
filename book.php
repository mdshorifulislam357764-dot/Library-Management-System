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
        $book_name = trim($_POST['book_name']);
        $category_id = intval($_POST['category_id']);
        $author_id = intval($_POST['author_id']);
        $publisher_id = intval($_POST['publisher_id']);
        $contents = trim($_POST['contents']);
        $no_of_pages = intval($_POST['no_of_pages']);
        $edition = intval($_POST['edition']);
        
        if (empty($book_name)) {
            $message = "Book name is required!";
            $message_type = 'error';
        } elseif ($category_id <= 0 || $author_id <= 0 || $publisher_id <= 0) {
            $message = "Please select valid category, author, and publisher!";
            $message_type = 'error';
        } elseif ($no_of_pages < 0 || $edition < 0) {
            $message = "Pages and edition must be positive numbers!";
            $message_type = 'error';
        } else {
            if (isset($_POST['add'])) {
                $stmt = $conn->prepare("INSERT INTO book (book_name, category_id, author_id, publisher_id, contents, no_of_pages, edition) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("siiisii", $book_name, $category_id, $author_id, $publisher_id, $contents, $no_of_pages, $edition);
                if ($stmt->execute()) {
                    $message = "Book added successfully!";
                } else {
                    handleDBError($conn, "Add book");
                    $message = "Failed to add book!";
                    $message_type = 'error';
                }
            } elseif (isset($_POST['edit'])) {
                $id = intval($_POST['id']);
                $stmt = $conn->prepare("UPDATE book SET book_name = ?, category_id = ?, author_id = ?, publisher_id = ?, contents = ?, no_of_pages = ?, edition = ? WHERE id = ?");
                $stmt->bind_param("siiisiii", $book_name, $category_id, $author_id, $publisher_id, $contents, $no_of_pages, $edition, $id);
                if ($stmt->execute()) {
                    $message = "Book updated successfully!";
                } else {
                    handleDBError($conn, "Update book");
                    $message = "Failed to update book!";
                    $message_type = 'error';
                }
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Check if book is currently issued
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM issue_book WHERE book_id = ? AND returned = 0");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $result = $check_stmt->get_result()->fetch_assoc();
    
    if ($result['count'] > 0) {
        $message = "Cannot delete book! It is currently issued to a member.";
        $message_type = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM book WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = "Book deleted successfully!";
        } else {
            handleDBError($conn, "Delete book");
            $message = "Failed to delete book!";
            $message_type = 'error';
        }
    }
}

// Handle edit button click
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM book WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
}

// Fetch dropdown data
$categories = $conn->query("SELECT * FROM category WHERE status = 'Active' ORDER BY category_name");
$authors = $conn->query("SELECT * FROM author ORDER BY name");
$publishers = $conn->query("SELECT * FROM publisher ORDER BY name");

// Fetch all books with related data
$books = $conn->query("SELECT b.*, c.category_name, a.name as author_name, p.name as publisher_name 
                       FROM book b 
                       LEFT JOIN category c ON b.category_id = c.id 
                       LEFT JOIN author a ON b.author_id = a.id 
                       LEFT JOIN publisher p ON b.publisher_id = p.id 
                       ORDER BY b.id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Book Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="large-container">
        <h1>Book</h1>
        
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
                        <label>Book Name</label>
                        <input type="text" name="book_name" value="<?php echo $edit_id ? sanitize($edit_data['book_name']) : ''; ?>" required maxlength="200">
                    </div>
                    
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" required>
                            <option value="">Select Category</option>
                            <?php 
                            $categories->data_seek(0);
                            while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?php echo sanitize($cat['id']); ?>" 
                                    <?php echo ($edit_id && $edit_data['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo sanitize($cat['category_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Author</label>
                        <select name="author_id" required>
                            <option value="">Select Author</option>
                            <?php 
                            $authors->data_seek(0);
                            while ($author = $authors->fetch_assoc()): ?>
                                <option value="<?php echo sanitize($author['id']); ?>" 
                                    <?php echo ($edit_id && $edit_data['author_id'] == $author['id']) ? 'selected' : ''; ?>>
                                    <?php echo sanitize($author['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Publisher</label>
                        <select name="publisher_id" required>
                            <option value="">Select Publisher</option>
                            <?php 
                            $publishers->data_seek(0);
                            while ($pub = $publishers->fetch_assoc()): ?>
                                <option value="<?php echo sanitize($pub['id']); ?>" 
                                    <?php echo ($edit_id && $edit_data['publisher_id'] == $pub['id']) ? 'selected' : ''; ?>>
                                    <?php echo sanitize($pub['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Contents</label>
                        <input type="text" name="contents" value="<?php echo $edit_id ? sanitize($edit_data['contents']) : ''; ?>" maxlength="255">
                    </div>
                    
                    <div class="form-group">
                        <label>No of Pages</label>
                        <input type="number" name="no_of_pages" value="<?php echo $edit_id ? sanitize($edit_data['no_of_pages']) : ''; ?>" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label>Edition</label>
                        <input type="number" name="edition" value="<?php echo $edit_id ? sanitize($edit_data['edition']) : ''; ?>" min="0">
                    </div>
                    
                    <div class="button-group">
                        <button type="submit" name="<?php echo $edit_id ? 'edit' : 'add'; ?>">
                            <?php echo $edit_id ? 'Edit' : 'Add'; ?>
                        </button>
                        <button type="button" onclick="window.location.href='book.php'">Cancel</button>
                    </div>
                </form>
            </div>
            
            <div class="table-section">
                <table>
                    <thead>
                        <tr>
                            <th>Id</th>
                            <th>BookName</th>
                            <th>Category</th>
                            <th>Author</th>
                            <th>Publisher</th>
                            <th>Contents</th>
                            <th>No of Pages</th>
                            <th>Edition</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $books->fetch_assoc()): ?>
                        <tr id="row-<?php echo sanitize($row['id']); ?>">
                            <td><?php echo sanitize($row['id']); ?></td>
                            <td><?php echo sanitize($row['book_name']); ?></td>
                            <td><?php echo sanitize($row['category_name']); ?></td>
                            <td><?php echo sanitize($row['author_name']); ?></td>
                            <td><?php echo sanitize($row['publisher_name']); ?></td>
                            <td><?php echo sanitize($row['contents']); ?></td>
                            <td><?php echo sanitize($row['no_of_pages']); ?></td>
                            <td><?php echo sanitize($row['edition']); ?></td>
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
            window.location.href = 'book.php?edit=' + id;
        }
        
        function deleteRow(id) {
            if (confirm('Are you sure you want to delete this book?')) {
                window.location.href = 'book.php?delete=' + id;
            }
        }
    </script>
</body>
</html>
