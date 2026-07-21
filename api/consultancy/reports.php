<?php
/**
 * Rikso REST API — Consultancy Reports Generator
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/ConsultancyRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$type = $_GET['type'] ?? 'recruiter';
$consultancyId = $_SESSION['consultancy_id'] ?? $_GET['consultancy_id'] ?? null;

try {
    $consRepo = new ConsultancyRepository($conn);

    if ($type === 'client') {
        if (!$consultancyId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Consultancy ID is required']);
            exit();
        }
        $clients = $consRepo->getClients($consultancyId);
        echo json_encode(['success' => true, 'data' => $clients]);
        exit();
    }

    if ($type === 'consultancy') {
        $list = $consRepo->getAll();
        $data = [];
        foreach ($list as $c) {
            $data[] = [
                'ID' => $c->id,
                'Agency Name' => $c->name,
                'Owner' => $c->ownerName,
                'Email' => $c->email,
                'Mobile' => $c->mobile,
                'Recruiters' => $c->recruitersCount,
                'Active Jobs' => $c->activeJobsCount,
                'Clients' => $c->clientsCount,
                'Plan' => $c->planName,
                'Status' => $c->status,
                'Joined On' => date('M d, Y', strtotime($c->createdAt))
            ];
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }

    if (!$consultancyId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Consultancy ID is required for sub-reports']);
        exit();
    }

    if ($type === 'recruiter') {
        $recs = $consRepo->getRecruiters($consultancyId);
        $data = [];
        foreach ($recs as $r) {
            $data[] = [
                'ID' => $r['id'],
                'Name' => $r['full_name'],
                'Email' => $r['email'],
                'Role' => $r['designation'],
                'Active Jobs' => $r['active_jobs'],
                'Candidates Managed' => $r['candidates_managed'],
                'Placements' => $r['placements'],
                'Status' => $r['status']
            ];
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }

    if ($type === 'job') {
        $jobs = $consRepo->getJobs($consultancyId);
        $data = [];
        foreach ($jobs as $j) {
            $data[] = [
                'ID' => $j['id'],
                'Job Title' => $j['job_title'],
                'Company Name' => $j['company_name'],
                'Department' => $j['department'] ?? 'General',
                'Status' => $j['status'],
                'Applications' => $j['applications_count'],
                'Posted On' => date('M d, Y', strtotime($j['created_at']))
            ];
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }

    if ($type === 'candidate') {
        $cands = $consRepo->getCandidates($consultancyId);
        $data = [];
        foreach ($cands as $c) {
            $data[] = [
                'ID' => $c['id'],
                'Candidate' => $c['candidate_name'],
                'Email' => $c['email'],
                'Job Title' => $c['job_title'],
                'Company' => $c['company_name'],
                'Status' => $c['status'],
                'Last Updated' => date('M d, Y', strtotime($c['updated_at']))
            ];
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }

    if ($type === 'placement') {
        $cands = $consRepo->getCandidates($consultancyId);
        $data = [];
        foreach ($cands as $c) {
            if (strtolower($c['status']) === 'hired') {
                $data[] = [
                    'ID' => $c['id'],
                    'Candidate' => $c['candidate_name'],
                    'Email' => $c['email'],
                    'Job Title' => $c['job_title'],
                    'Company' => $c['company_name'],
                    'Last Updated' => date('M d, Y', strtotime($c['updated_at']))
                ];
            }
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }

    if ($type === 'revenue') {
        $invoices = $consRepo->getInvoices($consultancyId);
        $data = [];
        foreach ($invoices as $i) {
            $data[] = [
                'Invoice #' => $i['invoice_number'],
                'Plan' => $i['plan_name'] ?? 'Other Plan',
                'Base Amount' => '₹' . number_format($i['amount'], 2),
                'GST' => '₹' . number_format($i['gst_amount'], 2),
                'Total' => '₹' . number_format($i['total_amount'], 2),
                'Status' => strtoupper($i['status']),
                'Due Date' => date('M d, Y', strtotime($i['due_date']))
            ];
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid report type']);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error generating report: ' . $e->getMessage()]);
}
