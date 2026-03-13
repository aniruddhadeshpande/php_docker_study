<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/queue.php';
require_once __DIR__ . '/search.php';

$action = $_GET['action'] ?? 'list';
echo '<!-- Debug: action=' . h($action) . ' -->';

try {
    switch ($action) {
        case 'store':
            handleStore();
            break;

        case 'update':
            handleUpdate();
            break;

        case 'delete':
            handleDelete();
            break;

        case 'create':
            renderCreateForm();
            break;

        case 'edit':
            renderEditForm();
            break;

        case 'search':
            renderSearchPage();
            break;

        case 'list':
        default:
            renderListPage();
            break;
    }
} catch (Throwable $e) {
    addFlash('error', 'Unexpected error: ' . $e->getMessage());
    redirectTo('/');
}

function handleStore(): void
{
    ensurePost();

    $name = trim((string) ($_POST['name'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $priceRaw = trim((string) ($_POST['price'] ?? ''));

    if ($name === '' || $priceRaw === '' || !is_numeric($priceRaw)) {
        addFlash('error', 'Name and numeric price are required.');
        redirectTo('/?action=create');
    }

    $stmt = db()->prepare('INSERT INTO products (name, description, price) VALUES (:name, :description, :price)');
    $stmt->execute([
        ':name' => $name,
        ':description' => $description,
        ':price' => (float) $priceRaw,
    ]);

    $id = (int) db()->lastInsertId();
    $product = findProductById($id);

    addFlash('success', 'Product created successfully.');

    if ($product !== null) {
        $queueResult = publishProductCreated($product);
        if (!$queueResult['ok']) {
            addFlash('warning', 'RabbitMQ notice: ' . $queueResult['message']);
        }

        $indexResult = indexProduct($product);
        if (!$indexResult['ok']) {
            addFlash('warning', 'OpenSearch notice: ' . $indexResult['message']);
        }
    }

    redirectTo('/');
}

function handleUpdate(): void
{
    ensurePost();

    $id = (int) ($_GET['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $priceRaw = trim((string) ($_POST['price'] ?? ''));

    if ($id < 1 || $name === '' || $priceRaw === '' || !is_numeric($priceRaw)) {
        addFlash('error', 'Invalid input for update.');
        redirectTo('/');
    }

    $stmt = db()->prepare('UPDATE products SET name = :name, description = :description, price = :price WHERE id = :id');
    $stmt->execute([
        ':id' => $id,
        ':name' => $name,
        ':description' => $description,
        ':price' => (float) $priceRaw,
    ]);

    $product = findProductById($id);
    if ($product !== null) {
        $indexResult = indexProduct($product);
        if (!$indexResult['ok']) {
            addFlash('warning', 'OpenSearch notice: ' . $indexResult['message']);
        }
    }

    addFlash('success', 'Product updated successfully.');
    redirectTo('/');
}

function handleDelete(): void
{
    ensurePost();

    $id = (int) ($_GET['id'] ?? 0);
    if ($id < 1) {
        addFlash('error', 'Invalid product id for delete.');
        redirectTo('/');
    }

    $stmt = db()->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);

    $deleteIndexResult = deleteIndexedProduct($id);
    if (!$deleteIndexResult['ok']) {
        addFlash('warning', 'OpenSearch notice: ' . $deleteIndexResult['message']);
    }

    addFlash('success', 'Product deleted successfully.');
    redirectTo('/');
}

function renderListPage(): void
{
    $products = db()->query('SELECT id, name, description, price, created_at FROM products ORDER BY id DESC')->fetchAll();

    ob_start();
    ?>
    <div class="actions">
        <a class="button" href="/?action=create">Create Product</a>
        <a class="button secondary" href="/?action=search">Search (OpenSearch)</a>
    </div>

    <?php if (!$products): ?>
        <p>No products yet.</p>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Description</th>
                <th>Price</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?= h((string) $product['id']) ?></td>
                    <td><?= h((string) $product['name']) ?></td>
                    <td><?= h((string) $product['description']) ?></td>
                    <td>$<?= h(number_format((float) $product['price'], 2)) ?></td>
                    <td><?= h((string) $product['created_at']) ?></td>
                    <td>
                        <a href="/?action=edit&id=<?= h((string) $product['id']) ?>">Edit</a>
                        <form method="post" action="/?action=delete&id=<?= h((string) $product['id']) ?>" class="inline-form" onsubmit="return confirm('Delete this product?');">
                            <button type="submit" class="link-button danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <?php

    renderLayout('Products', (string) ob_get_clean());
}

function renderCreateForm(): void
{
    ob_start();
    ?>
    <h2>Create Product</h2>
    <form method="post" action="/?action=store" class="stack">
        <label>
            Name
            <input type="text" name="name" required>
        </label>

        <label>
            Description
            <textarea name="description" rows="4"></textarea>
        </label>

        <label>
            Price
            <input type="number" name="price" step="0.01" min="0" required>
        </label>

        <div class="actions">
            <button type="submit" class="button">Save</button>
            <a class="button secondary" href="/">Back</a>
        </div>
    </form>
    <?php

    renderLayout('Create Product', (string) ob_get_clean());
}

function renderEditForm(): void
{
    $id = (int) ($_GET['id'] ?? 0);
    $product = findProductById($id);

    if ($product === null) {
        addFlash('error', 'Product not found.');
        redirectTo('/');
    }

    ob_start();
    ?>
    <h2>Edit Product #<?= h((string) $product['id']) ?></h2>
    <form method="post" action="/?action=update&id=<?= h((string) $product['id']) ?>" class="stack">
        <label>
            Name
            <input type="text" name="name" value="<?= h((string) $product['name']) ?>" required>
        </label>

        <label>
            Description
            <textarea name="description" rows="4"><?= h((string) $product['description']) ?></textarea>
        </label>

        <label>
            Price
            <input type="number" name="price" step="0.01" min="0" value="<?= h((string) $product['price']) ?>" required>
        </label>

        <div class="actions">
            <button type="submit" class="button">Update</button>
            <a class="button secondary" href="/">Back</a>
        </div>
    </form>
    <?php

    renderLayout('Edit Product', (string) ob_get_clean());
}

function renderSearchPage(): void
{
    $query = trim((string) ($_GET['q'] ?? ''));
    $results = [];

    if ($query !== '') {
        $searchResult = searchProducts($query);
        if (!$searchResult['ok']) {
            addFlash('warning', 'OpenSearch notice: ' . $searchResult['message']);
        }
        $results = $searchResult['data'];
    }

    ob_start();
    ?>
    <h2>Search Products (OpenSearch)</h2>
    <form method="get" action="/" class="stack">
        <input type="hidden" name="action" value="search">

        <label>
            Search term
            <input type="text" name="q" value="<?= h($query) ?>" placeholder="Try: keyboard">
        </label>

        <div class="actions">
            <button type="submit" class="button">Search</button>
            <a class="button secondary" href="/">Back</a>
        </div>
    </form>

    <?php if ($query !== ''): ?>
        <h3>Results for "<?= h($query) ?>"</h3>
        <?php if (!$results): ?>
            <p>No search results found.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($results as $result): ?>
                    <li>
                        <strong>#<?= h((string) $result['id']) ?> - <?= h((string) $result['name']) ?></strong>
                        ($<?= h(number_format((float) $result['price'], 2)) ?>)
                        <br>
                        <?= h((string) $result['description']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
    <?php

    renderLayout('Search Products', (string) ob_get_clean());
}

function renderLayout(string $title, string $content): void
{
    $flashMessages = consumeFlash();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?></title>
        <style>
            body { font-family: Arial, sans-serif; margin: 0; background: #f6f8fb; color: #1f2937; }
            main { max-width: 980px; margin: 32px auto; background: #fff; padding: 24px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08); }
            h1 { margin-top: 0; }
            table { width: 100%; border-collapse: collapse; margin-top: 12px; }
            th, td { border: 1px solid #e5e7eb; padding: 8px; text-align: left; vertical-align: top; }
            th { background: #f3f4f6; }
            .actions { display: flex; gap: 8px; align-items: center; margin: 12px 0; flex-wrap: wrap; }
            .button { display: inline-block; background: #2563eb; color: #fff; text-decoration: none; border: none; border-radius: 6px; padding: 8px 14px; cursor: pointer; }
            .button.secondary { background: #6b7280; }
            .stack { display: grid; gap: 12px; max-width: 520px; }
            label { display: grid; gap: 6px; font-weight: bold; }
            input, textarea { padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; }
            ul { padding-left: 20px; }
            .flash { padding: 10px 12px; border-radius: 6px; margin-bottom: 10px; }
            .flash.success { background: #ecfdf5; border: 1px solid #10b981; }
            .flash.warning { background: #fffbeb; border: 1px solid #f59e0b; }
            .flash.error { background: #fef2f2; border: 1px solid #ef4444; }
            .inline-form { display: inline; }
            .link-button { border: none; background: transparent; color: #1d4ed8; cursor: pointer; padding: 0; }
            .link-button.danger { color: #b91c1c; }
        </style>
    </head>
    <body>
    <main>
        <h1>Docker PHP Learning App</h1>
        <?php foreach ($flashMessages as $flash): ?>
            <div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
        <?php endforeach; ?>

        <?= $content ?>
    </main>
    </body>
    </html>
    <?php
}

function findProductById(int $id): ?array
{
    $stmt = db()->prepare('SELECT id, name, description, price, created_at FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();

    return is_array($product) ? $product : null;
}

function ensurePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        addFlash('error', 'Invalid request method.');
        redirectTo('/');
    }
}

function redirectTo(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function addFlash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

function consumeFlash(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);

    return is_array($messages) ? $messages : [];
}
