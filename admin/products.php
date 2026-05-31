<?php
require_once __DIR__ . '/../includes/admin_auth.php';

function admin_products_count($conn, $sql)
{
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        return (int) ($row["total"] ?? 0);
    }

    return 0;
}

function admin_products_find($conn, $productId)
{
    $productId = (int) $productId;
    $result = $conn->query("SELECT * FROM products WHERE product_id = $productId LIMIT 1");

    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }

    return null;
}

$pageTitle = "Products";
$activePage = "products";
$pageSubtitle = "Review and clean up product listings from one place.";
$actionButton = '<a href="../index.php" class="admin-secondary-btn"><i class="fa-solid fa-store"></i><span>Open Store</span></a>';

$noticeMap = [
    "updated" => "Product updated successfully.",
    "deleted" => "Product deleted successfully.",
];

$noticeMessage = $noticeMap[$_GET["notice"] ?? ""] ?? "";
$errorMessage = "";
$search = trim($_GET["search"] ?? "");
$editId = isset($_GET["edit"]) ? (int) $_GET["edit"] : 0;
$showForm = $editId > 0;
$formData = [
    "product_id" => 0,
    "name" => "",
    "category" => "",
    "price" => "",
    "description" => "",
];

if ($editId > 0) {
    $selectedProduct = admin_products_find($conn, $editId);

    if ($selectedProduct) {
        $formData = [
            "product_id" => $selectedProduct["product_id"],
            "name" => $selectedProduct["name"] ?? "",
            "category" => $selectedProduct["category"] ?? "",
            "price" => $selectedProduct["price"] ?? "",
            "description" => $selectedProduct["description"] ?? "",
        ];
    } else {
        $errorMessage = "The selected product could not be found.";
        $showForm = false;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $formAction = $_POST["form_action"] ?? "";

    if ($formAction === "delete") {
        $deleteId = (int) ($_POST["product_id"] ?? 0);

        if ($conn->query("DELETE FROM products WHERE product_id = $deleteId LIMIT 1")) {
            header("Location: products.php?notice=deleted");
            exit();
        }

        $errorMessage = "The product could not be deleted right now.";
    }

    if ($formAction === "update") {
        $productId = (int) ($_POST["product_id"] ?? 0);
        $name = trim($_POST["name"] ?? "");
        $category = trim($_POST["category"] ?? "");
        $price = (float) ($_POST["price"] ?? 0);
        $description = trim($_POST["description"] ?? "");

        $formData = [
            "product_id" => $productId,
            "name" => $name,
            "category" => $category,
            "price" => $price,
            "description" => $description,
        ];
        $showForm = true;

        if ($name === "" || $category === "") {
            $errorMessage = "Product name and category are required.";
        } elseif ($price < 0) {
            $errorMessage = "Price cannot be negative.";
        } elseif (!admin_products_find($conn, $productId)) {
            $errorMessage = "The selected product could not be found.";
        } else {
            $safeName = $conn->real_escape_string($name);
            $safeCategory = $conn->real_escape_string($category);
            $safeDescription = $conn->real_escape_string($description);

            $query = "
                UPDATE products
                SET name='$safeName',
                    category='$safeCategory',
                    price='$price',
                    description='$safeDescription'
                WHERE product_id = $productId
                LIMIT 1
            ";

            if ($conn->query($query)) {
                header("Location: products.php?notice=updated");
                exit();
            }

            $errorMessage = "The product could not be saved right now.";
        }
    }
}

$totalProducts = admin_products_count($conn, "SELECT COUNT(*) AS total FROM products");
$totalCategories = admin_products_count($conn, "SELECT COUNT(DISTINCT category) AS total FROM products");
$totalSellers = admin_products_count($conn, "SELECT COUNT(DISTINCT user_id) AS total FROM products");
$safeSearch = $conn->real_escape_string($search);
$whereSql = "";

if ($safeSearch !== "") {
    $whereSql = "
        WHERE products.name LIKE '%$safeSearch%'
           OR products.category LIKE '%$safeSearch%'
           OR CONCAT(COALESCE(users.first_name, ''), ' ', COALESCE(users.last_name, '')) LIKE '%$safeSearch%'
           OR users.email LIKE '%$safeSearch%'
    ";
}

$productsResult = $conn->query("
    SELECT products.product_id, products.name, products.description, products.price, products.category,
           CONCAT(COALESCE(users.first_name, ''), ' ', COALESCE(users.last_name, '')) AS seller_name,
           users.email AS seller_email
    FROM products
    LEFT JOIN users ON users.user_id = products.user_id
    $whereSql
    ORDER BY products.product_id DESC
");

include __DIR__ . '/_header.php';
?>

<?php if ($noticeMessage !== ""): ?>
    <div class="admin-notice"><?php echo htmlspecialchars($noticeMessage); ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ""): ?>
    <div class="admin-error"><?php echo htmlspecialchars($errorMessage); ?></div>
<?php endif; ?>

<div class="admin-stat-grid">
    <div class="admin-stat-card">
        <p class="admin-stat-label">Total Products</p>
        <p class="admin-stat-value"><?php echo $totalProducts; ?></p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Categories</p>
        <p class="admin-stat-value"><?php echo $totalCategories; ?></p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Sellers With Listings</p>
        <p class="admin-stat-value"><?php echo $totalSellers; ?></p>
    </div>
</div>

<?php if ($showForm): ?>
    <section class="admin-panel">
        <div class="admin-panel-heading">
            <h3>Edit Product</h3>
        </div>

        <form method="POST">
            <input type="hidden" name="form_action" value="update">
            <input type="hidden" name="product_id" value="<?php echo (int) ($formData["product_id"] ?? 0); ?>">

            <div class="admin-form-grid">
                <div class="admin-form-field">
                    <label for="name">Product Name</label>
                    <input id="name" name="name" value="<?php echo htmlspecialchars($formData["name"] ?? ""); ?>" required>
                </div>

                <div class="admin-form-field">
                    <label for="category">Category</label>
                    <input id="category" name="category" value="<?php echo htmlspecialchars($formData["category"] ?? ""); ?>" required>
                </div>

                <div class="admin-form-field full">
                    <label for="price">Price</label>
                    <input id="price" type="number" min="0" step="0.01" name="price" value="<?php echo htmlspecialchars((string) ($formData["price"] ?? "")); ?>" required>
                </div>

                <div class="admin-form-field full">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"><?php echo htmlspecialchars($formData["description"] ?? ""); ?></textarea>
                </div>
            </div>

            <div class="admin-form-actions">
                <a href="products.php" class="admin-ghost-btn">Cancel</a>
                <button type="submit" class="admin-primary-btn">Save Product</button>
            </div>
        </form>
    </section>
<?php endif; ?>

<section>
    <div class="admin-toolbar">
        <div class="admin-toolbar-title">
            <h3>Products List</h3>
            <p class="admin-toolbar-copy">Search products by item name, category, seller, or seller email.</p>
        </div>

        <form method="GET" class="admin-search-form">
            <input type="text" name="search" class="admin-search-input" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="admin-search-button" aria-label="Search products">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
        </form>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Seller</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($productsResult && $productsResult->num_rows > 0): ?>
                    <?php while ($row = $productsResult->fetch_assoc()): ?>
                        <?php
                        $sellerName = trim($row["seller_name"] ?? "");

                        if ($sellerName === "") {
                            $sellerName = "Unknown seller";
                        }
                        ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($row["name"] ?? ""); ?>
                                <?php if (!empty($row["description"])): ?>
                                    <span class="admin-table-subtext"><?php echo htmlspecialchars(substr($row["description"], 0, 90)); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($sellerName); ?>
                                <?php if (!empty($row["seller_email"])): ?>
                                    <span class="admin-table-subtext"><?php echo htmlspecialchars($row["seller_email"]); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row["category"] ?? "Uncategorised"); ?></td>
                            <td>R<?php echo htmlspecialchars(number_format((float) ($row["price"] ?? 0), 2)); ?></td>
                            <td>
                                <div class="admin-table-actions">
                                    <a href="products.php?edit=<?php echo (int) $row["product_id"]; ?>" class="admin-icon-btn" title="Edit product">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>

                                    <form method="POST" class="admin-inline-form" onsubmit="return confirm('Delete this product?');">
                                        <input type="hidden" name="form_action" value="delete">
                                        <input type="hidden" name="product_id" value="<?php echo (int) $row["product_id"]; ?>">
                                        <button type="submit" class="admin-icon-btn is-danger" title="Delete product">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="admin-table-empty">No products match your search.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/_footer.php'; ?>
