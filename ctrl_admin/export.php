<?php
//**************************************************
// 初期処理
//**************************************************
    session_start();

    require_once('../model/dbconnect.php');

    require_once('../model/dbfunction_admin.php');

    // Excel出力で利用する
    require_once('../vendor/autoload.php');
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
    use PhpOffice\PhpSpreadsheet\Style\Fill;
    use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
    use PhpOffice\PhpSpreadsheet\Style\Conditional;
//**************************************************
// ログインチェック
//**************************************************
    if(!isset($_SESSION['admin_is_login']) || $_SESSION['admin_is_login'] !== true){
        header("location: adm_login.php"); // 管理者ログイン画面に戻す
        exit();
    }
//**************************************************
// 変数取得
//**************************************************
    // ログイン中ユーザーの情報と権限フラグ
    $user_id    = isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : 0;
    $is_admin   = isset($_SESSION['admin_is_admin']) ? $_SESSION['admin_is_admin'] : 0;
    $is_teacher = isset($_SESSION['admin_is_teacher']) ? $_SESSION['admin_is_teacher'] : 0;

    // 選択されたクラスID（表示はGET、出力はPOSTで受け取る）
    $class_id = "";
    if (isset($_POST['class_id'])) {
        $class_id = $_POST['class_id'];
    } elseif (isset($_GET['class_id'])) {
        $class_id = $_GET['class_id'];
    }
    // 出力するチャプターID（チェックボックスから配列でPOSTされる）
    $chapter_ids = (isset($_POST['chapter_ids']) && is_array($_POST['chapter_ids'])) ? $_POST['chapter_ids'] : [];
    $is_export = isset($_POST['export']) && $_POST['export'] === "1";
    $arrErr = array();
//**************************************************
// データ取得
//**************************************************
    // 選択できるクラス（管理者は全クラス、教員は担当クラスのみ）
    $classes = $is_admin ? getClasses() : getClasses($user_id);
    // 出力ボタンとして並べるチャプター（表示順）
    $chapters = getChapters();
//**************************************************
// 入力確認
//**************************************************
    // 選択肢にないクラス（担当外のクラスなど）は選択されていない扱いにする
    $selected_class = null;
    foreach ($classes as $class) {
        if ((string)$class['id'] === (string)$class_id) {
            $selected_class = $class;
            break;
        }
    }
    if ($class_id !== "" && $selected_class === null) {
        $arrErr['class_id'] = "選択できないクラスです";
    }

    // 選ばれたチャプターのうち、実在するものだけを出力対象にする（並びはチャプターの表示順）
    $chapter_ids = array_map('strval', $chapter_ids);
    $selected_chapters = [];
    foreach ($chapters as $chapter) {
        if (in_array((string)$chapter['id'], $chapter_ids, true)) {
            $selected_chapters[] = $chapter;
        }
    }
    if ($is_export && empty($selected_chapters)) {
        $arrErr['chapter_ids'] = "出力するチャプターを1つ以上選んでください";
    }
//**************************************************
// 出力データ取得
//**************************************************
    // 選択したクラスに所属する学生の一覧
    $class_users = ($selected_class !== null) ? getClassUsers((int)$selected_class['id']) : [];

//**************************************************
// Excel出力
//**************************************************
    if ($is_export && $selected_class !== null && !empty($selected_chapters)) {
        $date = date('Ymd');
        if (ob_get_length()) ob_end_clean();

        if (count($selected_chapters) === 1) {
            // [1つだけ選択] Excelファイルをそのまま返す
            $chapter = $selected_chapters[0];
            $spreadsheet = buildChapterSpreadsheet($selected_class, $chapter, $class_users);

            $filename = makeFileName('OXquiz解答集計_' . $selected_class['class_name'] . '_' . $chapter['name'] . '_' . $date) . '.xlsx';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode($filename));
            header('Cache-Control: max-age=0');

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            exit();
        }

        // [複数選択] チャプターごとのExcelファイルを1つのZIPにまとめて返す
        // （1回のリクエストで返せるファイルは1つだけのため）
        $zip_path = tempnam(sys_get_temp_dir(), 'oxquiz_export_');
        $zip = new ZipArchive();
        if ($zip->open($zip_path, ZipArchive::OVERWRITE) !== true) {
            exit('ZIPファイルを作成できませんでした');
        }

        $used_names = [];
        foreach ($selected_chapters as $chapter) {
            $spreadsheet = buildChapterSpreadsheet($selected_class, $chapter, $class_users);

            // Excelファイルをメモリ上に書き出し、その中身をZIPに追加する
            ob_start();
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $xlsx_data = ob_get_clean();

            // ZIP内のファイル名（同じチャプター名があった場合はIDを付けて区別）
            $name = makeFileName('OXquiz解答集計_' . $selected_class['class_name'] . '_' . $chapter['name'] . '_' . $date);
            if (in_array($name, $used_names, true)) {
                $name .= '_ID' . $chapter['id'];
            }
            $used_names[] = $name;
            $zip->addFromString($name . '.xlsx', $xlsx_data);

            // 次のチャプターに進む前にメモリを解放
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $writer, $xlsx_data);
        }
        $zip->close();

        $filename = makeFileName('OXquiz解答集計_' . $selected_class['class_name'] . '_' . $date) . '.zip';
        header('Content-Type: application/zip');
        header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode($filename));
        header('Content-Length: ' . filesize($zip_path));
        header('Cache-Control: max-age=0');
        readfile($zip_path);
        unlink($zip_path); // 一時ファイルを削除
        exit();
    }
//**************************************************
// HTMLを出力
//**************************************************
    require_once('../view_admin/export.php');

//**************************************************
// 以下、このページだけで使う関数
//**************************************************
// 1つのチャプターについてExcelのブックを作る
// シート構成：[1枚目] アカウント一覧　[2枚目以降] セクションごとに「最新」「初回」の2枚ずつ
function buildChapterSpreadsheet(array $class, array $chapter, array $class_users){
    $answer_status = getChapterAnswerStatus((int)$class['id'], (int)$chapter['id']);
    $first_answers = getChapterFirstAnswers((int)$class['id'], (int)$chapter['id']);

    $spreadsheet = new Spreadsheet();

    // [1枚目] アカウント一覧
    $rows = [['ID', '学籍番号', 'ユーザー名', '登録日']];
    foreach ($class_users as $u) {
        $rows[] = [$u['id'], extractStudentId($u['email']), $u['user_name'], $u['created_at']];
    }
    writeSheet($spreadsheet->getActiveSheet()->setTitle('アカウント一覧'), $rows);

    // [2枚目以降] セクションごとに「最新」「初回」の2枚ずつ
    // DBからは「学生×問」の縦長データで取れるので、セクションごとに 学生→問→結果 の形にまとめ直す
    // 結果は true（正解）／false（不正解）／null（未回答）
    $latest_sections = groupBySection($answer_status, function ($r) {
        return ($r['status'] === null) ? null : ($r['status'] === 'correct');
    });
    $first_sections = groupBySection($first_answers, function ($r) {
        return ($r['is_correct'] === null) ? null : ((int)$r['is_correct'] === 1);
    });

    $used_titles = ['アカウント一覧'];
    foreach ($latest_sections as $section_id => $section) {
        $sheet = $spreadsheet->createSheet()->setTitle(makeSheetTitle($section['name'], '（最新）', $used_titles));
        writeSheet($sheet, buildResultRows($section, $class_users), 2, 'D');
        decorateResultSheet($sheet);

        $sheet = $spreadsheet->createSheet()->setTitle(makeSheetTitle($section['name'], '（初回）', $used_titles));
        writeSheet($sheet, buildResultRows($first_sections[$section_id], $class_users), 2, 'D');
        decorateResultSheet($sheet);
    }

    // デフォルトで開くシートの設定：0は1枚目
    $spreadsheet->setActiveSheetIndex(0);
    return $spreadsheet;
}

// ファイル名に使えない文字（\ / : * ? " < > |）を取り除く
// ZIP内では「/」がフォルダの区切りになってしまうため、特に必要
function makeFileName(string $name){
    return str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|'], '', $name);
}

// メールアドレスから学籍番号を取り出す（学生以外のアドレスは null）
function extractStudentId(string $email){
    if (preg_match('/^[a-z](\d{7})@st\.kanazawa-it\.ac\.jp$/i', $email, $m)) {
        return $m[1];
    }
    return null;
}

// 縦長の行（学生×問）をセクションごとにまとめる
// 戻り値：[section_id => ['name' => 節名, 'question_ids' => [問ID...], 'results' => [user_id => [question_id => 結果]]]]
// 行は アカウントID → 節 → 問 の順に並んでいるので、節と問の並びはDBの表示順のまま残る
// $judge：1行を受け取り、true（正解）／false（不正解）／null（未回答）を返す関数
function groupBySection(array $rows, callable $judge){
    $sections = [];
    foreach ($rows as $r) {
        $sid = $r['section_id'];
        $qid = $r['question_id'];
        if (!isset($sections[$sid])) {
            $sections[$sid] = ['name' => $r['section_name'], 'question_ids' => [], 'results' => []];
        }
        if (!in_array($qid, $sections[$sid]['question_ids'], true)) {
            $sections[$sid]['question_ids'][] = $qid;
        }
        $sections[$sid]['results'][$r['user_id']][$qid] = $judge($r);
    }
    return $sections;
}

// 1つのセクションについて「学生1人＝1行、問題が横に並ぶ」2次元配列を作る
// 見出しは2行：1行目「問N」、2行目「ID:問題ID」
// （問題の追加・並び替えで「問N」の番号はずれるため、どの問題かを問題IDで特定できるようにする）
// 回答数：答えたことのある問の数　正答数：○の数
function buildResultRows(array $section, array $class_users){
    $header1 = ['ID', '学籍番号', 'ユーザー名', '回答数', '正答数'];
    $header2 = [null, null, null, null, null]; // 左の5列は1行目と縦に結合するので空にしておく
    foreach ($section['question_ids'] as $i => $qid) {
        $header1[] = '問' . ($i + 1);
        $header2[] = 'ID:' . $qid;
    }
    $rows = [$header1, $header2];

    foreach ($class_users as $u) {
        $results = isset($section['results'][$u['id']]) ? $section['results'][$u['id']] : [];
        $answered = 0;
        $correct  = 0;
        $marks    = [];
        foreach ($section['question_ids'] as $qid) {
            $result = isset($results[$qid]) ? $results[$qid] : null;
            if ($result === null) {
                $marks[] = '－';
            } else {
                $answered++;
                if ($result) {
                    $correct++;
                    $marks[] = '○';
                } else {
                    $marks[] = '×';
                }
            }
        }
        $rows[] = array_merge([$u['id'], extractStudentId($u['email']), $u['user_name'], $answered, $correct], $marks);
    }
    return $rows;
}

// Excelのシート名を作る
// シート名のルール：31文字まで、 : \ / ? * [ ] は使えない、同じブック内で重複できない
function makeSheetTitle(string $name, string $suffix, array &$used_titles){
    $name = str_replace([':', '\\', '/', '?', '*', '[', ']'], '', $name);
    $max  = 31 - mb_strlen($suffix);
    $title = mb_substr($name, 0, $max) . $suffix;

    // 重複したら (2), (3)... を付ける
    $count = 2;
    while (in_array($title, $used_titles, true)) {
        $num = '(' . $count . ')';
        $title = mb_substr($name, 0, $max - mb_strlen($num)) . $num . $suffix;
        $count++;
    }
    $used_titles[] = $title;
    return $title;
}

// 2次元配列をA1から書き込み、見出し行の装飾と列幅の調整をする
// $header_rows：見出しの行数
// $center_from：この列から右を中央揃えにし、この列の左で固定する（例：'D'）。空なら見出し行だけ固定
function writeSheet(Worksheet $sheet, array $rows, int $header_rows = 1, string $center_from = ''){
    // 第4引数 true：0 を空白にせず、NULL だけを空白にする
    $sheet->fromArray($rows, null, 'A1', true);

    $last_column = $sheet->getHighestColumn();
    $last_row    = $sheet->getHighestRow();
    $header_range = 'A1:' . $last_column . $header_rows;
    // 太字
    $sheet->getStyle($header_range)->getFont()->setBold(true);
    // 塗りつぶしの種類と色
    $sheet->getStyle($header_range)->getFill()->setFillType(Fill::FILL_SOLID);
    $sheet->getStyle($header_range)->getFill()->getStartColor()->setARGB('FFDDEBF7');

    // 見出しの下の行（データの1行目）
    $first_data_row = $header_rows + 1;

    if ($center_from !== '') {
        // 回答数・正答数・○×の列を中央揃え
        $sheet->getStyle($center_from . '1:' . $last_column . $last_row)
              ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        // 見出し行と、学生の列（ID〜ユーザー名）を固定（右にスクロールしても誰の行かわかる）
        $sheet->freezePane($center_from . $first_data_row);
    } else {
        // 見出し行を固定（スクロールしても見出しが残る）
        $sheet->freezePane('A' . $first_data_row);
    }

    // 幅調整（range('A', 'AB') は2文字の列を扱えないため、列番号で回す）
    $last_index = Coordinate::columnIndexFromString($last_column);
    for ($i = 1; $i <= $last_index; $i++) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
    }
}

// セクションのシート用の追加の装飾
// ・ID〜正答数の見出しを2行分縦に結合
// ・○×に色を付ける（条件付き書式：範囲に1回ルールを設定するだけで、各セルの値に応じて色が付く）
function decorateResultSheet(Worksheet $sheet){
    // 左の5列（ID・学籍番号・ユーザー名・回答数・正答数）の見出しを結合
    foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
        $sheet->mergeCells($col . '1:' . $col . '2');
        $sheet->getStyle($col . '1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }

    // 問題がないセクションは○×の列がないので終了
    $last_column = $sheet->getHighestColumn();
    if (Coordinate::columnIndexFromString($last_column) < 6) {
        return;
    }
    $last_row = $sheet->getHighestRow();
    if ($last_row < 3) {
        return; // 学生がいない
    }
    $mark_range = 'F3:' . $last_column . $last_row;

    // ○：緑
    $correct = new Conditional();
    $correct->setConditionType(Conditional::CONDITION_CELLIS)
            ->setOperatorType(Conditional::OPERATOR_EQUAL)
            ->addCondition('"○"');
    $correct->getStyle()->getFont()->getColor()->setARGB('FF237A44');
    $correct->getStyle()->getFill()->setFillType(Fill::FILL_SOLID);
    $correct->getStyle()->getFill()->getStartColor()->setARGB('FFE7F5EC');
    $correct->getStyle()->getFill()->getEndColor()->setARGB('FFE7F5EC');

    // ×：赤
    $wrong = new Conditional();
    $wrong->setConditionType(Conditional::CONDITION_CELLIS)
          ->setOperatorType(Conditional::OPERATOR_EQUAL)
          ->addCondition('"×"');
    $wrong->getStyle()->getFont()->getColor()->setARGB('FFA83A31');
    $wrong->getStyle()->getFill()->setFillType(Fill::FILL_SOLID);
    $wrong->getStyle()->getFill()->getStartColor()->setARGB('FFFBEAE8');
    $wrong->getStyle()->getFill()->getEndColor()->setARGB('FFFBEAE8');

    $sheet->getStyle($mark_range)->setConditionalStyles([$correct, $wrong]);
}
?>
