<?php
require_once __DIR__ . '/db.php';

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function setting($key, $default = '')
{
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        foreach (fetch_all('SELECT setting_key, setting_value FROM settings') as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    return isset($settings[$key]) ? $settings[$key] : $default;
}

function nav_categories()
{
    return fetch_all('SELECT * FROM categories WHERE parent_id = 0 AND is_nav = 1 AND status = 1 ORDER BY sort_order ASC');
}

function sub_categories($parentId)
{
    return fetch_all('SELECT * FROM categories WHERE parent_id = ? AND status = 1 ORDER BY sort_order ASC', [(int)$parentId]);
}

function category_by_slug($slug)
{
    return fetch_one('SELECT * FROM categories WHERE slug = ? AND status = 1', [$slug]);
}

function category_by_id($id)
{
    return fetch_one('SELECT * FROM categories WHERE id = ?', [(int)$id]);
}

function top_category($cat)
{
    if (!$cat) return null;
    if ((int)$cat['parent_id'] === 0) return $cat;
    return category_by_id($cat['parent_id']);
}

function category_articles($slug, $limit = 10, $offset = 0, $includeChildren = true)
{
    $cat = category_by_slug($slug);
    if (!$cat) return [];
    if ($includeChildren && (int)$cat['parent_id'] === 0) {
        $children = sub_categories($cat['id']);
        $ids = array_merge([$cat['id']], array_column($children, 'id'));
        $ph = implode(',', array_fill(0, count($ids), '?'));
        return fetch_all(
            "SELECT a.*, c.name AS category_name, c.slug AS category_slug FROM articles a
             LEFT JOIN categories c ON c.id = a.category_id
             WHERE a.category_id IN ($ph) AND a.status = 1
             ORDER BY a.is_top DESC, a.published_at DESC LIMIT $limit OFFSET $offset",
            $ids
        );
    }
    return fetch_all(
        "SELECT a.*, c.name AS category_name, c.slug AS category_slug FROM articles a
         LEFT JOIN categories c ON c.id = a.category_id
         WHERE a.category_id = ? AND a.status = 1
         ORDER BY a.is_top DESC, a.published_at DESC LIMIT $limit OFFSET $offset",
        [(int)$cat['id']]
    );
}

function count_category_articles($slug, $includeChildren = true)
{
    $cat = category_by_slug($slug);
    if (!$cat) return 0;
    if ($includeChildren && (int)$cat['parent_id'] === 0) {
        $ids = array_merge([$cat['id']], array_column(sub_categories($cat['id']), 'id'));
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $row = fetch_one("SELECT COUNT(*) AS n FROM articles WHERE category_id IN ($ph) AND status = 1", $ids);
    } else {
        $row = fetch_one('SELECT COUNT(*) AS n FROM articles WHERE category_id = ? AND status = 1', [(int)$cat['id']]);
    }
    return (int)$row['n'];
}

function latest_articles($limit = 8, $excludeCategoryIds = [])
{
    $where = 'a.status = 1';
    $params = [];
    if ($excludeCategoryIds) {
        $ph = implode(',', array_fill(0, count($excludeCategoryIds), '?'));
        $where .= " AND a.category_id NOT IN ($ph)";
        $params = array_values($excludeCategoryIds);
    }
    return fetch_all(
        "SELECT a.*, c.name AS category_name, c.slug AS category_slug FROM articles a
         LEFT JOIN categories c ON c.id = a.category_id
         WHERE $where ORDER BY a.published_at DESC LIMIT $limit",
        $params
    );
}

function format_date($datetime, $withTime = false)
{
    if (!$datetime) return '';
    return date($withTime ? 'Y-m-d H:i' : 'Y-m-d', strtotime($datetime));
}

function truncate_text($text, $len = 90)
{
    $plain = trim(strip_tags(html_entity_decode((string)$text, ENT_QUOTES, 'UTF-8')));
    $plain = preg_replace('/\s+/u', ' ', $plain);
    return mb_strlen($plain, 'UTF-8') > $len ? mb_substr($plain, 0, $len, 'UTF-8') . '……' : $plain;
}

function sanitize_article_html($html)
{
    $html = (string)$html;
    if (trim($html) === '') return '';
    $allowed = [
        'p' => ['style'], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'h2' => ['style'], 'h3' => ['style'], 'h4' => [], 'h5' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'pre' => [], 'code' => [], 'hr' => [],
        'a' => ['href', 'target', 'rel', 'title'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'style'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'div' => ['style'], 'span' => ['style'], 'figure' => [], 'figcaption' => [], 'sub' => [], 'sup' => [],
    ];
    if (!class_exists('DOMDocument')) {
        return strip_tags($html, '<' . implode('><', array_keys($allowed)) . '>');
    }
    $drop = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'link', 'meta', 'base', 'svg', 'math'];
    $styleProps = ['text-align', 'text-indent', 'color', 'background-color', 'line-height', 'font-weight', 'font-style', 'text-decoration', 'margin-left', 'padding-left', 'width', 'max-width', 'height'];
    $prev = libxml_use_internal_errors(true);
    $doc = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="__rte_root">' . $html . '</div></body></html>';
    $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $xp = new DOMXPath($doc);
    $root = $xp->query('//div[@id="__rte_root"]')->item(0);
    if (!$root) return '';
    sanitize_article_node($root, $allowed, $drop, $styleProps);
    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return trim($out);
}

function sanitize_article_node($node, $allowed, $drop, $styleProps)
{
    $child = $node->firstChild;
    while ($child !== null) {
        $next = $child->nextSibling;
        if ($child->nodeType === XML_ELEMENT_NODE) {
            $tag = strtolower($child->nodeName);
            if (in_array($tag, $drop, true)) {
                $node->removeChild($child);
            } elseif (!isset($allowed[$tag])) {
                // 非白名单标签：保留并净化其内部内容，去掉标签本身
                sanitize_article_node($child, $allowed, $drop, $styleProps);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
            } else {
                $attrs = [];
                foreach ($child->attributes as $attr) {
                    $attrs[] = $attr->nodeName;
                }
                foreach ($attrs as $an) {
                    $val = $child->getAttribute($an);
                    $anLower = strtolower($an);
                    if (strpos($anLower, 'on') === 0 || !in_array($anLower, $allowed[$tag], true)) {
                        $child->removeAttribute($an);
                        continue;
                    }
                    if ($anLower === 'style') {
                        $clean = sanitize_article_style($val, $styleProps);
                        if ($clean === '') $child->removeAttribute($an);
                        else $child->setAttribute($an, $clean);
                    } elseif ($anLower === 'href') {
                        if (!sanitize_article_url($val, false)) $child->removeAttribute($an);
                    } elseif ($anLower === 'src') {
                        if (!sanitize_article_url($val, true)) $child->removeAttribute($an);
                    }
                }
                if ($tag === 'a' && strtolower($child->getAttribute('target')) === '_blank') {
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
                sanitize_article_node($child, $allowed, $drop, $styleProps);
            }
        } elseif ($child->nodeType !== XML_TEXT_NODE) {
            $node->removeChild($child);
        }
        $child = $next;
    }
}

function sanitize_article_style($style, $styleProps)
{
    $out = [];
    foreach (explode(';', (string)$style) as $decl) {
        if (strpos($decl, ':') === false) continue;
        list($prop, $val) = array_map('trim', explode(':', $decl, 2));
        $prop = strtolower($prop);
        if (!in_array($prop, $styleProps, true)) continue;
        if ($val === '' || preg_match('/url\s*\(|expression\s*\(|javascript:|@import|[<>]/i', $val)) continue;
        $out[] = $prop . ': ' . $val;
    }
    return implode('; ', $out);
}

function sanitize_article_url($url, $forImage = false)
{
    $url = trim(html_entity_decode((string)$url, ENT_QUOTES, 'UTF-8'));
    if ($url === '') return false;
    if (preg_match('~^https?://~i', $url)) return true;
    if (!$forImage && preg_match('~^(mailto:|tel:)~i', $url)) return true;
    if ($forImage && preg_match('~^data:image/(png|jpe?g|gif|webp);base64,~i', $url)) return true;
    if (preg_match('~^/(?!/)~', $url)) return true;
    if (strpos($url, ':') === false && preg_match('~^[A-Za-z0-9_\-./#?=&%]+$~', $url)) return true;
    return false;
}

function council_avatar_url($m)
{
    $avatar = trim((string)($m['avatar'] ?? ''));
    if ($avatar !== '') {
        if (preg_match('~^https?://~i', $avatar)) return $avatar;
        $rel = ltrim($avatar, '/');
        if (is_file(SITE_ROOT . '/' . $rel)) return url('/' . $rel);
    }
    // 未上传照片时：优先使用按成员编号预置的默认头像，其次通用剪影
    $id = (int)($m['id'] ?? 0);
    if ($id > 0) {
        $preset = 'assets/images/avatars/council-' . str_pad((string)$id, 2, '0', STR_PAD_LEFT) . '.svg';
        if (is_file(SITE_ROOT . '/' . $preset)) return url('/' . $preset);
    }
    return url('/assets/images/avatars/default.svg');
}

function rewrite_enabled()
{
    return setting('rewrite_mode', '1') === '1';
}

/**
 * 读取宝塔「伪静态」配置目录里的 rewrite 规则（REWRITE_RULE_DIR，取站点同名目录下的 *.conf）
 */
function rewrite_rule_files()
{
    $dirs = [];
    if (defined('REWRITE_RULE_DIR') && REWRITE_RULE_DIR !== '') $dirs[] = REWRITE_RULE_DIR;
    $fallback = 'D:/BtSoft/nginx/conf/rewrite/' . basename(SITE_ROOT);
    if (!in_array($fallback, $dirs, true)) $dirs[] = $fallback;
    foreach ($dirs as $dir) {
        $dir = rtrim($dir, '/\\');
        if (!is_dir($dir)) continue;
        $files = glob($dir . '/*.conf');
        if (!$files) continue;
        sort($files);
        return $files;
    }
    return [];
}

/**
 * 把 nginx 的 rewrite 正则反推为可填值的模板：^/list/([A-Za-z0-9_-]+)\.html$ → /list/{1}.html
 * 只接受「字面量 + 纯捕获组」的简单规则，复杂规则返回 null（跳过）
 */
function rewrite_regex_to_template($pattern)
{
    $p = (string)$pattern;
    if ($p === '' || $p[0] !== '^') return null;
    $p = substr($p, 1);
    if (substr($p, -1) === '$') $p = substr($p, 0, -1);
    $out = '';
    $caps = 0;
    $len = strlen($p);
    for ($i = 0; $i < $len; $i++) {
        $c = $p[$i];
        if ($c === '\\') {
            if ($i + 1 >= $len) return null;
            $next = $p[$i + 1];
            if (ctype_alnum($next)) return null; // \d、\w 等字符类无法反推
            $out .= $next;
            $i++;
        } elseif ($c === '(') {
            if ($i + 1 < $len && $p[$i + 1] === '?') return null; // 非捕获组/断言不支持
            $caps++;
            $out .= '{' . $caps . '}';
            $depth = 1;
            $i++;
            while ($i < $len && $depth > 0) {
                if ($p[$i] === '\\') { $i += 2; continue; }
                if ($p[$i] === '(') { return null; } // 嵌套分组不支持
                if ($p[$i] === ')') { $depth--; if ($depth === 0) break; }
                $i++;
            }
            if ($depth !== 0) return null;
        } elseif (strpos('[]().+*?{}|^$', $c) !== false) {
            return null; // 出现无法确定字面值的元字符
        } else {
            $out .= $c;
        }
    }
    return ['template' => $out, 'captures' => $caps];
}

/**
 * 解析宝塔伪静态配置，得到「伪静态模板 ↔ PHP 入口」的对应关系
 */
function rewrite_rules()
{
    static $rules = null;
    if ($rules !== null) return $rules;
    $rules = [];
    foreach (rewrite_rule_files() as $file) {
        $lines = @file($file, FILE_IGNORE_NEW_LINES);
        if (!$lines) continue;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            if (!preg_match('~^rewrite\s+(\S+)\s+(\S+?)\s*(?:\[([^\]]*)\]|(\w+))?\s*;~', $line, $m)) continue;
            $pattern = $m[1];
            $target  = $m[2];
            $flag    = strtolower(trim((isset($m[3]) && $m[3] !== '' ? $m[3] : (isset($m[4]) ? $m[4] : ''))));
            if ($flag === 'redirect' || $flag === 'permanent') continue; // 301/302 规则不用于生成链接
            if (stripos($target, 'http://') === 0 || stripos($target, 'https://') === 0) continue;
            $q = strpos($target, '?');
            $phpPath = $q === false ? $target : substr($target, 0, $q);
            $query   = $q === false ? '' : substr($target, $q + 1);
            if ($phpPath === '' || $phpPath[0] !== '/' || substr($phpPath, -4) !== '.php') continue;
            $parsed = rewrite_regex_to_template($pattern);
            if ($parsed === null) continue;
            $params = [];
            if ($query !== '') {
                $bad = false;
                foreach (explode('&', $query) as $pair) {
                    if ($pair === '') continue;
                    $kv = explode('=', $pair, 2);
                    $k = $kv[0];
                    $v = isset($kv[1]) ? $kv[1] : '';
                    if ($v === '' || $v[0] !== '$' || !ctype_digit(substr($v, 1))) { $bad = true; break; }
                    $n = (int)substr($v, 1);
                    if ($n < 1 || $n > $parsed['captures']) { $bad = true; break; }
                    $params[$k] = $n;
                }
                if ($bad) continue; // 目标参数含固定字面值，无法安全反推
            }
            $rules[] = [
                'regex'    => '~' . str_replace('~', '\\~', $pattern) . '~',
                'template' => $parsed['template'],
                'php'      => $phpPath,
                'params'   => $params,
                'captures' => $parsed['captures'],
            ];
        }
    }
    return $rules;
}

/**
 * PHP 动态地址 → 伪静态地址（按宝塔里填写的规则反推）；没有匹配规则返回 null
 */
function rewrite_php_to_pretty($phpPath, $params)
{
    $rules = rewrite_rules();
    if (!$rules) return null;
    $best = null;
    $bestCov = -1;
    $bestLeft = 0;
    foreach ($rules as $r) {
        if ($r['php'] !== $phpPath) continue;
        $captures = [];
        $matchedParams = 0;
        $ok = true;
        foreach ($r['params'] as $name => $n) {
            if (!array_key_exists($name, $params)) { $ok = false; break; }
            $captures[$n] = (string)$params[$name];
            $matchedParams++;
        }
        if (!$ok) continue;
        $url = $r['template'];
        $missing = false;
        for ($n = 1; $n <= $r['captures']; $n++) {
            if (!isset($captures[$n])) { $missing = true; break; }
            $url = str_replace('{' . $n . '}', rawurlencode($captures[$n]), $url);
        }
        if ($missing || strpos($url, '{') !== false) continue;
        $used = array_flip(array_keys($r['params']));
        $left = [];
        foreach ($params as $k => $v) {
            if (!isset($used[$k])) $left[$k] = $v;
        }
        $cov = count($r['params']);
        $leftCount = count($left);
        if ($cov > $bestCov || ($cov === $bestCov && $leftCount < $bestLeft)) {
            $best = $url . ($left ? '?' . http_build_query($left) : '');
            $bestCov = $cov;
            $bestLeft = $leftCount;
        }
    }
    return $best;
}

/**
 * 伪静态地址 → PHP 入口与参数（正向套用宝塔规则），用于分页等二次生成
 */
function rewrite_pretty_to_php($prettyPath)
{
    foreach (rewrite_rules() as $r) {
        if (preg_match($r['regex'], $prettyPath, $m)) {
            $params = [];
            foreach ($r['params'] as $name => $n) {
                if (isset($m[$n]) && $m[$n] !== '') $params[$name] = $m[$n];
            }
            return ['php' => $r['php'], 'params' => $params];
        }
    }
    return null;
}

/**
 * 把站内 .php 动态地址映射为伪静态地址；无法识别时返回 null（保持原样）
 * 规则来源：宝塔「伪静态」配置（REWRITE_RULE_DIR）；宝塔改了规则，前台链接跟着变
 */
function pretty_rewrite_path($path)
{
    $frag = '';
    if (($h = strpos($path, '#')) !== false) {
        $frag = substr($path, $h);
        $path = substr($path, 0, $h);
    }
    $query = '';
    if (($q = strpos($path, '?')) !== false) {
        $query = substr($path, $q + 1);
        $path = substr($path, 0, $q);
    }
    $params = [];
    if ($query !== '') parse_str($query, $params);

    if ($path === '/index.php') {
        return '/' . ($query !== '' ? '?' . $query : '') . $frag;
    }

    if (rewrite_rules()) {
        $pretty = rewrite_php_to_pretty($path, $params);
        return $pretty === null ? null : $pretty . $frag;
    }

    // 未找到宝塔规则文件时的内置兜底映射
    $qs = function ($p) {
        return $p ? '?' . http_build_query($p) : '';
    };
    switch ($path) {
        case '/council_member.php':
            if (isset($params['id']) && ctype_digit((string)$params['id'])) {
                $id = $params['id'];
                unset($params['id']);
                return '/council/' . $id . '.html' . $qs($params) . $frag;
            }
            return null;
        case '/article.php':
            if (isset($params['id']) && ctype_digit((string)$params['id'])) {
                $id = $params['id'];
                unset($params['id']);
                return '/article/' . $id . '.html' . $qs($params) . $frag;
            }
            return null;
        case '/download_file.php':
            if (isset($params['id']) && ctype_digit((string)$params['id'])) {
                $id = $params['id'];
                unset($params['id']);
                return '/download/' . $id . '.html' . $qs($params) . $frag;
            }
            return null;
        case '/category.php':
            if (isset($params['slug']) && preg_match('/^[A-Za-z0-9_-]+$/', (string)$params['slug'])) {
                $slug = $params['slug'];
                unset($params['slug']);
                $page = 0;
                if (isset($params['page']) && ctype_digit((string)$params['page'])) {
                    $page = (int)$params['page'];
                    unset($params['page']);
                }
                $out = '/category/' . $slug;
                if ($page > 1) $out .= '/' . $page;
                return $out . '.html' . $qs($params) . $frag;
            }
            return null;
    }
    $stems = [
        '/council.php' => '/council',
        '/council_history.php' => '/council/history',
        '/members.php' => '/members',
        '/join.php' => '/join',
        '/report.php' => '/report',
        '/service.php' => '/service',
        '/download.php' => '/download',
        '/contact.php' => '/contact',
        '/search.php' => '/search',
        '/sitemap.php' => '/sitemap',
    ];
    if (isset($stems[$path])) {
        return $stems[$path] . '.html' . ($query !== '' ? '?' . $query : '') . $frag;
    }
    return null;
}

/**
 * 分页链接伪静态：把「伪静态页 + page=N」按宝塔规则重新拼成 /members/2.html、/list/news/2.html 这类地址
 */
function pretty_page_url($url)
{
    if (!rewrite_enabled()) return $url;
    $prefix = BASE_URL;
    $rel = $url;
    if ($prefix !== '' && strpos($rel, $prefix) === 0) {
        $rel = substr($rel, strlen($prefix));
    }
    if (!rewrite_rules()) {
        // 无规则文件时走内置兜底
        if (preg_match('~^(/category/[A-Za-z0-9_-]+)\.html\?page=(\d+)$~', $rel, $m)) {
            $rel = (int)$m[2] > 1 ? $m[1] . '/' . (int)$m[2] . '.html' : $m[1] . '.html';
            return $prefix . $rel;
        }
        if (preg_match('~^(/members)\.html\?page=(\d+)$~', $rel, $m)) {
            $rel = (int)$m[2] > 1 ? $m[1] . '/' . (int)$m[2] . '.html' : $m[1] . '.html';
            return $prefix . $rel;
        }
        return $url;
    }
    $frag = '';
    if (($h = strpos($rel, '#')) !== false) {
        $frag = substr($rel, $h);
        $rel = substr($rel, 0, $h);
    }
    $q = strpos($rel, '?');
    $prettyPath = $q === false ? $rel : substr($rel, 0, $q);
    $query = $q === false ? '' : substr($rel, $q + 1);
    $extra = [];
    if ($query !== '') parse_str($query, $extra);
    $mapped = rewrite_pretty_to_php($prettyPath);
    if ($mapped === null) return $url;
    $params = $mapped['params'];
    foreach ($extra as $k => $v) {
        $params[$k] = $v;
    }
    if (isset($params['page']) && ctype_digit((string)$params['page']) && (int)$params['page'] <= 1) {
        unset($params['page']);
    }
    $pretty = rewrite_php_to_pretty($mapped['php'], $params);
    if ($pretty === null) return $url;
    return $prefix . $pretty . $frag;
}

function url($path = '')
{
    if ($path !== '' && $path[0] === '/' && rewrite_enabled()) {
        $pretty = pretty_rewrite_path($path);
        if ($pretty !== null) return BASE_URL . $pretty;
    }
    return BASE_URL . $path;
}

/**
 * 伪静态开启时，直接访问旧 .php 前台地址 301 跳转到对应的伪静态地址
 */
function pretty_redirect_if_needed()
{
    if (!rewrite_enabled()) return;
    if (PHP_SAPI === 'cli') return;
    $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    $path = parse_url($uri, PHP_URL_PATH);
    if (!$path || substr($path, -4) !== '.php') return;
    if (BASE_URL !== '' && strpos($path, BASE_URL . '/') === 0) {
        $path = substr($path, strlen(BASE_URL));
    }
    $query = parse_url($uri, PHP_URL_QUERY);
    $rel = $path . ($query !== null && $query !== '' ? '?' . $query : '');
    $pretty = pretty_rewrite_path($rel);
    if ($pretty === null || $pretty === $rel) return;
    header('Location: ' . BASE_URL . $pretty, true, 301);
    exit;
}

/**
 * 首页板块间图片：可选展示位置
 * 排布顺序对应首页：通栏一 → 通栏二 → 三列区 →（第二行后）两列区
 */
function home_image_slots()
{
    return [
        'a' => '要闻公告下方 · 通栏一（1 张）',
        'b' => '要闻公告下方 · 通栏二（1 张）',
        'c' => '要闻公告下方 · 三列区（3 张）',
        'd' => '会员单位下方 · 两列区（2 张）',
    ];
}

/**
 * 首页图片地址：完整 URL 原样输出，站内相对路径补全
 */
function home_image_src($path)
{
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('~^(https?:)?//~i', $path)) return $path;
    return url('/' . ltrim($path, '/'));
}

/**
 * 首页焦点轮播图地址：为空时回退默认背景
 */
function asset_url($path)
{
    $rel = ltrim((string)$path, '/');
    $file = SITE_ROOT . '/' . $rel;
    $ver = is_file($file) ? @filemtime($file) : 0;
    return url('/' . $rel) . ($ver ? '?v=' . $ver : '');
}

function banner_image_url($path)
{
    $path = trim((string)$path);
    if ($path === '') $path = 'assets/images/banner-bg.svg';
    if (preg_match('~^(https?:)?//~i', $path)) return $path;
    return asset_url($path);
}

/**
 * 站点 LOGO（协会会徽）：后台上传优先，未上传或文件缺失时回退默认 logo.svg
 * $absolute = true 返回带域名的绝对地址（用于 JSON-LD / 分享图等）
 */
function site_logo_url($absolute = false)
{
    $path = trim((string)setting('site_logo', ''));
    if ($path !== '' && preg_match('~^(https?:)?//~i', $path)) return $path;
    $rel = '/assets/images/logo.svg';
    if ($path !== '' && is_file(SITE_ROOT . '/' . ltrim($path, '/'))) {
        $rel = '/' . ltrim($path, '/');
    }
    if ($absolute) return seo_abs_url(url($rel));
    return asset_url($rel);
}

/**
 * 首页图片跳转链接：外链原样输出，站内路径走 url() 伪静态
 */
function home_image_href($link)
{
    $link = trim((string)$link);
    if ($link === '') return '';
    if (preg_match('~^(https?:)?//~i', $link) || preg_match('~^(mailto|tel):~i', $link)) return $link;
    return url('/' . ltrim($link, '/'));
}

/**
 * 首页某位置图片区块 HTML（1 张通栏，2 张两列，3 张及以上三列）
 */
function home_image_strip_html($items)
{
    if (!$items) return '';
    $n = count($items);
    $cols = $n === 1 ? 1 : ($n === 2 ? 2 : 3);
    $cls = $cols === 1 ? 'home-strip-single' : 'home-strip-multi home-strip-cols-' . $cols;
    $html = '';
    foreach ($items as $img) {
        $src = home_image_src($img['image'] ?? '');
        if ($src === '') continue;
        $href = home_image_href($img['link_url'] ?? '');
        $title = trim((string)($img['title'] ?? ''));
        $alt = $title !== '' ? $title : '行业宣传图片';
        $inner = '<img src="' . e($src) . '" alt="' . e($alt) . '" loading="lazy">';
        if ($href !== '') {
            $target = preg_match('~^(https?:)?//~i', $href) ? ' target="_blank" rel="noopener"' : '';
            $html .= '<a class="home-strip-item" href="' . e($href) . '"' . $target . ' title="' . e($alt) . '">' . $inner . '</a>';
        } else {
            $html .= '<div class="home-strip-item">' . $inner . '</div>';
        }
    }
    if ($html === '') return '';
    return '<div class="home-strip ' . $cls . '">' . $html . '</div>';
}

/**
 * 读取首页指定位置的启用图片
 */
function home_image_strip($slot)
{
    return fetch_all(
        'SELECT * FROM home_images WHERE status = 1 AND slot = ? ORDER BY sort_order ASC, id ASC',
        [$slot]
    );
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf()
{
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    return $token !== '' && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function pagination($total, $page, $perPage, $baseUrl)
{
    $pages = max(1, (int)ceil($total / $perPage));
    if ($pages <= 1) return '';
    $page = min(max(1, $page), $pages);
    $sep = (strpos($baseUrl, '?') === false) ? '?' : '&';
    $pageUrl = function ($n) use ($baseUrl, $sep) {
        return pretty_page_url($baseUrl . $sep . 'page=' . $n);
    };
    $html = '<nav class="pagination" aria-label="分页导航">';
    $html .= '<a class="pg-btn' . ($page <= 1 ? ' disabled' : '') . '" href="' . e($pageUrl(1)) . '">首页</a>';
    $html .= '<a class="pg-btn' . ($page <= 1 ? ' disabled' : '') . '" href="' . e($pageUrl($page - 1)) . '">上一页</a>';
    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    for ($i = $start; $i <= $end; $i++) {
        $html .= '<a class="pg-num' . ($i === $page ? ' active' : '') . '" href="' . e($pageUrl($i)) . '">' . $i . '</a>';
    }
    $html .= '<a class="pg-btn' . ($page >= $pages ? ' disabled' : '') . '" href="' . e($pageUrl($page + 1)) . '">下一页</a>';
    $html .= '<a class="pg-btn' . ($page >= $pages ? ' disabled' : '') . '" href="' . e($pageUrl($pages)) . '">末页</a>';
    $html .= '<span class="pg-info">共 ' . $total . ' 条 / ' . $pages . ' 页</span>';
    $html .= '</nav>';
    return $html;
}

function redirect_with_msg($url, $msg, $type = 'success')
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
    header('Location: ' . $url);
    exit;
}

function flash_message()
{
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

/* ================= SEO：独立 keywords / description ================= */

/**
 * 规范化 SEO 文本：去标签、压缩空白、截断
 */
function seo_clean_text($text, $max = 150)
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$text)));
    if ($max > 0 && mb_strlen($text, 'UTF-8') > $max) {
        $text = rtrim(mb_substr($text, 0, $max, 'UTF-8'), "，,、；;。. ");
    }
    return $text;
}

/**
 * 规范化关键词：中英文逗号、顿号、分号统一为英文逗号，去重去空
 */
function seo_clean_keywords($keywords, $max = 120)
{
    $parts = preg_split('/[,，、;；\s]+/u', (string)$keywords);
    $out = [];
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '' || in_array($p, $out, true)) continue;
        $out[] = $p;
    }
    $str = implode(',', $out);
    if ($max > 0 && mb_strlen($str, 'UTF-8') > $max) {
        $str = mb_substr($str, 0, $max, 'UTF-8');
        $str = rtrim($str, ',');
    }
    return $str;
}

/**
 * 拼接关键词：主关键词在前，其余去重，最多保留 $limit 个
 */
function seo_join_keywords($primary, $extra = [], $limit = 8)
{
    $flat = [];
    foreach (array_merge((array)$primary, (array)$extra) as $item) {
        if (is_array($item)) {
            foreach ($item as $sub) $flat[] = $sub;
        } else {
            $flat[] = $item;
        }
    }
    $list = [];
    foreach ($flat as $item) {
        foreach (preg_split('/[,，、;；·|]+/u', (string)$item) as $p) {
            $p = trim($p);
            if ($p === '' || in_array($p, $list, true)) continue;
            $list[] = $p;
            if (count($list) >= $limit) break 2;
        }
    }
    return implode(',', $list);
}

/**
 * 全站默认关键词（数组）
 */
function site_default_keywords()
{
    $kw = seo_clean_keywords(setting('site_keywords', ''));
    if ($kw === '') {
        $d = seo_site_defaults();
        $kw = $d['keywords'];
    }
    return $kw === '' ? [] : explode(',', $kw);
}

/**
 * 全站默认 SEO 兜底值（后台留空时，前台输出与后台占位符共用）
 */
function seo_site_defaults()
{
    $name = trim((string)setting('site_name', ''));
    $short = trim((string)setting('site_short', ''));
    $slogan = trim((string)setting('site_slogan', ''));
    $supervisor = trim((string)setting('supervisor', ''));
    $desc = $name !== '' ? $name : '协会官方网站';
    if ($short !== '' && $short !== $name) $desc .= '（' . $short . '）';
    if ($supervisor !== '') $desc .= '是' . $supervisor . (preg_match('/指导$/u', $supervisor) ? '的行业自律组织' : '指导的行业自律组织');
    if ($slogan !== '') $desc .= '，' . rtrim($slogan, '。');
    $desc .= '。发布通知公告、行业动态、政策法规、培训交流与会员服务信息，提供行业自律监督与在线办事服务。';
    $kw = array_filter([
        $short !== '' ? $short : $name,
        '贵阳宠物诊疗',
        '宠物医院',
        '动物诊疗',
        '行业自律',
        '宠物诊疗协会',
    ], 'strlen');
    return [
        'description' => seo_clean_text($desc, 150),
        'keywords' => seo_clean_keywords(implode(',', $kw), 160),
    ];
}

/**
 * 栏目页 SEO 自动兜底（不含栏目自身已填关键词，便于与已填内容拼接）
 */
function seo_category_fallback($cat, $top = null)
{
    if (!$cat) return ['description' => '', 'keywords' => ''];
    if ($top === null) $top = top_category($cat);
    $desc = trim((string)($cat['description'] ?? ''));
    if ($desc === '' && $top && !empty($top['description'])) $desc = trim((string)$top['description']);
    if ($desc === '') $desc = trim((string)setting('site_slogan', ''));
    if ($desc === '') $desc = seo_site_defaults()['description'];
    $subNames = array_column(sub_categories((int)$cat['id']), 'name');
    $kw = seo_join_keywords(
        [
            $cat['name'] ?? '',
            ($top && (int)$top['id'] !== (int)$cat['id']) ? $top['name'] : '',
            $subNames,
        ],
        site_default_keywords(),
        8
    );
    return ['description' => seo_clean_text($desc, 150), 'keywords' => $kw];
}

/**
 * 文章详情页 SEO 自动兜底（不含文章自身已填关键词）
 */
function seo_article_fallback($article, $cat = null, $top = null)
{
    $desc = trim((string)($article['summary'] ?? ''));
    if ($desc === '') $desc = trim((string)($article['subtitle'] ?? ''));
    if ($desc === '') $desc = seo_clean_text($article['content'] ?? '', 140);
    if ($desc === '' && $cat) $desc = trim((string)($cat['description'] ?? ''));
    if ($desc === '' && $top) $desc = trim((string)($top['description'] ?? ''));
    if ($desc === '') $desc = seo_site_defaults()['description'];
    $kw = seo_join_keywords(
        [
            $article['title'] ?? '',
            $article['category_name'] ?? ($cat['name'] ?? ''),
            $top['name'] ?? '',
        ],
        site_default_keywords(),
        8
    );
    return ['description' => seo_clean_text($desc, 150), 'keywords' => $kw];
}

/** 站内路径转绝对地址（site_origin 已含 BASE_URL） */
function seo_abs_url($path)
{
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    $origin = site_origin();
    $base = rtrim(BASE_URL, '/');
    if ($base !== '' && strpos($path, $base) === 0) $path = substr($path, strlen($base));
    return $origin . '/' . ltrim($path, '/');
}

/** 默认分享图（og:image），文件不存在时回退站点 Logo */
function seo_default_share_image()
{
    $rel = '/assets/images/og-default.png';
    if (is_file(SITE_ROOT . $rel)) return seo_abs_url(url($rel));
    return site_logo_url(true);
}

/** 从富文本中提取第一张图片并转绝对地址，无图返回空串 */
function seo_first_image($html)
{
    if (!preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', (string)$html, $m)) return '';
    $src = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
    if ($src === '' || stripos($src, 'data:') === 0) return '';
    return seo_abs_url($src);
}

/** 独立功能页（不在栏目表中的页面）及其默认 SEO */
function seo_extra_pages()
{
    return [
        'report' => [
            'name' => '违规线索反映',
            'desc' => '受理宠物诊疗行业自律相关问题线索，维护规范有序的诊疗服务秩序',
            'kw' => '违规线索,投诉举报,行业监督,宠物诊疗纠纷,线索反映',
        ],
        'search' => [
            'name' => '站内检索',
            'desc' => '检索协会公开信息、通知公告、政策法规与会员单位',
            'kw' => '站内检索,搜索,信息检索',
        ],
        'sitemap' => [
            'name' => '网站地图',
            'desc' => '贵阳市宠物诊疗行业自律协会官网栏目、文章与办事服务索引导航',
            'kw' => '网站地图,栏目导航,内容索引',
        ],
    ];
}

/** 独立功能页默认值（后台占位符与前台兜底共用） */
function seo_page_defaults($key)
{
    $pages = seo_extra_pages();
    $d = isset($pages[$key]) ? $pages[$key] : ['desc' => '', 'kw' => ''];
    return [
        'description' => seo_clean_text($d['desc'], 150),
        'keywords' => seo_clean_keywords(seo_join_keywords([$d['kw']], site_default_keywords(), 8), 160),
    ];
}

/** 独立功能页 SEO：后台留空时回退默认 */
function seo_for_page($key)
{
    $d = seo_page_defaults($key);
    $desc = trim((string)setting('seo_page_' . $key . '_description', ''));
    if ($desc === '') $desc = $d['description'];
    $kw = seo_clean_keywords((string)setting('seo_page_' . $key . '_keywords', ''));
    if ($kw === '') $kw = $d['keywords'];
    return ['description' => seo_clean_text($desc, 150), 'keywords' => seo_clean_keywords($kw, 160)];
}

/** 栏目页 / 独立页面 SEO：优先用栏目表已填内容，留空用自动兜底（与后台占位符一致） */
function seo_for_category($slug)
{
    $cat = category_by_slug($slug);
    if (!$cat) return ['description' => '', 'keywords' => ''];
    $top = top_category($cat);
    $fb = seo_category_fallback($cat, $top);
    $kw = seo_join_keywords([$cat['keywords'] ?? '', $fb['keywords']], [], 8);
    return ['description' => $fb['description'], 'keywords' => $kw];
}

/**
 * 主题配色方案（后台「协会信息设置 → 主题配色」选择，前台通过 html[data-theme] 生效）
 * 各主题具体变量见 assets/css/style.css 中的 html[data-theme="..."] 块
 */
function site_themes()
{
    return [
        'blue' => [
            'name' => '经典商务蓝', 'primary' => '#1F8CEB', 'accent' => '#05B5DE', 'bg' => '#FFFFFF', 'text' => '#333333',
            'desc' => '默认配色：亮蓝 #1F8CEB 主色 + 白底浅灰分区 #F6F6F6 + 深灰文字 #333 + 深灰页脚 #2F2F2F',
            'tags' => ['主色 #1F8CEB', '浅灰 #F6F6F6', '文字 #333/#666', '页脚 #2F2F2F'],
        ],
        'green' => [
            'name' => '清新自然绿', 'primary' => '#00A870', 'accent' => '#ED7B2F', 'bg' => '#F5F7FA', 'text' => '#333333',
            'desc' => '浅灰背景 + 深灰文字，绿色用于按钮、选中态与链接，清新有活力',
            'tags' => ['主色 #00A870', '背景 #F5F7FA', '深灰文字', '绿色按钮/链接'],
        ],
        'orange' => [
            'name' => '温暖活力橙', 'primary' => '#ED7B2F', 'accent' => '#C2410C', 'bg' => '#FFFDFA', 'text' => '#3F2C20',
            'desc' => '暖白背景 + 深棕文字，橙色用于按钮与高亮标签，亲切有信任感',
            'tags' => ['主色 #ED7B2F', '暖白背景', '深棕文字', '橙色按钮/标签'],
        ],
        'pink' => [
            'name' => '温柔莫兰迪粉', 'primary' => '#B58282', 'accent' => '#C98A6B', 'bg' => '#FDFBFA', 'text' => '#4A3C3C',
            'desc' => '低饱和玫瑰粉 + 奶油白背景 + 深灰文字，优雅不张扬',
            'tags' => ['主色 #B58282', '奶油白背景', '深灰文字', '柔和强调'],
        ],
        'coral' => [
            'name' => '温暖治愈风', 'primary' => '#FF8C69', 'accent' => '#C2552F', 'bg' => '#FFF8F0', 'text' => '#3E3E3E',
            'desc' => '珊瑚橙 #FF8C69 配奶油白 #FFF8F0，深炭灰文字 #3E3E3E 保证可读',
            'tags' => ['主色 #FF8C69', '奶油白 #FFF8F0', '炭灰文字 #3E3E3E', '柔棕强调'],
        ],
        'wood' => [
            'name' => '木质温馨风', 'primary' => '#B07A40', 'accent' => '#8C9B7D', 'bg' => '#FBF3E8', 'text' => '#4A3B2C',
            'desc' => '米白 #F5E6D3 背景、浅棕导航 #D4A574、柔和橙按钮 #FFB366 与苔绿 #8C9B7D 点缀',
            'tags' => ['背景 #F5E6D3', '导航浅棕 #D4A574', '按钮 #FFB366', '苔绿 #8C9B7D'],
        ],
        'nature' => [
            'name' => '温暖自然系', 'primary' => '#5F9E7E', 'accent' => '#C8A97E', 'bg' => '#FAF7F0', 'text' => '#33443A',
            'desc' => '米白 #FAF7F0 + 浅绿 #5F9E7E + 原木 #C8A97E，低饱和自然色系',
            'tags' => ['主色浅绿 #5F9E7E', '米白 #FAF7F0', '原木 #C8A97E', '深林绿页脚'],
        ],
        'teal' => [
            'name' => '清新健康系', 'primary' => '#0F7B74', 'accent' => '#3BB49A', 'bg' => '#F6FAF9', 'text' => '#334155',
            'desc' => '深青绿 #0F7B74 搭配薄荷绿 #3BB49A 与石板灰 #334155 文字，清新稳重',
            'tags' => ['主色深青绿 #0F7B74', '薄荷绿 #3BB49A', '石板灰 #334155', '深青灰页脚'],
        ],
        'indigo' => [
            'name' => '简约靛蓝', 'primary' => '#4E6EF2', 'accent' => '#F97316', 'bg' => '#F7F9FD', 'text' => '#1A2138',
            'desc' => '现代简约靛蓝 #4E6EF2 配冷白背景 #F7F9FD，橙色 #F97316 点缀，12px 圆角',
            'tags' => ['主色 #4E6EF2', '冷白背景 #F7F9FD', '文字 #1A2138', '橙点缀 #F97316'],
        ],
        'element' => [
            'name' => 'Element 经典蓝', 'primary' => '#409EFF', 'accent' => '#E6A23C', 'bg' => '#F2F6FC', 'text' => '#606266',
            'desc' => 'Element UI 标准配色：主色 #409EFF、警告 #E6A23C、文字 #303133/#606266、4px 圆角',
            'tags' => ['主色 #409EFF', '警告 #E6A23C', '边框 #DCDFE6', '文字 #303133/#606266'],
        ],
    ];
}

/** 当前启用的主题 key（非法值回退为默认经典商务蓝） */
function site_theme()
{
    $t = trim((string)setting('site_theme', 'blue'));
    $themes = site_themes();
    return isset($themes[$t]) ? $t : 'blue';
}

/** 当前主题主色（用于 meta theme-color） */
function site_theme_color()
{
    $themes = site_themes();
    $t = site_theme();
    return isset($themes[$t]['primary']) ? $themes[$t]['primary'] : '#1F8CEB';
}

/**
 * 站点完整地址（无末尾斜杠）：优先取设置 baidu_push_site，其次当前请求域名
 */
function site_origin()
{
    $site = trim((string)setting('baidu_push_site', ''));
    if ($site !== '') return rtrim($site, '/');
    $scheme = 'http';
    if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)) {
        $scheme = 'https';
    }
    $host = isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== '' ? $_SERVER['HTTP_HOST'] : 'localhost';
    return $scheme . '://' . $host . rtrim(BASE_URL, '/');
}

/**
 * 站点全部页面 URL（完整地址），供 sitemap.xml 与百度推送共用
 * 每项：['loc'=>..., 'lastmod'=>..., 'freq'=>..., 'priority'=>...]
 */
function site_url_list($origin = '')
{
    if ($origin === '') $origin = site_origin();
    $origin = rtrim($origin, '/');
    $basePath = rtrim(BASE_URL, '/');
    $entries = [];
    $seen = [];
    $add = function ($rel, $lastmod = '', $freq = 'weekly', $priority = '0.5') use (&$entries, &$seen, $origin, $basePath) {
        if ($basePath !== '' && strpos($rel, $basePath) === 0) $rel = substr($rel, strlen($basePath));
        $loc = $origin . '/' . ltrim($rel, '/');
        if (isset($seen[$loc])) return;
        $seen[$loc] = true;
        $entries[] = ['loc' => $loc, 'lastmod' => $lastmod, 'freq' => $freq, 'priority' => $priority];
    };
    $ymd = function ($datetime) {
        if (!$datetime) return '';
        $ts = strtotime($datetime);
        return $ts ? date('Y-m-d', $ts) : '';
    };
    $catPath = function ($slug) {
        switch ($slug) {
            case 'home': return url('/index.php');
            case 'member': return url('/members.php');
            case 'download': return url('/download.php');
            case 'contact': return url('/contact.php');
            case 'join': return url('/join.php');
            case 'council': return url('/council.php');
            case 'member_list': return url('/members.php');
        }
        return url('/category.php?slug=' . $slug);
    };

    $today = date('Y-m-d');
    $latest = null;
    try {
        $latest = fetch_one("SELECT MAX(COALESCE(updated_at, published_at, created_at)) AS t FROM articles WHERE status = 1");
    } catch (Throwable $e) {
        $latest = null;
    }

    // 1. 首页与网站地图
    $add(url('/index.php'), $latest && $latest['t'] ? $ymd($latest['t']) : $today, 'daily', '1.0');
    $add(url('/sitemap.php'), $today, 'weekly', '0.3');

    // 2. 栏目页
    try {
        $cats = fetch_all('SELECT slug FROM categories WHERE status = 1 AND parent_id = 0 ORDER BY sort_order ASC, id ASC');
    } catch (Throwable $e) {
        $cats = [];
    }
    foreach ($cats as $c) {
        if ($c['slug'] === 'home') continue;
        $add($catPath($c['slug']), '', 'weekly', '0.8');
    }

    // 3. 办事服务与功能页
    $pages = [
        ['/members.php', '0.7', 'weekly'],
        ['/council.php', '0.7', 'weekly'],
        ['/council_history.php', '0.6', 'monthly'],
        ['/join.php', '0.7', 'monthly'],
        ['/report.php', '0.7', 'monthly'],
        ['/service.php', '0.7', 'monthly'],
        ['/download.php', '0.7', 'weekly'],
        ['/contact.php', '0.6', 'monthly'],
        ['/search.php', '0.3', 'monthly'],
    ];
    foreach ($pages as $p) {
        $add(url($p[0]), '', $p[2], $p[1]);
    }

    // 4. 文章
    try {
        $articles = fetch_all("SELECT id, COALESCE(updated_at, published_at, created_at) AS t FROM articles WHERE status = 1 ORDER BY published_at DESC, id DESC");
    } catch (Throwable $e) {
        $articles = [];
    }
    foreach ($articles as $a) {
        $add(url('/article.php?id=' . $a['id']), $ymd($a['t']), 'monthly', '0.6');
    }

    // 5. 资料下载
    try {
        $downloads = fetch_all('SELECT id, created_at FROM downloads WHERE status = 1 ORDER BY sort_order ASC, id ASC');
    } catch (Throwable $e) {
        $downloads = [];
    }
    foreach ($downloads as $d) {
        $add(url('/download_file.php?id=' . $d['id']), $ymd($d['created_at']), 'monthly', '0.5');
    }

    // 6. 理事会成员个人主页
    try {
        $members = fetch_all('SELECT id FROM council_members WHERE status = 1 ORDER BY id ASC');
    } catch (Throwable $e) {
        $members = [];
    }
    foreach ($members as $m) {
        $add(url('/council_member.php?id=' . $m['id']), '', 'monthly', '0.4');
    }

    return $entries;
}

/* ================= 百度搜索资源平台：主动推送（普通收录 / 快速收录） ================= */

/**
 * 写入/更新单个设置项
 */
function setting_save($key, $value)
{
    $exists = fetch_one('SELECT setting_key FROM settings WHERE setting_key = ?', [$key]);
    if ($exists) {
        q('UPDATE settings SET setting_value = ? WHERE setting_key = ?', [(string)$value, $key]);
    } else {
        q('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)', [(string)$key, (string)$value]);
    }
    return true;
}

/** 百度推送配置（实时读库，含默认值） */
function baidu_push_config()
{
    $site = trim((string)setting('baidu_push_site', ''));
    if ($site === '') $site = site_origin();
    if (!preg_match('~^https?://~i', $site)) $site = 'http://' . $site;
    $site = rtrim($site, '/');
    $token = trim((string)setting('baidu_push_token', ''));
    $type = setting('baidu_push_type', 'normal') === 'daily' ? 'daily' : 'normal';
    $enabled = setting('baidu_push_enabled', '0') === '1';
    return [
        'site'    => $site,
        'token'   => $token,
        'type'    => $type,
        'enabled' => $enabled,
        'ready'   => $site !== '' && $token !== '',
    ];
}

/** 自动推送开关：总开关开启且站点地址、Token 均已配置 */
function baidu_push_enabled()
{
    $cfg = baidu_push_config();
    return $cfg['enabled'] && $cfg['ready'];
}

/** 百度常见错误码/信息中文化 */
function baidu_error_hint($msg)
{
    $map = [
        'site error'                       => '站点未在百度搜索资源平台验证，或推送域名与验证站点不一致',
        'site init fail'                   => '站点域名未在百度搜索资源平台验证，或验证域名与填写站点不一致',
        'token is not valid'               => '准入密钥 Token 错误，请核对资源平台 API 推送页面的 Token',
        'over quota'                       => '已超过今日推送配额，请明日再试（重复推送旧链接会占用配额）',
        'empty content'                    => '推送内容为空',
        'only 2000 urls are allowed once'  => '单次最多提交 2000 条 URL',
        'not found'                        => '接口地址错误（404）',
        'internal error, please try later' => '百度服务器暂时异常，请稍后重试',
    ];
    $lower = strtolower((string)$msg);
    foreach ($map as $k => $cn) {
        if (stripos($lower, $k) !== false) return $cn . '（' . $msg . '）';
    }
    return (string)$msg;
}

/** 推送日志文件（uploads/baidu_push_logs.json，保留最近 50 条） */
function baidu_log_file()
{
    return SITE_ROOT . '/uploads/baidu_push_logs.json';
}

function baidu_get_logs()
{
    $f = baidu_log_file();
    if (!is_file($f)) return [];
    $data = json_decode((string)@file_get_contents($f), true);
    return is_array($data) ? $data : [];
}

function baidu_add_log($entry)
{
    $logs = baidu_get_logs();
    array_unshift($logs, $entry);
    if (count($logs) > 50) $logs = array_slice($logs, 0, 50);
    $dir = dirname(baidu_log_file());
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    @file_put_contents(baidu_log_file(), json_encode($logs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function baidu_clear_logs()
{
    @file_put_contents(baidu_log_file(), '[]', LOCK_EX);
}

/**
 * 百度主动推送：POST http://data.zz.baidu.com/urls?site=域名&token=...
 * 普通收录默认接口；快速收录追加 &type=daily（需站点已开通快速收录权益）
 * $opts: ['type' => 'normal'|'daily', 'mode' => 'manual'|'auto']
 * 自动按 2000 条/批分批提交；site 参数只接受域名（不能带 http:// 协议头）
 * 返回 ['ok','success','remain','submitted','message','not_same_site','not_valid']
 */
function baidu_push_urls($urls, $opts = [])
{
    @set_time_limit(120);
    $cfg = baidu_push_config();
    if (!empty($opts['type']) && in_array($opts['type'], ['normal', 'daily'], true)) $cfg['type'] = $opts['type'];
    $mode = (isset($opts['mode']) && $opts['mode'] === 'auto') ? 'auto' : 'manual';

    $urls = array_values(array_unique(array_filter(array_map(function ($u) {
        return trim((string)$u);
    }, (array)$urls), 'strlen')));

    $log = function ($res) use ($urls, $mode, $cfg) {
        baidu_add_log([
            'time'    => date('Y-m-d H:i:s'),
            'mode'    => $mode,
            'type'    => $cfg['type'],
            'count'   => (int)$res['submitted'],
            'success' => (int)$res['success'],
            'remain'  => $res['remain'],
            'ok'      => !empty($res['ok']) ? 1 : 0,
            'message' => (string)$res['message'],
            'sample'  => implode("\n", array_slice($urls, 0, 3)),
        ]);
        return $res;
    };

    if (!$urls) {
        return $log(['ok' => false, 'success' => 0, 'remain' => null, 'submitted' => 0,
            'message' => '没有可推送的有效 URL，请检查输入', 'not_same_site' => [], 'not_valid' => []]);
    }
    if ($cfg['token'] === '') {
        return $log(['ok' => false, 'success' => 0, 'remain' => null, 'submitted' => count($urls),
            'message' => '请先填写并保存百度推送准入密钥 Token', 'not_same_site' => [], 'not_valid' => []]);
    }

    // site 参数仅接受域名（如 www.example.com），带协议头会报 site init fail
    $apiSite = parse_url($cfg['site'], PHP_URL_HOST) ?: preg_replace('~^https?://~i', '', $cfg['site']);
    $api = 'http://data.zz.baidu.com/urls?site=' . rawurlencode($apiSite) . '&token=' . rawurlencode($cfg['token']);
    if ($cfg['type'] === 'daily') $api .= '&type=daily';

    $batches = array_chunk($urls, 2000);
    $totalSuccess = 0;
    $lastRemain = null;
    $allNotSame = [];
    $allNotValid = [];
    $errors = [];
    $httpLast = 0;

    foreach ($batches as $batch) {
        $body = implode("\n", $batch);
        $raw = false;
        $curlErr = '';
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $api,
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_HTTPHEADER     => ['Content-Type: text/plain; charset=utf-8'],
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; BaiduPushClient/1.0)',
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT        => 25,
            ]);
            $raw = curl_exec($ch);
            $httpLast = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
        } else {
            $errors[] = '服务器未启用 PHP cURL 扩展，无法推送';
            break;
        }

        if ($raw === false) {
            $errors[] = '网络请求失败：' . ($curlErr ?: '无法连接 data.zz.baidu.com');
            continue;
        }
        $data = json_decode((string)$raw, true);
        if (!is_array($data)) {
            $errors[] = '百度接口返回异常（HTTP ' . $httpLast . '）：' . mb_substr(trim(strip_tags((string)$raw)), 0, 120, 'UTF-8');
            continue;
        }
        if (isset($data['error']) || $httpLast >= 400 || isset($data['message'])) {
            $msg = isset($data['message']) ? $data['message'] : '推送失败';
            $errors[] = 'HTTP ' . $httpLast . ' ' . baidu_error_hint($msg);
        }
        if (isset($data['success'])) $totalSuccess += (int)$data['success'];
        if (isset($data['remain'])) $lastRemain = (int)$data['remain'];
        if (!empty($data['not_same_site']) && is_array($data['not_same_site'])) $allNotSame = array_merge($allNotSame, $data['not_same_site']);
        if (!empty($data['not_valid']) && is_array($data['not_valid'])) $allNotValid = array_merge($allNotValid, $data['not_valid']);
    }

    $allNotSame = array_values(array_unique($allNotSame));
    $allNotValid = array_values(array_unique($allNotValid));
    $submitted = count($urls);
    $ok = empty($errors);

    if ($ok) {
        $modeLabel = ($cfg['type'] === 'daily') ? '快速收录' : '普通收录';
        $msg = '提交 ' . $submitted . ' 条，百度受理 ' . $totalSuccess . ' 条（' . $modeLabel . '）'
            . ($lastRemain !== null ? '，今日剩余配额 ' . $lastRemain . ' 条' : '');
        if (!empty($allNotSame)) $msg .= '；' . count($allNotSame) . ' 条因非本站 URL 被跳过';
        if (!empty($allNotValid)) $msg .= '；' . count($allNotValid) . ' 条 URL 不合法';
    } else {
        $msg = implode('；', $errors);
        if ($totalSuccess > 0) $msg .= '（其中成功受理 ' . $totalSuccess . ' 条）';
    }

    return $log([
        'ok'            => $ok,
        'success'       => $totalSuccess,
        'remain'        => $lastRemain,
        'submitted'     => $submitted,
        'message'       => $msg,
        'not_same_site' => $allNotSame,
        'not_valid'     => $allNotValid,
    ]);
}

/**
 * 保存内容后推送单个页面（未开启或未配置时静默跳过；失败不阻断保存）
 */
function baidu_push_page($path)
{
    if (!baidu_push_enabled()) return null;
    $rel = url($path);
    $basePath = rtrim(BASE_URL, '/');
    if ($basePath !== '' && strpos($rel, $basePath) === 0) $rel = substr($rel, strlen($basePath));
    $loc = site_origin() . '/' . ltrim($rel, '/');
    $res = baidu_push_urls([$loc], ['mode' => 'auto']);
    setting_save('baidu_push_last', json_encode([
        'time' => date('Y-m-d H:i:s'),
        'mode' => 'single',
        'url' => $loc,
        'count' => 1,
        'success' => $res['success'],
        'remain' => $res['remain'],
        'ok' => $res['ok'],
        'message' => $res['message'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $res;
}

/**
 * 最近一次推送记录（数组），无记录返回 null
 */
function baidu_push_last()
{
    $raw = trim((string)setting('baidu_push_last', ''));
    if ($raw === '') return null;
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}

/** 同步根目录 robots.txt 中的 Sitemap 地址（保留已有规则，文件不存在则创建默认内容） */
function baidu_sync_robots($site = '')
{
    $site = rtrim($site !== '' ? $site : site_origin(), '/');
    $file = SITE_ROOT . '/robots.txt';
    $content = is_file($file) ? (string)@file_get_contents($file) : '';
    if (trim($content) === '') {
        $content = "User-agent: *\nAllow: /\nDisallow: /backend/\nDisallow: /includes/\n";
    }
    $lines = preg_split('/\r\n|\r|\n/', str_replace("\xEF\xBB\xBF", '', $content));
    $kept = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*Sitemap\s*:/i', $line)) continue;
        $kept[] = rtrim($line);
    }
    while (!empty($kept) && end($kept) === '') array_pop($kept);
    $kept[] = '';
    $kept[] = 'Sitemap: ' . $site . '/sitemap.xml';
    @file_put_contents($file, implode("\r\n", $kept) . "\r\n", LOCK_EX);
}

/* ================= 页头日期栏：农历与节气 ================= */

function lunar_info_table()
{
    static $info = [
        0x04bd8,0x04ae0,0x0a570,0x054d5,0x0d260,0x0d950,0x16554,0x056a0,0x09ad0,0x055d2,//1900-1909
        0x04ae0,0x0a5b6,0x0a4d0,0x0d250,0x1d255,0x0b540,0x0d6a0,0x0ada2,0x095b0,0x14977,//1910-1919
        0x04970,0x0a4b0,0x0b4b5,0x06a50,0x06d40,0x1ab54,0x02b60,0x09570,0x052f2,0x04970,//1920-1929
        0x06566,0x0d4a0,0x0ea50,0x06e95,0x05ad0,0x02b60,0x186e3,0x092e0,0x1c8d7,0x0c950,//1930-1939
        0x0d4a0,0x1d8a6,0x0b550,0x056a0,0x1a5b4,0x025d0,0x092d0,0x0d2b2,0x0a950,0x0b557,//1940-1949
        0x06ca0,0x0b550,0x15355,0x04da0,0x0a5b0,0x14573,0x052b0,0x0a9a8,0x0e950,0x06aa0,//1950-1959
        0x0aea6,0x0ab50,0x04b60,0x0aae4,0x0a570,0x05260,0x0f263,0x0d950,0x05b57,0x056a0,//1960-1969
        0x096d0,0x04dd5,0x04ad0,0x0a4d0,0x0d4d4,0x0d250,0x0d558,0x0b540,0x0b6a0,0x195a6,//1970-1979
        0x095b0,0x049b0,0x0a974,0x0a4b0,0x0b27a,0x06a50,0x06d40,0x0af46,0x0ab60,0x09570,//1980-1989
        0x04af5,0x04970,0x064b0,0x074a3,0x0ea50,0x06b58,0x055c0,0x0ab60,0x096d5,0x092e0,//1990-1999
        0x0c960,0x0d954,0x0d4a0,0x0da50,0x07552,0x056a0,0x0abb7,0x025d0,0x092d0,0x0cab5,//2000-2009
        0x0a950,0x0b4a0,0x0baa4,0x0ad50,0x055d9,0x04ba0,0x0a5b0,0x15176,0x052b0,0x0a930,//2010-2019
        0x07954,0x06aa0,0x0ad50,0x05b52,0x04b60,0x0a6e6,0x0a4e0,0x0d260,0x0ea65,0x0d530,//2020-2029
        0x05aa0,0x076a3,0x096d0,0x04afb,0x04ad0,0x0a4d0,0x1d0b6,0x0d250,0x0d520,0x0dd45,//2030-2039
        0x0b5a0,0x056d0,0x055b2,0x049b0,0x0a577,0x0a4b0,0x0aa50,0x1b255,0x06d20,0x0ada0,//2040-2049
        0x14b63,0x09370,0x049f8,0x04970,0x064b0,0x168a6,0x0ea50,0x06b20,0x1a6c4,0x0aae0,//2050-2059
        0x0a2e0,0x0d2e3,0x0c960,0x0d557,0x0d4a0,0x0da50,0x05d55,0x056a0,0x0a6d0,0x055d4,//2060-2069
        0x052d0,0x0a9b8,0x0a950,0x0b4a0,0x0b6a6,0x0ad50,0x055a0,0x0aba4,0x0a5b0,0x052b0,//2070-2079
        0x0b273,0x06930,0x07337,0x06aa0,0x0ad50,0x14b55,0x04b60,0x0a570,0x054e4,0x0d160,//2080-2089
        0x0e968,0x0d520,0x0daa0,0x16aa6,0x056d0,0x04ae0,0x0a9d4,0x0a2d0,0x0d150,0x0f252,//2090-2099
        0x0d520, // 2100
    ];
    return $info;
}

function lunar_leap_month($year)
{
    $info = lunar_info_table();
    return ($year >= 1900 && $year <= 2100) ? ($info[$year - 1900] & 0xf) : 0;
}

function lunar_leap_days($year)
{
    if (!lunar_leap_month($year)) return 0;
    $info = lunar_info_table();
    return ($info[$year - 1900] & 0x10000) ? 30 : 29;
}

function lunar_month_days($year, $month)
{
    $info = lunar_info_table();
    return ($info[$year - 1900] & (0x10000 >> $month)) ? 30 : 29;
}

function lunar_year_days($year)
{
    $info = lunar_info_table();
    $sum = 348;
    for ($i = 0x8000; $i > 0x8; $i >>= 1) {
        if ($info[$year - 1900] & $i) $sum++;
    }
    return $sum + lunar_leap_days($year);
}

function solar_to_lunar($y, $m, $d)
{
    $base = strtotime('1900-01-31');
    $ts = strtotime(sprintf('%04d-%02d-%02d', $y, $m, $d));
    if ($ts === false || $ts < $base) return null;
    $offset = (int)round(($ts - $base) / 86400);
    $year = 1900;
    while ($year < 2100) {
        $days = lunar_year_days($year);
        if ($offset < $days) break;
        $offset -= $days;
        $year++;
    }
    $leap = lunar_leap_month($year);
    $isLeap = false;
    $month = 1;
    for ($month = 1; $month <= 12; $month++) {
        $days = lunar_month_days($year, $month);
        if ($offset < $days) break;
        $offset -= $days;
        if ($leap > 0 && $month === $leap) {
            $ldays = lunar_leap_days($year);
            if ($offset < $ldays) {
                $isLeap = true;
                break;
            }
            $offset -= $ldays;
        }
    }
    return ['year' => $year, 'month' => $month, 'day' => $offset + 1, 'leap' => $isLeap];
}

function lunar_day_name($day)
{
    $names = ['初一','初二','初三','初四','初五','初六','初七','初八','初九','初十',
        '十一','十二','十三','十四','十五','十六','十七','十八','十九','二十',
        '廿一','廿二','廿三','廿四','廿五','廿六','廿七','廿八','廿九','三十'];
    return isset($names[$day - 1]) ? $names[$day - 1] : '';
}

function solar_term_info_table()
{
    return [0,21208,42467,63836,85337,107014,128867,150921,173149,195551,218072,240693,
        263343,285989,308563,331033,353350,375494,397447,419210,440795,462224,483532,504758];
}

function solar_term_names()
{
    return ['小寒','大寒','立春','雨水','惊蛰','春分','清明','谷雨','立夏','小满','芒种','夏至',
        '小暑','大暑','立秋','处暑','白露','秋分','寒露','霜降','立冬','小雪','大雪','冬至'];
}

function solar_term_day($year, $n)
{
    static $base = null;
    if ($base === null) $base = strtotime('1900-01-06 02:05:00 UTC');
    $info = solar_term_info_table();
    $ms = 31556925974.7 * ($year - 1900) + $info[$n] * 60000;
    $ts = $base + (int)round($ms / 1000);
    return (int)gmdate('j', $ts);
}

function next_solar_term($y, $m, $d)
{
    $names = solar_term_names();
    $today = strtotime(sprintf('%04d-%02d-%02d', $y, $m, $d));
    for ($yy = $y; $yy <= $y + 1; $yy++) {
        for ($n = 0; $n < 24; $n++) {
            $tm = intdiv($n, 2) + 1;
            $td = solar_term_day($yy, $n);
            $ts = strtotime(sprintf('%04d-%02d-%02d', $yy, $tm, $td));
            if ($ts >= $today) {
                return ['name' => $names[$n], 'year' => $yy, 'month' => $tm, 'day' => $td, 'diff' => (int)round(($ts - $today) / 86400)];
            }
        }
    }
    return null;
}

/**
 * 页头日期栏文案：2026年12月31日 星期四 农历十一月廿三 下月5日小寒
 */
function gov_date_text($timestamp = null)
{
    $timestamp = $timestamp === null ? time() : $timestamp;
    $y = (int)date('Y', $timestamp);
    $m = (int)date('n', $timestamp);
    $d = (int)date('j', $timestamp);
    $week = ['日','一','二','三','四','五','六'][(int)date('w', $timestamp)];
    $text = $y . '年' . $m . '月' . $d . '日 星期' . $week;
    $lunar = solar_to_lunar($y, $m, $d);
    if ($lunar) {
        $months = ['正','二','三','四','五','六','七','八','九','十','十一','十二'];
        $text .= ' 农历' . ($lunar['leap'] ? '闰' : '') . $months[$lunar['month'] - 1] . '月' . lunar_day_name($lunar['day']);
    }
    $term = next_solar_term($y, $m, $d);
    if ($term) {
        if ($term['diff'] === 0) {
            $text .= ' 今日' . $term['name'];
        } elseif ($term['year'] === $y && $term['month'] === $m) {
            $text .= ' ' . $term['day'] . '日' . $term['name'];
        } else {
            $text .= ' 下月' . $term['day'] . '日' . $term['name'];
        }
    }
    return $text;
}

// 伪静态：直接访问旧 .php 前台地址时 301 跳转到伪静态地址（后台与命令行不处理）
if (PHP_SAPI !== 'cli' && !empty($_SERVER['SCRIPT_NAME'])) {
    $scriptBase = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    if (BASE_URL !== '' && strpos($scriptBase, BASE_URL . '/') === 0) {
        $scriptBase = substr($scriptBase, strlen(BASE_URL));
    }
    if (strpos($scriptBase, '/backend/') !== 0
        && preg_match('~^/(index|article|category|members|join|report|service|download|download_file|contact|search|council|council_member|council_history|sitemap)\.php$~', $scriptBase)) {
        pretty_redirect_if_needed();
    }
}
