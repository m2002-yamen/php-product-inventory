<?php

session_start();


// Part 1: Data structure (arrays) + initial sample data

$categories = ['Electronics', 'Books', 'Clothing', 'Home', 'Sports'];

// Initialize products in session on first load
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        [
            'id'          => 1,
            'name'        => 'Laptop 14"',
            'description' => 'Portable 14-inch notebook for study and work.',
            'price'       => 799.99,
            'category'    => 'Electronics',
        ],
        [
            'id'          => 2,
            'name'        => 'Running Shoes',
            'description' => 'Lightweight trainers for daily runs.',
            'price'       => 59.50,
            'category'    => 'Sports',
        ],
    ];
}

$products = $_SESSION['products'];

// Helpers
function h($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
function next_id(array $rows): int
{
    if (!$rows) return 1;
    $max = 0;
    foreach ($rows as $r) {
        if ((int)$r['id'] > $max) $max = (int)$r['id'];
    }
    return $max + 1;
}
function find_product(array $rows, int $id): ?array
{
    foreach ($rows as $r) if ((int)$r['id'] === $id) return $r;
    return null;
}


// Part 2: Form handling & validation

$errors = [];
$submittedData = [
    'name' => '',
    'description' => '',
    'price' => '',
    'category' => '',
];

// Detect edit mode via query parameter (optional feature)
$editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : null;
$editProduct = $editId ? find_product($products, $editId) : null;
if ($editProduct) {

    $submittedData = [
        'name'        => $editProduct['name'],
        'description' => $editProduct['description'],
        'price'       => (string)$editProduct['price'],
        'category'    => $editProduct['category'],
    ];
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';

    // DELETE (optional feature)
    if ($action === 'delete') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $new = [];
        $deleted = false;
        foreach ($products as $p) {
            if ((int)$p['id'] === $id) {
                $deleted = true;
                continue;
            }
            $new[] = $p;
        }
        $products = $new;
        $_SESSION['products'] = $products;
        $_SESSION['flash_success'] = $deleted ? 'Product deleted successfully.' : 'Product not found.';
    } else {
        // ADD or UPDATE
        $name        = trim($_POST['name']        ?? '');
        $description = trim($_POST['description'] ?? '');
        $priceRaw    = trim($_POST['price']       ?? '');
        $category    = $_POST['category']         ?? '';

        // Preserve submitted input
        $submittedData = [
            'name'        => $name,
            'description' => $description,
            'price'       => $priceRaw,
            'category'    => $category,
        ];

        // Validate
        if ($name === '') {
            $errors['name'] = 'Name is required.';
        } elseif (mb_strlen($name) < 2) {
            $errors['name'] = 'Name must be at least 2 characters.';
        }

        if ($description === '') {
            $errors['description'] = 'Description is required.';
        } elseif (mb_strlen($description) < 5) {
            $errors['description'] = 'Description must be at least 5 characters.';
        }

        if ($priceRaw === '') {
            $errors['price'] = 'Price is required.';
        } elseif (!is_numeric($priceRaw)) {
            $errors['price'] = 'Price must be a valid number.';
        } elseif ((float)$priceRaw < 0) {
            $errors['price'] = 'Price must be 0 or greater.';
        }
        $price = is_numeric($priceRaw) ? (float)$priceRaw : 0.0;

        if ($category === '' || !in_array($category, $categories, true)) {
            $errors['category'] = 'Please choose a valid category.';
        }

        // Process valid data
        if (empty($errors)) {
            if ($action === 'update') {
                $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
                foreach ($products as &$p) {
                    if ((int)$p['id'] === $id) {
                        $p['name']        = $name;
                        $p['description'] = $description;
                        $p['price']       = $price;
                        $p['category']    = $category;
                        break;
                    }
                }
                unset($p);
                $_SESSION['products'] = $products;
                $_SESSION['flash_success'] = 'Product updated successfully.';
                // Clear form
                $submittedData = ['name' => '', 'description' => '', 'price' => '', 'category' => ''];
                // If currently editing, exit edit mode by redirecting
                header('Location: index.php');
                exit;
            } else {
                // ADD
                $newProduct = [
                    'id'          => next_id($products),
                    'name'        => $name,
                    'description' => $description,
                    'price'       => $price,
                    'category'    => $category,
                ];
                $products[] = $newProduct;
                $_SESSION['products'] = $products;
                $_SESSION['flash_success'] = 'Product added successfully.';
                // Clear form
                $submittedData = ['name' => '', 'description' => '', 'price' => '', 'category' => ''];
                // Post/Redirect/Get to avoid resubmission
                header('Location: index.php');
                exit;
            }
        }
    }
}

// One-time success alert (flash)
$successMessage = $_SESSION['flash_success'] ?? null;
if ($successMessage !== null) {
    unset($_SESSION['flash_success']);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>PHP Product Inventory</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Part 0: Bootstrap CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container py-4">
        <header class="mb-4">
            <h1 class="h3 mb-1">Product Inventory (Arrays & Forms)</h1>
            <p class="text-muted mb-0">Add, edit, and delete products with server-side validation.</p>
        </header>

        <!-- Alerts -->
        <?php if ($successMessage): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= h($successMessage) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                Please fix the errors below and resubmit the form.
            </div>
        <?php endif; ?>

        <?php if ($editProduct): ?>
            <div class="alert alert-info d-flex justify-content-between align-items-center" role="alert">
                <div><strong>Edit mode:</strong> You are updating product #<?= (int)$editProduct['id'] ?>.</div>
                <a class="btn btn-sm btn-outline-dark" href="index.php">Cancel Edit</a>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Product Table -->
            <div class="col-12 col-lg-7">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <strong>Products</strong>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 70px;">ID</th>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th class="text-end" style="width: 130px;">Price</th>
                                        <th style="width: 160px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!$products): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">No products yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($products as $p): ?>
                                            <tr>
                                                <td><?= (int)$p['id'] ?></td>
                                                <td>
                                                    <div class="fw-semibold"><?= h($p['name']) ?></div>
                                                    <div class="text-muted small"><?= h($p['description']) ?></div>
                                                </td>
                                                <td><?= h($p['category']) ?></td>
                                                <td class="text-end"><?= number_format((float)$p['price'], 2) ?></td>
                                                <td>
                                                    <div class="d-flex gap-2">
                                                        <a class="btn btn-sm btn-outline-primary"
                                                            href="index.php?edit_id=<?= (int)$p['id'] ?>">Edit</a>

                                                        <!-- Delete trigger (Bootstrap Modal) -->
                                                        <button class="btn btn-sm btn-outline-danger"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#deleteModal-<?= (int)$p['id'] ?>">
                                                            Delete
                                                        </button>
                                                    </div>

                                                    <!-- Delete Modal -->
                                                    <div class="modal fade" id="deleteModal-<?= (int)$p['id'] ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog modal-dialog-centered">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Confirm Delete</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    Are you sure you want to delete <strong><?= h($p['name']) ?></strong> (ID #<?= (int)$p['id'] ?>)?
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <form method="post" class="m-0">
                                                                        <input type="hidden" name="action" value="delete">
                                                                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                                                        <button type="submit" class="btn btn-danger">Yes, Delete</button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <!-- /Delete Modal -->
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add / Edit Form -->
            <div class="col-12 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <strong><?= $editProduct ? 'Update Product' : 'Add New Product' ?></strong>
                    </div>
                    <div class="card-body">
                        <form method="post" novalidate>
                            <?php if ($editProduct): ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= (int)$editProduct['id'] ?>">
                            <?php else: ?>
                                <input type="hidden" name="action" value="add">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="name" class="form-label">Product Name</label>
                                <input
                                    type="text"
                                    class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                                    id="name"
                                    name="name"
                                    value="<?= h($submittedData['name']) ?>"
                                    placeholder="e.g., Wireless Headphones">
                                <?php if (isset($errors['name'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['name']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea
                                    class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                    id="description"
                                    name="description"
                                    rows="3"
                                    placeholder="Short product details..."><?= h($submittedData['description']) ?></textarea>
                                <?php if (isset($errors['description'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['description']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="price" class="form-label">Price</label>
                                <input
                                    type="text"
                                    class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                    id="price"
                                    name="price"
                                    value="<?= h($submittedData['price']) ?>"
                                    placeholder="e.g., 49.99">
                                <?php if (isset($errors['price'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['price']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="category" class="form-label">Category</label>
                                <select
                                    class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>"
                                    id="category"
                                    name="category">
                                    <option value="">-- Choose a category --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= h($cat) ?>"
                                            <?= ($submittedData['category'] === $cat) ? 'selected' : '' ?>>
                                            <?= h($cat) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['category'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['category']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <?= $editProduct ? 'Update' : 'Add Product' ?>
                                </button>
                                <?php if ($editProduct): ?>
                                    <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
                                <?php else: ?>
                                    <button type="reset" class="btn btn-outline-secondary">Reset</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
                <p class="text-muted small mt-2 mb-0">
                    All user-facing values are escaped with <code>htmlspecialchars()</code>. Price is formatted in the table with <code>number_format()</code>.
                </p>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS (Bundle incl. Popper) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>