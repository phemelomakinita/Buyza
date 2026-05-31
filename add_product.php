<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";

// Guests should not access the add-product page.
if (empty($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Default page data.
$message = "";
$currentProfilePicture = $user['profile_pic'] ?? '';
$hasProfilePicture = !empty($currentProfilePicture) && file_exists("assets/images/" . $currentProfilePicture);
$storeCategories = [
    "Electronics",
    "Vehicles",
    "Clothing",
    "Home",
    "Books",
    "Sports",
    "Outdoors",
    "Kids",
    "Pets",
    "Collectibles",
    "Services",
];

// Handle the add-product form.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $userId = (int) $_SESSION['user_id'];
    $productName = $conn->real_escape_string($_POST['name'] ?? '');
    $productDescription = $conn->real_escape_string($_POST['description'] ?? '');
    $productPrice = (float) ($_POST['price'] ?? 0);
    $productCategory = $conn->real_escape_string($_POST['category'] ?? '');

    // Upload the product image.
    $productImageName = "";

    if (!empty($_FILES['image']['name'])) {
        $productImageName = time() . "_" . basename($_FILES['image']['name']);
        $productImagePath = "assets/images/" . $productImageName;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $productImagePath)) {
            die("Image upload failed.");
        }
    }

    // Save the product listing.
    $insertProductQuery = "
        INSERT INTO products (user_id, name, description, price, category, image)
        VALUES ('$userId', '$productName', '$productDescription', '$productPrice', '$productCategory', '$productImageName')
    ";

    if ($conn->query($insertProductQuery)) {
        $message = "Product added successfully!";
    } else {
        die("DB Error: " . $conn->error);
    }

    // Optional seller profile updates from step 2.
    $aboutText = $conn->real_escape_string($_POST['about'] ?? '');
    $updatedLocation = $conn->real_escape_string($_POST['location'] ?? '');
    $newProfilePicture = $currentProfilePicture;

    if (!empty($_FILES['profile_pic']['name'])) {
        $newProfilePicture = time() . "_" . basename($_FILES['profile_pic']['name']);
        $profileImagePath = "assets/images/" . $newProfilePicture;

        if (!move_uploaded_file($_FILES['profile_pic']['tmp_name'], $profileImagePath)) {
            die("Profile picture upload failed.");
        }
    }

    if ($aboutText !== '' || $updatedLocation !== '' || !empty($_FILES['profile_pic']['name'])) {
        $updateProfileQuery = "
            UPDATE users
            SET about = '$aboutText',
                location = '$updatedLocation',
                profile_pic = '$newProfilePicture'
            WHERE user_id = $userId
        ";
        $conn->query($updateProfileQuery);

        $currentProfilePicture = $newProfilePicture;
        $hasProfilePicture = !empty($currentProfilePicture) && file_exists("assets/images/" . $currentProfilePicture);
    }
}

require_once __DIR__ . "/includes/header.php";
?>

<div class="main d-flex justify-content-center align-items-center">
    <div class="card p-4" style="width:400px;">
        <h3 class="text-center mb-3">Add Product</h3>

        <form method="POST" enctype="multipart/form-data">
            <!-- Step 1: product details -->
            <div id="step1">
                <h3>Sell Product (1/2)</h3>

                <input name="name" class="form-control mb-2" placeholder="Product Name" required>
                <textarea name="description" class="form-control mb-2" placeholder="Description"></textarea>
                <input name="price" type="number" class="form-control mb-2" placeholder="Price" required>

                <select name="category" class="form-select mb-2" required>
                    <option value="" selected disabled>Select a category</option>
                    <?php foreach ($storeCategories as $categoryName): ?>
                        <option value="<?php echo htmlspecialchars($categoryName); ?>"><?php echo htmlspecialchars($categoryName); ?></option>
                    <?php endforeach; ?>
                </select>

                <label class="form-label">Product Picture</label>
                <input type="file" name="image" class="form-control mb-3" required>

                <button type="button" class="btn btn-dark w-100" onclick="nextStep()">
                    Next (1/2)
                </button>
            </div>

            <!-- Step 2: seller profile details -->
            <div id="step2" style="display:none;">
                <h3>Seller Info (2/2)</h3>

                <label class="form-label">Profile Picture</label>
                <input type="file" name="profile_pic" class="form-control mb-2" <?php echo $hasProfilePicture ? '' : 'required'; ?>>

                <?php if ($hasProfilePicture): ?>
                    <p class="small text-muted mb-2">Leave this blank to keep your current profile picture.</p>
                <?php else: ?>
                    <p class="small text-muted mb-2">Add a profile picture so it appears on your sidebar and seller profile.</p>
                <?php endif; ?>

                <textarea name="about" class="form-control mb-2" placeholder="About you"></textarea>

                <button class="btn btn-success w-100">Add Product</button>
            </div>
        </form>

        <?php if ($message !== ""): ?>
            <p class="mt-3 text-success text-center"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <a href="index.php" class="btn btn-secondary w-100 mt-2">Back</a>
    </div>
</div>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
