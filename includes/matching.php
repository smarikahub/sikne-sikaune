<?php
// Shared reciprocal matching logic for Sikne Sikaune.
// A direct (2-way) match = another available, non-suspended user who
// (a) teaches a skill I want, AND (b) wants a skill I teach.
//
// Returns matched partners keyed by user id:
// [userId => [
//     'name' => ..., 'score' => int,
//     'teach_me' => [skill names], 'teach_them' => [skill names],
//     'teach_me_details' => [['name','level','my_level','target_level','priority'], ...],
//     'teach_them_details' => [['name','level','their_level','their_target_level','their_priority'], ...],
// ]]

function ss_reciprocal_matches(PDO $pdo, int $userId): array
{
    // Step 1: if I am not available for exchange, I get no matches.
    $stmt = $pdo->prepare('SELECT teaching_status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $myStatus = $stmt->fetchColumn();
    if ($myStatus !== 'available') {
        return [];
    }

    $matches = [];

    // Step 2: Direction A — skills THEY teach that I WANT (with my current/target/priority).
    $stmt = $pdo->prepare(
        "SELECT DISTINCT u.id AS other_id, u.full_name AS other_name, s.name AS skill_name,
                t.level AS teach_level, w.level AS my_level,
                w.target_level AS my_target_level, w.priority AS my_priority
         FROM user_skills t
         JOIN users u  ON u.id = t.user_id
         JOIN skills s ON s.id = t.skill_id
         JOIN user_skills w ON w.user_id = ? AND w.type = 'want' AND w.skill_id = t.skill_id
         WHERE t.type = 'teach'
           AND t.user_id <> ?
           AND u.teaching_status = 'available'
           AND (u.suspended_until IS NULL OR u.suspended_until <= NOW())
         ORDER BY u.full_name, s.name"
    );
    $stmt->execute([$userId, $userId]);
    foreach ($stmt->fetchAll() as $row) {
        $oid = (int) $row['other_id'];
        if (!isset($matches[$oid])) {
            $matches[$oid] = [
                'name' => $row['other_name'], 'score' => 0,
                'teach_me' => [], 'teach_them' => [],
                'teach_me_details' => [], 'teach_them_details' => [],
            ];
        }
        $matches[$oid]['teach_me'][] = $row['skill_name'];
        $matches[$oid]['teach_me_details'][] = [
            'name'         => $row['skill_name'],
            'level'        => $row['teach_level'],
            'my_level'     => $row['my_level'],
            'target_level' => $row['my_target_level'],
            'priority'     => $row['my_priority'],
        ];
    }

    // Step 3: Direction B — skills I TEACH that they WANT (with their current/target/priority).
    $stmt = $pdo->prepare(
        "SELECT DISTINCT u.id AS other_id, u.full_name AS other_name, s.name AS skill_name,
                t.level AS teach_level, w.level AS their_level,
                w.target_level AS their_target_level, w.priority AS their_priority
         FROM user_skills t
         JOIN skills s ON s.id = t.skill_id
         JOIN user_skills w ON w.type = 'want' AND w.skill_id = t.skill_id AND w.user_id <> t.user_id
         JOIN users u ON u.id = w.user_id
         WHERE t.user_id = ? AND t.type = 'teach'
           AND u.teaching_status = 'available'
           AND (u.suspended_until IS NULL OR u.suspended_until <= NOW())
         ORDER BY u.full_name, s.name"
    );
    $stmt->execute([$userId]);
    foreach ($stmt->fetchAll() as $row) {
        $oid = (int) $row['other_id'];
        if (!isset($matches[$oid])) {
            $matches[$oid] = [
                'name' => $row['other_name'], 'score' => 0,
                'teach_me' => [], 'teach_them' => [],
                'teach_me_details' => [], 'teach_them_details' => [],
            ];
        }
        $matches[$oid]['teach_them'][] = $row['skill_name'];
        $matches[$oid]['teach_them_details'][] = [
            'name'             => $row['skill_name'],
            'level'            => $row['teach_level'],
            'their_level'      => $row['their_level'],
            'their_target_level' => $row['their_target_level'],
            'their_priority'   => $row['their_priority'],
        ];
    }

    // Step 4: keep only users present in BOTH directions (true reciprocal match),
    // and score each partner by my highest priority among skills they can teach me.
    $priorityScore = ['high' => 3, 'medium' => 2, 'low' => 1];
    foreach ($matches as $oid => $m) {
        if (empty($m['teach_me']) || empty($m['teach_them'])) {
            unset($matches[$oid]);
            continue;
        }
        $score = 0;
        foreach ($m['teach_me_details'] as $d) {
            $score = max($score, $priorityScore[$d['priority'] ?? ''] ?? 0);
        }
        $matches[$oid]['score'] = $score;
    }

    // Step 5: sort by score (high-priority partners first), then more teachable skills, then name.
    uasort($matches, static function ($a, $b) {
        $byScore = $b['score'] <=> $a['score'];
        if ($byScore !== 0) {
            return $byScore;
        }
        $byCount = count($b['teach_me']) <=> count($a['teach_me']);
        if ($byCount !== 0) {
            return $byCount;
        }
        return strcmp($a['name'], $b['name']);
    });

    return $matches;
}

// Number of direct reciprocal partners (used by dashboard + Explore).
function ss_reciprocal_match_count(PDO $pdo, int $userId): int
{
    return count(ss_reciprocal_matches($pdo, $userId));
}