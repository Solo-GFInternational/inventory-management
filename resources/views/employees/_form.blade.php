{{--
    Employee fields, shared by the create and edit modals.
      $employee  the employee being edited, or null when creating
      $useOld    whether to repopulate from old() input (only for the form that was submitted)
--}}
@php
    $value = fn (string $field, $default = null) => $useOld ? old($field, $default) : $default;
@endphp

<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="{{ $prefix }}name" class="gf-label">Full name <span class="text-danger-600">*</span></label>
        <input id="{{ $prefix }}name" name="name" value="{{ $value('name', $employee?->name) }}" required maxlength="255" class="gf-input">
    </div>
    <div>
        <label for="{{ $prefix }}employee_number" class="gf-label">Employee number</label>
        <input id="{{ $prefix }}employee_number" name="employee_number" value="{{ $value('employee_number', $employee?->employee_number) }}" maxlength="50" class="gf-input">
    </div>
    <div>
        <label for="{{ $prefix }}email" class="gf-label">Email</label>
        <input id="{{ $prefix }}email" name="email" type="email" value="{{ $value('email', $employee?->email) }}" maxlength="255" class="gf-input">
    </div>
    <div>
        <label for="{{ $prefix }}department" class="gf-label">Department</label>
        <input id="{{ $prefix }}department" name="department" value="{{ $value('department', $employee?->department) }}" maxlength="255" list="departments" class="gf-input">
    </div>
    <div>
        <label for="{{ $prefix }}job_title" class="gf-label">Job title</label>
        <input id="{{ $prefix }}job_title" name="job_title" value="{{ $value('job_title', $employee?->job_title) }}" maxlength="255" class="gf-input">
    </div>
    <div>
        <label for="{{ $prefix }}phone" class="gf-label">Phone</label>
        <input id="{{ $prefix }}phone" name="phone" value="{{ $value('phone', $employee?->phone) }}" maxlength="50" class="gf-input">
    </div>
    <div class="flex items-end">
        <input type="hidden" name="active_yn" value="0">
        <label class="flex items-center gap-2 py-2 text-sm font-medium text-gray-950">
            <input type="checkbox" name="active_yn" value="1" @checked($value('active_yn', $employee?->active_yn ?? true)) class="size-4 rounded accent-primary-600">
            Active employee
        </label>
    </div>
</div>
