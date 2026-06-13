<?php
// Terms of Service
require_once '../includes/config.php';
require_once '../includes/db.php';

include '../templates/header.php';

// Smart navigation: Show user nav if logged in, public nav if not
if (isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    include '../templates/nav_user.php';
} else {
    include '../templates/nav_public.php';
}
?>

<div class="min-h-screen bg-background py-12">
    <div class="container mx-auto px-4 max-w-4xl">
        <!-- Header -->
        <div class="text-center mb-12">
            <div class="inline-block p-4 bg-primary bg-opacity-10 rounded-full mb-4">
                <i class="fa-solid fa-file-contract text-primary text-4xl"></i>
            </div>
            <h1 class="text-4xl font-bold text-slate-800 mb-2">Terms and Conditions</h1>
            <p class="text-slate-600">VirSprout: A Web-Based Resource Support Platform for Virlanie FAITH Inc.</p>
            <p class="text-sm text-slate-500 mt-2">
                <i class="fa-solid fa-calendar"></i> Effective Date: October 31, 2025
            </p>
        </div>

        <!-- Content -->
        <div class="bg-white rounded-xl shadow-lg p-8 md:p-12">
            <!-- Section 1 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-primary rounded-full"></span>
                    1. Introduction
                </h2>
                <p class="text-slate-700 leading-relaxed">
                    Welcome to VirSprout: A Web-Based Resource Support Platform for Virlanie FAITH Inc. ("VirSprout," "we," "our," or "us"). By accessing or using our website, you agree to be bound by these Terms and Conditions. Please read them carefully before using our services.
                </p>
            </section>

            <!-- Section 2 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-primary rounded-full"></span>
                    2. Purpose of the Platform
                </h2>
                <p class="text-slate-700 leading-relaxed">
                    VirSprout serves as a centralized platform that connects donors and volunteers with Virlanie FAITH Inc. It allows users to view donation needs, volunteer opportunities, and organizational updates.
                </p>
            </section>

            <!-- Section 3 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-primary rounded-full"></span>
                    3. User Accounts
                </h2>
                <p class="text-slate-700 leading-relaxed mb-3">
                    To use certain features, users may register as:
                </p>
                <ul class="list-none space-y-2 ml-4">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-hand-holding-dollar text-accent mt-1"></i>
                        <span class="text-slate-700"><strong>Donors</strong> – Individuals who wish to contribute resources or funds.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-hand-holding-heart text-success mt-1"></i>
                        <span class="text-slate-700"><strong>Volunteers</strong> – Individuals who wish to offer their time and services.</span>
                    </li>
                </ul>
                <p class="text-slate-700 leading-relaxed mt-4">
                    You must provide accurate and complete information when creating an account. Misrepresentation or misuse of the platform may lead to account suspension or removal.
                </p>
            </section>

            <!-- Section 4 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-primary rounded-full"></span>
                    4. Data Collection and Use
                </h2>
                <p class="text-slate-700 leading-relaxed mb-3">
                    By using VirSprout, you agree that we may collect personal data such as:
                </p>
                <ul class="list-none space-y-2 ml-4 mb-4">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-check text-success mt-1"></i>
                        <span class="text-slate-700">Full name</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-check text-success mt-1"></i>
                        <span class="text-slate-700">Contact details (email, phone number, address)</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-check text-success mt-1"></i>
                        <span class="text-slate-700">Donation or volunteer activity records</span>
                    </li>
                </ul>
                <p class="text-slate-700 leading-relaxed mb-3">
                    This information will be used only for:
                </p>
                <ul class="list-none space-y-2 ml-4">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-arrow-right text-primary mt-1"></i>
                        <span class="text-slate-700">Keeping records of donations and volunteer work</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-arrow-right text-primary mt-1"></i>
                        <span class="text-slate-700">Communicating updates or requests from Virlanie FAITH Inc.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-arrow-right text-primary mt-1"></i>
                        <span class="text-slate-700">Administrative and reporting purposes</span>
                    </li>
                </ul>
            </section>

            <!-- Section 5 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-primary rounded-full"></span>
                    5. User Responsibilities
                </h2>
                <p class="text-slate-700 leading-relaxed mb-3">
                    You agree to:
                </p>
                <ul class="list-none space-y-2 ml-4">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-shield-halved text-primary mt-1"></i>
                        <span class="text-slate-700">Use the platform only for lawful purposes.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-shield-halved text-primary mt-1"></i>
                        <span class="text-slate-700">Avoid uploading harmful, false, or offensive content.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-shield-halved text-primary mt-1"></i>
                        <span class="text-slate-700">Maintain the confidentiality of your account credentials.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-shield-halved text-primary mt-1"></i>
                        <span class="text-slate-700">Notify us immediately of any unauthorized access to your account.</span>
                    </li>
                </ul>
            </section>

            <!-- Section 6 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-primary rounded-full"></span>
                    6. Intellectual Property Rights
                </h2>
                <p class="text-slate-700 leading-relaxed">
                    All content, designs, and materials within VirSprout are owned by Virlanie FAITH Inc. or used with permission. You may not copy, modify, distribute, or reproduce any content without prior written consent.
                </p>
            </section>

            <!-- Section 7 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-primary rounded-full"></span>
                    7. Limitation of Liability
                </h2>
                <p class="text-slate-700 leading-relaxed">
                    VirSprout is provided "as is." While we strive to maintain a secure and reliable platform, we are not liable for any damages, loss of data, or technical issues that may occur while using the system.
                </p>
            </section>

            <!-- Section 8 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-primary rounded-full"></span>
                    8. Changes to the Terms
                </h2>
                <p class="text-slate-700 leading-relaxed">
                    We may update these Terms and Conditions from time to time. Continued use of the platform means you accept the revised terms.
                </p>
            </section>

            <!-- Section 9 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-primary rounded-full"></span>
                    9. Contact Information
                </h2>
                <p class="text-slate-700 leading-relaxed mb-4">
                    If you have any questions about these Terms, you may contact us at:
                </p>
                <div class="bg-blue-50 border-l-4 border-primary p-4 rounded-r-lg">
                    <div class="space-y-2">
                        <p class="text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-envelope text-primary"></i>
                            <strong>Email:</strong> commvirlaniefaith@gmail.com
                        </p>
                        <p class="text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-phone text-primary"></i>
                            <strong>Contact Number:</strong> 09772648523
                        </p>
                        <p class="text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-building text-primary"></i>
                            <strong>Organization:</strong> Virlanie FAITH Inc.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Acceptance Notice -->
            <div class="bg-gradient-to-r from-success to-green-600 text-white p-6 rounded-lg mt-8">
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-circle-check text-2xl mt-1"></i>
                    <div>
                        <h3 class="font-bold text-lg mb-2">Acceptance of Terms</h3>
                        <p class="text-green-100 text-sm">
                            By using VirSprout, you acknowledge that you have read, understood, and agree to be bound by these Terms and Conditions.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Back Button -->
        <div class="text-center mt-8">
            <?php
            // Smart redirect: User home if logged in, landing page if not
            $home_url = (isset($_SESSION['user_id']) && !isset($_SESSION['admin_id']))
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
if (isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    include '../templates/footer_user.php';
} else {
    include '../templates/footer.php';
}
?>
