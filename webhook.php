<?php
/**
 * Telegram-style webhook (demo).
 * Accepts a Telegram Update object (message or callback_query) and returns the
 * Bot API calls the bot would make (sendMessage, answerCallbackQuery, ...).
 */
require_once __DIR__ . '/db.php';

$t0 = microtime(true);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(['ok' => false, 'description' => 'POST a Telegram Update object'], 405);
}
csrf_check();
if (!rate_limit('bot', 30, 60)) {
    json_out(['ok' => false, 'description' => 'Too Many Requests: retry after 60', 'parameters' => ['retry_after' => 60]], 429);
}
$update = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($update) || (!isset($update['message']) && !isset($update['callback_query']))) {
    json_out(['ok' => false, 'description' => 'Bad Request: update must contain message or callback_query'], 400);
}

$db = bot_db();
$calls = [];
$intent = null;

$quiz = [
    ['How many books can a student borrow at once?', ['3', '5', '10'], 1],
    ['When do midterm exams usually run?', ['Week 4', 'Week 8', 'Week 12'], 1],
    ['How many tuition instalments are allowed?', ['2', '3', '6'], 1],
];

$send = function (int $chat, string $text, array $buttons = [], bool $inline = false) use (&$calls) {
    $call = ['method' => 'sendMessage', 'chat_id' => $chat, 'text' => $text, 'parse_mode' => 'HTML'];
    if ($buttons) {
        $call['reply_markup'] = $inline
            ? ['inline_keyboard' => array_map(fn ($b) => [$b], $buttons)]
            : ['keyboard' => array_chunk(array_map(fn ($b) => ['text' => $b], $buttons), 2), 'resize_keyboard' => true];
    }
    $calls[] = $call;
};

if (isset($update['callback_query'])) {
    $cq = $update['callback_query'];
    $chat = (int) ($cq['message']['chat']['id'] ?? 0);
    $data = (string) ($cq['data'] ?? '');
    $intent = 'quiz';
    if (preg_match('/^quiz:(\d+):(\d+)$/', $data, $m) && isset($quiz[(int) $m[1]])) {
        [$question, $opts, $right] = $quiz[(int) $m[1]];
        $ok = (int) $m[2] === $right;
        $calls[] = ['method' => 'answerCallbackQuery', 'callback_query_id' => $cq['id'] ?? '0', 'text' => $ok ? '✅ Correct!' : '❌ Not quite'];
        $send($chat, ($ok ? '✅ Correct! ' : '❌ The answer is <b>' . $opts[$right] . '</b>. ') . 'Type /quiz for another question.');
    } else {
        $calls[] = ['method' => 'answerCallbackQuery', 'callback_query_id' => $cq['id'] ?? '0'];
    }
} else {
    $msg  = $update['message'];
    $chat = (int) ($msg['chat']['id'] ?? 0);
    $name = mb_substr((string) ($msg['from']['first_name'] ?? 'there'), 0, 30);
    $text = trim(mb_substr((string) ($msg['text'] ?? ''), 0, 400));
    $cmd  = strtolower(strtok($text, ' @') ?: '');

    switch ($cmd) {
        case '/start':
            $intent = 'start';
            $send($chat, "Welcome, <b>" . htmlspecialchars($name) . "</b>! 🎓\nI am <b>Campus Helper</b>. Ask me anything about student life in plain words, or pick a topic below.", ['Registration', 'Exam dates', 'Fees', 'Library hours', 'Campus Wi-Fi', 'Contact']);
            break;
        case '/help':
            $intent = 'help';
            $send($chat, "<b>Commands</b>\n/start – welcome menu\n/quiz – quick quiz with inline buttons\n/stats – live bot statistics\n/help – this list\n\nOr just type a question, e.g. <i>when are the finals?</i>");
            break;
        case '/quiz':
            $intent = 'quiz';
            $i = random_int(0, count($quiz) - 1);
            [$question, $opts] = $quiz[$i];
            $calls[] = [
                'method' => 'sendMessage', 'chat_id' => $chat, 'text' => "🧠 <b>Quiz</b>\n$question", 'parse_mode' => 'HTML',
                'reply_markup' => ['inline_keyboard' => [array_map(fn ($o, $k) => ['text' => $o, 'callback_data' => "quiz:$i:$k"], $opts, array_keys($opts))]],
            ];
            break;
        case '/stats':
            $intent = 'stats';
            $s = $db->query("SELECT COUNT(*) n, COUNT(DISTINCT chat_id) chats, ROUND(AVG(ms),1) ms FROM updates WHERE created_at >= datetime('now','-7 day')")->fetch();
            $send($chat, "📊 <b>Last 7 days</b>\nUpdates handled: <b>{$s['n']}</b>\nUnique chats: <b>{$s['chats']}</b>\nAverage reply time: <b>{$s['ms']} ms</b>");
            break;
        default:
            if ($text === '') {
                $send($chat, 'I can only read text messages for now. ✍️');
                break;
            }
            $hit = bot_match($db, $text);
            if ($hit) {
                $intent = $hit['intent'];
                $calls[] = ['method' => 'sendChatAction', 'chat_id' => $chat, 'action' => 'typing'];
                $send($chat, $hit['answer'], json_decode($hit['buttons'], true));
            } else {
                $intent = 'fallback';
                $send($chat, "🤔 I am not sure about that one. I can help with registration, exams, fees, the library, housing or Wi-Fi. Try rephrasing, or type /help.", ['Registration', 'Exam dates', 'Fees']);
            }
    }
}

$ms = round((microtime(true) - $t0) * 1000, 2);
$db->prepare("INSERT INTO updates (chat_id, kind, text, intent, ms, created_at) VALUES (?,?,?,?,?,datetime('now'))")
   ->execute([$chat, isset($update['callback_query']) ? 'callback_query' : 'message', null, $intent, $ms]);

json_out(['ok' => true, 'intent' => $intent, 'processing_ms' => $ms, 'result' => $calls]);
