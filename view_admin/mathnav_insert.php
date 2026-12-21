<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" type="text/css" href="../css_admin/admin.css">
    <title>よくある間違いOXクイズ　マスナビ追加</title>
</head>
<body>
    <div class="admin-page admin-page--wide">
        <header class="admin-header">
            <div class="admin-header-text">
                <h1 class="admin-title">マスナビの新規追加</h1>
                <?php require('../view_admin/parts/header_role.php'); ?>
            </div>
        </header>

        <p class="admin-description">内容を入力して追加してください</p>

        <div class="admin-panel">
            <form id="mathnavInsertForm" action="../ctrl_admin/mathnav_insert.php" method="post">
                <table class="admin-form-table">
                    <tr>
                        <th>クエスチョンID</th>
                        <td>
                            <input type="text" name="question_id" value="<?= $question_id ?>">
                            <span class="err"><?= isset($arrErr['question_id']) ? $arrErr['question_id'] : "" ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th>マスナビID</th>
                        <td>
                            <input type="text" name="mathnav_id" value="<?= $mathnav_id ?>">
                            <span class="err"><?= isset($arrErr['mathnav_id']) ? $arrErr['mathnav_id'] : "" ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th>表示順</th>
                        <td>
                            <input type="text" name="order_number" value="<?= $order_number ?>">
                            <span class="err"><?= isset($arrErr['order_number']) ? $arrErr['order_number'] : "" ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th>リンク名</th>
                        <td>
                            <input type="text" name="link_name" value="<?= $link_name ?>">
                            <span class="err"><?= isset($arrErr['link_name']) ? $arrErr['link_name'] : "" ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th>リンクURL</th>
                        <td>
                            <input type="text" name="link_url" value="<?= $link_url ?>">
                            <span class="err"><?= isset($arrErr['link_url']) ? $arrErr['link_url'] : "" ?></span>
                        </td>
                    </tr>
                </table>
                <input type="hidden" name="step" value="1">
            </form>
            <div class="form-actions">
                <button type="submit" form="mathnavInsertForm" class="btn btn-primary" title="入力内容の確認画面へ進みます">確認画面へ進む</button>
                <form action="../ctrl_admin/mathnav.php" method="post" class="inline-form">
                    <input type="hidden" name="step" value="">
                    <button type="submit" class="btn btn-secondary" title="追加せずに一覧へ戻ります">← キャンセルして戻る</button>
                </form>
            </div>

        <div class="table-wrapper">
        <table class="admin-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>リンク名</th>
                <th>リンクURL</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($mathnav_data)): ?>
            <tr class="empty-row"><td colspan="3">条件に合うリンク名はありません</td></tr>
            <?php endif; ?>
            <?php foreach($mathnav_data as $nav): ?>
            <tr>
                <td class="col-id"><?php echo V2H($nav['id']); ?></td>
                <td><?php echo V2H($nav['link_name']); ?></td>
                <td><?php echo V2H($nav['link_url']); ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        </div>
    </div>
</body>
</html>
