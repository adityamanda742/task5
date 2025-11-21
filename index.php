<link rel="stylesheet" href="style.css">
<?php
session_start();
require_once 'config.php';
 
// Authentication Check: Redirect to login if user is not logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head><title>Blog Posts (Read)</title></head>
<body>
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?>.</h1>
    <p><a href="create.php">➕ New Post</a> | <a href="logout.php">🚪 Logout</a></p>

    <h2>Blog Posts</h2>
    <?php
    // Query to retrieve all posts along with the author's username
    $sql = "SELECT p.id, p.title, p.content, p.created_at, u.username, p.user_id 
            FROM posts p INNER JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC";
    
    if($result = mysqli_query($link, $sql)){
        if(mysqli_num_rows($result) > 0){
            while($row = mysqli_fetch_array($result)){
                echo "<div>";
                    echo "<h3>" . htmlspecialchars($row['title']) . "</h3>";
                    echo "<p>By " . htmlspecialchars($row['username']) . " on " . $row['created_at'] . "</p>";
                    // Display a snippet of the content
                    echo "<p>" . substr(htmlspecialchars($row['content']), 0, 150) . "...</p>";
                    
                    // CRUD Actions
                    // Authorization Check: Only show Edit/Delete if the post belongs to the logged-in user
                    if ($row['user_id'] === $_SESSION['id']) {
                        echo "<a href='update.php?id=". $row['id'] . "'>✏️ Edit</a> | ";
                        echo "<a href='delete.php?id=". $row['id'] . "'>🗑️ Delete</a>";
                    }
                echo "</div><hr>";
            }
            mysqli_free_result($result);
        } else{
            echo '<p>No posts found. Create one!</p>';
        }
    }
    mysqli_close($link);
    ?>
</body>
</html>
<form method="GET" action="index.php" style="margin-bottom: 20px;">
    <input type="text" name="search" placeholder="Search by title or content..." 
           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
    <input type="submit" value="Search">
    <?php if (isset($_GET['search'])): ?>
        <a href="index.php">Clear Search</a>
    <?php endif; ?>
</form>

// --- SEARCH LOGIC START ---
$search_query = "";
$search_term = "";
$param_type = "";
$param_value = [];

// 1. Check if a search term was submitted via the GET method
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_term = trim($_GET['search']);
    $search_like = '%' . $search_term . '%';

    // Build the WHERE clause for search (Search by title OR content)
    $search_query = " WHERE p.title LIKE ? OR p.content LIKE ? ";
    
    // Set up parameters for prepared statement (using 'ss' for two strings)
    $param_type = "ss";
    $param_value = [$search_like, $search_like];
}

// 2. Construct the full SQL query
// Note: We include the $search_query placeholder here
$sql = "SELECT p.id, p.title, p.content, p.created_at, u.username, p.user_id 
        FROM posts p INNER JOIN users u ON p.user_id = u.id "
        . $search_query 
        . " ORDER BY p.created_at DESC";

// 3. Execute the Query
if ($stmt = mysqli_prepare($link, $sql)) {
    
    // Bind parameters if a search term exists
    if (!empty($param_value)) {
        mysqli_stmt_bind_param($stmt, $param_type, ...$param_value);
    }
    
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        
        // ... now you loop through $row = mysqli_fetch_array($result) ...
    }
    // ... rest of the existing code using the $result ...
}
// --- SEARCH LOGIC END ---

// --- PAGINATION LOGIC START ---

// Define pagination constants
$posts_per_page = 5; // Display 5 posts per page
$current_page = 1;

// Determine the current page number from the URL
if (isset($_GET['page']) && is_numeric($_GET['page'])) {
    $current_page = (int)$_GET['page'];
}

// 1. Count Total Rows (considering the search filter)
$count_sql = "SELECT COUNT(p.id) FROM posts p INNER JOIN users u ON p.user_id = u.id " . $search_query;

if ($count_stmt = mysqli_prepare($link, $count_sql)) {
    if (!empty($param_value)) {
        mysqli_stmt_bind_param($count_stmt, $param_type, ...$param_value);
    }
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $total_posts = mysqli_fetch_row($count_result)[0];
    mysqli_stmt_close($count_stmt);
} else {
    $total_posts = 0;
}

$total_pages = ceil($total_posts / $posts_per_page);

// Calculate the SQL OFFSET
$offset = ($current_page - 1) * $posts_per_page;

// 2. Construct the full SQL query with LIMIT and OFFSET
$sql = "SELECT p.id, p.title, p.content, p.created_at, u.username, p.user_id 
        FROM posts p INNER JOIN users u ON p.user_id = u.id "
        . $search_query 
        . " ORDER BY p.created_at DESC LIMIT ? OFFSET ?"; // Added LIMIT/OFFSET

// 3. Execute the Query
if ($stmt = mysqli_prepare($link, $sql)) {
    
    // Add parameters for LIMIT and OFFSET (i for integer)
    $final_param_type = $param_type . "ii";
    $final_param_value = array_merge($param_value, [$posts_per_page, $offset]);
    
    mysqli_stmt_bind_param($stmt, $final_param_type, ...$final_param_value);
    
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        // ... (Loop through results as before) ...
    }
}

// --- PAGINATION LOGIC END ---

// --- PAGINATION LINKS START ---
$query_params = $_GET; // Preserve any existing GET parameters (like 'search')

if ($total_pages > 1) {
    echo "<div style='margin-top: 30px;'>";
    
    // Link to the Previous page
    if ($current_page > 1) {
        $query_params['page'] = $current_page - 1;
        $prev_url = '?' . http_build_query($query_params);
        echo "<a href='" . htmlspecialchars($prev_url) . "'>&laquo; Previous</a> ";
    }
    
    // Display Page Numbers (simplified version)
    for ($i = 1; $i <= $total_pages; $i++) {
        $query_params['page'] = $i;
        $page_url = '?' . http_build_query($query_params);
        if ($i == $current_page) {
            echo " <strong>$i</strong> ";
        } else {
            echo " <a href='" . htmlspecialchars($page_url) . "'>$i</a> ";
        }
    }
    
    // Link to the Next page
    if ($current_page < $total_pages) {
        $query_params['page'] = $current_page + 1;
        $next_url = '?' . http_build_query($query_params);
        echo " <a href='" . htmlspecialchars($next_url) . "'>Next &raquo;</a>";
    }
    
    echo "</div>";
}
// --- PAGINATION LINKS END ---