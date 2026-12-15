@extends('layouts.admin')

@section('title', 'Admin - Edit Admission')

@section('content')
<div>
    <div>
        
        <div class="flex justify-between items-center mb-6">
            <a href="{{ route('admin.admissions.index') }}" class="text-indigo-600 hover:text-indigo-900 font-semibold flex items-center gap-2">
                &larr; Back to Admissions List
            </a>
            <button type="button" onclick="printAdmission()" class="px-4 py-2 bg-emerald-600 text-white font-bold rounded-lg shadow hover:bg-emerald-700 hover:-translate-y-0.5 transition-all text-sm flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Print Form
            </button>
        </div>

        <div class="bg-white shadow-xl rounded-2xl overflow-hidden mb-8">
            <div class="p-8 border-b border-slate-100 bg-slate-800">
                <h2 class="text-2xl font-bold text-white">Edit Admission #{{ $admission->id }}</h2>
                <p class="text-slate-300 mt-1">Submitted on {{ $admission->created_at->format('M d, Y h:i A') }}</p>
            </div>

            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 m-8 mb-0 rounded relative" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 m-8 mb-0 rounded relative" role="alert">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.admissions.update', $admission) }}" method="POST" enctype="multipart/form-data" class="relative">
                @csrf
                @method('PUT')
                
                <!-- 1. Student Information -->
                <div class="relative z-10 p-8 border-b border-slate-100">
                    <h2 class="text-xl font-bold text-slate-800 mb-6 bg-slate-100 p-3 rounded-lg">1. Student Information</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-2 flex gap-4">
                            <div class="w-1/2">
                                <label class="block text-sm font-medium text-slate-700 mb-1">Name</label>
                                <input type="text" name="name" value="{{ old('name', $admission->name) }}" pattern="[a-zA-Z\s\.\'\-]+" title="Only characters are allowed" oninput="this.value = this.value.replace(/[^a-zA-Z\s\.\'\-]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div class="w-1/2">
                                <label class="block text-sm font-medium text-slate-700 mb-1">Class</label>
                                <select name="class" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white" id="classSelect">
                                    <option value="">Select Class</option>
                                    <option value="Nursery" {{ old('class', $admission->class) == 'Nursery' ? 'selected' : '' }}>Nursery</option>
                                    <option value="LKG" {{ old('class', $admission->class) == 'LKG' ? 'selected' : '' }}>LKG</option>
                                    <option value="UKG" {{ old('class', $admission->class) == 'UKG' ? 'selected' : '' }}>UKG</option>
                                    <option value="1" {{ old('class', $admission->class) == '1' ? 'selected' : '' }}>1st</option>
                                    <option value="2" {{ old('class', $admission->class) == '2' ? 'selected' : '' }}>2nd</option>
                                    <option value="3" {{ old('class', $admission->class) == '3' ? 'selected' : '' }}>3rd</option>
                                    <option value="4" {{ old('class', $admission->class) == '4' ? 'selected' : '' }}>4th</option>
                                    <option value="5" {{ old('class', $admission->class) == '5' ? 'selected' : '' }}>5th</option>
                                    <option value="6" {{ old('class', $admission->class) == '6' ? 'selected' : '' }}>6th</option>
                                    <option value="7" {{ old('class', $admission->class) == '7' ? 'selected' : '' }}>7th</option>
                                    <option value="8" {{ old('class', $admission->class) == '8' ? 'selected' : '' }}>8th</option>
                                    <option value="9" {{ old('class', $admission->class) == '9' ? 'selected' : '' }}>9th</option>
                                    <option value="10" {{ old('class', $admission->class) == '10' ? 'selected' : '' }}>10th</option>
                                    <option value="11" {{ old('class', $admission->class) == '11' ? 'selected' : '' }}>11th</option>
                                    <option value="12" {{ old('class', $admission->class) == '12' ? 'selected' : '' }}>12th</option>
                                </select>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Category</label>
                            <select name="category" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                                @foreach(['General', 'OBC', 'SC', 'ST', 'Other'] as $cat)
                                    <option value="{{ $cat }}" {{ old('category', $admission->category) == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Caste</label>
                            <input type="text" name="caste" value="{{ old('caste', $admission->caste) }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Gender</label>
                            <select name="gender" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                                @foreach(['Male', 'Female', 'Other'] as $gen)
                                    <option value="{{ $gen }}" {{ old('gender', $admission->gender) == $gen ? 'selected' : '' }}>{{ $gen }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nationality</label>
                            <select name="nationality" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                                @foreach(['Indian', 'Other'] as $nat)
                                    <option value="{{ $nat }}" {{ old('nationality', $admission->nationality) == $nat ? 'selected' : '' }}>{{ $nat }}</option>
                                @endforeach
                            </select>
                        </div>
 
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Aadhaar No.</label>
                            <input type="number" name="aadhaar_no" value="{{ old('aadhaar_no', $admission->aadhaar_no) }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">APAAR ID</label>
                            <input type="text" name="apaar_id" value="{{ old('apaar_id', $admission->apaar_id) }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Date of Birth</label>
                                <input type="date" name="dob" value="{{ old('dob', $admission->dob) }}" required id="dob_input" onchange="const words = convertDateToWords(this.value); document.getElementById('dob_words').value = words; document.getElementById('dob_words_text').innerText = words;" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                <input type="hidden" name="dob_words" value="{{ old('dob_words', $admission->dob_words) }}" id="dob_words" required>
                                <p id="dob_words_text" class="text-sm text-slate-600 mt-1.5 font-medium">{{ old('dob_words', $admission->dob_words) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Blood Group</label>
                                <select name="blood_group" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                                    <option value="">Select Blood Group</option>
                                    @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                        <option value="{{ $bg }}" {{ old('blood_group', $admission->blood_group) == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Student Photo</label>
                                <div class="flex items-center gap-4">
                                    <div id="photo_preview_box" class="w-16 h-20 border border-slate-300 rounded-lg overflow-hidden flex items-center justify-center bg-slate-50 flex-shrink-0">
                                        @if($admission->student_photo)
                                            <img id="photo_preview" src="{{ asset($admission->student_photo) }}" alt="Student Photo" class="w-full h-full object-contain">
                                        @else
                                            <img id="photo_preview" src="" alt="Student Photo" class="hidden w-full h-full object-contain">
                                            <span id="photo_placeholder_text" class="text-[10px] text-slate-400 font-bold uppercase">No Photo</span>
                                        @endif
                                    </div>
                                    <div class="flex-grow">
                                        <input type="file" name="student_photo" id="student_photo_input" accept="image/*" class="w-full px-4 py-1.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                                        <p class="text-xs text-slate-500 mt-1">Allowed: JPG, JPEG, PNG. Max: 2MB.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
 
                        <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">PEN No.</label>
                                <input type="text" name="pen_no" value="{{ old('pen_no', $admission->pen_no) }}" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Bank Account No.</label>
                                <input type="text" name="bank_account_no" value="{{ old('bank_account_no', $admission->bank_account_no) }}" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">IFSC Code</label>
                                <input type="text" name="ifsc_code" value="{{ old('ifsc_code', $admission->ifsc_code) }}" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 text-uppercase" placeholder="e.g. SBIN0001234">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Previous School Details -->
                <div class="relative z-10 p-8 border-b border-slate-100">
                    <h2 class="text-xl font-bold text-slate-800 mb-6 bg-slate-100 p-3 rounded-lg">2. Previous School Academic Details</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 mb-1">Previous School Detail Name</label>
                            <input type="text" name="prev_school_name" value="{{ old('prev_school_name', $admission->prev_school_name) }}" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Class</label>
                            <select name="prev_class" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                                <option value="">Select Class</option>
                                <option value="Nursery" {{ old('prev_class', $admission->prev_class) == 'Nursery' ? 'selected' : '' }}>Nursery</option>
                                <option value="LKG" {{ old('prev_class', $admission->prev_class) == 'LKG' ? 'selected' : '' }}>LKG</option>
                                <option value="UKG" {{ old('prev_class', $admission->prev_class) == 'UKG' ? 'selected' : '' }}>UKG</option>
                                <option value="1" {{ old('prev_class', $admission->prev_class) == '1' ? 'selected' : '' }}>1st</option>
                                <option value="2" {{ old('prev_class', $admission->prev_class) == '2' ? 'selected' : '' }}>2nd</option>
                                <option value="3" {{ old('prev_class', $admission->prev_class) == '3' ? 'selected' : '' }}>3rd</option>
                                <option value="4" {{ old('prev_class', $admission->prev_class) == '4' ? 'selected' : '' }}>4th</option>
                                <option value="5" {{ old('prev_class', $admission->prev_class) == '5' ? 'selected' : '' }}>5th</option>
                                <option value="6" {{ old('prev_class', $admission->prev_class) == '6' ? 'selected' : '' }}>6th</option>
                                <option value="7" {{ old('prev_class', $admission->prev_class) == '7' ? 'selected' : '' }}>7th</option>
                                <option value="8" {{ old('prev_class', $admission->prev_class) == '8' ? 'selected' : '' }}>8th</option>
                                <option value="9" {{ old('prev_class', $admission->prev_class) == '9' ? 'selected' : '' }}>9th</option>
                                <option value="10" {{ old('prev_class', $admission->prev_class) == '10' ? 'selected' : '' }}>10th</option>
                                <option value="11" {{ old('prev_class', $admission->prev_class) == '11' ? 'selected' : '' }}>11th</option>
                                <option value="12" {{ old('prev_class', $admission->prev_class) == '12' ? 'selected' : '' }}>12th</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Year of Passing</label>
                            <select name="prev_passing_year" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                                <option value="">Select Year</option>
                                @for($i = date('Y'); $i >= 2010; $i--)
                                    <option value="{{ $i }}" {{ old('prev_passing_year', $admission->prev_passing_year) == $i ? 'selected' : '' }}>{{ $i }}</option>
                                @endfor
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Medium of Instruction</label>
                            <select name="prev_medium" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                                <option value="">Select Medium</option>
                                @foreach(['English', 'Hindi', 'Other'] as $med)
                                    <option value="{{ $med }}" {{ old('prev_medium', $admission->prev_medium) == $med ? 'selected' : '' }}>{{ $med }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">School Board</label>
                            <select name="prev_board" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                                <option value="">Select Board</option>
                                @foreach(['CBSE', 'State Board', 'NIOS', 'Other'] as $board)
                                    <option value="{{ $board }}" {{ old('prev_board', $admission->prev_board) == $board ? 'selected' : '' }}>{{ $board }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- 3. Parent / Guardian Details -->
                <div class="relative z-10 p-8 border-b border-slate-100">
                    <h2 class="text-xl font-bold text-slate-800 mb-6 bg-slate-100 p-3 rounded-lg">3. Parent / Guardian Details</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Father's Name</label>
                            <input type="text" name="father_name" value="{{ old('father_name', $admission->father_name) }}" pattern="[a-zA-Z\s\.\'\-]+" title="Only characters are allowed" oninput="this.value = this.value.replace(/[^a-zA-Z\s\.\'\-]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Aadhaar No.</label>
                            <input type="number" name="father_aadhaar" value="{{ old('father_aadhaar', $admission->father_aadhaar) }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Occupation</label>
                            <input type="text" name="father_occupation" value="{{ old('father_occupation', $admission->father_occupation) }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Mob. No.</label>
                            <input type="tel" name="father_mobile" value="{{ old('father_mobile', $admission->father_mobile) }}" pattern="[0-9]{10}" minlength="10" maxlength="10" title="Must be exactly 10 digits" oninput="this.value = this.value.replace(/[^0-9]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div class="md:col-span-2 border-t border-slate-100 my-2"></div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Mother's Name</label>
                            <input type="text" name="mother_name" value="{{ old('mother_name', $admission->mother_name) }}" pattern="[a-zA-Z\s\.\'\-]+" title="Only characters are allowed" oninput="this.value = this.value.replace(/[^a-zA-Z\s\.\'\-]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Aadhaar No.</label>
                            <input type="number" name="mother_aadhaar" value="{{ old('mother_aadhaar', $admission->mother_aadhaar) }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Occupation</label>
                            <input type="text" name="mother_occupation" value="{{ old('mother_occupation', $admission->mother_occupation) }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Mob. No.</label>
                            <input type="tel" name="mother_mobile" value="{{ old('mother_mobile', $admission->mother_mobile) }}" pattern="[0-9]{10}" minlength="10" maxlength="10" title="Must be exactly 10 digits" oninput="this.value = this.value.replace(/[^0-9]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>
                </div>

                <!-- 4. Residential Address -->
                <div class="relative z-10 p-8 border-b border-slate-100">
                    <h2 class="text-xl font-bold text-slate-800 mb-6 bg-slate-100 p-3 rounded-lg">4. Residential Address</h2>
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Current Address</label>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <input type="text" name="address_line_1" value="{{ old('address_line_1', $admission->address_line_1) }}" placeholder="Line 1" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                                <input type="text" name="address_line_2" value="{{ old('address_line_2', $admission->address_line_2) }}" placeholder="Line 2" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">State</label>
                                <select name="state" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                                    <option value="">Select State</option>
                                    @php
                                        $states = [
                                            "Andhra Pradesh", "Arunachal Pradesh", "Assam", "Bihar", "Chhattisgarh", "Goa", "Gujarat", 
                                            "Haryana", "Himachal Pradesh", "Jharkhand", "Karnataka", "Kerala", "Madhya Pradesh", 
                                            "Maharashtra", "Manipur", "Meghalaya", "Mizoram", "Nagaland", "Odisha", "Punjab", "Rajasthan", 
                                            "Sikkim", "Tamil Nadu", "Telangana", "Tripura", "Uttar Pradesh", "Uttarakhand", "West Bengal", 
                                            "Andaman and Nicobar Islands", "Chandigarh", "Dadra and Nagar Haveli and Daman and Diu", 
                                            "Delhi", "Lakshadweep", "Puducherry", "Ladakh", "Jammu and Kashmir"
                                        ];
                                    @endphp
                                    @foreach($states as $st)
                                        <option value="{{ $st }}" {{ old('state', $admission->state) == $st ? 'selected' : '' }}>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Pin Code</label>
                                <input type="text" name="pin_code" value="{{ old('pin_code', $admission->pin_code) }}" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Office Use Only -->
                <div class="relative z-10 p-8 bg-slate-50 border-t border-slate-200">
                    <h3 class="text-xl font-bold text-slate-800 mb-6">Office Use Only (Update Status)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                            <select name="status" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                                <option value="Pending" {{ old('status', $admission->status) === 'Pending' ? 'selected' : '' }}>Pending</option>
                                <option value="Approved" {{ old('status', $admission->status) === 'Approved' ? 'selected' : '' }}>Approved</option>
                                <option value="Rejected" {{ old('status', $admission->status) === 'Rejected' ? 'selected' : '' }}>Rejected</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Admission No.</label>
                            <input type="text" name="admission_no" value="{{ old('admission_no', $admission->admission_no) }}" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Admission Date</label>
                            <input type="date" name="admission_date" value="{{ old('admission_date', $admission->admission_date) }}" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Verified By</label>
                            <input type="text" name="verified_by" value="{{ old('verified_by', $admission->verified_by) }}" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="relative z-10 p-8 bg-slate-100 flex flex-col sm:flex-row justify-end gap-4 border-t">
                    <a href="{{ route('admin.admissions.index') }}" class="px-8 py-3 bg-white border border-slate-300 text-slate-700 font-bold rounded-xl shadow-sm hover:bg-slate-50 transition-all text-center flex items-center justify-center">
                        Cancel
                    </a>
                    <button type="button" onclick="printAdmission()" class="px-8 py-3 bg-emerald-600 text-white font-bold rounded-xl shadow-lg hover:bg-emerald-700 hover:-translate-y-0.5 transition-all text-center flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        Print Form
                    </button>
                    <button type="submit" class="px-8 py-3 bg-indigo-600 text-white font-bold rounded-xl shadow-lg hover:bg-indigo-700 hover:-translate-y-0.5 transition-all text-center flex items-center justify-center">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function convertDateToWords(dateString) {
    if (!dateString) return '';
    const parts = dateString.split('-');
    if (parts.length !== 3) return '';
    const year = parseInt(parts[0], 10);
    const monthIndex = parseInt(parts[1], 10) - 1;
    const day = parseInt(parts[2], 10);
    const date = new Date(year, monthIndex, day);
    if (isNaN(date.getTime()) || date.getDate() !== day) return '';

    const month = date.toLocaleString('en-US', { month: 'long' });
    
    const ordinals = ["", "First", "Second", "Third", "Fourth", "Fifth", "Sixth", "Seventh", "Eighth", "Ninth", "Tenth", 
    "Eleventh", "Twelfth", "Thirteenth", "Fourteenth", "Fifteenth", "Sixteenth", "Seventeenth", "Eighteenth", "Nineteenth", "Twentieth",
    "Twenty-first", "Twenty-second", "Twenty-third", "Twenty-fourth", "Twenty-fifth", "Twenty-sixth", "Twenty-seventh", "Twenty-eighth", "Twenty-ninth", "Thirtieth", "Thirty-first"];
    
    const dayStr = ordinals[day];
    
    const numToWords = (num) => {
        const a = ['','One ','Two ','Three ','Four ', 'Five ','Six ','Seven ','Eight ','Nine ','Ten ','Eleven ','Twelve ','Thirteen ','Fourteen ','Fifteen ','Sixteen ','Seventeen ','Eighteen ','Nineteen '];
        const b = ['', '', 'Twenty','Thirty','Forty','Fifty', 'Sixty','Seventy','Eighty','Ninety'];
        
        if (num === 0) return 'Zero';
        if (num < 20) return a[num];
        if (num < 100) return b[Math.floor(num / 10)] + (num % 10 ? ' ' + a[num % 10] : '');
        if (num < 1000) return a[Math.floor(num / 100)] + 'Hundred ' + (num % 100 ? numToWords(num % 100) : '');
        if (num < 100000) return numToWords(Math.floor(num / 1000)) + 'Thousand ' + (num % 1000 ? numToWords(num % 1000) : '');
        return num.toString();
    };
    
    const yearStr = numToWords(year).trim();
    return `${dayStr} of ${month} ${yearStr}`;
}

function printAdmission() {
    let iframe = document.getElementById('print_frame');
    if (!iframe) {
        iframe = document.createElement('iframe');
        iframe.id = 'print_frame';
        iframe.style.position = 'absolute';
        iframe.style.width = '0px';
        iframe.style.height = '0px';
        iframe.style.border = 'none';
        document.body.appendChild(iframe);
    }
    iframe.onload = function() {
        setTimeout(function() {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }, 200);
    };
    iframe.src = "{{ route('admin.admissions.print', $admission) }}";
}
</script>

<style>
    @media print {
        select.placeholder-selected {
            color: transparent !important;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Hide dropdown default placeholder value during print
    const selects = document.querySelectorAll('select');
    const updateSelectPlaceholder = (sel) => {
        if (sel.value === "") {
            sel.classList.add('placeholder-selected');
        } else {
            sel.classList.remove('placeholder-selected');
        }
    };
    selects.forEach(sel => {
        updateSelectPlaceholder(sel);
        sel.addEventListener('change', () => updateSelectPlaceholder(sel));
    });

    // Live preview for selected student photo
    const photoInput = document.getElementById('student_photo_input');
    if (photoInput) {
        photoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const preview = document.getElementById('photo_preview');
                    const placeholder = document.getElementById('photo_placeholder_text');
                    if (preview) {
                        preview.src = event.target.result;
                        preview.classList.remove('hidden');
                    }
                    if (placeholder) {
                        placeholder.classList.add('hidden');
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }
});
</script>
@endsection