<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>OAP - Applicant Registration</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 25px;
            color: #333;
        }

        .registration-container {
            max-width: 1000px;
            margin: auto;
        }

        .section {
            border: 1px solid #ddd;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .section h3 {
            margin-top: 0;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            height: 38px;
            padding: 7px;
            border: 1px solid #999;
            border-radius: 3px;
            box-sizing: border-box;
            background: #fff;
        }

        .required {
            color: red;
        }

        .error {
            color: red;
            font-size: 13px;
            margin-top: 4px;
        }

        #captcha-image {
            display: block;
            margin: 8px 0;
        }

        button {
            padding: 10px 18px;
            cursor: pointer;
            border: none;
            border-radius: 4px;
        }

        .refresh-button {
            background: #007bff;
            color: white;
        }

        .submit-button {
            background: #198754;
            color: white;
            font-size: 15px;
        }

        .form-actions {
            margin-bottom: 30px;
        }

        @media(max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <div class="registration-container">

        <h2>Online Application Portal</h2>
        <h3>Applicant Registration</h3>

        <p>
            Fields marked with <span class="required">*</span> are mandatory.
        </p>

        @if(session('success'))
        <p style="color:green">{{ session('success') }}</p>
        @endif

        @if($errors->any())
        <div style="color:red; margin-bottom:15px;">
            <strong>Please correct the following errors:</strong>
            <ul>
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}">
            @csrf

            {{-- Applicant Details --}}
            <div class="section">

                <h3>1. Applicant Details</h3>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Salutation <span class="required">*</span></label>
                        <select name="u_name_title" required>
                            <option value="">Select</option>
                            @foreach(['Mr.', 'Ms.', 'Mrs.', 'Dr.'] as $title)
                            <option value="{{ $title }}"
                                @selected(old('u_name_title')===$title)>
                                {{ $title }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>First Name <span class="required">*</span></label>
                        <input type="text" name="f_name"
                            maxlength="30" value="{{ old('f_name') }}" required>
                    </div>

                    <div class="form-group">
                        <label>Middle Name</label>
                        <input type="text" name="m_name"
                            maxlength="30" value="{{ old('m_name') }}">
                    </div>

                    <div class="form-group">
                        <label>Last Name <span class="required">*</span></label>
                        <input type="text" name="l_name"
                            maxlength="30" value="{{ old('l_name') }}" required>
                    </div>

                    <div class="form-group">
                        <label>Username <span class="required">*</span></label>
                        <input type="text" name="username"
                            minlength="5" maxlength="15"
                            pattern="[a-zA-Z0-9._]+"
                            autocomplete="username"
                            value="{{ old('username') }}" required>
                    </div>

                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email"
                            maxlength="50"
                            autocomplete="email"
                            value="{{ old('email') }}" required>
                    </div>

                    <div class="form-group">
                        <label>Mobile Number <span class="required">*</span></label>
                        <input type="tel" name="mobile_number"
                            maxlength="10" minlength="10"
                            pattern="[0-9]{10}"
                            value="{{ old('mobile_number') }}" required>
                    </div>

                </div>
            </div>

            {{-- Organization Details --}}
            <div class="section">

                <h3>2. Organization Details</h3>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Organization <span class="required">*</span></label>

                        <select name="organization_id" id="organization_id" required>
                            <option value="">Select Organization</option>

                            @foreach($organizations as $organization)
                            <option value="{{ $organization->id }}"
                                data-name="{{ $organization->organization_name }}"
                                @selected((string)old('organization_id')===(string)$organization->id)>
                                {{ $organization->organization_name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group" id="other-organization-group"
                        style="display:none;">

                        <label>Other Organization Name
                            <span class="required">*</span>
                        </label>

                        <input type="text" name="other_orgn_name"
                            id="other_orgn_name"
                            maxlength="60"
                            value="{{ old('other_orgn_name') }}">
                    </div>

                </div>
            </div>

            {{-- Family Details --}}
            <div class="section">

                <h3>3. Family Details</h3>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Father's First Name <span class="required">*</span></label>
                        <input type="text" name="uf_f_name"
                            value="{{ old('uf_f_name') }}" required>
                    </div>

                    <div class="form-group">
                        <label>Father's Middle Name</label>
                        <input type="text" name="uf_m_name"
                            value="{{ old('uf_m_name') }}">
                    </div>

                    <div class="form-group">
                        <label>Father's Last Name <span class="required">*</span></label>
                        <input type="text" name="uf_l_name"
                            value="{{ old('uf_l_name') }}" required>
                    </div>

                    <div class="form-group">
                        <label>Mother's First Name <span class="required">*</span></label>
                        <input type="text" name="um_f_name"
                            value="{{ old('um_f_name') }}" required>
                    </div>

                    <div class="form-group">
                        <label>Mother's Middle Name</label>
                        <input type="text" name="um_m_name"
                            value="{{ old('um_m_name') }}">
                    </div>

                    <div class="form-group">
                        <label>Mother's Last Name <span class="required">*</span></label>
                        <input type="text" name="um_l_name"
                            value="{{ old('um_l_name') }}" required>
                    </div>

                </div>
            </div>

            {{-- Personal Details --}}
            <div class="section">

                <h3>4. Personal Details</h3>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Gender <span class="required">*</span></label>
                        <select name="gender" required>
                            <option value="">Select Gender</option>
                            @foreach(['Male', 'Female'] as $gender)
                            <option value="{{ $gender }}"
                                @selected(old('gender')===$gender)>
                                {{ $gender }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Community <span class="required">*</span></label>
                        <select name="community" required>
                            <option value="">Select Community</option>
                            @foreach(['General', 'SC', 'ST', 'OBC', 'PWD', 'Others'] as $community)
                            <option value="{{ $community }}"
                                @selected(old('community')===$community)>
                                {{ $community }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Date of Birth (DD-MM-YYYY)
                            <span class="required">*</span>
                        </label>
                        <input type="text" name="d_o_b"
                            placeholder="DD-MM-YYYY"
                            pattern="[0-9]{2}-[0-9]{2}-[0-9]{4}"
                            value="{{ old('d_o_b') }}" required>
                    </div>

                    <div class="form-group">
                        <label>State of Birth <span class="required">*</span></label>
                        <select name="s_o_b" required>
                            <option value="">Select State</option>

                            @foreach($states as $state)
                            <option value="{{ $state->id }}"
                                @selected((string)old('s_o_b')===(string)$state->id)>
                                {{ $state->state_name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Place of Birth <span class="required">*</span></label>
                        <input type="text" name="p_o_b"
                            minlength="2" maxlength="30"
                            value="{{ old('p_o_b') }}" required>
                    </div>

                    <div class="form-group">
                        <label>Nationality <span class="required">*</span></label>
                        <select name="nationality_id" required>
                            <option value="">Select Nationality</option>

                            @foreach($nationalities as $nationality)
                            <option value="{{ $nationality->id }}"
                                @selected((string)old('nationality_id')===(string)$nationality->id)>
                                {{ $nationality->nationality_name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                </div>
            </div>

            {{-- CAPTCHA --}}
            <div class="section">

                <h3>5. Security Verification</h3>

                <div class="form-group">

                    <label>Enter CAPTCHA <span class="required">*</span></label>

                    <img id="captcha-image"
                        src="{{ route('registration.captcha') }}"
                        alt="Registration CAPTCHA"
                        width="180" height="55">

                    <button type="button" id="refresh-captcha"
                        class="refresh-button">
                        Refresh CAPTCHA
                    </button>

                    <input type="text" name="captcha" id="captcha"
                        maxlength="6" autocomplete="off" required
                        style="max-width:280px; margin-top:10px;">

                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="submit-button">
                    Submit Registration
                </button>

                <a href="{{ route('login') }}" style="margin-left:15px;">
                    Back to Login
                </a>
            </div>

        </form>

    </div>

    <script>
        const organizationSelect = document.getElementById('organization_id');
        const otherOrganizationGroup = document.getElementById('other-organization-group');
        const otherOrganizationInput = document.getElementById('other_orgn_name');

        function toggleOtherOrganization() {
            const selectedOption =
                organizationSelect.options[organizationSelect.selectedIndex];

            const isOthers =
                selectedOption && selectedOption.dataset.name === 'Others';

            otherOrganizationGroup.style.display = isOthers ? 'block' : 'none';
            otherOrganizationInput.required = isOthers;

            if (!isOthers) {
                otherOrganizationInput.value = '';
            }
        }

        organizationSelect.addEventListener('change', toggleOtherOrganization);
        toggleOtherOrganization();

        document.getElementById('refresh-captcha').addEventListener('click', function() {
            document.getElementById('captcha-image').src =
                "{{ route('registration.captcha') }}?t=" + Date.now();

            document.getElementById('captcha').value = '';
        });
    </script>

</body>

</html>
