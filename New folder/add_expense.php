<?php
require_once 'config.php';
require_once 'includes/functions.php';
requireLogin();

$errors = [];
$title = '';
$category = '';
$amount = '';
$expenseDate = date('Y-m-d');
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $expenseDate = trim($_POST['expense_date'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($title === '') {
        $errors[] = 'Title is required.';
    }
    if (!in_array($category, expenseCategories(), true)) {
        $errors[] = 'Please select a valid category.';
    }
    if (!is_numeric($amount) || (float)$amount <= 0) {
        $errors[] = 'Amount must be a positive number.';
    }
    if ($expenseDate === '' || !DateTime::createFromFormat('Y-m-d', $expenseDate)) {
        $errors[] = 'Please provide a valid date.';
    }

    $invoiceFilename = null;
    if (empty($errors)) {
        try {
            $invoiceFilename = handleInvoiceUpload($_FILES['invoice'] ?? []);
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO expenses (user_id, title, category, amount, expense_date, description, invoice_path)
             VALUES (:user_id, :title, :category, :amount, :expense_date, :description, :invoice_path)'
        );
        $stmt->execute([
            'user_id' => $_SESSION['user_id'],
            'title' => $title,
            'category' => $category,
            'amount' => $amount,
            'expense_date' => $expenseDate,
            'description' => $description,
            'invoice_path' => $invoiceFilename,
        ]);

        setFlash('success', 'Expense added successfully.');
        redirect('dashboard.php');
    }
}

$pageTitle = 'Add Expense';
require_once 'includes/header.php';
?>

<div class="form-card">
    <h1>Add Daily Expense</h1>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= clean($error) ?></div>
    <?php endforeach; ?>

    <form method="post" action="add_expense.php" enctype="multipart/form-data" novalidate>
        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="<?= clean($title) ?>" placeholder="e.g. Grocery shopping" required>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <option value="">-- Select --</option>
                    <?php foreach (expenseCategories() as $cat): ?>
                        <option value="<?= clean($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= clean($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="amount">Amount (₱)</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0.01" value="<?= clean($amount) ?>" required>
            </div>
            <div class="form-group">
                <label for="expense_date">Date</label>
                <input type="date" id="expense_date" name="expense_date" value="<?= clean($expenseDate) ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label for="description">Description (optional)</label>
            <textarea id="description" name="description" rows="3" placeholder="Any extra notes..."><?= clean($description) ?></textarea>
        </div>

        <div class="form-group">
            <label for="invoice">Invoice / Receipt (optional - JPG, PNG, or PDF, max 5MB)</label>
            <input type="file" id="invoice" name="invoice" accept=".jpg,.jpeg,.png,.pdf">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Expense</button>
            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
