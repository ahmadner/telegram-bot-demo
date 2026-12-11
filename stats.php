<?php
require_once __DIR__ . '/db.php';
$db = bot_db();
json_out([
    'totals' => $db->query("SELECT COUNT(*) updates, COUNT(DISTINCT chat_id) chats, ROUND(AVG(ms),1) avg_ms FROM updates")->fetch(),
    'intents' => $db->query("SELECT COALESCE(intent,'other') intent, COUNT(*) n FROM updates GROUP BY intent ORDER BY n DESC LIMIT 8")->fetchAll(),
]);
