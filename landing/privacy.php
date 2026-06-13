<?php
// Privacy Policy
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
                
                <!-- Third-Party Authentication -->
                <div class="bg-blue-50 border-l-4 border-primary p-4 rounded-r-lg mt-4">
                    <h3 class="font-bold text-slate-800 mb-2 flex items-center gap-2">
                        <i class="fa-brands fa-google text-primary"></i>
                        Third-Party Authentication
                    </h3>
                    <ul class="list-none space-y-1.5 text-sm">
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-check text-primary mt-0.5 text-xs"></i>
                            <span class="text-slate-700">We offer Google OAuth for simplified login</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-check text-primary mt-0.5 text-xs"></i>
                            <span class="text-slate-700">When you use "Sign in with Google", we receive your basic profile information (name, email)</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-check text-primary mt-0.5 text-xs"></i>
                            <span class="text-slate-700">Please review <a href="https://policies.google.com/privacy" target="_blank" class="text-primary underline hover:text-blue-700">Google's Privacy Policy</a></span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-check text-primary mt-0.5 text-xs"></i>
                            <span class="text-slate-700">You can revoke access through your Google account settings</span>
                        </li>
                    </ul>
                </div>
                
                <!-- File Uploads -->
                <div class="bg-purple-50 border-l-4 border-purple-600 p-4 rounded-r-lg mt-4">
                    <h3 class="font-bold text-slate-800 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-cloud-arrow-up text-purple-600"></i>
                        File Uploads
                    </h3>
                    <ul class="list-none space-y-1.5 text-sm">
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-image text-purple-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">Event images (JPG, PNG, WEBP, max 5MB)</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-file-invoice-dollar text-purple-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">Donation proof of payment images</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-user-circle text-purple-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">Profile pictures</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-shield-halved text-purple-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">Stored securely on our servers</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-lock text-purple-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">Accessible only to authorized staff</span>
                        </li>
                    </ul>
                </div>
                
                <!-- Email Communications -->
                <div class="bg-teal-50 border-l-4 border-teal-600 p-4 rounded-r-lg mt-4">
                    <h3 class="font-bold text-slate-800 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-envelope text-teal-600"></i>
                        Email Communications
                    </h3>
                    <ul class="list-none space-y-1.5 text-sm">
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-server text-teal-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">We use Gmail SMTP (Google) to send emails</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-paper-plane text-teal-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">Emails include: account verification, password reset, event notifications</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-share-nodes text-teal-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">Your email address is shared with Google for delivery purposes only</span>
                        </li>
                    </ul>
                </div>
                
                <!-- Payment Information -->
                <div class="bg-orange-50 border-l-4 border-orange-600 p-4 rounded-r-lg mt-4">
                    <h3 class="font-bold text-slate-800 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-money-bill-transfer text-orange-600"></i>
                        Payment Information
                    </h3>
                    <ul class="list-none space-y-1.5 text-sm">
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-building-columns text-orange-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">We display payment method details (bank accounts, GCash numbers) for donations</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-hashtag text-orange-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">We store transaction reference numbers you provide</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-receipt text-orange-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">We store proof of payment images you upload</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-shield-check text-orange-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">We do NOT store credit card or bank account credentials</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-external-link-alt text-orange-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">All external payment processing happens outside our system</span>
                        </li>
                    </ul>
                </div>
                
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
                    6. Your Data Subject Rights
                </h2>
                <p class="text-slate-700 leading-relaxed mb-3">
                    Under the Philippines Data Privacy Act of 2012, you have the following rights:
                </p>
                <ul class="list-none space-y-2 ml-4">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-eye text-accent mt-1"></i>
                        <span class="text-slate-700"><strong>Right to Access:</strong> Request access to your personal information</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-edit text-accent mt-1"></i>
                        <span class="text-slate-700"><strong>Right to Correction:</strong> Ask for corrections or updates to your data</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-trash text-accent mt-1"></i>
                        <span class="text-slate-700"><strong>Right to Erasure:</strong> Request deletion of your data, subject to legal or organizational obligations</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-download text-accent mt-1"></i>
                        <span class="text-slate-700"><strong>Right to Data Portability:</strong> Request a copy of your data in a portable format</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-hand text-accent mt-1"></i>
                        <span class="text-slate-700"><strong>Right to Object:</strong> Object to processing of your personal data</span>
                    </li>
                </ul>
                
                <!-- Data Subject Rights Request Process -->
                <div class="bg-indigo-50 border-l-4 border-indigo-600 p-4 rounded-r-lg mt-4">
                    <h3 class="font-bold text-slate-800 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-clipboard-check text-indigo-600"></i>
                        How to Exercise Your Rights
                    </h3>
                    <p class="text-slate-700 text-sm mb-3">
                        To submit a data subject rights request, please contact us via:
                    </p>
                    <ul class="list-none space-y-2 text-sm">
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-envelope text-indigo-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700"><strong>Email:</strong> commvirlaniefaith@gmail.com with subject "Data Rights Request"</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-phone text-indigo-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700"><strong>Phone:</strong> 09772648523</span>
                        </li>
                    </ul>
                    <p class="text-slate-700 text-sm mt-3">
                        Please include in your request:
                    </p>
                    <ul class="list-none space-y-1 text-sm ml-4 mt-2">
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-circle text-indigo-400 mt-1" style="font-size: 6px;"></i>
                            <span class="text-slate-700">Your full name and registered email address</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-circle text-indigo-400 mt-1" style="font-size: 6px;"></i>
                            <span class="text-slate-700">Type of request (access, correction, deletion, export)</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-circle text-indigo-400 mt-1" style="font-size: 6px;"></i>
                            <span class="text-slate-700">Specific information you want to access, correct, or delete</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-circle text-indigo-400 mt-1" style="font-size: 6px;"></i>
                            <span class="text-slate-700">Valid ID for verification purposes</span>
                        </li>
                    </ul>
                    <p class="text-slate-600 text-xs mt-3 italic">
                        <i class="fa-solid fa-clock"></i> We will respond to your request within 15 working days.
                    </p>
                </div>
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
                
                <!-- Real-time Features -->
                <div class="bg-sky-50 border-l-4 border-sky-500 p-4 rounded-r-lg mb-4">
                    <h3 class="font-bold text-slate-800 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-bolt text-sky-600"></i>
                        Real-time Features
                    </h3>
                    <ul class="list-none space-y-1.5 text-sm">
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-signal text-sky-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">We use Server-Sent Events (SSE) for live notifications</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-link text-sky-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">Your browser maintains a connection to receive instant updates</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-sliders text-sky-600 mt-0.5 text-xs"></i>
                            <span class="text-slate-700">Notification preferences can be managed in your account settings</span>
                        </li>
                    </ul>
                </div>
                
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
                    8. Data Retention
                </h2>
                <p class="text-slate-700 leading-relaxed mb-3">
                    We retain your data for the following periods:
                </p>
                <ul class="list-none space-y-2 ml-4">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-user-check text-success mt-1"></i>
                        <span class="text-slate-700"><strong>Active user accounts:</strong> Retained indefinitely while account is active</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-archive text-success mt-1"></i>
                        <span class="text-slate-700"><strong>Archived accounts:</strong> Data retained for 7 years for legal/reporting purposes</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-hand-holding-heart text-success mt-1"></i>
                        <span class="text-slate-700"><strong>Donation records:</strong> Retained permanently for tax and reporting compliance</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-comments text-success mt-1"></i>
                        <span class="text-slate-700"><strong>Chat messages:</strong> Retained for 2 years</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-file-image text-success mt-1"></i>
                        <span class="text-slate-700"><strong>Uploaded files:</strong> Retained while associated record is active</span>
                    </li>
                </ul>
            </section>

            <!-- Section 9 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-success mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-success rounded-full"></span>
                    9. Updates to the Privacy Policy
                </h2>
                <p class="text-slate-700 leading-relaxed">
                    We may revise this Privacy Policy periodically. Your continued use of VirSprout after any changes means you accept the updated policy.
                </p>
            </section>

            <!-- Section 10 -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-success mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-success rounded-full"></span>
                    10. Contact Us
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
