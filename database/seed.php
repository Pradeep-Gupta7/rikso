<?php
/**
 * Rikso — Database Seeder
 * Populates tables with mock data for demonstration.
 */

require_once __DIR__ . '/../includes/db.php';

header('Content-Type: text/plain; charset=utf-8');

echo "========================================================\n";
echo " Rikso Database Seeder\n";
echo "========================================================\n\n";

if (!$conn) {
    echo "CRITICAL: Database connection is offline.\n";
    exit(1);
}

// 1. Seed consultancies
$stmt = $conn->query("SELECT COUNT(*) FROM `consultancies`");
if ($stmt->fetchColumn() == 0) {
    echo "Seeding consultancies...\n";
    // Find some user to associate with
    $userId = $conn->query("SELECT id FROM users LIMIT 1")->fetchColumn();
    if ($userId) {
        $conn->exec("INSERT INTO `consultancies` (user_id, name, website) VALUES ($userId, 'Global Talents Ltd', 'https://globaltalents.com')");
    }
}

// 2. Seed subscription plans
$stmt = $conn->query("SELECT COUNT(*) FROM `subscription_plans`");
if ($stmt->fetchColumn() == 0) {
    echo "Seeding subscription plans...\n";
    $conn->exec("INSERT INTO `subscription_plans` (id, name, price, billing_cycle, credit_allowance, max_users, max_jobs, product_type) VALUES
        (1, 'ATS Starter', 49.00, 'monthly', 0, 3, 10, 'ats'),
        (2, 'ATS Growth', 149.00, 'monthly', 0, 10, 50, 'ats'),
        (3, 'VMS Premium', 299.00, 'monthly', 0, 20, 100, 'vms'),
        (4, 'Talent Cloud Professional', 199.00, 'monthly', 100, 5, 20, 'talent_cloud')");
}

// 3. Seed subscriptions
$stmt = $conn->query("SELECT COUNT(*) FROM `subscriptions`");
if ($stmt->fetchColumn() == 0) {
    echo "Seeding subscriptions...\n";
    $companies = $conn->query("SELECT id FROM companies LIMIT 3")->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($companies)) {
        $today = date('Y-m-d');
        $nextMonth = date('Y-m-d', strtotime('+30 days'));
        
        $conn->exec("INSERT INTO `subscriptions` (company_id, plan_id, status, start_date, end_date) VALUES
            ({$companies[0]}, 2, 'active', '$today', '$nextMonth')");
        if (isset($companies[1])) {
            $conn->exec("INSERT INTO `subscriptions` (company_id, plan_id, status, start_date, end_date) VALUES
                ({$companies[1]}, 3, 'active', '$today', '$nextMonth')");
        }
        if (isset($companies[2])) {
            $conn->exec("INSERT INTO `subscriptions` (company_id, plan_id, status, start_date, end_date) VALUES
                ({$companies[2]}, 4, 'trial', '$today', '$nextMonth')");
        }
    }
}

// 4. Seed job applications, interviews and placements
$stmt = $conn->query("SELECT COUNT(*) FROM `job_applications`");
if ($stmt->fetchColumn() == 0) {
    echo "Seeding job applications, interviews & placements...\n";
    
    // Get a job
    $jobId = $conn->query("SELECT id FROM jobs LIMIT 1")->fetchColumn();
    if ($jobId) {
        // Create candidates if none exist
        $candCount = $conn->query("SELECT COUNT(*) FROM candidates")->fetchColumn();
        if ($candCount == 0) {
            // Find candidate user or insert one
            $user_id = $conn->query("SELECT id FROM users WHERE role = 'candidate' LIMIT 1")->fetchColumn();
            if (!$user_id) {
                $conn->exec("INSERT INTO users (full_name, email, password_hash, role) VALUES ('Demo Candidate', 'candidate@demo.com', 'hash', 'candidate')");
                $user_id = $conn->lastInsertId();
            }
            $conn->exec("INSERT INTO candidates (user_id, skills) VALUES ($user_id, 'PHP, MySQL')");
        }
        
        $candidateId = $conn->query("SELECT id FROM candidates LIMIT 1")->fetchColumn();
        
        if ($candidateId) {
            // Create application
            $conn->exec("INSERT INTO job_applications (job_id, candidate_id, status) VALUES ($jobId, $candidateId, 'hired')");
            $appId = $conn->lastInsertId();
            
            // Create interview
            $conn->exec("INSERT INTO interviews (application_id, interview_date, type, status) VALUES ($appId, NOW(), 'video', 'completed')");
            
            // Create offer (placement)
            $conn->exec("INSERT INTO offers (application_id, salary_offered, status, joined_date) VALUES ($appId, 85000.00, 'accepted', CURDATE())");
        }
    }
}

// 5. Seed invoices & payments
$stmt = $conn->query("SELECT COUNT(*) FROM `invoices`");
if ($stmt->fetchColumn() == 0) {
    echo "Seeding invoices & payments...\n";
    $companies = $conn->query("SELECT id FROM companies LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($companies)) {
        $conn->exec("INSERT INTO `invoices` (id, company_id, invoice_number, amount, gst_amount, total_amount, status, due_date) VALUES
            (1, {$companies[0]}, 'INV-001', 149.00, 26.82, 175.82, 'paid', CURDATE()),
            (2, {$companies[0]}, 'INV-002', 299.00, 53.82, 352.82, 'unpaid', DATE_ADD(CURDATE(), INTERVAL 14 DAY))");
            
        // Payment for paid invoice
        $conn->exec("INSERT INTO `payments` (invoice_id, amount, payment_method, transaction_id, status, paid_at) VALUES
            (1, 175.82, 'Stripe Credit Card', 'txn_1234567890', 'completed', NOW())");
    }
}

echo "\nSeeding Completed Successfully.\n";
