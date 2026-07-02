<?php
require_once 'config.php';
require_once 'includes/functions.php';
requireLogin();

$userId = $_SESSION['user_id'];

// Optional filters
$filterMonth = $_GET['month'] ?? date('Y-m');
$filterCategory = $_GET['category'] ?? '';

$sql = 'SELECT * FROM expenses WHERE user_id = :user_id AND DATE_FORMAT(expense_date, "%Y-%m") = :month';
$params = ['user_id' => $userId, 'month' => $filterMonth];

if ($filterCategory !== '') {
    $sql .= ' AND category = :category';
    $params['category'] = $filterCategory;
}
$sql .= ' ORDER BY expense_date DESC, id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

// Totals
$totalMonth = array_sum(array_column($expenses, 'amount'));

$stmtAll = $pdo->prepare('SELECT COALESCE(SUM(amount),0) AS total, COUNT(*) AS cnt FROM expenses WHERE user_id = ?');
$stmtAll->execute([$userId]);
$overall = $stmtAll->fetch();

$pageTitle = 'Dashboard';
require_once 'includes/header.php';
?>

<div class="page-head">
    <h1>Your Expenses</h1>
    <a href="add_expense.php" class="btn btn-primary">+ Add Expense</a>
</div>

<div class="summary-cards">
    <div class="card">
        <span class="card-label">Selected Month Total</span>
        <span class="card-value"><?= formatCurrency($totalMonth) ?></span>
    </div>
    <div class="card">
        <span class="card-label">All-Time Total</span>
        <span class="card-value"><?= formatCurrency($overall['total']) ?></span>
    </div>
    <div class="card">
        <span class="card-label">All-Time Entries</span>
        <span class="card-value"><?= (int)$overall['cnt'] ?></span>
    </div>
</div>

<form method="get" action="dashboard.php" class="filter-bar">
    <div class="form-group">
        <label for="month">Month</label>
        <input type="month" id="month" name="month" value="<?= clean($filterMonth) ?>">
    </div>
    <div class="form-group">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All Categories</option>
            <?php foreach (expenseCategories() as $cat): ?>
                <option value="<?= clean($cat) ?>" <?= $filterCategory === $cat ? 'selected' : '' ?>><?= clean($cat) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Filter</button>
    <a href="dashboard.php" class="btn-link">Reset</a>
</form>

<?php if (empty($expenses)): ?>
    <p class="empty-state">No expenses found for this period. <a href="add_expense.php">Add your first expense</a>.</p>
<?php else: ?>
    <div class="table-wrapper">
        <table class="expense-table">
            <thead>
            <tr>
                <th>Date</th>
                <th>Title</th>
                <th>Category</th>
                <th>Amount</th>
                <th>Invoice</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($expenses as $expense): ?>
                <tr>
                    <td><?= clean(date('M j, Y', strtotime($expense['expense_date']))) ?></td>
                    <td><?= clean($expense['title']) ?></td>
                    <td><span class="badge"><?= clean($expense['category']) ?></span></td>
                    <td><?= formatCurrency($expense['amount']) ?></td>
                    <td>
                        <?php if ($expense['invoice_path']): ?>
                            <a href="<?= UPLOAD_URL . clean($expense['invoice_path']) ?>" target="_blank" rel="noopener">View</a>
                        <?php else: ?>
                            <span class="text-muted">&mdash;</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a href="edit_expense.php?id=<?= (int)$expense['id'] ?>">Edit</a>
                        <a href="delete_expense.php?id=<?= (int)$expense['id'] ?>"
                           class="text-danger"
                           onclick="return confirm('Delete this expense? This cannot be undone.');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
