<?php
declare(strict_types=1);

require __DIR__ . '/_shell.php';
require_once dirname(__DIR__) . '/includes/media.php';
require_once dirname(__DIR__) . '/includes/ai.php';

$db = getDB();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isNew = isset($_GET['new']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'ai') { // "✨ Write with AI" (fetch → JSON)
        jsonResponse(aiProductDescription([
            'title' => postText('title'), 'make' => postText('make', 60), 'model' => postText('model', 80),
            'engine_code' => postText('engine_code', 40), 'capacity' => postText('capacity', 20), 'fuel' => postText('fuel', 10),
            'category' => postText('category', 40), 'grade' => postText('grade', 40), 'warranty' => postText('warranty', 80),
        ]));
    }
    if ($action === 'delete' && $id) {
        foreach ($db->query('SELECT id FROM product_media WHERE product_id = ' . $id)->fetchAll(PDO::FETCH_COLUMN) as $mid) deleteProductMedia((int) $mid, $id);
        $db->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        audit('product_delete', "#{$id}");
        flash('ok', 'Product deleted.');
        redirect('admin/products.php');
    }
    if ($action === 'quick' && $id) { // price / status straight from the list
        $price = str_replace([' ', ','], ['', '.'], postText('price', 20));
        $status = isset(STOCK[postText('stock_status', 20)]) ? postText('stock_status', 20) : 'available';
        $db->prepare('UPDATE products SET price = ?, stock_status = ?, stock_checked_at = NOW() WHERE id = ?')->execute([is_numeric($price) && (float) $price > 0 ? $price : null, $status, $id]);
        flash('ok', 'Saved.');
        redirect('admin/products.php');
    }

    $title = postText('title', 200); $make = postText('make', 60); $model = postText('model', 80);
    if ($title === '' || $make === '' || $model === '') {
        flash('err', 'Title, make and model are required.');
        redirect('admin/products.php?' . ($id ? "id={$id}" : 'new=1'));
    }
    $price = str_replace([' ', ','], ['', '.'], postText('price', 20));
    $vals = [
        $title, $make, $model, postText('engine_code', 40) ?: null, postText('capacity', 20) ?: null,
        in_array(postText('fuel', 10), ['petrol', 'diesel'], true) ? postText('fuel', 10) : null,
        isset(CATEGORIES[postText('category', 40)]) ? postText('category', 40) : 'engine',
        isset(GRADES[postText('grade', 40)]) && postText('grade', 40) !== '' ? postText('grade', 40) : null,
        postText('warranty', 80) ?: null, postText('description', 4000) ?: null, postText('part_number', 80) ?: null,
        is_numeric($price) && (float) $price > 0 ? $price : null, max(0, (int) postText('qty')),
        isset(STOCK[postText('stock_status', 20)]) ? postText('stock_status', 20) : 'available',
    ];
    if ($id) {
        $db->prepare('UPDATE products SET title=?, make=?, model=?, engine_code=?, capacity=?, fuel=?, category=?, grade=?, warranty=?, description=?, part_number=?, price=?, qty=?, stock_status=?'
            . (!empty($_POST['checked']) ? ', stock_checked_at = NOW()' : '') . ' WHERE id = ?')->execute([...$vals, $id]);
    } else {
        $db->prepare('INSERT INTO products (title, make, model, engine_code, capacity, fuel, category, grade, warranty, description, part_number, price, qty, stock_status, slug, stock_checked_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, NOW())')
           ->execute([...$vals, uniqueSlug($title)]);
        $id = (int) $db->lastInsertId();
    }
    foreach ((array) ($_POST['remove'] ?? []) as $mid) deleteProductMedia((int) $mid, $id);

    $errors = [];
    $n = (int) $db->query('SELECT COUNT(*) FROM product_media WHERE product_id = ' . $id)->fetchColumn();
    $files = $_FILES['media'] ?? null;
    if ($files && is_array($files['name'])) {
        foreach ($files['name'] as $i => $_) {
            $err = saveProductUpload(['name' => $files['name'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]], $id, $n + $i);
            if ($err !== '') $errors[] = $err;
        }
    }
    audit('product_save', "#{$id} {$title}");
    flash($errors ? 'err' : 'ok', $errors ? 'Saved, but: ' . implode(' ', $errors) : 'Product saved.');
    redirect("admin/products.php?id={$id}");
}

// ── Edit form ─────────────────────────────────────────────
if ($id || $isNew) {
    $p = $id ? productById($id) : null;
    if ($id && !$p) { flash('err', 'That product no longer exists.'); redirect('admin/products.php'); }
    $v = fn(string $k, string $d = '') => e((string) ($p[$k] ?? $d));
    $opt = fn(array $list, string $cur) => implode('', array_map(fn($k, $l) => '<option value="' . e($k) . '"' . ((string) $k === $cur ? ' selected' : '') . '>' . e($l) . '</option>', array_keys($list), $list));
    adminHead($p ? 'Edit product' : 'Add a product', 'products.php', '<a class="btn btn-ghost btn-sm" href="products.php">← All products</a>' . ($p ? '<a class="btn btn-ghost btn-sm" target="_blank" href="../part.php?s=' . e($p['slug']) . '">View page</a>' : ''));
    ?>
<form class="card glass" method="post" enctype="multipart/form-data" id="pform">
  <?= csrfField() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="fgrid">
    <div class="field wide"><label for="title">Title</label><input id="title" name="title" required maxlength="200" value="<?= $v('title') ?>" placeholder="e.g. Toyota Hilux 2.7 Petrol Engine (2TR)"></div>
    <div class="field"><label for="make">Make</label><input id="make" name="make" required maxlength="60" value="<?= $v('make') ?>" placeholder="Toyota"></div>
    <div class="field"><label for="model">Model</label><input id="model" name="model" required maxlength="80" value="<?= $v('model') ?>" placeholder="Hilux GD-6"></div>
    <div class="field"><label for="engine_code">Engine code</label><input id="engine_code" name="engine_code" maxlength="40" value="<?= $v('engine_code') ?>" placeholder="2TR"></div>
    <div class="field"><label for="capacity">Capacity (litres)</label><input id="capacity" name="capacity" maxlength="20" value="<?= $v('capacity') ?>" placeholder="2.7"></div>
    <div class="field"><label for="fuel">Fuel</label><select id="fuel" name="fuel"><?= $opt(FUELS, (string) ($p['fuel'] ?? '')) ?></select></div>
    <div class="field"><label for="category">Type</label><select id="category" name="category"><?= $opt(CATEGORIES, (string) ($p['category'] ?? 'engine')) ?></select></div>
    <div class="field"><label for="grade">Condition</label><select id="grade" name="grade"><?= $opt(GRADES, (string) ($p['grade'] ?? '')) ?></select></div>
    <div class="field"><label for="warranty">Warranty</label><input id="warranty" name="warranty" maxlength="80" value="<?= $v('warranty') ?>" placeholder="3 months"></div>
    <div class="field"><label for="price">Price (R)</label><input id="price" name="price" inputmode="decimal" value="<?= $v('price') ?>" placeholder="Blank = Get a quote"></div>
    <div class="field"><label for="qty">Quantity</label><input id="qty" name="qty" type="number" min="0" value="<?= $v('qty', '1') ?>"></div>
    <div class="field"><label for="stock_status">Stock status</label><select id="stock_status" name="stock_status"><?= $opt(STOCK, (string) ($p['stock_status'] ?? 'available')) ?></select></div>
    <div class="field"><label for="part_number">Part number (optional)</label><input id="part_number" name="part_number" maxlength="80" value="<?= $v('part_number') ?>"></div>
    <div class="field wide"><label for="description">Description</label><textarea id="description" name="description" maxlength="4000" rows="4"><?= $v('description') ?></textarea>
      <span><button type="button" class="btn btn-ghost btn-sm" id="ai-btn">✨ Write with AI</button> <small id="ai-msg"></small></span></div>
    <?php if ($p && $p['media']): ?>
    <div class="field wide"><label>Photos and videos — tick to remove</label><div class="media-list">
      <?php foreach ($p['media'] as $m): ?><label>
        <?php if ($m['media_kind'] === 'image'): ?><img src="<?= e(APP_URL . '/' . thumbOf($m['path'])) ?>" alt="" loading="lazy">
        <?php elseif ($m['poster']): ?><img src="<?= e(APP_URL . '/' . thumbOf($m['poster'])) ?>" alt="" loading="lazy">
        <?php else: ?><span class="vid"><i class="fa-solid fa-video"></i></span><?php endif; ?>
        <span><input type="checkbox" name="remove[]" value="<?= (int) $m['id'] ?>"> Remove <?= $m['media_kind'] === 'video' ? 'video' : 'photo' ?></span>
      </label><?php endforeach; ?>
    </div></div>
    <?php endif; ?>
    <div class="field wide"><label for="media">Add photos / videos</label><input id="media" name="media[]" type="file" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"><small>Photos are shrunk and converted automatically. Videos: MP4 under 40 MB each.</small></div>
    <?php if ($p): ?><label class="check wide"><input type="checkbox" name="checked" value="1"> <span>I checked today that this is still in stock<?= $p['stock_checked_at'] ? ' (last checked ' . e(date('j M Y', strtotime($p['stock_checked_at']))) . ')' : '' ?></span></label><?php endif; ?>
  </div>
  <p style="margin-top:20px" class="inline-form"><button class="btn btn-primary" type="submit" name="action" value="save"><i class="fa-solid fa-floppy-disk"></i> Save product</button>
  <?php if ($p): ?><button class="btn btn-danger" type="submit" name="action" value="delete" onclick="return confirm('Delete this product and its uploaded photos? This cannot be undone.')">Delete</button><?php endif; ?></p>
</form>
<script>
document.getElementById('ai-btn').addEventListener('click', async function () {
  const f = document.getElementById('pform'), msg = document.getElementById('ai-msg'), d = new FormData(f);
  d.delete('media[]'); d.set('action', 'ai');
  this.disabled = true; msg.textContent = 'Writing…';
  try {
    const j = await (await fetch(location.href, { method: 'POST', body: d, credentials: 'same-origin' })).json();
    if (j.ok) { f.description.value = j.description; msg.textContent = 'Done — check it before saving.'; } else msg.textContent = j.error;
  } catch (e) { msg.textContent = 'Could not reach the server.'; }
  this.disabled = false;
});
</script>
<?php
    adminFoot();
    exit;
}

// ── List ──────────────────────────────────────────────────
// The catalogue runs to thousands of rows, so the list searches and pages.
const ADMIN_PER_PAGE = 50;
$q    = trim((string) ($_GET['q'] ?? ''));
$cat  = (string) ($_GET['category'] ?? '');
$stock = (string) ($_GET['stock'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = [];
$args  = [];
foreach (array_slice(preg_split('/\s+/', $q) ?: [], 0, 5) as $w) {
    if ($w === '') continue;
    $where[] = "CONCAT_WS(' ', title, make, model, engine_code, capacity, part_number) LIKE ?";
    $args[]  = '%' . $w . '%';
}
if (isset(CATEGORIES[$cat])) { $where[] = 'category = ?'; $args[] = $cat; }
if (isset(STOCK[$stock]))    { $where[] = 'stock_status = ?'; $args[] = $stock; }
$sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$count = $db->prepare('SELECT COUNT(*) FROM products' . $sql);
$count->execute($args);
$total = (int) $count->fetchColumn();
$pages = max(1, (int) ceil($total / ADMIN_PER_PAGE));
$page  = min($page, $pages);

$list = $db->prepare('SELECT * FROM products' . $sql . ' ORDER BY make, model, category, id LIMIT ' . ADMIN_PER_PAGE . ' OFFSET ' . ($page - 1) * ADMIN_PER_PAGE);
$list->execute($args);
$rows = withMedia($list->fetchAll());
$link = function (int $p) use ($q, $cat, $stock): string {
    return 'products.php?' . http_build_query(array_filter(['q' => $q, 'category' => $cat, 'stock' => $stock, 'page' => $p > 1 ? $p : null]));
};
adminHead('Products', 'products.php', '<a class="btn btn-primary btn-sm" href="products.php?new=1"><i class="fa-solid fa-plus"></i> Add a product</a>');
?>
<section class="card glass">
<form method="get" class="inline-form" style="margin-bottom:16px;flex-wrap:wrap">
  <input name="q" value="<?= e($q) ?>" placeholder="Search title, make, engine code…" aria-label="Search products" style="min-width:220px">
  <select name="category" aria-label="Category"><option value="">Every category</option><?php foreach (CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $cat ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <select name="stock" aria-label="Stock status"><option value="">Every status</option><?php foreach (STOCK as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $stock ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <button class="btn btn-ghost btn-sm">Search</button>
  <?php if ($q !== '' || $cat !== '' || $stock !== ''): ?><a class="btn btn-ghost btn-sm" href="products.php">Clear</a><?php endif; ?>
  <span style="margin-left:auto;align-self:center"><?= number_format($total) ?> product<?= $total === 1 ? '' : 's' ?> · page <?= $page ?> of <?= $pages ?></span>
</form>
<?php if (!$rows): ?><p><?= $total === 0 && $q === '' && $cat === '' && $stock === '' ? 'No products yet. Click <b>Add a product</b>.' : 'Nothing matches that search.' ?></p><?php else: ?>
<table class="tbl"><thead><tr><th></th><th>Product</th><th>Engine</th><th>Media</th><th>Views</th><th>Price &amp; status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $cover = coverOf($r); ?>
<tr>
  <td><?php if ($cover): ?><img src="<?= e(APP_URL . '/' . thumbOf($cover)) ?>" alt="" loading="lazy"><?php endif; ?></td>
  <td data-label="Product"><span><a href="products.php?id=<?= (int) $r['id'] ?>"><b><?= e($r['title']) ?></b></a><small><?= e($r['make'] . ' ' . $r['model']) ?> · <?= e(CATEGORIES[$r['category']] ?? $r['category']) ?> · <?= e(GRADES[(string) $r['grade']] ?? '') ?></small></span></td>
  <td data-label="Engine"><?= e(trim(($r['capacity'] ? $r['capacity'] . 'L ' : '') . ($r['fuel'] ? FUELS[$r['fuel']] . ' ' : '') . $r['engine_code'])) ?></td>
  <td data-label="Media"><?= count($r['media']) ?></td>
  <td data-label="Views"><?= (int) $r['views'] ?></td>
  <td data-label="Price & status"><form method="post" class="inline-form"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="quick">
    <input name="price" inputmode="decimal" size="7" placeholder="R price" aria-label="Price for <?= e($r['title']) ?>" value="<?= e((string) $r['price']) ?>">
    <select name="stock_status" aria-label="Stock status"><?php foreach (STOCK as $k => $l): ?><option value="<?= $k ?>"<?= $k === $r['stock_status'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <button class="btn btn-ghost btn-sm">Save</button></form></td>
  <td><a class="btn btn-ghost btn-sm" href="products.php?id=<?= (int) $r['id'] ?>">Edit</a></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Pages">
  <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e($link($page - 1)) ?>">← Previous</a><?php endif; ?>
  <span>Page <?= $page ?> of <?= $pages ?></span>
  <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= e($link($page + 1)) ?>">Next →</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
</section>
<?php adminFoot();
