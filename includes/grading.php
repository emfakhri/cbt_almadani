<?php
require_once __DIR__.'/app.php';

function normalize_answer($value) {
    $value = trim((string)$value);
    $value = preg_replace('/\s+/u', ' ', $value);
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}

function calculate_exam_grade($examId, $studentId) {
    $exam = one("SELECT id FROM exams WHERE id=?", 'i', (int)$examId);
    if (!$exam) return null;
    $questions = all("SELECT q.id,q.type,q.score,COALESCE(eq.score_override,q.score) AS effective_score
                      FROM exam_questions eq JOIN questions q ON q.id=eq.question_id
                      WHERE eq.exam_id=? ORDER BY eq.sort_order,eq.id", 'i', (int)$examId);
    if (!$questions) {
        q("INSERT INTO grades(exam_id,student_id,automatic_score,final_score,status) VALUES(?,?,0,0,'draft')
           ON DUPLICATE KEY UPDATE automatic_score=0, final_score=COALESCE(manual_score,0), updated_at=NOW()", 'ii', (int)$examId, (int)$studentId);
        return 0.0;
    }
    $answers = [];
    foreach (all("SELECT question_id,answer_text,answer_data FROM student_answers WHERE exam_id=? AND student_id=?", 'ii', (int)$examId, (int)$studentId) as $a) {
        $answers[(int)$a['question_id']] = $a;
    }
    $earned = 0.0;
    $possible = 0.0;
    foreach ($questions as $qst) {
        $qid = (int)$qst['id'];
        $points = (float)$qst['effective_score'];
        $possible += max(0, $points);
        $a = $answers[$qid] ?? null;
        $correct = false;
        $type = $qst['type'];
        $options = all("SELECT option_code,option_text,match_key,is_correct FROM question_options WHERE question_id=? ORDER BY sort_order,id", 'i', $qid);
        if ($a) {
            if ($type === 'pilihan_ganda' || $type === 'benar_salah') {
                $ans = trim((string)$a['answer_text']);
                foreach ($options as $o) if ((string)($o['option_code'] ?? '') === $ans && (int)$o['is_correct'] === 1) { $correct = true; break; }
            } elseif ($type === 'pilihan_ganda_kompleks') {
                $selected = json_decode((string)$a['answer_data'], true);
                if (!is_array($selected)) $selected = $a['answer_text'] !== '' ? preg_split('/\s*,\s*/', $a['answer_text']) : [];
                $selected = array_values(array_unique(array_map('strval', $selected)));
                $correctSet = [];
                foreach ($options as $o) if ((int)$o['is_correct'] === 1) $correctSet[] = (string)$o['option_code'];
                sort($selected); sort($correctSet); $correct = ($selected === $correctSet);
            } elseif ($type === 'menjodohkan') {
                $selected = json_decode((string)$a['answer_data'], true);
                if (!is_array($selected)) $selected = [];
                $correct = count($selected) === count($options) && count($options) > 0;
                if ($correct) foreach ($options as $o) {
                    $code = (string)$o['option_code'];
                    if (!array_key_exists($code, $selected) || normalize_answer($selected[$code]) !== normalize_answer($o['match_key'])) { $correct = false; break; }
                }
            } elseif ($type === 'isian') {
                $ans = normalize_answer($a['answer_text']);
                foreach ($options as $o) if ((int)$o['is_correct'] === 1 && $ans !== '' && $ans === normalize_answer($o['option_text'])) { $correct = true; break; }
            }
        }
        $score = $correct ? $points : 0.0;
        q("UPDATE student_answers SET is_correct=?,score=? WHERE exam_id=? AND student_id=? AND question_id=?", 'idiii', $correct ? 1 : 0, $score, (int)$examId, (int)$studentId, $qid);
        $earned += $score;
    }
    $automatic = $possible > 0 ? round(($earned / $possible) * 100, 2) : 0.0;
    q("INSERT INTO grades(exam_id,student_id,automatic_score,final_score,status) VALUES(?,?,?,?, 'draft')
       ON DUPLICATE KEY UPDATE automatic_score=VALUES(automatic_score), final_score=IF(manual_score IS NULL,VALUES(automatic_score),manual_score), updated_at=NOW()",
       'iidd', (int)$examId, (int)$studentId, $automatic, $automatic);
    return $automatic;
}

function recalculate_exam($examId) {
    $parts = all("SELECT student_id FROM exam_participants WHERE exam_id=?", 'i', (int)$examId);
    foreach ($parts as $p) calculate_exam_grade((int)$examId, (int)$p['student_id']);
}
