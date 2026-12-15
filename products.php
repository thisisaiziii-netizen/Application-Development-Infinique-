<?php
require_once __DIR__ . '/../includes/functions.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0); $name = trim($_POST['name'] ?? ''); $category = trim($_POST['category'] ?? ''); $subcategory = trim($_POST['subcategory'] ?? ''); $desc = trim($_POST['description'] ?? '');
        $price = max(0, (float)($_POST['price'] ?? 0)); $sale = ($_POST['sale_price'] ?? '') === '' ? null : max(0, (float)$_POST['sale_price']);
        $stock = max(0, (int)($_POST['stock'] ?? 0)); $image = trim($_POST['image'] ?? '');
        if ($sale !== null && ($sale <= 0 || $sale >= $price)) { set_flash('Sale price must be below regular price and above zero.','warning'); }
        elseif ($name === '') set_flash('Product name is required.', 'warning');
        elseif ($id) { $stmt = $pdo->prepare("UPDATE products SET name=?,category=?,subcategory=?,description=?,price=?,sale_price=?,stock=IF(EXISTS(SELECT 1 FROM product_variants WHERE product_id=products.id),stock,?),image=? WHERE id=?"); $stmt->execute([$name,$category,$subcategory,$desc,$price,$sale,$stock,$image,$id]); set_flash('Product updated.'); }
        else { $stmt = $pdo->prepare("INSERT INTO products (name,category,subcategory,description,price,sale_price,stock,image,active) VALUES (?,?,?,?,?,?,?, ?,1)"); $stmt->execute([$name,$category,$subcategory,$desc,$price,$sale,$stock,$image]); set_flash('Product added.'); }
    } elseif ($action === 'toggle') {
        $pdo->prepare("UPDATE products SET active = IF(active=1,0,1) WHERE id=?")->execute([(int)$_POST['id']]); set_flash('Product visibility updated.');
    } elseif ($action === 'delete') {
        $pdo->prepare("UPDATE products SET active=0 WHERE id=?")->execute([(int)$_POST['id']]); set_flash('Product hidden from the store.');
    }
    redirect('admin/products.php');
}
$edit = null;
if (isset($_GET['edit'])) { $s=$pdo->prepare("SELECT * FROM products WHERE id=?"); $s->execute([(int)$_GET['edit']]); $edit=$s->fetch(); }
$products = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();
$adminPage = 'Manage Products'; require __DIR__ . '/_layout.php';
?>
<div class="admin-heading"><div><p class="eyebrow">Infinique / CATALOGUE</p><h1>Manage products</h1><p>Add products, update prices and control storefront visibility.</p></div></div>
<div class="admin-panel"><h2><?= $edit ? 'Edit product' : 'Add new product' ?></h2><form method="post" class="admin-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>"><label>Product name<input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label><label>Category<select name="category"><option <?= ($edit['category']??'')==='Shoes'?'selected':'' ?>>Shoes</option><option <?= ($edit['category']??'')==='Handbags'?'selected':'' ?>>Handbags</option><option <?= ($edit['category']??'')==='Accessories'?'selected':'' ?>>Accessories</option></select></label><label>Sub-category<input name="subcategory" placeholder="Heels / Tote / Wallets" value="<?= e($edit['subcategory'] ?? '') ?>"></label><label>Price (PKR)<input type="number" step=".01" min="0" name="price" required value="<?= e($edit['price'] ?? '') ?>"></label><label>Sale price (optional)<input type="number" step=".01" min="0" name="sale_price" value="<?= e($edit['sale_price'] ?? '') ?>"></label><label>Stock<input type="number" min="0" name="stock" value="<?= e($edit['stock'] ?? 0) ?>"></label><label>Image filename<input name="image" placeholder="nike.jpg" value="<?= e($edit['image'] ?? '') ?>"></label><label class="full">Description<textarea name="description"><?= e($edit['description'] ?? '') ?></textarea></label><button class="button dark">Save product</button><?php if ($edit): ?><a class="button outline" href="products.php">Cancel edit</a><?php endif; ?></form></div>
<div class="admin-panel"><h2>Product catalogue (<?= count($products) ?>)</h2><div class="table-wrap"><table><thead><tr><th>Product</th><th>Category</th><th>Sub-category</th><th>Price</th><th>Stock</th><th>Visibility</th><th>Actions</th></tr></thead><tbody><?php foreach ($products as $p): ?><tr><td><?= e($p['name']) ?></td><td><?= e($p['category']) ?></td><td><?= e($p['subcategory']??'') ?></td><td><?= money(product_price($p)) ?></td><td><?= (int)$p['stock'] ?></td><td><?= $p['active'] ? 'Active' : 'Hidden' ?></td><td class="actions"><a href="products.php?edit=<?= (int)$p['id'] ?>">Edit</a><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="link-button"><?= $p['active'] ? 'Hide' : 'Show' ?></button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php require __DIR__ . '/_footer.php'; ?>
