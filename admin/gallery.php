<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

/* ATACJL V18.3.0 — Gallery management: albums, images, unassigned images, bulk actions. */

const GM_PAGE_SIZE = 48;
const GM_MAX_BULK = 200;

$error = '';
$isAjax = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

/** Clean list of positive, unique integer IDs. */
function gmIds(mixed $raw): array
{
    if (!is_array($raw)) return [];
    $ids = [];
    foreach ($raw as $value) {
        $id = (int)$value;
        if ($id > 0) $ids[$id] = $id;
    }
    return array_values(array_slice($ids, 0, GM_MAX_BULK));
}
function gmMarks(array $ids): string { return implode(',', array_fill(0, count($ids), '?')); }
function gmFilename(string $url): string
{
    $path = (string)(parse_url($url, PHP_URL_PATH) ?? '');
    $name = rawurldecode(basename($path));
    return $name !== '' ? $name : 'image';
}
/** Only allow redirecting back to a known gallery view. */
function gmReturnTo(string $fallback = 'gallery.php'): string
{
    $r = (string)($_POST['return'] ?? '');
    return preg_match('/^view=[a-z]+(&(id|page|album)=\d+)*$/', $r) ? 'gallery.php?' . $r : $fallback;
}
function gmAlbumExists(int $id): bool
{
    $s = db()->prepare('SELECT id FROM gallery_albums WHERE id = ?');
    $s->execute([$id]);
    return (bool)$s->fetchColumn();
}
/** Clear album covers that point to these images (optionally except the album they are moving to). */
function gmClearFeatured(array $itemIds, ?int $exceptAlbum = null): void
{
    if (!$itemIds) return;
    $sql = 'UPDATE gallery_albums SET featured_item_id = NULL WHERE featured_item_id IN (' . gmMarks($itemIds) . ')';
    $params = $itemIds;
    if ($exceptAlbum) { $sql .= ' AND id <> ?'; $params[] = $exceptAlbum; }
    db()->prepare($sql)->execute($params);
}
function gmMoveItems(array $itemIds, ?int $albumId): int
{
    if (!$itemIds) return 0;
    $pdo = db();
    $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
        gmClearFeatured($itemIds, $albumId);
        $stmt = $pdo->prepare('UPDATE gallery_items SET album_id = ? WHERE id IN (' . gmMarks($itemIds) . ')');
        $stmt->execute(array_merge([$albumId], $itemIds));
        $moved = $stmt->rowCount();
        if ($own) $pdo->commit();
        return $moved;
    } catch (Throwable $e) {
        if ($own && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
/** Remove images from ATACJL (the remote ImgBB file is not touched). Also removes their likes/comments, which have no FK. */
function gmPurgeItems(array $itemIds): int
{
    if (!$itemIds) return 0;
    $pdo = db();
    $marks = gmMarks($itemIds);
    $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
        gmClearFeatured($itemIds);
        $pdo->prepare("DELETE FROM likes WHERE content_type = 'gallery' AND content_id IN ($marks)")->execute($itemIds);
        $pdo->prepare("DELETE FROM comments WHERE content_type = 'gallery' AND content_id IN ($marks)")->execute($itemIds);
        $stmt = $pdo->prepare("DELETE FROM gallery_items WHERE id IN ($marks)");
        $stmt->execute($itemIds);
        $deleted = $stmt->rowCount();
        if ($own) $pdo->commit();
        return $deleted;
    } catch (Throwable $e) {
        if ($own && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
function gmCreateAlbum(string $title, string $category, string $description, int $adminId): int
{
    if ($title === '') throw new RuntimeException('Album title is required.');
    db()->prepare('INSERT INTO gallery_albums(title, category, description, created_by) VALUES(?,?,?,?)')
        ->execute([$title, $category !== '' ? $category : 'General', $description, $adminId]);
    $id = (int)db()->lastInsertId();
    adminAudit('create', 'gallery_album', $id);
    return $id;
}

/* ---------------------------------------------------------------- actions */
if (post()) {
    verifyCsrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'album') {
            $id = max(0, (int)($_POST['id'] ?? 0));
            $title = clean('title', 255);
            $description = clean('description', 3000);
            $category = clean('category', 80) ?: 'General';
            if ($title === '') throw new RuntimeException('Album title is required.');
            if ($id > 0) {
                if (!gmAlbumExists($id)) throw new RuntimeException('That album no longer exists.');
                db()->prepare('UPDATE gallery_albums SET title = ?, category = ?, description = ? WHERE id = ?')->execute([$title, $category, $description, $id]);
                adminAudit('update', 'gallery_album', $id);
                flash('success', 'Album saved.');
            } else {
                $id = gmCreateAlbum($title, $category, $description, (int)$admin['id']);
                flash('success', 'Album created. Add photos by moving images into it or uploading to it.');
            }
            redirect('gallery.php?view=album&id=' . $id);
        }

        if ($action === 'delete_album') {
            $id = max(0, (int)($_POST['id'] ?? 0));
            if ($id < 1 || !gmAlbumExists($id)) throw new RuntimeException('Choose a valid album.');
            $mode = (string)($_POST['mode'] ?? 'keep');
            $ids = array_map('intval', db()->query('SELECT id FROM gallery_items WHERE album_id = ' . $id)->fetchAll(PDO::FETCH_COLUMN));
            if ($mode === 'purge') {
                if (($_POST['confirm_purge'] ?? '') !== '1') throw new RuntimeException('Tick the confirmation box to permanently delete the album and its images.');
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    gmPurgeItems($ids);
                    $pdo->prepare('DELETE FROM gallery_albums WHERE id = ?')->execute([$id]);
                    $pdo->commit();
                } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
                adminAudit('delete', 'gallery_album', $id, ['mode' => 'purge', 'images' => count($ids)]);
                flash('success', 'Album and ' . count($ids) . ' image record(s) permanently deleted.');
            } else {
                db()->prepare('UPDATE gallery_items SET album_id = NULL WHERE album_id = ?')->execute([$id]);
                db()->prepare('DELETE FROM gallery_albums WHERE id = ?')->execute([$id]);
                adminAudit('delete', 'gallery_album', $id, ['mode' => 'keep', 'images' => count($ids)]);
                flash('success', 'Album deleted. Its ' . count($ids) . ' image(s) are now unassigned.');
            }
            redirect('gallery.php?view=albums');
        }

        if ($action === 'image') {   // upload (one image per request, called by the progress script)
            $albumId = max(0, (int)($_POST['album_id'] ?? 0));
            if ($albumId > 0 && !gmAlbumExists($albumId)) throw new RuntimeException('Choose a valid album.');
            $files = $_FILES['images'] ?? null;
            if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
                throw new RuntimeException('No image was received. The file may exceed the hosting upload limit.');
            }
            $selectedCount = count(array_filter($files['name'], static fn($n): bool => trim((string)$n) !== ''));
            if ($selectedCount < 1) throw new RuntimeException('Please select one or more images.');
            if ($selectedCount > 20) throw new RuntimeException('You can upload up to 20 images at a time.');
            $caption = clean('caption', 255);
            $category = clean('category', 80) ?: 'General';
            $uploadMessages = [
                UPLOAD_ERR_INI_SIZE => 'The image exceeds the hosting server upload_max_filesize limit.',
                UPLOAD_ERR_FORM_SIZE => 'The image exceeds the form upload size limit.',
                UPLOAD_ERR_PARTIAL => 'The image was only partially uploaded. Please retry it.',
                UPLOAD_ERR_NO_FILE => 'No image file was received.',
                UPLOAD_ERR_NO_TMP_DIR => 'The server is missing its temporary upload folder.',
                UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded image to temporary storage.',
                UPLOAD_ERR_EXTENSION => 'A server extension stopped the image upload.',
            ];
            $uploaded = [];
            foreach (array_keys($files['name']) as $i) {
                if (trim((string)($files['name'][$i] ?? '')) === '') continue;
                $file = [
                    'name' => $files['name'][$i] ?? '', 'type' => $files['type'][$i] ?? '',
                    'tmp_name' => $files['tmp_name'][$i] ?? '', 'error' => (int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE),
                    'size' => $files['size'][$i] ?? 0,
                ];
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException($uploadMessages[$file['error']] ?? 'The image upload failed (PHP upload error ' . $file['error'] . ').');
                }
                $uploaded[] = imgbbUploadDetailed($file);
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $withThumb = contentToolsReady();
                $insert = $pdo->prepare($withThumb
                    ? 'INSERT INTO gallery_items(album_id, image_path, thumb_path, caption_en, caption_fr, caption_ar, category, uploaded_by) VALUES(?,?,?,?,?,?,?,?)'
                    : 'INSERT INTO gallery_items(album_id, image_path, caption_en, caption_fr, caption_ar, category, uploaded_by) VALUES(?,?,?,?,?,?,?)');
                foreach ($uploaded as $up) {
                    $insert->execute($withThumb
                        ? [$albumId ?: null, $up['url'], $up['medium'] !== $up['url'] ? $up['medium'] : null, $caption, '', '', $category, (int)$admin['id']]
                        : [$albumId ?: null, $up['url'], $caption, '', '', $category, (int)$admin['id']]);
                    $newId = (int)$pdo->lastInsertId();
                    if ($newId < 1) throw new RuntimeException('The database did not generate a valid photo ID. Please repair the gallery item ID structure before uploading.');
                    adminAudit('upload', 'gallery_item', $newId);
                }
                $pdo->commit();
            } catch (Throwable $insertError) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $insertError;
            }
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => true, 'uploaded' => count($uploaded)], JSON_UNESCAPED_SLASHES);
                exit;
            }
            flash('success', count($uploaded) . (count($uploaded) === 1 ? ' photo uploaded.' : ' photos uploaded.'));
            redirect($albumId ? 'gallery.php?view=album&id=' . $albumId : 'gallery.php?view=unassigned');
        }

        if ($action === 'update_image') {
            $id = max(0, (int)($_POST['id'] ?? 0));
            if ($id < 1) throw new RuntimeException('Choose a valid photo.');
            $cur = db()->prepare('SELECT id, album_id FROM gallery_items WHERE id = ?');
            $cur->execute([$id]);
            $row = $cur->fetch();
            if (!$row) throw new RuntimeException('The selected photo no longer exists.');
            $caption = clean('caption', 255);
            $category = clean('category', 80) ?: 'General';
            $newAlbum = (int)$row['album_id'];
            if (array_key_exists('album_id', $_POST)) {
                $newAlbum = max(0, (int)$_POST['album_id']);
                if ($newAlbum > 0 && !gmAlbumExists($newAlbum)) throw new RuntimeException('Choose a valid album.');
            }
            $replacement = safeFileUpload('replace_image');   // same row ID, so likes and comments are kept
            if ($replacement) {
                db()->prepare('UPDATE gallery_items SET image_path = ?, caption_en = ?, category = ? WHERE id = ?')->execute([$replacement, $caption, $category, $id]);
                if (contentToolsReady()) db()->prepare('UPDATE gallery_items SET thumb_path = NULL WHERE id = ?')->execute([$id]);
            } else {
                db()->prepare('UPDATE gallery_items SET caption_en = ?, category = ? WHERE id = ?')->execute([$caption, $category, $id]);
            }
            if ($newAlbum !== (int)$row['album_id']) gmMoveItems([$id], $newAlbum ?: null);
            adminAudit('update', 'gallery_item', $id);
            flash('success', 'Photo details updated.');
            redirect(gmReturnTo());
        }

        if ($action === 'featured') {
            $albumId = max(0, (int)($_POST['album_id'] ?? 0));
            $itemId = max(0, (int)($_POST['item_id'] ?? 0));
            if ($albumId < 1 || !gmAlbumExists($albumId)) throw new RuntimeException('Choose a valid album.');
            if ($itemId > 0) {
                $check = db()->prepare('SELECT id FROM gallery_items WHERE id = ? AND album_id = ?');
                $check->execute([$itemId, $albumId]);
                if (!$check->fetchColumn()) throw new RuntimeException('The featured photo must belong to this album.');
            }
            db()->prepare('UPDATE gallery_albums SET featured_item_id = ? WHERE id = ?')->execute([$itemId ?: null, $albumId]);
            adminAudit('feature', 'gallery_album', $albumId);
            flash('success', $itemId ? 'Cover image saved.' : 'Cover cleared. The first photo will be used automatically.');
            redirect('gallery.php?view=album&id=' . $albumId);
        }

        if ($action === 'delete_image') {
            $id = max(0, (int)($_POST['id'] ?? 0));
            if ($id < 1) throw new RuntimeException('Choose a valid photo.');
            gmPurgeItems([$id]);
            adminAudit('delete', 'gallery_item', $id);
            flash('success', 'Image removed from the gallery.');
            redirect(gmReturnTo());
        }

        if ($action === 'bulk') {
            $ids = gmIds($_POST['ids'] ?? []);
            if (!$ids) throw new RuntimeException('Select at least one image first.');
            $bulk = (string)($_POST['bulk_action'] ?? '');
            if ($bulk === 'delete') {
                $n = gmPurgeItems($ids);
                adminAudit('bulk_delete', 'gallery_item', null, ['count' => $n]);
                flash('success', $n . ' image(s) removed from the gallery.');
            } elseif ($bulk === 'move') {
                $target = (string)($_POST['target'] ?? '');
                if ($target === '') throw new RuntimeException('Choose where to move the selected images.');
                $newAlbum = null;
                if ($target === 'new') {
                    $newAlbum = gmCreateAlbum(clean('new_album_title', 255), clean('new_album_category', 80), '', (int)$admin['id']);
                } elseif ((int)$target > 0) {
                    $newAlbum = (int)$target;
                    if (!gmAlbumExists($newAlbum)) throw new RuntimeException('Choose a valid album.');
                }
                $n = gmMoveItems($ids, $newAlbum);
                adminAudit('bulk_move', 'gallery_item', null, ['count' => $n, 'album' => $newAlbum]);
                flash('success', $n . ' image(s) ' . ($newAlbum ? 'moved to the album.' : 'set to unassigned.'));
                if ($target === 'new') redirect('gallery.php?view=album&id=' . $newAlbum);
            } else {
                throw new RuntimeException('Unsupported bulk action.');
            }
            redirect(gmReturnTo());
        }

        throw new RuntimeException('Unsupported gallery action.');
    } catch (Throwable $exception) {
        error_log('ATACJL gallery action failed: ' . $exception->getMessage());
        $error = $exception instanceof RuntimeException ? $exception->getMessage() : 'The gallery update could not be completed. Please try again.';
        if ($isAjax) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => $error], JSON_UNESCAPED_SLASHES);
            exit;
        }
    }
}

/* ------------------------------------------------------------------- data */
$view = (string)($_GET['view'] ?? 'all');
if (!in_array($view, ['all', 'albums', 'unassigned', 'upload', 'album'], true)) $view = 'all';
$pdo = db();

$albums = $pdo->query(
    'SELECT a.*, (SELECT COUNT(*) FROM gallery_items i WHERE i.album_id = a.id) AS item_count,
            COALESCE(f.image_path, (SELECT i2.image_path FROM gallery_items i2 WHERE i2.album_id = a.id ORDER BY i2.uploaded_at, i2.id LIMIT 1)) AS cover_url
     FROM gallery_albums a LEFT JOIN gallery_items f ON f.id = a.featured_item_id AND f.album_id = a.id
     ORDER BY a.id DESC'
)->fetchAll();
$albumsById = [];
foreach ($albums as $a) $albumsById[(int)$a['id']] = $a;

$totalImages = (int)$pdo->query('SELECT COUNT(*) FROM gallery_items')->fetchColumn();
$unassignedCount = (int)$pdo->query('SELECT COUNT(*) FROM gallery_items WHERE album_id IS NULL')->fetchColumn();
$stats = ['Albums' => count($albums), 'Images' => $totalImages, 'Unassigned' => $unassignedCount, 'Assigned' => $totalImages - $unassignedCount];

$likes = [];
try { $likes = $pdo->query("SELECT content_id, COUNT(*) FROM likes WHERE content_type = 'gallery' GROUP BY content_id")->fetchAll(PDO::FETCH_KEY_PAIR); }
catch (Throwable $e) { error_log('ATACJL gallery likes failed: ' . $e->getMessage()); }

$albumId = max(0, (int)($_GET['id'] ?? 0));
$currentAlbum = null;
if ($view === 'album') {
    $currentAlbum = $albumsById[$albumId] ?? null;
    if (!$currentAlbum) { flash('error', 'That album does not exist.'); redirect('gallery.php?view=albums'); }
}
$filterAlbum = max(0, (int)($_GET['album'] ?? 0));
$page = max(1, (int)($_GET['page'] ?? 1));
$items = [];
$pageCount = 1;
if (in_array($view, ['all', 'unassigned', 'album'], true)) {
    $where = '1=1'; $params = [];
    if ($view === 'unassigned') $where = 'album_id IS NULL';
    elseif ($view === 'album') { $where = 'album_id = ?'; $params[] = $albumId; }
    elseif ($filterAlbum > 0) { $where = 'album_id = ?'; $params[] = $filterAlbum; }
    $count = $pdo->prepare("SELECT COUNT(*) FROM gallery_items WHERE $where");
    $count->execute($params);
    $matching = (int)$count->fetchColumn();
    $paged = $view !== 'album';
    $pageCount = $paged ? max(1, (int)ceil($matching / GM_PAGE_SIZE)) : 1;
    $page = min($page, $pageCount);
    $limit = $paged ? ' LIMIT ' . GM_PAGE_SIZE . ' OFFSET ' . (($page - 1) * GM_PAGE_SIZE) : '';
    $stmt = $pdo->prepare("SELECT * FROM gallery_items WHERE $where ORDER BY uploaded_at DESC, id DESC$limit");
    $stmt->execute($params);
    $items = $stmt->fetchAll();
}

$returnQuery = 'view=' . $view . ($view === 'album' ? '&id=' . $albumId : '') . ($page > 1 ? '&page=' . $page : '');
$viewUrl = static fn(string $v, array $extra = []): string => 'gallery.php?' . http_build_query(array_merge(['view' => $v], $extra));

function gmAlbumOptions(array $albums, ?int $selected = null, bool $withUnassigned = true): string
{
    $html = $withUnassigned ? '<option value="0"' . ($selected === 0 ? ' selected' : '') . '>No album (unassigned)</option>' : '';
    foreach ($albums as $a) {
        $html .= '<option value="' . (int)$a['id'] . '"' . ($selected === (int)$a['id'] ? ' selected' : '') . '>' . e((string)$a['title']) . '</option>';
    }
    return $html;
}

/** Image grid with checkboxes (bound to #bulk-form), preview/edit/delete per image. */
function gmRenderGrid(array $items, array $albumsById, array $likes, string $returnQuery, bool $showCoverBadge = true): void
{
    if (!$items) { echo '<p class="gm-empty">No images here yet.</p>'; return; }
    echo '<div class="gm-grid">';
    foreach ($items as $it) {
        $id = (int)$it['id'];
        $alb = $albumsById[(int)($it['album_id'] ?? 0)] ?? null;
        $isCover = $showCoverBadge && $alb && (int)($alb['featured_item_id'] ?? 0) === $id;
        $caption = localGalleryCaption($it, 'en');
        $file = gmFilename((string)$it['image_path']);
        $likeCount = (int)($likes[$id] ?? 0);
        $date = (string)$it['uploaded_at'];
        ?>
        <article class="gm-card" data-gm-card data-id="<?=$id?>" data-src="<?=e((string)$it['image_path'])?>" data-caption="<?=e($caption)?>" data-category="<?=e((string)$it['category'])?>" data-album="<?=(int)($it['album_id'] ?? 0)?>" data-album-name="<?=e($alb ? (string)$alb['title'] : 'Unassigned')?>" data-file="<?=e($file)?>" data-date="<?=e($date)?>" data-likes="<?=$likeCount?>">
          <label class="gm-check"><input type="checkbox" name="ids[]" value="<?=$id?>" form="bulk-form" data-bulk-item aria-label="Select image <?=e($file)?>"></label>
          <button type="button" class="gm-thumb" data-gm-preview aria-label="Preview <?=e($file)?>"><img src="<?=e(thumbUrl($it))?>" alt="<?=e($caption)?>" loading="lazy" decoding="async" width="400" height="300"></button>
          <?php if ($isCover): ?><span class="gm-badge">★ Cover</span><?php endif; ?>
          <div class="gm-body">
            <p class="gm-caption"><?=$caption !== '' ? e($caption) : '<em>No caption</em>'?></p>
            <p class="gm-meta" title="<?=e($file)?>"><?=e($file)?></p>
            <p class="gm-meta"><?=e($alb ? (string)$alb['title'] : 'Unassigned')?> · <?=e(substr($date, 0, 10))?> · ♥ <?=$likeCount?></p>
            <div class="gm-actions">
              <button type="button" data-gm-preview class="gm-btn">Preview</button>
              <button type="button" data-gm-edit class="gm-btn">Edit</button>
              <form method="post" class="gm-inline"><?=csrfField()?><input type="hidden" name="action" value="delete_image"><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="return" value="<?=e($returnQuery)?>"><button data-confirm="Remove this image from the gallery? Its likes and comments are removed too. The file on ImgBB is not deleted." class="gm-btn danger">Delete</button></form>
            </div>
          </div>
        </article>
        <?php
    }
    echo '</div>';
}

function gmRenderBulkBar(array $albums, string $returnQuery, bool $showUnassignOption = true): void
{
    ?>
    <form method="post" id="bulk-form" data-gm-bulk class="gm-bulk">
      <?=csrfField()?><input type="hidden" name="action" value="bulk"><input type="hidden" name="return" value="<?=e($returnQuery)?>">
      <label class="gm-selectall"><input type="checkbox" data-bulk-all> Select all on this page</label>
      <strong data-bulk-count aria-live="polite" class="gm-count">0 selected</strong>
      <select name="target" aria-label="Move selected images to" data-bulk-target>
        <option value="">Move selected to…</option>
        <?php if ($showUnassignOption): ?><option value="0">No album (unassigned)</option><?php endif; ?>
        <?=gmAlbumOptions($albums, null, false)?>
        <option value="new">＋ Create a new album…</option>
      </select>
      <span data-bulk-new hidden class="gm-newalbum">
        <input name="new_album_title" placeholder="New album title" maxlength="255" aria-label="New album title">
        <input name="new_album_category" placeholder="Category" value="General" maxlength="80" aria-label="New album category">
      </span>
      <button type="submit" name="bulk_action" value="move" data-bulk-needs class="gm-btn primary">Move</button>
      <button type="submit" name="bulk_action" value="delete" data-bulk-needs class="gm-btn danger">Delete selected</button>
    </form>
    <?php
}

function gmPager(int $page, int $pageCount, string $view, int $filterAlbum): void
{
    if ($pageCount < 2) return;
    echo '<nav aria-label="Pages" class="gm-pager">';
    for ($p = 1; $p <= $pageCount; $p++) {
        $q = ['view' => $view, 'page' => $p] + ($filterAlbum > 0 && $view === 'all' ? ['album' => $filterAlbum] : []);
        echo '<a class="gm-btn' . ($p === $page ? ' primary' : '') . '" href="gallery.php?' . e(http_build_query($q)) . '">' . $p . '</a>';
    }
    echo '</nav>';
}

$pageTitle = 'Gallery management';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section gm-wrap"><div class="container">
 <div class="section-head"><div><p class="eyebrow">CONTENT MANAGEMENT</p><h1 class="section-title">Gallery management</h1><p class="copy">Manage albums, photographs and unassigned images. Likes stay attached to each photo when you move or edit it.</p></div></div>
 <?php if ($error): ?><div role="alert" aria-live="assertive" class="inline-flash error"><?=e($error)?></div><?php endif; ?>

 <div aria-label="Gallery summary" class="gm-stats"><?php foreach ($stats as $label => $n): ?><div class="gm-stat"><strong><?=number_format($n)?></strong><span><?=e($label)?></span></div><?php endforeach; ?></div>

 <nav aria-label="Gallery sections" class="gm-tabs">
  <a class="gm-tab<?=$view === 'all' ? ' is-on' : ''?>" href="<?=e($viewUrl('all'))?>">All images (<?=$totalImages?>)</a>
  <a class="gm-tab<?=in_array($view, ['albums', 'album'], true) ? ' is-on' : ''?>" href="<?=e($viewUrl('albums'))?>">Albums (<?=count($albums)?>)</a>
  <a class="gm-tab<?=$view === 'unassigned' ? ' is-on' : ''?>" href="<?=e($viewUrl('unassigned'))?>">Unassigned (<?=$unassignedCount?>)</a>
  <a class="gm-tab<?=$view === 'upload' ? ' is-on' : ''?>" href="<?=e($viewUrl('upload'))?>">Upload images</a>
 </nav>

<?php if ($view === 'all'): ?>
  <form method="get" class="gm-actions atacjl-style-26" ><input type="hidden" name="view" value="all"><label for="gm-filter" class="atacjl-style-27" >Show:</label>
   <select id="gm-filter" name="album"  data-gm-autosubmit class="atacjl-style-28"><option value="0">All albums</option><?=gmAlbumOptions($albums, $filterAlbum, false)?></select><noscript><button class="gm-btn">Filter</button></noscript></form>
  <?php gmRenderBulkBar($albums, $returnQuery); gmRenderGrid($items, $albumsById, $likes, $returnQuery); gmPager($page, $pageCount, 'all', $filterAlbum); ?>

<?php elseif ($view === 'unassigned'): ?>
  <p class="copy atacjl-style-29" >Images without an album. Select some, then move them into an existing album or create a new one for them. Unassigned images still appear in the public gallery under “More from ATACJL”.</p>
  <?php gmRenderBulkBar($albums, $returnQuery, false); gmRenderGrid($items, $albumsById, $likes, $returnQuery); gmPager($page, $pageCount, 'unassigned', 0); ?>

<?php elseif ($view === 'albums'): ?>
  <div class="gm-two">
   <div class="gm-panel"><h2>Create album</h2>
    <form method="post" data-disable-on-submit><?=csrfField()?><input type="hidden" name="action" value="album"><input type="hidden" name="id" value="0">
     <div class="field"><label for="new-title">Album title</label><input id="new-title" name="title" maxlength="255" required></div>
     <div class="field"><label for="new-desc">Description</label><textarea id="new-desc" name="description" rows="3" maxlength="3000"></textarea></div>
     <div class="field"><label for="new-cat">Category</label><input id="new-cat" name="category" value="General" maxlength="80"></div>
     <button type="submit" class="btn primary">Create album</button></form></div>
   <div class="gm-panel"><h2>How it works</h2><p class="copy">Open an album to edit it, choose its cover photo visually, and manage its images. Deleting an album lets you keep its photos as unassigned images, or permanently delete them too.</p></div>
  </div>
  <?php if (!$albums): ?><p class="gm-empty">No albums yet. Create your first album above.</p><?php endif; ?>
  <div class="gm-albums">
  <?php foreach ($albums as $a): ?>
   <article class="gm-album">
    <div class="gm-album-cover"><?php if (!empty($a['cover_url'])): ?><img src="<?=e((string)$a['cover_url'])?>" alt="" loading="lazy" decoding="async" width="400" height="250"><?php else: ?>No photos yet<?php endif; ?></div>
    <div class="gm-body"><span class="tag"><?=e((string)$a['category'])?></span><h3><?=e((string)$a['title'])?></h3>
     <p class="gm-meta"><?=(int)$a['item_count']?> photo(s) · created <?=e(substr((string)$a['created_at'], 0, 10))?></p>
     <div class="gm-actions"><a class="gm-btn primary" href="<?=e($viewUrl('album', ['id' => (int)$a['id']]))?>">Open / edit</a>
      <button type="button" class="gm-btn danger" data-gm-delete-album data-id="<?=(int)$a['id']?>" data-title="<?=e((string)$a['title'])?>" data-count="<?=(int)$a['item_count']?>">Delete</button></div></div>
   </article>
  <?php endforeach; ?>
  </div>

<?php elseif ($view === 'album' && $currentAlbum): ?>
  <p><a class="gm-btn" href="<?=e($viewUrl('albums'))?>">← All albums</a></p>
  <div class="gm-two">
   <div class="gm-panel"><h2>Edit album</h2>
    <form method="post" data-disable-on-submit><?=csrfField()?><input type="hidden" name="action" value="album"><input type="hidden" name="id" value="<?=$albumId?>">
     <div class="field"><label for="al-title">Album title</label><input id="al-title" name="title" value="<?=e((string)$currentAlbum['title'])?>" maxlength="255" required></div>
     <div class="field"><label for="al-desc">Description</label><textarea id="al-desc" name="description" rows="3" maxlength="3000"><?=e((string)($currentAlbum['description'] ?? ''))?></textarea></div>
     <div class="field"><label for="al-cat">Category</label><input id="al-cat" name="category" value="<?=e((string)$currentAlbum['category'])?>" maxlength="80"></div>
     <div class="gm-actions"><button type="submit" class="btn primary">Save album</button>
      <button type="button" class="gm-btn danger" data-gm-delete-album data-id="<?=$albumId?>" data-title="<?=e((string)$currentAlbum['title'])?>" data-count="<?=(int)$currentAlbum['item_count']?>">Delete album…</button></div></form></div>
   <div class="gm-panel"><h2>Cover image</h2>
    <?php if (!$items): ?><p class="copy">This album has no photos yet. Upload images to it, or move images in from All images / Unassigned.</p>
    <?php else: ?>
    <p class="copy">Click the photograph you want as the album cover, then save.</p>
    <form method="post"><?=csrfField()?><input type="hidden" name="action" value="featured"><input type="hidden" name="album_id" value="<?=$albumId?>">
     <div class="gm-cover-grid">
      <?php $cur = (int)($currentAlbum['featured_item_id'] ?? 0); foreach ($items as $it): $fn = gmFilename((string)$it['image_path']); $cap = localGalleryCaption($it, 'en'); ?>
       <label class="gm-cover"><input type="radio" name="item_id" value="<?=(int)$it['id']?>"<?=$cur === (int)$it['id'] ? ' checked' : ''?>><img src="<?=e(thumbUrl($it))?>" alt="<?=e($cap !== '' ? $cap : $fn)?>" loading="lazy" decoding="async" width="300" height="225"><span aria-hidden="true" class="gm-tick">✓</span><small><?=e($cap !== '' ? $cap : $fn)?></small></label>
      <?php endforeach; ?>
     </div>
     <div class="gm-actions"><button type="submit" class="btn primary">Save cover image</button><button type="submit" name="item_id" value="0" class="gm-btn">Use automatic cover</button></div></form>
    <?php endif; ?></div>
  </div>
  <h2>Photos in this album (<?=count($items)?>)</h2>
  <?php if ($items) gmRenderBulkBar($albums, $returnQuery); gmRenderGrid($items, $albumsById, $likes, $returnQuery); ?>
  <p class="atacjl-style-30" ><a class="gm-btn primary" href="<?=e($viewUrl('upload', ['album' => $albumId]))?>">Upload images to this album</a></p>

<?php elseif ($view === 'upload'): ?>
  <div class="gm-panel atacjl-style-31" ><h2>Upload images</h2>
   <form method="post" enctype="multipart/form-data" action="gallery.php" data-gallery-upload-form>
    <?=csrfField()?><input type="hidden" name="action" value="image">
    <div class="field"><label for="photo-album">Album</label><select id="photo-album" name="album_id"><?=gmAlbumOptions($albums, $filterAlbum)?></select></div>
    <div class="field"><label for="photo-image">Images</label><input id="photo-image" type="file" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple required><p class="help">Select up to 20 images at once (JPG, PNG, GIF or WebP, max 8 MB each). Images without an album go to Unassigned.</p></div>
    <div class="field"><label for="photo-caption">Caption (optional, applied to every image — edit individually afterwards)</label><input id="photo-caption" name="caption" maxlength="255"></div>
    <div class="field"><label for="photo-category">Category</label><input id="photo-category" name="category" value="General" maxlength="80"></div>
    <button type="submit" data-gallery-upload-submit class="btn primary">Upload selected images</button>
    <div data-gallery-upload-progress hidden aria-live="polite" class="atacjl-style-32" >
     <div class="atacjl-style-33" ><strong data-gallery-upload-status>Preparing images…</strong><strong data-gallery-upload-percent>0%</strong></div>
     <div role="progressbar" aria-label="Image upload progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-gallery-upload-bar class="atacjl-style-34" ><span data-gallery-upload-fill class="atacjl-style-35 gallery-progress-fill progress-0" ></span></div>
     <p data-gallery-upload-detail class="help">Preparing selected files.</p>
     <ul data-gallery-upload-files class="gm-files"></ul>
    </div>
    <p class="help">Images are stored using your existing ImgBB configuration. Existing image URLs are never changed.</p>
   </form></div>
<?php endif; ?>
</div></section>

<!-- Preview dialog -->
<dialog data-gm-preview-dialog aria-label="Image preview" class="gm-dialog"><div class="gm-dialog-in">
 <div class="gm-dialog-top"><h2 data-pv-title>Preview</h2><button type="button" data-gm-close class="gm-btn">Close ✕</button></div>
 <img data-pv-img alt="" src="" width="1200" height="900" class="gm-big">
 <dl class="atacjl-style-36" ><dt><strong>Caption</strong></dt><dd data-pv-caption class="atacjl-style-37" ></dd><dt><strong>File</strong></dt><dd data-pv-file class="atacjl-style-38" ></dd><dt><strong>Album</strong></dt><dd data-pv-album class="atacjl-style-39" ></dd><dt><strong>Category</strong></dt><dd data-pv-category class="atacjl-style-40" ></dd><dt><strong>Uploaded</strong></dt><dd data-pv-date class="atacjl-style-41" ></dd><dt><strong>Likes</strong></dt><dd data-pv-likes class="atacjl-style-42" ></dd></dl>
 <div class="gm-actions"><button type="button" data-pv-edit class="gm-btn primary">Edit this image</button><a data-pv-open target="_blank" rel="noopener" href="#" class="gm-btn">Open original ↗</a></div>
</div></dialog>

<!-- Edit dialog -->
<dialog data-gm-edit-dialog aria-label="Edit image" class="gm-dialog"><div class="gm-dialog-in">
 <div class="gm-dialog-top"><h2>Edit image</h2><button type="button" data-gm-close class="gm-btn">Close ✕</button></div>
 <form method="post" enctype="multipart/form-data" data-disable-on-submit><?=csrfField()?>
  <input type="hidden" name="action" value="update_image"><input type="hidden" name="id" value="0" data-ed-id><input type="hidden" name="return" value="<?=e($returnQuery)?>">
  <div class="field"><label for="ed-caption">Caption (English)</label><input id="ed-caption" name="caption" maxlength="255" data-ed-caption></div>
  <div class="field"><label for="ed-category">Category</label><input id="ed-category" name="category" maxlength="80" data-ed-category></div>
  <div class="field"><label for="ed-album">Album</label><select id="ed-album" name="album_id" data-ed-album><?=gmAlbumOptions($albums, null)?></select></div>
  <div class="field"><label for="ed-replace">Replace the image file (optional)</label><input id="ed-replace" type="file" name="replace_image" accept="image/jpeg,image/png,image/gif,image/webp"><p class="help">The image keeps its ID, so its likes and comments stay attached.</p></div>
  <button type="submit" class="btn primary">Save changes</button>
 </form>
</div></dialog>

<!-- Delete album dialog -->
<dialog data-gm-album-dialog aria-label="Delete album" class="gm-dialog"><div class="gm-dialog-in">
 <div class="gm-dialog-top"><h2>Delete album “<span data-da-title></span>”</h2><button type="button" data-gm-close class="gm-btn">Close ✕</button></div>
 <form method="post"><?=csrfField()?><input type="hidden" name="action" value="delete_album"><input type="hidden" name="id" value="0" data-da-id>
  <p>This album contains <strong data-da-count>0</strong> image(s). Choose what happens to them:</p>
  <label class="gm-choice"><input type="radio" name="mode" value="keep" checked data-da-mode> Delete the album, keep its photographs<small>The photos become unassigned images. Likes and URLs are kept. (Recommended)</small></label>
  <label class="gm-choice"><input type="radio" name="mode" value="purge" data-da-mode> Delete the album and all its image records<small>Removes the images from ATACJL, together with their likes and comments.</small></label>
  <div data-da-warn hidden class="gm-warn">⚠ Permanent deletion. This cannot be undone. The files on ImgBB are not deleted, but ATACJL will no longer list them.<label class="atacjl-style-43" ><input type="checkbox" name="confirm_purge" value="1" class="atacjl-style-44" > I understand and want to permanently delete these images.</label></div>
  <div class="gm-actions"><button type="submit" class="gm-btn danger">Delete album</button><button type="button" data-gm-close class="gm-btn">Cancel</button></div>
 </form>
</div></dialog>

<script nonce="<?=e(CSP_NONCE)?>">
(()=>{
 const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>Array.from(r.querySelectorAll(s));
 const open=d=>{if(d&&d.showModal&&!d.open)d.showModal();};
 $$('dialog.gm-dialog').forEach(d=>{
  d.addEventListener('click',e=>{if(e.target===d)d.close();});
  $$('[data-gm-close]',d).forEach(b=>b.addEventListener('click',()=>d.close()));
 });
 const pv=$('[data-gm-preview-dialog]'),ed=$('[data-gm-edit-dialog]'),da=$('[data-gm-album-dialog]');
 const openEdit=card=>{
  const d=card.dataset;
  $('[data-ed-id]',ed).value=d.id;$('[data-ed-caption]',ed).value=d.caption;$('[data-ed-category]',ed).value=d.category;
  const sel=$('[data-ed-album]',ed);sel.value=d.album;if(sel.value!==d.album)sel.value='0';
  open(ed);
 };
 $$('[data-gm-card]').forEach(card=>{
  const d=card.dataset;
  $$('[data-gm-preview]',card).forEach(b=>b.addEventListener('click',()=>{
   $('[data-pv-img]',pv).src=d.src;$('[data-pv-img]',pv).alt=d.caption||d.file;
   $('[data-pv-title]',pv).textContent=d.caption||d.file;$('[data-pv-caption]',pv).textContent=d.caption||'—';
   $('[data-pv-file]',pv).textContent=d.file;$('[data-pv-album]',pv).textContent=d.albumName;
   $('[data-pv-category]',pv).textContent=d.category;$('[data-pv-date]',pv).textContent=d.date;$('[data-pv-likes]',pv).textContent='♥ '+d.likes;
   $('[data-pv-open]',pv).href=d.src;
   $('[data-pv-edit]',pv).onclick=()=>{pv.close();openEdit(card);};
   open(pv);
  }));
  $('[data-gm-edit]',card).addEventListener('click',()=>openEdit(card));
 });
 $$('[data-gm-delete-album]').forEach(b=>b.addEventListener('click',()=>{
  $('[data-da-id]',da).value=b.dataset.id;$('[data-da-title]',da).textContent=b.dataset.title;$('[data-da-count]',da).textContent=b.dataset.count;
  $('[data-da-mode][value="keep"]',da).checked=true;$('[data-da-warn]',da).hidden=true;open(da);
 }));
 $$('[data-da-mode]',da||document).forEach(r=>r.addEventListener('change',()=>{$('[data-da-warn]',da).hidden=$('[data-da-mode]:checked',da).value!=='purge';}));
 $$('[data-gm-autosubmit]').forEach(s=>s.addEventListener('change',()=>s.form.submit()));

 /* bulk selection */
 const bulk=$('[data-gm-bulk]');
 if(bulk){
  const boxes=$$('[data-bulk-item]'),all=$('[data-bulk-all]',bulk),count=$('[data-bulk-count]',bulk),target=$('[data-bulk-target]',bulk),newBox=$('[data-bulk-new]',bulk);
  const refresh=()=>{
   const n=boxes.filter(b=>b.checked).length;count.textContent=n+' selected';
   $$('[data-bulk-needs]',bulk).forEach(b=>b.disabled=n===0);
   boxes.forEach(b=>b.closest('[data-gm-card]')?.classList.toggle('is-selected',b.checked));
   if(all)all.checked=n>0&&n===boxes.length;
  };
  boxes.forEach(b=>b.addEventListener('change',refresh));
  all&&all.addEventListener('change',()=>{boxes.forEach(b=>b.checked=all.checked);refresh();});
  target.addEventListener('change',()=>{newBox.hidden=target.value!=='new';});
  bulk.addEventListener('submit',e=>{
   const act=e.submitter&&e.submitter.value,n=boxes.filter(b=>b.checked).length;
   if(act==='delete'&&!window.confirm('Remove '+n+' selected image(s) from the gallery? Their likes and comments are removed too. This cannot be undone.'))e.preventDefault();
   if(act==='move'&&!target.value){e.preventDefault();window.alert('Choose where to move the selected images.');}
   if(act==='move'&&target.value==='new'&&!$('[name="new_album_title"]',bulk).value.trim()){e.preventDefault();window.alert('Enter a title for the new album.');}
  });
  refresh();
 }

 /* uploads: one request per image, with real progress */
 const form=$('[data-gallery-upload-form]');
 if(!form)return;
 // The form has a hidden field named "action", so form.action is that <input>. Use the attribute.
 const uploadUrl=form.getAttribute('action')||window.location.href;
 const input=$('input[type="file"]',form),submit=$('[data-gallery-upload-submit]',form),panel=$('[data-gallery-upload-progress]',form);
 const status=$('[data-gallery-upload-status]',panel),percent=$('[data-gallery-upload-percent]',panel),fill=$('[data-gallery-upload-fill]',panel),bar=$('[data-gallery-upload-bar]',panel),detail=$('[data-gallery-upload-detail]',panel),list=$('[data-gallery-upload-files]',panel);
 const setProgress=(v,label,note)=>{const s=Math.max(0,Math.min(100,Math.round(v)));percent.textContent=s+'%';for(let n=0;n<=100;n+=5)fill.classList.remove('progress-'+n);fill.classList.add('progress-'+Math.round(s/5)*5);bar.setAttribute('aria-valuenow',String(s));if(label)status.textContent=label;if(note)detail.textContent=note;};
 const albumTarget=()=>{const v=form.elements['album_id'].value;return v&&v!=='0'?'?view=album&id='+encodeURIComponent(v):'?view=unassigned';};
 // Each file owns an equal slice of the bar: 0-60% = sending to server, 60-100% = server storing it on ImgBB.
 const send=(file,index,total,li)=>new Promise((resolve,reject)=>{
  const data=new FormData();
  for(const el of form.elements){
   if(!el.name||el.disabled||el.type==='file'||((el.type==='checkbox'||el.type==='radio')&&!el.checked))continue;
   data.append(el.name,el.value);
  }
  data.append('images[]',file,file.name);
  const xhr=new XMLHttpRequest();
  const slice=1/total;
  xhr.open('POST',uploadUrl,true);
  xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');xhr.setRequestHeader('Accept','application/json');
  xhr.upload.addEventListener('progress',ev=>{
   if(!ev.lengthComputable)return;
   const f=ev.total?ev.loaded/ev.total:0;
   setProgress((index+f*0.6)*slice*100,'Uploading image '+(index+1)+' of '+total+'…','Sending '+file.name+' ('+Math.round(ev.loaded/1024)+' / '+Math.round(ev.total/1024)+' KB).');
  });
  xhr.upload.addEventListener('load',()=>{setProgress((index+0.6)*slice*100,'Storing image '+(index+1)+' of '+total+'…','The server is saving '+file.name+' to image storage.');li.lastChild.textContent='storing…';});
  xhr.addEventListener('load',()=>{
   let r=null;try{r=JSON.parse(xhr.responseText||'{}');}catch(_e){}
   if(xhr.status>=200&&xhr.status<300&&r&&r.success){resolve(r);return;}
   reject(new Error((r&&r.error)||('The server returned HTTP '+xhr.status+' while uploading '+file.name+'.')));
  });
  xhr.addEventListener('error',()=>reject(new Error('Network error while uploading '+file.name+'.')));
  xhr.addEventListener('abort',()=>reject(new Error('Upload cancelled while sending '+file.name+'.')));
  xhr.send(data);
 });
 form.addEventListener('submit',async ev=>{
  if(!input.files||!input.files.length)return;
  ev.preventDefault();
  const files=Array.from(input.files);
  if(files.length>20){window.alert('You can upload up to 20 images at a time.');return;}
  if(files.some(f=>f.size>8*1024*1024)){window.alert('Each image must be smaller than 8 MB. Remove the oversized image and try again.');return;}
  panel.hidden=false;submit.disabled=true;input.disabled=true;list.textContent='';
  const rows=files.map(f=>{const li=document.createElement('li');const a=document.createElement('span');a.textContent=f.name;const b=document.createElement('span');b.textContent='waiting';li.append(a,b);list.appendChild(li);return li;});
  let done=0;
  setProgress(0,'Preparing '+files.length+' image(s)…','Each image is uploaded separately to avoid shared-hosting size limits.');
  try{
   for(let i=0;i<files.length;i++){
    rows[i].lastChild.textContent='uploading…';
    await send(files[i],i,files.length,rows[i]);
    done++;rows[i].lastChild.textContent='✓ saved';rows[i].lastChild.className='ok';
    setProgress((done/files.length)*100,done===files.length?'Finalizing gallery…':'Uploaded '+done+' of '+files.length,files[i].name+' was saved.');
   }
   setProgress(100,'Upload complete',done+' image(s) saved. Opening the gallery…');
   window.location.assign(uploadUrl.split('#')[0].split('?')[0]+albumTarget());
  }catch(err){
   rows[done].lastChild.textContent='✕ failed';rows[done].lastChild.className='bad';
   try{const rest=new DataTransfer();files.slice(done).forEach(f=>rest.items.add(f));input.files=rest.files;}catch(_e){}
   submit.disabled=false;input.disabled=false;
   setProgress((done/files.length)*100,'Upload stopped after '+done+' of '+files.length+' image(s)',err.message+' Images already uploaded were kept. The file picker now holds only the ones not uploaded — fix the problem and press Upload again.');
  }
 });
})();
</script>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
