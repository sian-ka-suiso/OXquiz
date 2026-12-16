<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" type="text/css" href="../css_admin/admin.css">
    <title>よくある間違いOXクイズ　Excel出力</title>
</head>
<body>
    <div class="admin-page admin-page--wide">
        <header class="admin-header">
            <div class="admin-header-text">
                <h1 class="admin-title">📊 Excel出力</h1>
                <?php require('../view_admin/parts/header_role.php'); ?>
            </div>
            <div class="admin-header-actions">
                <form action="../ctrl_admin/admin.php" method="post" class="inline-form">
                    <button type="submit" class="btn btn-ghost" title="管理者トップページに戻ります">← 管理トップへ戻る</button>
                </form>
            </div>
        </header>

        <p class="admin-description">出力するクラスを選び、内容を確認してから出力してください</p>

        <?php if (empty($classes)): ?>
        <div class="notice notice-info">
            <span class="notice-icon">ℹ</span>
            <span>担当しているクラスがありません。</span>
        </div>
        <?php else: ?>
        <div class="admin-toolbar">
            <!-- クラス選択（選択中のクラスがURLに残るようGETで送る） -->
            <form action="../ctrl_admin/export.php" method="get" class="toolbar-group search-form">
                <label>クラス
                    <select name="class_id">
                        <option value="">選択してください</option>
                        <?php foreach ($classes as $class): ?>
                        <option value="<?= V2H($class['id']) ?>" <?= (string)$class_id === (string)$class['id'] ? 'selected' : '' ?>><?= V2H($class['class_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn btn-primary" title="選択したクラスの出力内容を表示します">表示</button>
            </form>
        </div>
        <?php if (isset($arrErr['class_id'])): ?>
        <p class="err search-err"><?= V2H($arrErr['class_id']) ?></p>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($selected_class !== null): ?>
        <!-- 出力ボタン（アカウント一覧が長くなっても探さなくて済むよう、一覧より上に置く） -->
        <div class="admin-panel export-panel">
            <p class="panel-heading">📥 Excelで出力するチャプターを選んでください</p>
            <?php if (isset($arrErr['chapter_ids'])): ?>
            <p class="err"><?= V2H($arrErr['chapter_ids']) ?></p>
            <?php endif; ?>
            <?php if (empty($chapters)): ?>
            <p class="toolbar-hint">チャプターが登録されていません</p>
            <?php else: ?>
            <form action="../ctrl_admin/export.php" method="post" id="export-form">
                <input type="hidden" name="class_id" value="<?= V2H($selected_class['id']) ?>">
                <input type="hidden" name="export" value="1">
                <div class="export-chapter-list">
                    <?php foreach ($chapters as $chapter): ?>
                    <label class="chapter-check">
                        <input type="checkbox" name="chapter_ids[]" value="<?= V2H($chapter['id']) ?>" <?= in_array((string)$chapter['id'], $chapter_ids, true) ? 'checked' : '' ?>>
                        <span><?= V2H($chapter['name']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <div class="export-actions">
                    <button type="button" class="btn btn-secondary" id="toggle-all" title="すべてのチャプターを選択／解除します">すべて選択</button>
                    <button type="submit" class="btn btn-export" title="選択したチャプターをExcelファイルで出力します">📥 選択したチャプターのデータを出力</button>
                </div>
            </form>
            <p class="toolbar-hint">1つ選んだ場合はExcelファイル、複数選んだ場合はチャプターごとのExcelファイルをまとめたZIPファイルでダウンロードされます</p>
            <p class="toolbar-hint">シート構成：1枚目はアカウント一覧、2枚目以降はセクションごとに「（最新）」「（初回）」の2シートずつ（〇：正解、✕：不正解、－：未回答。アカウントIDの順で出力）</p>
            <script>
                // 「すべて選択」「すべて解除」の切り替え
                (function () {
                    const toggle = document.getElementById('toggle-all');
                    const boxes = document.querySelectorAll('#export-form input[name="chapter_ids[]"]');
                    const updateLabel = function () {
                        const allChecked = Array.from(boxes).every(function (b) { return b.checked; });
                        toggle.textContent = allChecked ? 'すべて解除' : 'すべて選択';
                    };
                    toggle.addEventListener('click', function () {
                        const allChecked = Array.from(boxes).every(function (b) { return b.checked; });
                        boxes.forEach(function (b) { b.checked = !allChecked; });
                        updateLabel();
                    });
                    boxes.forEach(function (b) { b.addEventListener('change', updateLabel); });
                    updateLabel();
                })();
            </script>
            <?php endif; ?>
        </div>

        <div class="admin-panel">
            <p class="panel-heading">出力するクラス</p>
            <table class="admin-form-table">
                <tr><th>クラスID</th><td class="field-value"><?= V2H($selected_class['id']) ?></td></tr>
                <tr><th>授業名</th><td class="field-value"><?= V2H($selected_class['class_name']) ?></td></tr>
                <tr><th>年度</th><td class="field-value"><?= V2H($selected_class['year']) ?></td></tr>
                <tr><th>学期</th><td class="field-value"><?= V2H($selected_class['semester']) ?></td></tr>
                <tr><th>曜日・時限</th><td class="field-value"><?= V2H($selected_class['date']) ?></td></tr>
                <tr><th>登録アカウント数</th><td class="field-value"><?= count($class_users) ?>人</td></tr>
            </table>

            <p class="panel-heading">出力対象のアカウント</p>
            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>メールアドレス</th>
                        <th>アカウント名</th>
                        <th>登録日</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($class_users)): ?>
                    <tr class="empty-row"><td colspan="4">このクラスに所属するアカウントはありません</td></tr>
                    <?php endif; ?>
                    <?php foreach ($class_users as $class_user): ?>
                    <tr>
                        <td class="col-id"><?= V2H($class_user['id']) ?></td>
                        <td><?= V2H($class_user['email']) ?></td>
                        <td><?= V2H((string)$class_user['user_name']) ?></td>
                        <td><?= V2H($class_user['created_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
