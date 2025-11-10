<?php
// User Signup
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/helpers.php';
require_once '../../includes/gmail_client.php';

session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $province = sanitizeInput($_POST['province'] ?? '');
    $city = sanitizeInput($_POST['city'] ?? '');
    $barangay = sanitizeInput($_POST['barangay'] ?? '');
    $address_detail = sanitizeInput($_POST['address_detail'] ?? '');
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'All required fields must be filled.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error = 'Email already registered. Please <a href="login.php" class="text-primary font-semibold">login</a> instead.';
            } else {
                // Generate OTP
                $otp = generateOTP(6);
                $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user (not verified yet) - all users go to users table
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email, password, province, city, barangay, address_detail, email_verified, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW())"
                );
                $stmt->execute([$name, $email, $hashed_password, $province, $city, $barangay, $address_detail]);
                $user_id = $pdo->lastInsertId();
                
                // Store OTP
                $stmt = $pdo->prepare(
                    "INSERT INTO otp_codes (user_id, code, expires_at, used) 
                     VALUES (?, ?, ?, 0)"
                );
                $stmt->execute([$user_id, $otp, $otp_expiry]);
                
                // Send OTP email
                if (sendOTPEmail($email, $name, $otp)) {
                    // Store user info in session for verification
                    $_SESSION['verify_user_id'] = $user_id;
                    $_SESSION['verify_email'] = $email;
                    $_SESSION['verify_name'] = $name;
                    
                    // Redirect to OTP verification
                    header('Location: verify_otp.php');
                    exit();
                } else {
                    // Delete user if email fails
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $error = 'Failed to send verification email. Please configure SMTP in includes/config.php or check uploads/otp_log.txt for development.';
                }
            }
        } catch (PDOException $e) {
            error_log("Signup error: " . $e->getMessage());
            $error = 'An error occurred. Please try again later.';
        }
    }
}

include '../../templates/header.php';
?>

<div class="min-h-screen bg-background flex items-center justify-center py-12 px-4">
    <div class="max-w-md w-full">
        <!-- Logo and Title -->
        <div class="text-center mb-8">
            <div class="flex items-center justify-center gap-3 mb-4">
                <img src="<?php echo SITE_URL; ?>/assets/img/logo.png?v=<?php echo time(); ?>" alt="<?php echo SITE_NAME; ?> Logo" class="h-20 w-20 object-contain">
                <h1 class="text-3xl font-bold text-primary"><?php echo SITE_NAME; ?></h1>
            </div>
            <h2 class="text-2xl font-semibold text-slate-800">Create Your Account</h2>
            <p class="text-slate-600 mt-2">Join us in making a difference</p>
        </div>

        <!-- Signup Form -->
        <div class="bg-white shadow-lg rounded-lg p-8">
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-start gap-2">
                    <i class="fa-solid fa-circle-check mt-0.5"></i>
                    <span><?php echo $success; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-user text-primary"></i> Full Name
                    </label>
                    <input type="text" 
                           name="name" 
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                           placeholder="Enter your full name" 
                           required
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>

                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-envelope text-primary"></i> Email Address
                    </label>
                    <input type="email" 
                           name="email" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           placeholder="Enter your email" 
                           required
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>

                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-lock text-primary"></i> Password
                    </label>
                    <input type="password" 
                           name="password" 
                           placeholder="At least 8 characters" 
                           required
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    <p class="text-xs text-slate-500 mt-1">Must be at least 8 characters long</p>
                </div>

                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-lock text-primary"></i> Confirm Password
                    </label>
                    <input type="password" 
                           name="confirm_password" 
                           placeholder="Re-enter your password" 
                           required
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>

                <!-- Address Fields -->
                <div class="border-t border-slate-200 pt-4">
                    <h3 class="text-lg font-semibold text-slate-800 mb-3">
                        <i class="fa-solid fa-location-dot text-accent"></i> Address Information
                    </h3>
                    
                    <div class="space-y-3">
                        <div>
                            <label class="block text-slate-700 font-medium mb-2">Province</label>
                            <select id="province" 
                                    name="province_code" 
                                    class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                <option value="">Select Province</option>
                            </select>
                            <input type="hidden" name="province" id="province_name">
                        </div>

                        <div>
                            <label class="block text-slate-700 font-medium mb-2">City/Municipality</label>
                            <select id="city" 
                                    name="city_code" 
                                    class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" 
                                    disabled>
                                <option value="">Select City</option>
                            </select>
                            <input type="hidden" name="city" id="city_name">
                        </div>

                        <div>
                            <label class="block text-slate-700 font-medium mb-2">Barangay</label>
                            <select id="barangay" 
                                    name="barangay" 
                                    class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" 
                                    disabled>
                                <option value="">Select Barangay</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-slate-700 font-medium mb-2">Street / Building / Unit</label>
                            <input type="text" 
                                   name="address_detail" 
                                   value="<?php echo htmlspecialchars($_POST['address_detail'] ?? ''); ?>"
                                   placeholder="Block, Lot, Street, Building, Unit No." 
                                   class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                        </div>
                    </div>
                </div>

                <button type="submit" 
                        class="w-full bg-primary text-white py-3 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md">
                    <i class="fa-solid fa-user-plus"></i> Sign Up
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-slate-600">
                    Already have an account? 
                    <a href="login.php" class="text-primary font-semibold hover:underline">Log In</a>
                </p>
            </div>
        </div>

        <!-- Security Notice -->
        <div class="mt-6 text-center text-sm text-slate-500">
            <p>
                <i class="fa-solid fa-shield-halved text-success"></i> 
                Your information is secure and will be verified via email
            </p>
        </div>
    </div>
</div>

<!-- Philippine Address Selector CSS -->
<style>
    select:disabled {
        background-color: #f3f4f6;
        cursor: not-allowed;
    }
</style>

<!-- Philippine Locations API -->
<script>
$(document).ready(function() {
    const API_BASE = 'https://psgc.gitlab.io/api';
    
    // Load provinces on page load
    loadProvinces();
    
    function loadProvinces() {
        $.getJSON(`${API_BASE}/provinces/`, function(data) {
            const province = $('#province');
            province.empty().append('<option value="">Select Province</option>');
            
            // Sort provinces alphabetically by name (A-Z)
            data.sort((a, b) => a.name.localeCompare(b.name));
            
            data.forEach(function(item) {
                province.append(`<option value="${item.code}" data-name="${item.name}">${item.name}</option>`);
            });
            
            // Restore saved province
            <?php if (!empty($_POST['province'])): ?>
            const savedProvince = '<?php echo htmlspecialchars($_POST['province']); ?>';
            province.find(`option[data-name="${savedProvince}"]`).prop('selected', true).trigger('change');
            <?php endif; ?>
        }).fail(function() {
            console.error('Failed to load provinces');
        });
    }
    
    // When province changes, load cities/municipalities
    $('#province').on('change', function() {
        const provinceCode = $(this).val();
        const provinceName = $(this).find('option:selected').data('name');
        const city = $('#city');
        const barangay = $('#barangay');
        
        // Reset dependent dropdowns
        city.empty().append('<option value="">Select City/Municipality</option>');
        barangay.empty().append('<option value="">Select Barangay</option>');
        barangay.prop('disabled', true);
        
        if (!provinceCode) {
            city.prop('disabled', true);
            return;
        }
        
        // Load cities and municipalities
        $.when(
            $.getJSON(`${API_BASE}/provinces/${provinceCode}/cities/`),
            $.getJSON(`${API_BASE}/provinces/${provinceCode}/municipalities/`)
        ).done(function(citiesResponse, municipalitiesResponse) {
            const cities = citiesResponse[0] || [];
            const municipalities = municipalitiesResponse[0] || [];
            const combined = [...cities, ...municipalities].sort((a, b) => a.name.localeCompare(b.name));
            
            combined.forEach(function(item) {
                city.append(`<option value="${item.code}" data-name="${item.name}">${item.name}</option>`);
            });
            
            city.prop('disabled', false);
            
            // Restore saved city
            <?php if (!empty($_POST['city'])): ?>
            const savedCity = '<?php echo htmlspecialchars($_POST['city']); ?>';
            city.find(`option[data-name="${savedCity}"]`).prop('selected', true).trigger('change');
            <?php endif; ?>
        }).fail(function() {
            console.error('Failed to load cities');
        });
    });
    
    // When city changes, load barangays
    $('#city').on('change', function() {
        const cityCode = $(this).val();
        const cityName = $(this).find('option:selected').data('name');
        const barangay = $('#barangay');
        
        // Reset barangay dropdown
        barangay.empty().append('<option value="">Select Barangay</option>');
        
        if (!cityCode) {
            barangay.prop('disabled', true);
            return;
        }
        
        // Try loading from both cities and municipalities endpoints
        const urls = [
            `${API_BASE}/cities/${cityCode}/barangays/`,
            `${API_BASE}/municipalities/${cityCode}/barangays/`
        ];
        
        let loaded = false;
        urls.forEach(function(url) {
            if (!loaded) {
                $.getJSON(url, function(data) {
                    if (data && data.length > 0) {
                        data.forEach(function(item) {
                            barangay.append(`<option value="${item.name}">${item.name}</option>`);
                        });
                        
                        barangay.prop('disabled', false);
                        loaded = true;
                        
                        // Restore saved barangay
                        <?php if (!empty($_POST['barangay'])): ?>
                        const savedBarangay = '<?php echo htmlspecialchars($_POST['barangay']); ?>';
                        barangay.val(savedBarangay);
                        <?php endif; ?>
                    }
                }).fail(function() {
                    // Try next URL
                });
            }
        });
    });
    
    // Store selected names in hidden inputs before form submit
    $('form').on('submit', function() {
        const provinceName = $('#province option:selected').data('name');
        const cityName = $('#city option:selected').data('name');
        
        // Update hidden fields with the actual text names
        $('#province_name').val(provinceName || '');
        $('#city_name').val(cityName || '');
        
        // Province and city select dropdowns keep their code values
        // The hidden inputs (name="province" and name="city") will submit the text
    });
});
</script>

<?php include '../../templates/footer.php'; ?>
