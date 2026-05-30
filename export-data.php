<?php
// ============================================================
// Habesha Jobs – GDPR: Export My Data
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('export-data.php');

$seeker = current_seeker();
$id     = (int)$seeker['id'];

// Collect data
$apps = db()->prepare("SELECT a.*, j.title AS job_title, j.company FROM applications a LEFT JOIN jobs j ON j.id=a.job_id WHERE a.job_seeker_id=:id ORDER BY a.created_at DESC");
$apps->execute(['id'=>$id]);

$saved = db()->prepare("SELECT j.title, j.company, j.location, sv.created_at FROM saved_jobs sv JOIN jobs j ON j.id=sv.job_id WHERE sv.job_seeker_id=:id");
$saved->execute(['id'=>$id]);

$msgs = db()->prepare("SELECT m.body, m.sender_type, m.created_at FROM application_messages m JOIN applications a ON a.id=m.application_id WHERE a.job_seeker_id=:id ORDER BY m.created_at ASC");
$msgs->execute(['id'=>$id]);

$export = [
    'exported_at'   => date('c'),
    'profile'       => [
        'name'          => $seeker['name'],
        'email'         => $seeker['email'],
        'headline'      => $seeker['headline'],
        'bio'           => $seeker['bio'],
        'location'      => $seeker['location'],
        'phone'         => $seeker['phone'],
        'linkedin_url'  => $seeker['linkedin_url'],
        'skills'        => $seeker['skills'],
        'work_experience'=> json_decode($seeker['work_experience']??'[]', true),
        'education'     => json_decode($seeker['education']??'[]', true),
        'portfolio_links'=> json_decode($seeker['portfolio_links']??'[]', true),
        'created_at'    => $seeker['created_at'],
    ],
    'applications'  => $apps->fetchAll(PDO::FETCH_ASSOC),
    'saved_jobs'    => $saved->fetchAll(PDO::FETCH_ASSOC),
    'messages'      => $msgs->fetchAll(PDO::FETCH_ASSOC),
];

header('Content-Type: application/json; charset=UTF-8');
header('Content-Disposition: attachment; filename="habesha-jobs-data-' . date('Y-m-d') . '.json"');
echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
exit;
