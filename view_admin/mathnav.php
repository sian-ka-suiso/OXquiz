<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" type="text/css" href="../css_admin/admin.css">
    <title>よくある間違いOXクイズ　一覧</title>
</head>
<body>
    <div class="admin-page admin-page--wide">
        <header class="admin-header">
            <div class="admin-header-text">
                <h1 class="admin-title">📘 マスナビ一覧</h1>
                <?php require('../view_admin/parts/header_role.php'); ?>
            </div>
            <div class="admin-header-actions">
                <form action="../ctrl_admin/admin.php" method="post" class="inline-form">
                    <button type="submit" class="btn btn-ghost" title="管理者トップページに戻ります">← 管理トップへ戻る</button>
                </form>
            </div>
        </header>

        <p class="admin-description">マスナビ（mathnav）の確認・追加・編集・削除ができます</p>

        <div class="admin-toolbar">
            <div class="toolbar-group">
                <form action="../ctrl_admin/mathnav.php" method="post" class="inline-form">
                    <button type="submit" class="btn btn-secondary" title="最新の解説一覧を再読み込みします">
                        <span class="btn-icon">↻</span> 更新
                    </button>
                </form>
                <?php if($is_admin): ?>
                <form action="../ctrl_admin/mathnav_insert.php" method="post" class="inline-form">
                    <button type="submit" class="btn btn-primary" title="新しい解説を追加する画面へ進みます">
                        <span class="btn-icon">＋</span> 新規追加
                    </button>
                </form>
                <?php endif; ?>
            </div>
            <!-- 検索（条件がURLに残るようGETで送る） -->
            <form action="../ctrl_admin/mathnav.php" method="get" class="toolbar-group search-form">
                <label>リンクURL
                    <input type="text" name="search_link_url" value="<?= V2H($search_link_url) ?>" placeholder="例：https://example.com" class="search-url">
                </label>
                <button type="submit" class="btn btn-primary" title="条件に合うMathNaviを表示します">検索</button>
                <a href="../ctrl_admin/mathnav.php" class="btn btn-ghost" title="検索条件をクリアして全件表示に戻します">クリア</a>
            </form>
        </div>
        <?php foreach ($arrErr as $err): ?>
        <p class="err search-err"><?= V2H($err) ?></p>
        <?php endforeach; ?>

        <div class="table-wrapper">
        <table class="admin-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>リンク名</th>
                <th>リンクURL</th>
                <th class="col-actions">操作</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($mathnav_data)): ?>
            <tr class="empty-row"><td colspan="6">条件に合うリンク名はありません</td></tr>
            <?php endif; ?>
            <?php foreach($mathnav_data as $nav): ?>
            <tr>
                <td class="col-id"><?php echo V2H($nav['id']); ?></td>
                <td><?php echo V2H($nav['link_name']); ?></td>
                <td><?php echo V2H($nav['link_url']); ?></td>
                <td class="col-actions">
                    <div class="row-actions">
                        <?php if($is_admin): ?>
                        <form action="../ctrl_admin/mathnav_update.php" method="post" class="inline-form">
                            <input type="hidden" name="id" value="<?php echo V2H($nav['id']); ?>">
                            <input type="hidden" name="link_name" value="<?php echo V2H($nav['link_name']); ?>">
                            <input type="hidden" name="link_url" value="<?php echo V2H($nav['link_url']); ?>">
                            <button type="submit" name="step" value="1" class="btn btn-small btn-edit" title="この解説の内容を編集します">✏️ 編集</button>
                        </form>
                        <form action="../ctrl_admin/mathnav_delete.php" method="post" class="inline-form">
                            <input type="hidden" name="id" value="<?php echo V2H($nav['id']); ?>">
                            <input type="hidden" name="link_name" value="<?php echo V2H($nav['link_name']); ?>">
                            <input type="hidden" name="link_url" value="<?php echo V2H($nav['link_url']); ?>">
                            <button type="submit" name="step" value="1" class="btn btn-small btn-danger" title="この解説を削除します（確認画面へ進みます）">✕ 削除</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</body>
</html>
