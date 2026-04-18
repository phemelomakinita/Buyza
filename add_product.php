<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("includes/db.php");
include("includes/auth.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}


$message = "";
$currentProfilePic = $user['profile_pic'] ?? '';
$hasProfilePic = !empty($currentProfilePic) && file_exists("assets/images/" . $currentProfilePic);

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user_id = $_SESSION['user_id'];

    $name = $conn->real_escape_string($_POST['name']);
    $description = $conn->real_escape_string($_POST['description']);
    $price = (float) $_POST['price'];
    $category = $conn->real_escape_string($_POST['category']);

    // IMAGE UPLOAD SAFE CHECK
    $image = "";

    if (!empty($_FILES['image']['name'])) {
        $image = time() . "_" . basename($_FILES['image']['name']);
        $target = "assets/images/" . $image;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            die("Image upload failed.");
        }
    }

    // INSERT PRODUCT
    $sql = "INSERT INTO products (user_id, name, description, price, category, image)
            VALUES ('$user_id', '$name', '$description', '$price', '$category', '$image')";

    if ($conn->query($sql)) {
        $message = "Product added successfully!";
    } else {
        die("DB Error: " . $conn->error);
    }

    // OPTIONAL PROFILE UPDATE
    $about = $conn->real_escape_string($_POST['about'] ?? '');
    $location = $conn->real_escape_string($_POST['location'] ?? '');
    $newProfilePic = $currentProfilePic;

    if (!empty($_FILES['profile_pic']['name'])) {
        $newProfilePic = time() . "_" . basename($_FILES['profile_pic']['name']);

        if (!move_uploaded_file($_FILES['profile_pic']['tmp_name'], "assets/images/" . $newProfilePic)) {
            die("Profile picture upload failed.");
        }
    }

    if (!empty($about) || !empty($location) || !empty($_FILES['profile_pic']['name'])) {
        $conn->query("
            UPDATE users 
            SET about='$about', location='$location', profile_pic='$newProfilePic'
            WHERE user_id=$user_id
        ");

        $currentProfilePic = $newProfilePic;
        $hasProfilePic = !empty($currentProfilePic) && file_exists("assets/images/" . $currentProfilePic);
    }
}
?>

<?php include("includes/header.php"); ?>

<div class="main d-flex justify-content-center align-items-center">

    <div class="card p-4" style="width:400px;">

        <h3 class="text-center mb-3">Add Product</h3>

        <form method="POST" enctype="multipart/form-data">

            <!-- STEP 1 -->
            <div id="step1">

                <h3>Sell Product (1/2)</h3>

                <input name="name" class="form-control mb-2" placeholder="Product Name" required>

                <textarea name="description" class="form-control mb-2" placeholder="Description"></textarea>

                <input name="price" type="number" class="form-control mb-2" placeholder="Price" required>

                <select name="category" class="form-control mb-2">
                    <option>Electronics</option>
                    <option>Vehicles</option>
                    <option>Clothing</option>
                    <option>Home</option>
                </select>

                <label class="form-label">Product Picture</label>
                <input type="file" name="image" class="form-control mb-3" required>

                <button type="button" class="btn btn-dark w-100" onclick="nextStep()">
                    Next (1/2)
                </button>

            </div>

            <!-- STEP 2 -->
            <div id="step2" style="display:none;">

                <h3>Seller Info (2/2)</h3>

                <label class="form-label">Profile Picture</label>
                <input type="file" name="profile_pic" class="form-control mb-2" <?php echo $hasProfilePic ? '' : 'required'; ?>>

                <?php if ($hasProfilePic): ?>
                    <p class="small text-muted mb-2">Leave this blank to keep your current profile picture.</p>
                <?php else: ?>
                    <p class="small text-muted mb-2">Add a profile picture so it appears on your sidebar and seller profile.</p>
                <?php endif; ?>

                <textarea name="about" class="form-control mb-2" placeholder="About you"></textarea>

                <button class="btn btn-success w-100">
                    Add Product
                </button>

            </div>

        </form>

        <?php if ($message): ?>
            <p class="mt-3 text-success text-center"><?php echo $message; ?></p>
        <?php endif; ?>

        <a href="index.php" class="btn btn-secondary w-100 mt-2">Back</a>

    </div>

</div>

<?php include("includes/footer.php"); ?>
