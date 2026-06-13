<?php
// Cookie Policy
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
            <div class="inline-block p-4 bg-amber-100 rounded-full mb-4">
                <i class="fa-solid fa-cookie-bite text-amber-600 text-4xl"></i>
            </div>
            <h1 class="text-4xl font-bold text-slate-800 mb-2">Cookie Policy</h1>
            <p class="text-slate-600">VirSprout: A Web-Based Resource Support Platform for Virlanie FAITH Inc.</p>
            <p class="text-sm text-slate-500 mt-2">
                <i class="fa-solid fa-calendar"></i> Effective Date: October 31, 2025
            </p>
        </div>

        <!-- Content -->
        <div class="bg-white rounded-xl shadow-lg p-8 md:p-12">
            <!-- Introduction -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-amber-600 mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-amber-600 rounded-full"></span>
                    What Are Cookies?
                </h2>
                <p class="text-slate-700 leading-relaxed">
                    Cookies are small text files that are stored on your device (computer, tablet, or mobile) when you visit a website. They help the website remember information about your visit, making it easier to use and more useful to you.
                </p>
            </section>

            <!-- How We Use Cookies -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-amber-600 mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-amber-600 rounded-full"></span>
                    How VirSprout Uses Cookies
                </h2>
                <p class="text-slate-700 leading-relaxed mb-4">
                    VirSprout may use cookies to improve user experience and system performance. Cookies help us:
                </p>
                <ul class="list-none space-y-3 ml-4">
                    <li class="flex items-start gap-3">
                        <div class="w-8 h-8 bg-amber-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-user-check text-amber-600"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold text-slate-800">Remember Your Login</h3>
                            <p class="text-slate-600 text-sm">Keep you logged in and remember your preferences across sessions.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-chart-line text-primary"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold text-slate-800">Analyze Usage Data</h3>
                            <p class="text-slate-600 text-sm">Understand how users interact with the platform to improve functionality.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-rocket text-success"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold text-slate-800">Enhance Performance</h3>
                            <p class="text-slate-600 text-sm">Optimize website functionality and loading speed for a better experience.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-shield-halved text-purple-600"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold text-slate-800">Security Features</h3>
                            <p class="text-slate-600 text-sm">Maintain session security and prevent unauthorized access to your account.</p>
                        </div>
                    </li>
                </ul>
            </section>

            <!-- Types of Cookies -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-amber-600 mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-amber-600 rounded-full"></span>
                    Types of Cookies We Use
                </h2>
                <div class="space-y-4">
                    <!-- Essential Cookies -->
                    <div class="bg-blue-50 border-l-4 border-primary p-4 rounded-r-lg">
                        <h3 class="font-bold text-slate-800 mb-2 flex items-center gap-2">
                            <i class="fa-solid fa-star text-primary"></i>
                            Essential Cookies
                        </h3>
                        <p class="text-slate-700 text-sm">
                            These cookies are necessary for the website to function properly. They enable core features such as user authentication, security, and session management. These cookies cannot be disabled.
                        </p>
                    </div>

                    <!-- Performance Cookies -->
                    <div class="bg-green-50 border-l-4 border-success p-4 rounded-r-lg">
                        <h3 class="font-bold text-slate-800 mb-2 flex items-center gap-2">
                            <i class="fa-solid fa-gauge-high text-success"></i>
                            Performance Cookies
                        </h3>
                        <p class="text-slate-700 text-sm">
                            These cookies collect information about how visitors use the website, such as which pages are visited most often. This helps us improve the platform's performance and user experience.
                        </p>
                    </div>

                    <!-- Functional Cookies -->
                    <div class="bg-purple-50 border-l-4 border-purple-600 p-4 rounded-r-lg">
                        <h3 class="font-bold text-slate-800 mb-2 flex items-center gap-2">
                            <i class="fa-solid fa-sliders text-purple-600"></i>
                            Functional Cookies
                        </h3>
                        <p class="text-slate-700 text-sm">
                            These cookies allow the website to remember choices you make (such as language preferences) and provide enhanced, personalized features.
                        </p>
                    </div>
                </div>
                
                <!-- Specific Cookies List -->
                <div class="bg-slate-50 border-l-4 border-slate-600 p-4 rounded-r-lg mt-4">
                    <h3 class="font-bold text-slate-800 mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-list text-slate-600"></i>
                        Specific Cookies We Use
                    </h3>
                    <ul class="list-none space-y-2.5">
                        <li class="flex items-start gap-3">
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fa-solid fa-key text-primary text-xs"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-slate-800 text-sm">PHPSESSID (Essential)</h4>
                                <p class="text-slate-600 text-xs">Session identifier, expires on browser close</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fa-solid fa-user-check text-purple-600 text-xs"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-slate-800 text-sm">remember_token (Functional)</h4>
                                <p class="text-slate-600 text-xs">Keeps you logged in, expires after 30 days</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fa-solid fa-bell text-success text-xs"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-slate-800 text-sm">Notification preferences (Functional)</h4>
                                <p class="text-slate-600 text-xs">Remembers notification settings and preferences</p>
                            </div>
                        </li>
                    </ul>
                </div>
                
                <!-- Real-time Features -->
                <div class="bg-sky-50 border-l-4 border-sky-500 p-4 rounded-r-lg mt-4">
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
            </section>

            <!-- Managing Cookies -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-amber-600 mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-amber-600 rounded-full"></span>
                    Managing Your Cookie Preferences
                </h2>
                <p class="text-slate-700 leading-relaxed mb-4">
                    You have the right to decide whether to accept or reject cookies. You can exercise your cookie preferences by:
                </p>
                <div class="space-y-3">
                    <div class="flex items-start gap-3 p-3 bg-slate-50 rounded-lg">
                        <i class="fa-solid fa-browser text-primary text-xl mt-1"></i>
                        <div>
                            <h3 class="font-semibold text-slate-800">Browser Settings</h3>
                            <p class="text-slate-600 text-sm">Most web browsers allow you to control cookies through their settings. You can set your browser to refuse cookies or delete certain cookies.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 p-3 bg-slate-50 rounded-lg">
                        <i class="fa-solid fa-gear text-primary text-xl mt-1"></i>
                        <div>
                            <h3 class="font-semibold text-slate-800">Cookie Preferences</h3>
                            <p class="text-slate-600 text-sm">You can adjust your cookie preferences at any time. However, please note that disabling certain cookies may affect website functionality.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Browser Instructions -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-amber-600 mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-amber-600 rounded-full"></span>
                    How to Disable Cookies
                </h2>
                <p class="text-slate-700 leading-relaxed mb-4">
                    Here's how to manage cookies in popular browsers:
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="border border-slate-200 rounded-lg p-4 hover:shadow-md transition">
                        <h3 class="font-semibold text-slate-800 mb-2 flex items-center gap-2">
                            <i class="fa-brands fa-chrome text-blue-600"></i>
                            Google Chrome
                        </h3>
                        <p class="text-slate-600 text-sm">Settings → Privacy and Security → Cookies and site data</p>
                    </div>
                    <div class="border border-slate-200 rounded-lg p-4 hover:shadow-md transition">
                        <h3 class="font-semibold text-slate-800 mb-2 flex items-center gap-2">
                            <i class="fa-brands fa-firefox-browser text-orange-600"></i>
                            Mozilla Firefox
                        </h3>
                        <p class="text-slate-600 text-sm">Settings → Privacy & Security → Cookies and Site Data</p>
                    </div>
                    <div class="border border-slate-200 rounded-lg p-4 hover:shadow-md transition">
                        <h3 class="font-semibold text-slate-800 mb-2 flex items-center gap-2">
                            <i class="fa-brands fa-safari text-blue-500"></i>
                            Safari
                        </h3>
                        <p class="text-slate-600 text-sm">Preferences → Privacy → Manage Website Data</p>
                    </div>
                    <div class="border border-slate-200 rounded-lg p-4 hover:shadow-md transition">
                        <h3 class="font-semibold text-slate-800 mb-2 flex items-center gap-2">
                            <i class="fa-brands fa-edge text-blue-700"></i>
                            Microsoft Edge
                        </h3>
                        <p class="text-slate-600 text-sm">Settings → Cookies and site permissions → Manage cookies</p>
                    </div>
                </div>
            </section>

            <!-- Important Notice -->
            <section class="mb-8">
                <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r-lg">
                    <div class="flex items-start gap-3">
                        <i class="fa-solid fa-exclamation-triangle text-amber-600 text-xl mt-1"></i>
                        <div>
                            <h3 class="font-bold text-slate-800 mb-2">Important Notice</h3>
                            <p class="text-slate-700 text-sm leading-relaxed">
                                Please note that blocking or deleting cookies may impact your experience on VirSprout. Some features may not work properly without cookies, and you may need to log in more frequently.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Contact Section -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-amber-600 mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-amber-600 rounded-full"></span>
                    Questions About Cookies?
                </h2>
                <p class="text-slate-700 leading-relaxed mb-4">
                    If you have any questions about how we use cookies, please contact us:
                </p>
                <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r-lg">
                    <div class="space-y-2">
                        <p class="text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-envelope text-amber-600"></i>
                            <strong>Email:</strong> commvirlaniefaith@gmail.com
                        </p>
                        <p class="text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-phone text-amber-600"></i>
                            <strong>Contact Number:</strong> 09772648523
                        </p>
                        <p class="text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-building text-amber-600"></i>
                            <strong>Organization:</strong> Virlanie FAITH Inc.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Last Updated -->
            <div class="bg-gradient-to-r from-amber-500 to-orange-600 text-white p-6 rounded-lg mt-8">
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-cookie-bite text-2xl mt-1"></i>
                    <div>
                        <h3 class="font-bold text-lg mb-2">Cookie Policy Updates</h3>
                        <p class="text-amber-100 text-sm">
                            We may update this Cookie Policy from time to time to reflect changes in technology or legal requirements. Please check this page periodically for updates.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigation Links -->
        <div class="flex justify-center gap-6 mt-8 flex-wrap">
            <a href="<?php echo SITE_URL; ?>/landing/privacy.php" class="inline-flex items-center gap-2 text-success hover:text-green-700 font-semibold transition text-sm">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Privacy Policy</span>
            </a>
            <a href="<?php echo SITE_URL; ?>/landing/terms.php" class="inline-flex items-center gap-2 text-primary hover:text-blue-700 font-semibold transition text-sm">
                <i class="fa-solid fa-file-contract"></i>
                <span>Terms of Service</span>
            </a>
        </div>

        <!-- Back Button -->
        <div class="text-center mt-6">
            <?php
            // Smart redirect: User home if logged in, landing page if not
            $home_url = (isset($_SESSION['user_id']) && !isset($_SESSION['admin_id']))
                ? SITE_URL . '/user/home.php' 
                : SITE_URL . '/landing/index.php';
            ?>
            <a href="<?php echo $home_url; ?>" class="inline-flex items-center gap-2 text-slate-600 hover:text-slate-800 font-semibold transition">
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
