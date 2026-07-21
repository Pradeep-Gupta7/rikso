<?php
/**
 * Consultancy Repository
 */

require_once __DIR__ . '/../models/Consultancy.php';

class ConsultancyRepository {
    private $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Get Aggregated Dashboard Stats for Consultancies
     */
    public function getDashboardStats() {
        $sql = "
            SELECT 
                (SELECT COUNT(*) FROM `consultancies`) AS total_consultancies,
                (SELECT COUNT(*) FROM `consultancies` WHERE `status` = 'Active') AS active_consultancies,
                (SELECT COUNT(*) FROM `users` WHERE `role` = 'recruiter') AS total_recruiters,
                (SELECT COUNT(*) FROM `companies` WHERE `industry` = 'Consultancy') AS total_clients, -- Or count mapped clients
                (SELECT COUNT(*) FROM `jobs` WHERE `role_type` = 'Consultancy') AS total_jobs,
                (SELECT COUNT(*) FROM `candidates`) AS total_candidates,
                (SELECT COUNT(*) FROM `offers` WHERE `status` = 'accepted') AS total_placements,
                (SELECT COALESCE(SUM(`total_amount`), 0.00) FROM `invoices` WHERE `status` = 'paid') AS revenue_generated
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch Analytics Trends
     */
    public function getAnalyticsTrends() {
        // 1. Monthly Recruiter Growth (last 6 months)
        $recruiters = $this->db->query("
            SELECT DATE_FORMAT(created_at, '%b %Y') AS label, COUNT(*) AS val
            FROM users 
            WHERE role = 'recruiter' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY YEAR(created_at), MONTH(created_at)
            ORDER BY created_at ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // 2. Monthly Job Creation (last 6 months)
        $jobs = $this->db->query("
            SELECT DATE_FORMAT(created_at, '%b %Y') AS label, COUNT(*) AS val
            FROM jobs
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY YEAR(created_at), MONTH(created_at)
            ORDER BY created_at ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // 3. Candidate Submission Trend (last 6 months)
        $submissions = $this->db->query("
            SELECT DATE_FORMAT(created_at, '%b %Y') AS label, COUNT(*) AS val
            FROM job_applications
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY YEAR(created_at), MONTH(created_at)
            ORDER BY created_at ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // 4. Placement Trend (last 6 months)
        $placements = $this->db->query("
            SELECT DATE_FORMAT(joined_date, '%b %Y') AS label, COUNT(*) AS val
            FROM offers
            WHERE status = 'accepted' AND joined_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY YEAR(joined_date), MONTH(joined_date)
            ORDER BY joined_date ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // 5. Revenue Trend (last 6 months)
        $revenue = $this->db->query("
            SELECT DATE_FORMAT(created_at, '%b %Y') AS label, COALESCE(SUM(total_amount), 0.00) AS val
            FROM invoices
            WHERE status = 'paid' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY YEAR(created_at), MONTH(created_at)
            ORDER BY created_at ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        return [
            'recruiters' => $recruiters,
            'jobs' => $jobs,
            'submissions' => $submissions,
            'placements' => $placements,
            'revenue' => $revenue
        ];
    }

    /**
     * Fetch all consultancies with statistics and subscription details
     */
    public function getAll() {
        $sql = "
            SELECT c.*,
                   u.full_name AS owner_name,
                   m.full_name AS manager_name,
                   r.full_name AS recruiter_name,
                   COALESCE((SELECT COUNT(*) FROM consultancy_team ct WHERE ct.consultancy_id = c.id), 0) AS recruiters_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'active'), 0) AS active_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'closed'), 0) AS closed_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'draft'), 0) AS draft_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id), 0) AS total_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM consultancy_clients cc WHERE cc.consultancy_id = c.id), 0) AS clients_count,
                   COALESCE((SELECT COUNT(*) FROM job_applications ja JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = c.user_id), 0) AS candidates_count,
                   COALESCE((SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = c.user_id AND o.status = 'accepted'), 0) AS placements_count,
                   sp.name AS plan_name,
                   s.end_date AS subscription_expiry
            FROM consultancies c
            JOIN users u ON c.user_id = u.id
            LEFT JOIN users m ON c.assigned_manager_id = m.id
            LEFT JOIN users r ON c.assigned_recruiter_id = r.id
            LEFT JOIN subscriptions s ON s.consultancy_id = c.id AND s.status = 'active'
            LEFT JOIN subscription_plans sp ON s.plan_id = sp.id
            ORDER BY c.id DESC
        ";
        
        $stmt = $this->db->query($sql);
        $results = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = new Consultancy($row);
        }
        return $results;
    }

    /**
     * Find a single consultancy by ID
     */
    public function findById($id) {
        $sql = "
            SELECT c.*,
                   u.full_name AS owner_name,
                   m.full_name AS manager_name,
                   r.full_name AS recruiter_name,
                   COALESCE((SELECT COUNT(*) FROM consultancy_team ct WHERE ct.consultancy_id = c.id), 0) AS recruiters_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'active'), 0) AS active_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'closed'), 0) AS closed_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'draft'), 0) AS draft_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id), 0) AS total_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM consultancy_clients cc WHERE cc.consultancy_id = c.id), 0) AS clients_count,
                   COALESCE((SELECT COUNT(*) FROM job_applications ja JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = c.user_id), 0) AS candidates_count,
                   COALESCE((SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = c.user_id AND o.status = 'accepted'), 0) AS placements_count,
                   sp.name AS plan_name,
                   s.end_date AS subscription_expiry
            FROM consultancies c
            JOIN users u ON c.user_id = u.id
            LEFT JOIN users m ON c.assigned_manager_id = m.id
            LEFT JOIN users r ON c.assigned_recruiter_id = r.id
            LEFT JOIN subscriptions s ON s.consultancy_id = c.id AND s.status = 'active'
            LEFT JOIN subscription_plans sp ON s.plan_id = sp.id
            WHERE c.id = :id
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? new Consultancy($row) : null;
    }

    /**
     * Create a new consultancy record
     */
    public function create(Consultancy $cons) {
        // Provision user if needed
        if (empty($cons->userId) && !empty($cons->email)) {
            $stmtUser = $this->db->prepare("SELECT id FROM users WHERE email = :email");
            $stmtUser->execute(['email' => $cons->email]);
            $userId = $stmtUser->fetchColumn();

            if (!$userId) {
                $stmtInsertUser = $this->db->prepare("
                    INSERT INTO users (full_name, email, password_hash, role) 
                    VALUES (:full_name, :email, :password_hash, 'employer')
                ");
                $stmtInsertUser->execute([
                    'full_name' => $cons->ownerName ?? $cons->name,
                    'email' => $cons->email,
                    'password_hash' => password_hash('WelcomeRiksoConsultancy2026!', PASSWORD_BCRYPT)
                ]);
                $userId = $this->db->lastInsertId();
            }
            $cons->userId = $userId;
        }

        $sql = "
            INSERT INTO consultancies (
                user_id, name, owner_name, email, mobile, address, gst_number, website, logo_path, status,
                credits, resume_credits, job_credits, unlock_credits, seats_purchased,
                payment_type, payout_rate, payment_cycle, assigned_manager_id, assigned_recruiter_id
            ) VALUES (
                :user_id, :name, :owner_name, :email, :mobile, :address, :gst_number, :website, :logo_path, :status,
                :credits, :resume_credits, :job_credits, :unlock_credits, :seats_purchased,
                :payment_type, :payout_rate, :payment_cycle, :assigned_manager_id, :assigned_recruiter_id
            )
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $cons->userId,
            'name' => $cons->name,
            'owner_name' => $cons->ownerName,
            'email' => $cons->email,
            'mobile' => $cons->mobile,
            'address' => $cons->address,
            'gst_number' => $cons->gstNumber,
            'website' => $cons->website,
            'logo_path' => $cons->logoPath,
            'status' => $cons->status,
            'credits' => $cons->credits,
            'resume_credits' => $cons->resumeCredits,
            'job_credits' => $cons->jobCredits,
            'unlock_credits' => $cons->unlockCredits,
            'seats_purchased' => $cons->seatsPurchased,
            'payment_type' => $cons->paymentType,
            'payout_rate' => $cons->payoutRate,
            'payment_cycle' => $cons->paymentCycle,
            'assigned_manager_id' => $cons->assignedManagerId,
            'assigned_recruiter_id' => $cons->assignedRecruiterId
        ]);
        
        $cons->id = $this->db->lastInsertId();
        return $cons->id;
    }

    /**
     * Update consultancy profile details
     */
    public function update(Consultancy $cons) {
        $sql = "
            UPDATE consultancies 
            SET name = :name, owner_name = :owner_name, mobile = :mobile, address = :address, 
                gst_number = :gst_number, pan_number = :pan_number, bank_name = :bank_name,
                account_no = :account_no, ifsc_code = :ifsc_code, website = :website, 
                status = :status, credits = :credits, resume_credits = :resume_credits, 
                job_credits = :job_credits, unlock_credits = :unlock_credits, 
                seats_purchased = :seats_purchased, payment_type = :payment_type, 
                payout_rate = :payout_rate, payment_cycle = :payment_cycle, 
                assigned_manager_id = :assigned_manager_id, assigned_recruiter_id = :assigned_recruiter_id
        ";
        if (!empty($cons->logoPath)) {
            $sql .= ", logo_path = :logo_path";
        }
        $sql .= " WHERE id = :id";

        $params = [
            'id' => $cons->id,
            'name' => $cons->name,
            'owner_name' => $cons->ownerName,
            'mobile' => $cons->mobile,
            'address' => $cons->address,
            'gst_number' => $cons->gstNumber,
            'pan_number' => $cons->panNumber,
            'bank_name' => $cons->bankName,
            'account_no' => $cons->accountNo,
            'ifsc_code' => $cons->ifscCode,
            'website' => $cons->website,
            'status' => $cons->status,
            'credits' => $cons->credits,
            'resume_credits' => $cons->resumeCredits,
            'job_credits' => $cons->jobCredits,
            'unlock_credits' => $cons->unlockCredits,
            'seats_purchased' => $cons->seatsPurchased,
            'payment_type' => $cons->paymentType,
            'payout_rate' => $cons->payoutRate,
            'payment_cycle' => $cons->paymentCycle,
            'assigned_manager_id' => $cons->assignedManagerId,
            'assigned_recruiter_id' => $cons->assignedRecruiterId
        ];
        if (!empty($cons->logoPath)) {
            $params['logo_path'] = $cons->logoPath;
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete Consultancy
     */
    public function delete($id) {
        // Delete consultancy (cascades or drops associated team/mappings)
        $stmt = $this->db->prepare("DELETE FROM consultancies WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Update Status
     */
    public function updateStatus($id, $status) {
        $stmt = $this->db->prepare("UPDATE consultancies SET status = :status WHERE id = :id");
        return $stmt->execute(['id' => $id, 'status' => $status]);
    }

    /**
     * Get Team (Recruiters) for a Consultancy
     */
    public function getRecruiters($consultancyId) {
        $sql = "
            SELECT u.id, u.full_name, u.email, ct.role AS designation, rp.base_salary, rp.commission_rate,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.recruiter_name = u.full_name AND j.status = 'active'), 0) AS active_jobs,
                   COALESCE((SELECT COUNT(*) FROM job_applications ja WHERE ja.current_stage_id IS NOT NULL), 0) AS candidates_managed,
                   COALESCE((SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id WHERE ja.current_stage_id IS NOT NULL AND o.status='accepted'), 0) AS placements,
                   'Active' AS status -- recruitment team user status
            FROM consultancy_team ct
            JOIN users u ON ct.user_id = u.id
            LEFT JOIN recruiter_profiles rp ON rp.user_id = u.id
            WHERE ct.consultancy_id = :consultancy_id
            ORDER BY u.id DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['consultancy_id' => $consultancyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Add Recruiter to team
     */
    public function addRecruiter($consultancyId, $recName, $recEmail, $recMobile, $designation = 'Recruiter') {
        $stmtUser = $this->db->prepare("SELECT id FROM users WHERE email = :email");
        $stmtUser->execute(['email' => $recEmail]);
        $userId = $stmtUser->fetchColumn();

        if (!$userId) {
            $stmtInsertUser = $this->db->prepare("
                INSERT INTO users (full_name, email, password_hash, role) 
                VALUES (:full_name, :email, :password_hash, 'recruiter')
            ");
            $stmtInsertUser->execute([
                'full_name' => $recName,
                'email' => $recEmail,
                'password_hash' => password_hash('Recruiter@Rikso2026', PASSWORD_BCRYPT)
            ]);
            $userId = $this->db->lastInsertId();
            
            // Create recruiter profile
            $stmtProfile = $this->db->prepare("INSERT INTO recruiter_profiles (user_id) VALUES (:user_id)");
            $stmtProfile->execute(['user_id' => $userId]);
        }

        $stmtTeam = $this->db->prepare("
            INSERT IGNORE INTO consultancy_team (consultancy_id, user_id, role) 
            VALUES (:consultancy_id, :user_id, :role)
        ");
        return $stmtTeam->execute([
            'consultancy_id' => $consultancyId,
            'user_id' => $userId,
            'role' => $designation
        ]);
    }

    /**
     * Remove Recruiter from team
     */
    public function removeRecruiter($consultancyId, $userId) {
        $stmt = $this->db->prepare("DELETE FROM consultancy_team WHERE consultancy_id = :consultancy_id AND user_id = :user_id");
        return $stmt->execute(['consultancy_id' => $consultancyId, 'user_id' => $userId]);
    }

    /**
     * Get Clients for a Consultancy
     */
    public function getClients($consultancyId) {
        $sql = "
            SELECT cc.*, c.company_name, c.industry,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.company_name = c.company_name AND j.status = 'active'), 0) AS active_jobs,
                   'Active' AS contract_status
            FROM consultancy_clients cc
            LEFT JOIN companies c ON cc.company_id = c.id
            WHERE cc.consultancy_id = :consultancy_id
            ORDER BY cc.id DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['consultancy_id' => $consultancyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Assign client to consultancy
     */
    public function assignClient($consultancyId, $companyId, $clientName = null, $contactEmail = null) {
        if ($companyId) {
            // Fetch name from company table
            $stmtComp = $this->db->prepare("SELECT company_name, email FROM companies WHERE id = :id");
            $stmtComp->execute(['id' => $companyId]);
            $comp = $stmtComp->fetch(PDO::FETCH_ASSOC);
            if ($comp) {
                $clientName = $comp['company_name'];
                $contactEmail = $comp['email'];
            }
        }
        $stmt = $this->db->prepare("
            INSERT INTO consultancy_clients (consultancy_id, company_id, client_name, contact_email) 
            VALUES (:consultancy_id, :company_id, :client_name, :contact_email)
        ");
        return $stmt->execute([
            'consultancy_id' => $consultancyId,
            'company_id' => $companyId,
            'client_name' => $clientName,
            'contact_email' => $contactEmail
        ]);
    }

    /**
     * Remove Client Mapping
     */
    public function removeClient($mappingId) {
        $stmt = $this->db->prepare("DELETE FROM consultancy_clients WHERE id = :id");
        return $stmt->execute(['id' => $mappingId]);
    }

    /**
     * Get Jobs for a Consultancy (posted by consultancy owner user_id)
     */
    public function getJobs($consultancyId) {
        $cons = $this->findById($consultancyId);
        if (!$cons) return [];

        $sql = "
            SELECT j.*, 
                   COALESCE((SELECT COUNT(*) FROM job_applications ja WHERE ja.job_id = j.id), 0) AS applications_count
            FROM jobs j
            WHERE j.employer_id = :user_id
            ORDER BY j.id DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $cons->userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get Candidates / Submissions for a Consultancy
     */
    public function getCandidates($consultancyId) {
        $cons = $this->findById($consultancyId);
        if (!$cons) return [];

        $sql = "
            SELECT ja.*, j.job_title, j.company_name, u.full_name AS candidate_name, u.email,
                   (SELECT full_name FROM users WHERE id = :user_id) AS recruiter_name
            FROM job_applications ja
            JOIN jobs j ON ja.job_id = j.id
            JOIN candidates c ON ja.candidate_id = c.id
            JOIN users u ON c.user_id = u.id
            WHERE j.employer_id = :user_id
            ORDER BY ja.updated_at DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $cons->userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get Invoices for a Consultancy
     */
    public function getInvoices($consultancyId) {
        $sql = "
            SELECT i.*, sp.name AS plan_name
            FROM invoices i
            LEFT JOIN subscriptions s ON i.subscription_id = s.id
            LEFT JOIN subscription_plans sp ON s.plan_id = sp.id
            WHERE i.consultancy_id = :consultancy_id
            ORDER BY i.id DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['consultancy_id' => $consultancyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Log Invoice
     */
    public function logInvoice($consultancyId, $invoiceNumber, $amount, $gstAmount, $dueDate, $status = 'unpaid') {
        $totalAmount = $amount + $gstAmount;
        $sql = "
            INSERT INTO invoices (consultancy_id, invoice_number, amount, gst_amount, total_amount, status, due_date)
            VALUES (:consultancy_id, :invoice_number, :amount, :gst_amount, :total_amount, :status, :due_date)
        ";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'consultancy_id' => $consultancyId,
            'invoice_number' => $invoiceNumber,
            'amount' => $amount,
            'gst_amount' => $gstAmount,
            'total_amount' => $totalAmount,
            'status' => $status,
            'due_date' => $dueDate
        ]);
    }

    /**
     * Mark Invoice Paid
     */
    public function markInvoicePaid($invoiceId) {
        $stmt = $this->db->prepare("UPDATE invoices SET status = 'paid' WHERE id = :id");
        $stmt->execute(['id' => $invoiceId]);

        // Fetch invoice details
        $stmtInv = $this->db->prepare("SELECT total_amount FROM invoices WHERE id = :id");
        $stmtInv->execute(['id' => $invoiceId]);
        $total = $stmtInv->fetchColumn();

        // Log transaction in payments table
        $txn = 'txn_cons_' . time() . '_' . rand(1000, 9999);
        $stmtPay = $this->db->prepare("
            INSERT INTO payments (invoice_id, amount, payment_method, transaction_id, status, paid_at)
            VALUES (:invoice_id, :amount, 'Admin Manual Log', :transaction_id, 'completed', NOW())
        ");
        return $stmtPay->execute([
            'invoice_id' => $invoiceId,
            'amount' => $total,
            'transaction_id' => $txn
        ]);
    }
}
