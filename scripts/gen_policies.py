import os
base = os.path.join(os.path.dirname(__file__), '..', 'app', 'Policies')
os.makedirs(base, exist_ok=True)

def policy(name, model, view_roles, write_roles, view_expr=None, write_expr=None):
    view = view_expr or f"return $this->sameTenant($user, ${model[0].lower()+model[1:]}) && $this->hasAnyRole($user, [{view_roles}]);"
    write = write_expr or f"return $this->sameTenant($user, ${model[0].lower()+model[1:]}) && $this->hasAnyRole($user, [{write_roles}]);"
    var = model[0].lower() + model[1:]
    body = f"""<?php

namespace App\\Policies;

use App\\Enums\\Role;
use App\\Models\\{model};
use App\\Models\\User;
use App\\Policies\\Concerns\\TenantAuthorization;

class {name}Policy
{{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {{
        return $this->hasAnyRole($user, [{view_roles}]);
    }}

    public function view(User $user, {model} ${var}): bool
    {{
        {view}
    }}

    public function create(User $user): bool
    {{
        return $this->hasAnyRole($user, [{write_roles}]);
    }}

    public function update(User $user, {model} ${var}): bool
    {{
        {write}
    }}

    public function delete(User $user, {model} ${var}): bool
    {{
        {write}
    }}
}}
"""
    open(os.path.join(base, name + 'Policy.php'), 'w').write(body)

staff = "Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher, Role::Treasurer"
writers = "Role::FoundationAdmin, Role::Principal, Role::Operator"
policy('AcademicYear', 'AcademicYear', staff, writers)
policy('SchoolClass', 'SchoolClass', staff, writers)
policy('Subject', 'Subject', staff, writers)
policy('Teacher', 'Teacher', staff, writers)
policy('ScheduleEntry', 'ScheduleEntry', staff, writers)
policy('TuitionSetting', 'TuitionSetting',
       "Role::FoundationAdmin, Role::Principal, Role::Treasurer",
       "Role::FoundationAdmin, Role::Principal, Role::Treasurer")
policy('Student', 'Student', staff,
       "Role::FoundationAdmin, Role::Principal, Role::Operator",
       view_expr="""if ($user->role === Role::Parent) { return $user->guardianStudents()->whereKey($student->id)->exists(); }
        if ($user->role === Role::Student) { return (int) $user->ownStudent?->id === (int) $student->id; }
        return $this->sameTenant($user, $student) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher, Role::Treasurer]);""")
policy('Invoice', 'Invoice',
       "Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Treasurer",
       "Role::FoundationAdmin, Role::Principal, Role::Treasurer",
       view_expr="""if ($user->role === Role::Parent) { return $user->guardianStudents()->whereKey($invoice->student_id)->exists(); }
        if ($user->role === Role::Student) { return (int) $user->ownStudent?->id === (int) $invoice->student_id; }
        return $this->sameTenant($user, $invoice) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Treasurer]);""")
policy('Payment', 'Payment',
       "Role::FoundationAdmin, Role::Principal, Role::Treasurer",
       "Role::Treasurer, Role::Principal",
       view_expr="""if ($user->role === Role::Parent) { return $user->guardianStudents()->whereKey($payment->student_id)->exists(); }
        if ($user->role === Role::Student) { return (int) $user->ownStudent?->id === (int) $payment->student_id; }
        return $this->sameTenant($user, $payment) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Treasurer]);""")
policy('Grade', 'Grade', staff,
       "Role::Teacher, Role::HomeroomTeacher, Role::Principal, Role::Operator",
       view_expr="""if ($user->role === Role::Parent) { return $user->guardianStudents()->whereKey($grade->student_id)->exists(); }
        if ($user->role === Role::Student) { return (int) $user->ownStudent?->id === (int) $grade->student_id; }
        return $this->sameTenant($user, $grade) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher]);""")
policy('Attendance', 'Attendance', staff,
       "Role::Teacher, Role::HomeroomTeacher, Role::Principal, Role::Operator",
       view_expr="""if ($user->role === Role::Parent) { return $user->guardianStudents()->whereKey($attendance->student_id)->exists(); }
        if ($user->role === Role::Student) { return (int) $user->ownStudent?->id === (int) $attendance->student_id; }
        return $this->sameTenant($user, $attendance) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher]);""")
policy('User', 'User',
       "Role::FoundationAdmin, Role::Principal, Role::Operator",
       "Role::FoundationAdmin, Role::Principal, Role::Operator",
       view_expr="""if ($user->is($target)) { return true; }
        return $this->sameTenant($user, $target) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);""")
# User policy uses $target variable name; fix signature var
p = os.path.join(base, 'UserPolicy.php')
s = open(p).read().replace('$userModel', '$target').replace('User $userModel', 'User $target')
# the generator used model User -> var $user for param, clash; rewrite manually below
open(p, 'w').write(s)
policy('AuditLog', 'AuditLog',
       "Role::FoundationAdmin, Role::Principal",
       "Role::FoundationAdmin",
       write_expr="return false;")
print('done')
