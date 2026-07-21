<?php
/**
 * Job Model
 */
class Job {
    public $id;
    public $employerId;
    public $roleType;
    public $companyName;
    public $hiringForCompany;
    public $hideCompany;
    public $jobTitle;
    public $minExperience;
    public $maxExperience;
    public $freshersAllowed;
    public $minSalary;
    public $maxSalary;
    public $perks;
    public $department;
    public $jobRole;
    public $jobLocations;
    public $qualification;
    public $degrees;
    public $genderPreference;
    public $skills;
    public $candidateIndustries;
    public $languages;
    public $screeningQuestions;
    public $jobDescription;
    public $aboutCompany;
    public $allowDirectCalls;
    public $recruiterName;
    public $recruiterPhone;
    public $callTimeFrom;
    public $callTimeTo;
    public $callDays;
    public $status;
    public $createdAt;
    public $updatedAt;

    public function __construct($data = []) {
        $this->id = $data['id'] ?? null;
        $this->employerId = $data['employer_id'] ?? null;
        $this->roleType = $data['role_type'] ?? 'Company/Business';
        $this->companyName = $data['company_name'] ?? '';
        $this->hiringForCompany = $data['hiring_for_company'] ?? null;
        $this->hideCompany = $data['hide_company'] ?? 0;
        $this->jobTitle = $data['job_title'] ?? '';
        $this->minExperience = $data['min_experience'] ?? null;
        $this->maxExperience = $data['max_experience'] ?? null;
        $this->freshersAllowed = $data['freshers_allowed'] ?? 0;
        $this->minSalary = $data['min_salary'] ?? null;
        $this->maxSalary = $data['max_salary'] ?? null;
        $this->perks = $data['perks'] ?? null;
        $this->department = $data['department'] ?? null;
        $this->jobRole = $data['job_role'] ?? null;
        $this->jobLocations = $data['job_locations'] ?? null;
        $this->qualification = $data['qualification'] ?? null;
        $this->degrees = $data['degrees'] ?? null;
        $this->genderPreference = $data['gender_preference'] ?? 'Any';
        $this->skills = $data['skills'] ?? null;
        $this->candidateIndustries = $data['candidate_industries'] ?? null;
        $this->languages = $data['languages'] ?? null;
        $this->screeningQuestions = $data['screening_questions'] ?? null;
        $this->jobDescription = $data['job_description'] ?? null;
        $this->aboutCompany = $data['about_company'] ?? null;
        $this->allowDirectCalls = $data['allow_direct_calls'] ?? 1;
        $this->recruiterName = $data['recruiter_name'] ?? null;
        $this->recruiterPhone = $data['recruiter_phone'] ?? null;
        $this->callTimeFrom = $data['call_time_from'] ?? null;
        $this->callTimeTo = $data['call_time_to'] ?? null;
        $this->callDays = $data['call_days'] ?? null;
        $this->status = $data['status'] ?? 'active';
        $this->createdAt = $data['created_at'] ?? null;
        $this->updatedAt = $data['updated_at'] ?? null;
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'employer_id' => $this->employerId,
            'job_title' => $this->jobTitle,
            'company_name' => $this->companyName,
            'status' => $this->status,
            'created_at' => $this->createdAt
        ];
    }
}
