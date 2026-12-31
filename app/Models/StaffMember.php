<?php

namespace App\Models;

use App\Contracts\Employable;
use App\Models\Concerns\HasHrRecords;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class StaffMember extends Model implements Employable
{
    use HasFactory, HasHrRecords;

    protected $fillable = [
        'user_id',
        'name',
        'code',
        'department',
        'job_title',
        'contract_type',
        'phone',
        'email',
        'salary',
        'employment_start_date',
        'employment_end_date',
        'max_loan_limit',
        'annual_leave_allowance',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'salary' => 'decimal:2',
        'max_loan_limit' => 'decimal:2',
        'employment_start_date' => 'date',
        'employment_end_date' => 'date',
        'annual_leave_allowance' => 'integer',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getEmployeeName(): string
    {
        return (string) $this->name;
    }

    public function getMonthlySalary(): float
    {
        return (float) ($this->salary ?? 0);
    }

    public function getWorkingDaysBasis(): int
    {
        return 30;
    }

    public function getMaxLoanLimit(): float
    {
        return (float) ($this->max_loan_limit ?? 0);
    }

    public function getAnnualLeaveAllowance(): int
    {
        return (int) ($this->annual_leave_allowance ?? 21);
    }

    public function usesSplitPayout(): bool
    {
        return false;
    }

    public function getEmploymentStartDate(): ?Carbon
    {
        return $this->employment_start_date;
    }

    public function getEmploymentEndDate(): ?Carbon
    {
        return $this->employment_end_date;
    }

    public function getEmployableLabel(): string
    {
        return 'Staff';
    }
}
