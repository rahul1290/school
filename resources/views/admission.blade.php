@extends('layouts.app')

@section('title', 'Admission Form - Gyanoday Vidya Niketan')

@section('content')
<div class="bg-slate-50 min-h-screen pb-24 print:pb-0 print:bg-transparent"> 
    
    <!-- Standard Header section -->
    <div class="bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-950 py-16 px-4 md:px-8 text-center relative overflow-hidden print:hidden">
        <!-- Logo Watermark Background Overlay -->
        <div class="absolute inset-0 z-0 opacity-[0.06] pointer-events-none" 
             style="background-image: url('{{ asset("images/logo.png") }}'); background-repeat: repeat; background-size: 70px 70px;">
        </div>

        <!-- Decorative elements -->
        <div class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 rounded-full bg-white opacity-5 blur-3xl"></div>
        <div class="absolute bottom-0 left-0 -ml-16 -mb-16 w-48 h-48 rounded-full bg-white opacity-5 blur-2xl"></div>
        
        <h1 class="text-4xl md:text-5xl font-extrabold text-white font-['Outfit'] relative z-10">Admission Form</h1>
        <p class="text-xl text-blue-200 mt-3 font-medium relative z-10">Academic Session 2026-27</p>
        <div class="w-24 h-1 bg-amber-500 mx-auto mt-6 rounded-full relative z-10"></div>
    </div>

    <!-- Print-only minimal header -->
    <div class="hidden print:block mb-6 relative w-full">
        <div class="absolute left-0 top-1/2 -translate-y-1/2 flex items-center print:ml-[70px]">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-24 w-auto object-contain">
        </div>
        <div class="text-center w-full px-24">
            <h1 class="text-2xl font-extrabold text-slate-900 font-['Outfit'] uppercase tracking-wider">Gyanoday Vidya Niketan</h1>
            <p class="text-base text-slate-700 font-bold tracking-wide mt-0.5">Deorbija</p></br>
            <h2 class="text-lg font-bold text-slate-800 font-['Outfit'] mt-1.5">Admission Form</h2>
            <p class="text-xs text-slate-600 font-semibold">Academic Session 2026-27</p>
        </div>
    </div>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 mt-10 print:mt-0 print:px-0">

        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative print:hidden" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
            <script>
                // Automatically open the print dialog after a successful submission
                document.addEventListener('DOMContentLoaded', function() {
                    setTimeout(function() {
                        window.print();
                    }, 500); // Slight delay ensures the page is fully rendered
                });
            </script>
        @endif
        @if($errors->any())
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative print:hidden" role="alert">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admissions.store') }}" method="POST" enctype="multipart/form-data" class="relative bg-white shadow-xl rounded-2xl overflow-hidden print:shadow-none print:bg-transparent print:border-none print:rounded-none">
            @csrf
            
            <!-- Background Logo -->
            <div class="absolute inset-0 z-0 flex items-center justify-center pointer-events-none overflow-hidden opacity-[0.03] print-watermark-container">
                <img src="{{ asset('images/logo.png') }}" alt="Background Logo" class="w-[80%] max-w-2xl h-auto object-contain grayscale">
            </div>

            <!-- 1. Student Information -->
            <div class="relative z-10 p-8 border-b border-slate-100 print:p-4 print:border-b-2 print:border-slate-800">
                <h2 class="text-xl font-bold text-slate-800 mb-6 bg-slate-100 p-3 rounded-lg print:bg-transparent print:p-0 print:border-b print:border-slate-800 print:text-lg">1. Student Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 print:grid-cols-2 print:gap-4">
                    <div class="md:col-span-2 print:col-span-2 flex gap-4">
                        <div class="w-1/2">
                            <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Name</label>
                            <input type="text" name="name" value="{{ old('name') }}" pattern="[a-zA-Z\s\.\'\-]+" title="Only characters are allowed" oninput="this.value = this.value.replace(/[^a-zA-Z\s\.\'\-]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                        </div>
                        <div class="w-1/2">
                            <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Class</label>
                            <select name="class" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:appearance-none print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none bg-white">
                                <option value="">Select Class</option>
                                <option value="Nursery">Nursery</option>
                                <option value="LKG">LKG</option>
                                <option value="UKG">UKG</option>
                                <option value="1">1st</option>
                                <option value="2">2nd</option>
                                <option value="3">3rd</option>
                                <option value="4">4th</option>
                                <option value="5">5th</option>
                                <option value="6">6th</option>
                                <option value="7">7th</option>
                                <option value="8">8th</option>
                                <option value="9">9th</option>
                                <option value="10">10th</option>
                                <option value="11">11th</option>
                                <option value="12">12th</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Print-only fields for DOB and Blood Group to preserve original print page design -->
                    <div class="hidden print:block">
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Date of Birth</label>
                        <input type="text" id="print_dob" value="{{ old('dob') }}" disabled class="w-full print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                        <p id="print_dob_words_text" class="text-xs text-slate-600 mt-1.5 font-medium print:text-xs">{{ old('dob_words') }}</p>
                    </div>
                    <div class="hidden print:block">
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Blood Group</label>
                        <input type="text" id="print_blood_group" value="{{ old('blood_group') }}" disabled class="w-full print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>

                    <!-- Screen-only Row for DOB and Blood Group -->
                    <div class="print:hidden">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Date of Birth</label>
                        <input type="date" name="dob" value="{{ old('dob') }}" required id="dob_input" onchange="const words = convertDateToWords(this.value); document.getElementById('dob_words').value = words; document.getElementById('dob_words_text').innerText = words;" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        <input type="hidden" name="dob_words" value="{{ old('dob_words') }}" id="dob_words" required>
                        <p id="dob_words_text" class="text-sm text-slate-600 mt-1.5 font-medium">{{ old('dob_words') }}</p>
                    </div>
                    <div class="print:hidden">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Blood Group</label>
                        <select name="blood_group" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                            <option value="">Select Blood Group</option>
                            <option value="A+">A+</option>
                            <option value="A-">A-</option>
                            <option value="B+">B+</option>
                            <option value="B-">B-</option>
                            <option value="AB+">AB+</option>
                            <option value="AB-">AB-</option>
                            <option value="O+">O+</option>
                            <option value="O-">O-</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Category</label>
                        <select name="category" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:appearance-none print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none bg-white">
                            <option value="">Select Category</option>
                            <option value="General">General</option>
                            <option value="OBC">OBC</option>
                            <option value="SC">SC</option>
                            <option value="ST">ST</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Caste</label>
                        <input type="text" name="caste" value="{{ old('caste') }}" placeholder="Enter Caste" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Gender</label>
                        <select name="gender" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:appearance-none print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none bg-white">
                            <option value=""></option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Nationality</label>
                        <select name="nationality" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:appearance-none print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none bg-white">
                            <option value="Indian">Indian</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <!-- Print-only fields for Aadhaar and APAAR ID to preserve original print page design -->
                    <div class="hidden print:block">
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Aadhaar No.</label>
                        <input type="text" value="{{ old('aadhaar_no') }}" disabled class="w-full print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                    <div class="hidden print:block">
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">APAAR ID</label>
                        <input type="text" value="{{ old('apaar_id') }}" disabled class="w-full print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>

                    <!-- Screen-only Row for Aadhaar, APAAR, and PEN -->
                    <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-6 print:hidden">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Aadhaar No.</label>
                            <input type="number" name="aadhaar_no" value="{{ old('aadhaar_no') }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">APAAR ID</label>
                            <input type="text" name="apaar_id" value="{{ old('apaar_id') }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">PEN No.</label>
                            <input type="text" name="pen_no" value="{{ old('pen_no') }}" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <!-- Screen-only Row for Bank Account, IFSC, and Student Photo -->
                    <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-6 print:hidden">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Bank Account No.</label>
                            <input type="text" name="bank_account_no" value="{{ old('bank_account_no') }}" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">IFSC Code</label>
                            <input type="text" name="ifsc_code" value="{{ old('ifsc_code') }}" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 text-uppercase" placeholder="e.g. SBIN0001234">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Student Photo (Passport Size)</label>
                            <input type="file" name="student_photo" id="student_photo_input" accept="image/*" class="w-full px-4 py-1.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white">
                            <p class="text-xs text-slate-500 mt-1">Allowed: JPG, JPEG, PNG. Max: 2MB.</p>
                        </div>
                    </div>

                    <!-- Print-only fields (to preserve original print page design) -->
                    <div class="hidden print:block">
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">PEN No.</label>
                        <input type="text" value="{{ old('pen_no') }}" disabled class="w-full print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                    <div class="hidden print:block">
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Account no. & Ifsc</label>
                        <input type="text" value="{{ old('bank_account_no') ? old('bank_account_no') . ' / ' . old('ifsc_code') : '' }}" disabled class="w-full print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                </div>
            </div>

            <!-- 2. Previous School Details -->
            <div class="relative z-10 p-8 border-b border-slate-100 print:p-4 print:border-b-2 print:border-slate-800">
                <h2 class="text-xl font-bold text-slate-800 mb-6 bg-slate-100 p-3 rounded-lg print:bg-transparent print:p-0 print:border-b print:border-slate-800 print:text-lg">2. Previous School Academic Details</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 print:grid-cols-2 print:gap-4">
                    <div class="md:col-span-2 print:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Previous School Detail Name</label>
                        <input type="text" name="prev_school_name" value="{{ old('prev_school_name') }}" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Class</label>
                        <select name="prev_class" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:appearance-none print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none bg-white">
                            <option value="">Select Class</option>
                            <option value="Nursery">Nursery</option>
                            <option value="LKG">LKG</option>
                            <option value="UKG">UKG</option>
                            <option value="1">1st</option>
                            <option value="2">2nd</option>
                            <option value="3">3rd</option>
                            <option value="4">4th</option>
                            <option value="5">5th</option>
                            <option value="6">6th</option>
                            <option value="7">7th</option>
                            <option value="8">8th</option>
                            <option value="9">9th</option>
                            <option value="10">10th</option>
                            <option value="11">11th</option>
                            <option value="12">12th</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Year of Passing</label>
                        <select name="prev_passing_year" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:appearance-none print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none bg-white">
                            <option value="">Select Year</option>
                            @for($i = date('Y'); $i >= 2010; $i--)
                                <option value="{{ $i }}">{{ $i }}</option>
                            @endfor
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Medium of Instruction</label>
                        <select name="prev_medium" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:appearance-none print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none bg-white">
                            <option value="">Select Medium</option>
                            <option value="English">English</option>
                            <option value="Hindi">Hindi</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">School Board</label>
                        <select name="prev_board" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:appearance-none print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none bg-white">
                            <option value="">Select Board</option>
                            <option value="CBSE">CBSE</option>
                            <option value="State Board">State Board</option>
                            <option value="NIOS">NIOS</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 3. Parent / Guardian Details -->
            <div class="relative z-10 p-8 border-b border-slate-100 print:p-4 print:border-b-2 print:border-slate-800">
                <h2 class="text-xl font-bold text-slate-800 mb-6 bg-slate-100 p-3 rounded-lg print:bg-transparent print:p-0 print:border-b print:border-slate-800 print:text-lg">3. Parent / Guardian Details</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 print:grid-cols-2 print:gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Father's Name</label>
                        <input type="text" name="father_name" value="{{ old('father_name') }}" pattern="[a-zA-Z\s\.\'\-]+" title="Only characters are allowed" oninput="this.value = this.value.replace(/[^a-zA-Z\s\.\'\-]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Aadhaar No.</label>
                        <input type="number" name="father_aadhaar" value="{{ old('father_aadhaar') }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Occupation</label>
                        <input type="text" name="father_occupation" value="{{ old('father_occupation') }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Mob. No.</label>
                        <input type="tel" name="father_mobile" value="{{ old('father_mobile') }}" pattern="[0-9]{10}" minlength="10" maxlength="10" title="Must be exactly 10 digits" oninput="this.value = this.value.replace(/[^0-9]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>

                    <!-- Spacer / Divider -->
                    <div class="md:col-span-2 print:col-span-2 border-t border-slate-100 my-2 print:my-0"></div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Mother's Name</label>
                        <input type="text" name="mother_name" value="{{ old('mother_name') }}" pattern="[a-zA-Z\s\.\'\-]+" title="Only characters are allowed" oninput="this.value = this.value.replace(/[^a-zA-Z\s\.\'\-]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Aadhaar No.</label>
                        <input type="number" name="mother_aadhaar" value="{{ old('mother_aadhaar') }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Occupation</label>
                        <input type="text" name="mother_occupation" value="{{ old('mother_occupation') }}" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Mob. No.</label>
                        <input type="tel" name="mother_mobile" value="{{ old('mother_mobile') }}" pattern="[0-9]{10}" minlength="10" maxlength="10" title="Must be exactly 10 digits" oninput="this.value = this.value.replace(/[^0-9]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                    </div>
                </div>
            </div>

            <!-- 4. Residential Address -->
            <div class="relative z-10 p-8 border-b border-slate-100 print:p-4 print:mt-[30px] print:border-b-2 print:border-slate-800 page-break-section">
                <h2 class="text-xl font-bold text-slate-800 mb-6 bg-slate-100 p-3 rounded-lg print:bg-transparent print:p-0 print:border-b print:border-slate-800 print:text-lg">4. Residential Address</h2>
                <div class="space-y-6 print:space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Current Address</label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="text" name="address_line_1" value="{{ old('address_line_1') }}" placeholder="Line 1" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                            <input type="text" name="address_line_2" value="{{ old('address_line_2') }}" placeholder="Line 2" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 print:grid-cols-2 print:gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">State</label>
                            <select name="state" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:appearance-none print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none bg-white">
                                <option value="">Select State</option>
                                <option value="Andhra Pradesh">Andhra Pradesh</option>
                                <option value="Arunachal Pradesh">Arunachal Pradesh</option>
                                <option value="Assam">Assam</option>
                                <option value="Bihar">Bihar</option>
                                <option value="Chhattisgarh">Chhattisgarh</option>
                                <option value="Goa">Goa</option>
                                <option value="Gujarat">Gujarat</option>
                                <option value="Haryana">Haryana</option>
                                <option value="Himachal Pradesh">Himachal Pradesh</option>
                                <option value="Jharkhand">Jharkhand</option>
                                <option value="Karnataka">Karnataka</option>
                                <option value="Kerala">Kerala</option>
                                <option value="Madhya Pradesh">Madhya Pradesh</option>
                                <option value="Maharashtra">Maharashtra</option>
                                <option value="Manipur">Manipur</option>
                                <option value="Meghalaya">Meghalaya</option>
                                <option value="Mizoram">Mizoram</option>
                                <option value="Nagaland">Nagaland</option>
                                <option value="Odisha">Odisha</option>
                                <option value="Punjab">Punjab</option>
                                <option value="Rajasthan">Rajasthan</option>
                                <option value="Sikkim">Sikkim</option>
                                <option value="Tamil Nadu">Tamil Nadu</option>
                                <option value="Telangana">Telangana</option>
                                <option value="Tripura">Tripura</option>
                                <option value="Uttar Pradesh">Uttar Pradesh</option>
                                <option value="Uttarakhand">Uttarakhand</option>
                                <option value="West Bengal">West Bengal</option>
                                <option value="Andaman and Nicobar Islands">Andaman and Nicobar Islands</option>
                                <option value="Chandigarh">Chandigarh</option>
                                <option value="Dadra and Nagar Haveli and Daman and Diu">Dadra and Nagar Haveli and Daman and Diu</option>
                                <option value="Delhi">Delhi</option>
                                <option value="Lakshadweep">Lakshadweep</option>
                                <option value="Puducherry">Puducherry</option>
                                <option value="Ladakh">Ladakh</option>
                                <option value="Jammu and Kashmir">Jammu and Kashmir</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1 print:text-xs">Pin Code</label>
                            <input type="text" name="pin_code" value="{{ old('pin_code') }}" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '');" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 print:border-0 print:border-b print:border-slate-400 print:px-0 print:rounded-none">
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Declaration -->
            <div class="relative z-10 p-8 print:p-4 print:border-b-2 print:border-slate-800">
                <h2 class="text-xl font-bold text-slate-800 mb-6 bg-slate-100 p-3 rounded-lg print:bg-transparent print:p-0 print:border-b print:border-slate-800 print:text-lg">5. Declaration By Parent / Guardian</h2>
                
                <div class="mb-10 print:mb-6">
                    <label class="flex items-start gap-3">
                        <input type="checkbox" required class="mt-1 h-5 w-5 text-indigo-600 focus:ring-indigo-500 border-slate-300 rounded print:border-slate-600 print:appearance-auto">
                        <span class="text-slate-700 leading-relaxed text-sm md:text-base print:text-sm">
                            I hereby declare that all the information provided above is true and correct to the best of my knowledge and belief. If any information is found to be false, the school authorities reserve the right to cancel the admission.
                        </span>
                    </label>
                </div>

                <div class="flex justify-between items-end mt-24 pt-16 print:mt-6 print:pt-2">
                    <div class="flex items-end gap-2">
                        <span class="font-medium text-slate-700 print:text-sm whitespace-nowrap">Date:</span>
                        <div class="w-44 border-b-2 border-slate-800 h-5"></div>
                    </div>
                    <div class="flex items-end gap-2">
                        <span class="font-medium text-slate-700 print:text-sm whitespace-nowrap">Parent / Guardian Signature:</span>
                        <div class="w-64 border-b-2 border-slate-800 h-5"></div>
                    </div>
                </div>
            </div>

            <!-- Checklist -->
            <div class="relative z-10 p-8 border-b border-slate-100 print:p-4 print:border-b-2 print:border-slate-800 print:mt-[30px]">
                <h2 class="text-xl font-bold text-slate-800 mb-6 bg-slate-100 p-3 rounded-lg print:bg-transparent print:p-0 print:border-b print:border-slate-800 print:text-lg">Enclosures / Checklist of Required Documents</h2>
                <div class="space-y-3 print:space-y-0 print:grid print:grid-cols-2 print:gap-x-6 print:gap-y-1">
                    @php
                        $documents = [
                            '1. Photocopy of Birth Certificate',
                            '2. Photocopy of Adhar Card',
                            '3. Photocopy of Cast Certificate',
                            '4. Photocopy of Residence certificate',
                            '5. Passport size photographs of students (2 copies)',
                            '6. Previous School Report card/Marksheet',
                            '7. Original Transfer Certificate',
                            '8. Migration Certificate (if applicable)',
                            '9. Photocopy of Parents Adhar Card',
                            '10. Photocopy of Parent Ration Card'
                        ];
                    @endphp
                    @foreach($documents as $doc)
                    <label class="flex items-start gap-3">
                        <input type="checkbox" class="mt-1 h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-slate-300 rounded print:border-slate-600 print:appearance-auto print:checked:bg-white print:checked:border-black">
                        <span class="text-slate-700 print:text-sm">{{ $doc }}</span>
                    </label>
                    @endforeach
                </div>
            </div>

            <!-- Office Use Only -->
            <div class="relative z-10 p-8 bg-slate-50 border-t-4 border-dashed border-slate-300 print:p-4 print:bg-transparent print:border-slate-800 print:border-t-2 print:border-dashed">
                <div class="text-center mb-8 print:mb-4">
                    <h2 class="text-xl font-bold text-slate-800 uppercase tracking-wider inline-block border-2 border-slate-800 px-6 py-2 print:text-lg">For School Office Use Only</h2>
                </div>
                
                <div class="space-y-8 print:space-y-6">
                <div class="flex flex-col md:flex-row print:flex-row gap-8 items-start justify-between">
                    <div class="flex-grow space-y-8 print:space-y-6 w-full">
                        <div class="flex flex-wrap items-center gap-6">
                            <span class="font-bold text-slate-800 print:text-sm">Admission status:</span>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" disabled class="h-5 w-5 text-indigo-600 border-slate-400 print:border-slate-800 print:appearance-auto cursor-not-allowed">
                                <span class="text-slate-700 font-medium print:text-sm">Approved</span>
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" disabled class="h-5 w-5 text-red-600 border-slate-400 print:border-slate-800 print:appearance-auto cursor-not-allowed">
                                <span class="text-slate-700 font-medium print:text-sm">Rejected</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 print:grid-cols-2 print:gap-6">
                            <div>
                                <label class="block font-bold text-slate-800 mb-1 print:text-sm">Admission No.</label>
                                <div class="h-8 border-b-2 border-slate-400 w-full print:border-slate-800 print:h-6"></div>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-800 mb-1 print:text-sm">Date</label>
                                <div class="h-8 border-b-2 border-slate-400 w-full print:border-slate-800 print:h-6"></div>
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-800 mb-1 print:text-sm">Verified By</label>
                            <div class="h-8 border-b-2 border-slate-400 w-full md:w-1/2 print:border-slate-800 print:h-6"></div>
                        </div>
                    </div>

                    <div id="photo_preview_box" class="flex-shrink-0 w-[3.5cm] h-[4.5cm] border-2 border-dashed border-slate-400 flex flex-col items-center justify-center text-center p-2 text-xs text-slate-500 font-bold uppercase tracking-wider bg-white rounded-lg print:border-slate-800 print:bg-transparent mt-4 md:-mt-8 print:-mt-8 self-start overflow-hidden">
                        @if(session('student_photo'))
                            <img id="photo_preview" src="{{ asset(session('student_photo')) }}" alt="Student Photo" class="w-full h-full object-contain">
                            <span id="photo_placeholder_text" class="hidden">Student's<br>Photo</span>
                        @else
                            <img id="photo_preview" src="" alt="Student Photo" class="hidden w-full h-full object-contain">
                            <span id="photo_placeholder_text">Student's<br>Photo</span>
                        @endif
                    </div>
                </div>

                    <div class="flex justify-end mt-20 pt-20 print:mt-10 print:pt-10">
                        <div class="flex items-end gap-2">
                            <span class="font-bold text-slate-800 print:text-sm whitespace-nowrap">Admission In-charge Signature:</span>
                            <div class="w-64 border-b-2 border-slate-800 h-5"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="relative z-10 p-8 bg-slate-100 flex flex-col sm:flex-row justify-center gap-4 print:hidden">
                @if(session('success'))
                    <button type="button" onclick="window.print()" class="px-8 py-3 bg-gradient-to-r from-orange-500 to-amber-500 text-white font-bold rounded-xl shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition-all w-full sm:w-auto flex items-center justify-center gap-2 text-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        Print Form
                    </button>
                    <a href="{{ url()->current() }}" class="px-8 py-3 bg-white border-2 border-slate-300 text-slate-700 font-bold rounded-xl shadow-sm hover:bg-slate-50 transition-all w-full sm:w-auto text-center text-lg flex items-center justify-center">
                        New Application
                    </a>
                @else
                    <button type="submit" class="px-8 py-3 bg-gradient-to-r from-orange-500 to-amber-500 text-white font-bold rounded-xl shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition-all w-full sm:w-auto text-lg">
                        Submit Application
                    </button>
                    <button type="button" onclick="window.location.href=window.location.pathname" class="px-8 py-3 bg-white border-2 border-slate-300 text-slate-700 font-bold rounded-xl shadow-sm hover:bg-slate-50 transition-all w-full sm:w-auto text-lg">
                        Cancel
                    </button>
                @endif
            </div>
        </form>

    </div>
</div>

<style>
    /* Print Styles */
    @media print {
        @page {
            size: auto;
            margin: 0;
        }
        select.placeholder-selected {
            color: transparent !important;
        }
        body {
            background-color: white !important;
            color: black !important;
            font-size: 10pt !important;
            margin: 15mm 8mm 8mm 8mm !important;
        }
        /* Hide app header and footers */
        header, footer, .bottom-0, .print\:hidden {
            display: none !important;
        }
        
        /* Form Container Magic */
        form {
            border: none !important;
            border-radius: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            background: transparent !important;
        }

        /* Print Watermark - Fixed to center of every page */
        .print-watermark-container {
            position: fixed !important;
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) !important;
            z-index: 0 !important;
            width: 100% !important;
            height: 100% !important;
            opacity: 1 !important;
        }
        .print-watermark-container img {
            width: 60% !important;
            max-width: 500px !important;
            opacity: 0.15 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* Section Styling */
        form > div.relative.z-10 {
            border: 2px solid #0f172a !important;
            margin-bottom: 0.75rem !important;
            padding: 0.4rem 1rem !important;
            page-break-inside: avoid;
        }
        .page-break-section {
            page-break-before: always;
        }

        /* Section Headers */
        form > div.relative.z-10 > h2:first-child {
            background-color: #e2e8f0 !important;
            color: #0f172a !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            padding: 0.2rem 1rem !important;
            margin: -0.4rem -1rem 0.4rem -1rem !important;
            border-bottom: 2px solid #0f172a !important;
            border-radius: 0 !important;
            font-size: 10pt !important;
            font-weight: bold !important;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Tighter Grid & Spacing */
        .grid {
            gap: 0.5rem !important;
        }
        .space-y-6 > :not([hidden]) ~ :not([hidden]),
        .space-y-8 > :not([hidden]) ~ :not([hidden]),
        .space-y-3 > :not([hidden]) ~ :not([hidden]),
        .space-y-4 > :not([hidden]) ~ :not([hidden]) {
            margin-top: 0.4rem !important;
        }
        .mb-10, .mb-8, .mb-6 {
            margin-bottom: 0.4rem !important;
        }
        .mt-12 {
            margin-top: 0.8rem !important;
        }
        .pt-8 {
            padding-top: 0.4rem !important;
        }

        /* Reset form inputs to look like a physical form */
        input[type="text"], input[type="number"], input[type="tel"], input[type="date"], select {
            color: black !important;
            border-radius: 0 !important;
            border: none !important;
            border-bottom: 1px dashed #64748b !important;
            padding: 1px 0 !important;
            background: transparent !important;
            height: auto !important;
            line-height: 1.1 !important;
            box-shadow: none !important;
            -webkit-appearance: none !important;
            appearance: none !important;
            font-size: 10pt !important;
            font-weight: 500 !important;
        }
        
        /* Labels */
        label {
            font-size: 8pt !important;
            text-transform: uppercase !important;
            letter-spacing: 0.02em !important;
            color: #475569 !important;
            margin-bottom: 0px !important;
        }

        /* Ensure checkboxes show when printed */
        input[type="checkbox"], input[type="radio"] {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            background-color: white !important;
            border-color: #0f172a !important;
            border: 2px solid #0f172a !important;
            width: 1rem !important;
            height: 1rem !important;
            margin-top: 0 !important;
        }
    }
</style>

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

document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    
    // Add red border when field is invalid on submit attempt
    form.addEventListener('invalid', function(e) {
        e.target.classList.add('border-red-500', 'focus:ring-red-500');
        e.target.classList.remove('border-slate-300', 'focus:ring-indigo-500');
    }, true);

    // Remove red border when user inputs valid data
    form.addEventListener('input', function(e) {
        if (e.target.validity.valid) {
            e.target.classList.remove('border-red-500', 'focus:ring-red-500');
            e.target.classList.add('border-slate-300', 'focus:ring-indigo-500');
        }
    });

    // Automatically set the selected value for dropdowns based on old input
    const oldValues = {
        'class': "{{ old('class') }}",
        'blood_group': "{{ old('blood_group') }}",
        'category': "{{ old('category') }}",
        'gender': "{{ old('gender') }}",
        'nationality': "{{ old('nationality') }}",
        'state': "{{ old('state') }}",
        'prev_class': "{{ old('prev_class') }}",
        'prev_passing_year': "{{ old('prev_passing_year') }}",
        'prev_medium': "{{ old('prev_medium') }}",
        'prev_board': "{{ old('prev_board') }}"
    };
    
    for (const [name, value] of Object.entries(oldValues)) {
        if (value) {
            const select = document.querySelector(`select[name="${name}"]`);
            if (select) {
                select.value = value;
            }
        }
    }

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
                    if (preview && placeholder) {
                        preview.src = event.target.result;
                        preview.classList.remove('hidden');
                        placeholder.classList.add('hidden');
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Sync screen inputs to print-only inputs for DOB and Blood Group
    const bloodSelect = document.querySelector('select[name="blood_group"]');
    const printBloodInput = document.getElementById('print_blood_group');
    if (bloodSelect && printBloodInput) {
        printBloodInput.value = bloodSelect.value;
        bloodSelect.addEventListener('change', function() {
            printBloodInput.value = this.value;
        });
    }

    const dobSelect = document.getElementById('dob_input');
    const printDobInput = document.getElementById('print_dob');
    if (dobSelect && printDobInput) {
        printDobInput.value = dobSelect.value;
        dobSelect.addEventListener('change', function() {
            printDobInput.value = this.value;
            setTimeout(() => {
                const text = document.getElementById('dob_words_text');
                const printText = document.getElementById('print_dob_words_text');
                if (text && printText) {
                    printText.innerText = text.innerText;
                }
            }, 50);
        });
    }
});
</script>

@endsection
