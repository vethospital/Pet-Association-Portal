<?php
require_once __DIR__ . '/layout.php';

$action = $_GET['action'] ?? 'list';
$id = max(0, (int)($_GET['id'] ?? 0));
$extraHead = $action === 'edit' ? '<link rel="stylesheet" href="' . e(url('/assets/vendor/wangeditor/style.css')) . '">' : '';
admin_header('公文与信息管理', 'articles', $extraHead);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
    if (verify_csrf()) {
        q('DELETE FROM articles WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        redirect_with_msg(url('/backend/articles.php'), '信息已删除。');
    }
    redirect_with_msg(url('/backend/articles.php'), '会话已过期，请重试。', 'error');
}

if ($action === 'edit') {
    $article = $id ? fetch_one('SELECT * FROM articles WHERE id = ?', [$id]) : null;
    $cats = fetch_all('SELECT * FROM categories WHERE status = 1 ORDER BY sort_order ASC, id ASC');
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'save') {
        if (!verify_csrf()) {
            $error = '会话已过期，请刷新后重新提交。';
        } else {
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            if ($title === '' || $content === '') {
                $error = '标题与正文不能为空。';
            } else {
                if (strpos($content, '<') === false) {
                    $lines = preg_split('/\r?\n/', $content);
                    $content = implode('', array_map(function ($line) {
                        $line = trim($line);
                        return $line === '' ? '' : '<p>' . e($line) . '</p>';
                    }, $lines));
                }
                $content = sanitize_article_html($content);
                if (trim(strip_tags($content)) === '' && strpos($content, '<img') === false) {
                    $error = '正文内容不能为空。';
                }
            }
            if ($error === '') {
                $data = [
                    'category_id' => (int)($_POST['category_id'] ?? 0),
                    'title' => $title,
                    'subtitle' => trim($_POST['subtitle'] ?? ''),
                    'summary' => trim($_POST['summary'] ?? ''),
                    'keywords' => seo_clean_keywords($_POST['keywords'] ?? ''),
                    'content' => $content,
                    'source' => trim($_POST['source'] ?? '协会秘书处'),
                    'author' => trim($_POST['author'] ?? ''),
                    'is_top' => isset($_POST['is_top']) ? 1 : 0,
                    'status' => (int)($_POST['status'] ?? 1),
                    'published_at' => trim($_POST['published_at'] ?? '') ?: date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($article) {
                    update_row('articles', $data, 'id = ?', [$id]);
                    $savedId = $id;
                    $msg = '信息已更新。';
                } else {
                    $data['created_at'] = date('Y-m-d H:i:s');
                    $savedId = insert_row('articles', $data);
                    $msg = '信息已发布。';
                }
                // 已发布内容保存后推送到百度（后台「百度推送」开启并配置 Token 时生效）
                if ((int)$data['status'] === 1) {
                    $pushRes = baidu_push_page('/article.php?id=' . $savedId);
                    if ($pushRes && !empty($pushRes['ok'])) $msg .= ' ' . $pushRes['message'] . '。';
                }
                redirect_with_msg(url('/backend/articles.php'), $msg);
            }
        }
    }
    $v = $article ?: ['category_id' => 7, 'title' => '', 'subtitle' => '', 'summary' => '', 'keywords' => '', 'content' => '', 'source' => '协会秘书处', 'author' => '', 'is_top' => 0, 'status' => 1, 'published_at' => date('Y-m-d H:i:s')];
    ?>
    <div class="admin-card">
      <div class="admin-card-head"><h2><?php echo $article ? '编辑信息' : '发布新信息'; ?></h2><a class="card-more" href="<?php echo e(url('/backend/articles.php')); ?>">← 返回列表</a></div>
      <div class="admin-card-body">
        <?php if ($error): ?><?php echo admin_toast_html($error, 'error'); ?><?php endif; ?>
        <form method="post" action="">
          <input type="hidden" name="do" value="save">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="form-grid">
            <div class="form-group full"><label>标题 <span class="req">*</span></label><input class="form-control" name="title" required value="<?php echo e($v['title']); ?>"></div>
            <div class="form-group"><label>副标题 / 文号</label><input class="form-control" name="subtitle" value="<?php echo e($v['subtitle']); ?>"></div>
            <div class="form-group"><label>所属栏目 <span class="req">*</span></label>
              <select class="form-control" name="category_id">
                <?php foreach ($cats as $c): ?>
                  <option value="<?php echo (int)$c['id']; ?>" <?php echo (int)$v['category_id'] === (int)$c['id'] ? 'selected' : ''; ?>><?php echo e(($c['parent_id'] ? '└ ' : '') . $c['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label>信息来源</label><input class="form-control" name="source" value="<?php echo e($v['source']); ?>"></div>
            <div class="form-group"><label>拟稿人</label><input class="form-control" name="author" value="<?php echo e($v['author']); ?>"></div>
            <div class="form-group"><label>发布日期</label><input class="form-control" name="published_at" value="<?php echo e($v['published_at']); ?>" placeholder="YYYY-MM-DD HH:MM:SS"></div>
            <div class="form-group"><label>状态</label>
              <select class="form-control" name="status">
                <option value="1" <?php echo (int)$v['status'] === 1 ? 'selected' : ''; ?>>已发布</option>
                <option value="0" <?php echo (int)$v['status'] === 0 ? 'selected' : ''; ?>>草稿（前台不显示）</option>
              </select>
            </div>
            <div class="form-group"><label style="display:flex;align-items:center;gap:8px;font-weight:400"><input type="checkbox" name="is_top" value="1" <?php echo (int)$v['is_top'] ? 'checked' : ''; ?>> 置顶显示</label></div>
            <div class="form-group full"><label>摘要（用于列表页展示与页面 description）</label><textarea class="form-control" name="summary" style="min-height:70px"><?php echo e($v['summary']); ?></textarea></div>
            <div class="form-group full"><label>SEO 关键词（页面 keywords）</label><input class="form-control" name="keywords" value="<?php echo e($v['keywords'] ?? ''); ?>" placeholder="如：动物诊疗,自律公约,明码标价"><span class="form-hint">多个关键词用逗号分隔；留空时自动用「文章标题 + 栏目名 + 全站默认关键词」生成。</span></div>
            <div class="form-group full">
              <label>正文内容 <span class="req">*</span></label>
              <div class="rte-wrap" id="rteWrap" style="display:none">
                <div id="rteToolbar" class="rte-toolbar"></div>
                <div id="rteEditor" class="rte-editor"></div>
              </div>
              <textarea class="form-control" id="rteFallback" name="content" style="min-height:340px;font-family:Consolas,monospace;font-size:13px;line-height:1.7" required placeholder="请输入正文内容（每段一行自动分段）"><?php echo e($v['content']); ?></textarea>
              <span class="form-hint">支持字体加粗、标题、列表、对齐、引用、表格、链接与图片上传；从 Word 或网页复制内容可直接粘贴。</span>
            </div>
          </div>
          <div class="form-actions"><button class="btn btn-primary" type="submit">保存信息</button><a class="btn btn-outline" href="<?php echo e(url('/backend/articles.php')); ?>">取消</a></div>
        </form>
      </div>
    </div>
    <script src="<?php echo e(url('/assets/vendor/wangeditor/index.js')); ?>"></script>
    <script>
    (function () {
      var ta = document.getElementById('rteFallback');
      var wrap = document.getElementById('rteWrap');
      var form = ta.form;
      if (!window.wangEditor || !window.wangEditor.createEditor) { return; }

      var editor = window.wangEditor.createEditor({
        selector: '#rteEditor',
        html: ta.value || '<p><br></p>',
        config: {
          placeholder: '请输入正文内容…',
          MENU_CONF: {
            uploadImage: {
              server: <?php echo json_encode(url('/backend/upload_image.php')); ?>,
              fieldName: 'file',
              maxFileSize: 5 * 1024 * 1024,
              allowedFileTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
              headers: { 'X-CSRF-Token': <?php echo json_encode(csrf_token()); ?> },
              customInsert: function (res, insertFn) {
                if (res && res.errno === 0 && res.data && res.data.url) {
                  insertFn(res.data.url, res.data.alt || '', res.data.href || '');
                } else {
                  alert((res && res.message) ? res.message : '图片上传失败，请重试。');
                }
              },
              onError: function (file, err) {
                alert('图片上传失败：' + ((err && err.message) ? err.message : '请检查图片格式和大小'));
              }
            }
          }
        },
        mode: 'default'
      });
      window.wangEditor.createToolbar({ editor: editor, selector: '#rteToolbar', mode: 'default' });

      ta.style.display = 'none';
      ta.required = false;
      wrap.style.display = '';
      form.addEventListener('submit', function (e) {
        var html = editor.getHtml();
        if (editor.getText().trim() === '' && html.indexOf('<img') === -1) {
          e.preventDefault();
          alert('正文内容不能为空。');
          return;
        }
        ta.value = html;
      });
    })();
    </script>
    <?php
    admin_footer();
    exit;
}

$kw = trim($_GET['kw'] ?? '');
$catId = (int)($_GET['cat_id'] ?? 0);
$statusFilter = isset($_GET['status']) ? (string)$_GET['status'] : '';
if (!in_array($statusFilter, ['', '1', '0'], true)) $statusFilter = '';
$where = ['1=1'];
$params = [];
if ($kw !== '') {
    $where[] = '(a.title LIKE ? OR a.summary LIKE ?)';
    $like = '%' . $kw . '%';
    $params[] = $like; $params[] = $like;
}
if ($catId > 0) {
    $where[] = 'a.category_id = ?';
    $params[] = $catId;
}
if ($statusFilter !== '') {
    $where[] = 'a.status = ?';
    $params[] = (int)$statusFilter;
}
$sqlWhere = implode(' AND ', $where);
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$total = (int)fetch_one("SELECT COUNT(*) AS n FROM articles a WHERE $sqlWhere", $params)['n'];
$offset = ($page - 1) * $perPage;
$rows = fetch_all(
    "SELECT a.*, c.name AS category_name FROM articles a LEFT JOIN categories c ON c.id = a.category_id
     WHERE $sqlWhere ORDER BY a.published_at DESC LIMIT $perPage OFFSET $offset",
    $params
);
$cats = fetch_all('SELECT * FROM categories WHERE status = 1 ORDER BY sort_order ASC');
$statusCounts = [0 => 0, 1 => 0];
foreach (fetch_all('SELECT status, COUNT(*) AS n FROM articles GROUP BY status') as $sc) {
    $statusCounts[(int)$sc['status']] = (int)$sc['n'];
}
$statusTotal = $statusCounts[0] + $statusCounts[1];
$statusUrl = function ($st) use ($kw, $catId) {
    $q = [];
    if ($kw !== '') $q['kw'] = $kw;
    if ($catId > 0) $q['cat_id'] = $catId;
    if ($st !== '') $q['status'] = $st;
    return url('/backend/articles.php') . ($q ? '?' . http_build_query($q) : '');
};
$pageQuery = [];
if ($kw !== '') $pageQuery['kw'] = $kw;
if ($catId > 0) $pageQuery['cat_id'] = $catId;
if ($statusFilter !== '') $pageQuery['status'] = $statusFilter;
$pageBase = url('/backend/articles.php') . ($pageQuery ? '?' . http_build_query($pageQuery) : '');
?>
<div class="admin-card">
  <div class="admin-card-head">
    <h2>公文与信息列表（共 <?php echo $total; ?> 条）</h2>
    <a class="btn btn-primary btn-sm" href="<?php echo e(url('/backend/articles.php?action=edit')); ?>">+ 发布新信息</a>
  </div>
  <div class="admin-card-body">
    <nav class="admin-tabs" style="margin-bottom:14px" aria-label="按发布状态筛选">
      <a class="admin-tab<?php echo $statusFilter === '' ? ' active' : ''; ?>" href="<?php echo e($statusUrl('')); ?>">全部（<?php echo $statusTotal; ?>）</a>
      <a class="admin-tab<?php echo $statusFilter === '1' ? ' active' : ''; ?>" href="<?php echo e($statusUrl('1')); ?>">已发布（<?php echo $statusCounts[1]; ?>）</a>
      <a class="admin-tab<?php echo $statusFilter === '0' ? ' active' : ''; ?>" href="<?php echo e($statusUrl('0')); ?>">草稿（<?php echo $statusCounts[0]; ?>）</a>
    </nav>
    <form class="admin-form-inline" style="margin-bottom:14px" method="get" action="">
      <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?php echo e($statusFilter); ?>"><?php endif; ?>
      <input class="form-control" style="width:220px" name="kw" value="<?php echo e($kw); ?>" placeholder="标题 / 摘要关键词">
      <select class="form-control" style="width:170px" name="cat_id">
        <option value="0">全部栏目</option>
        <?php foreach ($cats as $c): ?>
          <option value="<?php echo (int)$c['id']; ?>" <?php echo $catId === (int)$c['id'] ? 'selected' : ''; ?>><?php echo e(($c['parent_id'] ? '└ ' : '') . $c['name']); ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-blue btn-sm" type="submit">筛选</button>
    </form>
    <table class="data-table">
      <thead><tr><th style="width:60px">ID</th><th>标题</th><th>栏目</th><th>发布日期</th><th>浏览</th><th>状态</th><th style="width:150px">操作</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center;color:#999999">暂无数据</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id']; ?></td>
          <td><a href="<?php echo e(url('/article.php?id=' . $r['id'])); ?>" target="_blank"><?php echo e($r['title']); ?></a><?php if ($r['is_top']) echo ' <span class="status-pill status-2">置顶</span>'; ?></td>
          <td><?php echo e($r['category_name']); ?></td>
          <td><?php echo e(format_date($r['published_at'], true)); ?></td>
          <td><?php echo (int)$r['views']; ?></td>
          <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo (int)$r['status'] ? '已发布' : '草稿'; ?></span></td>
          <td>
            <a class="btn btn-outline btn-sm" href="<?php echo e(url('/backend/articles.php?action=edit&id=' . $r['id'])); ?>">编辑</a>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除此信息？');">
              <input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
              <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
              <button class="btn btn-outline btn-sm text-red" type="submit">删除</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php echo pagination($total, $page, $perPage, $pageBase); ?>
  </div>
</div>
<?php admin_footer(); ?>
