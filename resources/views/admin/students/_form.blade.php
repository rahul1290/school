@php
    $isEdit = isset($student) && $student->exists;
    $selectedSessionId = old(
        'academic_session_id',
        isset($activeEnrollment) && $activeEnrollment
            ? $activeEnrollment->academic_session_id
            : ($isEdit ? $student->academic_session_id : ($currentSession ? $currentSession->id : ''))
    );

    $selectedClassId = old('school_class_id');
    if (! $selectedClassId && isset($activeEnrollment) && $activeEnrollment) {
        $selectedClassId = $activeEnrollment->school_class_id;
    } elseif (! $selectedClassId && $isEdit) {
        $matchedClass = $classes->firstWhere('code', $student->class) ?: $classes->firstWhere('name', $student->class);
        $selectedClassId = $matchedClass ? $matchedClass->id : '';
    }

    $currentRollNo = old('roll_no', isset($activeEnrollment) && $activeEnrollment ? $activeEnrollment->roll_no : '');
@endphp

@if($errors->any())
    <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm">
        <p class="font-bold mb-1">Please fix the following errors:</p>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="space-y-6">
    <!-- Academic & Enrollment Details -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">1. Academic & Enrollment Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Academic Session</label>
                <select name="academic_session_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white text-sm focus:ring-2 focus:ring-indigo-500">
                    @foreach($sessions as $sess)
                        <option value="{{ $sess->id }}" {{ (string) $selectedSessionId === (string) $sess->id ? 'selected' : '' }}>
                            {{ $sess->name }} {{ $sess->is_current ? '(Current)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Class <span class="text-rose-600">*</span></label>
                <select name="school_class_id" required class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white text-sm focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- Select Class --</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ (string) $selectedClassId === (string) $cls->id ? 'selected' : '' }}>
                            {{ $cls->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Status <span class="text-rose-600">*</span></label>
                <select name="status" required class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white text-sm focus:ring-2 focus:ring-indigo-500">
                    @php $statusVal = old('status', $isEdit ? $student->status : 'Approved'); @endphp
                    <option value="Approved" {{ $statusVal === 'Approved' ? 'selected' : '' }}>Approved (Enrolled)</option>
                    <option value="Pending" {{ $statusVal === 'Pending' ? 'selected' : '' }}>Pending</option>
                    <option value="Rejected" {{ $statusVal === 'Rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Admission No</label>
                <input type="text" name="admission_no" value="{{ old('admission_no', $isEdit ? $student->admission_no : '') }}"
                       placeholder="e.g. 1025"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Roll No (Session)</label>
                <input type="text" name="roll_no" value="{{ $currentRollNo }}"
                       placeholder="e.g. 12"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Admission Date</label>
                <input type="date" name="admission_date" value="{{ old('admission_date', $isEdit ? $student->admission_date : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
        </div>
    </div>

    <!-- Personal Details -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">2. Student Personal Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Student Full Name <span class="text-rose-600">*</span></label>
                <input type="text" name="name" required value="{{ old('name', $isEdit ? $student->name : '') }}"
                       placeholder="Enter student full name"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Date of Birth</label>
                <input type="date" name="dob" value="{{ old('dob', $isEdit ? $student->dob : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                @if($isEdit && $student->dob_in_words)
                    <p class="text-xs text-slate-500 mt-1">In words: {{ $student->dob_in_words }}</p>
                @else
                    <p class="text-xs text-slate-400 mt-1">DOB in words is auto-generated from Date of Birth.</p>
                @endif
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Gender</label>
                @php $genderVal = old('gender', $isEdit ? $student->gender : ''); @endphp
                <select name="gender" class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white text-sm focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- Select --</option>
                    <option value="Male" {{ $genderVal === 'Male' ? 'selected' : '' }}>Male</option>
                    <option value="Female" {{ $genderVal === 'Female' ? 'selected' : '' }}>Female</option>
                    <option value="Other" {{ $genderVal === 'Other' ? 'selected' : '' }}>Other</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Blood Group</label>
                <input type="text" name="blood_group" value="{{ old('blood_group', $isEdit ? $student->blood_group : '') }}"
                       placeholder="e.g. O+"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Category</label>
                @php $categoryVal = old('category', $isEdit ? $student->category : ''); @endphp
                <select name="category" class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white text-sm focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- Select --</option>
                    @foreach(['General', 'OBC', 'SC', 'ST', 'EWS', 'Other'] as $cat)
                        <option value="{{ $cat }}" {{ $categoryVal === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Caste</label>
                <input type="text" name="caste" value="{{ old('caste', $isEdit ? $student->caste : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nationality</label>
                <input type="text" name="nationality" value="{{ old('nationality', $isEdit ? ($student->nationality ?: 'Indian') : 'Indian') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Student Photo (Optional)</label>
                <input type="file" name="student_photo" accept="image/*"
                       class="w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                @if($isEdit && $student->student_photo)
                    <div class="mt-2 flex items-center gap-2">
                        <img src="{{ asset($student->student_photo) }}" alt="{{ $student->name }}" class="w-12 h-12 rounded-lg object-cover border border-slate-200">
                        <span class="text-xs text-slate-500">Current photo</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Identity & Bank Details -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">3. Identity & Bank Details (Optional)</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Aadhaar No</label>
                <input type="text" name="aadhaar_no" value="{{ old('aadhaar_no', $isEdit ? $student->aadhaar_no : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">APAAR ID</label>
                <input type="text" name="apaar_id" value="{{ old('apaar_id', $isEdit ? $student->apaar_id : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">PEN No</label>
                <input type="text" name="pen_no" value="{{ old('pen_no', $isEdit ? $student->pen_no : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Bank Account No</label>
                <input type="text" name="bank_account_no" value="{{ old('bank_account_no', $isEdit ? $student->bank_account_no : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">IFSC Code</label>
                <input type="text" name="ifsc_code" value="{{ old('ifsc_code', $isEdit ? $student->ifsc_code : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
        </div>
    </div>

    <!-- Parent Details -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">4. Parent / Guardian Details (Optional)</h2>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Father's Name</label>
                <input type="text" name="father_name" value="{{ old('father_name', $isEdit ? $student->father_name : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Father's Mobile</label>
                <input type="text" name="father_mobile" value="{{ old('father_mobile', $isEdit ? $student->father_mobile : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Father's Occupation</label>
                <input type="text" name="father_occupation" value="{{ old('father_occupation', $isEdit ? $student->father_occupation : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Father's Aadhaar</label>
                <input type="text" name="father_aadhaar" value="{{ old('father_aadhaar', $isEdit ? $student->father_aadhaar : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Mother's Name</label>
                <input type="text" name="mother_name" value="{{ old('mother_name', $isEdit ? $student->mother_name : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Mother's Mobile</label>
                <input type="text" name="mother_mobile" value="{{ old('mother_mobile', $isEdit ? $student->mother_mobile : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Mother's Occupation</label>
                <input type="text" name="mother_occupation" value="{{ old('mother_occupation', $isEdit ? $student->mother_occupation : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Mother's Aadhaar</label>
                <input type="text" name="mother_aadhaar" value="{{ old('mother_aadhaar', $isEdit ? $student->mother_aadhaar : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
        </div>
    </div>

    <!-- Address & Previous School -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900 font-['Outfit'] mb-4 pb-2 border-b border-slate-100">5. Address & Previous School (Optional)</h2>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Address Line 1</label>
                <input type="text" name="address_line_1" value="{{ old('address_line_1', $isEdit ? $student->address_line_1 : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Address Line 2</label>
                <input type="text" name="address_line_2" value="{{ old('address_line_2', $isEdit ? $student->address_line_2 : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">State</label>
                <input type="text" name="state" value="{{ old('state', $isEdit ? ($student->state ?: 'Chhattisgarh') : 'Chhattisgarh') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Pin Code</label>
                <input type="text" name="pin_code" value="{{ old('pin_code', $isEdit ? $student->pin_code : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Previous School</label>
                <input type="text" name="prev_school_name" value="{{ old('prev_school_name', $isEdit ? $student->prev_school_name : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Verified By</label>
                <input type="text" name="verified_by" value="{{ old('verified_by', $isEdit ? $student->verified_by : '') }}"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
        </div>
    </div>
</div>
