<?php
require_once __DIR__ . '/_common.php';

function bot_db(): PDO
{
    return demo_db('chatbot', function (PDO $db) {
        $db->exec(<<<SQL
CREATE TABLE kb (id INTEGER PRIMARY KEY, intent TEXT NOT NULL, keywords TEXT NOT NULL, answer TEXT NOT NULL, buttons TEXT NOT NULL DEFAULT '[]');
CREATE TABLE updates (id INTEGER PRIMARY KEY, chat_id INTEGER NOT NULL, kind TEXT NOT NULL, text TEXT, intent TEXT, ms REAL NOT NULL, created_at TEXT NOT NULL);
CREATE INDEX idx_updates_chat ON updates(chat_id);
SQL);
        $kb = [
            ['registration', 'register registration enroll enrol courses add drop semester schedule timetable sign up',
             "📝 <b>Course registration</b>\nRegistration for the spring semester opens on the student portal two weeks before classes. Add/drop stays open for the first 7 days.\n\nTip: check prerequisites first, the portal blocks courses you are not eligible for.", ['Exam dates', 'Fees']],
            ['exams', 'exam exams final midterm test date dates schedule when results grades',
             "🗓 <b>Exams</b>\nMidterms run in week 8 and finals in weeks 15 to 16. Your personal exam timetable appears in the portal under <i>My exams</i> about 10 days before.\nResults are published within 7 working days.", ['Grades appeal', 'Library hours']],
            ['appeal', 'appeal grade grades review mark marks recheck complaint',
             "⚖️ <b>Grade appeal</b>\nSubmit an appeal within 3 working days of the result. A second examiner reviews the paper and you get a reply by email within 10 days.", []],
            ['fees', 'fee fees pay payment tuition cost price installment instalment bank money',
             "💳 <b>Tuition and payments</b>\nYou can pay in 3 instalments: 40% before registration, 30% by week 6, 30% by week 12. Pay online by card or at any partner bank branch.", ['Scholarships']],
            ['scholarship', 'scholarship scholarships grant discount aid financial support',
             "🎓 <b>Scholarships</b>\nMerit scholarships cover 25 to 100% of tuition for students with a GPA above 3.5. Need-based aid applications open in September.", []],
            ['library', 'library book books borrow hours open opening study room reserve',
             "📚 <b>Library</b>\nOpen Sunday to Thursday 8:00 to 20:00, Saturday 9:00 to 15:00. You can borrow up to 5 books for 14 days and reserve study rooms online.", ['Find a book']],
            ['book', 'find search pdf ebook download textbook',
             "🔎 Search the digital library by title or course code. Most core textbooks have an e-book copy you can read online with your student account.", []],
            ['wifi', 'wifi wi-fi internet network password connect eduroam',
             "📶 <b>Campus Wi-Fi</b>\nConnect to <code>Campus-Secure</code> and sign in with your student ID and portal password. Guests use <code>Campus-Guest</code> with a daily code from reception.", []],
            ['transcript', 'transcript certificate document letter enrollment proof official',
             "📄 <b>Documents</b>\nOrder an official transcript or enrolment letter from the portal. Digital copies arrive in 1 working day; printed, stamped copies in 3.", []],
            ['housing', 'housing dorm dorms dormitory accommodation room residence',
             "🏠 <b>Student housing</b>\nDorm rooms are assigned by distance from home and seniority. Apply before July 31 for the autumn semester.", []],
            ['contact', 'contact phone email office help support human staff advisor',
             "☎️ <b>Student services</b>\nVisit the student services office (Building A, ground floor) Sunday to Thursday 8:30 to 15:30, or write to the help desk from the portal.", []],
            ['hello', 'hi hello hey salam marhaba good morning evening thanks thank',
             "Hi! 👋 I am the Campus Helper bot. Ask me about registration, exams, fees, the library or campus Wi-Fi.", ['Registration', 'Exam dates', 'Fees', 'Library hours']],
        ];
        $q = $db->prepare('INSERT INTO kb (intent, keywords, answer, buttons) VALUES (?,?,?,?)');
        foreach ($kb as $k) {
            $k[3] = json_encode($k[3]);
            $q->execute($k);
        }
        // A little seeded history so the analytics panel is not empty.
        $rand = seeded(2201);
        $intents = array_column($kb, 0);
        $u = $db->prepare("INSERT INTO updates (chat_id, kind, text, intent, ms, created_at) VALUES (?, 'message', NULL, ?, ?, datetime('now', ?))");
        for ($i = 0; $i < 240; $i++) {
            $u->execute([1000 + $rand(1, 60), $intents[$rand(0, count($intents) - 1)], $rand(8, 40) / 1.0, '-' . $rand(1, 6 * 24 * 60) . ' minute']);
        }
    });
}

/** Score each knowledge-base entry by keyword overlap, a stand-in for the OpenAI call used in production. */
function bot_match(PDO $db, string $text): ?array
{
    $words = preg_split('/[^a-z0-9\-]+/', strtolower($text), -1, PREG_SPLIT_NO_EMPTY);
    if (!$words) {
        return null;
    }
    $best = null;
    $bestScore = 0;
    foreach ($db->query('SELECT * FROM kb') as $row) {
        $kw = array_flip(explode(' ', $row['keywords']));
        $score = 0;
        foreach ($words as $w) {
            if (isset($kw[$w])) {
                $score += 2;
            } elseif (strlen($w) > 3) {
                foreach ($kw as $k => $_) {
                    if (strlen($k) > 3 && (str_starts_with($k, $w) || str_starts_with($w, $k))) {
                        $score += 1;
                        break;
                    }
                }
            }
        }
        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $row;
        }
    }
    return $bestScore >= 2 ? $best : null;
}
