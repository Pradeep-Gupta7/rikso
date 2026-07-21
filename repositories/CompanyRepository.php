<?php
/**
 * Company Repository
 */

require_once __DIR__ . '/../models/Company.php';

class CompanyRepository {
    private $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Log action to audit_logs
     */
    private function logAudit($action, $tableName, $recordId, $oldValues = null, $newValues = null) {
        try {
            $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 1;
            $stmt = $this->db->prepare("
                INSERT INTO `audit_logs` (`user_id`, `action`, `table_name`, `record_id`, `old_values`, `new_values`)
                VALUES (:user_id, :action, :table_name, :record_id, :old_values, :new_values)
            ");
            $stmt->execute([
                'user_id' => $userId,
                'action' => $action,
                'table_name' => $tableName,
                'record_id' => $recordId,
                'old_values' => $oldValues ? json_encode($oldValues) : null,
                'new_values' => $newValues ? json_encode($newValues) : null
            ]);
        } catch (\Exception $e) {
            // Silence log errors to prevent transaction disruption
        }
    }

    /**
     * Fetch all companies with stats and manager/recruiter assignments.
     */
    public function getAll() {
        $sql = "
            SELECT c.*,
                   m.full_name AS manager_name,
                   r.full_name AS recruiter_name,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'active'), 0) AS active_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'closed'), 0) AS closed_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'onhold'), 0) AS on_hold_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id), 0) AS total_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM job_applications ja JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = c.user_id), 0) AS applications_count
            FROM companies c
            LEFT JOIN users m ON c.assigned_manager_id = m.id
            LEFT JOIN users r ON c.assigned_recruiter_id = r.id
            ORDER BY c.id DESC
        ";
        
        $stmt = $this->db->query($sql);
        $results = [];
        while ($row = $stmt->fetch()) {
            $results[] = new Company($row);
        }
        return $results;
    }

    /**
     * Find a single company by ID.
     */
    public function findById($id) {
        $sql = "
            SELECT c.*,
                   m.full_name AS manager_name,
                   r.full_name AS recruiter_name,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'active'), 0) AS active_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'closed'), 0) AS closed_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'onhold'), 0) AS on_hold_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id), 0) AS total_jobs_count,
                   COALESCE((SELECT COUNT(*) FROM job_applications ja JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = c.user_id), 0) AS applications_count
            FROM companies c
            LEFT JOIN users m ON c.assigned_manager_id = m.id
            LEFT JOIN users r ON c.assigned_recruiter_id = r.id
            WHERE c.id = :id
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new Company($row) : null;
    }

    /**
     * Create a new company record.
     */
    public function create(Company $company) {
        $sql = "
            INSERT INTO `companies` (
                `user_id`, `company_name`, `website`, `company_size`, `industry`, 
                `is_verified`, `credits`, `resume_credits`, `job_credits`, `unlock_credits`, `seats_purchased`,
                `address`, `email`, `phone`, `location`, 
                `company_description`, `recruiter_description`, `logo_path`, `gst_no`, 
                `gst_certificate_path`, `assigned_manager_id`, `assigned_recruiter_id`, 
                `status`, `payment_type`, `payout_rate`, `payment_cycle`
            ) VALUES (
                :user_id, :company_name, :website, :company_size, :industry, 
                :is_verified, :credits, :resume_credits, :job_credits, :unlock_credits, :seats_purchased,
                :address, :email, :phone, :location, 
                :company_description, :recruiter_description, :logo_path, :gst_no, 
                :gst_certificate_path, :assigned_manager_id, :assigned_recruiter_id, 
                :status, :payment_type, :payout_rate, :payment_cycle
            )
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $company->userId,
            'company_name' => $company->companyName,
            'website' => $company->website,
            'company_size' => $company->companySize,
            'industry' => $company->industry,
            'is_verified' => $company->isVerified,
            'credits' => $company->credits,
            'resume_credits' => $company->resume_credits,
            'job_credits' => $company->job_credits,
            'unlock_credits' => $company->unlock_credits,
            'seats_purchased' => $company->seats_purchased,
            'address' => $company->address,
            'email' => $company->email,
            'phone' => $company->phone,
            'location' => $company->location,
            'company_description' => $company->companyDescription,
            'recruiter_description' => $company->recruiterDescription,
            'logo_path' => $company->logoPath,
            'gst_no' => $company->gstNo,
            'gst_certificate_path' => $company->gstCertificatePath,
            'assigned_manager_id' => $company->assignedManagerId,
            'assigned_recruiter_id' => $company->assignedRecruiterId,
            'status' => $company->status,
            'payment_type' => $company->paymentType,
            'payout_rate' => $company->payoutRate,
            'payment_cycle' => $company->paymentCycle
        ]);
        
        $company->id = $this->db->lastInsertId();
        $this->logAudit('CREATE_COMPANY', 'companies', $company->id, null, $company->toArray());
        return $company;
    }

    /**
     * Update an existing company profile.
     */
    public function update(Company $company) {
        $sql = "
            UPDATE `companies`
            SET `company_name` = :company_name,
                `website` = :website,
                `company_size` = :company_size,
                `industry` = :industry,
                `address` = :address,
                `phone` = :phone,
                `location` = :location,
                `company_description` = :company_description,
                `recruiter_description` = :recruiter_description,
                `gst_no` = :gst_no,
                `assigned_manager_id` = :assigned_manager_id,
                `assigned_recruiter_id` = :assigned_recruiter_id,
                `payment_type` = :payment_type,
                `payout_rate` = :payout_rate,
                `payment_cycle` = :payment_cycle,
                `credits` = :credits,
                `resume_credits` = :resume_credits,
                `job_credits` = :job_credits,
                `unlock_credits` = :unlock_credits,
                `seats_purchased` = :seats_purchased
        ";
        
        $params = [
            'id' => $company->id,
            'company_name' => $company->companyName,
            'website' => $company->website,
            'company_size' => $company->companySize,
            'industry' => $company->industry,
            'address' => $company->address,
            'phone' => $company->phone,
            'location' => $company->location,
            'company_description' => $company->companyDescription,
            'recruiter_description' => $company->recruiterDescription,
            'gst_no' => $company->gstNo,
            'assigned_manager_id' => $company->assignedManagerId,
            'assigned_recruiter_id' => $company->assignedRecruiterId,
            'payment_type' => $company->paymentType,
            'payout_rate' => $company->payoutRate,
            'payment_cycle' => $company->paymentCycle,
            'credits' => $company->credits,
            'resume_credits' => $company->resume_credits,
            'job_credits' => $company->job_credits,
            'unlock_credits' => $company->unlock_credits,
            'seats_purchased' => $company->seats_purchased
        ];

        if ($company->logoPath !== null) {
            $sql .= ", `logo_path` = :logo_path";
            $params['logo_path'] = $company->logoPath;
        }
        if ($company->gstCertificatePath !== null) {
            $sql .= ", `gst_certificate_path` = :gst_certificate_path";
            $params['gst_certificate_path'] = $company->gstCertificatePath;
        }

        $sql .= " WHERE `id` = :id";
        
        $stmt = $this->db->prepare($sql);
        $res = $stmt->execute($params);
        if ($res) {
            $this->logAudit('UPDATE_COMPANY', 'companies', $company->id, null, $company->toArray());
        }
        return $res;
    }

    /**
     * Toggle active/suspended state of a company.
     */
    public function updateStatus($id, $status) {
        $stmt = $this->db->prepare("UPDATE `companies` SET `status` = :status, `is_verified` = :verified WHERE `id` = :id");
        $verified = (strtolower($status) === 'active') ? 1 : 0;
        $res = $stmt->execute(['status' => $status, 'verified' => $verified, 'id' => $id]);
        if ($res) {
            $this->logAudit('UPDATE_COMPANY_STATUS', 'companies', $id, null, ['status' => $status]);
        }
        return $res;
    }

    /**
     * Safely delete a company profile.
     */
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM `companies` WHERE `id` = :id");
        $res = $stmt->execute(['id' => $id]);
        if ($res) {
            $this->logAudit('DELETE_COMPANY', 'companies', $id);
        }
        return $res;
    }

    /**
     * Get dashboard analytics counters for companies module.
     */
    public function getDashboardStats() {
        $sql = "
            SELECT 
                (SELECT COUNT(*) FROM `companies`) AS total_companies,
                (SELECT COUNT(*) FROM `companies` WHERE LOWER(`status`) = 'active') AS active_companies,
                (SELECT COUNT(*) FROM `jobs` WHERE `role_type` = 'Company/Business') AS total_jobs,
                (SELECT COUNT(*) FROM `jobs` WHERE `role_type` = 'Company/Business' AND `status` = 'active') AS active_jobs,
                (SELECT COUNT(*) FROM `job_applications` ja JOIN jobs j ON ja.job_id = j.id WHERE j.role_type = 'Company/Business') AS total_submissions,
                (SELECT COUNT(*) FROM `offers` o JOIN job_applications ja ON o.application_id = ja.id JOIN jobs j ON ja.job_id = j.id WHERE j.role_type = 'Company/Business' AND o.status = 'accepted') AS placements_made,
                (SELECT COALESCE(SUM(i.total_amount), 0.00) FROM invoices i WHERE i.company_id IS NOT NULL AND i.status = 'paid') AS revenue_generated,
                (SELECT COALESCE(SUM(c.credits + c.resume_credits + c.job_credits + c.unlock_credits), 0) FROM companies c) AS total_allocated_credits
        ";
        return $this->db->query($sql)->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get aggregate timeline trends for dashboard.
     */
    public function getAnalyticsTrends() {
        // Daily Signups
        $signups = $this->db->query("
            SELECT DATE_FORMAT(created_at, '%b %d') as label, COUNT(*) as val 
            FROM companies 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
            GROUP BY DATE(created_at) 
            ORDER BY created_at ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // Job Creation
        $jobs = $this->db->query("
            SELECT DATE_FORMAT(created_at, '%b %d') as label, COUNT(*) as val 
            FROM jobs 
            WHERE role_type = 'Company/Business' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
            GROUP BY DATE(created_at) 
            ORDER BY created_at ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // Submissions
        $submissions = $this->db->query("
            SELECT DATE_FORMAT(ja.created_at, '%b %d') as label, COUNT(*) as val 
            FROM job_applications ja
            JOIN jobs j ON ja.job_id = j.id
            WHERE j.role_type = 'Company/Business' AND ja.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY DATE(ja.created_at)
            ORDER BY ja.created_at ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // Placements
        $placements = $this->db->query("
            SELECT DATE_FORMAT(o.created_at, '%b %d') as label, COUNT(*) as val 
            FROM offers o
            JOIN job_applications ja ON o.application_id = ja.id
            JOIN jobs j ON ja.job_id = j.id
            WHERE j.role_type = 'Company/Business' AND o.status = 'accepted' AND o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY DATE(o.created_at)
            ORDER BY o.created_at ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // Revenue
        $revenue = $this->db->query("
            SELECT DATE_FORMAT(created_at, '%b %Y') as label, SUM(total_amount) as val 
            FROM invoices 
            WHERE company_id IS NOT NULL AND status = 'paid' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY MONTH(created_at)
            ORDER BY created_at ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        return [
            'signups' => $signups,
            'jobs' => $jobs,
            'submissions' => $submissions,
            'placements' => $placements,
            'revenue' => $revenue
        ];
    }

    /**
     * Get recruiters assigned to the company.
     */
    public function getRecruiters($companyId) {
        $stmt = $this->db->prepare("
            SELECT u.id, u.full_name, u.email, rp.base_salary, rp.commission_rate, u.created_at,
                   COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.employer_id = c.user_id AND j.status = 'active'), 0) AS active_jobs,
                   COALESCE((SELECT COUNT(*) FROM job_applications ja JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = c.user_id), 0) AS candidates_managed,
                   COALESCE((SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = c.user_id AND o.status = 'accepted'), 0) AS placements
            FROM companies c
            JOIN users u ON c.assigned_recruiter_id = u.id OR u.id IN (SELECT user_id FROM recruiter_profiles WHERE manager_id = c.assigned_manager_id)
            LEFT JOIN recruiter_profiles rp ON u.id = rp.user_id
            WHERE c.id = :company_id AND u.role = 'recruiter'
        ");
        $stmt->execute(['company_id' => $companyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Add a recruiter user account.
     */
    public function addRecruiter($companyId, $recName, $recEmail, $recMobile, $designation = 'Recruiter') {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $recEmail]);
        $user = $stmt->fetch();
        
        if ($user) {
            $userId = $user['id'];
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO `users` (`full_name`, `email`, `password_hash`, `role`)
                VALUES (:full_name, :email, :password_hash, 'recruiter')
            ");
            $stmt->execute([
                'full_name' => $recName,
                'email' => $recEmail,
                'password_hash' => password_hash('WelcomeRiksoRecruiter2026!', PASSWORD_BCRYPT)
            ]);
            $userId = $this->db->lastInsertId();
        }

        // Check recruiter profile
        $stmt = $this->db->prepare("SELECT id FROM recruiter_profiles WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        if (!$stmt->fetch()) {
            $stmt = $this->db->prepare("INSERT INTO recruiter_profiles (user_id) VALUES (:user_id)");
            $stmt->execute(['user_id' => $userId]);
        }

        // Link assigned recruiter to company
        $stmt = $this->db->prepare("UPDATE `companies` SET `assigned_recruiter_id` = :rec_id WHERE `id` = :company_id");
        $res = $stmt->execute(['rec_id' => $userId, 'company_id' => $companyId]);
        if ($res) {
            $this->logAudit('ADD_RECRUITER', 'companies', $companyId, null, ['recruiter_id' => $userId, 'recruiter_email' => $recEmail]);
        }
        return $res;
    }

    /**
     * Remove recruiter from company linkage.
     */
    public function removeRecruiter($companyId, $userId) {
        $stmt = $this->db->prepare("UPDATE `companies` SET `assigned_recruiter_id` = NULL WHERE `id` = :company_id AND `assigned_recruiter_id` = :user_id");
        $res = $stmt->execute(['company_id' => $companyId, 'user_id' => $userId]);
        if ($res) {
            $this->logAudit('REMOVE_RECRUITER', 'companies', $companyId, null, ['recruiter_id' => $userId]);
        }
        return $res;
    }

    /**
     * Get job postings for a company.
     */
    public function getJobs($companyId) {
        $stmt = $this->db->prepare("
            SELECT j.id, j.job_title, j.company_name, j.recruiter_name, j.department, j.status, j.created_at,
                   (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_id = j.id) AS applications_count
            FROM jobs j
            JOIN companies c ON j.employer_id = c.user_id
            WHERE c.id = :company_id
            ORDER BY j.id DESC
        ");
        $stmt->execute(['company_id' => $companyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get candidates pipeline activity.
     */
    public function getCandidates($companyId) {
        $stmt = $this->db->prepare("
            SELECT ja.id, u.full_name as candidate_name, u.email, j.recruiter_name, j.job_title, j.company_name, ja.status, ja.updated_at
            FROM job_applications ja
            JOIN jobs j ON ja.job_id = j.id
            JOIN candidates cand ON ja.candidate_id = cand.id
            JOIN users u ON cand.user_id = u.id
            JOIN companies c ON j.employer_id = c.user_id
            WHERE c.id = :company_id
            ORDER BY ja.updated_at DESC
        ");
        $stmt->execute(['company_id' => $companyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get billing invoices.
     */
    public function getInvoices($companyId) {
        $stmt = $this->db->prepare("
            SELECT i.*, p.name as plan_name
            FROM invoices i
            LEFT JOIN subscriptions s ON i.subscription_id = s.id
            LEFT JOIN subscription_plans p ON s.plan_id = p.id
            WHERE i.company_id = :company_id
            ORDER BY i.id DESC
        ");
        $stmt->execute(['company_id' => $companyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Log a company invoice.
     */
    public function logInvoice($companyId, $invoiceNumber, $amount, $gstAmount, $dueDate, $status = 'unpaid') {
        $totalAmount = $amount + $gstAmount;
        
        $stmt = $this->db->prepare("
            INSERT INTO `invoices` (`company_id`, `invoice_number`, `amount`, `gst_amount`, `total_amount`, `status`, `due_date`)
            VALUES (:company_id, :invoice_number, :amount, :gst_amount, :total_amount, :status, :due_date)
        ");
        $res = $stmt->execute([
            'company_id' => $companyId,
            'invoice_number' => $invoiceNumber,
            'amount' => $amount,
            'gst_amount' => $gstAmount,
            'total_amount' => $totalAmount,
            'status' => $status,
            'due_date' => $dueDate
        ]);
        if ($res) {
            $invoiceId = $this->db->lastInsertId();
            $this->logAudit('CREATE_INVOICE', 'invoices', $invoiceId, null, ['invoice_number' => $invoiceNumber, 'total_amount' => $totalAmount]);
        }
        return $res;
    }

    /**
     * Mark invoice as paid and record matching payment.
     */
    public function markInvoicePaid($invoiceId) {
        $this->db->beginTransaction();
        try {
            // Update invoice
            $stmt = $this->db->prepare("UPDATE `invoices` SET `status` = 'paid' WHERE `id` = :id");
            $stmt->execute(['id' => $invoiceId]);

            // Get invoice info to log payment record
            $stmt = $this->db->prepare("SELECT total_amount, invoice_number FROM `invoices` WHERE `id` = :id");
            $stmt->execute(['id' => $invoiceId]);
            $inv = $stmt->fetch();
            
            if ($inv) {
                $stmt = $this->db->prepare("
                    INSERT INTO `payments` (`invoice_id`, `amount`, `payment_method`, `transaction_id`, `status`, `paid_at`)
                    VALUES (:invoice_id, :amount, 'Bank Transfer', :trans_id, 'completed', NOW())
                ");
                $stmt->execute([
                    'invoice_id' => $invoiceId,
                    'amount' => $inv['total_amount'],
                    'trans_id' => 'TXN-' . strtoupper(uniqid()) . '-' . $inv['invoice_number']
                ]);
                $this->logAudit('MARK_INVOICE_PAID', 'invoices', $invoiceId, null, ['invoice_number' => $inv['invoice_number'], 'total_amount' => $inv['total_amount']]);
            }
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}

