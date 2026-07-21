<?php
/**
 * Rikso REST API — Company Reports Generator
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/CompanyRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

$type = $_GET['type'] ?? 'company';
$companyId = isset($_GET['company_id']) ? (int)$_GET['company_id'] : null;

try {
    $companyRepo = new CompanyRepository($conn);

    if ($type === 'company') {
        $list = $companyRepo->getAll();
        $data = [];
        foreach ($list as $c) {
            $data[] = [
                'ID' => $c->id,
                'Company Name' => $c->companyName,
                'Email' => $c->email,
                'Phone' => $c->phone,
                'Industry' => $c->industry,
                'Location' => $c->location,
                'Status' => $c->status,
                'Total Jobs' => $c->totalJobsCount,
                'Active Jobs' => $c->activeJobsCount,
                'Applications' => $c->applicationsCount,
                'Payment Cycle' => $c->paymentCycle,
                'Payout Rate' => $c->payoutRate . '%',
                'Joined On' => date('M d, Y', strtotime($c->createdAt))
            ];
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }

    if (!$companyId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Company ID is required for sub-reports']);
        exit();
    }

    if ($type === 'recruiter') {
        $recs = $companyRepo->getRecruiters($companyId);
        $data = [];
        foreach ($recs as $r) {
            $data[] = [
                'ID' => $r['id'],
                'Name' => $r['full_name'],
                'Email' => $r['email'],
                'Designation' => $r['designation'] ?? 'Recruiter',
                'Active Jobs' => $r['active_jobs'],
                'Candidates Managed' => $r['candidates_managed'],
                'Placements' => $r['placements'],
                'Status' => isset($r['status']) ? $r['status'] : 'Active'
            ];
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }

    if ($type === 'job') {
        $jobs = $companyRepo->getJobs($companyId);
        $data = [];
        foreach ($jobs as $j) {
            $data[] = [
                'ID' => $j['id'],
                'Job Title' => $j['job_title'],
                'Recruiter Name' => $j['recruiter_name'] ?? 'Owner',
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
        $cands = $companyRepo->getCandidates($companyId);
        $data = [];
        foreach ($cands as $c) {
            $data[] = [
                'ID' => $c['id'],
                'Candidate' => $c['candidate_name'],
                'Email' => $c['email'],
                'Job Title' => $c['job_title'],
                'Recruiter' => $c['recruiter_name'] ?? 'Owner',
                'Status' => $c['status'],
                'Last Updated' => date('M d, Y', strtotime($c['updated_at']))
            ];
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }

    if ($type === 'revenue') {
        $invoices = $companyRepo->getInvoices($companyId);
        $data = [];
        foreach ($invoices as $i) {
            $data[] = [
                'Invoice #' => $i['invoice_number'],
                'Plan' => $i['plan_name'] ?? 'Custom Plan',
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
