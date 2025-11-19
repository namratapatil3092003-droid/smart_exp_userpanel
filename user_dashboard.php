<?php 
include "config.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Dashboard</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #eef1f5;
        }

        /* ============================
           SIDEBAR DESIGN (Matches Screenshot)
        ============================ */
        .sidebar {
            width: 240px;
            background: #1f3347;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            padding-top: 20px;
            color: white;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 26px;
            font-weight: bold;
        }

        .sidebar a {
            display: block;
            padding: 14px 25px;
            margin: 5px 0;
            font-size: 16px;
            color: white;
            text-decoration: none;
        }

        /* Matching Active Link Style */
        .sidebar a.active {
            background: #324a60;
            border-left: 4px solid #00a2ff;
        }

        .sidebar a:hover {
            background: #2d455b;
        }

        /* ============================
           MAIN CONTENT AREA
        ============================ */
        .main {
            margin-left: 240px;
            padding: 0;
        }

        /* HEADER SAME AS EXPENSE PAGE */
        .top-header {
            background: white;
            padding: 20px;
            font-size: 26px;
            font-weight: bold;
            border-bottom: 1px solid #ddd;
        }

        /* ============================
           DASHBOARD CARDS (Clean White Modern)
        ============================ */
        .card-box {
            display: flex;
            gap: 20px;
            padding: 20px;
        }

        .card {
            flex: 1;
            background: white;
            padding: 18px;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }

        .card h3 {
            margin: 0;
            color: #1f3347;
            font-size: 18px;
        }

        .card .value {
            margin-top: 12px;
            font-size: 32px;
            font-weight: bold;
            color: #0286ff;
        }

        /* ============================
           RECENT EXPENSE TABLE
           MATCHES EXPENSE.PHP EXACTLY
        ============================ */
        .section-title {
            font-size: 22px;
            margin: 10px 20px;
            color: #1f3347;
            font-weight: bold;
        }

        table {
            width: 96%;
            margin: 0 auto 40px;
            border-collapse: collapse;
            background: white;
            border-radius: 6px;
            overflow: hidden;
        }

        th {
            background: #0092ff;   /* SAME SKY BLUE HEADER */
            color: white;
            padding: 14px;
            text-align: left;
            font-size: 16px;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            font-size: 15px;
        }

        tr:hover {
            background: #f3f8ff;
        }

    </style>
</head>

<body>

    <!-- SIDE MENU -->
    <div class="sidebar">
        <h2>User Panel</h2>

        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="expense.php">Expenses</a>
        <a href="#">Profile</a>
        <a href="logout.php">Logout</a>
    </div>

    <!-- MAIN PAGE -->
    <div class="main">

        <!-- PAGE TITLE -->
        <div class="top-header">Dashboard</div>

        <!-- DASHBOARD CARDS -->
        <div class="card-box">

            <div class="card">
                <h3>Total Expenses</h3>
                <div class="value">
                    ₹ 
                    <?php
                        $q = mysqli_query($conn, "SELECT SUM(amount) AS total FROM expenses");
                        $row = mysqli_fetch_assoc($q);
                        echo $row['total'] ? $row['total'] : "0";
                    ?>
                </div>
            </div>

            <div class="card">
                <h3>Today's Expenses</h3>
                <div class="value">
                    ₹
                    <?php
                        $today = date("Y-m-d");
                        $q2 = mysqli_query($conn, "SELECT SUM(amount) AS today FROM expenses WHERE date='$today'");
                        $row2 = mysqli_fetch_assoc($q2);
                        echo $row2['today'] ? $row2['today'] : "0";
                    ?>
                </div>
            </div>

            <div class="card">
                <h3>Total Entries</h3>
                <div class="value">
                    <?php
                        $q3 = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM expenses");
                        $row3 = mysqli_fetch_assoc($q3);
                        echo $row3['cnt'];
                    ?>
                </div>
            </div>

        </div>

        <!-- RECENT EXPENSES -->
        <div class="section-title">Recent Expenses</div>

        <table>
            <tr>
                <th>Date</th>
                <th>Category</th>
                <th>Description</th>
                <th>Amount</th>
                <th>Payment</th>
                <th>Status</th>
            </tr>

            <?php
                $qry = mysqli_query($conn, "SELECT * FROM expenses ORDER BY id DESC LIMIT 5");
                if(mysqli_num_rows($qry) > 0){
                    while($row = mysqli_fetch_assoc($qry)){
                        echo "
                        <tr>
                            <td>{$row['date']}</td>
                            <td>{$row['category']}</td>
                            <td>{$row['description']}</td>
                            <td>₹ {$row['amount']}</td>
                            <td>{$row['payment_mode']}</td>
                            <td>{$row['status']}</td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' style='text-align:center;'>No recent expenses</td></tr>";
                }
            ?>
        </table>

    </div>

</body>
</html>
