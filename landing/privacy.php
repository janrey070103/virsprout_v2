<?php
// Privacy Policy
require_once '../includes/config.php';
require_once '../includes/db.php';

include '../templates/header.php';

// Smart navigation: Show user nav if logged in, public nav if not
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'user') {
    include '../templates/nav_user.php';
} else {
    include '../templates/nav_public.php';
}
?>

<div class="min-h-screen bg-background py-12">
    <div class="container mx-auto px-4 max-w-4xl">
        <!-- Header -->
        <div class="text-center mb-12">
            <div class="inline-block p-4 bg-success bg-opacity-10 rounded-full mb-4">
                <i class="fa-solid fa-shield-halved text-success text-4xl"></i>
            </div>
            <h1 class="text-4xl font-bold text-slate-800 mb-2">Privacy Policy</h1>
            <p class="text-slate-600">VirSprout: A Web-Based Resource Support Platform for Virlanie FAITH Inc.</p>
            <p class="text-sm text-slate-500 mt-2">
                <i class="fa-solid fa-calendar"></i> Effective Date: October 31, 2025
            </p>
        </div>

        <!-- Content -->
        <div class="bg-white rounded-xl shadow-lg p-8 md:p-12">
            <!-- Section 1 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-success mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-success rounded-full"></span>
                    1. Introduction
                </h2>
                <p class="text-slate-700 leading-relaxed">
                    This Privacy Policy explains how VirSprout collects, uses, protects, and stores your personal information. We value your privacy and are committed to safeguarding your data.
                </p>
            </section>

            <!-- Section 2 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-success mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-success rounded-full"></span>
                    2. Information We Collect
                </h2>
                <p class="text-slate-700 leading-relaxed mb-3">
                    We may collect the following information from users:
                </p>
                <ul class="list-none space-y-2 ml-4">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-user text-success mt-1"></i>
                        <span class="text-slate-700">Full name</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-envelope text-success mt-1"></i>
                        <span class="text-slate-700">Contact details (email, phone number, address)</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-clipboard-list text-success mt-1"></i>
                        <span class="text-slate-700">Donation or volunteer activity records</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-key text-success mt-1"></i>
                        <span class="text-slate-700">Login credentials (for registered users)</span>
                    </li>
                </ul>
                <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r-lg mt-4">
                    <p class="text-slate-700 text-sm flex items-start gap-2">
                        <i class="fa-solid fa-info-circle text-amber-600 mt-0.5"></i>
                        <span>We do not collect sensitive financial data such as credit card numbers or bank details through the system.</span>
                    </p>
                </div>
            </section>

            <!-- Section 3 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-success mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-success rounded-full"></span>
                    3. How We Use Your Information
                </h2>
                <p class="text-slate-700 leading-relaxed mb-3">
                    Your personal data may be used to:
                </p>
                <ul class="list-none space-y-2 ml-4">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-database text-primary mt-1"></i>
                        <span class="text-slate-700">Maintain donation and volunteer records</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-bell text-primary mt-1"></i>
                        <span class="text-slate-700">Contact you for events, updates, or acknowledgments</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-chart-line text-primary mt-1"></i>
                        <span class="text-slate-700">Improve our services and communication with donors and volunteers</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-file-alt text-primary mt-1"></i>
                        <span class="text-slate-700">Fulfill administrative and organizational reporting needs</span>
                    </li>
                </ul>
            </section>

            <!-- Section 4 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-success mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-success rounded-full"></span>
                    4. Data Sharing and Disclosure
                </h2>
                <div class="bg-green-50 border-l-4 border-success p-4 rounded-r-lg mb-4">
                    <p class="text-slate-700 font-semibold flex items-center gap-2">
                        <i class="fa-solid fa-lock text-success"></i>
                        We do not sell, rent, or trade personal data to third parties.
                    </p>
                </div>
                <p class="text-slate-700 leading-relaxed mb-3">
                    However, we may share information:
                </p>
                <ul class="list-none space-y-2 ml-4">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-building text-success mt-1"></i>
                        <span class="text-slate-700">With Virlanie FAITH Inc. staff for internal administrative use</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-gavel text-success mt-1"></i>
                        <span class="text-slate-700">If required by law, court order, or government regulation</span>
                    </li>
                </ul>
            </section>

            <!-- Section 5 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-success mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-success rounded-full"></span>
                    5. Data Protection
                </h2>
                <p class="text-slate-700 leading-relaxed">
                    We use reasonable technical and organizational measures to protect your data from unauthorized access, misuse, or loss. However, please note that no digital platform is completely secure.
                </p>
            </section>

            <!-- Section 6 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-success mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-success rounded-full"></span>
                    6. Your Rights
                </h2>
                <p class="text-slate-700 leading-relaxed mb-3">
                    You have the right to:
                </p>
                <ul class="list-none space-y-2 ml-4">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-eye text-accent mt-1"></i>
                        <span class="text-slate-700">Request access to your personal information</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-edit text-accent mt-1"></i>
                        <span class="text-slate-700">Ask for corrections or updates to your data</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-trash text-accent mt-1"></i>
                        <span class="text-slate-700">Request deletion of your data, subject to legal or organizational obligations</span>
                    </li>
                </ul>
                <p class="text-slate-700 leading-relaxed mt-4">
                    To exercise your rights, contact us using the details below.
                </p>
            </section>

            <!-- Section 7 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-success mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-success rounded-full"></span>
                    7. Cookies and Tracking
                </h2>
                <p class="text-slate-700 leading-relaxed mb-3">
                    VirSprout may use cookies to improve user experience and system performance. Cookies help us analyze usage data and enhance website functionality. You may choose to disable cookies through your browser settings.
                </p>
                <a href="<?php echo SITE_URL; ?>/landing/cookies.php" class="inline-flex items-center gap-2 text-primary hover:text-blue-700 font-semibold transition text-sm">
                    <i class="fa-solid fa-cookie-bite"></i>
                    <span>Learn more about our Cookie Policy</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </section>

            <!-- Section 8 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-success mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-success rounded-full"></span>
                    8. Updates to the Privacy Policy
                </h2>
                <p class="text-slate-700 leading-relaxed">
                    We may revise this Privacy Policy periodically. Your continued use of VirSprout after any changes means you accept the updated policy.
                </p>
            </section>

            <!-- Section 9 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-success mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-success rounded-full"></span>
                    9. Contact Us
                </h2>
                <p class="text-slate-700 leading-relaxed mb-4">
                    For any privacy-related concerns, please reach out to us at:
                </p>
                <div class="bg-green-50 border-l-4 border-success p-4 rounded-r-lg">
                    <div class="space-y-2">
                        <p class="text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-envelope text-success"></i>
                            <strong>Email:</strong> commvirlaniefaith@gmail.com
                        </p>
                        <p class="text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-phone text-success"></i>
                            <strong>Contact Number:</strong> 09772648523
                        </p>
                        <p class="text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-building text-success"></i>
                            <strong>Organization:</strong> Virlanie FAITH Inc.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Privacy Commitment -->
            <div class="bg-gradient-to-r from-primary to-blue-600 text-white p-6 rounded-lg mt-8">
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-shield-halved text-2xl mt-1"></i>
                    <div>
                        <h3 class="font-bold text-lg mb-2">Our Privacy Commitment</h3>
                        <p class="text-blue-100 text-sm">
                            We are committed to protecting your privacy and ensuring the security of your personal information. Your trust is important to us.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Back Button -->
        <div class="text-center mt-8">
            <?php
            // Smart redirect: User home if logged in, landing page if not
            $home_url = isset($_SESSION['user_id']) && $_SESSION['role'] === 'user' 
                ? SITE_URL . '/user/home.php' 
                : SITE_URL . '/landing/index.php';
            ?>
            <a href="<?php echo $home_url; ?>" class="inline-flex items-center gap-2 text-primary hover:text-blue-700 font-semibold transition">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Home</span>
            </a>
        </div>
    </div>
</div>

<?php 
// Smart footer: Show user footer if logged in, public footer if not
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'user') {
    include '../templates/footer_user.php';
} else {
    include '../templates/footer.php';
}
?>
