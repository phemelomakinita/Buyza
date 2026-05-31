<?php
require_once __DIR__ . '/../includes/admin_auth.php';

function admin_transactions_count($conn, $sql)
{
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        return (int) ($row["total"] ?? 0);
    }

    return 0;
}

$pageTitle = "Transactions";
$activePage = "transactions";
$pageSubtitle = "Read-only purchase history across the marketplace.";
$actionButton = '<a href="../index.php" class="admin-secondary-btn"><i class="fa-solid fa-store"></i><span>Open Store</span></a>';
$search = trim($_GET["search"] ?? "");
$safeSearch = $conn->real_escape_string($search);
$whereSql = "";

if ($safeSearch !== "") {
    $whereSql = "
        WHERE products.name LIKE '%$safeSearch%'
           OR buyer.email LIKE '%$safeSearch%'
           OR seller.email LIKE '%$safeSearch%'
           OR CONCAT(COALESCE(buyer.first_name, ''), ' ', COALESCE(buyer.last_name, '')) LIKE '%$safeSearch%'
           OR CONCAT(COALESCE(seller.first_name, ''), ' ', COALESCE(seller.last_name, '')) LIKE '%$safeSearch%'
           OR transactions.payment_method LIKE '%$safeSearch%'
    ";
}

$totalTransactions = admin_transactions_count($conn, "SELECT COUNT(*) AS total FROM transactions");
$totalRevenueResult = $conn->query("SELECT COALESCE(SUM(total_amount), 0) AS total FROM transactions");
$totalRevenueRow = $totalRevenueResult ? $totalRevenueResult->fetch_assoc() : null;
$totalRevenue = (float) ($totalRevenueRow["total"] ?? 0);
$transactionsResult = $conn->query("
    SELECT transactions.*, products.name AS product_name,
           CONCAT(COALESCE(buyer.first_name, ''), ' ', COALESCE(buyer.last_name, '')) AS buyer_name,
           buyer.email AS buyer_email,
           CONCAT(COALESCE(seller.first_name, ''), ' ', COALESCE(seller.last_name, '')) AS seller_name,
           seller.email AS seller_email
    FROM transactions
    LEFT JOIN products ON products.product_id = transactions.product_id
    LEFT JOIN users AS buyer ON buyer.user_id = transactions.buyer_id
    LEFT JOIN users AS seller ON seller.user_id = transactions.seller_id
    $whereSql
    ORDER BY transactions.created_at DESC, transactions.transaction_id DESC
");

include __DIR__ . '/_header.php';
?>

<div class="admin-stat-grid">
    <div class="admin-stat-card">
        <p class="admin-stat-label">Transactions</p>
        <p class="admin-stat-value"><?php echo $totalTransactions; ?></p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Gross Value</p>
        <p class="admin-stat-value">R <?php echo number_format((float) $totalRevenue, 2); ?></p>
    </div>
</div>

<section>
    <div class="admin-toolbar">
        <div class="admin-toolbar-title">
            <h3>Transaction History</h3>
            <p class="admin-toolbar-copy">View who bought what, from whom, for how much, how they paid, and when it happened.</p>
        </div>

        <form method="GET" class="admin-search-form">
            <input type="text" name="search" class="admin-search-input" placeholder="Search transactions..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="admin-search-button" aria-label="Search transactions">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
        </form>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Buyer</th>
                    <th>Seller</th>
                    <th>Price</th>
                    <th>Payment</th>
                    <th>When</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transactionsResult && $transactionsResult->num_rows > 0): ?>
                    <?php while ($row = $transactionsResult->fetch_assoc()): ?>
                        <?php
                        $buyerName = trim($row["buyer_name"] ?? "");
                        $sellerName = trim($row["seller_name"] ?? "");
                        if ($buyerName === "") {
                            $buyerName = "Unknown buyer";
                        }
                        if ($sellerName === "") {
                            $sellerName = "Unknown seller";
                        }
                        ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($row["product_name"] ?? "Product removed"); ?>
                                <span class="admin-table-subtext">Transaction #<?php echo (int) ($row["transaction_id"] ?? 0); ?></span>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($buyerName); ?>
                                <span class="admin-table-subtext"><?php echo htmlspecialchars($row["buyer_email"] ?? ""); ?></span>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($sellerName); ?>
                                <span class="admin-table-subtext"><?php echo htmlspecialchars($row["seller_email"] ?? ""); ?></span>
                            </td>
                            <td>R <?php echo number_format((float) ($row["total_amount"] ?? 0), 2); ?></td>
                            <td>
                                <?php echo htmlspecialchars(ucfirst($row["payment_method"] ?? "")); ?>
                                <span class="admin-table-subtext"><?php echo htmlspecialchars(ucfirst($row["delivery_option"] ?? "")); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars(date("d M Y H:i", strtotime($row["created_at"] ?? "now"))); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="admin-table-empty">No transactions found yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/_footer.php'; ?>
