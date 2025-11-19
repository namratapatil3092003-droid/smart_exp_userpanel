<?php
include 'config.php';
session_start();

// Example logged-in user (replace with real session value when available)
$user_id = 5;

// helper to escape input for SQL
function esc($conn, $v) { return mysqli_real_escape_string($conn, trim($v)); }

// --------------------
// HANDLE ADD (POST)
// --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_expense'])) {
    $date = esc($conn, $_POST['date'] ?? '');
    $category = esc($conn, $_POST['category'] ?? '');
    $description = esc($conn, $_POST['description'] ?? '');
    $payment = esc($conn, $_POST['payment'] ?? '');
    $amount = esc($conn, $_POST['amount'] ?? '0');

    $bill_filename = '';
    if (!empty($_FILES['bill']['name'])) {
        $target = 'uploads/' . time() . '_' . basename($_FILES['bill']['name']);
        if (move_uploaded_file($_FILES['bill']['tmp_name'], $target)) {
            $bill_filename = $target;
        }
    }

    $sql = "INSERT INTO expenses (user_id, date, category, description, amount, payment_mode, bill_filename)
            VALUES ('{$user_id}','{$date}','{$category}','{$description}','{$amount}','{$payment}','{$bill_filename}')";
    mysqli_query($conn, $sql);

    // redirect back to avoid re-submission; preserve search/page if present
    $q = isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : '';
    header("Location: expense.php?q=" . (isset($_GET['q'])?urlencode($_GET['q']):'') );
    exit;
}

// --------------------
// HANDLE UPDATE (POST)
// --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_expense'])) {
    $id = intval($_POST['edit_id'] ?? 0);
    if ($id) {
        $date = esc($conn, $_POST['date'] ?? '');
        $category = esc($conn, $_POST['category'] ?? '');
        $description = esc($conn, $_POST['description'] ?? '');
        $payment = esc($conn, $_POST['payment'] ?? '');
        $amount = esc($conn, $_POST['amount'] ?? '0');

        $bill_query = '';
        if (!empty($_FILES['bill']['name'])) {
            $target = 'uploads/' . time() . '_' . basename($_FILES['bill']['name']);
            if (move_uploaded_file($_FILES['bill']['tmp_name'], $target)) {
                $bill_query = ", bill_filename='" . mysqli_real_escape_string($conn, $target) . "'";
            }
        }

        $sql = "UPDATE expenses SET date='$date', category='$category', description='$description',
                amount='$amount', payment_mode='$payment' $bill_query WHERE id='$id' AND user_id='$user_id'";
        mysqli_query($conn, $sql);
    }

    // redirect back to list page (remove edit param)
    header("Location: expense.php");
    exit;
}

// --------------------
// HANDLE DELETE (GET)
// --------------------
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    if ($del_id) {
        // optionally remove file: you can uncomment unlink if you want to delete files too
        $resfile = mysqli_query($conn, "SELECT bill_filename FROM expenses WHERE id='$del_id' AND user_id='$user_id' LIMIT 1");
        if ($resfile && mysqli_num_rows($resfile)) {
            $frow = mysqli_fetch_assoc($resfile);
            // if (isset($frow['bill_filename']) && file_exists($frow['bill_filename'])) unlink($frow['bill_filename']);
        }
        mysqli_query($conn, "DELETE FROM expenses WHERE id='$del_id' AND user_id='$user_id'");
    }
    header("Location: expense.php");
    exit;
}

// --------------------
// VIEW / EDIT PARAMS (used to open modal when present)
// --------------------
$view_id = isset($_GET['view']) ? intval($_GET['view']) : 0;
$edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$view_row = null;
$edit_row = null;
if ($view_id) {
    $r = mysqli_query($conn, "SELECT * FROM expenses WHERE id='$view_id' AND user_id='$user_id' LIMIT 1");
    if ($r && mysqli_num_rows($r)) $view_row = mysqli_fetch_assoc($r);
}
if ($edit_id) {
    $r = mysqli_query($conn, "SELECT * FROM expenses WHERE id='$edit_id' AND user_id='$user_id' LIMIT 1");
    if ($r && mysqli_num_rows($r)) $edit_row = mysqli_fetch_assoc($r);
}

// --------------------
// SEARCH & PAGINATION
// --------------------
$per_page = 5; // as requested
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$q = isset($_GET['q']) ? esc($conn, $_GET['q']) : '';

$where = "WHERE user_id='{$user_id}'";
if ($q !== '') {
    $where .= " AND (category LIKE '%$q%' OR description LIKE '%$q%' OR payment_mode LIKE '%$q%' OR date LIKE '%$q%' OR amount LIKE '%$q%')";
}

// total
$count_r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM expenses $where");
$count_row = mysqli_fetch_assoc($count_r);
$total = intval($count_row['cnt']);
$pages = max(1, ceil($total / $per_page));
if ($page > $pages) $page = $pages;
$start = ($page - 1) * $per_page;

// fetch page rows
$res = mysqli_query($conn, "SELECT * FROM expenses $where ORDER BY id DESC LIMIT $start, $per_page");

function h($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>User Expense Panel</title>
    <style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #eef1f5;
    }

    /* -----------------------------
       SIDEBAR
    ------------------------------*/
    .sidebar {
        width: 240px;
        height: 100vh;
        background: #1f3347;
        position: fixed;
        left: 0;
        top: 0;
        padding-top: 20px;
        color: white;
    }

    .sidebar h2 {
        text-align: center;
        margin-bottom: 30px;
        font-size: 28px;
        font-weight: bold;
    }

    .sidebar a {
        display: block;
        padding: 16px 25px;
        margin: 5px 0;
        font-size: 18px;
        text-decoration: none;
        color: white;
    }

    .sidebar a.active {
        background: #324a60;
        border-left: 4px solid #00a2ff;
    }

    .sidebar a:hover {
        background: #2d465a;
    }

    /* -----------------------------
       TOPBAR
    ------------------------------*/
    .topbar {
        margin-left: 240px;
        background: #fff;
        padding: 22px;
        font-size: 26px;
        font-weight: bold;
        border-bottom: 1px solid #ddd;
    }

    /* -----------------------------
       CONTENT + CONTROLS
    ------------------------------*/
    .content {
        margin-left: 240px;
        padding: 25px;
    }

    .controls {
        display: flex;
        gap: 15px;
        align-items: center;
        margin-bottom: 15px;
    }

    .search-input {
        padding: 14px 16px;
        border-radius: 8px;
        border: 1px solid #aaa;
        font-size: 18px;
        width: 350px;
    }

    .add-btn {
        background: #0092ff;
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        font-size: 18px;
    }

    .add-btn:hover {
        background: #0075ce;
    }

    /* -----------------------------
       TABLE
    ------------------------------*/
    table {
        width: 100%;
        margin-top: 15px;
        border-collapse: collapse;
        background: white;
        border-radius: 8px;
        overflow: hidden;
        font-size: 17px;
    }

    th {
        background: #0092ff;
        color: white;
        padding: 14px;
        text-align: center;
        font-size: 18px;
    }

    td {
        padding: 14px;
        text-align: center;
        border-bottom: 1px solid #eee;
        font-size: 17px;
    }

    tr:hover {
        background: #f3f8ff;
    }

    /* -----------------------------
       ACTION BUTTONS
    ------------------------------*/
    .action-btn {
        padding: 10px 14px;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        color: white;
        font-size: 15px;
        text-decoration: none;
        display: inline-block;
    }

    .view-btn { background: #007bff; }
    .edit-btn { background: #28a745; }
    .del-btn  { background: #dc3545; }

    /* -----------------------------
       PAGINATION
    ------------------------------*/
    .pagination {
        display: flex;
        gap: 10px;
        justify-content: center;
        margin-top: 20px;
    }

    .page-link {
        padding: 10px 14px;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 16px;
        text-decoration: none;
        color: #333;
    }

    .page-link.active {
        background: #0092ff;
        color: white;
        border-color: #0092ff;
    }

    /* -----------------------------
       MODAL
    ------------------------------*/
    .modal {
        display: none;
        position: fixed;
        z-index: 100;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.45);
    }

    .modal-box {
        width: 750px;
        max-width: 95%;
        background: #fff;
        margin: 4% auto;
        padding: 22px;
        border-radius: 8px;
        position: relative;
    }

    .modal-close {
        position: absolute;
        right: 14px;
        top: 10px;
        font-size: 26px;
        cursor: pointer;
    }

    .form-row {
        display: flex;
        gap: 15px;
        margin-bottom: 15px;
    }

    .form-row .col {
        flex: 1;
    }

    input[type="text"],
    input[type="date"],
    input[type="number"],
    select,
    textarea {
        width: 100%;
        padding: 12px;
        border-radius: 8px;
        border: 1px solid #ccc;
        font-size: 17px;
    }

    textarea {
        min-height: 120px;
    }

    .save-btn {
        background: #0092ff;
        color: white;
        padding: 12px 18px;
        border-radius: 8px;
        border: none;
        font-size: 17px;
        cursor: pointer;
    }

    .bill-preview {
        max-width: 100%;
        height: auto;
        border: 1px solid #ddd;
        padding: 6px;
        border-radius: 6px;
    }
</style>

        
</head>
<body>

<div class="sidebar">
    <h2>User Panel</h2>
    <a href="dashboard.php">Dashboard</a>
    <a href="expense.php" class="active">Expenses</a>
    <a href="profile.php">Profile</a>
    <a href="logout.php">Logout</a>
</div>

<div class="topbar">Expense Management</div>

<div class="content">

    <form method="GET" class="controls" style="align-items:center;">
        <input type="text" name="q" class="search-input" placeholder="Search by category / date / amount / payment..." value="<?php echo h($q); ?>">
        <button type="submit" class="add-btn btn-large">Search</button>

        <div style="margin-left:auto;">
            <form style="display:inline-block;" method="get" action="expense.php">
                <!-- optional: keep search when adding? leaving simple -->
            </form>
            <a href="expense.php" class="page-link" style="background:#fff;">Reset</a>
        </div>

    </form>

    <div style="margin-bottom:8px;color:#333;" class="small-muted">
        Showing <?php echo ($total>0?($start+1):0) ?> - <?php echo min($start+$per_page,$total) ?> of <?php echo $total ?>
    </div>

    <div style="text-align:right;margin-bottom:8px;">
        <button class="add-btn btn-large" onclick="document.getElementById('addModal').style.display='block';">+ Add Expense</button>
    </div>

    <table>
        <tr>
            <th>Sr.No</th>
            <th>Date oj</th>
            <th>Category</th>
            <th>Amount</th>
            <th>Payment Mode</th>
            <th>Actions</th>
        </tr>

        <?php
        $sr = $start + 1;
        while ($row = mysqli_fetch_assoc($res)) {
            $id = intval($row['id']);
        ?>
        <tr id="row-<?php echo $id; ?>">
            <td><?php echo $sr++; ?></td>
            <td><?php echo h($row['date']); ?></td>
            <td><?php echo h($row['category']); ?></td>
            <td>₹<?php echo h($row['amount']); ?></td>
            <td><?php echo h($row['payment_mode']); ?></td>
            <td>
                <a class="action-btn view-btn" href="expense.php?view=<?php echo $id; ?>&<?php echo ($q? 'q='.urlencode($q).'&' : '') ?>page=<?php echo $page; ?>">View</a>
                <a class="action-btn edit-btn" href="expense.php?edit=<?php echo $id; ?>&<?php echo ($q? 'q='.urlencode($q).'&' : '') ?>page=<?php echo $page; ?>">Edit</a>
                <a class="action-btn del-btn" href="expense.php?delete=<?php echo $id; ?>" onclick="return confirm('Delete this expense?');">Delete</a>
            </td>
        </tr>
        <?php } ?>

    </table>

    <!-- Pagination links -->
    <div class="pagination" style="margin-top:18px;">
        <?php
        // show limited window of page numbers
        $visible = 7;
        $start_page = max(1, $page - intval($visible/2));
        $end_page = min($pages, $start_page + $visible - 1);
        if ($start_page > 1) {
            echo '<a class="page-link" href="expense.php?page=1'.($q? '&q='.urlencode($q):'').'">1</a>';
            if ($start_page > 2) echo '<span>...</span>';
        }
        for ($p = $start_page; $p <= $end_page; $p++) {
            $cls = $p == $page ? 'page-link active' : 'page-link';
            echo '<a class="'.$cls.'" href="expense.php?page='.$p.($q? '&q='.urlencode($q):'').'">'.$p.'</a>';
        }
        if ($end_page < $pages) {
            if ($end_page < $pages-1) echo '<span>...</span>';
            echo '<a class="page-link" href="expense.php?page='.$pages.($q? '&q='.urlencode($q):'').'">'.$pages.'</a>';
        }
        ?>
    </div>

</div>

<!-- -------------------
     ADD MODAL (client opens)
     ------------------- -->
<div id="addModal" class="modal" <?php if(!$view_row && !$edit_row && !isset($_GET['add'])) echo ''; ?>>
    <div class="modal-box">
        <div class="modal-close" onclick="window.location='expense.php'">&times;</div>
        <h3>Add Expense</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="col">
                    <label>Date</label>
                    <input type="date" name="date" required>
                </div>
                <div class="col">
                    <label>Category</label>
                    <input type="text" name="category" required>
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label>Description</label>
                <textarea name="description"></textarea>
            </div>

            <div class="form-row">
                <div class="col">
                    <label>Amount</label>
                    <input type="number" name="amount" required>
                </div>
                <div class="col">
                    <label>Payment Mode</label>
                    <select name="payment" required>
                        <option>Cash</option><option>UPI</option><option>Card</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label>Upload Bill</label>
                <input type="file" name="bill" accept=".png,.jpg,.jpeg,.gif,.pdf,.txt,.zip,.doc,.docx">
            </div>

            <div style="text-align:right;">
                <button type="submit" name="add_expense" class="save-btn">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- -------------------
     VIEW MODAL (server-populated)
     ------------------- -->
<?php if ($view_row): ?>
<div id="viewModal" class="modal" style="display:block;">
    <div class="modal-box">
        <div class="modal-close" onclick="window.location='expense.php'">&times;</div>
        <h3>Expense Details</h3>
        <p><strong>Date:</strong> <?php echo h($view_row['date']); ?></p>
        <p><strong>Category:</strong> <?php echo h($view_row['category']); ?></p>
        <p><strong>Description:</strong> <?php echo h($view_row['description']); ?></p>
        <p><strong>Amount:</strong> ₹<?php echo h($view_row['amount']); ?></p>
        <p><strong>Payment Mode:</strong> <?php echo h($view_row['payment_mode']); ?></p>

        <p><strong>Bill:</strong><br>
        <?php
            if (!empty($view_row['bill_filename']) && file_exists($view_row['bill_filename'])) {
                $url = $view_row['bill_filename'];
                $ext = strtolower(pathinfo($url, PATHINFO_EXTENSION));
                if (in_array($ext, ['png','jpg','jpeg','gif'])) {
                    echo '<img class="bill-preview" src="'.h($url).'" alt="bill">';
                } elseif ($ext === 'pdf') {
                    echo '<iframe style="width:100%;height:500px;border:1px solid #ccc" src="'.h($url).'"></iframe>';
                } else {
                    echo '<a href="'.h($url).'" target="_blank">Download / Open file</a>';
                }
            } else {
                echo 'No bill uploaded';
            }
        ?>
        </p>

    </div>
</div>
<?php endif; ?>

<!-- -------------------
     EDIT MODAL (server-populated)
     ------------------- -->
<?php if ($edit_row): ?>
<div id="editModal" class="modal" style="display:block;">
    <div class="modal-box">
        <div class="modal-close" onclick="window.location='expense.php'">&times;</div>
        <h3>Edit Expense</h3>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="edit_id" value="<?php echo intval($edit_row['id']); ?>">
            <div class="form-row">
                <div class="col">
                    <label>Date</label>
                    <input type="date" name="date" value="<?php echo h($edit_row['date']); ?>" required>
                </div>
                <div class="col">
                    <label>Category</label>
                    <input type="text" name="category" value="<?php echo h($edit_row['category']); ?>" required>
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label>Description</label>
                <textarea name="description"><?php echo h($edit_row['description']); ?></textarea>
            </div>

            <div class="form-row">
                <div class="col">
                    <label>Amount</label>
                    <input type="number" name="amount" value="<?php echo h($edit_row['amount']); ?>" required>
                </div>
                <div class="col">
                    <label>Payment Mode</label>
                    <select name="payment" required>
                        <option <?php if($edit_row['payment_mode']=='Cash') echo 'selected'; ?>>Cash</option>
                        <option <?php if($edit_row['payment_mode']=='UPI') echo 'selected'; ?>>UPI</option>
                        <option <?php if($edit_row['payment_mode']=='Card') echo 'selected'; ?>>Card</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label>Replace Bill (optional)</label>
                <input type="file" name="bill" accept=".png,.jpg,.jpeg,.gif,.pdf,.txt,.zip,.doc,.docx">
                <?php if (!empty($edit_row['bill_filename']) && file_exists($edit_row['bill_filename'])): ?>
                    <div style="margin-top:10px;">
                        Current bill: 
                        <?php $u = $edit_row['bill_filename']; $ext = strtolower(pathinfo($u, PATHINFO_EXTENSION)); 
                            if(in_array($ext,['png','jpg','jpeg','gif'])): ?>
                            <br><img class="bill-preview" src="<?php echo h($u); ?>" alt="bill">
                        <?php elseif($ext === 'pdf'): ?>
                            <br><iframe style="width:100%;height:300px;border:1px solid #ccc" src="<?php echo h($u); ?>"></iframe>
                        <?php else: ?>
                            <br><a href="<?php echo h($u); ?>" target="_blank">Download current file</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div style="text-align:right;">
                <button type="submit" name="update_expense" class="save-btn">Update</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
/* No AJAX. Modals for view/edit are server-rendered and opened when view/edit GET param is present.
   For add modal we use simple client-side display (click Add button). */
</script>

</body>
</html>
